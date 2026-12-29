<?php

namespace App\Http\Controllers\Pages\MaterData;

use App\Http\Controllers\Controller;
use App\Services\RoomOccupancyService;
use App\Support\Stage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{

        /**
         * Thứ tự công đoạn trên trang (theo dòng chảy sản xuất): ĐGTC (10) đứng ngay sau ĐGSC (7),
         * Bảo Trì (8) và Sự Kiện Khác (9) xuống cuối. Mã lạ (nếu có) xếp sau cùng.
         */
        public const STAGE_ORDER = [1, 2, 3, 4, 5, 6, 7, 10, 8, 9];

        public function index()
        {
                $production = session('user')['production_code'];
                $datas = DB::table('room')->where('deparment_code', $production)->orderBy('stage_code', 'asc')->orderBy('order_by', 'asc')->get();
                $stages = DB::table('stages')->get();

                // Trang chia theo phân xưởng (tab) → công đoạn (khối). Tab đổi phân xưởng của phiên như menu trái.
                $roomCounts = DB::table('room')
                        ->select('deparment_code', DB::raw('count(*) as total'), DB::raw('sum(active) as active'))
                        ->groupBy('deparment_code')->get()->keyBy('deparment_code');
                $productions = DB::table('production')->orderBy('id')->get(['code', 'name'])
                        ->map(function ($p) use ($roomCounts) {
                                $p->total = (int) ($roomCounts[$p->code]->total ?? 0);
                                $p->active = (int) ($roomCounts[$p->code]->active ?? 0);
                                return $p;
                        });

                $stageNames = $stages->pluck('name', 'code');
                $rank = array_flip(self::STAGE_ORDER);
                $stageSections = $datas->groupBy('stage_code')
                        ->map(fn ($rooms, $code) => (object) [
                                'code' => (int) $code,
                                'name' => $stageNames[$code] ?? ($rooms->first()->stage ?? ('Công đoạn ' . $code)),
                                'rooms' => $rooms->values(),
                                'active' => $rooms->where('active', 1)->count(),
                        ])
                        ->sortBy(fn ($s) => [$rank[$s->code] ?? 100, $s->code])
                        ->values();
                $stage_groups = DB::table('stage_groups')->get();
                $blister_types = DB::table('blister_type')->where('active', true)->get();
                session()->put(['title' => 'DỮ LIỆU GỐC - PHÒNG SẢN XUẤT']);
                $historyCounts = DB::table('room_history')->select('room_id', DB::raw('count(*) as total'))->groupBy('room_id')->get()->keyBy('room_id');

                // Liên kết ĐGSC (7) → ĐGTC (10): dòng room_links có phòng nguồn ĐGSC (PC→THT có nguồn Pha Chế, quản lý ở trang Liên Kết Phòng)
                $packLinks = DB::table('room_links as l')
                        ->join('room as s', 's.id', '=', 'l.source_room_id')
                        ->join('room as t', 't.id', '=', 'l.target_room_id')
                        ->where('s.deparment_code', $production)
                        ->where('s.stage_code', Stage::PRIMARY_PACKAGING)
                        ->where('t.stage_code', Stage::SECONDARY_PACKAGING)
                        ->where('l.active', 1)
                        ->orderBy('t.order_by')->orderBy('t.code')
                        ->get(['l.source_room_id', 'l.target_room_id', 's.code as source_code', 't.code as target_code', 't.name as target_name']);
                $dgtcRooms = $datas->where('stage_code', Stage::SECONDARY_PACKAGING)->where('active', 1)->values();

        return view('pages.materData.room.list', [
                        'datas' => $datas,
                        'stages' => $stages,
                        'stage_groups' => $stage_groups,
                        'blister_types' => $blister_types
                , 'historyCounts' => $historyCounts,
                        'linksBySource' => $packLinks->groupBy('source_room_id'),
                        'linksByTarget' => $packLinks->groupBy('target_room_id'),
                        'dgtcRooms' => $dgtcRooms,
                        'productions' => $productions,
                        'stageSections' => $stageSections,
                        'blisterTypeNames' => $blister_types->pluck('name', 'code'),
                ]);
        }

        /**
         * Lưu các khu ĐGTC (10) nhận hàng từ một phòng ĐGSC (7): thay toàn bộ liên kết của phòng nguồn bằng danh sách đã chọn.
         * Một phòng ĐGSC có thể đi nhiều khu (vd S64 → KV15, KV16), một khu nhận từ nhiều phòng.
         */
        public function packagingLinks(Request $request)
        {
                if (! user_has_permission(session('user')['userId'], 'materData_room_update', 'boolean')) {
                        return redirect()->back()->with('error', 'Bạn không có quyền cập nhật phòng sản xuất.');
                }

                $production = session('user')['production_code'];
                $source = DB::table('room')->where('id', $request->source_room_id)
                        ->where('deparment_code', $production)->where('stage_code', Stage::PRIMARY_PACKAGING)->first();
                if (! $source) {
                        return redirect()->back()->with('error', 'Phòng nguồn không phải phòng ĐGSC của phân xưởng đang chọn.');
                }

                $targetIds = DB::table('room')->whereIn('id', array_map('intval', (array) $request->input('target_room_ids', [])))
                        ->where('deparment_code', $production)->where('stage_code', Stage::SECONDARY_PACKAGING)
                        ->pluck('id')->all();

                // Hình thức chuyển sang ĐGTC (App\Support\PackagingFlow): 1 = Online (song song), 0 = Offline (ĐGSC xong mới sang ĐGTC)
                $online = (string) $request->input('secondary_online', (string) ($source->secondary_online ?? 1)) === '0' ? 0 : 1;

                DB::transaction(function () use ($source, $targetIds, $online) {
                        DB::table('room')->where('id', $source->id)->update(['secondary_online' => $online, 'updated_at' => now()]);

                        // Chỉ đụng liên kết sang phòng ĐGTC; giữ nguyên liên kết khác (nếu có) của phòng này
                        DB::table('room_links')->where('source_room_id', $source->id)
                                ->whereIn('target_room_id', DB::table('room')->where('stage_code', Stage::SECONDARY_PACKAGING)->select('id'))
                                ->whereNotIn('target_room_id', $targetIds ?: [0])
                                ->delete();

                        $existing = DB::table('room_links')->where('source_room_id', $source->id)
                                ->whereIn('target_room_id', $targetIds ?: [0])->pluck('target_room_id')->all();
                        DB::table('room_links')->where('source_room_id', $source->id)
                                ->whereIn('target_room_id', $targetIds ?: [0])->update(['active' => 1, 'updated_at' => now()]);

                        $rows = [];
                        foreach (array_diff($targetIds, $existing) as $tid) {
                                $rows[] = ['source_room_id' => $source->id, 'target_room_id' => $tid, 'active' => 1, 'created_at' => now(), 'updated_at' => now()];
                        }
                        if ($rows) {
                                DB::table('room_links')->insert($rows);
                        }
                });

                return redirect()->back()->with('success', 'Đã lưu liên kết ĐGTC (' . ($online ? 'Online' : 'Offline') . ') của phòng ' . $source->code . '!');
        }

        public function store(Request $request)
        {


                $validator = Validator::make($request->all(), [
                        'code' => 'required|unique:room,code',
                        'name' => 'required|unique:room,name',
                        'stage_code' => 'required',
                        'production_group' => 'required',
                        'main_equiment_name' => 'required',
                        'capacity' => 'required',
                ], [
                        'code.required' => 'Vui lòng nhập nhập mã phòng sản xuất',
                        'code.unique' => 'Mã sản phẩm đã tồn tại trong hệ thống',
                        'name.required' => 'Vui lòng nhập tên phòng sản xuất',
                        'name.unique' => 'Tên Phòng đã tồn tại trong hệ thống',
                        'stage_code.required' => 'Vui lòng chọn công đoạn',
                        'production_group.required' => 'Vui lòng nhập tổ quản lý',
                        'main_equiment_name.required' => 'Vui lòng nhập tên thiết bị chính ',
                        'capacity.required' => 'Vui lòng nhập công suất máy',

                ]);

                $this->checkMachineType($validator, $request->stage_code, $request->blister_type_code);
                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
                }

                $stage_code = DB::table('stages')->where('code', $request->stage_code)->pluck('name');
                $order_by =  DB::table('room')->where('stage_code', $request->stage_code)->count('name');

                DB::table('room')->insert([
                        'order_by' =>  $order_by ?? 0 + 1,
                        'code' => $request->code,
                        'name' => $request->name,
                        'stage' =>  $stage_code[0],
                        'capacity' => $request->capacity == 0 ? null : $request->capacity,
                        'main_equiment_name' => $request->main_equiment_name,
                        'stage_code' => $request->stage_code,
                        'group_code' => $request->stage_code,
                        'production_group' => $request->production_group,
                        'blister_type_code' => $this->machineTypeFor($request->stage_code, $request->blister_type_code),
                        'deparment_code' => session('user')['production_code'],
                        'active' => true,
                        'only_maintenance' => (int) $request->stage_code === Stage::MAINTENANCE ? 1 : 0,
                        'print_packaging' => $this->printFlagFor($request->stage_code, $request->print_packaging),
                        'prepareBy' => session('user')['fullName'],
                        'created_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Đã thêm thành công!');
        }

        public function update(Request $request)
        {

                $validator = Validator::make($request->all(), [
                        //'name' => 'required',
                        'main_equiment_name' => 'required',
                        'capacity' => 'required',
                        //'stage_code' => 'required',
                        //'production_group' => 'required',
                ], [
                        //'code.required' => 'Vui lòng nhập mã phòng sản xuất',
                        //'code.unique' => 'Mã sản phẩm đã tồn tại trong hệ thống',
                        //'name.required' => 'Vui lòng nhập tên phòng sản xuất',
                        // 'name.required' => 'Tên Phòng đã tồn tại trong hệ thống',
                        // 'stage_code.required' => 'Vui lòng chọn công đoạn',
                        // 'production_group.required' => 'Vui lòng nhập tổ quản lý',
                        'main_equiment_name.required' => 'Vui lòng nhập tên thiết bị chính ',
                        'capacity.required' => 'Vui lòng nhập công suất máy',

                ]);

                $room = DB::table('room')->where('code', $request->code)->first();
                $this->checkMachineType($validator, $room->stage_code ?? null, $request->blister_type_code);
                $printFlag = $this->printFlagFor($room->stage_code ?? null, $request->print_packaging);
                $this->checkPrintFlag($validator, $room, $printFlag);
                if ($validator->fails()) {
                        return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
                }

        if ($room) {$this->logHistory($room->id);}
        DB::table('room')->where('code', $request->code)->update([

                        'main_equiment_name' => $request->main_equiment_name,
                        'capacity' => $request->capacity,
                        'blister_type_code' => $this->machineTypeFor($room->stage_code, $request->blister_type_code),
                        // Phòng gói đầu: số lô sản xuất giữ phòng cùng lúc ở Thực Thi Sản Xuất (1, 2 hoặc không giới hạn)
                        'max_parallel' => $request->filled('max_parallel')
                                && array_key_exists((int) $request->max_parallel, RoomOccupancyService::PARALLEL_OPTIONS)
                                ? (int) $request->max_parallel : ($room->max_parallel ?? 1),
                        'print_packaging' => $printFlag,

                        'prepareBy' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Cập nhật thành công!');
        }

        public function deActive(Request $request)
        {
                $this->logHistory($request->id);
                DB::table('room')->where('id', $request->id)->update([
                        'active' => !$request->active,
                        'prepareBy' => session('user')['fullName'],
                        'updated_at' => now(),
                ]);
                return redirect()->back()->with('success', 'Vô Hiệu Hóa thành công!');
        }

    /**
     * Loại máy (Dữ Liệu Gốc › Nhóm Máy) chỉ khai cho phòng Định Hình (5) và Đóng Gói (7).
     * Phòng ĐH có loại máy => được kiểm soát trùng khuôn Định Hình; phòng ĐG lọc khuôn ép vỉ theo loại máy.
     */
    protected function machineTypeFor($stageCode, $typeCode)
    {
        return in_array((int) $stageCode, [5, 7], true) && $typeCode !== null && $typeCode !== '' ? (int) $typeCode : null;
    }

    /** "Phòng in BB" (28/12/2026): chỉ phòng ĐGSC (7) gắn được; chỉ phòng gắn cờ mới khai được định mức In Bao Bì (11) */
    protected function printFlagFor($stageCode, $flag): int
    {
        return (int) $stageCode === Stage::PRIMARY_PACKAGING && $flag ? 1 : 0;
    }

    /** Bỏ cờ khi phòng còn định mức In Bao Bì đang dùng hoặc còn lô in chưa xong trên lịch: chặn, nếu không lô in kẹt ở phòng */
    protected function checkPrintFlag($validator, $room, int $flag): void
    {
        $validator->after(function ($v) use ($room, $flag) {
            if (! $room || $flag || ! (int) ($room->print_packaging ?? 0)) {
                return;
            }
            $quotas = DB::table('quota')->where('room_id', $room->id)->where('stage_code', Stage::PRINT_PACKAGING)->where('active', 1)->count();
            $lots = DB::table('stage_plan')->where('resourceId', $room->id)->where('stage_code', Stage::PRINT_PACKAGING)
                ->where('active', 1)->where('finished', 0)->whereNotNull('start')->count();
            if ($quotas || $lots) {
                $v->errors()->add('print_packaging', 'Chưa bỏ được "Phòng in BB": phòng còn '
                    . implode(' và ', array_filter([$quotas ? $quotas . ' định mức In Bao Bì đang dùng' : null, $lots ? $lots . ' lô in chưa xong trên lịch' : null])) . '.');
            }
        });
    }

    protected function checkMachineType($validator, $stageCode, $typeCode)
    {
        $validator->after(function ($v) use ($stageCode, $typeCode) {
            $code = $this->machineTypeFor($stageCode, $typeCode);
            if ($code === null) {
                return;
            }
            $ok = DB::table('blister_type')->where('code', $code)->where('stage_code', (int) $stageCode)->where('active', 1)->exists();
            if (! $ok) {
                $v->errors()->add('blister_type_code', 'Loại máy không thuộc công đoạn của phòng hoặc đã ngưng hoạt động.');
            }
        });
    }

    public function logHistory($id)
    {
        $current = DB::table('room')->where('id', $id)->first();
        if ($current) {
            $data = (array) $current;
            $data['room_id'] = $data['id'];
            unset($data['id']);
            // Chỉ chép cột room_history có: room thêm cột (vd require_mold 05/11/2026) mà bảng lịch sử
            // chưa có thì insert lỗi "Unknown column" và mọi lần sửa phòng đều hỏng.
            $columns = \Illuminate\Support\Facades\Schema::getColumnListing('room_history');
            DB::table('room_history')->insert(array_intersect_key($data, array_flip($columns)));
        }
    }

    public function history(Request $request)
    {
        $histories = DB::table('room_history')
            ->where('room_id', $request->id)
            ->orderBy('id', 'desc')
            ->get();
            
        $current = DB::table('room')->where('id', $request->id)->first();

        return response()->json([
            'current' => $current,
            'history' => $histories
        ]);
    }

}