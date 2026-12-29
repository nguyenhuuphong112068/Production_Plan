<?php

namespace App\Http\Controllers\Pages\Schedual;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Services\RoomOccupancyService;
use App\Services\SchedulingLock;
use App\Support\Stage;
use App\Support\WeighSplit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

//use Illuminate\Support\Facades\Log;

class SchedualFinisedController extends Controller
{
        public function index(Request $request)
        {

                $stage_code = $request->stage_code ?? 1;

                $production = session('user')['production_code'];

                $now = now()->format('Y-m-d H:i:s');

                // 🔹 1. Lấy dữ liệu mới nhất cho mỗi stage_plan_id
                $datas = DB::table('stage_plan as sp')
                        ->leftJoin(
                                DB::raw("
                                (
                                SELECT 
                                        t.stage_plan_id,
                                        GROUP_CONCAT(
                                        CONCAT(
                                                '(', t.rownum, ') ',
                                                DATE_FORMAT(t.`start`, '%H:%i %d/%m'),
                                                ' - ',
                                                DATE_FORMAT(t.`end`, '%H:%i %d/%m'),
                                                ' = ',
                                                FORMAT(t.`yield`, 2)
                                        )
                                        ORDER BY t.`start`
                                        SEPARATOR '<br>'
                                        ) as confirmed,

                                         -- ✅ Tổng sản lượng
                                        ROUND(SUM(t.`yield`), 2) as total_confirmed,
                                        MAX(t.`end`) as max_yield_end
                                FROM (
                                        SELECT 
                                        y.stage_plan_id,
                                        y.`start`,
                                        y.`end`,
                                        y.`yield`,
                                        @rownum := IF(@current_sp = y.stage_plan_id, @rownum + 1, 1) as rownum,
                                        @current_sp := y.stage_plan_id
                                        FROM yields y
                                        JOIN (SELECT @rownum := 0, @current_sp := 0) vars
                                        WHERE y.`start` IS NOT NULL 
                                        AND y.`end` IS NOT NULL
                                        ORDER BY y.stage_plan_id, y.`start`
                                ) t
                                GROUP BY t.stage_plan_id
                                ) as y
                                "),
                                'sp.id',
                                '=',
                                'y.stage_plan_id'
                        )
                        ->select(
                                'sp.*',
                                'room.name as room_name',
                                'room.code as room_code',
                                'room.stage as stage',
                                DB::raw("COALESCE(plan_master.actual_batch, plan_master.batch) AS batch"),
                                'plan_master.actual_batch',
                                'plan_master.expected_date',
                                'plan_master.is_val',
                                'plan_master.excess_pro_return_lot',
                                'finished_product_category.intermediate_code',
                                'finished_product_category.finished_product_code',
                                'finished_product_category.batch_qty',
                                'finished_product_category.unit_batch_qty',
                                'product_name.name as product_name',
                                'market.code as market',
                                // ✅ confirmed yield
                                DB::raw("COALESCE(y.confirmed,'') as confirmed"),
                                DB::raw("COALESCE(y.total_confirmed,0) as total_confirmed"),
                                'y.max_yield_end'
                        )
                        ->leftJoin('room', 'sp.resourceId', '=', 'room.id')
                        ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
                        ->leftJoin('finished_product_category', 'sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', '=', 'intermediate_category.intermediate_code')
                        ->leftJoin('product_name', 'intermediate_category.product_name_id', '=', 'product_name.id')
                        ->leftJoin('market', 'finished_product_category.market_id', '=', 'market.id')
                        ->where('sp.stage_code', $stage_code)
                        ->where('sp.active', 1)
                        ->where('sp.deparment_code', $production)

                        // 🔹 Chỉ hiển thị lô đã Nhận phòng (trang Thực Thi Sản Xuất / Nhận – Trả Phòng)
                        ->whereNotNull('sp.actual_start')

                        // 🔹 finished logic
                        ->where(function ($q) {
                                $q->where('sp.finished', 0)
                                        ->orWhere(function ($q2) {
                                                $q2->where('sp.finished', 1)
                                                        ->whereNull('sp.actual_start_clearning');
                                        });
                        })

                        // 🔹 Lô cần xác nhận hoàn thành (chưa xác nhận SX mà lịch lý thuyết đã kết thúc)
                        //    lên đầu, lô có end gần now nhất trước; các lô còn lại giữ thứ tự theo start
                        ->orderByRaw('CASE WHEN sp.finished = 0 AND sp.`end` < ? THEN 0 ELSE 1 END', [$now])
                        ->orderByRaw('CASE WHEN sp.finished = 0 AND sp.`end` < ? THEN sp.`end` END DESC', [$now])
                        ->orderBy('sp.start')
                        ->get();

                // PC / THT nhiều lần (11/12/2026): chỉ PHẦN CHÍNH (khối lượng lớn nhất, bằng nhau lấy lần sau cùng) xác nhận hoàn
                // thành với 100% cỡ lô; sự kiện con không hiện ở đây, tự hoàn thành lúc Trả phòng (RoomOccupancyService::release)
                $mainParts = WeighSplit::mainParts($datas->whereNotNull('weigh_name')->pluck('plan_master_id')->all(), (int) $stage_code);
                if ($mainParts) {
                        $datas = $datas->reject(fn($d) => isset($mainParts[(int) $d->plan_master_id])
                                && (int) $mainParts[(int) $d->plan_master_id]['main']->id !== (int) $d->id)->values();
                        foreach ($datas as $data) {
                                if ($info = $mainParts[(int) $data->plan_master_id] ?? null) {
                                        $data->Theoretical_yields = $info['full'];
                                        $data->split_subs = $info['parts']->where('id', '!=', $data->id)
                                                ->map(fn($p) => $p->weigh_name . ((int) $p->finished ? ' ✓' : ''))->values()->all();
                                }
                        }
                }

                foreach ($datas as $data) {
                        $data->need_confirm = !$data->finished && $data->end && $data->end < $now;
                        $data->lost_schedule = self::lostSchedule($data);
                }
                $suggestRooms = $this->suggestedRooms($datas->filter(fn($d) => $d->lost_schedule && !$d->resourceId));
                foreach ($datas as $data) {
                        $data->suggest_room = $suggestRooms[$data->id] ?? null;
                }

                //dd ($datas);

                $stages = DB::table('stage_plan')
                        ->select(
                                'stage_plan.stage_code',
                                DB::raw("
                        CASE 
                                WHEN stage_plan.stage_code = 2 THEN 'Cân Nguyên Liệu Khác'
                                WHEN stage_plan.stage_code = 11 THEN 'In Bao Bì'
                                ELSE room.stage
                        END AS stage
                        ")
                        )
                        ->selectRaw('(room.deparment_code = ?) AS own_room', [$production])
                        ->leftJoin('room', 'stage_plan.stage_code', '=', 'room.stage_code')
                        ->where('stage_plan.deparment_code', $production)
                        // Sự Kiện Khác (9): Trả phòng ở trang Thực Thi Sản Xuất tự xác nhận hoàn thành, không có ở trang này
                        ->where('stage_plan.stage_code', '!=', 9)
                        ->distinct()
                        ->orderBy('stage_plan.stage_code')
                        ->get()
                        // Mỗi công đoạn 1 tab: phòng các phân xưởng ghi tên công đoạn khác nhau (vd 7 "ĐGSC" / "ĐGSC-ĐGTC",
                        // 10 "ĐGTC" / khu bảo trì) → lấy tên theo phòng của phân xưởng đang xem
                        ->sortBy([['stage_code', 'asc'], ['own_room', 'desc']])
                        ->unique('stage_code')
                        ->values();



                //dd ($stages);

                $stageCode = $request->input('stage_code', optional($stages->first())->stage_code);
                // 🔹 Cân NL Khác (stage 2): xưởng nào có phòng riêng stage 2 thì hiện thêm,
                // xưởng không có thì vẫn dùng phòng cân của stage 1
                $room_stages = DB::table('room')
                        ->when(
                                $stage_code == 2,
                                fn($q) => $q->whereIn('stage_code', [1, 2]),
                                // In Bao Bì (11): phòng ĐGSC gắn cờ "Phòng in BB"
                                fn($q) => Stage::isPrintPackaging($stage_code)
                                        ? $q->where('stage_code', Stage::PRIMARY_PACKAGING)->where('print_packaging', 1)
                                        : $q->where('stage_code', $stage_code)
                        )
                        ->where('deparment_code', $production)
                        ->where('active', 1)
                        ->orderBy('order_by')
                        ->get();


                //dd ($datas);
                session()->put(['title' => 'XÁC NHẬN HOÀN THÀNH LÔ SẢN XUẤT']);
                return view('pages.Schedual.finised.list', [

                        'datas' => $datas,
                        'stages' => $stages,
                        'stageCode' => $stageCode,
                        'room_stages' => $room_stages
                        //'quarantine_room' => $quarantine_room

                ]);
        }

        /**
         * Lô đã xác nhận sản xuất (✓, finished = 1) nhưng mất lịch lý thuyết / phòng do Xoá lịch về sau (lỗi cũ trước 13/10/2026):
         * vẫn mở để xác nhận tiếp (user yêu cầu 01/12/2026), thiếu phòng thì chọn lại. Công đoạn cân (1, 2) vốn không bị khóa.
         * Lô chưa ✓ mà chưa sắp lịch vẫn khóa như cũ.
         */
        private static function lostSchedule(object $plan): bool
        {
                return in_array((int) $plan->stage_code, Stage::PRODUCTION, true)
                        && (int) $plan->finished === 1 && $plan->actual_start
                        && (!$plan->start || !$plan->resourceId);
        }

        /**
         * Phòng gợi ý cho lô mất phòng: phòng ở phiên bản lịch gần nhất trước lúc bấm ✓ (không có thì phiên bản cuối cùng).
         *
         * @return array<int, int> stage_plan id => room id
         */
        private function suggestedRooms($plans): array
        {
                if ($plans->isEmpty()) {
                        return [];
                }

                $history = DB::table('stage_plan_history')
                        ->whereIn('stage_plan_id', $plans->pluck('id')->all())
                        ->whereNotNull('resourceId')
                        ->orderBy('id')
                        ->get(['stage_plan_id', 'resourceId', 'schedualed_at'])
                        ->groupBy('stage_plan_id');

                return $plans->mapWithKeys(function ($p) use ($history) {
                        $rows = $history->get($p->id, collect());
                        $row = $rows->filter(fn($h) => $h->schedualed_at && $h->schedualed_at <= $p->finished_date)->last() ?? $rows->last();

                        return [$p->id => $row ? (int) $row->resourceId : null];
                })->filter()->all();
        }

        /**
         * Tìm lô sản xuất khác bị trùng giờ (overlap) với khoảng [$start, $end] trên cùng
         * một phòng/nguồn lực (resourceId) và cùng công đoạn (stage_code), chỉ dựa vào
         * thời gian thực tế (actual_*).
         *
         * Không kiểm tra ở stage_code 1 (Cân NL), 2 (Cân NL Khác), 3 (Pha Chế), 4 (Trộn Hoàn Tất).
         * Không tính là trùng với các lịch Bảo Trì/Hiệu Chuẩn (stage_code = 8) vì khác stage_code.
         *
         * @return object|null Bản ghi stage_plan bị trùng, hoặc null nếu không trùng / không cần kiểm tra.
         */
        private function overlapConflict($resourceId, $excludeId, ?Carbon $start, ?Carbon $end)
        {
                // Ô datetime-local đang gõ dở năm (0002, 0020, 0026...) sẽ tạo khoảng dài hàng nghìn năm, trùng mọi lô của phòng
                if (!$resourceId || !$start || !$end || $start->year < 2000 || $end->year < 2000) {
                        return null;
                }

                $stage_code = DB::table('room')
                        ->where('id', $resourceId)
                        ->value('stage_code');

                if (in_array((int) $stage_code, [1, 2, 3, 4], true)) {
                        return null;
                }

                return DB::table('stage_plan as sp')
                        ->select(
                                'sp.id',
                                'sp.title',
                                'sp.actual_start',
                                'sp.actual_end',
                                'sp.actual_end_clearning'
                        )
                        ->where('sp.resourceId', $resourceId)
                        ->where('sp.stage_code', $stage_code)
                        ->where('sp.active', 1)
                        ->whereNotNull('sp.actual_start')
                        ->whereNotNull('sp.actual_end')
                        ->when($excludeId, fn($q) => $q->where('sp.id', '!=', $excludeId))
                        ->where('sp.actual_start', '<', $end)
                        ->whereRaw('COALESCE(sp.actual_end_clearning, sp.actual_end) > ?', [$start])
                        ->first();
        }

        /**
         * Endpoint AJAX: kiểm tra trùng giờ trong lúc người dùng đang nhập (cảnh báo, chưa chặn lưu).
         */
        public function checkOverlap(Request $request)
        {
                $start = $request->start ? Carbon::parse($request->start) : null;
                $end   = $request->end ? Carbon::parse($request->end) : null;
                $resourceId = $request->resourceId;

                // Giống store(): lô đã Nhận phòng thì BĐSX + phòng lấy từ CSDL (có giây). Ô datetime-local chỉ tới phút,
                // lô nhận phòng ngay sau khi lô trước trả (10:52:14 vs trả 10:52:02) sẽ bị cắt thành 10:52:00 → báo trùng giả.
                if ($request->id && $start && $request->pairStart !== 'start_clearning') {
                        $current = DB::table('stage_plan')->where('id', $request->id)->first(['resourceId', 'actual_start']);
                        if ($current && $current->actual_start) {
                                $start = Carbon::parse($current->actual_start);
                                $resourceId = $current->resourceId ?: $resourceId;
                        }
                }

                $conflict = $this->overlapConflict($resourceId, $request->id, $start, $end);

                return response()->json([
                        'overlap'  => (bool) $conflict,
                        'conflict' => $conflict,
                ]);
        }

        public function store(Request $request)
        {
                // Phân xưởng đang chạy sắp lịch tự động (ở máy khác) thì chưa cho xác nhận, tránh xáo trộn lịch
                $schedulingLock = SchedulingLock::active(session('user.production_code'));
                if ($schedulingLock)
                        return response()->json(['message' => SchedulingLock::message($schedulingLock)], 423);



                /* ===============================
                1. FORMAT DATE (GIỮ DẠNG CARBON)
                =============================== */

                $actualStart          = $request->start ? Carbon::parse($request->start) : null;
                $actualStartYield     = $request->start_yield ? Carbon::parse($request->start_yield) : null;
                $actualEnd            = $request->end ? Carbon::parse($request->end) : null;
                $actualStartCleaning  = $request->start_clearning ? Carbon::parse($request->start_clearning) : null;
                $actualEndCleaning    = $request->end_clearning ? Carbon::parse($request->end_clearning) : null;

                $now = now();

                /* ===============================
                1.5 MỐC ĐÃ GHI Ở TRANG THỰC THI SẢN XUẤT: GIỮ NGUYÊN, KHÔNG CHO SỬA
                - Đã có actual_start (Nhận phòng / ✓ trước đó): giữ actual_start và phòng
                - Đã có actual_end_clearning (Trả phòng): giữ KT vệ sinh
                - Lịch bảo trì đã có actual_end (Trả phòng bảo trì): giữ KT
                =============================== */

                $current = DB::table('stage_plan')->where('id', $request->id)
                        ->first(['plan_master_id', 'stage_code', 'weigh_name', 'deparment_code', 'finished', 'start', 'resourceId', 'actual_start', 'actual_end', 'actual_end_clearning']);

                // PC / THT nhiều lần (11/12/2026): sự kiện con không xác nhận hoàn thành (tự hoàn thành lúc Trả phòng); phần chính
                // xác nhận 100% cỡ lô (sản lượng lý thuyết = $splitInfo['full'])
                $splitInfo = $current ? WeighSplit::mainPartOf($current) : null;
                if ($splitInfo && (int) $splitInfo['main']->id !== (int) $request->id) {
                        return response()->json(['message' => '❌ "' . $current->weigh_name . '" là sự kiện con của '
                                . (WeighSplit::STAGES[(int) $current->stage_code]['label'] ?? '') . ' nhiều lần: không cần xác nhận hoàn thành, tự hoàn thành lúc Trả phòng. '
                                . 'Xác nhận 100% cỡ lô ở "' . $splitInfo['main']->weigh_name . '".'], 422);
                }

                $lostSchedule = $current && self::lostSchedule($current);
                $lockedEndCleaning = false;
                if ($current) {
                        if ($current->actual_start) {
                                $actualStart = Carbon::parse($current->actual_start);
                                if ($current->resourceId) {
                                        $request->merge(['resourceId' => $current->resourceId]);
                                }
                        }
                        if ($current->actual_end_clearning) {
                                $actualEndCleaning = Carbon::parse($current->actual_end_clearning);
                                $lockedEndCleaning = true;
                        }
                        if ((int) $current->stage_code === 8 && $current->actual_end) {
                                $actualEnd = Carbon::parse($current->actual_end);
                        }
                }

                /* ===============================
                2. VALIDATE THỜI GIAN CƠ BẢN
                =============================== */

                foreach ([$actualStart, $actualStartYield, $actualEnd, $actualStartCleaning, $actualEndCleaning] as $time) {
                        if ($time && $time->year < 2000)
                                return response()->json(['message' => '❌ Năm của thời gian ' . $time->format('d/m/Y H:i') . ' không hợp lệ, vui lòng nhập đủ 4 số của năm'], 422);
                }

                if ($actualStart && $actualStart->gt($now))
                        return response()->json(['message' => '❌ Thời gian bắt đầu sản xuất lớn hơn hiện tại'], 422);

                if ($actualEnd && $actualEnd->gt($now))
                        return response()->json(['message' => '❌ Thời gian kết thúc sản xuất lớn hơn hiện tại'], 422);

                if ($actualStart && $actualEnd && $actualEnd->lte($actualStart))
                        return response()->json(['message' => '❌ Thời gian kết thúc phải lớn hơn thời gian bắt đầu'], 422);

                // Đã Trả phòng thì sản xuất phải kết thúc trước lúc trả phòng
                if ($lockedEndCleaning && $actualEnd && $actualEnd->gt($actualEndCleaning))
                        return response()->json(['message' => '❌ Thời gian kết thúc sản xuất phải trước lúc Trả phòng ('
                                . $actualEndCleaning->format('H:i d/m/Y') . ')'], 422);

                // So theo phút: actual_start từ Nhận phòng có giây, ô BĐCM trên trình duyệt chỉ tới phút
                if ($actualStart && $actualStartYield && $actualStartYield->lt($actualStart->copy()->startOfMinute()))
                        return response()->json(['message' => '❌ Thời gian chạy máy phải lớn hơn thời gian bắt đầu sản xuất'], 422);

                if ($actualEnd && $actualStartYield && $actualStartYield->gte($actualEnd)) {
                        if ($request->actionType === 'finised' && $actualStartYield->equalTo($actualEnd)) {
                                $actualStartYield = null; // Bỏ qua việc tạo yield, chỉ xác nhận vệ sinh
                        } else {
                                return response()->json(['message' => '❌ Thời gian chạy máy phải nhỏ hơn thời gian kết thúc sản xuất'], 422);
                        }
                }

                if ($request->actionType === 'finised') {

                        if (!$actualStart || !$actualEnd || !$actualStartCleaning || !$actualEndCleaning)
                                return response()->json(['message' => '❌ Thời gian Sản Xuất Không Hợp Lệ'], 422);

                        if ($actualStartCleaning->gt($now))
                                return response()->json(['message' => '❌ Thời gian bắt đầu vệ sinh lớn hơn hiện tại'], 422);

                        if ($actualEndCleaning->gt($now))
                                return response()->json(['message' => '❌ Thời gian kết thúc vệ sinh lớn hơn hiện tại'], 422);

                        if ($actualStartCleaning->gte($actualEndCleaning))
                                return response()->json(['message' => '❌ Thời gian bắt đầu vệ sinh phải nhỏ hơn thời gian kết thúc vệ sinh'
                                        . ($lockedEndCleaning ? ' (lúc Trả phòng ' . $actualEndCleaning->format('H:i d/m/Y') . ')' : '')], 422);
                } else {

                        if (!$actualStart || !$actualEnd)
                                return response()->json(['message' => '❌ Thời gian Sản Xuất / Vệ Sinh Không Hợp Lệ'], 422);
                }

                if (!$request->resourceId || !DB::table('room')->where('id', $request->resourceId)->exists())
                        return response()->json(['message' => '❌ Chọn Phòng Sản Xuất!'], 422);

                // Lô chưa có lịch lý thuyết (chưa sắp lịch) thì không được xác nhận hoàn thành, trừ Cân NL / Cân NL Khác (stage 1, 2)
                // và trừ lô đã ✓ mà mất lịch lý thuyết / phòng về sau (lostSchedule): được xác nhận tiếp
                $plan = DB::table('stage_plan')->where('id', $request->id)->first(['stage_code', 'start', 'resourceId']);
                if (!$plan || (!$lostSchedule && !in_array((int) $plan->stage_code, [1, 2], true) && (!$plan->start || !$plan->resourceId)))
                        return response()->json(['message' => '❌ Không được xác nhận hoàn thành do chưa sắp lịch'], 422);

                // Lô mất phòng: phòng chọn lại phải là phòng của đúng phân xưởng + công đoạn
                if ($lostSchedule && !$current->resourceId && !DB::table('room')->where('id', $request->resourceId)->where('active', 1)
                        ->where('deparment_code', $current->deparment_code)->where('stage_code', $current->stage_code)->exists())
                        return response()->json(['message' => '❌ Phòng sản xuất không thuộc phân xưởng / công đoạn của lô'], 422);

                /* ===============================
                2.5 VALIDATE TRÙNG GIỜ (OVERLAP) - CHẶN LƯU NẾU TRÙNG
                =============================== */

                $formatRange = function ($conflict) {
                        $end = $conflict->actual_end_clearning ?? $conflict->actual_end;
                        return Carbon::parse($conflict->actual_start)->format('H:i d/m/Y')
                                . ' - ' . Carbon::parse($end)->format('H:i d/m/Y');
                };

                $overlapProd = $this->overlapConflict($request->resourceId, $request->id, $actualStart, $actualEnd);
                if ($overlapProd) {
                        return response()->json([
                                'message' => '❌ Thời gian sản xuất bị trùng giờ với lô "' . $overlapProd->title
                                        . '" (' . $formatRange($overlapProd) . ') trên cùng phòng sản xuất, vui lòng kiểm tra lại!'
                        ], 422);
                }

                if ($request->actionType === 'finised') {
                        $overlapClean = $this->overlapConflict($request->resourceId, $request->id, $actualStartCleaning, $actualEndCleaning);
                        if ($overlapClean) {
                                return response()->json([
                                        'message' => '❌ Thời gian vệ sinh bị trùng giờ với lô "' . $overlapClean->title
                                                . '" (' . $formatRange($overlapClean) . ') trên cùng phòng sản xuất, vui lòng kiểm tra lại!'
                                ], 422);
                        }
                }

                /* ===============================
                3. VALIDATE YIELD RANGE & OVERLAP
                =============================== */

                if ($actualStartYield && $actualEnd) {

                        // phải nằm trong khoảng production
                        if ($actualStartYield->lt($actualStart->copy()->startOfMinute()) || $actualEnd->gt($actualEnd))
                                return response()->json(['message' => '❌ Thời gian Yield phải nằm trong khoảng sản xuất'], 422);

                        // không overlap
                        $overlap = DB::table('yields')
                                ->where('stage_plan_id', $request->id)
                                ->where(function ($q) use ($actualStartYield, $actualEnd) {
                                        $q->where('start', '<', $actualEnd)
                                                ->where('end', '>', $actualStartYield);
                                })
                                ->exists();

                        if ($overlap)

                                return response()->json(['message' => '❌ Khoảng thời gian vừa nhập bị chồng lấp với các lần xác nhận trước đó, vui lòng kiểm tra lại'], 422);
                }

                /* ===============================
                4. TÍNH YIELDS_BATCH_QTY (STAGE 4)
                =============================== */

                $yields_batch_qty = null;

                // Theo công đoạn của LỊCH (không theo phòng): lần THT tách có thể chạy ở phòng PC (THT2 cán ép S1, 11/12/2026)
                $stage_code = DB::table('stage_plan')->where('id', $request->id)->value('stage_code')
                        ?? DB::table('room')->where('id', $request->resourceId)->value('stage_code');

                if ((int)$stage_code === 4) {

                        $stagePlan = DB::table('stage_plan')
                                ->where('id', $request->id)
                                ->first();

                        $stageTheory = $splitInfo ? $splitInfo['full'] : ($stagePlan->Theoretical_yields ?? 0);
                        if ($stagePlan && $stageTheory > 0) {

                                $batch_qty = DB::table('finished_product_category')
                                        ->where('id', $stagePlan->product_caterogy_id)
                                        ->value('batch_qty');

                                $yields_batch_qty = round(
                                        ($request->yields / $stageTheory) * $batch_qty,
                                        2
                                );
                        }
                }

                /* ===============================
                5. UPDATE + INSERT (TRANSACTION)
                =============================== */

                $newYield = 0;
                if ($actualStartYield) {
                        $previousYield = DB::table('yields')
                                ->where('stage_plan_id', $request->id)
                                ->sum('yield');

                        $Theoretical_yields = $splitInfo ? $splitInfo['full'] : DB::table('stage_plan')
                                ->where('id', $request->id)
                                ->value('Theoretical_yields');

                        $previousYield = $previousYield ?? 0;

                        $newYield = ($request->yields ?? 0) + $previousYield;

                        if ($newYield > $Theoretical_yields * 1.05) {
                                return response()->json(['message' => '❌ Sản Lượng Không Vượt Quá 105% Sản Lượng Lý Thuyết'], 422);
                        }
                }

                /* ===============================
                5. UPDATE + INSERT (TRANSACTION)
                =============================== */
                // Log::info([
                //         'newYield' => $newYield , 
                //         'Theoretical_yields' =>  $Theoretical_yields
                // ]);

                $followRoom = null; // khu ĐGTC ghi theo ĐGSC (công tắc BẬT)
                DB::transaction(function () use (
                        &$followRoom,
                        $request,
                        $actualStart,
                        $actualEnd,
                        $actualStartCleaning,
                        $actualEndCleaning,
                        $actualStartYield,
                        $yields_batch_qty,
                        $stage_code,
                        $newYield,
                        $lostSchedule,
                        $current,
                        $splitInfo
                ) {
                        /* ===============================
                        1. LẤY TỔNG YIELD TRƯỚC ĐÓ
                        =============================== */



                        $updateData = [
                                'title'            => $request->title,
                                'resourceId'       => $request->resourceId,
                                'actual_start'     => $actualStart,
                                'actual_end'       => $actualEnd,
                                'yields'           => $newYield,
                                'yields_batch_qty' => $yields_batch_qty,
                                'number_of_boxes'  => $request->number_of_boxes ?? 1,
                                'note'             => $request->note ?? 'NA',
                                'finished_by'      => session('user')['fullName'],
                                'finished_date'    => now(),
                                'finished'         => 1
                        ];

                        if ($request->actionType === 'finised') {
                                $updateData['actual_start_clearning'] = $actualStartCleaning;
                                $updateData['actual_end_clearning']   = $actualEndCleaning;
                        }

                        // Lô mất lịch chỉ xác nhận vệ sinh (BĐCM = Kết thúc, không ghi thêm sản lượng): giữ nguyên sản lượng đã ghi
                        if ($lostSchedule && !$actualStartYield) {
                                unset($updateData['yields'], $updateData['yields_batch_qty']);
                        }

                        if ((int)$stage_code <= 2) {
                                $updateData['quarantine_room_code'] = 'W14';
                        }

                        DB::table('stage_plan')
                                ->where('id', $request->id)
                                ->update($updateData);


                        // PC / THT nhiều lần: sự kiện con đã Trả phòng mà chưa hoàn thành (trả phòng trước bản 11/12/2026) → hoàn thành
                        // theo phần chính, như lúc Trả phòng (WeighSplit::subPartFinishColumns)
                        foreach ($splitInfo['parts'] ?? [] as $part) {
                                if ((int) $part->id === (int) $request->id || (int) $part->finished || !$part->actual_end_clearning) {
                                        continue;
                                }
                                $row = DB::table('stage_plan')->where('id', $part->id)->first(WeighSplit::SUB_FINISH_COLS);
                                $cols = WeighSplit::subPartFinishColumns($row, Carbon::parse($part->actual_end_clearning), session('user')['fullName']);
                                unset($cols['actual_end_clearning']);
                                DB::table('stage_plan')->where('id', $part->id)->update($cols);
                                AuditTrialController::log('Xác nhận hoàn thành', 'stage_plan', $part->id, 'NA',
                                        'Sự kiện con "' . $part->weigh_name . '" tự hoàn thành theo phần chính "' . $splitInfo['main']->weigh_name
                                        . '" (stage_plan ' . (int) $request->id . ') · ' . implode(', ', array_keys($cols)));
                        }

                        if ($lostSchedule) {
                                AuditTrialController::log('Xác nhận lô mất lịch lý thuyết', 'stage_plan', $request->id,
                                        'Phòng ' . ($current->resourceId ?: 'NULL'),
                                        'Phòng ' . $request->resourceId . ' · ' . ($request->actionType === 'finised'
                                                ? 'VS ' . $actualStartCleaning . ' → ' . $actualEndCleaning : 'ghi nhận sản xuất'));
                        }

                        // mới
                        if ($request->actionType != 'finised' || !empty($actualStartYield)) {
                                DB::table('yields')->updateOrInsert(
                                        [
                                                'stage_plan_id' => $request->id,
                                                'start' => $actualStartYield
                                        ],
                                        [
                                                'end'          => $actualEnd,
                                                'yield'        => $request->yields ?? 0,
                                                'created_by'   => session('user')['fullName'],
                                                'created_date' => now(),
                                        ]
                                );
                        }

                        // Cân NL: ✓ lần đầu chốt số lô thực tế + đánh dấu đã cân. Số lô KHÔNG sửa ở trang này (15/12/2026):
                        // lấy số lô hiện có trong CSDL, bỏ qua actual_batch gửi lên
                        if ((int) $stage_code === 1 && $current && !$current->finished) {

                                $plan_master_id = $current->plan_master_id;

                                $batch = DB::table('plan_master')
                                        ->where('id', $plan_master_id)
                                        ->value(DB::raw('COALESCE(actual_batch, batch)'));

                                if ($batch) {
                                        DB::table('plan_master')
                                                ->where('main_parkaging_id', $plan_master_id)
                                                ->update([
                                                        'actual_batch' => $batch,
                                                        'weighed'      => 1
                                                ]);
                                }
                        }

                        /* ĐGTC theo ĐGSC (11/12/2026, công tắc "ĐGTC theo ĐGSC Online" ở trang Thực Thi Sản Xuất BẬT, phòng ĐGSC
                           Online): ✓ / ✓✓ ở ĐGSC ghi y hệt thời gian, sản lượng, số thùng, ghi chú, hoàn thành sang dòng ĐGTC cùng lô */
                        if ($current && (int) $current->stage_code === Stage::PRIMARY_PACKAGING
                                && ($f = app(RoomOccupancyService::class)->followerOf((int) $request->id))) {
                                $mirror = array_diff_key($updateData, array_flip(['title', 'resourceId', 'quarantine_room_code']));
                                if ($f->assign) {
                                        $mirror['resourceId'] = $f->room_id;
                                }
                                if ($request->actionType != 'finised' || !empty($actualStartYield)) {
                                        DB::table('yields')->updateOrInsert(
                                                ['stage_plan_id' => $f->id, 'start' => $actualStartYield],
                                                [
                                                        'end'          => $actualEnd,
                                                        'yield'        => $request->yields ?? 0,
                                                        'created_by'   => session('user')['fullName'],
                                                        'created_date' => now(),
                                                ]
                                        );
                                }
                                if (array_key_exists('yields', $mirror)) {
                                        $mirror['yields'] = (float) DB::table('yields')->where('stage_plan_id', $f->id)->sum('yield');
                                        $mirror['yields_batch_qty'] = null;
                                }
                                DB::table('stage_plan')->where('id', $f->id)->update($mirror);
                                AuditTrialController::log($request->actionType === 'finised' ? 'Xác nhận hoàn thành' : 'Ghi nhận sản xuất',
                                        'stage_plan', $f->id, 'NA', 'Phòng ' . $f->room_code . ' · KT ' . $actualEnd
                                        . (isset($mirror['yields']) ? ' · sản lượng ' . $mirror['yields'] : '')
                                        . ($request->actionType === 'finised' ? ' · VS ' . $actualStartCleaning . ' → ' . $actualEndCleaning : '')
                                        . RoomOccupancyService::FOLLOW_MARK . (int) $request->id);
                                $followRoom = $f->room_code;
                        }
                });

                // Tịnh tuyến lịch lý thuyết không còn chạy ở ✓✓ (từ 06/10/2026): chạy lúc [Trả phòng] ở trang Thực Thi Sản Xuất /
                // Ghi Nhận Sản Xuất (RoomOccupancyService::release). Giữ các khóa reroute_* trong phản hồi cho JS cũ.
                $reroute = ['run_code' => null, 'delta_minutes' => 0, 'changes' => [], 'source_cleaning_moved' => false];

                if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                                'message'        => '✅ Cập nhật công đoạn thành công!' . ($followRoom ? ' · ĐGTC ' . $followRoom . ' ghi theo' : ''),
                                'reroute_run'    => $reroute['run_code'],
                                'reroute_delta'  => $reroute['delta_minutes'],
                                'reroute_count'  => count($reroute['changes']),
                                'reroute_cleaning_moved' => $reroute['source_cleaning_moved'],
                        ]);
                }

                return back()->with('success', '✅ Cập nhật công đoạn thành công!');
        }
}
