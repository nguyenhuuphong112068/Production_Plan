<?php

namespace App\Http\Controllers\Pages\Report;

use App\Http\Controllers\Controller;
use App\Services\DailyReportExcelService;
use App\Support\Stage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DailyReportController extends Controller
{
    const EXECUTION_LOCKED = 'Hoạt động này được tạo từ trang Thực Thi Sản Xuất, không được sửa hoặc xóa ở Báo cáo ngày.';

    // Tên công đoạn (card Sản Lượng) và tên tổ (card Phân Bố Tồn Kho), dùng chung cho trang và file Excel
    const STAGE_NAME = [
        1 => 'Cân Nguyên Liệu',
        3 => 'Pha Chế',
        4 => 'Trộn Hoàn Tất',
        5 => 'Định Hình',
        6 => 'Bao Phim',
        7 => 'ĐGSC',
        10 => 'ĐGTC',
    ];

    // Tổ theo room.group_code: 7 = ĐGSC, 8 = ĐGTC (khu ĐGTC; phòng BT tổ 8 không vào card Phân Bố Tồn Kho)
    const GROUP_NAME = [
        1 => 'Cân Nguyên Liệu',
        3 => 'Pha Chế',
        4 => 'Sủi',
        5 => 'Định Hình',
        6 => 'Bao Phim',
        7 => 'ĐGSC',
        8 => 'ĐGTC',
    ];

    // Công đoạn tính sản lượng lý thuyết: 1 → 7 và ĐGTC (10); bỏ Bảo Trì (8), Sự Kiện Khác (9)
    const REPORT_STAGES = [1, 2, 3, 4, 5, 6, Stage::PRIMARY_PACKAGING, Stage::SECONDARY_PACKAGING];

    public function index(Request $request)
    {
        $reportedDate = $this->reportedDate($request);

        $displayDate = $reportedDate->format('d/m/Y');
        session()->put(['title' => "BÁO CÁO NGÀY $displayDate"]);

        return view('pages.report.daily_report.list', $this->reportData($reportedDate) + [
            'reportedDate' => $displayDate,
        ]);
    }

    /**
     * Xuất Excel Báo cáo ngày: dùng đúng reportData() của index() nên file luôn khớp trang đang xem.
     */
    public function export(Request $request)
    {
        $reportedDate = $this->reportedDate($request);
        $productionCode = session('user')['production_code'];

        $spreadsheet = (new DailyReportExcelService())->build($this->reportData($reportedDate), $reportedDate, $productionCode);

        $fileName = 'Bao_Cao_Ngay_' . $productionCode . '_' . $reportedDate->format('d-m-Y') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            // Dọn mọi output buffer trước khi ghi: chỉ một ký tự thừa lọt vào
            // đầu luồng là Excel báo file hỏng
            while (ob_get_level()) {
                ob_end_clean();
            }

            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ngày báo cáo (mốc 06:00). Không chọn ngày: người thuộc phân xưởng đang xem thì mặc định hôm nay,
     * phòng ban khác mặc định hôm qua.
     */
    private function reportedDate(Request $request): Carbon
    {
        $reportedDate = $request->reportedDate;

        if (!$reportedDate) {
            $department = DB::table('user_management')->where('userName', session('user')['userName'])->value('deparment');
            $reportedDate = ($department == session('user')['production_code'] ? Carbon::now() : Carbon::yesterday())->format('Y-m-d');
        }

        return Carbon::parse($reportedDate)->setTime(6, 0, 0);
    }

    /**
     * Toàn bộ số liệu của trang trong ca 06:00 $reportedDate → 06:00 hôm sau.
     */
    private function reportData(Carbon $reportedDate): array
    {
        $startDate =  $reportedDate->copy();
        $endDate =  $reportedDate->copy()->addDays(1);

        $yield_actual_detial = $this->yield_actual_detial($startDate, $endDate, 'resourceId');
        $yield_theoryl_detial = $this->yield_theoryl_detial($startDate, $endDate, 'resourceId');

        $theory = $this->yield_theory($startDate, $endDate, 'resourceId');


        $yieldsSubquery = DB::table('stage_plan as sp')
            ->join('yields as y', 'sp.id', '=', 'y.stage_plan_id')
            ->select('sp.plan_master_id', 'sp.stage_code', DB::raw('SUM(y.yield) as total_yield'))
            ->groupBy('sp.plan_master_id', 'sp.stage_code');

        $sum_by_next_room = DB::table('stage_plan as t')
            ->leftJoin('stage_plan as t2', function ($join) {
                $join->on('t2.code', '=', 't.nextcessor_code');
            })
            ->leftJoinSub($yieldsSubquery, 'y_sum', function ($join) {
                $join->on('t.plan_master_id', '=', 'y_sum.plan_master_id')
                    ->on('t.stage_code', '=', 'y_sum.stage_code');
            })
            ->leftJoin('room', 't2.resourceId', 'room.id')
            ->whereNotNull('y_sum.total_yield')
            ->where('t.deparment_code', session('user')['production_code'])
            ->where('t2.start', '>', $reportedDate)
            ->where('room.stage_code', '!=', 8) // 🔥 Loại bỏ các phòng stage 8
            // Cân NL khác và In Bao Bì (28/12/2026) không phải bán thành phẩm chờ công đoạn sau
            ->whereNotIn('t.stage_code', [2, Stage::PRINT_PACKAGING])
            ->where('t.active', 1)
            ->where('t.finished', 1)
            ->select(
                DB::raw("SUM(COALESCE(y_sum.total_yield, 0)) as sum_yields"),
                DB::raw("SUM(CASE WHEN t.Theoretical_yields > 0 THEN (COALESCE(y_sum.total_yield, 0) / t.Theoretical_yields) * t.Theoretical_yields_qty ELSE 0 END) as sum_yields_unit"),
                DB::raw("CONCAT(room.code, ' - ', room.name, ' - ', room.main_equiment_name) as next_room"),
                DB::raw("MIN(room.production_group) as production_group"),
                DB::raw("MIN(room.stage) as stage"),
                DB::raw("MIN(room.stage_code) as stage_code"),
                DB::raw("MIN(room.group_code) as group_code"),
                DB::raw("MIN(room.id) as room_id"),


            )
            ->groupBy('next_room')
            ->orderBy('group_code')
            ->orderBy('next_room')   // sắp xếp theo stage
            ->get();

        $explanation = DB::table('explanation')
            ->where('deparment_code', session('user')['production_code'])
            ->where('reported_date', $reportedDate->toDateString())->get()->keyBy('stage_code');

        return [
            'yield_actual_detial' => $yield_actual_detial,
            'yield_theoryl_detial' => $yield_theoryl_detial,
            'theory' => $theory,
            'sum_by_next_room' => $sum_by_next_room,
            'explanation' => $explanation,
        ];
    }
    public function yield_theoryl_detial($startDate, $endDate, $group_By, $production_code = null)
    {
        $startDateStr = $startDate->format('Y-m-d H:i:s');
        $endDateStr   = $endDate->format('Y-m-d H:i:s');
        $production_code = $production_code ?? session('user')['production_code'] ?? 'PXV1';

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ THEORETICAL PRODUCTION (TÍNH THEO STAGE_PLAN)
        |--------------------------------------------------------------------------
        */
        $production = DB::table('stage_plan as sp')
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
            ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            // Tên bán thành phẩm, thống nhất với cột Chi tiết và trang Thực Thi Sản Xuất
            ->leftJoin('product_name', 'ic.product_name_id', 'product_name.id')
            ->leftJoin('dosage as d', 'ic.dosage_id', '=', 'd.id')
            ->whereNotNull('sp.start')
            ->whereIn('sp.stage_code', self::REPORT_STAGES)
            ->where('sp.active', 1)
            ->where('sp.deparment_code', $production_code)
            // Hỗ trợ overlap
            ->whereRaw('(sp.start < ? AND sp.end > ?)', [$endDateStr, $startDateStr])
            ->select(
                "sp.$group_By",
                DB::raw("CASE WHEN sp.stage_code = 2 THEN 1 ELSE sp.stage_code END as stage_code"),
                DB::raw("CONCAT(sp.id, '-theory-yield') AS id"),
                DB::raw("CONCAT(COALESCE(product_name.name, 'N/A'), ' - ', COALESCE(plan_master.actual_batch, plan_master.batch, 'N/A')) AS title"),

                // Clamp thời gian
                DB::raw("GREATEST(sp.start, '$startDateStr') AS actual_start"),
                DB::raw("LEAST(sp.end, '$endDateStr') AS actual_end"),

                // Tính overlap ratio
                DB::raw("
                    ROUND(
                        (sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) *
                        TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, '$endDateStr'), GREATEST(sp.start, '$startDateStr'))) /
                        NULLIF(TIME_TO_SEC(TIMEDIFF(sp.end, sp.start)), 0)
                    , 2) AS theory_yields
                "),

                // Tính qty unit theo ratio
                DB::raw("
                    ROUND(
                        COALESCE(sp.Theoretical_yields_qty, 0) *
                        TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, '$endDateStr'), GREATEST(sp.start, '$startDateStr'))) /
                        NULLIF(TIME_TO_SEC(TIMEDIFF(sp.end, sp.start)), 0)
                    , 2) AS theory_qty_unit
                "),

                DB::raw('CASE WHEN sp.stage_code <= 4 THEN "Kg" ELSE "ĐV" END AS unit'),
                DB::raw("
                    CASE 
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%phim%' THEN 'coating'
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%nang%' THEN 'capsule'
                        WHEN sp.stage_code = 5 THEN 'tablet'
                        ELSE 'NA'
                    END as table_type
                "),
                "sp.note"
            )
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ MERGE & FORMAT
        |--------------------------------------------------------------------------
        */
        $theory_detail = $production->map(function ($item) use ($group_By) {
            return (object)[
                'resourceId'      => $item->$group_By,
                'reported_date'   => substr($item->actual_start, 0, 10),
                'id'              => $item->id,
                'title'           => $item->title,
                'start'           => $item->actual_start,
                'end'             => $item->actual_end,
                'yields'          => $item->theory_yields,
                'yields_batch_qty' => $item->theory_qty_unit,
                'unit'            => $item->unit,
                'note'            => $item->note ?? null,
                'table_type'      => $item->table_type ?? 'NA',
                'stage_code'      => $item->stage_code
            ];
        })
            ->sortBy('start')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ TỔNG HỢP THEO PHÒNG (Dùng cho yield_day)
        |--------------------------------------------------------------------------
        */
        $yield_day = $theory_detail
            // Nhóm theo resourceId, nhưng nếu resourceId NULL (lô không gán phòng)
            // thì gộp thêm theo stage_code để tránh cộng nhầm sản lượng khác công đoạn
            // vào chung 1 nhóm (groupBy('resourceId') coi mọi giá trị NULL là cùng 1 khóa).
            ->groupBy(fn($item) => $item->resourceId ?? 'no_resource_' . $item->stage_code)
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'resourceId'    => $first->resourceId,
                    'total_qty'     => round($items->sum('yields'), 2),
                    'total_qty_unit'   => round($items->sum('yields_batch_qty'), 2),
                    'unit'          => $first->unit,
                    'table_type'    => $first->table_type,
                    'stage_code'    => $first->stage_code,
                    'yield_theory_detial' => $items->map(function ($i) {
                        return date('H:i', strtotime($i->start)) . ' - ' . date('H:i', strtotime($i->end)) . ': ' . $i->title . ' || ' . number_format($i->yields, 2);
                    })->implode('<br>'),
                    // Cùng nội dung dạng mảng để trang Báo cáo ngày tự trình bày
                    'theory_items' => $items->map(fn($i) => (object) [
                        'start'  => date('H:i', strtotime($i->start)),
                        'end'    => date('H:i', strtotime($i->end)),
                        'title'  => $i->title,
                        'yields' => $i->yields,
                    ])->values(),
                ];
            })
            ->values();

        return [
            'theoryl_detail' => $theory_detail,
            'yield_day'      => $yield_day
        ];
    }

    public function yield_actual_detial($startDate, $endDate, $group_By, $production_code = null)
    {
        $startDateStr = $startDate->format('Y-m-d H:i:s');
        $endDateStr   = $endDate->format('Y-m-d H:i:s');
        $production_code = $production_code ?? session('user')['production_code'] ?? 'PXV1';

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ PRODUCTION (TÍNH THEO BẢNG YIELDS)
        |--------------------------------------------------------------------------
        */
        $production = DB::table('stage_plan as sp')
            ->join('yields as y', 'sp.id', '=', 'y.stage_plan_id')
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('finished_product_category', 'sp.product_caterogy_id', '=', 'finished_product_category.id')
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', '=', 'intermediate_category.intermediate_code')
            // Tên bán thành phẩm (phòng sản xuất đang xử lý BTP), thống nhất với trang Thực Thi Sản Xuất
            ->leftJoin('product_name', 'intermediate_category.product_name_id', 'product_name.id')
            ->leftJoin('dosage as d', 'intermediate_category.dosage_id', '=', 'd.id')

            ->where('sp.deparment_code', $production_code)

            // 🔥 Yield overlap với khoảng cần tính
            ->whereRaw('(y.start < ? AND y.end > ?)', [$endDateStr, $startDateStr])

            ->select(
                "sp.$group_By",
                // In Bao Bì (11) chạy ở phòng ĐGSC: vẫn hiện là hoạt động của phòng nhưng không cộng vào sản lượng
                DB::raw("CASE sp.stage_code WHEN 2 THEN 1 WHEN 11 THEN 7 ELSE sp.stage_code END as stage_code"),

                DB::raw("CONCAT(sp.id, '-yield-', y.id) AS id"),
                DB::raw("CONCAT(product_name.name,'-',COALESCE(plan_master.actual_batch, plan_master.batch), IF(sp.stage_code = 11, ' (In BB)', '')) AS title"),

                // Clamp thời gian theo khoảng cần tính
                DB::raw("GREATEST(y.start, '$startDateStr') AS actual_start"),
                DB::raw("LEAST(y.end, '$endDateStr') AS actual_end"),

                // 🔥 Tính yield theo overlap thật sự
                DB::raw("
                    ROUND(
                        (CASE WHEN sp.stage_code = 11 THEN 0 ELSE y.yield END) *
                        TIME_TO_SEC(
                            TIMEDIFF(
                                LEAST(y.end, '$endDateStr'),
                                GREATEST(y.start, '$startDateStr')
                            )
                        ) /
                        NULLIF(TIME_TO_SEC(TIMEDIFF(y.end, y.start)), 0)
                    ,2) AS yields
                "),

                DB::raw("CASE WHEN sp.stage_code = 4 THEN 
                        ROUND(
                                sp.Theoretical_yields_qty *
                                (
                                    (
                                        y.yield *
                                        TIME_TO_SEC(
                                            TIMEDIFF(
                                                LEAST(y.end, '$endDateStr'),
                                                GREATEST(y.start, '$startDateStr')
                                            )
                                        ) /
                                        NULLIF(TIME_TO_SEC(TIMEDIFF(y.end, y.start)), 0)
                                    )
                                    / NULLIF(sp.Theoretical_yields, 0)
                                )
                            , 2)
                    ELSE 0 END AS total_qty_unit"),

                DB::raw('CASE WHEN sp.stage_code <= 4 THEN "Kg" ELSE "ĐV" END AS unit'),

                DB::raw("
                    CASE 
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%phim%' THEN 'coating'
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%nang%' THEN 'capsule'
                        WHEN sp.stage_code = 5 THEN 'tablet'
                        ELSE 'NA'
                    END as table_type
                "),

                "sp.note"
            )
            ->get();

        //dd ($production);

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ CLEANING
        |--------------------------------------------------------------------------
        */
        $cleaning = DB::table("stage_plan as sp")
            // Tên lô như dòng sản xuất (sp.title trống ở nhiều lô, vd. Cân NL)
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('finished_product_category', 'sp.product_caterogy_id', '=', 'finished_product_category.id')
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', '=', 'intermediate_category.intermediate_code')
            ->leftJoin('product_name', 'intermediate_category.product_name_id', 'product_name.id')
            ->whereNotNull('sp.actual_start_clearning')
            ->whereNotNull('sp.actual_end_clearning')
            ->whereRaw('(sp.actual_start_clearning < ? AND sp.actual_end_clearning > ?)', [$endDateStr, $startDateStr])
            ->where('sp.deparment_code', $production_code)

            ->select(
                "sp.$group_By",
                DB::raw("CASE sp.stage_code WHEN 2 THEN 1 WHEN 11 THEN 7 ELSE sp.stage_code END as stage_code"),
                DB::raw("CONCAT(sp.id, '-clearning') AS id"),
                DB::raw("CONCAT(COALESCE(sp.title_clearning, 'Vệ sinh'), ' (', COALESCE(CONCAT(product_name.name, '-', COALESCE(plan_master.actual_batch, plan_master.batch)), sp.title, ''), ')') AS title"),
                DB::raw("GREATEST(sp.actual_start_clearning, '$startDateStr') AS actual_start"),
                DB::raw("LEAST(sp.actual_end_clearning, '$endDateStr') AS actual_end"),
                DB::raw("NULL as yields"),
                DB::raw("NULL as yields_batch_qty"),
                DB::raw("NULL as unit"),
                DB::raw("'NA' as table_type"),
                DB::raw("NULL as note")
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | 3️⃣ ROOM ACTION
        |--------------------------------------------------------------------------
        */
        $order_action = DB::table("room_status as rs")
            ->leftJoin('room', 'rs.room_id', 'room.id')

            ->whereNotNull('rs.start')
            ->whereNotNull('rs.end')
            ->where('rs.is_daily_report', 1)
            ->where('rs.active', 1)
            ->where('rs.deparment_code', $production_code)

            ->whereRaw('(rs.start < ? AND rs.end > ?)', [$endDateStr, $startDateStr])

            ->select(
                "rs.room_id as $group_By",
                "room.stage_code",
                DB::raw("CONCAT(rs.id, '-action') AS id"),
                "rs.in_production as title",
                DB::raw("GREATEST(rs.start, '$startDateStr') AS actual_start"),
                DB::raw("LEAST(rs.end, '$endDateStr') AS actual_end"),
                DB::raw("NULL as yields"),
                DB::raw("NULL as yields_batch_qty"),
                DB::raw("NULL as unit"),
                DB::raw("'NA' as table_type"),
                "rs.notification as note",
                "rs.is_daily_report",
                "rs.from_execution"
            )
            ->get();


        /*
        |--------------------------------------------------------------------------
        | 4️⃣ MERGE ALL
        |--------------------------------------------------------------------------
        */
        $actual_detail = collect()
            ->concat($production)
            ->concat($cleaning)
            ->concat($order_action)
            ->map(function ($item) use ($group_By) {
                return (object)[
                    'resourceId'    => $item->$group_By,
                    'reported_date' => substr($item->actual_start, 0, 10),
                    'id'            => $item->id,
                    'title'         => $item->title,
                    'start'         => $item->actual_start,
                    'end'           => $item->actual_end,
                    'yields'        => $item->yields,
                    'yields_batch_qty' => $item->total_qty_unit ?? 0,
                    'unit'          => $item->unit,
                    'note'          => $item->note ?? null,
                    'is_order_action' => $item->is_daily_report ?? 0,
                    'from_execution' => $item->from_execution ?? 0,
                    'table_type'    => $item->table_type ?? 'NA',
                    'stage_code'    => $item->stage_code
                ];
            })
            ->sortBy('start')
            ->values();


        /*
        |--------------------------------------------------------------------------
        | 5️⃣ TỔNG SẢN LƯỢNG THEO RESOURCE
        |--------------------------------------------------------------------------
        */

        $yield_day = $actual_detail
            ->whereNotNull('yields')
            // Nhóm theo resourceId, nhưng nếu resourceId NULL (lô đóng gói không gán
            // phòng, ví dụ chỉ có actual_start/actual_end mà không lịch phòng) thì gộp
            // thêm theo stage_code để không bị cộng lẫn sản lượng của công đoạn khác
            // vào chung 1 nhóm (groupBy('resourceId') coi mọi giá trị NULL là cùng 1 khóa).
            ->groupBy(fn($item) => $item->resourceId ?? 'no_resource_' . $item->stage_code)
            ->map(function ($items) {
                return [
                    'resourceId'    => $items->first()->resourceId,
                    'total_qty'     => round($items->sum('yields'), 2),
                    'total_qty_unit'   => round($items->sum('yields_batch_qty'), 2),
                    'unit'          => $items->first()->unit,
                    'table_type'    => $items->first()->table_type,
                    'stage_code'    => $items->first()->stage_code,
                ];
            })
            ->values();
        // dd ($yield_day->where ('stage_code', 4));
        return [
            'actual_detail' => $actual_detail,
            'yield_day'     => $yield_day
        ];
    }



    public function yield_theory($startDate, $endDate, $group_By)
    {
        // ------------------------------
        // 1️⃣ Giai đoạn nằm hoàn toàn trong khoảng
        // ------------------------------
        $stage_plan_100 = DB::table("stage_plan as sp")
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
            ->leftJoin('product_name', 'fpc.product_name_id', '=', 'product_name.id')
            ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            ->leftJoin('dosage as d', 'ic.dosage_id', '=', 'd.id')
            ->whereNotNull('sp.start')
            ->whereNotNull('sp.resourceId')
            ->where('sp.active', 1)
            ->whereIn('sp.stage_code', self::REPORT_STAGES)
            ->whereRaw('(sp.start >= ? AND sp.end <= ?)', [$startDate, $endDate])
            ->where('sp.deparment_code', session('user')['production_code'])
            ->select(
                "sp.$group_By",
                DB::raw('SUM(sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) as total_qty'),
                DB::raw('
                    SUM(
                        CASE
                            WHEN sp.Theoretical_yields_qty > 0 THEN sp.Theoretical_yields_qty
                            ELSE 0
                        END
                    ) as total_qty_unit
                '),
                DB::raw('
                    CASE
                        WHEN sp.stage_code <= 4 THEN "Kg"
                        ELSE "ĐV"
                    END as unit
                '),
                DB::raw("
                    CASE 
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%phim%' THEN 'coating'
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%nang%' THEN 'capsule'
                        WHEN sp.stage_code = 5 THEN 'tablet'
                        ELSE 'NA'
                    END as table_type
                "),
                DB::raw("
                    GROUP_CONCAT(
                        CONCAT(
                            DATE_FORMAT(sp.start, '%H:%i'), ' - ', DATE_FORMAT(sp.end, '%H:%i'), ': ',
                            COALESCE(product_name.name, 'N/A'), ' - ', 
                            COALESCE(plan_master.actual_batch, plan_master.batch, 'N/A'), 
                            ' || ', 
                            ROUND(sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END), 2)
                        ) 
                        SEPARATOR '<br>'
                    ) as detials
                ")
            )
            ->groupBy("sp.$group_By", "unit", "table_type")
            ->get();


        $stage_plan_part = DB::table("stage_plan as sp")
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
            ->leftJoin('product_name', 'fpc.product_name_id', '=', 'product_name.id')
            ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            ->leftJoin('dosage as d', 'ic.dosage_id', '=', 'd.id')
            ->whereNotNull('sp.start')
            ->whereNotNull('sp.resourceId')
            ->where('sp.active', 1)
            ->whereIn('sp.stage_code', self::REPORT_STAGES)
            ->whereRaw('(sp.start < ? AND sp.end > ?) AND NOT (sp.start >= ? AND sp.end <= ?)', [$endDate, $startDate, $startDate, $endDate])
            ->where('sp.deparment_code', session('user')['production_code'])
            ->select(
                "sp.$group_By",
                DB::raw('
                    SUM(
                        (sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) *
                        TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, "' . $endDate . '"), GREATEST(sp.start, "' . $startDate . '"))) /
                        TIME_TO_SEC(TIMEDIFF(sp.end, sp.start))
                    ) as total_qty
                '),
                DB::raw('
                    SUM(
                        CASE
                            WHEN sp.Theoretical_yields_qty > 0 THEN
                                sp.Theoretical_yields_qty *
                                TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, "' . $endDate . '"), GREATEST(sp.start, "' . $startDate . '"))) /
                                TIME_TO_SEC(TIMEDIFF(sp.end, sp.start))
                            ELSE 0
                        END
                    ) as total_qty_unit
                '),
                DB::raw('
                    CASE
                        WHEN sp.stage_code <= 4 THEN "Kg"
                        ELSE "ĐV"
                    END as unit
                '),
                DB::raw("
                    CASE 
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%phim%' THEN 'coating'
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%nang%' THEN 'capsule'
                        WHEN sp.stage_code = 5 THEN 'tablet'
                        ELSE 'NA'
                    END as table_type
                "),
                DB::raw("
                    GROUP_CONCAT(
                        CONCAT(
                            DATE_FORMAT(sp.start, '%H:%i'), ' - ', DATE_FORMAT(sp.end, '%H:%i'), ': ',
                            COALESCE(product_name.name, 'N/A'), ' - ', 
                            COALESCE(plan_master.actual_batch, plan_master.batch, 'N/A'), 
                            ' || ', 
                            ROUND((sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) *
                                TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, \"' . $endDate . '\"), GREATEST(sp.start, \"' . $startDate . '\"))) /
                                TIME_TO_SEC(TIMEDIFF(sp.end, sp.start)), 2)
                        ) 
                        SEPARATOR '<br>'
                    ) as detials
                ")
            )
            ->groupBy("sp.$group_By", "unit", "table_type")
            ->get();


        // ------------------------------
        // 3️⃣ Gộp và tổng hợp
        // ------------------------------
        $merged = $stage_plan_100->merge($stage_plan_part)
            ->groupBy(function ($item) use ($group_By) {
                return $item->$group_By . '-' . $item->unit . '-' . $item->table_type;
            })
            ->map(function ($items) use ($group_By) {
                $first = $items->first();
                $total_qty = round($items->sum('total_qty'), 2);
                $total_qty_unit = round($items->sum('total_qty_unit'), 2);
                $detials = $items->pluck('detials')->filter()->implode('<br>');

                // Nếu group_By là room_id hoặc resourceId → lấy thêm thông tin phòng
                if ($group_By === 'room_id' || $group_By === 'resourceId') {
                    $room = DB::table('room')
                        ->select('code', 'name', 'stage_code', 'order_by')
                        ->where('id', $first->$group_By)
                        ->first();

                    return (object)[
                        'stage_code' => $room ? ($room->stage_code == 2 ? 1 : $room->stage_code) : null,
                        'order_by' => $room->order_by ?? null,
                        $group_By => $first->$group_By,
                        'room_code' => $room->code ?? null,
                        'room_name' => $room->name ?? null,
                        'unit' => $first->unit,
                        'total_qty' => $total_qty,
                        'total_qty_unit' => $total_qty_unit,
                        'table_type' => $first->table_type,
                        'yield_theory_detial' => $detials
                    ];
                }

                // Trường hợp khác (stage, machine,...)
                return (object)[
                    $group_By => $first->$group_By,
                    'unit' => $first->unit,
                    'total_qty' => $total_qty,
                    'total_qty_unit' => $total_qty_unit,
                    'table_type' => $first->table_type,
                    'yield_theory_detial' => $detials
                ];
            })
            ->values();


        // ------------------------------
        // 4️⃣ MERGE ROOMS + MERGED DATA
        // ------------------------------
        $rooms = DB::table('room')
            ->where('deparment_code', session('user')['production_code'])
            ->where('stage_code', '!=', 8) // 🔥 Loại bỏ các phòng stage 8
            ->get();
        $yield_room = $rooms->map(function ($room) use ($merged, $group_By) {

            // Tìm xem phòng có dữ liệu sản lượng không
            $found = $merged->firstWhere($group_By, $room->id);

            return (object)[
                $group_By     => $room->id,
                'room_code'   => $room->code,
                'room_name'   => $room->name,
                'stage_code'  => ($room->stage_code == 2 ? 1 : $room->stage_code),
                'order_by'    => $room->order_by,
                'unit'        => $found->unit ?? null,
                'total_qty'   => $found->total_qty ?? 0,
                'total_qty_unit' => $found->total_qty_unit ?? 0,
                'table_type'  => $found->table_type ?? 'NA',
                'yield_theory_detial' => $found->yield_theory_detial ?? ''
            ];
        })->sortBy('order_by')->values();


        // ------------------------------
        // 4️⃣ Tổng hợp theo ROOM
        // ------------------------------
        $yield_room = $yield_room->sortBy('stage_code')->values();


        // ------------------------------
        // 5️⃣ Tổng hợp theo STAGE
        // ------------------------------
        $yield_stage = $yield_room
            ->groupBy('stage_code')
            ->map(function ($group) {
                return (object)[
                    'stage_code' => $group->first()->stage_code,
                    'total_qty' => round($group->sum('total_qty'), 2),
                    'total_qty_unit' => round($group->sum('total_qty_unit'), 2),
                    'details' => $group->values(),
                ];
            })
            ->values();


        // ------------------------------
        // 6️⃣ Tạo dailyTotals cho 1 ngày duy nhất
        // ------------------------------
        $dailyTotals = collect();
        $dayStart =  $startDate; //$startDate->copy()->startOfDay();
        $dayEnd   = $endDate; //$startDate->copy()->endOfDay();



        $totalForDay = DB::table("stage_plan as sp")
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('room as r', 'sp.resourceId', '=', 'r.id')
            ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
            ->leftJoin('product_name', 'fpc.product_name_id', '=', 'product_name.id')
            ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            ->leftJoin('dosage as d', 'ic.dosage_id', '=', 'd.id')
            ->where('sp.deparment_code', session('user')['production_code'])
            ->whereNotNull('sp.start')
            ->whereNotNull('sp.resourceId')
            ->where('sp.active', 1)
            ->whereIn('sp.stage_code', self::REPORT_STAGES)
            ->whereRaw('(sp.start <= ? AND sp.end >= ?)', [$dayEnd, $dayStart])
            ->select(
                "sp.$group_By",
                'r.code as room_code',
                'r.name as room_name',
                DB::raw('CASE WHEN r.stage_code = 2 THEN 1 ELSE r.stage_code END as stage_code'),
                DB::raw('
                    SUM(
                        (sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) *
                        TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, "' . $dayEnd . '"), GREATEST(sp.start, "' . $dayStart . '"))) /
                        TIME_TO_SEC(TIMEDIFF(sp.end, sp.start))
                    ) as total_qty
                '),
                DB::raw('
                    SUM(
                        sp.Theoretical_yields_qty *
                       TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, "' . $dayEnd . '"), GREATEST(sp.start, "' . $dayStart . '"))) /
                        TIME_TO_SEC(TIMEDIFF(sp.end, sp.start))
                    ) as total_qty_unit
                '),
                DB::raw('
                    CASE
                        WHEN sp.stage_code <= 4 THEN "Kg"
                        ELSE "ĐV"
                    END as unit
                '),
                DB::raw("
                    CASE 
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%phim%' THEN 'coating'
                        WHEN sp.stage_code = 5 AND d.name COLLATE utf8mb4_unicode_ci LIKE '%nang%' THEN 'capsule'
                        WHEN sp.stage_code = 5 THEN 'tablet'
                        ELSE 'NA'
                    END as table_type
                "),
                DB::raw("
                    GROUP_CONCAT(
                        CONCAT(
                            DATE_FORMAT(sp.start, '%H:%i'), ' - ', DATE_FORMAT(sp.end, '%H:%i'), ': ',
                            COALESCE(product_name.name, 'N/A'), ' - ', 
                            COALESCE(plan_master.actual_batch, plan_master.batch, 'N/A'), 
                            ' || ', 
                            ROUND((sp.Theoretical_yields * (CASE WHEN sp.stage_code IN (7, 10) THEN plan_master.percent_parkaging ELSE 1 END)) *
                                TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, \"' . $dayEnd . '\"), GREATEST(sp.start, \"' . $dayStart . '\"))) /
                                TIME_TO_SEC(TIMEDIFF(sp.end, sp.start)), 2)
                        ) 
                        SEPARATOR '<br>'
                    ) as detials
                ")
            )
            ->groupBy("sp.$group_By", "r.code", "r.name", "r.stage_code", "unit", "table_type")
            ->get();

        foreach ($totalForDay as $item) {
            $dailyTotals->push([
                $group_By => $item->$group_By,
                "stage_code" => $item->stage_code,
                "room_code" => $item->room_code,
                "room_name" => $item->room_name,
                "unit" => $item->unit,
                "date" => $dayStart->format('Y-m-d'),
                "total_qty" => round($item->total_qty ?? 0, 2),
                "total_qty_unit" => round($item->total_qty_unit ?? 0, 2),
                "table_type" => $item->table_type ?? 'NA',
                'yield_theory_detial' => $item->detials ?? ''
            ]);
        }

        return [
            'yield_room' => $yield_room,
            'yield_day' => $dailyTotals,
            'yield_stage' => $yield_stage
        ];
    }

    public function detail(Request $request)
    {
        $reportedDate = $request->reportedDate ? Carbon::parse($request->reportedDate)->setTime(6, 0, 0) : Carbon::now()->setTime(6, 0, 0);

        $yieldsSubquery = DB::table('stage_plan as sp')
            ->join('yields as y', 'sp.id', '=', 'y.stage_plan_id')
            ->select('sp.plan_master_id', 'sp.stage_code', DB::raw('SUM(y.yield) as total_yield'))
            ->groupBy('sp.plan_master_id', 'sp.stage_code');

        $details = DB::table('stage_plan as t')
            ->leftJoin('stage_plan as t2', 't2.code', '=', 't.nextcessor_code')
            ->leftJoinSub($yieldsSubquery, 'y_sum', function ($join) {
                $join->on('t.plan_master_id', '=', 'y_sum.plan_master_id')
                    ->on('t.stage_code', '=', 'y_sum.stage_code');
            })
            ->leftJoin('room as next_room', 't2.resourceId', '=', 'next_room.id')
            ->leftJoin('room as pre_room', 't.resourceId', '=', 'pre_room.id')
            ->leftJoin('plan_master', 't.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('finished_product_category as fpc', 't.product_caterogy_id', '=', 'fpc.id')
            ->leftJoin('product_name', 'fpc.product_name_id', '=', 'product_name.id')
            ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            ->whereNotNull('y_sum.total_yield')
            ->where('t.deparment_code', session('user')['production_code'])
            ->where('t2.start', '>', $reportedDate)
            ->where('next_room.stage_code', '!=', 8)
            // Cân NL khác và In Bao Bì (28/12/2026) không phải bán thành phẩm chờ công đoạn sau
            ->whereNotIn('t.stage_code', [2, Stage::PRINT_PACKAGING])
            ->where('t.active', 1)
            ->where('t.finished', 1)
            ->where('next_room.id', $request->room_id)
            ->select(
                'ic.intermediate_code',
                'fpc.finished_product_code',
                'product_name.name as product_name',
                DB::raw("COALESCE(plan_master.actual_batch, plan_master.batch) as batch"),
                DB::raw("CONCAT(pre_room.code, ' - ', pre_room.name) as pre_room"),
                DB::raw("COALESCE(y_sum.total_yield, 0) as yields"),
                't.stage_code',
                'next_room.stage_code as next_stage',
                't2.start as next_start',
                't.quarantine_room_code'
            )
            ->get();

        return response()->json($details);
    }

    public function getExplainationContent(Request $request)
    {

        $data = DB::table('explanation')
            ->where('reported_date', $request->reported_date)
            ->where('stage_code', $request->stage_code)
            ->where('deparment_code', session('user')['production_code'])
            ->first();

        if (!$data) {
            // Chưa có thì tạo mới
            DB::table('explanation')->insert([
                'reported_date' => $request->reported_date,
                'stage_code' => $request->stage_code,
                'content' => "Chưa Có Ghi Chú",
                'deparment_code' => session('user')['production_code'],
                'created_by' => session('user')['fullName'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Lấy lại dữ liệu sau khi insert
            $data = DB::table('explanation')
                ->where('reported_date', $request->reported_date)
                ->where('stage_code', $request->stage_code)
                ->where('deparment_code', session('user')['production_code'])
                ->first();
        }


        return response()->json($data);
    }

    public function explain(Request $request)
    {
        //dd ($request->all(), session('user')['production_code']);
        DB::table('explanation')->updateOrInsert(
            [
                'reported_date'   => $request->reported_date,
                'stage_code'      => $request->stage_code,
                'deparment_code'  => session('user')['production_code'],
            ],
            [
                'content'     => $request->note,
                'reason'      => $request->reason,
                'created_by'  => session('user')['fullName'],
                'updated_at'  => now(),
                'created_at'  => now(),
            ]
        );
        return redirect()->back()->with('success', 'Đã thêm thành công!');
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'in_production' => 'required',
            'start' => 'required',
            'end' => 'required|after:start',
        ], [

            'in_production.required' => 'Hoạt Động Không Được Để Trống',
            'start.required' => 'Nhập Giờ Bắt Đầu',
            'end.required' => 'Nhập Giờ Kết Thúc',
            'end.after' => 'Thời Gian Kết Thúc Phải Lớn Hơn Thời Gian Bắt Đầu',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
        }

        DB::table('room_status')->insert([
            'room_id' => $request->room_id,
            'status' => 1,
            'start' => $request->start,
            'end' => $request->end,
            'in_production' => $request->in_production,
            'notification' => $request->notification ?? "NA",
            'is_daily_report' => 1,
            'deparment_code' => session('user')['production_code'],
            'created_by' => session('user')['fullName'],
            'created_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Đã thêm thành công!');
    }

    public function update(Request $request)
    {
        if ($this->fromExecution($request->id)) {
            return redirect()->back()->with('error', self::EXECUTION_LOCKED);
        }

        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'in_production' => 'required',
            'start' => 'required',
            'end' => 'required|after:start',
        ], [
            'id.required' => 'Chọn Hoạt Động Cần Sửa',
            'in_production.required' => 'Hoạt Động Không Được Để Trống',
            'start.required' => 'Nhập Giờ Bắt Đầu',
            'end.required' => 'Nhập Giờ Kết Thúc',
            'end.after' => 'Thời Gian Kết Thúc Phải Lớn Hơn Thời Gian Bắt Đầu',
        ]);

        //dd ($request->all(), $validator->fails());

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'updateErrors')->withInput();
        }

        DB::table('room_status')->where('id', explode("-", $request->id)[0])->update([

            'start' => $request->start,
            'end' => $request->end,
            'in_production' => $request->in_production,
            'notification' => $request->notification ?? "NA",

            'created_by' => session('user')['fullName'],
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Đã cập nhật thành công!');
    }

    public function deActive(Request $request)
    {
        //dd ($request->all());
        $validator = Validator::make($request->all(), [
            'id' => 'required',
        ], [
            'id.required' => 'Chọn Hoạt Động Cần Sửa',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'createErrors')->withInput();
        }

        if ($this->fromExecution($request->id)) {
            return redirect()->back()->with('error', self::EXECUTION_LOCKED);
        }

        DB::table('room_status')->where('id', explode("-", $request->id)[0])->update([
            'active' => 0,
            'created_by' => session('user')['fullName'],
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Đã hủy thành công!');
    }

    /**
     * Hoạt động do trang Thực Thi Sản Xuất tạo (hoạt động khác, khoảng tạm dừng, vệ sinh không gắn lô): chỉ xem ở đây.
     * $id dạng "123-action" như trên trang.
     */
    private function fromExecution($id): bool
    {
        return (bool) DB::table('room_status')->where('id', explode('-', (string) $id)[0])->value('from_execution');
    }
}
