<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Controller;
use App\Support\IntermediateApproval;
use App\Support\ProductGroup;
use App\Support\WeighSplit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class IntermediateCategoryController extends Controller
{
        /**
         * Công đoạn tách nhiều phần (08/12/2026): Cân NL, Pha Chế, Trộn Hoàn Tất (App\Support\WeighSplit::STAGES).
         * Form có ô tick "<CĐ> nhiều lần" (<cột>_split) dưới mỗi công đoạn (trước 11/12/2026: "2 lần").
         *
         * Giá trị lưu vào ô tỷ lệ (weight_1 / prepering / blending): không tick công đoạn = '0'; tick công đoạn
         * nhưng không tick "nhiều lần" = '1'; tick = tỷ lệ khối lượng a:b(:c) (song song) hoặc số lần "3" (nối tiếp),
         * kiểm tra ở splitRules. PC, THT có thêm ô Song song / Nối tiếp (<cột>_parallel, 10/12/2026 - xem splitParallel).
         */
        private function splitStageValue(Request $request, string $column): string
        {
                if (! $request->has($column . '_chk')) {
                        return '0';
                }
                return $request->has($column . '_split') ? trim((string) $request->input($column)) : '1';
        }

        /**
         * Tick "<CĐ> nhiều lần" (2 – WeighSplit::MAX_PARTS lần, 11/12/2026):
         *  - Song song / Cân NL: bắt buộc tỷ lệ khối lượng 2 – MAX_PARTS phần (1:1, 3:1, 1:1:1...), không được để 1.
         *  - Nối tiếp (PC / THT, ô <cột>_parallel = 0): bắt buộc SỐ LẦN 2 – MAX_PARTS ("3"); cả lô đi qua từng lần nên
         *    không chia khối lượng (WeighSplit::yieldShare).
         */
        private function splitRules(Request $request): array
        {
                $rules = [];
                $messages = [];
                $max = WeighSplit::MAX_PARTS;
                foreach (WeighSplit::STAGES as $stageCode => $cfg) {
                        $column = $cfg['ratio'];
                        if (! $request->has($column . '_chk') || ! $request->has($column . '_split')) {
                                continue;
                        }
                        $label = $cfg['label'] . ' nhiều lần';
                        if ($cfg['mode'] && $this->splitParallel($request, $stageCode) === 0) {
                                $rules[$column] = ['required', "regex:/^[2-{$max}]$/"];
                                $messages[$column . '.required'] = "Đã chọn {$label} nối tiếp: vui lòng nhập số lần (2 – {$max}).";
                                $messages[$column . '.regex'] = "Đã chọn {$label} nối tiếp: số lần phải từ 2 tới {$max} (mỗi lần 100% cỡ lô).";
                                continue;
                        }
                        $more = $max - 1;
                        $rules[$column] = ['required', "regex:/^[1-9][0-9]*(:[1-9][0-9]*){1,{$more}}$/"];
                        $messages[$column . '.required'] = "Đã chọn {$label}: vui lòng nhập tỷ lệ khối lượng các lần (VD 1:1, 3:1 hoặc 1:1:1).";
                        $messages[$column . '.regex'] = "Đã chọn {$label}: tỷ lệ phải có dạng a:b hoặc a:b:c (2 – {$max} lần), mỗi phần lớn hơn 0 (VD 1:1, 3:1, 1:1:1).";
                }
                return [$rules, $messages];
        }

        /**
         * Tên từng phần của công đoạn tách: chỉ lưu khi có ≥ 2 phần; ghép bằng "|" theo đúng thứ tự,
         * ô bỏ trống thì đặt tên mặc định (Cân NL PC<n> / PC<n> / THT<n>). Một phần thì để null.
         */
        private function splitNames(Request $request, int $stageCode): ?string
        {
                $cfg = WeighSplit::STAGES[$stageCode];
                $count = WeighSplit::count($this->splitStageValue($request, $cfg['ratio']));
                if ($count < 2) {
                        return null;
                }
                $names = array_values((array) $request->input($cfg['names'], []));
                $out = [];
                for ($i = 0; $i < $count; $i++) {
                        $name = trim(str_replace('|', '/', (string) ($names[$i] ?? '')));
                        $out[] = $name !== '' ? mb_substr($name, 0, 100) : WeighSplit::defaultName($i + 1, $stageCode);
                }
                return implode('|', $out);
        }

        /**
         * Ô "Song song / Nối tiếp" của PC, THT tách 2 lần (user 10/12/2026): 1 = song song (mặc định), 0 = nối tiếp.
         * Cột intermediate_category.prepering_parallel / blending_parallel (WeighSplit::STAGES[..]['mode']).
         */
        private function splitParallel(Request $request, int $stageCode): int
        {
                return (string) $request->input(WeighSplit::STAGES[$stageCode]['mode'], '1') === '0' ? 0 : 1;
        }

        /**
         * Đổi tên từng lần (Cân API / Cân Tá dược...) thì các lô đã Gửi của BTP này mà chưa hoàn thành công đoạn
         * cũng đổi tên theo (stage_plan.weigh_name chép tên lúc Gửi). Chỉ đổi dòng đã tách (weigh_name có giá trị)
         * và còn đủ lần tương ứng; lô đã xong giữ tên cũ để lịch sử không đổi.
         */
        private function syncSplitNames(Request $request, ?string $intermediateCode): int
        {
                if (! $intermediateCode) {
                        return 0;
                }
                $updated = 0;
                foreach (array_keys(WeighSplit::STAGES) as $stageCode) {
                        $names = $this->splitNames($request, $stageCode);
                        if ($names === null) {
                                continue;
                        }
                        foreach (explode('|', $names) as $i => $name) {
                                $updated += DB::table('stage_plan as sp')
                                        ->join('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                                        ->join('plan_list as pl', 'pm.plan_list_id', '=', 'pl.id')
                                        ->join('finished_product_category as fpc', 'pm.product_caterogy_id', '=', 'fpc.id')
                                        ->where('pl.type', 1)
                                        ->where('fpc.intermediate_code', $intermediateCode)
                                        ->where('sp.stage_code', $stageCode)
                                        ->where('sp.weigh_index', $i + 1)
                                        ->whereNotNull('sp.weigh_name')
                                        ->where('sp.weigh_name', '<>', $name)
                                        ->where('sp.finished', 0)
                                        ->update(['sp.weigh_name' => $name]);
                        }
                }
                return $updated;
        }

        private function logHistory($id)
        {
                $cat = DB::table('intermediate_category')->where('id', $id)->first();
                if ($cat) {
                        $data = (array) $cat;
                        $data['category_id'] = $data['id'];
                        unset($data['id']);
                        // Handle nulls for booleans if needed, but they are set in original table.
                        DB::table('intermediate_category_history')->insert($data);
                }
        }

        public function history(Request $request)
        {
                $history = DB::table('intermediate_category_history')
                        ->select('intermediate_category_history.*', 'dosage.name as dosage_name', 'product_name.name as product_name', 'pharmacist.fullName as pharmacist_name')
                        ->leftJoin('product_name', 'intermediate_category_history.product_name_id', 'product_name.id')
                        ->leftJoin('dosage', 'intermediate_category_history.dosage_id', 'dosage.id')
                        ->leftJoin('user_management as pharmacist', 'intermediate_category_history.pharmacist_id', 'pharmacist.id')
                        ->where('intermediate_category_history.category_id', $request->category_id)
                        ->orderBy('intermediate_category_history.id', 'desc')
                        ->get();

                $current = DB::table('intermediate_category')
                        ->select('intermediate_category.*', 'dosage.name as dosage_name', 'product_name.name as product_name', 'pharmacist.fullName as pharmacist_name')
                        ->leftJoin('product_name', 'intermediate_category.product_name_id', 'product_name.id')
                        ->leftJoin('dosage', 'intermediate_category.dosage_id', 'dosage.id')
                        ->leftJoin('user_management as pharmacist', 'intermediate_category.pharmacist_id', 'pharmacist.id')
                        ->where('intermediate_category.id', $request->category_id)
                        ->first();

                return response()->json([
                        'current' => $current,
                        'history' => $history
                ]);
        }

        public function index()
        {

                $productNames = DB::table('product_name')->where('active', true)->orderBy('name', 'asc')->get();
                $dosages = DB::table('dosage')->where('active', true)->get();
                $units = DB::table('unit')->where('active', true)->get();
                $pharmacists = pharmacist_options();

                $datas = DB::table('intermediate_category')->select('intermediate_category.*', 'dosage.name as dosage_name', 'product_name.name as product_name', 'pharmacist.fullName as pharmacist_name')
                        ->leftJoin('product_name', 'intermediate_category.product_name_id', 'product_name.id')
                        ->leftJoin('dosage', 'intermediate_category.dosage_id', 'dosage.id')
                        ->leftJoin('user_management as pharmacist', 'intermediate_category.pharmacist_id', 'pharmacist.id')
                        ->where('intermediate_category.deparment_code', session('user')['production_code'])
                        ->when(
                                !user_has_permission(session('user')['userId'], 'view_Hypothesis_category', 'boolean'),
                                function ($q) {
                                        return $q->where('intermediate_category.IsHypothesis', 0);
                                }
                        )
                        ->where('cancel', 0)
                        ->orderBy('intermediate_category.IsHypothesis', 'desc')
                        ->orderBy('product_name.name', 'asc')->get();

                $historyCounts = DB::table('intermediate_category_history')
                        ->select('category_id', DB::raw('count(*) as total'))
                        ->groupBy('category_id')
                        ->get()
                        ->keyBy('category_id');

                // Ấn bản công thức MMS của từng mã BTP: mã không có ở đây là mã chưa có công thức trên MMS.
                $mmsRevisions = mms_bom_revisions($datas->pluck('intermediate_code'));
                $hypothesisBomCounts = hypothesis_bom_counts(0);

                session()->put(['title' => 'DANH MỤC BÁN THÀNH PHẨM']);

                return view('pages.category.intermediate.list', [
                        'datas' => $datas,
                        'productNames' => $productNames,
                        'dosages' => $dosages,
                        'units' => $units,
                        'pharmacists' => $pharmacists,
                        'historyCounts' => $historyCounts,
                        'mmsRevisions' => $mmsRevisions,
                        'hypothesisBomCounts' => $hypothesisBomCounts
                ]);
        }

        public function store(Request $request)
        {
                //dd ($request->all());


                [$splitRules, $splitMessages] = $this->splitRules($request);
                $validator = Validator::make($request->all(), $splitRules + [
                        'intermediate_code' => 'required|unique:intermediate_category,intermediate_code',
                        'product_name_id' => 'required',
                        'dosage_id' => 'required',
                        'batch_size' => 'required',
                        'batch_qty' => 'required',
                        'unit_batch_qty' => 'required',
                        'product_group' => 'nullable|array',
                        'product_group.*' => 'in:' . implode(',', array_keys(ProductGroup::GROUPS)),
                ], [
                        'intermediate_code.required' => 'Vui lòng nhập mã bán thành phẩm.',
                        'intermediate_code.unique' => 'Mã bán thành phẩm đã tồn tại.',
                        'product_name_id.required' => 'Vui lòng chọn tên sản phẩm',
                        'dosage_id.required' => 'Vui lòng chọn dạng bào chế',
                        'batch_size.required' => 'Vui lòng nhập cỡ lô',
                        'batch_qty.required' => 'Vui lòng nhập cỡ lô',
                        'unit_batch_qty.required' => 'Vui lòng chọn đơn vị ',
                        'product_group.*.in' => 'Phân loại sản phẩm không hợp lệ.'
                ] + $splitMessages);

                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
                }
                $dosage_name = DB::table('dosage')->where('id', $request->dosage_id)->value('name');


                if (Str::contains(Str::lower($dosage_name), ['phim', 'nang'])) {
                        $weight_2 = true;
                } else {
                        $weight_2 = false;
                };

                if (session('user')['production_code'] == 'PXTN' && $request->has_packaging_process == '1') {
                        $weight_2 = 2;
                }

                DB::table('intermediate_category')->insert([
                        'intermediate_code' => $request->intermediate_code,
                        'product_name_id' => $request->product_name_id,
                        'batch_size' => $request->batch_size,
                        'unit_batch_size' => $request->unit_batch_size,
                        'batch_qty' => $request->batch_qty,
                        'unit_batch_qty' => $request->unit_batch_qty,

                        'dosage_id' => $request->dosage_id,
                        'weight_1' => $this->splitStageValue($request, 'weight_1'),
                        'weight_1_names' => $this->splitNames($request, 1),
                        'weight_2' => $weight_2,
                        'prepering' => $this->splitStageValue($request, 'prepering'),
                        'prepering_names' => $this->splitNames($request, 3),
                        'prepering_parallel' => $this->splitParallel($request, 3),
                        'blending' => $this->splitStageValue($request, 'blending'),
                        'blending_names' => $this->splitNames($request, 4),
                        'blending_parallel' => $this->splitParallel($request, 4),
                        'forming' => $request->has('forming_chk') ? ($request->forming ?? '1') : '0',
                        'coating' => $request->has('coating_chk') ? ($request->coating ?? '1') : '0',

                        'quarantine_total' => $request->quarantine_total ?? 0,
                        'quarantine_weight' => $request->quarantine_weight ?? 0,
                        'quarantine_preparing' => $request->quarantine_preparing ?? 0,
                        'quarantine_dry_granule' => $this->dryGranuleQuarantine($request),
                        'quarantine_blending' => $request->quarantine_blending ?? 0,
                        'quarantine_forming' => $request->quarantine_forming ?? 0,
                        'quarantine_coating' => $request->quarantine_coating ?? 0,
                        'quarantine_time_unit' => $request->quarantine_time_unit === "on" ? true : false,
                        'IsHypothesis' => 0, // chức năng tạo mã giả định đã xoá 06/11/2026
                        'deparment_code' => session('user')['production_code'],
                        'pharmacist_id' => $request->pharmacist_id ?: null,
                        'product_group' => ProductGroup::toStorage($request->input('product_group', [])),
                        'prepared_by' => session('user')['fullName'],
                        'prepared_by_id' => session('user')['userId'],
                        // Danh mục mới chờ Scheduler phân xưởng [Chấp nhận] mới được dùng (IntermediateApproval)
                        'approved' => 0,
                        'created_at' => now(),
                ]);

                IntermediateApproval::notifyPending($request->intermediate_code, 'tạo mới');

                return redirect()->back()->with('success', 'Đã thêm thành công! Danh mục chờ Scheduler phân xưởng Chấp nhận trước khi được sử dụng.');
        }

        /**
         * [Chấp nhận] danh mục BTP mới tạo / vừa sửa (IntermediateApproval): người có quyền
         * category_intermediate_approve cùng phân xưởng, không phải người tạo / sửa.
         */
        public function approve(Request $request)
        {
                $row = DB::table('intermediate_category')->where('id', $request->id)->first();
                if (! $row) {
                        return redirect()->back()->with('error', 'Không tìm thấy danh mục BTP.');
                }
                if ((int) $row->approved === 1) {
                        return redirect()->back()->with('success', 'Danh mục ' . $row->intermediate_code . ' đã được chấp nhận trước đó.');
                }
                if (! IntermediateApproval::canApprove($row)) {
                        $why = $row->prepared_by_id && (int) $row->prepared_by_id === (int) session('user')['userId']
                                ? 'Người tạo / sửa danh mục không được tự Chấp nhận.'
                                : 'Bạn không có quyền Chấp nhận danh mục BTP của phân xưởng này.';
                        return redirect()->back()->with('error', $why);
                }

                DB::table('intermediate_category')->where('id', $row->id)->where('approved', 0)->update([
                        'approved' => 1,
                        'approved_by' => session('user')['fullName'],
                        'approved_at' => now(),
                ]);

                return redirect()->back()->with('success', 'Đã Chấp nhận danh mục ' . $row->intermediate_code . '.');
        }

        public function update(Request $request)
        {

                [$splitRules, $splitMessages] = $this->splitRules($request);
                $validator = Validator::make($request->all(), $splitRules + [
                        //'intermediate_code' => 'required|unique:intermediate_category,intermediate_code',
                        'product_name_id' => 'required',
                        'dosage_id' => 'required',
                        'batch_size' => 'required',
                        'batch_qty' => 'required',
                        'unit_batch_qty' => 'required',
                        'product_group' => 'nullable|array',
                        'product_group.*' => 'in:' . implode(',', array_keys(ProductGroup::GROUPS)),
                        'change_reason' => 'required|string|max:500',
                ], [
                        'change_reason.required' => 'Vui lòng nhập lý do thay đổi.',
                        'change_reason.max' => 'Lý do thay đổi tối đa 500 ký tự.',
                        //'intermediate_code.required' => 'Vui lòng nhập mã bán thành phẩm.',
                        'intermediate_code.unique' => 'Mã bán thành phẩm đã tồn tại.',
                        'product_name_id.required' => 'Vui lòng chọn tên sản phẩm',
                        'dosage_id.required' => 'Vui lòng chọn dạng bào chế',
                        'batch_size.required' => 'Vui lòng nhập cỡ lô',
                        'batch_qty.required' => 'Vui lòng nhập cỡ lô',
                        'unit_batch_qty.required' => 'Vui lòng chọn đơn vị ',
                        'product_group.*.in' => 'Phân loại sản phẩm không hợp lệ.'
                ] + $splitMessages);

                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                }
                $dosage_name = DB::table('dosage')->where('id', $request->dosage_id)->value('name');
                if (Str::contains(Str::lower($dosage_name), ['phim', 'nang'])) {
                        $weight_2 = true;
                } else {
                        $weight_2 = false;
                }

                if (session('user')['production_code'] == 'PXTN' && $request->has_packaging_process == '1') {
                        $weight_2 = 2;
                }

                // Lấy mã BTP đang lưu để tìm các mã TP gắn với nó (ô mã trên form là readonly nên mã không đổi).
                $intermediate_code = DB::table('intermediate_category')->where('id', $request->id)->value('intermediate_code');

                // Sửa cỡ lô BTP và đồng bộ cỡ lô cho các mã TP phải cùng thành công hoặc cùng huỷ.
                $relinked = 0;
                $synced = DB::transaction(function () use ($request, $weight_2, $intermediate_code, &$relinked) {

                        $this->logHistory($request->id);

                        DB::table('intermediate_category')->where('id', $request->id)->update([

                                'intermediate_code' => $request->intermediate_code,
                                'product_name_id' => $request->product_name_id,
                                'batch_size' => $request->batch_size,
                                'unit_batch_size' => $request->unit_batch_size,
                                'batch_qty' => $request->batch_qty,
                                'unit_batch_qty' => $request->unit_batch_qty,

                                'dosage_id' => $request->dosage_id,
                                'weight_1' => $this->splitStageValue($request, 'weight_1'),
                                'weight_1_names' => $this->splitNames($request, 1),
                                'weight_2' => $weight_2,
                                'prepering' => $this->splitStageValue($request, 'prepering'),
                                'prepering_names' => $this->splitNames($request, 3),
                                'prepering_parallel' => $this->splitParallel($request, 3),
                                'blending' => $this->splitStageValue($request, 'blending'),
                                'blending_names' => $this->splitNames($request, 4),
                                'blending_parallel' => $this->splitParallel($request, 4),
                                'forming' => $request->has('forming_chk') ? ($request->forming ?? '1') : '0',
                                'coating' => $request->has('coating_chk') ? ($request->coating ?? '1') : '0',

                                'quarantine_total' => $request->quarantine_total ?? 0,
                                'quarantine_weight' => $request->quarantine_weight ?? 0,
                                'quarantine_preparing' => $request->quarantine_preparing ?? 0,
                                'quarantine_dry_granule' => $this->dryGranuleQuarantine($request),
                                'quarantine_blending' => $request->quarantine_blending ?? 0,
                                'quarantine_forming' => $request->quarantine_forming ?? 0,
                                'quarantine_coating' => $request->quarantine_coating ?? 0,
                                'quarantine_time_unit' => $request->quarantine_time_unit === "on" ? true : false,

                                'deparment_code' => session('user')['production_code'],
                                'pharmacist_id' => $request->pharmacist_id ?: null,
                                'product_group' => ProductGroup::toStorage($request->input('product_group', [])),
                                'change_reason' => trim($request->change_reason),
                                'prepared_by' => session('user')['fullName'],
                                'prepared_by_id' => session('user')['userId'],
                                // Sửa xong phải chờ Scheduler phân xưởng [Chấp nhận] lại (IntermediateApproval)
                                'approved' => 0,
                                'approved_by' => null,
                                'approved_at' => null,
                                'updated_at' => now(),
                        ]);

                        $this->syncSplitNames($request, $intermediate_code);

                        // Lô đã Gửi chưa chạy PC / THT: nối lại các lần theo ô Song song / Nối tiếp vừa lưu
                        foreach ([3, 4] as $splitStage) {
                                $relinked += WeighSplit::relinkCategory($intermediate_code, $splitStage, (bool) $this->splitParallel($request, $splitStage));
                        }

                        return $this->syncFinishedProductBatch($intermediate_code, $request->batch_qty, $request->unit_batch_qty, trim($request->change_reason));
                });

                IntermediateApproval::notifyPending($intermediate_code, 'cập nhật');

                $message = 'Đã cập nhật thành công! Danh mục chờ Scheduler phân xưởng Chấp nhận trước khi được sử dụng.';
                if ($synced > 0) {
                        $message .= ' Đã cập nhật cỡ lô cho ' . $synced . ' mã thành phẩm tương ứng.';
                }
                if ($relinked > 0) {
                        $message .= ' Đã nối lại ' . $relinked . ' dòng lịch PC / THT của các lô đã gửi theo chế độ Song song / Nối tiếp; lô đã có lịch nên sắp lại để giờ chạy theo cách nối mới.';
                }

                return redirect()->back()->with('success', $message);
        }

        /**
         * Biệt trữ cốm sửa hạt khô đi kèm công đoạn Pha Chế: bỏ chọn Pha Chế hoặc để trống thì lưu null.
         */
        private function dryGranuleQuarantine(Request $request)
        {
                if (!$request->has('prepering_chk') || !$request->filled('quarantine_dry_granule')) {
                        return null;
                }

                return (float) $request->quarantine_dry_granule;
        }

        /**
         * Cỡ lô của mã TP luôn bằng cỡ lô của mã BTP tương ứng, nên sửa cỡ lô bên BTP
         * thì mọi mã TP đang gắn với mã BTP đó phải đổi theo.
         * Cỡ lô theo khối lượng (batch_size) không cần đồng bộ: danh mục thành phẩm
         * không lưu cột này mà lấy trực tiếp từ intermediate_category khi hiển thị.
         * Bỏ qua các dòng đã huỷ (cancel = 1) vì đó là dữ liệu không còn dùng.
         *
         * @return int Số mã TP đã được cập nhật
         */
        private function syncFinishedProductBatch($intermediate_code, $batch_qty, $unit_batch_qty, $reason = null)
        {
                if (empty($intermediate_code)) {
                        return 0;
                }

                $products = DB::table('finished_product_category')
                        ->where('intermediate_code', $intermediate_code)
                        ->where('cancel', 0)
                        ->get();

                $synced = 0;

                foreach ($products as $product) {
                        // Chỉ ghi lịch sử và cập nhật những dòng thực sự lệch cỡ lô.
                        if ((float) $product->batch_qty == (float) $batch_qty && (string) $product->unit_batch_qty === (string) $unit_batch_qty) {
                                continue;
                        }

                        $history = (array) $product;
                        $history['category_id'] = $history['id'];
                        unset($history['id']);
                        DB::table('finished_product_category_history')->insert($history);

                        DB::table('finished_product_category')->where('id', $product->id)->update([
                                'batch_qty' => $batch_qty,
                                'unit_batch_qty' => $unit_batch_qty,
                                'change_reason' => Str::limit('Đồng bộ cỡ lô theo BTP ' . $intermediate_code . ($reason ? ': ' . $reason : ''), 497),
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(),
                        ]);

                        $synced++;
                }

                return $synced;
        }

        public function deActive(Request $request)
        {

                // Vô hiệu hóa (hoặc hủy mã giả định) bắt buộc có lý do; kích hoạt lại thì không cần
                $reason = trim((string) $request->deactive_reason);
                $isDeactivating = $request->IsHypothesis == 1 || $request->active;
                if ($isDeactivating && $reason === '') {
                        return redirect()->back()->with('error', 'Vui lòng nhập lý do vô hiệu hóa.');
                }
                if (mb_strlen($reason) > 480) {
                        return redirect()->back()->with('error', 'Lý do vô hiệu hóa tối đa 480 ký tự.');
                }

                $this->logHistory($request->id);

                if ($request->IsHypothesis == 1) {
                        DB::table('intermediate_category')->where('id', $request->id)->update([
                                'cancel' => 1,
                                'change_reason' => 'Hủy mã giả định: ' . $reason,
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(),
                        ]);
                } else {
                        DB::table('intermediate_category')->where('id', $request->id)->update([
                                'Active' => !$request->active,
                                'change_reason' => $request->active ? 'Vô hiệu hóa: ' . $reason : 'Kích hoạt lại',
                                'prepared_by' => session('user')['fullName'],
                                'updated_at' => now(),
                        ]);
                }

                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }

        public function recipe(Request $request)
        {

                $datas = collect();

                if ($request->IsHypothesis != 1) {
                        $datas = DB::connection('mms')
                                ->table('yfBOM_BOMItemHP')
                                ->where('PrdID', $request->intermediate_code)
                                ->where('Revno', function ($q) use ($request) {
                                        $q->selectRaw('MAX(Revno)')
                                                ->from('yfBOM_BOMItemHP')
                                                ->where('PrdID', $request->intermediate_code);
                                })
                                ->distinct()
                                ->orderBy('PrdStage')
                                ->orderBy('MatID')
                                ->get();
                }

                // Mã chưa có công thức chính thức trên MMS thì dùng công thức giả định của danh mục.
                // Không có product_caterogy_id nghĩa là bên gọi chỉ muốn tra đúng công thức MMS
                // (ví dụ nút "lấy công thức từ MMS" trong màn hình tạo công thức giả định).
                if ($datas->isEmpty() && $request->filled('product_caterogy_id')) {
                        $datas = DB::table('bom_item')
                                ->select([
                                        'code as MatID',
                                        'name as MaterialName',
                                        'qty as MatQty',
                                        'uom',
                                        'Revno'
                                ])
                                ->where('active', 1)
                                ->where('product_caterogy_id', $request->product_caterogy_id)
                                // id của intermediate_category và finished_product_category có thể trùng nhau,
                                // mat_par_type là thứ tách công thức nguyên liệu (0) khỏi công thức bao bì (1).
                                ->when($request->filled('mat_par_type'), function ($q) use ($request) {
                                        return $q->where('mat_par_type', $request->mat_par_type);
                                })
                                ->get();
                }

                return response()->json($datas);
        }

        public function getMaterialName(Request $request)
        {
                $matId = trim($request->mat_id);
                if (empty($matId)) {
                        return response()->json(['success' => false, 'message' => 'Missing mat_id']);
                }

                try {
                        $material = DB::connection('mms')
                                ->table('mstmaterial')
                                ->where('MatID', $matId)
                                ->first();

                        if ($material) {
                                return response()->json(['success' => true, 'mat_name' => $material->MatNM, 'mat_uom' => $material->MatUOM]);
                        }
                        return response()->json(['success' => false, 'message' => 'Not found']);
                } catch (\Exception $e) {
                        return response()->json(['success' => false, 'message' => $e->getMessage()]);
                }
        }
}
