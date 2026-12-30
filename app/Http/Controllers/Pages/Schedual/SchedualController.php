<?php

namespace App\Http\Controllers\Pages\Schedual;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Console\Commands\RerouteOverdueBatches;
use App\Services\RerouteBusyException;
use App\Services\RerouteLock;
use App\Services\RoomOccupancyService;
use App\Services\ScheduleRerouteService;
use App\Services\SchedulingLock;
use App\Support\LeadConfirmation;
use App\Support\MarketFlag;
use App\Support\OffDays;
use App\Support\PackagingFlow;
use App\Support\Stage;
use App\Support\StagePlanHistory;
use App\Support\WeighSplit;
use App\Support\WeighingScheduler;
use App\Support\OfflineSpScheduler;
use App\Support\ScopedScheduler;
use App\Services\OfflineSecondaryService;
use App\Services\PrintPackagingScheduler;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SchedualController extends Controller
{
    use ValidateSubmitLogic;

    protected $roomAvailability = [];

    /** @var array<int, array{0: Carbon, 1: Carbon}>|null phòng đang có lô giữ phòng => [nhận phòng, dự kiến trả phòng], nạp 1 lần */
    protected ?array $heldUntil = null;
    /**
     * Công đoạn có sắp khuôn chống trùng khuôn. Danh mục khuôn dùng chung bảng
     * blister_mold (cột stage_code) và lô ghi khuôn vào stage_plan.blister_mold_id:
     *  - 7 Đóng gói: khuôn ép vỉ, định mức theo TP (finished_product_mold), lọc theo loại máy ép vỉ.
     *  - 5 Định Hình: khuôn ĐH, định mức theo BTP (intermediate_mold), chỉ phòng ĐH có loại máy
     *    (room.blister_type_code, loại máy blister_type.stage_code = 5), lọc khuôn theo loại máy.
     *  Từ 07/11/2026 cột room.require_mold không còn dùng.
     */
    public const MOLD_STAGES = [5, 7];

    /** Khôi phục bản sao lưu: thời gian tối đa xếp lại các phòng đang mở trong request, phần còn lại để lệnh quét làm nốt */
    private const RESTORE_REROUTE_SECONDS = 25;

    protected $moldSchedules = [];

    protected $declaredMoldCache = [];

    protected $roomMoldInfoCache = [];

    protected $moldRowCache = [];

    /**
     * Khuôn trong định mức của sản phẩm cho công đoạn (chưa lọc theo phòng).
     * Trả về Collection (id, code, amount, blister_type_code); rỗng khi chưa khai báo.
     */
    protected function declaredMolds($stageCode, $productCategoryId)
    {
        $stageCode = (int) $stageCode;
        if (! in_array($stageCode, self::MOLD_STAGES, true) || empty($productCategoryId)) {
            return collect();
        }

        $key = $stageCode . '_' . $productCategoryId;
        if (! array_key_exists($key, $this->declaredMoldCache)) {
            if ($stageCode === 7) {
                $molds = DB::table('finished_product_mold')
                    ->join('blister_mold', 'finished_product_mold.blister_mold_id', '=', 'blister_mold.id')
                    ->join('finished_product_category as fpc', 'fpc.id', '=', 'finished_product_mold.finished_product_category_id')
                    ->whereColumn('blister_mold.deparment_code', 'fpc.deparment_code')
                    ->where('finished_product_mold.finished_product_category_id', $productCategoryId)
                    ->where('blister_mold.active', 1)
                    ->where('blister_mold.stage_code', 7)
                    ->select('blister_mold.id', 'blister_mold.code', 'blister_mold.amount', 'blister_mold.blister_type_code')
                    ->orderBy('blister_mold.id')
                    ->get();
            } else {
                $molds = DB::table('finished_product_category as fpc')
                    ->join('intermediate_mold as im', 'im.intermediate_code', '=', 'fpc.intermediate_code')
                    ->join('blister_mold', 'im.blister_mold_id', '=', 'blister_mold.id')
                    ->whereColumn('blister_mold.deparment_code', 'fpc.deparment_code')
                    ->where('fpc.id', $productCategoryId)
                    ->where('blister_mold.active', 1)
                    ->where('blister_mold.stage_code', 5)
                    ->select('blister_mold.id', 'blister_mold.code', 'blister_mold.amount', 'blister_mold.blister_type_code')
                    ->distinct()
                    ->orderBy('blister_mold.id')
                    ->get();
            }
            $this->declaredMoldCache[$key] = $molds;
        }

        return $this->declaredMoldCache[$key];
    }

    protected function roomMoldInfo($roomId)
    {
        if (empty($roomId)) {
            return null;
        }
        if (! array_key_exists($roomId, $this->roomMoldInfoCache)) {
            $this->roomMoldInfoCache[$roomId] = DB::table('room')
                ->where('id', $roomId)
                ->select('id', 'stage_code', 'blister_type_code')
                ->first();
        }

        return $this->roomMoldInfoCache[$roomId];
    }

    /** blister_type_code của khuôn có thể là số, chuỗi số hoặc chuỗi JSON dạng ["1","3"]. */
    protected function moldFitsRoomType($mold, $roomType): bool
    {
        if (empty($roomType) || empty($mold->blister_type_code)) {
            return true;
        }
        $decoded = json_decode($mold->blister_type_code, true);
        $moldTypes = is_array($decoded) ? $decoded : [$mold->blister_type_code];

        return in_array($roomType, $moldTypes);
    }

    /**
     * Phòng có kiểm soát khuôn cho công đoạn hay không.
     * CĐ 7: mọi phòng ĐG (giữ nguyên cách cũ). CĐ 5: chỉ phòng ĐH đã khai Loại Máy
     * (Dữ Liệu Gốc › Phòng Sản Xuất), thay cho cờ room.require_mold trước 07/11/2026.
     */
    protected function roomUsesMold($stageCode, $roomId): bool
    {
        $stageCode = (int) $stageCode;
        if ($stageCode === 7) {
            return true;
        }
        if ($stageCode === 5) {
            return ! empty($this->roomMoldInfo($roomId)->blister_type_code ?? null);
        }

        return false;
    }

    /** Biểu thức SQL (bảng room) đánh dấu phòng ĐH có kiểm soát khuôn, trả về cho client là require_mold. */
    public const ROOM_REQUIRE_MOLD_SQL = 'CASE WHEN stage_code = 5 AND blister_type_code IS NOT NULL THEN 1 ELSE 0 END';

    protected $blisterTypeNames = null;

    /** Tên loại máy theo mã nhóm máy (nhiều loại chung mã thì nối bằng " / "). */
    protected function blisterTypeName($code): string
    {
        if ($this->blisterTypeNames === null) {
            $this->blisterTypeNames = DB::table('blister_type')->orderBy('name')->get(['code', 'name'])
                ->groupBy('code')->map(fn ($g) => $g->pluck('name')->join(' / '))->all();
        }

        return $this->blisterTypeNames[$code] ?? (string) $code;
    }

    /**
     * Khuôn trong định mức lắp được cho phòng.
     * null  = lô không phải sắp khuôn ở phòng này (công đoạn/phòng không kiểm soát, hoặc SP chưa khai báo khuôn).
     * mảng rỗng = SP có khai báo nhưng không khuôn nào lắp được cho máy của phòng.
     */
    protected function moldsForRoom($stageCode, $productCategoryId, $roomId)
    {
        if (! $this->roomUsesMold($stageCode, $roomId)) {
            return null;
        }
        $molds = $this->declaredMolds($stageCode, $productCategoryId);
        if ($molds->isEmpty()) {
            return null;
        }
        // Cả 2 công đoạn lọc khuôn theo loại máy của phòng (khuôn chưa khai loại máy thì lắp được mọi máy)
        $roomType = $this->roomMoldInfo($roomId)->blister_type_code ?? null;

        return $molds->filter(fn ($m) => $this->moldFitsRoomType($m, $roomType))->values()->all();
    }

    /** Số phòng đang dùng khuôn trong khoảng [start, end), không tính lô $excludeStagePlanId. */
    protected function moldConcurrentRooms($moldId, $start, $end, $excludeStagePlanId = null): int
    {
        return DB::table('stage_plan')
            ->whereIn('stage_code', self::MOLD_STAGES)
            ->where('blister_mold_id', $moldId)
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNotNull('start')
            ->whereNotNull('resourceId')
            ->where('start', '<', $end)
            ->where('end', '>', $start)
            ->when($excludeStagePlanId, fn ($q) => $q->where('id', '!=', $excludeStagePlanId))
            ->pluck('resourceId')
            ->unique()
            ->count();
    }

    protected function loadMoldSchedules(array $moldIds)
    {
        $toLoad = array_diff($moldIds, array_keys($this->moldSchedules));
        if (!empty($toLoad)) {
            $schedules = DB::table('stage_plan')
                ->whereIn('stage_code', self::MOLD_STAGES)
                ->whereIn('blister_mold_id', $toLoad)
                ->where('active', 1)
                ->where('finished', 0)
                ->whereNotNull('start')
                ->whereNotNull('resourceId')
                ->get(['blister_mold_id', 'start', 'end', 'resourceId']);

            foreach ($toLoad as $id) {
                $this->moldSchedules[$id] = [];
            }
            foreach ($schedules as $s) {
                $this->moldSchedules[$s->blister_mold_id][] = [
                    'start' => Carbon::parse($s->start),
                    'end' => Carbon::parse($s->end),
                    'resourceId' => $s->resourceId
                ];
            }
        }
    }

    protected function checkMoldAvailability($compatibleMolds, Carbon $start, Carbon $end)
    {
        $moldIds = [];
        foreach ($compatibleMolds as $m) {
            $moldIds[] = is_array($m) ? $m['id'] : $m->id;
        }
        $this->loadMoldSchedules($moldIds);

        foreach ($compatibleMolds as $mold) {
            $moldId = is_array($mold) ? $mold['id'] : $mold->id;
            $amount = is_array($mold) ? $mold['amount'] : $mold->amount;

            if (!isset($this->moldSchedules[$moldId])) {
                continue;
            }
            $schedules = $this->moldSchedules[$moldId];
            $concurrentRooms = [];
            foreach ($schedules as $s) {
                if ($s['start']->lt($end) && $s['end']->gt($start)) {
                    $concurrentRooms[$s['resourceId']] = true;
                }
            }
            if (count($concurrentRooms) < $amount) {
                return $moldId;
            }
        }
        return null;
    }

    /**
     * Chỉ chấp nhận khuôn do client gửi lên khi lô thuộc công đoạn có sắp khuôn,
     * phòng đích có kiểm soát khuôn, khuôn còn nằm trong định mức của sản phẩm
     * và lắp được cho máy của phòng đích. Ngược lại trả về null để lịch không
     * mang theo khuôn sai.
     */
    protected function sanitizeBlisterMoldId($moldId, $productCategoryId, $roomId, $stageCode = 7)
    {
        if (empty($moldId) || empty($productCategoryId)) {
            return null;
        }

        // Lô chưa xếp phòng (sidebar): chỉ cần khuôn nằm trong định mức
        $molds = empty($roomId)
            ? $this->declaredMolds($stageCode, $productCategoryId)->all()
            : ($this->moldsForRoom($stageCode, $productCategoryId, $roomId) ?? []);
        foreach ($molds as $mold) {
            if ((string) $mold->id === (string) $moldId) {
                return $mold->id;
            }
        }

        return null;
    }

    /**
     * Chọn khuôn cho một lịch thuộc công đoạn có sắp khuôn (5 ĐH, 7 ĐG) khi sắp
     * lịch thủ công. Ưu tiên giữ lại khuôn đang gán nếu vẫn hợp lệ và còn trống,
     * ngược lại lấy khuôn đầu tiên còn trống trong khoảng sản xuất. Trả về null khi
     * không phải sắp khuôn hoặc không còn khuôn nào rảnh (lịch hiện cảnh báo thiếu khuôn).
     */
    protected function pickBlisterMoldForPlan($productCategoryId, $roomId, $start, $end, $excludeStagePlanId = null, $currentMoldId = null, $stageCode = 7)
    {
        if (empty($productCategoryId) || empty($start) || empty($end)) {
            return null;
        }

        // Phòng không kiểm soát khuôn, hoặc SP chưa khai báo định mức khuôn → không gán khuôn
        $molds = $this->moldsForRoom($stageCode, $productCategoryId, $roomId);
        if (empty($molds)) {
            return null;
        }

        // Xét khuôn đang gán trước để hạn chế đổi khuôn không cần thiết
        $candidates = [];
        foreach ($molds as $mold) {
            if (! empty($currentMoldId) && (string) $mold->id === (string) $currentMoldId) {
                array_unshift($candidates, $mold);
            } else {
                $candidates[] = $mold;
            }
        }

        foreach ($candidates as $mold) {
            $amount = (int) $mold->amount;

            if ($amount <= 0) {
                continue;
            }

            // Một khuôn chỉ dùng được cho tối đa `amount` phòng cùng lúc
            if ($this->moldConcurrentRooms($mold->id, $start, $end, $excludeStagePlanId) < $amount) {
                return $mold->id;
            }
        }

        return null;
    }

    /**
     * Trả về blister_mold_id của sự kiện đóng gói (stage 7) gần nhất trong phòng,
     * tức bộ khuôn đang lắp trên máy ngay trước thời điểm $before.
     * $before = null → lấy sự kiện ĐG mới nhất của phòng (dùng để sắp thứ tự ưu tiên khuôn).
     * Không lọc theo `finished` vì khuôn vẫn nằm trên máy kể cả khi lô đã xong.
     */
    protected function getPreviousMoldInRoom($roomId, ?Carbon $before = null)
    {
        return DB::table('stage_plan')
            ->where('stage_code', 7)
            ->where('resourceId', $roomId)
            ->where('active', 1)
            ->whereNotNull('blister_mold_id')
            ->whereNotNull('start')
            ->when($before, function ($query) use ($before) {
                return $query->where('start', '<', $before);
            })
            ->orderByDesc('start')
            ->value('blister_mold_id');
    }

    protected $order_by = 1;

    protected $selectedDates = [];

    // . lưu ngày nghĩ lấy từ fe
    protected $offDate = [];

    // tạo các khoảng  offdate
    protected $work_sunday = true;

    protected $max_Step = 3;

    protected $reason = null;

    protected $theory = 0;

    protected $prev_orderBy = false;

    // Hạn chế xuống khuôn: ưu tiên phòng có sự kiện ĐG liền trước cùng mã khuôn
    protected $limit_mold_change = true;

    // Số giờ trễ tối đa chấp nhận được để giữ nguyên bộ khuôn
    protected $mold_change_tolerance = 72;

    // Lô được chen lên trước mọi nhóm vì sẽ trễ Ngày HH NL chính / HH BB: plan_master_id => [deadline, upto]
    protected array $deadlinePriority = [];

    // Sắp lịch tự động: chiến dịch xếp xuyên qua lịch BT-HC-TI chưa bắt đầu, sắp xong mới dời BT-HC-TI (MaintenanceShiftService)
    protected bool $campaignSkipsMaintenance = false;

    // Đang tìm phòng cho một chiến dịch: bảng phòng bận bỏ qua lịch BT-HC-TI chưa bắt đầu
    protected bool $ignorePendingMaintenance = false;


    protected $stage_Name = [
        1 => 'Cân NL',
        3 => 'PC',
        4 => 'THT',
        5 => 'ĐH',
        6 => 'BP',
        7 => 'ĐGSC',
        10 => 'ĐGTC',
        11 => 'In BB',
    ];

    protected $processed_stage_code_Id = [];

    // plan_master có công thức BTP khai cả PC (prepering) và THT (blending) nhưng không có
    // công đoạn THT (stage_code = 4, active = 1) nào được xếp — PC và THT làm chung phòng của
    // công đoạn PC. Với các lô này, BTP ra khỏi phòng PC thực chất là bán thành phẩm sau THT
    // nên hạn biệt trữ sau PC được tính theo quarantine_blending thay vì quarantine_preparing.
    protected $mergedPcThtPlanMasters = [];

    // Mọi công đoạn active của các lô đang chấm màu (code => dòng), không giới hạn khoảng ngày. Xem loadLotStages().
    protected $lotStages = [];

    // plan_master_id => dòng đóng gói (ĐGSC / ĐGTC) kết thúc muộn nhất của lô
    protected $lotLastPackaging = [];

    // Dòng In Bao Bì (11) theo code ĐGSC (mỗi lô chính một dòng in, lô chia thị trường chung code ĐGSC nên cùng tra ra dòng này):
    // ĐGSC không trỏ về nó nên tra riêng. Xem loadLotStages().
    protected $lotPrintPackaging = [];

    // ĐGSC bắt đầu sớm nhất trong nhóm chia lô, chỉ nạp cho lô có In Bao Bì (code ĐGSC => dòng)
    protected $lotFirstPrimary = [];

    // Lịch có ngày bắt đầu cách hôm nay quá số ngày này thì nhắc kiểm tra nhầm năm / tháng
    const FAR_SCHEDULE_DAYS = 180;

    // Màu vi phạm theo thứ tự ưu tiên (nặng → nhẹ) kèm textColor, dùng ở colorEvent()
    const SEVERITY_TEXT_COLORS = [
        '#920000ff' => '#ffffff',   // Cảnh Báo Ngày Đáp Ứng NL/BB      (chặn submit)
        '#4d4b4bff' => '#ffffff',   // Lỗi Cân NL / Sai Trình Tự CĐ     (chặn submit)
        '#e54a4aff' => '#ffffff',   // Không Đáp Ứng Ngày Cần Hàng      (chặn submit)
        '#0f766eff' => '#ffffff',   // Thiếu Lịch Công Đoạn Liền Trước  (cảnh báo)
        '#e67e22'   => '#ffffff',   // Sai Thiết Bị Nguồn NL            (cảnh báo)
        '#ffd500ff' => '#ffffff',   // Thiếu / Sai / Trùng Khuôn        (cảnh báo)
        '#bda124ff' => '#ffffff',   // Quá Hạn Biệt Trữ                 (cảnh báo)
        '#e4e405e2' => '#fb0101e2', // Lô Thẩm Định Vệ Sinh             (thông tin)
    ];

    public function test()
    {
        // $this->Auto_updateDepartment ();

    }


    public function index()
    {

        session()->put(['title' => 'LỊCH SẢN XUẤT']);

        return view('app');
    }

    // thời gian của từng phòng
    public function getRoomStatistics($startDate, $endDate)
    {

        // chuẩn hoá ngày giờ (chuỗi dạng MySQL)
        $start = Carbon::parse($startDate)->format('Y-m-d H:i:s');

        $end = Carbon::parse($endDate)->format('Y-m-d H:i:s');

        $startCarbon = Carbon::parse($start);

        $endCarbon = Carbon::parse($end);

        $totalSeconds = $startCarbon->diffInSeconds($endCarbon);

        if ($totalSeconds <= 0) {

            return collect();
        }

        // Lấy tất cả các bản ghi chồng lấn với khoảng thời gian yêu cầu
        $plans = DB::table('stage_plan as sp')
            ->select('sp.resourceId', 'sp.start', 'sp.end', 'sp.end_clearning')
            ->where('sp.deparment_code', session('user.production_code'))
            ->whereRaw('GREATEST(sp.start, ?) < LEAST(COALESCE(sp.end_clearning, sp.end, sp.start), ?)', [$start,  $end])
            ->get();

        // Nhóm theo resourceId
        $grouped = $plans->groupBy('resourceId');

        $result = $grouped->map(function ($items, $resourceId) use ($start, $end, $totalSeconds) {

            $intervals = [];

            foreach ($items as $item) {

                $e = $item->end_clearning ?? $item->end ?? $item->start;

                $itemStart = max(strtotime($item->start), strtotime($start));

                $itemEnd = min(strtotime($e), strtotime($end));

                if ($itemStart < $itemEnd) {

                    $intervals[] = [
                        'start' => $itemStart,
                        'end' => $itemEnd,
                    ];
                }
            }

            // Thuật toán gộp các khoảng thời gian (Merge Intervals)
            usort($intervals, function ($a, $b) {

                return $a['start'] <=> $b['start'];
            });

            $merged = [];

            if (! empty($intervals)) {

                $current = $intervals[0];

                for ($i = 1; $i < count($intervals); $i++) {

                    if ($intervals[$i]['start'] <= $current['end']) {

                        $current['end'] = max($current['end'], $intervals[$i]['end']);
                    } else {

                        $merged[] = $current;

                        $current = $intervals[$i];
                    }
                }

                $merged[] = $current;
            }

            $busySeconds = 0;

            foreach ($merged as $interval) {

                $busySeconds += ($interval['end'] - $interval['start']);
            }

            $busy_hours = $busySeconds / 3600;

            $total_hours = $totalSeconds / 3600;

            return (object) [
                'resourceId' => $resourceId,
                'total_hours' => $total_hours,
                'busy_hours' => $busy_hours,
                'free_hours' => $total_hours - $busy_hours,
            ];
        })->values();

        return $result;
    }

    // trả về tổngsản lượng lý thuyết
    public function yield($startDate, $endDate, $group_By)
    {

        $startDate = Carbon::parse($startDate);

        $endDate = Carbon::parse($endDate);

        $stage_plan_100 = DB::table('stage_plan as sp')
            ->whereRaw('((sp.start >= ? AND sp.end <= ?))', [$startDate,  $endDate])
            ->whereNotNull('sp.start')
            ->where('sp.deparment_code', session('user.production_code'))
            ->select(
                "sp.$group_By",
                DB::raw('SUM(sp.Theoretical_yields) as total_qty'),
                DB::raw('
                        CASE
                                WHEN sp.stage_code <= 4 THEN "Kg"
                                ELSE "ĐV"
                        END as unit
                        ')
            )
            ->groupBy("sp.$group_By", 'unit')
            ->get();

        $stage_plan_part = DB::table('stage_plan as sp')
            ->whereRaw('(sp.start < ? AND sp.end > ?) AND NOT (sp.start >= ? AND sp.end <= ?)', [$endDate,  $startDate,  $startDate,  $endDate])
            ->whereNotNull('sp.start')
            ->where('sp.deparment_code', session('user.production_code'))
            ->select(
                "sp.$group_By",
                DB::raw('
                        SUM(
                                sp.Theoretical_yields *
                                TIME_TO_SEC(TIMEDIFF(LEAST(sp.end, "' . $endDate . '"), GREATEST(sp.start, "' . $startDate . '"))) /
                                TIME_TO_SEC(TIMEDIFF(sp.end, sp.start))
                        ) as total_qty
                        '),
                DB::raw('
                        CASE
                                WHEN sp.stage_code <= 4 THEN "Kg"
                                ELSE "ĐV"
                        END as unit
                        ')
            )
            ->groupBy("sp.$group_By", 'unit')
            ->get();

        $merged = $stage_plan_100->merge($stage_plan_part)
            ->groupBy(function ($item) use ($group_By) {

                return $item->$group_By . '-' . $item->unit;
            })
            ->map(function ($items) use ($group_By) {

                return (object) [
                    $group_By => $items->first()->$group_By,
                    'unit' => $items->first()->unit,
                    'total_qty' => round($items->sum('total_qty'), 2), // 👈 làm tròn 2 chữ số
                ];
            })
            ->values();

        return $merged;
    }

    protected function getEvents($production, $startDate, $endDate, $clearning, int $theory)
    {

        $startDate = Carbon::parse($startDate)->toDateTimeString();

        $endDate = Carbon::parse($endDate)->toDateTimeString();

        $room_code = DB::table('room')->where('deparment_code', $production)->pluck('code', 'id');

        $is_own_department = ($production === session('user')['department'] || session('user')['department'] === "COMP" || session('user')['department'] === "BOD");

        $has_permission_maintenance = $is_own_department || user_has_role('Admin') || user_has_permission(session('user')['userId'], 'plan_maintenance_scheduler', 'boolean');
        $has_permission_production = $is_own_department || user_has_role('Schedualer', 'Admin', 'Leader');
        $maxFinishedStage = DB::table('stage_plan')
            ->where('finished', 1)
            ->where('stage_code', '!=', Stage::PRINT_PACKAGING) // In Bao Bì không phản ánh tiến độ lô
            ->select(
                'plan_master_id',
                DB::raw('MAX(stage_code) as max_finished_stage')
            )
            ->groupBy('plan_master_id');


        // 2️⃣ Lấy danh sách stage_plan (gộp toàn bộ join)
        $event_plans = DB::table('stage_plan as sp')
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', '=', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('plan_master.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('quota_maintenance', function ($join) {
                $join->on('plan_master.product_caterogy_id', '=', 'quota_maintenance.id')
                    ->where('plan_list.type', '=', 0);
            })
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', '=', 'intermediate_category.intermediate_code')
            ->leftJoin('product_name', 'intermediate_category.product_name_id', '=', 'product_name.id')
            ->leftJoin('dosage', 'intermediate_category.dosage_id', '=', 'dosage.id')
            ->leftJoinSub($maxFinishedStage, 'sp_max', function ($join) {

                $join->on('sp.plan_master_id', '=', 'sp_max.plan_master_id');
            })
            ->leftJoin('stage_plan as sp_last', function ($join) {

                $join->on('sp.plan_master_id', '=', 'sp_last.plan_master_id')
                    ->on('sp_last.stage_code', '=', 'sp_max.max_finished_stage');
            })
            ->leftJoin('blister_mold', 'sp.blister_mold_id', '=', 'blister_mold.id')
            // Thị trường của thành phẩm: badge trên khối Đóng gói (ĐGSC 7, ĐGTC 10)
            ->leftJoin('market', 'finished_product_category.market_id', '=', 'market.id')

            ->where('sp.active', 1)
            ->whereNotNull('sp.resourceId')
            ->where(function ($query) use ($has_permission_production, $has_permission_maintenance) {
                $query->where(function ($q) use ($has_permission_production) {
                    $q->where('sp.stage_code', '!=', 8);
                    if (!$has_permission_production) {
                        $q->where(function ($q2) {
                            $q2->where('sp.submit', 1)
                                ->orWhere('sp.finished', 1);
                        });
                    }
                })->orWhere(function ($q) use ($has_permission_maintenance) {
                    $q->where('sp.stage_code', '=', 8);
                    if (!$has_permission_maintenance) {
                        $q->where(function ($q2) {
                            $q2->where('sp.submit', 1)
                                ->orWhere('sp.finished', 1);
                        });
                    }
                });
            })
            ->where('sp.deparment_code', $production)
            ->where(function ($q) {

                $q->whereNotNull('sp.start')
                    ->orWhereNotNull('sp.actual_start');
            })
            ->where(function ($q) use ($startDate, $endDate) {

                $q->whereRaw('(sp.start <= ? AND sp.end >= ?)', [$endDate,  $startDate])
                    ->orWhereRaw('(sp.start_clearning <= ? AND sp.end_clearning >= ?)', [$endDate,  $startDate])
                    ->orWhereRaw('(sp.actual_start <= ? AND sp.actual_end >= ?)', [$endDate,  $startDate])
                    ->orWhereRaw('(sp.actual_start_clearning <= ? AND sp.actual_end_clearning >= ?)', [$endDate,  $startDate]);
            })
            ->select(
                'sp.id',
                'sp.code',

                DB::raw("
                                CASE
                                        WHEN sp_max.max_finished_stage IS NULL THEN 'Chưa làm'
                                        WHEN sp_max.max_finished_stage = 1 THEN 'Đã Cân'
                                        WHEN sp_max.max_finished_stage = 3 THEN 'Đã PC'
                                        WHEN sp_max.max_finished_stage = 4 THEN 'Đã THT'
                                        WHEN sp_max.max_finished_stage = 5 THEN 'Đã ĐH'
                                        WHEN sp_max.max_finished_stage = 6 THEN 'Đã BP'
                                        WHEN sp_max.max_finished_stage = 7 THEN 'Hoàn Tất'
                                        ELSE 'Chưa làm'
                                END AS status
                                "),

                DB::raw("
                                CASE
                                        WHEN sp.stage_code IN (8, 9) THEN sp.title
                                        ELSE CONCAT(
                                        product_name.name,
                                        '-',
                                        COALESCE(plan_master.actual_batch, plan_master.batch)
                                        )
                                END AS title,
                                product_name.name as product_name,
                                COALESCE(plan_master.actual_batch, plan_master.batch) as batch_name,
                                plan_master.actual_batch as actual_batch
                        "),
                DB::raw("
                                CASE
                                        WHEN sp.stage_code IN (1, 3, 4) AND sp.weigh_name IS NOT NULL THEN sp.weigh_name
                                        WHEN sp.stage_code = 2 AND dosage.name LIKE '%phim%' THEN 'Tá dược BP'
                                        WHEN sp.stage_code = 2 AND dosage.name LIKE '%nang%' THEN 'Nang Rỗng'
                                        ELSE NULL
                                END AS w2
                        "),

                'sp.start',
                'sp.end',
                'sp.start_clearning',
                'sp.end_clearning',

                'sp.actual_start',
                'sp.actual_end',
                'sp.actual_start_clearning',
                'sp.actual_end_clearning',

                'sp.first_in_campaign',

                'sp.title_clearning',
                'sp.resourceId',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.stage_code',
                'sp.weigh_index',
                'sp.weigh_name',
                'sp.finished',
                'sp.quarantine_time',
                'sp.tank',
                'sp.keep_dry',
                'sp.yields',
                'sp.order_by',
                'sp.clearning_validation',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.immediately',
                'sp.submit',
                'sp.comfirm_of_lead',
                'sp.comfirm_of_lead_by',
                'sp.comfirm_of_lead_at',
                'sp.accept_quarantine',
                'sp.campaign_code',
                'sp.schedualed_by',
                'sp.blister_mold_id',
                'blister_mold.code as blister_mold_code',
                'market.code as market_code',
                'market.name as market_name',
                //'quota_maintenance.Inst_sch_type',

                'finished_product_category.intermediate_code',
                'plan_master.expected_date',
                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',

                'plan_master.expired_material_date',
                'plan_master.allow_weight_before_date',

                'plan_master.preperation_before_date',
                'plan_master.blending_before_date',
                'plan_master.forming_before_date',
                'plan_master.coating_before_date',

                'plan_master.parkaging_before_date',
                'plan_master.expired_packing_date',

                'plan_master.percent_parkaging',

                'plan_master.is_val',
                'plan_master.excess_pro_return_lot',
                'plan_master.level',
                'intermediate_category.quarantine_total',

                // ĐGSC (7) + ĐGTC (10): định mức theo cả mã TP ("<BTP>_<TP>_<phòng>"); trước đây ĐGTC ra "_NA_" → Gantt không tra được định mức ĐGTC
                DB::raw("CASE
                                        WHEN sp.stage_code = 11 THEN
                                        CONCAT(finished_product_category.intermediate_code, '_', finished_product_category.finished_product_code, '_', sp.resourceId, '_11')
                                        WHEN sp.stage_code IN (7, 10) THEN
                                        CONCAT(finished_product_category.intermediate_code, '_', finished_product_category.finished_product_code, '_', sp.resourceId)
                                        ELSE 
                                        CONCAT(finished_product_category.intermediate_code, '_NA_', sp.resourceId)
                                END as process_code
                                "),

                DB::raw('
                                CASE
                                WHEN sp.stage_code = 1 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_weight * 24
                                        ELSE intermediate_category.quarantine_weight END
                                WHEN sp.stage_code = 2 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN 45 * 24
                                        ELSE 45 END
                                WHEN sp.stage_code = 3 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_preparing * 24
                                        ELSE intermediate_category.quarantine_preparing END
                                WHEN sp.stage_code = 4 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_blending * 24
                                        ELSE intermediate_category.quarantine_blending END
                                WHEN sp.stage_code = 5 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_forming * 24
                                        ELSE intermediate_category.quarantine_forming END
                                WHEN sp.stage_code = 6 THEN
                                        CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_coating * 24
                                        ELSE intermediate_category.quarantine_coating END
                                ELSE 0
                                END as quarantine_time_limit_hour'),

                DB::raw('CASE WHEN intermediate_category.quarantine_time_unit = 1
                                        THEN intermediate_category.quarantine_blending * 24
                                        ELSE intermediate_category.quarantine_blending END as quarantine_blending_hour')
            )
            ->orderBy('sp.plan_master_id')
            ->orderBy('sp.stage_code')
            ->get();

        // Các lô PC+THT làm chung phòng PC: hạn biệt trữ sau PC được chấm theo quarantine_blending
        $this->loadMergedPcThtPlanMasters($event_plans->pluck('plan_master_id')->all());

        // 3️⃣ Ma trận cảnh báo nguồn NL: thiết bị được phép của từng lô, tải 1 lần cho cả vòng lặp
        $sourceWarningRules = $this->materialSourceWarningRules($event_plans, $production);

        // Lô đang giữ phòng (Nhận phòng ở trang Thực Thi Sản Xuất, chưa Trả phòng) và lô đã Trả phòng nhưng chưa xác nhận
        // hoàn thành: đã có thanh riêng (running_events: "đang diễn ra" / "chờ xác nhận") nên không vẽ khối lịch lý thuyết
        // hay thực tế của lô đó
        $occupancy = app(RoomOccupancyService::class);
        $hiddenPlanIds = $occupancy->runningRooms($production)->flatten()->pluck('id')
            ->merge($occupancy->awaitingConfirmation($production, $startDate, $endDate)->pluck('id'))
            ->flip()->all();

        // 4️⃣ Gom nhóm theo plan_master_id
        $groupedPlans = $event_plans->groupBy('plan_master_id');

        $events = collect();

        // 5️⃣ duyệt từng nhóm (theo batch sản xuất)
        foreach ($groupedPlans as $plans) {

            $plans = $plans->values();
            // sắp sẵn theo stage_code ở query
            for ($i = 0,  $n = $plans->count(); $i < $n; $i++) {

                $storage_capacity = null;

                $plan = $plans[$i];

                if (isset($hiddenPlanIds[$plan->id])) {
                    continue;
                }

                $subtitle = null;
                $violation_colors = [];
                $mold_code = null;

                [$color_event,  $textColor,  $subtitle, $violation_colors, $mold_warning, $mold_code, $v_pre_id, $v_pre_end, $v_suc_id, $v_suc_start, $source_warning, $source_reminder] = $this->colorEvent($plan, $plans, $i, $room_code, $sourceWarningRules);

                // 🎯 lịch chưa hoàn thành (lô đang giữ phòng / chờ xác nhận đã bỏ qua ở trên)
                if ($plan->start && $plan->finished == 0) {

                    $events->push([
                        'plan_id' => $plan->id,
                        'id' => "{$plan->id}-main",
                        'title' => $plan->title . '-' . $plan->w2,
                        'start' => $plan->start,
                        'end' => $plan->end,
                        'resourceId' => $plan->resourceId,
                        'color' => $plan->finished == 1 ? '#002af9ff' : $color_event,
                        'textColor' => $textColor,
                        'plan_master_id' => $plan->plan_master_id,
                        'stage_code' => $plan->stage_code,
                        'is_clearning' => false,
                        // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                        'comfirm_of_lead' => $plan->comfirm_of_lead,
                        'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                        'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                        'finished' => $plan->finished,
                        'level' => $plan->level,
                        'process_code' => $plan->process_code,
                        'weigh_index' => $plan->weigh_index ?? 1,
                        'weigh_name' => $plan->weigh_name ?? null,
                        'keep_dry' => $plan->keep_dry,
                        'tank' => $plan->tank,
                        'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                        'submit' => $plan->submit,
                        'storage_capacity' => $storage_capacity,
                        'subtitle' => $subtitle,
                        'violation_colors' => $violation_colors,
                        'violation_predecessor_id' => $v_pre_id,
                        'violation_predecessor_end' => $v_pre_end,
                        'violation_successor_id' => $v_suc_id,
                        'violation_successor_start' => $v_suc_start,
                        'sequence_locked' => $plan->sequence_locked ?? false,
                        'missing_predecessors' => $plan->missing_predecessors ?? null,
                        'campaign_code' => $plan->campaign_code,
                        'status' => $plan->status,
                        'first_in_campaign' => $plan->first_in_campaign,
                        'product_name' => $plan->product_name,
                        'batch_name' => $plan->batch_name,
                        'actual_batch' => $plan->actual_batch,
                        'code' => $plan->code,
                        'predecessor_code' => $plan->predecessor_code,
                        'nextcessor_code' => $plan->nextcessor_code,
                        'schedualed_by' => $plan->schedualed_by,
                        'title_clearning' => $plan->title_clearning,
                        'mold_warning' => $mold_warning,
                        'source_warning' => $source_warning,
                        'source_reminder' => $source_reminder,
                        'blister_mold_code' => $plan->blister_mold_code ?? $mold_code,
                        'market_code' => Stage::isByProduct($plan->stage_code) ? $plan->market_code : null,
                        'market_name' => Stage::isByProduct($plan->stage_code) ? $plan->market_name : null,
                        'market_flags' => Stage::isByProduct($plan->stage_code) ? MarketFlag::urls($plan->market_code) : [],
                    ]);
                }

                // 🎯 lịch đã hoàn thành
                if (($clearning && $plan->start_clearning && ! $plan->actual_start_clearning && $plan->yields >= 0 && $plan->finished == 0) ||
                    ($clearning && $plan->actual_start_clearning && ! $plan->actual_start_clearning && $plan->yields >= 0 && $plan->finished == 0)
                ) {

                    $events->push([
                        'plan_id' => $plan->id,
                        'id' => "{$plan->id}-cleaning",
                        'title' => $plan->title_clearning ?? 'VS',
                        'start' => $plan->actual_start_clearning ?? $plan->start_clearning,
                        'end' => $plan->actual_end_clearning ?? $plan->end_clearning,
                        'resourceId' => $plan->resourceId,
                        'color' => '#a1a2a2ff',
                        'textColor' => $textColor,
                        'plan_master_id' => $plan->plan_master_id,
                        'stage_code' => $plan->stage_code,
                        'is_clearning' => true,
                        'finished' => $plan->finished,
                        'process_code' => $plan->process_code,
                        'weigh_index' => $plan->weigh_index ?? 1,
                        'weigh_name' => $plan->weigh_name ?? null,
                        'campaign_code' => $plan->campaign_code,
                        'product_name' => $plan->product_name,
                        'batch_name' => $plan->batch_name,
                        'actual_batch' => $plan->actual_batch,
                        'code' => $plan->code,
                        'predecessor_code' => $plan->predecessor_code,
                        'nextcessor_code' => $plan->nextcessor_code,
                        'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                        'title_clearning' => $plan->title_clearning,
                    ]);
                }

                // 🎯 Lịch bảo trì hoàn thành theo KH (không có actual_start)
                if ($plan->stage_code == 8 && $plan->finished == 1 && $plan->start && !$plan->actual_start) {
                    $events->push([
                        'plan_id' => $plan->id,
                        'id' => "{$plan->id}-main",
                        'title' => $plan->title . ' (X)',
                        'start' => $plan->start,
                        'end' => $plan->end,
                        'code' => $plan->code,
                        'predecessor_code' => $plan->predecessor_code,
                        'nextcessor_code' => $plan->nextcessor_code,
                        'resourceId' => $plan->resourceId,
                        'color' => '#aed9f1',
                        'textColor' => '#003A4F',
                        'plan_master_id' => $plan->plan_master_id,
                        'stage_code' => $plan->stage_code,
                        'is_clearning' => false,
                        // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                        'comfirm_of_lead' => $plan->comfirm_of_lead,
                        'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                        'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                        'status' => $plan->status,
                        'finished' => $plan->finished,
                        'level' => $plan->level,
                        'process_code' => $plan->process_code,
                        'weigh_index' => $plan->weigh_index ?? 1,
                        'weigh_name' => $plan->weigh_name ?? null,
                        'keep_dry' => $plan->keep_dry,
                        'tank' => $plan->tank,
                        'storage_capacity' => $storage_capacity,
                        'campaign_code' => $plan->campaign_code,
                        'product_name' => $plan->product_name,
                        'batch_name' => $plan->batch_name,
                        'actual_batch' => $plan->actual_batch,
                        'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                        'title_clearning' => $plan->title_clearning,
                    ]);
                }

                if ($plan->actual_start && $plan->finished == 1) {

                    // Lịch BT / TI / HC xác nhận hoàn thành bằng Trả phòng ở trang Thực Thi Sản Xuất: màu "Lịch HC-BT Đã Xác Nhận Hoàn Thành"
                    $maintReleased = in_array((int) $plan->stage_code, RoomOccupancyService::NOT_LOT_STAGES, true) && $plan->actual_start >= RoomOccupancyService::TRACK_FROM;

                    if ($theory == 0) {

                        // Lich thực tế
                        $events->push([
                            'plan_id' => $plan->id,
                            'id' => "{$plan->id}-main",
                            'title' => $plan->title . (in_array((int) $plan->stage_code, [1, 3, 4], true) && $plan->w2 ? '-' . $plan->w2 : ''),
                            'start' => $plan->actual_start,
                            'end' => $plan->actual_end,
                            'resourceId' => $plan->resourceId,
                            'color' => $maintReleased ? '#aed9f1' : '#002af9ff',
                            'textColor' => $maintReleased ? '#003A4F' : $textColor,
                            'plan_master_id' => $plan->plan_master_id,
                            'stage_code' => $plan->stage_code,
                            'is_clearning' => false,
                            // Lịch BT-HC đã Nhận + Trả phòng: Gantt không vẽ viền cảnh báo trễ hạn nữa
                            'room_received' => $maintReleased,
                            // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                            'comfirm_of_lead' => $plan->comfirm_of_lead,
                            'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                            'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                            'status' => $plan->status,
                            'finished' => $plan->finished,
                            'level' => $plan->level,
                            'process_code' => $plan->process_code,
                            'weigh_index' => $plan->weigh_index ?? 1,
                            'weigh_name' => $plan->weigh_name ?? null,
                            'keep_dry' => $plan->keep_dry,
                            'tank' => $plan->tank,
                            'storage_capacity' => $storage_capacity,
                            'campaign_code' => $plan->campaign_code,
                            'product_name' => $plan->product_name,
                            'batch_name' => $plan->batch_name,
                            'actual_batch' => $plan->actual_batch,
                            'code' => $plan->code,
                            'predecessor_code' => $plan->predecessor_code,
                            'nextcessor_code' => $plan->nextcessor_code,
                            'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                            'mold_warning' => $mold_warning,
                            'blister_mold_code' => $plan->blister_mold_code ?? $mold_code,
                            'market_code' => Stage::isByProduct($plan->stage_code) ? $plan->market_code : null,
                            'market_name' => Stage::isByProduct($plan->stage_code) ? $plan->market_name : null,
                            'market_flags' => Stage::isByProduct($plan->stage_code) ? MarketFlag::urls($plan->market_code) : [],
                        ]);

                        // Đã xác nhận sản xuất (✓) nhưng chưa xác nhận vệ sinh: hiện vệ sinh theo kế hoạch
                        // (tịnh tuyến đã dời nó ra sau giờ kết thúc thực tế). Vệ sinh kế hoạch nằm trước giờ kết thúc thực tế thì bỏ.
                        $pendingCleaning = ! $plan->actual_start_clearning && $plan->start_clearning && $plan->actual_end
                            && strtotime($plan->start_clearning) >= strtotime($plan->actual_end);

                        // event lich vs thực tế
                        if ($clearning && $plan->yields >= 0) {

                            [$clean_color, $clean_text_color] = $pendingCleaning
                                ? ['#a1a2a2ff', $textColor]
                                : ($maintReleased ? ['#aed9f1', '#003A4F'] : ['#002af9ff', $textColor]);

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-cleaning",
                                'title' => $plan->title_clearning,
                                'start' => $pendingCleaning ? $plan->start_clearning : $plan->actual_start_clearning,
                                'end' => $pendingCleaning ? $plan->end_clearning : $plan->actual_end_clearning,
                                'resourceId' => $plan->resourceId,
                                'color' => $clean_color,
                                'textColor' => $clean_text_color,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => true,
                                'finished' => $plan->finished,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                                'title_clearning' => $plan->title_clearning,
                            ]);
                        }
                    } elseif ($theory == 1) {

                        if ($plan->start) {

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-main-theory",
                                'title' => trim($plan->title . '- Lịch Lý Thuyết' ?? ''),
                                'start' => $plan->start,
                                'end' => $plan->end,
                                'resourceId' => $plan->resourceId,
                                'color' => '#8397faff',
                                'textColor' => $textColor,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => false,
                                // Lịch BT-HC đã Nhận + Trả phòng: Gantt không vẽ viền cảnh báo trễ hạn nữa
                                'room_received' => $maintReleased,
                                // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                                'comfirm_of_lead' => $plan->comfirm_of_lead,
                                'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                                'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                                'status' => $plan->status,
                                'finished' => $plan->finished,
                                'level' => $plan->level,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'keep_dry' => $plan->keep_dry,
                                'tank' => $plan->tank,
                                'storage_capacity' => $storage_capacity,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,

                            ]);
                        }

                        // event lich vs lý thuyết
                        if ($clearning && $plan->yields >= 0 && $plan->start_clearning) {

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-cleaning-theory",
                                'title' => $plan->title_clearning . ' - Lịch Lý Thuyết' ?? 'Vệ sinh',
                                'start' => $plan->start_clearning,
                                'end' => $plan->end_clearning,
                                'resourceId' => $plan->resourceId,
                                'color' => '#8397faff',
                                'textColor' => $textColor,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => true,
                                'finished' => $plan->finished,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,

                            ]);
                        }
                    } elseif ($theory == 2) {

                        $events->push([
                            'plan_id' => $plan->id,
                            'id' => "{$plan->id}-main",
                            'title' => $plan->title . (in_array((int) $plan->stage_code, [1, 3, 4], true) && $plan->w2 ? '-' . $plan->w2 : ''),
                            'start' => $plan->actual_start,
                            'end' => $plan->actual_end,
                            'resourceId' => $plan->resourceId,
                            'color' => '#002af9ff',
                            'textColor' => $textColor,
                            'plan_master_id' => $plan->plan_master_id,
                            'stage_code' => $plan->stage_code,
                            'is_clearning' => false,
                            // Lịch BT-HC đã Nhận + Trả phòng: Gantt không vẽ viền cảnh báo trễ hạn nữa
                            'room_received' => $maintReleased,
                            // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                            'comfirm_of_lead' => $plan->comfirm_of_lead,
                            'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                            'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                            'status' => $plan->status,
                            'finished' => $plan->finished,
                            'level' => $plan->level,
                            'process_code' => $plan->process_code,
                            'weigh_index' => $plan->weigh_index ?? 1,
                            'weigh_name' => $plan->weigh_name ?? null,
                            'keep_dry' => $plan->keep_dry,
                            'tank' => $plan->tank,
                            'storage_capacity' => $storage_capacity,
                            'campaign_code' => $plan->campaign_code,
                            'product_name' => $plan->product_name,
                            'batch_name' => $plan->batch_name,
                            'actual_batch' => $plan->actual_batch,
                            'code' => $plan->code,
                            'predecessor_code' => $plan->predecessor_code,
                            'nextcessor_code' => $plan->nextcessor_code,
                            'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                            'title_clearning' => $plan->title_clearning,
                        ]);

                        // event lich vs thực tế
                        if ($clearning && $plan->yields >= 0) {

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-cleaning",
                                'title' => $plan->title_clearning,
                                'start' => $plan->actual_start_clearning,
                                'end' => $plan->actual_end_clearning,
                                'resourceId' => $plan->resourceId,
                                'color' => '#002af9ff',
                                'textColor' => $textColor,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => true,
                                'finished' => $plan->finished,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                                'title_clearning' => $plan->title_clearning,
                            ]);
                        }

                        if ($plan->start) {

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-main-theory",
                                'title' => trim($plan->title . '- Lịch Lý Thuyết' ?? ''),
                                'start' => $plan->start,
                                'end' => $plan->end,
                                'resourceId' => $plan->resourceId,
                                'color' => '#8397faff',
                                'textColor' => $textColor,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => false,
                                // Lịch BT-HC đã Nhận + Trả phòng: Gantt không vẽ viền cảnh báo trễ hạn nữa
                                'room_received' => $maintReleased,
                                // Lead đã xác nhận sẽ chạy đúng lịch này → hiện tick xanh trên Gantt
                                'comfirm_of_lead' => $plan->comfirm_of_lead,
                                'comfirm_of_lead_by' => $plan->comfirm_of_lead_by,
                                'comfirm_of_lead_at' => $plan->comfirm_of_lead_at,
                                'status' => $plan->status,
                                'finished' => $plan->finished,
                                'level' => $plan->level,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'keep_dry' => $plan->keep_dry,
                                'tank' => $plan->tank,
                                'storage_capacity' => $storage_capacity,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                                'title_clearning' => $plan->title_clearning,
                            ]);
                        }

                        // event lich vs lý thuyết
                        if ($clearning && $plan->yields >= 0 && $plan->start_clearning) {

                            $events->push([
                                'plan_id' => $plan->id,
                                'id' => "{$plan->id}-cleaning-theory",
                                'title' => $plan->title_clearning . ' - Lịch Lý Thuyết' ?? 'Vệ sinh',
                                'start' => $plan->start_clearning,
                                'end' => $plan->end_clearning,
                                'resourceId' => $plan->resourceId,
                                'color' => '#8397faff',
                                'textColor' => $textColor,
                                'plan_master_id' => $plan->plan_master_id,
                                'stage_code' => $plan->stage_code,
                                'is_clearning' => true,
                                'finished' => $plan->finished,
                                'process_code' => $plan->process_code,
                                'weigh_index' => $plan->weigh_index ?? 1,
                                'weigh_name' => $plan->weigh_name ?? null,
                                'campaign_code' => $plan->campaign_code,
                                'product_name' => $plan->product_name,
                                'batch_name' => $plan->batch_name,
                                'actual_batch' => $plan->actual_batch,
                                'code' => $plan->code,
                                'predecessor_code' => $plan->predecessor_code,
                                'nextcessor_code' => $plan->nextcessor_code,
                                'expected_date' => $plan->expected_date ? Carbon::parse($plan->expected_date)->format('Y-m-d') : null,
                                'title_clearning' => $plan->title_clearning,
                            ]);
                        }
                    }
                }
            }
        }

        // 🔥 Gộp các công đoạn 1 & 2 mang cùng Campaign, thời gian, phòng
        $weighingStages = $events->whereIn('stage_code', [1,  2]);

        $otherStages = $events->whereNotIn('stage_code', [1,  2]);

        $groupedWeighing = $weighingStages->groupBy(function ($event) {

            $e = (object) $event;

            $isTheory = strpos($e->id, '-theory') !== false;

            $isFinished = ($e->finished ?? 0) == 1;

            // tiêu đề yêu cầu mới: chỉ so khớp start, resourceid và stage_code
            // vẫn giữ is_clearning và istheory để tránh gộp main và cleaning hoặc theory và actual
            // Cân NL nhiều lần: mỗi lần cân định mức riêng nên không gộp các lần cân khác nhau
            return $e->start . '_' . $e->resourceId . '_' . $e->stage_code . '_' . ($e->weigh_index ?? 1) . '_' . ($e->is_clearning ? 'CL' : 'MN') . '_' . ($isTheory ? 'TH' : 'AC');
        })->map(function ($group) {

            $first = (object) $group->first();

            $first = clone $first;

            $isTheory = strpos($first->id, '-theory') !== false;

            $isFinished = ($first->finished ?? 0) == 1;

            if ($group->count() > 1) {

                $pureIds = $group->pluck('plan_id')->toArray();

                $suffix = $isTheory ? '-theory' : '';

                $typeSuffix = $first->is_clearning ? '-cleaning' : '-main';

                $first->id = implode(',', $pureIds) . $typeSuffix . $suffix;

                // Tính toán min Start và max End cho tất cả các sự kiện gộp Stage 1 & 2
                $first->start = $group->min('start');

                $first->end = $group->max('end');

                if (! $first->is_clearning) {

                    // Event gộp chỉ được coi là Lead đã xác nhận khi mọi lô trong nhóm đều đã xác nhận
                    $first->comfirm_of_lead = (int) $group->min('comfirm_of_lead');

                    // Gom danh sách số lô (batch) - Ưu tiên actual_batch cho Finished/Theory
                    $batchField = ($isFinished || $isTheory) ? 'actual_batch' : 'batch_name';

                    $allBatches = $group->pluck($batchField)->unique()->filter()->toArray();

                    // fallback nếu actual_batch trống (đặc biệt cho theory)
                    if (empty($allBatches)) {

                        $allBatches = $group->pluck('batch_name')->unique()->filter()->toArray();
                    }

                    // Tiêu đề gộp: Product_Name (Batch1, Batch2...)
                    $productName = $first->product_name ?? $first->title ?? 'Sản phẩm';

                    $batchList = implode(', ', $allBatches);

                    $first->title = "{$productName} ({$batchList})"
                        . ((int) $first->stage_code === 1 && ! empty($first->weigh_name) ? ' - ' . $first->weigh_name : '');
                }
            }

            return $first;
        })->values();

        $events = $otherStages->concat($groupedWeighing)->values();

        $percentMap = $event_plans->pluck('percent_parkaging', 'id')->toArray();
        // Lô thu hồi dư phẩm (plan_master.excess_pro_return_lot): badge treo "Thu hồi" trên mọi công đoạn.
        // Khối cân gộp nhiều lô có id "12,13,14-main..." → là lô thu hồi khi có ít nhất 1 lô thu hồi.
        $returnPlanIds = $event_plans->filter(fn($p) => (int) ($p->excess_pro_return_lot ?? 0) === 1)
            ->pluck('id')->flip()->all();
        $events = $events->map(function ($event) use ($returnPlanIds) {
            $isObj = is_object($event);
            $cleaning = $isObj ? ($event->is_clearning ?? false) : ($event['is_clearning'] ?? false);
            $id = (string) ($isObj ? $event->id : $event['id']);
            $ids = explode(',', strstr($id, '-', true) ?: $id);
            $isReturn = !$cleaning && !empty($returnPlanIds)
                && collect($ids)->contains(fn($i) => isset($returnPlanIds[(int) $i]));
            if ($isObj) {
                $event->is_return_lot = $isReturn;
            } else {
                $event['is_return_lot'] = $isReturn;
            }
            return $event;
        });
        $events = $events->map(function ($event) use ($percentMap) {
            $plan_id = is_object($event) ? ($event->plan_id ?? null) : ($event['plan_id'] ?? null);
            $stage = is_object($event) ? ($event->stage_code ?? null) : ($event['stage_code'] ?? null);
            // In Bao Bì (11) in trọn lô cho cả nhóm chia lô: luôn 100%
            if ($plan_id && isset($percentMap[$plan_id]) && ! Stage::isPrintPackaging($stage)) {
                if (is_object($event)) {
                    $event->percent_parkaging = (float) $percentMap[$plan_id];
                } else {
                    $event['percent_parkaging'] = (float) $percentMap[$plan_id];
                }
            } else {
                if (is_object($event)) {
                    $event->percent_parkaging = 1;
                } else {
                    $event['percent_parkaging'] = 1;
                }
            }
            return $event;
        });

        // ĐGTC Offline (14/12/2026): giờ ĐGSC xong, khu liên kết, bị tự đẩy lùi - Gantt chặn kéo sai / hiện ⚠ / lọc
        $offlineInfo = app(OfflineSecondaryService::class)->eventInfo(
            $event_plans->where('stage_code', Stage::SECONDARY_PACKAGING)->pluck('id')->map(fn($id) => (int) $id)->all()
        );
        // + lô ĐGSC Offline có ĐGTC chưa xếp được vì thiếu định mức ĐGTC (15/12/2026, nhãn "📦 ĐGTC thiếu định mức")
        $spNoQuota = app(OfflineSecondaryService::class)->primaryNoQuota(
            $event_plans->where('stage_code', Stage::PRIMARY_PACKAGING)->pluck('id')->map(fn($id) => (int) $id)->all()
        );
        if ($offlineInfo || $spNoQuota) {
            $events = $events->map(function ($event) use ($offlineInfo, $spNoQuota) {
                $planId = (int) (is_object($event) ? ($event->plan_id ?? 0) : ($event['plan_id'] ?? 0));
                foreach (['offline_sp' => $offlineInfo, 'sp_no_quota' => $spNoQuota] as $key => $map) {
                    if (isset($map[$planId])) {
                        if (is_object($event)) {
                            $event->{$key} = $map[$planId];
                        } else {
                            $event[$key] = $map[$planId];
                        }
                    }
                }
                return $event;
            });
        }

        return $this->groupMaintenanceEvents($events);
    }

    protected function groupMaintenanceEvents($events)
    {
        if ($events instanceof \Illuminate\Support\Collection) {
            $events = $events;
        } else {
            $events = collect($events);
        }

        $maintenanceEvents = $events->where('stage_code', '=', 8);
        $productionEvents = $events->where('stage_code', '!=', 8);

        $groupedMaintenance = $maintenanceEvents->groupBy(function ($event) {
            $e = (object) $event;
            $isTheory = strpos($e->id, '-theory') !== false;
            $isClearning = $e->is_clearning ?? false;

            // Nhóm theo start, resourceId, loại vệ sinh/chính, loại lý thuyết/thực tế (loại bỏ end để tránh lệch giây/phút)
            return $e->start . '_' . $e->resourceId . '_' . ($isClearning ? 'CL' : 'MN') . '_' . ($isTheory ? 'TH' : 'AC');
        })->map(function ($group) {
            $first = (object) $group->first();
            $first = clone $first;

            if ($group->count() > 1) {
                // Gom tất cả ID lại
                $allIds = $group->pluck('plan_id')->map(function ($id) {
                    return explode('-', $id)[0];
                })->toArray();

                $isTheory = strpos($first->id, '-theory') !== false;
                $suffix = $isTheory ? '-theory' : '';
                $typeSuffix = ($first->is_clearning ?? false) ? '-cleaning' : '';
                $first->id = implode(',', $allIds) . '-maintenance' . $typeSuffix . $suffix;

                // Tính toán min Start và max End cho các sự kiện gộp
                $first->start = $group->min('start');
                $first->end = $group->max('end');

                // Gom tiêu đề
                $uniqueTitles = $group->pluck('title')->unique();
                if ($uniqueTitles->count() === 1 && strpos($uniqueTitles->first(), ' _ ') !== false) {
                    $first->title = $uniqueTitles->first();
                } else {
                    $allTitles = $uniqueTitles->map(function ($t) {
                        $parts = explode(' - ', $t);
                        return count($parts) > 1 ? end($parts) : $t;
                    })->toArray();
                    $first->title = 'BT Thiết Bị: ' . implode(' | ', $allTitles);
                }
            }

            return (array) $first;
        })->values();

        return $productionEvents->concat($groupedMaintenance)->values();
    }

    /**
     * Thiết bị được phép của từng lô theo ma trận "Cảnh Báo Nguồn NL".
     *
     * Chỉ những lô đang dùng mã NL có khai báo trong ma trận mới bị ràng buộc.
     * Một lô có thể dùng nhiều mã NL bị ràng buộc -> thiết bị được phép của công đoạn
     * là giao của các dòng ma trận đó.
     *
     * @return array [plan_master_id => [stage_code => ['rooms' => [mã thiết bị], 'materials' => [mã NL]]]]
     */
    protected function materialSourceWarningRules($event_plans, string $production): array
    {
        $intermediateByPlan = [];

        foreach ($event_plans as $row) {
            if ($row->plan_master_id && !empty($row->intermediate_code)) {
                $intermediateByPlan[$row->plan_master_id] = trim($row->intermediate_code);
            }
        }

        if (!$intermediateByPlan) {
            return [];
        }

        $warnings = DB::table('material_source_warning')
            ->select('id', 'intermediate_code', 'material_code', 'material_name')
            ->where('deparment_code', $production)
            ->whereIn('intermediate_code', array_values(array_unique($intermediateByPlan)))
            ->where('active', 1)
            ->get();

        if ($warnings->isEmpty()) {
            return [];
        }

        $roomsByWarning = [];

        $remindersByWarning = [];

        foreach (
            DB::table('material_source_warning_room')
                ->whereIn('warning_id', $warnings->pluck('id'))
                ->get(['warning_id', 'stage_code', 'room_code', 'reminder']) as $room
        ) {
            $roomCode = trim($room->room_code);

            $roomsByWarning[$room->warning_id][$room->stage_code][] = $roomCode;

            if (trim((string) $room->reminder) !== '') {
                $remindersByWarning[$room->warning_id][$room->stage_code][$roomCode] = trim($room->reminder);
            }
        }

        // Mã NL thực tế được chọn cho lô (material_packaging_type = 0 là nguyên liệu)
        $materialsByPlan = [];

        foreach (
            DB::table('plan_master_materials')
                ->whereIn('plan_master_id', array_keys($intermediateByPlan))
                ->where('material_packaging_type', 0)
                ->where('active', 1)
                ->get(['plan_master_id', 'material_packaging_code']) as $material
        ) {
            $materialsByPlan[$material->plan_master_id][] = trim($material->material_packaging_code);
        }

        $rules = [];

        foreach ($intermediateByPlan as $planId => $intermediateCode) {
            $planMaterials = $materialsByPlan[$planId] ?? [];

            foreach ($warnings as $warning) {
                if (trim($warning->intermediate_code) !== $intermediateCode) {
                    continue;
                }

                $materialCode = trim((string) $warning->material_code);

                // Không khai mã NL -> ràng buộc thiết bị cho mọi nguồn NL của mã BTP
                if ($materialCode !== '' && !in_array($materialCode, $planMaterials, true)) {
                    continue;
                }

                foreach ($roomsByWarning[$warning->id] ?? [] as $stageCode => $roomCodes) {
                    $rules[$planId][$stageCode]['rooms'] = isset($rules[$planId][$stageCode]['rooms'])
                        ? array_values(array_intersect($rules[$planId][$stageCode]['rooms'], $roomCodes))
                        : $roomCodes;

                    $rules[$planId][$stageCode]['materials'][] = $materialCode !== '' ? $materialCode : 'mọi nguồn NL';

                    // Nhắc nhở của từng thiết bị - nhiều dòng ma trận cùng nhắc 1 thiết bị thì gộp lại
                    foreach ($remindersByWarning[$warning->id][$stageCode] ?? [] as $roomCode => $reminder) {
                        $current = $rules[$planId][$stageCode]['reminders'][$roomCode] ?? [];

                        if (!in_array($reminder, $current, true)) {
                            $current[] = $reminder;
                        }

                        $rules[$planId][$stageCode]['reminders'][$roomCode] = $current;
                    }
                }
            }
        }

        return $rules;
    }

    /**
     * Nạp $this->mergedPcThtPlanMasters: các plan_master mà công thức BTP khai cả PC
     * (intermediate_category.prepering = 1) lẫn THT (intermediate_category.blending = 1)
     * nhưng KHÔNG có công đoạn THT (stage_code = 4) nào active = 1 — tức PC và THT làm
     * chung một phòng của công đoạn PC. Với các lô này, hạn biệt trữ sau PC lấy theo
     * quarantine_blending vì sản phẩm cuối cùng ra khỏi phòng PC là bán thành phẩm sau THT.
     */
    protected function loadMergedPcThtPlanMasters(array $planMasterIds)
    {
        $planMasterIds = array_values(array_filter(array_unique($planMasterIds)));

        $this->loadLotStages($planMasterIds);

        if (empty($planMasterIds)) {
            $this->mergedPcThtPlanMasters = [];
            return;
        }

        $this->mergedPcThtPlanMasters = DB::table('plan_master as pm')
            ->join('plan_list as pl', 'pm.plan_list_id', '=', 'pl.id')
            ->join('finished_product_category as fpc', 'pm.product_caterogy_id', '=', 'fpc.id')
            ->join('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
            ->whereIn('pm.id', $planMasterIds)
            ->where('pl.type', 1)
            ->where('ic.prepering', 1)
            ->where('ic.blending', 1)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('stage_plan as sp4')
                    ->whereColumn('sp4.plan_master_id', 'pm.id')
                    ->where('sp4.stage_code', 4)
                    ->where('sp4.active', 1);
            })
            ->pluck('pm.id')
            ->all();
    }

    /**
     * Nạp $this->lotStages: mọi công đoạn active của các lô (code => dòng), KHÔNG giới hạn khoảng ngày.
     * getEvents chỉ tải sự kiện trong khoảng đang xem, nên công đoạn trước / sau / đóng gói nằm ngoài khoảng
     * (vd lỡ xếp sang năm sau) không được so → Gantt xanh nhưng Submit lại báo lỗi. colorEvent() tra thêm
     * ở đây để Gantt và Submit chấm giống nhau, và để biết công đoạn liền trước có tồn tại mà CHƯA xếp lịch.
     */
    protected function loadLotStages(array $planMasterIds)
    {
        $this->lotStages = [];
        $this->lotLastPackaging = [];
        $this->lotPrintPackaging = [];
        $this->lotFirstPrimary = [];
        $primaryCodes = [];

        // Hạn biệt trữ sau từng công đoạn (giờ) - cùng công thức với getEvents / validateSubmit
        $q = fn($col) => "CASE WHEN ic.quarantine_time_unit = 1 THEN ic.$col * 24 ELSE ic.$col END";

        foreach (array_chunk($planMasterIds, 1000) as $chunk) {
            DB::table('stage_plan as sp')
                ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                ->leftJoin('finished_product_category as fpc', 'pm.product_caterogy_id', '=', 'fpc.id')
                ->leftJoin('intermediate_category as ic', 'fpc.intermediate_code', '=', 'ic.intermediate_code')
                ->whereIn('sp.plan_master_id', $chunk)
                ->where('sp.active', 1)
                ->select('sp.id', 'sp.code', 'sp.plan_master_id', 'sp.stage_code', 'sp.predecessor_code', 'sp.nextcessor_code', 'sp.resourceId',
                    'sp.start', 'sp.end', 'sp.actual_start', 'sp.actual_end', 'sp.finished', 'sp.weigh_name',
                    DB::raw("CASE sp.stage_code
                        WHEN 1 THEN {$q('quarantine_weight')}
                        WHEN 2 THEN CASE WHEN ic.quarantine_time_unit = 1 THEN 45 * 24 ELSE 45 END
                        WHEN 3 THEN {$q('quarantine_preparing')}
                        WHEN 4 THEN {$q('quarantine_blending')}
                        WHEN 5 THEN {$q('quarantine_forming')}
                        WHEN 6 THEN {$q('quarantine_coating')}
                        ELSE 0 END as quarantine_time_limit_hour"),
                    DB::raw("{$q('quarantine_blending')} as quarantine_blending_hour"))
                ->get()
                ->each(function ($row) use (&$primaryCodes) {
                    $this->lotStages[$row->code] = $row;

                    if ((int) $row->stage_code === Stage::PRIMARY_PACKAGING) {
                        $primaryCodes[$row->code] = true;
                    } elseif (Stage::isPrintPackaging($row->stage_code)) {
                        $primaryCodes[$row->nextcessor_code] = true;
                    }

                    // Đóng gói (ĐGSC / ĐGTC) kết thúc muộn nhất của lô
                    if (Stage::isPackaging($row->stage_code) && $row->end) {
                        $last = $this->lotLastPackaging[$row->plan_master_id] ?? null;
                        if (! $last || $row->end > $last->end) {
                            $this->lotLastPackaging[$row->plan_master_id] = $row;
                        }
                    }
                });
        }

        // In Bao Bì dùng chung cho cả nhóm chia lô: dòng in / ĐGSC của lô khác trong nhóm có thể không nằm trong $planMasterIds
        $cols = ['id', 'code', 'plan_master_id', 'stage_code', 'nextcessor_code', 'resourceId', 'start', 'end', 'actual_start', 'actual_end', 'finished'];
        foreach (array_chunk(array_map('strval', array_keys($primaryCodes)), 1000) as $chunk) {
            DB::table('stage_plan')->where('stage_code', Stage::PRINT_PACKAGING)->where('active', 1)
                ->whereIn('nextcessor_code', $chunk)->get($cols)
                ->each(fn($row) => $this->lotPrintPackaging[$row->nextcessor_code] = $row);
        }
        foreach (array_chunk(array_map('strval', array_keys($this->lotPrintPackaging)), 1000) as $chunk) {
            DB::table('stage_plan')->where('stage_code', Stage::PRIMARY_PACKAGING)->where('active', 1)
                ->whereIn('code', $chunk)->get($cols)
                ->filter(fn($row) => $this->stageScheduled($row))
                ->each(function ($row) {
                    $first = $this->lotFirstPrimary[$row->code] ?? null;
                    if (! $first || $this->stageStartOf($row) < $this->stageStartOf($first)) {
                        $this->lotFirstPrimary[$row->code] = $row;
                    }
                });
        }
    }

    // Tên công đoạn hiển thị trong thông báo (lần cân / PC / THT tách nhiều lần dùng weigh_name)
    protected function stageLabel($p): string
    {
        if (WeighSplit::isSplitStage($p->stage_code) && ! empty($p->weigh_name)) {
            return $p->weigh_name;
        }

        return $this->stage_Name[$p->stage_code] ?? ($p->stage_code == 2 ? 'Cân NL 2' : 'CĐ ' . $p->stage_code);
    }

    // Lịch đã có (giờ dự kiến hoặc thực tế)
    protected function stageScheduled($p): bool
    {
        return $p->finished == 1 || ! empty($p->start) || ! empty($p->actual_start);
    }

    // Đã Nhận phòng (hoặc đã xong): giờ của công đoạn đã chốt, không dời được nữa
    protected function stageReceived($p): bool
    {
        return $p->finished == 1 || ! empty($p->actual_start);
    }

    /**
     * Sai trình tự (khối đen) do sự kiện đã Nhận phòng nên Submit bỏ qua: chính công đoạn này đã nhận, hoặc CĐ SAU đã nhận
     * trước nó (vd khu ĐGTC nhận khi ĐGSC chưa nhận). CĐ TRƯỚC đang chạy mà công đoạn này xếp quá sớm thì vẫn chặn, vì còn
     * dời công đoạn này ra sau được.
     */
    protected function sequenceLocked($plan): bool
    {
        return $this->stageReceived($plan)
            || (! empty($plan->violation_successor_received) && empty($plan->violation_predecessor_id));
    }

    protected function stageStartOf($p)
    {
        return ($p->finished == 1 && $p->actual_start) ? $p->actual_start : ($p->start ?? $p->actual_start);
    }

    protected function stageEndOf($p)
    {
        return ($p->finished == 1 && $p->actual_end) ? $p->actual_end : ($p->end ?? $p->actual_end);
    }

    // Phòng của công đoạn (phòng có thể thuộc phân xưởng khác, không có trong $room_code)
    protected function roomLabel($room_code, $resourceId): string
    {
        return $resourceId ? ($room_code[$resourceId] ?? ('phòng #' . $resourceId)) : 'chưa xếp phòng';
    }

    protected function colorEvent($plan, $plans, $i, $room_code, array $sourceWarningRules = [])
    {

        $subtitles = [];
        $violation_colors = [];
        $mold_warning = null;
        $mold_code = null;
        $source_warning = null;
        $source_reminder = null;

        $textColor = '#fefefee2';

        $color_event = '#eb0cb3ff';
        // default fallback

        /* 1️⃣ finished */
        if ($plan->finished == 1) {
            return ['#002af9ff',  '#fefefee2',  '', [], null, $mold_code, null, null, null, null, null, null];
        }

        /* 2️⃣ màu mặc định theo stage */
        if ($plan->stage_code <= 7 || Stage::isByProduct($plan->stage_code)) {
            $color_event = '#4CAF50';
        } elseif ($plan->stage_code == 8) {
            // Mặc định cho Bảo trì (BT)
            $color_event = '#003A4F';
            // tinh chỉnh màu theo loại block (hc, bt, ti)
            if (isset($plan->code)) {
                if (substr($plan->code, -2) === 'HC') {
                    $color_event = '#9a1b72ff';
                    // Tím đậm cho Hiệu chuẩn
                } elseif (substr($plan->code, -2) === 'TI') {
                    $color_event = '#830cbfff';
                    // Cam đất cho Tiện ích
                }
            }
        }

        /* 3️⃣ validation ok */
        if ($plan->is_val == 1) {
            $color_event = '#40E0D0';
        }

        // 🚨 Mold validation – CĐ 7 (khuôn ép vỉ) và CĐ 5 (khuôn ĐH ở phòng ĐH có loại máy)
        $moldStage = (int) $plan->stage_code;
        if (in_array($moldStage, self::MOLD_STAGES, true) && $plan->finished == 0 && $plan->start && $plan->end && $plan->resourceId) {
            $room = $this->roomMoldInfo($plan->resourceId);
            // Phòng bắt buộc có khuôn: phòng có loại máy (CĐ 7 máy ép vỉ, CĐ 5 máy Định Hình)
            $roomNeedsMold = $room && !empty($room->blister_type_code);

            if (!empty($plan->blister_mold_id)) {
                // Đã được gán khuôn cụ thể. Kiểm tra xem có bị quá tải không (trùng).
                $mold = $this->moldRowCache[$plan->blister_mold_id]
                    ??= DB::table('blister_mold')->where('id', $plan->blister_mold_id)->first();
                if ($mold) {
                    $mold_code = $mold->code;

                    if ($room && !$this->moldFitsRoomType($mold, $room->blister_type_code)) {
                        $machineName = $this->blisterTypeName($room->blister_type_code);
                        $subtitles[] = "❌ Sai Khuôn: {$mold->code} không lắp được cho máy {$machineName}";
                        $color_event = '#ffd500ff'; // Vàng: nhóm cảnh báo khuôn
                        $textColor = '#ffffff';
                        $violation_colors[] = '#ffd500ff';
                        $mold_warning = "❌ Sai Khuôn: {$mold->code} / {$machineName}";
                    } else {
                        $concurrentCount = $this->moldConcurrentRooms($mold->id, $plan->start, $plan->end);

                        if ($concurrentCount > $mold->amount) {
                            $subtitles[] = "⚠️ Trùng Khuôn: {$mold->code} (Đang dùng: {$concurrentCount}, Tổng: {$mold->amount})";
                            $color_event = '#ffd500ff';
                            $textColor = '#ffffff';
                            $violation_colors[] = '#ffd500ff';
                            $mold_warning = "⚠️ Trùng Khuôn: {$mold->code}";
                        }
                    }
                }
            } elseif ($roomNeedsMold) {
                // Cảnh báo thiếu khuôn nếu lô được xếp lên phòng bắt buộc có khuôn nhưng chưa gán khuôn
                $subtitles[] = "❌ Thiếu Khuôn!";
                $color_event = '#ffd500ff'; // Vàng: nhóm cảnh báo khuôn
                $textColor = '#ffffff';
                $violation_colors[] = '#ffd500ff';
                $mold_warning = "❌ Thiếu Khuôn!";
            }
        }

        // 🚨 Cảnh báo nguồn NL: lô dùng mã NL có trong ma trận thì chỉ được xếp lên
        // thiết bị đã khai báo cho công đoạn đó
        $sourceRule = $sourceWarningRules[$plan->plan_master_id][$plan->stage_code] ?? null;

        if ($sourceRule && $plan->resourceId) {
            $scheduled_room = $room_code[$plan->resourceId] ?? null;
            $allowed_rooms = $sourceRule['rooms'] ?? [];

            // Xếp đúng thiết bị đã khai -> hiện nhắc nhở của thiết bị đó (vd: "Khử ẩm")
            if ($scheduled_room && in_array($scheduled_room, $allowed_rooms, true)) {
                $reminders = $sourceRule['reminders'][$scheduled_room] ?? [];

                if ($reminders) {
                    $source_reminder = implode(' | ', $reminders);
                }
            }

            if ($scheduled_room && !in_array($scheduled_room, $allowed_rooms, true)) {
                $allowed_label = $allowed_rooms
                    ? implode(', ', $allowed_rooms)
                    : 'không thiết bị nào (các mã NL này không dùng chung được thiết bị)';

                $subtitles[] = "❌ Sai thiết bị nguồn NL: {$scheduled_room} | Chỉ được: {$allowed_label}"
                    . ' | Mã NL: ' . implode(', ', array_unique($sourceRule['materials'] ?? []));

                $color_event = '#e67e22';
                $textColor = '#ffffff';
                $violation_colors[] = '#e67e22';

                $source_warning = "❌ Sai thiết bị nguồn NL: {$scheduled_room} (chỉ được: {$allowed_label})";
            }
        }

        /* 4️⃣ clearning */
        if ($plan->clearning_validation == 1) {

            $color_event = '#e4e405e2';
            $textColor = '#fb0101e2';
            $violation_colors[] = '#e4e405e2';
        }

        /* 5️⃣ biệt trữ */
        // Biệt trữ từng công đoạn được kiểm tra độc lập với biệt trữ tổng (có thể khai báo cả hai)
        if ($i > 0 && $plan->stage_code > 3 && $plan->stage_code < 7 && $plan->accept_quarantine == 0) {

            // Công đoạn trước có thể nằm ngoài khoảng đang xem → tra thêm $lotStages (thiếu cột biệt trữ thì lấy của $plans)
            $prev = $plans->firstWhere('code', $plan->predecessor_code);
            $prev ??= $this->lotStages[$plan->predecessor_code] ?? null;

            if ($prev && $plan->start && $prev->end) {

                $diffMinutes = Carbon::parse($prev->end)
                    ->diffInMinutes(Carbon::parse($plan->start), false);

                $limitMinutes = $prev->quarantine_time_limit_hour * 60;

                // PC và THT làm chung 1 phòng của công đoạn PC (công thức có cả PC & THT
                // nhưng THT không xếp riêng): BTP ra khỏi phòng PC là bán thành phẩm sau
                // THT nên hạn biệt trữ sau PC lấy theo quarantine_blending.
                if ($prev->stage_code == 3 && in_array($plan->plan_master_id, $this->mergedPcThtPlanMasters)) {
                    $limitMinutes = ($prev->quarantine_blending_hour ?? 0) * 60;
                }

                if ($limitMinutes > 0 && $diffMinutes > $limitMinutes) {

                    $h = minutesToDayHoursMinutesString($diffMinutes);

                    $lh = minutesToDayHoursMinutesString($limitMinutes);

                    $prevName = $this->stageLabel($prev);
                    $thisName = $this->stageLabel($plan);
                    $deadline = Carbon::parse($prev->end)->addMinutes($limitMinutes)->format('H:i d/m/y');

                    $subtitles[] = "⏳ Quá hạn biệt trữ: {$prevName} KT "
                        . Carbon::parse($prev->end)->format('H:i d/m/y')
                        . " → {$thisName} BĐ " . Carbon::parse($plan->start)->format('H:i d/m/y')
                        . " (chờ $h, cho phép tối đa $lh)."
                        . " Cách xử lý: kéo {$thisName} bắt đầu trước {$deadline}, hoặc dời {$prevName} trễ hơn.";

                    $color_event = '#bda124ff';
                    $textColor = '#ffffff';
                    $violation_colors[] = '#bda124ff';
                }
            }
        }

        /* 6️⃣ HẠN CẦN HÀNG */
        // Ngày KT ĐG = đóng gói kết thúc muộn nhất (ĐGSC 7 / ĐGTC 10) của lô
        // Đóng gói có thể nằm ngoài khoảng đang xem → tra cả $lotStages
        $Stage_plan_7 = $plans->filter(fn($p) => Stage::isPackaging($p->stage_code) && $p->plan_master_id == $plan->plan_master_id && $p->end)
            ->push($this->lotLastPackaging[$plan->plan_master_id] ?? null)
            ->filter()
            ->sortByDesc('end')->first() ?? $plans->firstWhere('stage_code', 7);

        $kcsDay = $plan->expected_date ? Carbon::parse($plan->expected_date)->startOfDay() : null;
        $selfLate = $kcsDay && $plan->end && $kcsDay->lt(Carbon::parse($plan->end)->startOfDay());
        $packLate = $kcsDay && $Stage_plan_7 && $Stage_plan_7->end && $kcsDay->lt(Carbon::parse($Stage_plan_7->end)->startOfDay());

        if (($selfLate || $packLate) && ($plan->stage_code <= 7 || Stage::isByProduct($plan->stage_code))) {

            $color_event = '#e54a4aff';
            $textColor = '#ffffff';
            $violation_colors[] = '#e54a4aff';

            $kcs = $kcsDay->format('d/m/y');
            $thisName = $this->stageLabel($plan);

            if ($selfLate) {
                // Chính công đoạn này kết thúc sau ngày KCS
                $lateDays = (int) $kcsDay->diffInDays(Carbon::parse($plan->end)->startOfDay());
                $subtitles[] = "📅 Trễ hạn KCS: {$thisName} KT " . Carbon::parse($plan->end)->format('H:i d/m/y')
                    . " – sau Ngày dự kiến KCS {$kcs} ({$lateDays} ngày)."
                    . " Cách xử lý: kéo {$thisName} và các CĐ sau kết thúc trước {$kcs}, hoặc đề nghị đổi ngày KCS.";
            } else {
                // Công đoạn này đúng hạn nhưng đóng gói của lô kết thúc sau ngày KCS
                $packName = $this->stageLabel($Stage_plan_7);
                $lateDays = (int) $kcsDay->diffInDays(Carbon::parse($Stage_plan_7->end)->startOfDay());
                $subtitles[] = "📅 Trễ hạn KCS: {$packName} của lô tại " . $this->roomLabel($room_code, $Stage_plan_7->resourceId)
                    . " KT " . Carbon::parse($Stage_plan_7->end)->format('H:i d/m/y')
                    . " – sau Ngày dự kiến KCS {$kcs} ({$lateDays} ngày)."
                    . " Cách xử lý: kéo {$packName} kết thúc trước {$kcs}, hoặc đề nghị đổi ngày KCS.";
            }
        }

        // Lịch cách hôm nay quá xa: thường do chọn nhầm năm / tháng khi dời lịch
        if ($plan->start && Carbon::parse($plan->start)->gt(now()->addDays(self::FAR_SCHEDULE_DAYS))) {
            $subtitles[] = '⚠️ Lịch nằm ở ' . Carbon::parse($plan->start)->format('d/m/Y')
                . ', cách hôm nay ' . (int) now()->startOfDay()->diffInDays(Carbon::parse($plan->start)->startOfDay()) . ' ngày'
                . ' – kiểm tra có chọn nhầm năm / tháng không.';
        }

        $plan_start = ($plan->finished == 1 && $plan->actual_start) ? $plan->actual_start : $plan->start;
        $plan_end = ($plan->finished == 1 && $plan->actual_end) ? $plan->actual_end : $plan->end;

        /* 7️⃣ predecessor / successor */
        if ($plan->predecessor_code) {

            $pre = $plans->firstWhere('code', $plan->predecessor_code);
            $preAny = $this->lotStages[$plan->predecessor_code] ?? null;
            $isWeigh = fn($p) => in_array((int) $p->stage_code, [1, 2], true);

            if (! $pre && $preAny && $this->stageScheduled($preAny)) {
                // Công đoạn trước đã có lịch nhưng nằm ngoài khoảng đang xem
                $pre = $preAny;
            } elseif (! $pre && $preAny && ! $isWeigh($preAny) && $plan->start) {
                // 🧩 Công đoạn liền trước có trong quy trình của lô nhưng CHƯA xếp lịch (vd xếp ĐGSC mà quên BP).
                // Bỏ qua Cân (1, 2): lịch cân do người lập lịch cân xếp sau.
                $missing = [$this->stageLabel($preAny)];
                $anc = $preAny;
                $guard = 0;
                // Lần ngược tới công đoạn gần nhất đã có lịch để vẫn kiểm tra được trình tự với nó
                while ($anc && ! $this->stageScheduled($anc) && $anc->predecessor_code && $guard++ < 10) {
                    $anc = $this->lotStages[$anc->predecessor_code] ?? null;
                    if ($anc && ! $this->stageScheduled($anc) && ! $isWeigh($anc)) {
                        $missing[] = $this->stageLabel($anc);
                    }
                }

                $thisName = $this->stageLabel($plan);
                $missingList = implode(', ', array_reverse($missing));
                // Gantt (LotLinks) ghi tên công đoạn thiếu lên đường nối nhảy cóc tới công đoạn này
                $plan->missing_predecessors = array_reverse($missing);

                $subtitles[] = "🧩 Thiếu lịch {$missingList}: lô có công đoạn này trước {$thisName} nhưng chưa được xếp lịch."
                    . " Cách xử lý: xếp {$missingList} kết thúc trước " . Carbon::parse($plan->start)->format('H:i d/m/y')
                    . " (giờ BĐ {$thisName}), hoặc kéo {$thisName} ra sau khi đã xếp {$missingList}.";

                $color_event = '#0f766eff';
                $textColor = '#ffffff';
                $violation_colors[] = '#0f766eff';

                // Công đoạn gần nhất đã có lịch (không tính Cân) → so trình tự như công đoạn liền trước
                if ($anc && $this->stageScheduled($anc) && ! $isWeigh($anc)) {
                    $pre = $plans->firstWhere('code', $anc->code) ?? $anc;
                }
            }

            // Công đoạn trước tách SONG SONG (Cân NL; PC / THT khai song song - WeighSplit): công đoạn sau chờ xong mọi lần,
            // predecessor_code chỉ trỏ được 1 lần → lấy lần kết thúc muộn nhất trong các lần cùng lô, cùng nextcessor_code
            if ($pre && WeighSplit::isSplitStage($pre->stage_code) && ! empty($pre->nextcessor_code)) {
                $pre = $plans->filter(fn($w) => (int) $w->stage_code === (int) $pre->stage_code && $w->plan_master_id == $pre->plan_master_id
                        && $w->nextcessor_code === $pre->nextcessor_code && $w->resourceId)
                    ->push($pre)
                    ->sortByDesc(fn($w) => ($w->finished == 1 && $w->actual_end) ? $w->actual_end : $w->end)
                    ->first();
            }

            // ĐGSC → ĐGTC (PackagingFlow): Online chỉ cần ĐGTC không bắt đầu trước ĐGSC; Offline như công đoạn thường
            $onlinePack = $pre && PackagingFlow::isPrimaryToSecondary($pre->stage_code, $plan->stage_code) && PackagingFlow::isOnline($pre->resourceId);

            if ($pre && $onlinePack) {
                $pre_start = ($pre->finished == 1 && $pre->actual_start) ? $pre->actual_start : $pre->start;

                if ($pre_start && $plan_start < $pre_start) {

                    $preStartText = Carbon::parse($pre_start)->format('H:i d/m/y');
                    $subtitles[] = "⛔ Sai trình tự: ĐGTC BĐ " . Carbon::parse($plan_start)->format('H:i d/m/y')
                        . " trước khi ĐGSC Online tại " . $this->roomLabel($room_code, $pre->resourceId) . " BĐ {$preStartText}."
                        . " Cách xử lý: dời ĐGTC bắt đầu từ {$preStartText} trở đi, hoặc kéo ĐGSC sớm hơn.";

                    $color_event = '#4d4b4bff';
                    $textColor = '#ffffff';
                    $violation_colors[] = '#4d4b4bff';

                    $plan->violation_predecessor_id = $pre->id;
                    $plan->violation_predecessor_end = $pre_start;
                }
            } elseif ($pre) {
                $pre_end = ($pre->finished == 1 && $pre->actual_end) ? $pre->actual_end : $pre->end;

                // ĐGSC Offline → ĐGTC: ĐGTC phải bắt đầu sau khi ĐGSC xong
                $offlinePack = PackagingFlow::isPrimaryToSecondary($pre->stage_code, $plan->stage_code);

                if ($offlinePack ? $plan_start < $pre_end : ($plan_start < $pre_end  && $plan_end < $pre_end)) {

                    $preName = $this->stageLabel($pre);
                    $thisName = $this->stageLabel($plan);
                    $preEndText = Carbon::parse($pre_end)->format('H:i d/m/y');
                    $subtitles[] = "⛔ Sai trình tự: {$thisName} BĐ " . Carbon::parse($plan_start)->format('H:i d/m/y')
                        . " nhưng {$preName} (CĐ trước) tại " . $this->roomLabel($room_code, $pre->resourceId) . " KT {$preEndText}."
                        . (Carbon::parse($pre_end)->gt(now()->addDays(self::FAR_SCHEDULE_DAYS))
                            ? " {$preName} đang nằm ở " . Carbon::parse($pre_end)->format('m/Y') . ' – nhiều khả năng xếp nhầm năm / tháng: kéo '
                                . "{$preName} về đúng ngày (mở khung xem tới " . Carbon::parse($pre_end)->format('m/Y') . ' để thấy khối này).'
                            : " Cách xử lý: dời {$thisName} bắt đầu từ {$preEndText} trở đi, hoặc kéo {$preName} sớm hơn.");

                    $color_event = '#4d4b4bff'; // '#4d4b4bff'
                    $textColor = '#ffffff';
                    $violation_colors[] = '#4d4b4bff';

                    $plan->violation_predecessor_id = $pre->id;
                    $plan->violation_predecessor_end = $pre_end;
                }
            }
        }

        /* 7️⃣.1 In Bao Bì (11) – công đoạn phụ trước ĐGSC: phải XONG trước khi ĐGSC bắt đầu. ĐGSC không trỏ predecessor về
         * dòng in nên chấm riêng ở cả hai khối: ĐGSC báo khi In BB chưa xếp / xong trễ, In BB báo khi xong sau giờ ĐGSC. */
        $printRow = (int) $plan->stage_code === Stage::PRIMARY_PACKAGING
            ? ($this->lotPrintPackaging[$plan->code] ?? null)
            : null;

        if ($printRow && $plan->start && ! $this->stageScheduled($printRow)) {
            $subtitles[] = '🧩 Thiếu lịch In BB: sản phẩm phải in bao bì trước ĐGSC nhưng lô chưa được xếp lịch in.'
                . ' Cách xử lý: xếp In BB kết thúc trước ' . Carbon::parse($plan->start)->format('H:i d/m/y') . ' (giờ BĐ ĐGSC).';
            $color_event = '#0f766eff';
            $textColor = '#ffffff';
            $violation_colors[] = '#0f766eff';
        } elseif ($printRow && $plan_start && ($printEnd = $this->stageEndOf($printRow)) && $printEnd > $plan_start) {
            $printEndText = Carbon::parse($printEnd)->format('H:i d/m/y');
            $subtitles[] = '⛔ Sai trình tự: ĐGSC BĐ ' . Carbon::parse($plan_start)->format('H:i d/m/y')
                . ' nhưng In BB tại ' . $this->roomLabel($room_code, $printRow->resourceId) . " KT {$printEndText}."
                . " Cách xử lý: kéo In BB sớm hơn, hoặc dời ĐGSC bắt đầu từ {$printEndText} trở đi.";
            $color_event = '#4d4b4bff';
            $textColor = '#ffffff';
            $violation_colors[] = '#4d4b4bff';
            $plan->violation_predecessor_id = $printRow->id;
            $plan->violation_predecessor_end = $printEnd;
        }

        if (Stage::isPrintPackaging($plan->stage_code)) {
            // Lô chia thị trường chung một dòng in: so với ĐGSC sớm nhất trong nhóm
            $primary = $this->lotFirstPrimary[$plan->nextcessor_code] ?? null;
            $primaryStart = $primary ? $this->stageStartOf($primary) : null;

            if ($primaryStart && $plan_end && $plan_end > $primaryStart) {
                $primaryStartText = Carbon::parse($primaryStart)->format('H:i d/m/y');
                $subtitles[] = '⛔ Sai trình tự: In BB KT ' . Carbon::parse($plan_end)->format('H:i d/m/y')
                    . ' sau khi ĐGSC tại ' . $this->roomLabel($room_code, $primary->resourceId) . " đã BĐ {$primaryStartText}."
                    . " Cách xử lý: kéo In BB kết thúc trước {$primaryStartText}, hoặc dời ĐGSC trễ hơn.";
                $color_event = '#4d4b4bff';
                $textColor = '#ffffff';
                $violation_colors[] = '#4d4b4bff';
                $plan->violation_successor_id = $primary->id;
                $plan->violation_successor_start = $primaryStart;
                $plan->violation_successor_received = $this->stageReceived($primary);
            }
        } elseif ($plan->nextcessor_code) {

            // Công đoạn sau có thể nằm ngoài khoảng đang xem → tra cả $lotStages
            $next = $plans->firstWhere('code', $plan->nextcessor_code) ?? ($this->lotStages[$plan->nextcessor_code] ?? null);

            if ($next) {
                $next_start = ($next->finished == 1 && $next->actual_start) ? $next->actual_start : $next->start;

                // ĐGSC Online → ĐGTC song song: chỉ lỗi khi ĐGSC bắt đầu sau ĐGTC (điều kiện dưới đã bao)
                if ($next_start && $plan_end > $next_start  && $plan_start > $next_start) {

                    $nextName = $this->stageLabel($next);
                    $thisName = $this->stageLabel($plan);
                    $nextStartText = Carbon::parse($next_start)->format('H:i d/m/y');
                    $subtitles[] = "⛔ Sai trình tự: {$thisName} BĐ " . Carbon::parse($plan_start)->format('H:i d/m/y')
                        . " sau khi {$nextName} (CĐ sau) tại " . $this->roomLabel($room_code, $next->resourceId) . " đã BĐ {$nextStartText}."
                        . " Cách xử lý: kéo {$thisName} bắt đầu trước {$nextStartText}, hoặc dời {$nextName} trễ hơn.";

                    $color_event = '#4d4b4bff'; // '#4d4b4bff'
                    $textColor = '#ffffff';
                    $violation_colors[] = '#4d4b4bff';

                    $plan->violation_successor_id = $next->id;
                    $plan->violation_successor_start = $next_start;
                    $plan->violation_successor_received = $this->stageReceived($next);
                }
            }
        }

        $criticalChecks = [
            // '>' : ngày mốc > ngày BĐ → bắt đầu quá sớm;  '<' : ngày mốc < ngày BĐ → bắt đầu quá trễ
            [1,  3,  'after_weigth_date',         '📦 Chưa đủ NL: Ngày có đủ NL',  '>'],
            [1,  3,  'allow_weight_before_date',  '📦 Chưa tới Ngày được phép cân',  '>'],
            [1,  3,  'expired_material_date',     '📦 NL chính hết hạn: Ngày hết hạn NL',  '<'],
            [7,  7,  'expired_packing_date',     '📦 BB hết hạn: Ngày hết hạn BB',  '<'],
            [3,  3,  'preperation_before_date',  '📦 Quá hạn PC: Phải PC trước ngày',  '<'],
            [4,  4,  'blending_before_date',    '📦 Quá hạn THT: Phải THT trước ngày',  '<'],
            [5,  5,  'forming_before_date',     '📦 Quá hạn ĐH: Phải ĐH trước ngày',  '<'],
            [6,  6,  'coating_before_date',     '📦 Quá hạn BP: Phải BP trước ngày',  '<'],
            [7,  7,  'parkaging_before_date',     '📦 Quá hạn ĐG: Phải ĐG trước ngày',  '<'],
            [7,  7,  'after_parkaging_date',    '📦 Chưa đủ BB: Ngày có đủ BB',  '>'],
        ];

        foreach ($criticalChecks as [$from,  $to,  $field,  $label,  $operator]) {
            // ĐGTC (10) dùng chung các mốc BB của đóng gói (7)
            $checkStage = Stage::isByProduct($plan->stage_code) ? Stage::PRIMARY_PACKAGING : $plan->stage_code;
            // In Bao Bì (11): cần có BB và BB còn hạn; mốc "Phải ĐG trước ngày" chỉ xét ở ĐGSC / ĐGTC
            if (Stage::isPrintPackaging($plan->stage_code) && $field === 'parkaging_before_date') {
                continue;
            }

            if (
                $checkStage < $from ||
                $checkStage > $to ||
                empty($plan->$field)
            ) {

                continue;
            }

            $left = Carbon::parse($plan->$field)->startOfDay();

            $right = Carbon::parse($plan->start)->startOfDay();

            $matched = match ($operator) {

                '<' => $left->lt($right),

                '<=' => $left->lte($right),

                '>' => $left->gt($right),

                '>=' => $left->gte($right),

                '==' => $left->eq($right),

                default => false,
            };

            if ($matched) {

                $thisName = $this->stageLabel($plan);
                $subtitles[] = "{$label} " . $left->format('d/m/y')
                    . " – {$thisName} đang BĐ " . $right->format('d/m/y') . '.'
                    . (in_array($operator, ['>', '>='], true)
                        ? " Cách xử lý: dời {$thisName} bắt đầu từ " . $left->format('d/m/y') . ' trở đi, hoặc cập nhật lại ngày này ở Kế Hoạch.'
                        : " Cách xử lý: kéo {$thisName} bắt đầu chậm nhất ngày " . $left->format('d/m/y') . ', hoặc cập nhật lại ngày này ở Kế Hoạch.');

                $color_event = '#920000ff';
                $textColor = '#ffffff';
                $violation_colors[] = '#920000ff';
            }
        }



        /* 8️⃣ ƯU TIÊN MÀU
         * Một lô có thể vi phạm nhiều thứ cùng lúc (vd Thiếu Khuôn + trễ hạn KCS). Trước đây màu nền
         * là màu của check chạy sau cùng nên vi phạm nặng bị vi phạm nhẹ tô đè. Giờ màu nặng nhất
         * làm nền, phần còn lại rơi xuống violation_colors để vẽ thành dãy sọc phía sau sự kiện.
         * Đổi thứ tự SEVERITY_TEXT_COLORS là đổi luôn thứ tự ưu tiên hiển thị.
         */
        $severityOrder = self::SEVERITY_TEXT_COLORS;

        $rank = array_flip(array_keys($severityOrder));

        $ranked = array_values(array_unique(array_filter(
            array_merge([$color_event], $violation_colors),
            fn($color) => isset($rank[$color])
        )));

        if ($ranked) {
            usort($ranked, fn($a, $b) => $rank[$a] <=> $rank[$b]);

            $color_event = $ranked[0];
            $textColor = $severityOrder[$color_event];
            $violation_colors = array_slice($ranked, 1);
        }

        $filtered_violation_colors = array_filter($violation_colors, function ($color) use ($color_event) {
            return $color !== $color_event;
        });

        $finalSubtitle = implode("\n", $subtitles);

        // Lỗi đen không còn sửa được bằng cách dời lịch → Submit không chặn (khối vẫn tô đen trên Gantt)
        $plan->sequence_locked = $this->sequenceLocked($plan);

        return [
            $color_event,
            $textColor,
            $finalSubtitle,
            array_values($filtered_violation_colors),
            $mold_warning,
            $mold_code,
            $plan->violation_predecessor_id ?? null,
            $plan->violation_predecessor_end ?? null,
            $plan->violation_successor_id ?? null,
            $plan->violation_successor_start ?? null,
            $source_warning,
            $source_reminder
        ];
    }

    /**
     * Lấy đúng 1 dòng định mức đang hiệu lực cho 1 công đoạn tại 1 phòng.
     *
     * Bộ khóa (intermediate_code, finished_product_code, room_id, stage_code) + active = 1
     * là duy nhất trong bảng quota, nên không cần ORDER BY để chọn dòng.
     * Với công đoạn < 7 thì quota lưu finished_product_code = 'NA'.
     *
     * Trả về null nếu chưa khai báo định mức — bên gọi tự quyết định cách báo lỗi.
     */
    protected function findQuota($intermediate_code, $finished_product_code, $room_id, $stage_code, $weigh_index = 1)
    {
        return DB::table('quota')
            ->select(
                'id',
                'room_id',
                'campaign_index',
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes'),
            )
            ->where('intermediate_code', $intermediate_code)
            ->where('finished_product_code', Stage::isByProduct($stage_code) ? $finished_product_code : 'NA')
            ->where('room_id', $room_id)
            ->where('stage_code', $stage_code)
            // Cân NL nhiều lần: mỗi lần cân một định mức (quota.weigh_index)
            ->where('weigh_index', WeighSplit::quotaIndex($stage_code, $weigh_index))
            ->where('active', 1)
            ->first();
    }

    // hàm lấy quota
    protected function getQuota($production)
    {

        $result = DB::table('quota')
            ->leftJoin('room', 'quota.room_id', '=', 'room.id')
            ->where('quota.active', 1)
            ->where('quota.deparment_code', $production)
            // Chỉ lấy cột FullCalender.jsx dùng: SELECT * (~9k dòng × 48 cột) làm /Schedual/view vượt memory_limit 128MB.
            // stage_code lấy của quota: định mức Cân NL khác (stage 2, process_code "<BTP>_NA_<phòng>_2") nằm ở phòng cân
            // stage_code 1; lấy theo room (như SELECT * cũ) thì Gantt không tìm được định mức khi kéo lịch cân 2.
            ->select(
                'quota.process_code',
                'quota.intermediate_code',
                'quota.finished_product_code',
                'quota.room_id',
                'quota.stage_code',
                'quota.weigh_index',
                'quota.p_time',
                'quota.m_time',
                'quota.C1_time',
                'quota.C2_time'
            )
            ->get();

        $result = $result->map(function ($item) {
            $toSeconds = fn($time) => (($h = (int) explode(':', $time)[0]) * 3600) + ((int) explode(':', $time)[1] * 60);
            $toTime = fn($seconds) => sprintf('%02d:%02d', floor($seconds / 3600), floor(($seconds % 3600) / 60));

            // Convert to decimal hours for frontend
            $item->p_time = round($toSeconds($item->p_time) / 3600, 2);
            $item->m_time = round($toSeconds($item->m_time) / 3600, 2);
            $item->C1_time = round($toSeconds($item->C1_time) / 3600, 2);
            $item->C2_time = round($toSeconds($item->C2_time) / 3600, 2);

            $item->PM = $toTime(($item->p_time + $item->m_time) * 3600);

            return $item;
        });

        return $result;
    }

    public function getPlanWaiting($production, $order_by_type = false)
    {

        $order_by_column = 'sp.order_by';

        if ($order_by_type) {

            $order_by_column = 'sp.order_by_line';
        }

        $plan_waiting = DB::table('stage_plan as sp')
            ->whereNull('sp.start')
            ->where('sp.active', 1)
            ->where('sp.finished', 0)
            ->where('sp.stage_code', '!=', 8)
            ->where('sp.deparment_code', $production)
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('plan_list', 'sp.plan_list_id', '=', 'plan_list.id')
            ->leftJoin('source_material', 'plan_master.material_source_id', '=', 'source_material.id')
            ->leftJoin('finished_product_category', function ($join) {

                // Sản phẩm: công đoạn sản xuất 1..7 + ĐGTC (10, 11/12/2026: mục ĐGTC ở sidebar chờ sắp)
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->whereIn('sp.stage_code', [1, 2, 3, 4, 5, 6, 7, Stage::SECONDARY_PACKAGING, Stage::PRINT_PACKAGING]);
            })
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', '=', 'intermediate_category.intermediate_code')
            ->leftJoin('product_name', function ($join) {

                $join->on('intermediate_category.product_name_id', '=', 'product_name.id')
                    ->whereIn('sp.stage_code', [1, 2, 3, 4, 5, 6, 7, Stage::SECONDARY_PACKAGING, Stage::PRINT_PACKAGING]);
            })
            ->leftJoin('market', 'finished_product_category.market_id', '=', 'market.id')
            ->select(
                'sp.id',
                'sp.code',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.campaign_code',
                'sp.stage_code',
                'sp.weigh_index',
                'sp.weigh_name',
                'sp.order_by',
                'sp.order_by_line',
                'sp.clearning_validation',
                'sp.required_room_code',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.immediately',
                'sp.not_schedule',
                'sp.blister_mold_id',

                DB::raw("
                                        CASE
                                                WHEN sp.stage_code IN (8, 9) THEN sp.title
                                                ELSE CONCAT(
                                                product_name.name,
                                                '-',
                                                COALESCE(plan_master.actual_batch, plan_master.batch)
                                                )
                                        END AS title,
                                        product_name.name as name,
                                        COALESCE(plan_master.actual_batch, plan_master.batch) as batch
                                "),

                'plan_master.id as plan_master_id',
                // 'plan_master.batch',
                'plan_master.expected_date',
                'plan_master.responsed_date',
                'plan_master.is_val',
                'plan_master.excess_pro_return_lot',
                'plan_master.note',
                'plan_master.level',
                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',

                'plan_master.allow_weight_before_date',
                'plan_master.preperation_before_date',
                'plan_master.blending_before_date',
                'plan_master.forming_before_date',
                'plan_master.coating_before_date',
                'plan_master.expired_material_date',

                'plan_master.material_source_id',
                'plan_master.only_parkaging',
                DB::raw('CASE WHEN sp.stage_code = ' . Stage::PRINT_PACKAGING . ' THEN 1 ELSE plan_master.percent_parkaging END as percent_parkaging'), // In Bao Bì in trọn lô
                'plan_master.main_parkaging_id',
                'plan_list.month',
                'market.code as market',
                'source_material.name as source_material_name',
                'finished_product_category.intermediate_code',
                'finished_product_category.finished_product_code',
                // DB::raw("CASE WHEN sp.stage_code <= 7 THEN product_name.name ELSE sp.code END as name")
            )
            ->orderBy($order_by_column, 'asc')
            ->get();

        if ($plan_waiting->isEmpty()) {

            return $plan_waiting;
        }

        // 3️⃣ Lấy dữ liệu liên quan chỉ 1 lần
        $quota = DB::table('quota')
            ->leftJoin('room', 'quota.room_id', '=', 'room.id')
            ->where('quota.active', 1)
            ->where('quota.deparment_code', $production)
            ->select(
                'quota.*',
                'room.name',
                'room.code'
            )
            ->get();

        // Tạo map tra cứu nhanh
        $quotaByIntermediate = $quota->groupBy(function ($q) {

            // Cân NL nhiều lần: mỗi lần cân có định mức (phòng) riêng
            return $q->intermediate_code . '_' . $q->stage_code . '_' . WeighSplit::quotaIndex($q->stage_code, $q->weigh_index);
        });

        $quotaByFinished = $quota->groupBy(function ($q) {

            return $q->intermediate_code . '_' . $q->finished_product_code . '_' . $q->stage_code;
        });

        // 4️⃣ Map dữ liệu permission_room (cực nhanh)
        $plan_waiting->transform(function ($plan) use ($quotaByIntermediate, $quotaByFinished) {

            if ($plan->stage_code <= 6) {

                $key = $plan->intermediate_code . '_' . $plan->stage_code . '_' . WeighSplit::quotaIndex($plan->stage_code, $plan->weigh_index);

                $matched = $quotaByIntermediate[$key] ?? collect();
            } elseif (Stage::isByProduct($plan->stage_code)) {

                $key = $plan->intermediate_code . '_' . $plan->finished_product_code . '_' . $plan->stage_code;

                $matched = $quotaByFinished[$key] ?? collect();
            } else {

                $matched = collect();
            }

            // Mảng phòng được phép
            $plan->permisson_room = collect($matched)->pluck('code', 'room_id')->unique();

            // ✅ Thêm field để React có thể filter/search nhanh
            $plan->permisson_room_filter = $plan->permisson_room->values()->implode(', ');

            // Danh sách khuôn trong định mức: CĐ 7 theo TP, CĐ 5 theo BTP
            $plan->compatible_molds = $this->declaredMolds($plan->stage_code, $plan->product_caterogy_id)
                ->map(fn ($m) => (object) ['id' => $m->id, 'code' => $m->code, 'amount' => $m->amount])
                ->values();

            // Chuỗi mã khuôn để ô Tìm kiếm của Lịch chờ sắp lọc được theo khuôn đã định mức
            $plan->mold_filter = $plan->compatible_molds->pluck('code')->implode(', ');

            return $plan;
        });

        $this->attachPackagingMode($plan_waiting);

        return $plan_waiting;
    }

    /**
     * Badge Online / Offline cho lô ĐGTC (10) ở sidebar chờ sắp (11/12/2026), theo phòng của dòng ĐGSC trước nó
     * (PackagingFlow::isOnline): ĐGSC đã có phòng → online / offline + mã phòng; ĐGSC chưa có phòng → xét các phòng
     * định mức của ĐGSC: tất cả Online → online, không phòng nào Online → offline, lẫn lộn → mixed (tuỳ phòng xếp ĐGSC).
     */
    private function attachPackagingMode($plans): void
    {
        $secondary = $plans->where('stage_code', Stage::SECONDARY_PACKAGING);
        if ($secondary->isEmpty()) {
            return;
        }
        $preds = DB::table('stage_plan as sp')->leftJoin('room as r', 'r.id', '=', 'sp.resourceId')
            ->whereIn('sp.code', $secondary->pluck('predecessor_code')->filter()->unique()->values())
            ->where('sp.active', 1)
            ->get(['sp.code', 'sp.resourceId', 'r.code as room_code'])->keyBy('code');
        $waitingPrimary = $plans->where('stage_code', Stage::PRIMARY_PACKAGING)->keyBy('code');

        foreach ($secondary as $plan) {
            $plan->packaging_mode = null;
            $plan->packaging_mode_room = null;
            $pred = $preds->get($plan->predecessor_code);
            if ($pred && $pred->resourceId) {
                $plan->packaging_mode = PackagingFlow::isOnline($pred->resourceId) ? 'online' : 'offline';
                $plan->packaging_mode_room = $pred->room_code;
                continue;
            }
            $rooms = collect(optional($waitingPrimary->get($plan->predecessor_code))->permisson_room ?? [])->keys();
            if ($rooms->isEmpty()) {
                continue;
            }
            $online = $rooms->filter(fn ($id) => PackagingFlow::isOnline($id))->count();
            $plan->packaging_mode = $online === $rooms->count() ? 'online' : ($online === 0 ? 'offline' : 'mixed');
        }
    }

    // hàm lấy sản lượng và thời gian sản xuất theo phòng
    protected function getResources($production, $startDate, $endDate, $hasMaintenance = false)
    {

        $roomStatus = $this->getRoomStatistics($startDate, $endDate);

        $sumBatchQtyResourceId = $this->yield($startDate, $endDate, 'resourceId');

        $statsMap = $roomStatus->keyBy('resourceId');

        $yieldMap = $sumBatchQtyResourceId->keyBy('resourceId');

        $result = DB::table('room')
            ->select(
                'id',
                'code',
                'sheet_1',
                'sheet_2',
                'sheet_3',
                'sheet_regular',
                DB::raw("CONCAT(code,'-', name) as title"),
                'main_equiment_name',
                'order_by',
                'stage_code',
                'production_group',
                'blister_type_code',
                'print_packaging', // phòng in BB: chỉ các phòng này được khai định mức / xếp In Bao Bì (11)
                DB::raw(self::ROOM_REQUIRE_MOLD_SQL . ' AS require_mold'),
                DB::raw("
                                CASE
                                WHEN stage_code IN (3, 4) THEN 'Pha chế'
                                ELSE stage
                                END AS stage_name
                        ")
            )
            ->where('active', 1)
            ->where('room.deparment_code', $production)
            ->when(
                ! $hasMaintenance,
                fn($query) => $query->where('only_maintenance', 0)
            )

            ->orderBy('order_by', 'asc')
            ->get()
            ->map(function ($room) use ($statsMap, $yieldMap) {

                $stat = $statsMap->get($room->id);

                $yield = $yieldMap->get($room->id);

                $room->busy_hours = $stat->busy_hours ?? 0;

                $room->free_hours = $stat->free_hours ?? 0;

                $room->total_hours = $stat->total_hours ?? 0;

                $room->yield = $yield->total_qty ?? 0;

                $room->unit = $yield->unit ?? '';

                return $room;
            });

        // Sắp xếp lại theo 'stage_code'
        $sortedResult = $result->sortBy('stage_code')->values();

        $finalResources = [];
        foreach ($sortedResult as $room) {
            $finalResources[] = $room;

            // Dòng con đại diện cho nhân sự trực thuộc phòng này
            $personnelSub = new \stdClass();
            $personnelSub->id = 'personnel-' . $room->id;
            $personnelSub->parentId = (string) $room->id;
            $personnelSub->code = $room->code;
            $personnelSub->title = '👥 Nhân sự trực';
            $personnelSub->main_equiment_name = '';
            $personnelSub->order_by = $room->order_by;
            $personnelSub->stage_code = $room->stage_code;
            $personnelSub->production_group = $room->production_group;
            $personnelSub->stage_name = $room->stage_name;
            $personnelSub->blister_type_code = null;
            $personnelSub->require_mold = 0;
            $personnelSub->sheet_1 = 0;
            $personnelSub->sheet_2 = 0;
            $personnelSub->sheet_3 = 0;
            $personnelSub->sheet_regular = 0;
            $personnelSub->busy_hours = 0;
            $personnelSub->free_hours = 0;
            $personnelSub->total_hours = 0;
            $personnelSub->yield = 0;
            $personnelSub->unit = '';
            $personnelSub->is_personnel_sub = true;

            $finalResources[] = $personnelSub;
        }

        return collect($finalResources);
    }

    // hàm view gọn hơn request
    public function view(Request $request)
    {

        $startDate = $request->startDate ?? Carbon::now();

        $endDate = $request->endDate ?? Carbon::now()->addDays(7);

        $viewtype = $request->viewtype ?? 'resourceTimelineWeek';

        $this->theory = (int) $request->theory ?? 0;

        try {

            $production = session('user.production_code');

            $department = DB::table('user_management')->where('userName', session('user')['userName'])->value('deparment');

            $clearing = $request->clearning ?? true;

            // if ($viewtype == 'resourceTimelineQuarter') {

            //    $clearing = false;
            // }

            if (user_has_permission(session('user')['userId'], 'loading_plan_waiting', 'boolean')) {

                $plan_waiting = $this->getPlanWaiting($production);

                $bkc_code = DB::table('stage_plan_bkc')->where('deparment_code', session('user.production_code'))->select('bkc_code')->distinct()->orderByDesc('bkc_code')->get();

                $reason = DB::table('reason')->where('deparment_code', $production)->pluck('name');

                $quota = $this->getQuota($production);
            }

            $stageMap = DB::table('room')->where('deparment_code', $production)->pluck('stage_code', 'stage')->toArray();

            $events = $this->getEvents($production, $startDate, $endDate, $clearing, $this->theory);

            $sumBatchByStage = $this->yield($startDate, $endDate, 'stage_code');

            $resources = $this->getResources($production, $startDate, $endDate);

            $title = 'LỊCH SẢN XUẤT';

            $type = true;

            $Lines = DB::table('room')
                ->select('stage_code', 'name', 'code')
                ->where('deparment_code', $production)
                ->whereIn('stage_code', Stage::PRODUCTION)
                ->where('active', 1)
                ->orderBy('order_by')
                ->get()
                ->groupBy('stage_code')
                ->map(function ($items) {

                    return $items->map(function ($room) {

                        return [
                            'name' => $room->code,
                            'name_code' => $room->code . ' - ' . $room->name,
                        ];
                    })->values();
                });

            $allLines = DB::table('room')
                ->select('stage_code', 'name', 'code')
                ->where('deparment_code', $production)
                ->whereIn('stage_code', Stage::PRODUCTION)
                ->where('active', 1)
                ->orderBy('order_by')
                ->get();

            // nhiều role (17/12/2026): gửi role mạnh nhất + các phạm vi giới hạn (scope_kinds) cho Gantt
            $authorization = \App\Support\UserRoles::effective();

            $UesrID = session('user')['userId'];

            // Truy vấn lịch phân công nhân sự trong khoảng thời gian đang xem
            $assignments = DB::table('assignments as a')
                ->join('assignment_personnel as ap', 'a.id', '=', 'ap.assignment_id')
                ->join('employees as e', 'ap.personnel_id', '=', 'e.id')
                ->where('a.active', 1)
                ->where('a.deparment_code', $production)
                ->whereBetween('a.start', [$startDate, $endDate])
                ->select('a.id', 'a.room_id', 'a.start', 'a.end', 'e.name as employee_name')
                ->get()
                ->groupBy('id');

            $personnelEvents = [];
            foreach ($assignments as $assignmentId => $items) {
                $first = $items->first();
                $names = $items->pluck('employee_name')->implode(', ');

                $personnelEvents[] = [
                    'id' => 'personnel-' . $assignmentId,
                    'resourceId' => 'personnel-' . $first->room_id,
                    'start' => $first->start,
                    'end' => $first->end,
                    'title' => '👥 ' . $names,
                    'color' => '#dbeafe',
                    'textColor' => '#1e40af',
                    'borderColor' => '#bfdbfe',
                    'editable' => false,
                    'is_personnel' => true,
                    'display' => 'block'
                ];
            }

            // Phòng đang bận theo trang Thực Thi Sản Xuất: thanh bắt đầu lúc Nhận phòng, dài bằng thời lượng theo lịch đã sắp
            // (KT vệ sinh - BĐ của lô; quá lịch thì tới hiện tại). JS tô phần đã diễn ra (tới bây giờ), phần chưa diễn ra để trống.
            // Mảng riêng như personnel_events, không nằm trong events nên không bị kéo thả / sắp lịch / submit.
            $runningEvents = [];
            $now = now();
            foreach (app(RoomOccupancyService::class)->runningRooms($production) as $roomId => $runPlans) {
                $first = $runPlans->first();
                $maintenance = $first->maintenance;
                // Bảo trì: tiêu đề nhóm thiết bị; đã có actual_end là đang chờ / đang vệ sinh sau bảo trì
                $event = $first->event; // Sự Kiện Khác (stage_code 9): giữ phòng như bảo trì, màu riêng
                $cleaningAfter = $first->not_lot && $runPlans->every(fn($p) => $p->actual_end);
                // Chờ VS Sau BT (chưa ai Nhận phòng vệ sinh, actual_start_clearning NULL): không vẽ thanh (30/10/2026)
                if ($cleaningAfter && !$runPlans->contains(fn($p) => $p->actual_start_clearning)) {
                    continue;
                }
                $label = $maintenance
                    ? $first->title
                    : ($runPlans->count() > 1
                        ? ($first->product_name ?? $first->title) . ' - ' . $runPlans->pluck('batch')->implode(', ')
                        : $first->label);
                if ($cleaningAfter) {
                    // Đang VS Sau BT: thanh bắt đầu lúc Nhận phòng vệ sinh, dài bằng thời lượng vệ sinh theo lịch
                    $received = Carbon::parse($runPlans->min('actual_start_clearning'));
                    $plannedSec = (int) $runPlans->max(fn($p) => $p->start_clearning && $p->end_clearning
                        ? max(0, Carbon::parse($p->start_clearning)->diffInSeconds(Carbon::parse($p->end_clearning), false)) : 0);
                } else {
                    $received = Carbon::parse($runPlans->min('actual_start'));
                    // Thời lượng giữ phòng theo lịch = KT vệ sinh − BĐ (lô không có vệ sinh: KT − BĐ)
                    $plannedSec = (int) $runPlans->max(fn($p) => $p->start && ($p->end_clearning ?? $p->end)
                        ? max(0, Carbon::parse($p->start)->diffInSeconds(Carbon::parse($p->end_clearning ?? $p->end), false)) : 0);
                }
                $plannedEnd = $received->copy()->addSeconds($plannedSec);
                $runningEvents[] = [
                    'id' => 'running-' . $roomId,
                    'resourceId' => (string) $roomId,
                    'start' => $received->format('Y-m-d H:i:s'),
                    'end' => $plannedEnd->max($now)->format('Y-m-d H:i:s'),
                    'title' => ($cleaningAfter ? '🧹 Đang vệ sinh sau ' . ($event ? 'sự kiện: ' : 'BT: ')
                        : ($maintenance ? '🔧 Đang bảo trì: ' : ($event ? '📌 Sự kiện: ' : '▶ '))) . $label,
                    // Nền trong suốt: phần đã diễn ra do JS tô bằng fill_color, phần chưa diễn ra chỉ có viền
                    'backgroundColor' => 'transparent',
                    'textColor' => $maintenance ? '#9f1239' : ($event ? '#86198f' : '#78350f'),
                    'borderColor' => $maintenance ? '#e11d48' : ($event ? '#c026d3' : '#d97706'),
                    'fill_color' => $maintenance ? '#fecdd3' : ($event ? '#f5d0fe' : '#fde68a'),
                    'planned_end' => $plannedSec ? $plannedEnd->format('H:i d/m') : null,
                    'editable' => false,
                    'startEditable' => false,
                    'durationEditable' => false,
                    'resourceEditable' => false,
                    'is_running' => true,
                    // Nhãn loại cân (weighKindClass) cho thanh phòng cân: NL PC / Nang rỗng / NL BP
                    'run_stage_code' => $first->stage_code,
                    'nextcessor_code' => $first->nextcessor_code,
                    // Badge thị trường trên thanh Đóng gói (ĐGSC 7, ĐGTC 10)
                    'market_code' => Stage::isPackaging($first->stage_code) ? ($runPlans->pluck('market')->filter()->unique()->implode(', ') ?: null) : null,
                    'market_flags' => Stage::isPackaging($first->stage_code) ? MarketFlag::urls($runPlans->pluck('market')->filter()->unique()->implode(', ')) : [],
                    // Badge "Thu hồi" (lô thu hồi dư phẩm), không gắn cho thanh vệ sinh sau BT
                    'is_return_lot' => !$cleaningAfter && $runPlans->contains(fn($p) => !empty($p->excess_pro_return_lot)),
                    'received_at' => $received->format('H:i d/m'),
                    // id stage_plan của các lô trên thanh: ĐGSC Offline đang thực thi chọn được để Gợi ý ĐGTC (29/12/2026)
                    'plan_ids' => $cleaningAfter ? [] : $runPlans->pluck('id')->map(fn($id) => (int) $id)->values()->all(),
                    'display' => 'block',
                ];
            }

            // Đã Trả phòng nhưng chưa xác nhận hoàn thành (✓✓ / bảo trì chưa finished): thanh màu tím Nhận → Trả phòng, chỉ xem.
            // Gộp các lô nhận / trả cùng lúc trên cùng phòng (phòng cân nhiều lô, bảo trì nhiều thiết bị).
            $awaiting = app(RoomOccupancyService::class)->awaitingConfirmation($production, $startDate, $endDate)
                ->groupBy(fn($p) => $p->resourceId . '|' . $p->actual_start . '|' . $p->released_at);
            foreach ($awaiting as $group) {
                $first = $group->first();
                $label = $group->count() > 1 && !$first->maintenance
                    ? ($first->product_name ?? $first->title) . ' - ' . $group->pluck('batch')->implode(', ')
                    : ($group->count() > 1 ? $first->title . ' (' . $group->count() . ' thiết bị)' : $first->label);
                $runningEvents[] = [
                    'id' => 'released-' . $first->id,
                    'resourceId' => (string) $first->resourceId,
                    'start' => Carbon::parse($first->actual_start)->format('Y-m-d H:i:s'),
                    'end' => Carbon::parse($first->released_at)->format('Y-m-d H:i:s'),
                    'title' => '⏳ Chờ XN: ' . $label,
                    'backgroundColor' => 'transparent',
                    'textColor' => '#4c1d95',
                    'borderColor' => '#7c3aed',
                    'fill_color' => '#ddd6fe',
                    'editable' => false,
                    'startEditable' => false,
                    'durationEditable' => false,
                    'resourceEditable' => false,
                    'is_running' => true,
                    'is_released' => true,
                    'run_stage_code' => $first->stage_code,
                    'nextcessor_code' => $first->nextcessor_code,
                    'market_code' => Stage::isPackaging($first->stage_code) ? ($group->pluck('market')->filter()->unique()->implode(', ') ?: null) : null,
                    'market_flags' => Stage::isPackaging($first->stage_code) ? MarketFlag::urls($group->pluck('market')->filter()->unique()->implode(', ')) : [],
                    'is_return_lot' => $group->contains(fn($p) => !empty($p->excess_pro_return_lot)),
                    'received_at' => Carbon::parse($first->actual_start)->format('H:i d/m'),
                    'released_at' => Carbon::parse($first->released_at)->format('H:i d/m'),
                    // ĐGSC Offline chờ xác nhận hoàn thành chọn được để Gợi ý ĐGTC (29/12/2026)
                    'plan_ids' => $group->pluck('id')->map(fn($id) => (int) $id)->values()->all(),
                    'display' => 'block',
                ];
            }

            $room_links = DB::table('room_links')
                ->join('room as src', 'src.id', '=', 'room_links.source_room_id')
                ->where('src.deparment_code', $production)
                ->where('room_links.active', 1)
                ->select('room_links.source_room_id', 'room_links.target_room_id')
                ->get();

            $blister_molds = DB::table('blister_mold')->where('active', 1)->where('deparment_code', $production)->get();
            $finished_product_molds = DB::table('finished_product_mold')->get();
            // Định mức khuôn ĐH theo BTP, trải ra từng TP để client tra theo product_caterogy_id như khuôn ép vỉ
            $intermediate_product_molds = DB::table('finished_product_category as fpc')
                ->join('intermediate_mold as im', 'im.intermediate_code', '=', 'fpc.intermediate_code')
                ->join('blister_mold as bm', function ($join) {
                    $join->on('bm.id', '=', 'im.blister_mold_id')->on('bm.deparment_code', '=', 'fpc.deparment_code');
                })
                ->where('fpc.deparment_code', $production)
                ->select('fpc.id as finished_product_category_id', 'im.blister_mold_id')
                ->distinct()
                ->get();

            return response()->json([
                'title' => $title,
                'events' => $events,
                'plan' => $plan_waiting ?? [],  // [phân quyền]
                'quota' => $quota ?? [],
                'stageMap' => $stageMap ?? [],
                'resources' => $resources ?? [],
                'sumBatchByStage' => $sumBatchByStage ?? [],
                'reason' => $reason ?? [],
                'type' => $type,
                'authorization' => $authorization,
                'scope_kinds' => \App\Support\ScopedScheduler::kinds(), // [] | ['weigh'] | ['sp'] | ['weigh','sp']
                'production' => $production,
                'department' => $department,
                'Lines' => $Lines ?? [],
                'allLines' => $allLines ?? [],
                // Ngày nghỉ công ty trừ ngày phân xưởng này đi làm (off_days_exception, 15/12/2026)
                'off_days' => OffDays::query($production)->where('off_date', '>=', now())->pluck('off_date'),
                // Lịch nghỉ chung + các ngày phân xưởng này đi làm: hộp thoại Sắp Lịch Tự Động đánh dấu / sửa,
                // Gantt tô nền "PX đi làm" (15/12/2026)
                'company_off_days' => DB::table('off_days')->where('off_date', '>=', now())->pluck('off_date'),
                'off_day_exceptions' => OffDays::exceptions($production, now()->toDateString()),
                'can_edit_off_day_exception' => OffDays::hasExceptionTable()
                    && user_has_permission(session('user')['userId'], 'materData_offDaysException', 'boolean'),
                'bkc_code' => $bkc_code ?? [],
                'UesrID' => $UesrID,
                // Hiện menu "Lịch sử tịnh tuyến" (tính năng thử nghiệm)
                'can_reroute' => ScheduleRerouteService::canUse(),
                'personnel_events' => $personnelEvents,
                'running_events' => $runningEvents,
                'room_links' => $room_links,
                // Phòng ĐGSC chạy Online (ĐGTC song song) - PackagingFlow, dùng cho tô màu / dồn lịch phía trình duyệt
                'packaging_online_rooms' => PackagingFlow::onlineRoomIds($production),
                'blister_molds' => $blister_molds,
                'finished_product_molds' => $finished_product_molds,
                'intermediate_product_molds' => $intermediate_product_molds,
            ]);
        } catch (\Throwable  $e) {

            // Ghi log chi tiết lỗi
            Log::error('Error in view(): ' . $e->getMessage(), [
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // hàm tính tổng sản lượng lý thuyết theo stage
    public function getSumaryData(Request $request)
    {

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        return response()->json([
            'sumBatchByStage' => $sumBatchByStage,
        ]);
    }

    public function getInforSoure(Request $request)
    {

        $plan_master = DB::table('plan_master')
            ->select('finished_product_category.intermediate_code', 'product_name.name as product_name', 'plan_master.material_source_id', 'source_material.name')
            ->leftJoin('finished_product_category', 'plan_master.product_caterogy_id', '=', 'finished_product_category.id')
            ->leftJoin('source_material', 'plan_master.material_source_id', 'source_material.id')
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->where('plan_master.id', $request->plan_master_id)
            ->first();

        return response()->json([
            'sourceInfo' => $plan_master,
        ]);
    }

    public function confirm_source(Request $request)
    {

        try {

            DB::table('room_source')->insert([
                'intermediate_code' => $request->intermediate_code,
                'room_id' => $request->room_id,
                'source_id' => $request->source_id,
                'prepared_by' => session('user')['fullName'],
                'created_at' => now(),
            ]);

            $production = session('user.production_code');

            $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

            return response()->json([
                'events' => $events,
            ]);
        } catch (\Exception  $e) {

            DB::rollBack();

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {

        $this->selectedDates = $request->offdate ?? [];
        // giữ để tạo $this->offdate
        $this->loadOffDate('asc');
        // Tạo  $this->offdate

        $multi_stage = $request->multiStage ?? false;

        // Weighing Scheduler / Offline SP Scheduler: chỉ xếp lịch trong phạm vi vào phòng của mình (phòng cân / khu ĐGTC),
        // không đổ tiếp sang công đoạn sau
        if (ScopedScheduler::active()) {
            $roomStage = DB::table('room')->where('id', $request->room_id)->value('stage_code');
            if (! ScopedScheduler::isOwnRoomStage($roomStage)
                || ScopedScheduler::blocks(collect($request->products)->pluck('id'), true)) {
                return ScopedScheduler::deny();
            }
            // Offline SP Scheduler: ĐGTC chỉ thả vào khu liên kết với phòng ĐGSC (giờ thì store tự kéo về sau ĐGSC)
            if (OfflineSpScheduler::active() && ($spError = app(OfflineSecondaryService::class)->validateMoves(
                collect($request->products)->map(fn($p) => ['id' => (string) ($p['id'] ?? ''), 'resourceId' => $request->room_id])->all()
            ))) {
                return ScopedScheduler::deny($spError);
            }
            $multi_stage = false;
        }

        $start_date = null;

        // Số lô đã bị kéo lùi về mốc kết thúc công đoạn trước, và mức kéo lớn nhất (báo về frontend)
        $manualShiftBatches = 0;
        $manualShiftMinutes = 0;

        DB::beginTransaction();

        try {

            $primaryBefore = app(PrintPackagingScheduler::class)->primaryStarts(session('user.production_code'));

            // PC / THT tách nhiều lần: VS-I còn khoảng trống tới lần sau cùng lô → tạm VS-II để lô thả vào giữa có đủ vệ sinh
            $this->normalizeSplitRoomCleaning('pre');

            // Sắp xếp products theo batch
            $products = collect($request->products)->sortBy('batch')->values();

            // Thời gian bắt đầu ban đầu
            $current_start = Carbon::parse($request->start);

            $slotDuration = $request->slotDuration;

            if ($request->has('slotDuration') && $request->slotDuration == 1) {

                $room = DB::table('room')->where('id', $request->room_id)->first();

                if ($room) {

                    if ($room->sheet_regular == 1) {

                        $current_start->setTime(7, 15, 0);
                    } elseif ($room->sheet_1 == 1) {

                        $current_start->setTime(6, 0, 0);
                    } elseif ($room->sheet_1 == 0 && $room->sheet_2 == 1) {

                        $current_start->setTime(14, 0, 0);
                    } else {

                        $current_start->setTime(6, 0, 0);
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | lấy quota (một lần theo lô đầu, dùng chung cho cả nhóm)
            |--------------------------------------------------------------------------
            */
            $firstProduct = $products->first();
            $quota = null;

            if ($firstProduct['stage_code'] === 9) {

                $p_time_minutes = 30;
                $m_time_minutes = 60;
                $C1_time_minutes = 30;
                $C2_time_minutes = 60;
            } else {

                // Khớp chính xác theo bán thành phẩm + thành phẩm + phòng + công đoạn.
                // Không dùng LIKE trên process_code: ký tự "_" là wildcard của SQL nên
                // phòng 1 khớp nhầm cả phòng 10/13/17..., lại thiếu điều kiện active
                // và stage_code nên có thể lấy trúng định mức đã bị vô hiệu hóa.
                // Công đoạn tách nhiều lần (Cân NL, PC, THT): các lần có định mức khác nhau nên không thả chung một nhóm
                if (WeighSplit::isSplitStage($firstProduct['stage_code'])
                    && $products->pluck('weigh_index')->map(fn($w) => (int) ($w ?: 1))->unique()->count() > 1) {
                    throw new \Exception('Các lần khác nhau của cùng công đoạn (vd Cân NL PC1 và Cân NL PC2, PC1 và PC2, THT1 và THT2) có định mức riêng, vui lòng thả riêng từng lần.');
                }

                $quota = $this->findQuota(
                    $firstProduct['intermediate_code'],
                    $firstProduct['finished_product_code'] ?? null,
                    $request->room_id,
                    $firstProduct['stage_code'],
                    $firstProduct['weigh_index'] ?? 1
                );

                if (! $quota) {

                    $room_code = DB::table('room')->where('id', $request->room_id)->value('code');

                    throw new \Exception(
                        'Chưa có định mức cho ' . ($firstProduct['name'] ?? $firstProduct['intermediate_code'])
                            . ' - công đoạn ' . $firstProduct['stage_code']
                            . ' tại phòng ' . ($room_code ?: $request->room_id)
                            . '. Vui lòng khai báo định mức trước khi sắp lịch.'
                    );
                }

                $p_time_minutes = $quota->p_time_minutes;
                $m_time_minutes = $quota->m_time_minutes;
                $C1_time_minutes = $quota->C1_time_minutes;
                $C2_time_minutes = $quota->C2_time_minutes;
            }

            $quotaTimes = [
                'p' => $p_time_minutes,
                'm' => $m_time_minutes,
                'C1' => $C1_time_minutes,
                'C2' => $C2_time_minutes,
                'campaign_index' => $quota->campaign_index ?? 1,
            ];

            /*
            |--------------------------------------------------------------------------
            | tính thời gian sản xuất + vệ sinh, có chặn ràng buộc công đoạn trước
            |--------------------------------------------------------------------------
            | Các lô rải liên tục từ điểm thả; lô nào chạm phải mốc kết thúc công đoạn
            | trước của CHÍNH nó thì bị kéo lùi về đúng mốc đó (hở một khoảng trước lô),
            | các lô còn lại vẫn bám sát lô liền trước.
            */
            $predReady = $this->predecessorReadyTimes($products);

            $batchTimes = $this->manualBatchTimes($products, $request->room_id, $current_start, $quotaTimes, $predReady);

            // Thống kê để báo về frontend: bao nhiêu lô bị kéo lùi và mức lớn nhất
            foreach ($batchTimes as $row) {

                if ($row['shift_minutes'] > 0) {

                    $manualShiftBatches++;
                    $manualShiftMinutes = max($manualShiftMinutes, $row['shift_minutes']);
                }
            }

            $firstBatachStart = $batchTimes[0]['start'] ?? null;
            $lastBatachEnd = $batchTimes ? $batchTimes[count($batchTimes) - 1]['end_clearning'] : null;

            // start_date chỉ dùng để đổ tiếp sang công đoạn sau, công đoạn cân không có
            if ($firstProduct['stage_code'] > 2 && ! empty($batchTimes)) {
                // ĐGSC Online: ĐGTC xếp nối bắt đầu cùng ĐGSC (PackagingFlow)
                $start_date = $this->chainStartDate($firstProduct['stage_code'], Stage::SECONDARY_PACKAGING, $request->room_id, $batchTimes[0]['start'], $batchTimes[0]['end']);
            }

            foreach ($products as $index => $product) {

                $current_start = $batchTimes[$index]['start'];
                $end_man = $batchTimes[$index]['end'];
                $start_clearning = $batchTimes[$index]['start_clearning'];
                $end_clearning = $batchTimes[$index]['end_clearning'];
                $clearning_type = $batchTimes[$index]['clearning_type'];

                /*
                |--------------------------------------------------------------------------
                | lưu stage_plan
                |--------------------------------------------------------------------------
                */
                $offDays = DB::table('off_days')
                    ->pluck('off_date')
                    ->toArray();

                $receiveDate = Carbon::parse($current_start)->subDay();

                while (in_array($receiveDate->toDateString(), $offDays)) {

                    $receiveDate->subDay();
                }

                $receiveDateStr = $receiveDate->toDateString();

                if ($product['stage_code'] === 9) {

                    DB::table('stage_plan')
                        ->where('id', $product['id'])
                        ->update([
                            'start' => $current_start,
                            'end' => $end_man,
                            'start_clearning' => $start_clearning,
                            'end_clearning' => $end_clearning,
                            'resourceId' => $request->room_id,
                            'title' => $this->orderPlanTitle($product['title'] ?? '', $product['batch'] ?? ''),
                            'schedualed' => 1,
                            'schedualed_by' => session('user')['fullName'],
                            'schedualed_at' => now(),
                        ]);
                } else {

                    $updateData = [
                        'start' => $current_start,
                        'end' => $end_man,
                        'start_clearning' => $end_man,
                        'end_clearning' => $end_clearning,
                        'resourceId' => $request->room_id,
                        'title' => (int) $product['stage_code'] < 7
                            ? ($product['name'] . '-' . $product['batch'])
                            : ($product['name'] . '-' . $product['batch'] . '-' . $product['market']),
                        'title_clearning' => $clearning_type,
                        'schedualed' => 1,
                        'schedualed_by' => session('user')['fullName'],
                        'schedualed_at' => now(),
                        'receive_packaging_date' => DB::raw("CASE WHEN received = 0 AND stage_code = 7 THEN '$receiveDateStr' ELSE receive_packaging_date END"),
                        'receive_second_packaging_date' => DB::raw("CASE WHEN received_second_packaging = 0 AND stage_code = 7 THEN '$receiveDateStr' ELSE receive_second_packaging_date END"),
                    ];

                    // Công đoạn có sắp khuôn (ĐG khuôn ép vỉ, ĐH khuôn ở phòng ĐH có loại máy):
                    // sắp lịch thủ công cũng phải sắp khuôn
                    if (in_array((int) $product['stage_code'], self::MOLD_STAGES, true)) {

                        $current_row = DB::table('stage_plan')
                            ->where('id', $product['id'])
                            ->select('product_caterogy_id', 'blister_mold_id')
                            ->first();

                        $updateData['blister_mold_id'] = $this->pickBlisterMoldForPlan(
                            $current_row->product_caterogy_id ?? ($product['product_caterogy_id'] ?? null),
                            $request->room_id,
                            $current_start,
                            $end_man,
                            $product['id'],
                            $current_row->blister_mold_id ?? null,
                            (int) $product['stage_code']
                        );
                    }

                    DB::table('stage_plan')
                        ->where('id', $product['id'])
                        ->update($updateData);
                }

                /*
                |--------------------------------------------------------------------------
                | LƯU LỊCH SỬ
                |--------------------------------------------------------------------------
                */
                $submit = DB::table('stage_plan')->where('id', $product['id'])->value('submit');

                if ($submit == 1) {

                    $last_version = DB::table('stage_plan_history')
                        ->where('stage_plan_id', $product['id'])
                        ->max('version') ?? 0;

                    if ((int) $product['stage_code'] === 7) {
                        $this->syncPackagingDate($product['id'], $receiveDateStr, 0, 'SchedualController.store');
                        $this->syncPackagingDate($product['id'], $receiveDateStr, 1, 'SchedualController.store');
                    }

                    $update_row = DB::table('stage_plan')->where('id', $product['id'])->first();
                    if ($update_row) {
                        DB::table('stage_plan_history')->insert([
                            'stage_plan_id' => $product['id'],
                            'plan_list_id' => $update_row->plan_list_id,
                            'plan_master_id' => $update_row->plan_master_id,
                            'product_caterogy_id' => $update_row->product_caterogy_id,
                            'campaign_code' => $update_row->campaign_code,
                            'code' => $update_row->code,
                            'order_by' => $update_row->order_by,
                            'schedualed' => $update_row->schedualed,
                            'stage_code' => $update_row->stage_code,
                            'title' => $update_row->title,
                            'start' => $update_row->start,
                            'end' => $update_row->end,
                            'resourceId' => $update_row->resourceId,
                            'title_clearning' => $update_row->title_clearning,
                            'start_clearning' => $update_row->start_clearning,
                            'end_clearning' => $update_row->end_clearning,
                            'tank' => $update_row->tank,
                            'keep_dry' => $update_row->keep_dry,
                            'AHU_group' => $update_row->AHU_group,
                            'schedualed_by' => $update_row->schedualed_by,
                            'schedualed_at' => $update_row->schedualed_at,
                            'version' => $last_version + 1,
                            'note' => $update_row->note,
                            'deparment_code' => session('user.production_code'),
                            'type_of_change' => $request->reason ?? 'Lập Lịch Thủ Công',
                            'created_date' => now(),
                            'created_by' => session('user')['fullName'],
                        ]);
                    }
                }

                // Cập nhật submit = 0 sau khi lưu lịch sử (Ngoại trừ lịch bảo trì)
                DB::table('stage_plan')
                    ->where('id', $product['id'])
                    ->whereNotIn('stage_code', [8, 9])
                    ->update(['submit' => 0]);

                // Lịch đã đổi thì xác nhận cũ của Lead không còn giá trị
                LeadConfirmation::reset($product['id']);

                // Thời gian của lô kế tiếp đã được tính sẵn trong manualBatchTimes()
            }

            // In Bao Bì (11) là công đoạn phụ xếp trước ĐGSC: không xếp nối tiếp sang ĐGSC
            $multi_stage = $multi_stage && ! Stage::isPrintPackaging($firstProduct['stage_code'] ?? 0);

            // // set lại mã chiến dịch
            if ($product['stage_code'] == 3) {

                $campaign_code = $products->first()['plan_master_id'];

                DB::table('stage_plan')
                    ->whereIn('plan_master_id', $products->pluck('plan_master_id'))
                    ->update([
                        'campaign_code' => $campaign_code,
                    ]);
            }

            if ($multi_stage) {

                $this->max_Step = 7;

                $totalTimeCampaign = abs($firstBatachStart->diffInMinutes($lastBatachEnd));

                // Làm liên tục các công cộng sau
                $nextcessor_codes = collect();

                $nextTasks = collect();

                $firstTask = $products->first();

                // $products là mảng (payload từ frontend): trước đây isset($firstTask->nextcessor_code) luôn false nên công đoạn
                // sau được xếp với mã công đoạn 0 (bỏ qua ĐGTC Online, tỷ lệ đóng gói, lô chia thị trường, liên kết phòng THT)
                $firstNextCode = (string) (data_get($firstTask, 'nextcessor_code') ?? '');
                $next_stage_code = $firstNextCode !== '' ? (int) (explode('_', $firstNextCode)[1] ?? 0) : 0;

                // $hasimmediately = collect($campaigntasks)->contains('immediately', 1);

                if ($next_stage_code && Stage::withinStep($next_stage_code, $this->max_Step)) {
                    // && $firstTask->immediately == 1

                    // + các lần song song còn lại của công đoạn sau tách (THT2 khi THT khai song song)
                    $nextcessor_codes = $this->withParallelNextCodes($products->pluck('nextcessor_code'));

                    $nextTasks = DB::table('stage_plan as sp')
                        ->select(
                            'sp.id',
                            'sp.plan_master_id',
                            'sp.product_caterogy_id',
                            'sp.predecessor_code',
                            'sp.nextcessor_code',
                            'sp.campaign_code',
                            'sp.code',
                            'sp.stage_code',
                            'sp.campaign_code',
                            'sp.tank',
                            'sp.keep_dry',
                            'sp.order_by',
                            'sp.required_room_code',
                            'sp.immediately',
                            'plan_master.batch',
                            'plan_master.is_val',
                            'plan_master.code_val',
                            'plan_master.expected_date',
                            'plan_master.batch',
                            'plan_master.after_weigth_date',
                            'plan_master.after_parkaging_date',
                            'finished_product_category.product_name_id',
                            'finished_product_category.market_id',
                            'finished_product_category.finished_product_code',
                            'finished_product_category.intermediate_code',
                            'product_name.name',
                            'market.code as market',
                            'prev.start as prev_start'
                        )
                        ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                        ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                        ->leftJoin('finished_product_category', function ($join) {
                            $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                                ->where('plan_list.type', '=', 1);
                        })
                        ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                        ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                        ->leftJoin('stage_plan as prev', function ($join) {
                            $join->on('prev.code', '=', 'sp.predecessor_code')
                                ->whereNotIn('prev.stage_code', [1, 2]);
                        })
                        ->whereIn('sp.code', $nextcessor_codes)
                        ->where('sp.active', 1)
                        ->where('sp.deparment_code', session('user.production_code'))
                        ->orderBy('prev.start', 'asc')
                        ->get();

                    if ($nextTasks->isNotEmpty()) {

                        $waite_time = 0;

                        if ($nextTasks->contains('is_val', 1)) {

                            $waite_time = 5 * 24 * 60;
                        }

                        $this->scheduleCampaign(
                            $nextTasks,
                            $next_stage_code,
                            $waite_time,
                            $start_date,
                            null,
                            $totalTimeCampaign,
                        );
                    }
                }
            }

            // Cân NL nhiều lần: lần sau cùng phòng với lần trước thì xếp liền (user 10/12/2026)
            if ((int) $firstProduct['stage_code'] === 1) {
                $this->normalizeWeighContiguity($products->pluck('id')->all());
            }

            // PC / THT tách nhiều lần: 2 lần cùng lô liền nhau trong phòng → VS-I, có lô chen giữa → VS-II (11/12/2026)
            $this->normalizeSplitRoomCleaning('post');

            // ĐGSC phòng Online: ĐGTC cùng giờ (thả ĐGSC, hoặc thả CĐ trước có xếp nối tới ĐGSC). Offline: ĐGTC sắp riêng.
            if ((int) $firstProduct['stage_code'] === Stage::PRIMARY_PACKAGING) {
                $primaryIds = $products->pluck('id')->all();
                $secondaryWarnings = $this->syncOnlineSecondary($primaryIds, $request->reason ?? 'Lập Lịch Thủ Công');
            } elseif ($multi_stage) {
                $pmIds = $products->pluck('plan_master_id')->filter()->unique()->values();
                $pmIds = $pmIds->merge(DB::table('plan_master')->whereIn('main_parkaging_id', $pmIds)->pluck('id'))->unique()->values();
                $primaryIds = DB::table('stage_plan')->whereIn('plan_master_id', $pmIds)->where('stage_code', Stage::PRIMARY_PACKAGING)->pluck('id')->all();
                $secondaryWarnings = $this->syncOnlineSecondary($primaryIds, $request->reason ?? 'Lập Lịch Thủ Công');
            }

            // Vừa xếp ĐGSC: In Bao Bì (11) của lô được xếp theo, trước ĐGSC 1 → 7 ngày, hết chỗ thì sớm hơn (user 28 – 29/12/2026)
            $printWarnings = empty($primaryIds) ? [] : app(PrintPackagingScheduler::class)
                ->follow(session('user.production_code'), $primaryIds, $primaryBefore, 'In Bao Bì xếp theo ĐGSC');

            DB::commit();
        } catch (\Exception  $e) {

            DB::rollBack();

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }

        /*
        |--------------------------------------------------------------------------
        | TRẢ KẾT QUẢ
        |--------------------------------------------------------------------------
        */
        $production = session('user.production_code');

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

        $plan_waiting = $this->getPlanWaiting($production);

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        return response()->json([
            'events' => $events,
            'plan' => $plan_waiting,
            'sumBatchByStage' => $sumBatchByStage,
            'manual_shift_batches' => $manualShiftBatches,
            'manual_shift_minutes' => $manualShiftMinutes,
            'secondary_warnings' => $secondaryWarnings ?? [],
            'print_warnings' => $printWarnings ?? [],
        ]);
    }

    /**
     * Mốc sẵn sàng của công đoạn trước cho từng lô, theo đúng thứ tự lô truyền vào.
     *
     * Bỏ qua công đoạn cân (1, 2) và lô có công đoạn trước chưa được xếp lịch - hai
     * trường hợp này không tạo ràng buộc nên không có mặt trong mảng trả về.
     *
     * @return array<int, Carbon>
     */
    /**
     * Thêm các lô cùng khối cân (công đoạn 1, 2) với các dòng đã cho.
     *
     * Gantt gộp lịch cân cùng giờ bắt đầu + phòng + công đoạn thành một khối ("Ghép cân chung"),
     * nên khi dời một lô của khối thì các lô còn lại (chưa hoàn thành) phải dời theo.
     */
    private function withWeighBlockSiblings($rows)
    {
        $rows = collect($rows)->unique('id')->values();

        $keys = $rows
            ->filter(fn($r) => in_array((int) $r->stage_code, [1, 2], true) && $r->start && $r->resourceId)
            ->map(fn($r) => ['start' => $r->start, 'resourceId' => $r->resourceId, 'stage_code' => $r->stage_code])
            ->unique(fn($k) => implode('_', $k))
            ->values();

        if ($keys->isEmpty()) {
            return $rows;
        }

        $siblings = DB::table('stage_plan')
            ->where('finished', 0)
            ->where('active', 1)
            ->whereNotIn('id', $rows->pluck('id'))
            ->where(function ($q) use ($keys) {
                foreach ($keys as $k) {
                    $q->orWhere(fn($w) => $w->where('start', $k['start'])
                        ->where('resourceId', $k['resourceId'])
                        ->where('stage_code', $k['stage_code']));
                }
            })
            ->get();

        return $rows->concat($siblings)->values();
    }

    private function predecessorReadyTimes($products): array
    {
        // Nhận cả mảng (payload từ frontend) lẫn object (dòng lấy từ DB)
        $ids = collect($products)->map(fn($product) => data_get($product, 'id'))->filter()->all();

        if (empty($ids)) {
            return [];
        }

        $ends = DB::table('stage_plan as sp')
            ->join('stage_plan as prev', 'prev.code', '=', 'sp.predecessor_code')
            ->whereIn('sp.id', $ids)
            ->whereNotIn('prev.stage_code', [1, 2])
            ->whereNotNull('prev.end')
            ->select('sp.id as sp_id', 'sp.stage_code as sp_stage_code', 'prev.end as prev_end', 'prev.start', 'prev.end',
                'prev.actual_start', 'prev.actual_end', 'prev.finished', 'prev.resourceId', 'prev.stage_code', 'prev.plan_master_id as prev_pm',
                'prev.nextcessor_code as prev_next')
            ->get()
            ->keyBy('sp_id');

        // Công đoạn trước tách SONG SONG (PC1, PC2 / THT1, THT2 khai song song - WeighSplit): predecessor_code chỉ trỏ 1 lần
        // nhưng lô sau chờ xong MỌI lần cùng nextcessor_code → mốc = giờ kết thúc muộn nhất của cả nhóm (cùng quy tắc với
        // lõi tự động / tịnh tuyến). Nối tiếp: mỗi lần nextcessor khác nhau nên nhóm chỉ có chính nó.
        $groupEnds = [];
        $split = $ends->filter(fn ($r) => WeighSplit::isSplitStage($r->stage_code) && ! empty($r->prev_next));
        if ($split->isNotEmpty()) {
            $groupEnds = DB::table('stage_plan')
                ->whereIn('plan_master_id', $split->pluck('prev_pm')->unique()->values())
                ->whereIn('stage_code', array_keys(WeighSplit::STAGES))
                ->whereIn('nextcessor_code', $split->pluck('prev_next')->unique()->values())
                ->where('active', 1)
                ->whereNotNull('end')
                ->groupBy('plan_master_id', 'stage_code', 'nextcessor_code')
                ->selectRaw('plan_master_id, stage_code, nextcessor_code, MAX(end) as max_end')
                ->get()
                ->mapWithKeys(fn ($g) => [$g->plan_master_id . '_' . $g->stage_code . '>' . $g->nextcessor_code => $g->max_end])
                ->all();
        }

        $readyTimes = [];

        foreach ($products as $index => $product) {

            $row = $ends[data_get($product, 'id')] ?? null;

            if (! $row) {
                continue;
            }

            // ĐGSC → ĐGTC: Online được bắt đầu cùng ĐGSC, Offline sau khi ĐGSC xong (PackagingFlow)
            $ready = PackagingFlow::isPrimaryToSecondary($row->stage_code, $row->sp_stage_code)
                ? PackagingFlow::readyTime($row)
                : Carbon::parse($row->prev_end);

            $groupEnd = $groupEnds[$row->prev_pm . '_' . $row->stage_code . '>' . $row->prev_next] ?? null;
            if ($ready && $groupEnd && Carbon::parse($groupEnd)->gt($ready)) {
                $ready = Carbon::parse($groupEnd);
            }

            if ($ready) {
                $readyTimes[$index] = $ready;
            }
        }

        return $readyTimes;
    }

    /**
     * Thời gian của tất cả các lô khi sắp lịch thủ công liên tục từ $startTime.
     *
     * Tách khỏi store() để tính một lần rồi mới ghi DB, bảo đảm lịch tính và lịch lưu khớp nhau.
     *
     * Ràng buộc công đoạn trước được áp cho TỪNG LÔ: lô nào bị lô trước đẩy tới sớm hơn thời
     * điểm kết thúc công đoạn trước của CHÍNH nó thì kéo về đúng mốc đó, chấp nhận có khoảng
     * trống trước lô đó. Không dời cả nhóm - các lô sau vẫn bám sát lô trước nếu đã hợp lệ.
     *
     * @param  array{p: mixed, m: mixed, C1: mixed, C2: mixed, campaign_index: mixed}  $quotaTimes
     * @param  array<int, Carbon>  $predReady  Mốc kết thúc công đoạn trước của từng lô
     * @return array<int, array{start: Carbon, end: Carbon, start_clearning: Carbon, end_clearning: Carbon, clearning_type: string, shift_minutes: int}>
     */
    private function manualBatchTimes($products, $roomId, Carbon $startTime, array $quotaTimes, array $predReady = []): array
    {
        $batchTimes = [];

        $count = $products->count();

        $current_start = $startTime->copy();

        foreach ($products as $index => $product) {

            // 🔥 Điều chỉnh quota cho công đoạn 7 và only_parkaging
            $p_time_adj = (float) $quotaTimes['p'];
            $m_time_adj = (float) $quotaTimes['m'];

            if (Stage::isPackaging($product['stage_code'])) { // In Bao Bì (11) in trọn lô, không chia tỷ lệ
                $pm = DB::table('plan_master')
                    ->where('id', $product['plan_master_id'])
                    ->select('only_parkaging', 'percent_parkaging')
                    ->first();

                if ($pm) {
                    $ratio = (float) ($pm->percent_parkaging ?? 1);
                    $p_time_adj *= $ratio;
                    $m_time_adj *= $ratio;
                }
            }

            $shift_minutes = 0;

            if ($product['stage_code'] <= 2) {

                $end_man = $current_start->copy()->addMinutes($p_time_adj + $m_time_adj * $quotaTimes['campaign_index']);
                $start_clearning = $end_man->copy();
                $end_clearning = $end_man->copy()->addMinutes((float) $quotaTimes['C2']);
                $clearning_type = 'VS-II';
            } else {

                if ($count === 1) {
                    $current_start = $this->skipOffTime($current_start, $this->offDate, $roomId);
                }

                // 🔹 Chốt chặn từng lô: không được bắt đầu trước khi công đoạn trước của
                // chính lô này kết thúc. Kéo đúng về mốc đó, chấp nhận hở một khoảng.
                if (isset($predReady[$index]) && $current_start->lt($predReady[$index])) {

                    $shift_minutes = (int) ceil(
                        ($predReady[$index]->getTimestamp() - $current_start->getTimestamp()) / 60
                    );

                    $current_start = $this->skipOffTime($predReady[$index]->copy(), $this->offDate, $roomId);
                }

                if ($count === 1) {

                    $end_man = $this->addWorkingMinutes($current_start->copy(), $p_time_adj + $m_time_adj, $roomId, $this->work_sunday);

                    $start_clearning = $end_man->copy();
                    $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $quotaTimes['C2'], $roomId, $this->work_sunday);
                    $clearning_type = 'VS-II';
                } elseif ($index === 0) {

                    $end_man = $this->addWorkingMinutes($current_start->copy(), $p_time_adj + $m_time_adj, $roomId, $this->work_sunday);
                    $start_clearning = $end_man->copy();
                    $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $quotaTimes['C1'], $roomId, $this->work_sunday);
                    $clearning_type = 'VS-I';
                } elseif ($index === $count - 1) {

                    $end_man = $this->addWorkingMinutes($current_start->copy(), $m_time_adj, $roomId, $this->work_sunday);
                    $start_clearning = $end_man->copy();
                    $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $quotaTimes['C2'], $roomId, $this->work_sunday);
                    $clearning_type = 'VS-II';
                } else {

                    $end_man = $this->addWorkingMinutes($current_start->copy(), $m_time_adj, $roomId, $this->work_sunday);
                    $start_clearning = $end_man->copy();
                    $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $quotaTimes['C1'], $roomId, $this->work_sunday);
                    $clearning_type = 'VS-I';
                }
            }

            $batchTimes[] = [
                'start' => $current_start->copy(),
                'end' => $end_man,
                'start_clearning' => $start_clearning,
                'end_clearning' => $end_clearning,
                'clearning_type' => $clearning_type,
                'shift_minutes' => $shift_minutes,
            ];

            // Lô kế tiếp bắt đầu ngay sau vệ sinh, rồi nhảy qua ngày nghỉ / phòng bận
            if ($product['stage_code'] > 2) {
                $current_start = $end_clearning->copy();
            }

            $current_start = $this->skipOffTime($current_start, $this->offDate, $roomId);
        }

        return $batchTimes;
    }

    public function toggleNotSchedule(Request $request)
    {
        $ids = $request->input('ids');

        $planMasterIds = DB::table('stage_plan')
            ->whereIn('id', $ids)
            ->pluck('plan_master_id');

        DB::table('stage_plan')
            ->whereIn('plan_master_id', $planMasterIds)
            ->update([
                'not_schedule' => DB::raw('CASE WHEN not_schedule = 1 THEN 0 ELSE 1 END')
            ]);

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code'))
        ]);
    }

    public function history(Request $request)
    {

        try {

            // Lấy dữ liệu lịch sử theo stage_plan_id
            $history_data = DB::table('stage_plan_history')
                ->leftJoin('stage_plan', 'stage_plan_history.stage_plan_id', 'stage_plan.id')
                ->leftJoin('room', 'stage_plan_history.resourceId', 'room.id')
                ->where('stage_plan_id', $request->stage_code_id)
                ->select(
                    'stage_plan_history.*',
                    'stage_plan.title',
                    DB::raw("CONCAT(room.name, ' ', room.code) as room_name")
                )
                ->orderBy('version', 'desc')
                ->get();

            // nếu không có dữ liệu thì trả về version = 0
            if ($history_data->isEmpty()) {

                $history_data = collect([
                    [
                        'version' => 0,
                        'start' => null,
                        'end' => null,
                        'start_clearning' => null,
                        'end_clearning' => null,
                        'schedualed_at' => null,
                    ],
                ]);
            }

            // trả dữ liệu về frontend
            return response()->json([
                'history_data' => $history_data,
            ]);
        } catch (\Exception  $e) {

            Log::error('Lỗi lấy history:', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Không thể lấy dữ liệu history',
            ], 500);
        }
    }

    public function store_maintenance(Request $request)
    {

        DB::beginTransaction();

        try {

            $products = collect($request->products);

            $current_start = Carbon::parse($request->start);

            if ($request->is_HVAC == true) {

                foreach ($products as $index => $product) {

                    if ($index === 0) {

                        $quota = DB::table('maintenance_category')
                            ->where('code', $product['instrument_code'])
                            ->selectRaw('TIME_TO_SEC(quota) / 60 as quota_minutes')
                            ->first();

                        $execute_time_minutes = (int) ($quota->quota_minutes ?? 0);

                        $end_man = $current_start->copy()->addMinutes($execute_time_minutes);

                        $room_id = array_keys($product['permisson_room']);
                    }

                    DB::table('stage_plan')
                        ->where('id', $product['id'])
                        ->update([
                            'start' => $current_start,
                            'end' => $end_man,
                            'resourceId' => $room_id[$index],
                            'title' => $product['name'],
                            'schedualed' => 1,
                            'schedualed_by' => session('user')['fullName'],
                            'schedualed_at' => now(),
                        ]);

                    // Lịch đã đổi thì xác nhận cũ của Lead không còn giá trị
                    LeadConfirmation::reset($product['id']);

                    $submit = DB::table('stage_plan')->where('id', $product['id'])->value('submit');

                    if ($submit === 1) {

                        $latest_history = DB::table('stage_plan_history')
                            ->where('stage_plan_id', $product['id'])
                            ->orderBy('version', 'desc')
                            ->first();

                        $update_row = DB::table('stage_plan')->where('id', $product['id'])->first();
                        if ($update_row) {
                            $should_insert = true;
                            if ($latest_history) {
                                if (
                                    $latest_history->resourceId == $update_row->resourceId &&
                                    $latest_history->start == $update_row->start &&
                                    $latest_history->end == $update_row->end &&
                                    $latest_history->start_clearning == $update_row->start_clearning &&
                                    $latest_history->end_clearning == $update_row->end_clearning
                                ) {
                                    $should_insert = false;
                                }
                            }

                            if ($should_insert) {
                                DB::table('stage_plan_history')
                                    ->insert([
                                        'stage_plan_id' => $product['id'],
                                        'plan_list_id' => $update_row->plan_list_id,
                                        'plan_master_id' => $update_row->plan_master_id,
                                        'product_caterogy_id' => $update_row->product_caterogy_id,
                                        'campaign_code' => $update_row->campaign_code,
                                        'code' => $update_row->code,
                                        'order_by' => $update_row->order_by,
                                        'schedualed' => $update_row->schedualed,
                                        'stage_code' => $update_row->stage_code,
                                        'title' => $update_row->title,
                                        'start' => $update_row->start,
                                        'end' => $update_row->end,
                                        'resourceId' => $update_row->resourceId,
                                        'title_clearning' => $update_row->title_clearning,
                                        'start_clearning' => $update_row->start_clearning,
                                        'end_clearning' => $update_row->end_clearning,
                                        'tank' => $update_row->tank,
                                        'keep_dry' => $update_row->keep_dry,
                                        'AHU_group' => $update_row->AHU_group,
                                        'schedualed_by' => $update_row->schedualed_by,
                                        'schedualed_at' => $update_row->schedualed_at,
                                        'version' => $latest_history ? $latest_history->version + 1 : 1,
                                        'note' => $update_row->note,
                                        'deparment_code' => session('user.production_code'),
                                        'type_of_change' => $this->reason ?? 'Lập Lịch Thủ Công',
                                        'created_date' => now(),
                                        'created_by' => session('user')['fullName'],
                                    ]);
                            }
                        }
                    }
                }
            } else {

                foreach ($products as $index => $product) {

                    $quota = DB::table('maintenance_category')
                        ->where('code', $product['instrument_code'])
                        ->selectRaw('TIME_TO_SEC(quota) / 60 as quota_minutes')
                        ->first();

                    $execute_time_minutes = (int) ($quota->quota_minutes ?? 0);

                    $end_man = $current_start->copy()->addMinutes($execute_time_minutes);

                    $room_id = array_keys($product['permisson_room']);

                    DB::table('stage_plan')
                        ->where('id', $product['id'])
                        ->update([
                            'start' => $current_start,
                            'end' => $end_man,
                            'resourceId' => $room_id[0],
                            'title' => $product['name'],
                            'schedualed' => 1,
                            'schedualed_by' => session('user')['fullName'],
                            'schedualed_at' => now(),
                        ]);

                    // Lịch đã đổi thì xác nhận cũ của Lead không còn giá trị
                    LeadConfirmation::reset($product['id']);

                    $update_row = DB::table('stage_plan')->where('id', $product['id'])->first();

                    if ($update_row->submit === 1) {

                        $latest_history = DB::table('stage_plan_history')
                            ->where('stage_plan_id', $product['id'])
                            ->orderBy('version', 'desc')
                            ->first();

                        $should_insert = true;
                        if ($latest_history) {
                            if (
                                $latest_history->resourceId == $update_row->resourceId &&
                                $latest_history->start == $update_row->start &&
                                $latest_history->end == $update_row->end &&
                                $latest_history->start_clearning == $update_row->start_clearning &&
                                $latest_history->end_clearning == $update_row->end_clearning
                            ) {
                                $should_insert = false;
                            }
                        }

                        if ($should_insert) {
                            DB::table('stage_plan_history')
                                ->insert([
                                    'stage_plan_id' => $product['id'],
                                    'plan_list_id' => $update_row->plan_list_id,
                                    'plan_master_id' => $update_row->plan_master_id,
                                    'product_caterogy_id' => $update_row->product_caterogy_id,
                                    'campaign_code' => $update_row->campaign_code,
                                    'code' => $update_row->code,
                                    'order_by' => $update_row->order_by,
                                    'schedualed' => $update_row->schedualed,
                                    'stage_code' => $update_row->stage_code,
                                    'title' => $update_row->title,
                                    'start' => $update_row->start,
                                    'end' => $update_row->end,
                                    'resourceId' => $update_row->resourceId,
                                    'title_clearning' => $update_row->title_clearning,
                                    'start_clearning' => $update_row->start_clearning,
                                    'end_clearning' => $update_row->end_clearning,
                                    'tank' => $update_row->tank,
                                    'keep_dry' => $update_row->keep_dry,
                                    'AHU_group' => $update_row->AHU_group,
                                    'schedualed_by' => $update_row->schedualed_by,
                                    'schedualed_at' => $update_row->schedualed_at,
                                    'version' => $latest_history ? $latest_history->version + 1 : 1,
                                    'note' => $update_row->note,
                                    'deparment_code' => session('user.production_code'),
                                    'type_of_change' => $request->reason,
                                    'created_date' => now(),
                                    'created_by' => session('user')['fullName'],
                                ]);
                        }
                    }

                    $current_start = $end_man;
                }
            }

            DB::commit();
        } catch (\Exception  $e) {
            DB::rollBack();

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }

        $production = session('user.production_code');

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

        $plan_waiting = $this->getPlanWaiting($production);

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        return response()->json([
            'events' => $events,
            'plan' => $plan_waiting,
            'sumBatchByStage' => $sumBatchByStage,
        ]);
    }

    public function update(Request $request)
    {

        //Log::info($request->all());
        //return;
        $offDays = DB::table('off_days')
            ->pluck('off_date')
            ->toArray();

        $changes = $request->input('changes', []);
        $this->theory = (int) $request->theory ?? 0;

        try {
            DB::beginTransaction();
            // Lưu lý do một lần duy nhất nếu cần
            if (is_array($request->reason) && ($request->reason['saveReason'] ?? false)) {
                DB::table('reason')->updateOrInsert(
                    [
                        'name' => $request->reason['reason'],
                        'deparment_code' => session('user.production_code'),
                    ],
                    [
                        'created_by' => session('user')['fullName'],
                        'created_at' => now(),
                    ]
                );
            }

            $cascade = $request->input('cascade', false);
            $allManualIds = [];
            $alreadyCascadedIds = []; // Tránh dịch chuyển lặp lại trong cùng 1 request (đặc biệt khi drop theo nhóm)
            // Chỉ nhận id lịch thật ("123", "123,124", "123-cleaning"). Thanh chỉ xem trên Gantt
            // (running-<phòng>, released-<id>, personnel-...) không phải stage_plan, lọt vào thì bỏ.
            $changes = array_values(array_filter($changes, fn($c) => preg_match('/^\d+(,\d+)*(-|$)/', (string) ($c['id'] ?? ''))));
            foreach ($changes as $c) {
                $parts = explode('-', $c['id']);
                $ids = explode(',', $parts[0]);
                $allManualIds = array_merge($allManualIds, $ids);
            }

            // Weighing Scheduler / Offline SP Scheduler: mọi lịch thay đổi phải trong phạm vi và đặt vào phòng của mình
            if (ScopedScheduler::active()
                && (ScopedScheduler::hasForeignRoom(collect($changes)->pluck('resourceId')) || ScopedScheduler::blocks($allManualIds))) {
                DB::rollBack();
                return ScopedScheduler::deny();
            }
            // Offline SP Scheduler: ĐGTC chỉ vào khu liên kết với phòng ĐGSC, không bắt đầu trước khi ĐGSC xong
            if (OfflineSpScheduler::active() && ($spError = app(OfflineSecondaryService::class)->validateMoves($changes))) {
                DB::rollBack();
                return ScopedScheduler::deny($spError);
            }
            // Mọi nhóm quyền (15/12/2026): ĐGTC Offline không được đổi sang khu chưa có định mức ĐGTC của thành phẩm
            if ($quotaError = app(OfflineSecondaryService::class)->validateQuota($changes)) {
                DB::rollBack();
                return response()->json(['message' => $quotaError, 'error' => $quotaError], 422);
            }

            $sharedStart = null;
            $sharedResource = null;
            $isMoveSelectedBatches = $request->input('move_selected_batches', false);
            $syncedPrimaryIds = []; // dòng đã ghi trong request (kể cả lô kéo theo chiến dịch) để đồng bộ ĐGTC Online
            $primaryBefore = app(PrintPackagingScheduler::class)->primaryStarts(session('user.production_code'));
            // Số lô đã bị kéo lùi về mốc kết thúc công đoạn trước, và mức kéo lớn nhất (báo về frontend)
            $campaignShiftBatches = 0;
            $campaignShiftMinutes = 0;

            foreach ($changes as $change) {
                $idParts = explode('-', $change['id']);
                $realId = $idParts[0] ?? null;
                $type = $idParts[1] ?? null;

                if (! $realId) {
                    continue;
                }

                if ($type && strpos($type, 'cleaning') !== false) {
                    DB::table('stage_plan')
                        ->whereIn('id', explode(',', $realId))
                        ->update([
                            'start_clearning' => $change['start'],
                            'end_clearning' => $change['end'],
                            'resourceId' => $change['resourceId'],
                        ]);
                } else {
                    $receiveDate = Carbon::parse($change['start'])->subDay();
                    while (in_array($receiveDate->toDateString(), $offDays)) {
                        $receiveDate->subDay();
                    }
                    $receiveDateStr = $receiveDate->toDateString();
                    $idsArray = explode(',', $realId);
                    $original_event = DB::table('stage_plan')->where('id', $idsArray[0])->first();

                    $updateData = [
                        'schedualed_by' => session('user')['fullName'],
                        'schedualed_at' => now(),
                        'accept_quarantine' => 0,
                        'receive_packaging_date' => DB::raw("CASE WHEN received = 0 AND stage_code = 7 THEN '$receiveDateStr' ELSE receive_packaging_date END"),
                        'receive_second_packaging_date' => DB::raw("CASE WHEN received_second_packaging = 0 AND stage_code = 7 THEN '$receiveDateStr' ELSE receive_second_packaging_date END"),
                    ];

                    // 🔹 [Audit] Đánh dấu nếu Phân xưởng (PXV) tác động vào lịch Bảo trì - Hiệu chuẩn (stage_code 8)
                    if (strpos(session('user.production_code'), 'PXV') === 0) {
                        $updateData['keep_dry'] = DB::raw("CASE WHEN stage_code = 8 THEN 1 ELSE keep_dry END");
                    }

                    if ($request->input('update_campaign', false) && $original_event) {
                        $main_parkaging_id = DB::table('plan_master')->where('id', $original_event->plan_master_id)->value('main_parkaging_id');

                        $root_event = DB::table('stage_plan')
                            ->where('plan_master_id', $main_parkaging_id)
                            ->where('stage_code', $original_event->stage_code)
                            ->first();

                        $baseEvents = collect();
                        if ($root_event && $root_event->campaign_code) {
                            $baseEvents = DB::table('stage_plan')
                                ->where('campaign_code', $root_event->campaign_code)
                                ->where('stage_code', $original_event->stage_code)
                                ->where('finished', 0)
                                ->orderBy('start')
                                ->get();
                        } else {
                            if ($root_event && $root_event->finished == 0) {
                                $baseEvents = collect([$root_event]);
                            } else {
                                $baseEvents = collect([$original_event]);
                            }
                        }

                        $main_ids = $baseEvents->pluck('plan_master_id')->unique();

                        $subTasks = DB::table('stage_plan')
                            ->join('plan_master', 'stage_plan.plan_master_id', '=', 'plan_master.id')
                            ->whereIn('plan_master.main_parkaging_id', $main_ids)
                            ->whereNotIn('stage_plan.plan_master_id', $main_ids)
                            ->where('stage_plan.stage_code', $original_event->stage_code)
                            ->where('stage_plan.finished', 0)
                            ->select('stage_plan.*', 'plan_master.main_parkaging_id', 'plan_master.id as pm_id')
                            ->orderBy('plan_master.id')
                            ->get();

                        $campaignEvents = collect();
                        foreach ($baseEvents as $ev) {
                            $campaignEvents->push($ev);
                            $subs = $subTasks->where('main_parkaging_id', $ev->plan_master_id);
                            foreach ($subs as $sub) {
                                $campaignEvents->push($sub);
                            }
                        }

                        $campaignEvents = $campaignEvents->values();

                        // Công đoạn cân (1, 2): lô ghép cân chung (cùng giờ bắt đầu + phòng) phải đi cùng nhau.
                        // Gom cả các lô của khối đang bấm (có thể khác chiến dịch - "Ghép cân chung")
                        // và các lô cùng khối với lô trong chiến dịch, rồi xếp theo KHỐI thay vì từng lô.
                        $isWeighStage = in_array((int) $original_event->stage_code, [1, 2], true);
                        if ($isWeighStage) {
                            $clickedRows = DB::table('stage_plan')->whereIn('id', $idsArray)->where('finished', 0)->get();
                            $campaignEvents = $this->withWeighBlockSiblings($campaignEvents->concat($clickedRows));
                            $clickedIds = array_map('intval', $idsArray);
                            $campaignUnits = $campaignEvents
                                ->groupBy(fn($ev) => $ev->start ? ($ev->start . '_' . $ev->resourceId) : ('id_' . $ev->id))
                                ->sortBy(fn($g) => $g->min('start') ?? '9999-12-31')
                                ->values();
                        } else {
                            $clickedIds = [];
                            $campaignUnits = $campaignEvents->map(fn($ev) => collect([$ev]));
                        }

                        $currentStart = Carbon::parse($change['start']);
                        $idsArray = []; // Cập nhật danh sách ID để ghi log history ở phía dưới
                        $newMTime = $request->input('newMTime');
                        $pTime = $request->input('pTime', 0);

                        if ($isWeighStage) {
                            // Mốc kết thúc công đoạn trước theo id lô; khối lấy mốc muộn nhất
                            $flat = $campaignUnits->flatten(1)->values();
                            $predByIndex = $this->predecessorReadyTimes($flat);
                            $predById = [];
                            foreach ($flat as $i => $ev) {
                                if (isset($predByIndex[$i])) {
                                    $predById[$ev->id] = $predByIndex[$i];
                                }
                            }

                            foreach ($campaignUnits as $unit) {
                                $isClickedUnit = $unit->contains(fn($ev) => in_array((int) $ev->id, $clickedIds, true));

                                // Định mức trong hộp thoại là của khối đang bấm: chỉ áp cho khối đó,
                                // khối khác giữ nguyên thời lượng (khối 3 lô ≠ khối 1 lô).
                                if ($newMTime > 0 && $isClickedUnit) {
                                    $first = $unit->contains(fn($ev) => $ev->first_in_campaign == 1 || $ev->title_clearning == "VS-II");
                                    $duration = (int) round((($first ? ($newMTime + $pTime) : $newMTime)) * 3600);
                                } else {
                                    $minStart = $unit->min('start');
                                    $maxEnd = $unit->max('end');
                                    $duration = ($minStart && $maxEnd) ? Carbon::parse($minStart)->diffInSeconds(Carbon::parse($maxEnd)) : 0;
                                }

                                $clean = $unit
                                    ->filter(fn($ev) => $ev->start_clearning && $ev->end_clearning)
                                    ->map(fn($ev) => Carbon::parse($ev->start_clearning)->diffInSeconds(Carbon::parse($ev->end_clearning)))
                                    ->max();

                                $ready = $unit->map(fn($ev) => $predById[$ev->id] ?? null)->filter()->sortDesc()->first();
                                if ($ready && $currentStart->lt($ready)) {
                                    $campaignShiftMinutes = max(
                                        $campaignShiftMinutes,
                                        (int) ceil(($ready->getTimestamp() - $currentStart->getTimestamp()) / 60)
                                    );
                                    $campaignShiftBatches += $unit->count();
                                    $currentStart = $ready->copy();
                                }

                                $newStart = $currentStart->copy();
                                $newEnd = $newStart->copy()->addSeconds($duration);
                                $newEndClean = $clean !== null ? $newEnd->copy()->addSeconds($clean) : null;

                                foreach ($unit as $ev) {
                                    $evUpdateData = $updateData;
                                    $evUpdateData['start'] = $newStart;
                                    $evUpdateData['end'] = $newEnd;
                                    $evUpdateData['resourceId'] = $change['resourceId'];
                                    if ($newEndClean && $ev->start_clearning && $ev->end_clearning) {
                                        $evUpdateData['start_clearning'] = $newEnd;
                                        $evUpdateData['end_clearning'] = $newEndClean;
                                    }
                                    DB::table('stage_plan')->where('id', $ev->id)->update($evUpdateData);
                                    $idsArray[] = $ev->id;
                                }

                                $currentStart = ($newEndClean ?? $newEnd)->copy();
                            }

                            // Bỏ qua vòng xếp từng lô bên dưới
                            $campaignEvents = collect();
                        }

                        // Tính trước thời lượng từng lô (giữ nguyên logic cũ) để có thể kiểm tra
                        // ràng buộc công đoạn trước rồi mới ghi DB.
                        $campaignDurations = [];

                        foreach ($campaignEvents as $ev) {
                            if ($newMTime > 0) {
                                $reqMTime = $newMTime;
                                $reqPTime = $pTime;

                                if (Stage::isPackaging($ev->stage_code)) {
                                    $pm = DB::table('plan_master')->where('id', $ev->plan_master_id)->select('percent_parkaging')->first();
                                    if ($pm) {
                                        $ratio = (float) ($pm->percent_parkaging ?? 1);
                                        $reqMTime = $reqMTime * $ratio;
                                        $reqPTime = $reqPTime * $ratio;
                                    }
                                }

                                // Tính thời lượng mới bằng reqMTime + reqPTime (nếu là mẻ đầu hoặc VS-II)
                                $durationHours = ($ev->first_in_campaign == 1 || $ev->title_clearning == "VS-II") ? ($reqMTime + $reqPTime) : $reqMTime;
                                $duration = $durationHours * 3600; // Đổi ra giây
                            } else {
                                $duration = Carbon::parse($ev->start)->diffInSeconds(Carbon::parse($ev->end));
                            }

                            $campaignDurations[] = [
                                'duration' => $duration,
                                'clean' => ($ev->start_clearning && $ev->end_clearning)
                                    ? Carbon::parse($ev->start_clearning)->diffInSeconds(Carbon::parse($ev->end_clearning))
                                    : null,
                            ];
                        }

                        // Mốc kết thúc công đoạn trước của TỪNG lô, dùng để chốt chặn bên dưới
                        $predReady = $this->predecessorReadyTimes($campaignEvents);

                        foreach ($campaignEvents as $i => $ev) {

                            $duration = $campaignDurations[$i]['duration'];

                            // 🔹 Chốt chặn từng lô: lô nào bị lô trước đẩy tới sớm hơn thời điểm
                            // kết thúc công đoạn trước của CHÍNH nó thì kéo về đúng mốc đó,
                            // chấp nhận hở một khoảng. Không dời cả chiến dịch.
                            if (isset($predReady[$i]) && $currentStart->lt($predReady[$i])) {

                                $campaignShiftMinutes = max(
                                    $campaignShiftMinutes,
                                    (int) ceil(($predReady[$i]->getTimestamp() - $currentStart->getTimestamp()) / 60)
                                );

                                $campaignShiftBatches++;

                                $currentStart = $predReady[$i]->copy();
                            }

                            $newStart = $currentStart->copy();
                            $newEnd = $newStart->copy()->addSeconds($duration);

                            // Tính riêng ngày nhận bao bì dựa trên start thực tế của từng lô
                            $evReceiveDate = Carbon::parse($newStart)->subDay();
                            while (in_array($evReceiveDate->toDateString(), $offDays)) {
                                $evReceiveDate->subDay();
                            }
                            $evReceiveDateStr = $evReceiveDate->toDateString();

                            $evUpdateData = $updateData;
                            $evUpdateData['start'] = $newStart;
                            $evUpdateData['end'] = $newEnd;
                            $evUpdateData['resourceId'] = $change['resourceId'];
                            $evUpdateData['receive_packaging_date'] = DB::raw("CASE WHEN received = 0 AND stage_code = 7 THEN '$evReceiveDateStr' ELSE receive_packaging_date END");
                            $evUpdateData['receive_second_packaging_date'] = DB::raw("CASE WHEN received_second_packaging = 0 AND stage_code = 7 THEN '$evReceiveDateStr' ELSE receive_second_packaging_date END");

                            if ($campaignDurations[$i]['clean'] !== null) {
                                $evUpdateData['start_clearning'] = $newEnd;
                                $evUpdateData['end_clearning'] = $newEnd->copy()->addSeconds($campaignDurations[$i]['clean']);
                                $currentStart = $evUpdateData['end_clearning']->copy();
                            } else {
                                $currentStart = $newEnd->copy();
                            }

                            DB::table('stage_plan')->where('id', $ev->id)->update($evUpdateData);
                            $idsArray[] = $ev->id;
                        }
                    } else {
                        // Hộp thoại sửa nhanh: lô ghép cân chung luôn đi cùng khối
                        if ($request->boolean('keep_weigh_blocks') && $original_event && in_array((int) $original_event->stage_code, [1, 2], true)) {
                            $idsArray = $this->withWeighBlockSiblings(
                                DB::table('stage_plan')->whereIn('id', $idsArray)->get()
                            )->pluck('id')->all();
                        }

                        if ($isMoveSelectedBatches && $sharedStart) {
                            $updateData['start'] = $sharedStart->copy();
                        } else {
                            $updateData['start'] = Carbon::parse($change['start']);
                        }

                        if ($isMoveSelectedBatches && $sharedResource) {
                            $updateData['resourceId'] = $sharedResource;
                        } else {
                            $updateData['resourceId'] = $change['resourceId'] ?? null;
                            if (array_key_exists('blister_mold_id', $change)) {
                                $updateData['blister_mold_id'] = $this->sanitizeBlisterMoldId(
                                    $change['blister_mold_id'],
                                    $original_event->product_caterogy_id ?? null,
                                    $updateData['resourceId'],
                                    $original_event->stage_code ?? 7
                                );
                            }
                            if ($isMoveSelectedBatches && !$sharedResource) {
                                $sharedResource = $updateData['resourceId'];
                            }
                        }

                        $reqNewMTime = (float) $request->input('newMTime');
                        if ($reqNewMTime > 0) {
                            $reqPTime = (float) $request->input('pTime', 0);
                            $task_ratio = 1;
                            if ($original_event && Stage::isPackaging($original_event->stage_code)) {
                                $pm = DB::table('plan_master')->where('id', $original_event->plan_master_id)->select('percent_parkaging')->first();
                                if ($pm) {
                                    $task_ratio = (float) ($pm->percent_parkaging ?? 1);
                                }
                            }
                            $reqNewMTime = $reqNewMTime * $task_ratio;
                            $reqPTime = $reqPTime * $task_ratio;

                            $durationHours = ($original_event->first_in_campaign == 1 || $original_event->title_clearning == "VS-II") ? ($reqNewMTime + $reqPTime) : $reqNewMTime;
                            $updateData['end'] = $updateData['start']->copy()->addSeconds($durationHours * 3600);
                        } else {
                            if ($isMoveSelectedBatches && $sharedStart) {
                                $duration = Carbon::parse($change['start'])->diffInSeconds(Carbon::parse($change['end']));
                                $updateData['end'] = $updateData['start']->copy()->addSeconds($duration);
                            } else {
                                $updateData['end'] = Carbon::parse($change['end']);
                            }
                        }

                        // Tính lại ngày nhận bao bì chính xác theo start của lô
                        $singleReceiveDate = Carbon::parse($updateData['start'])->subDay();
                        while (in_array($singleReceiveDate->toDateString(), $offDays)) {
                            $singleReceiveDate->subDay();
                        }
                        $singleReceiveDateStr = $singleReceiveDate->toDateString();
                        $updateData['receive_packaging_date'] = DB::raw("CASE WHEN received = 0 AND stage_code = 7 THEN '$singleReceiveDateStr' ELSE receive_packaging_date END");
                        $updateData['receive_second_packaging_date'] = DB::raw("CASE WHEN received_second_packaging = 0 AND stage_code = 7 THEN '$singleReceiveDateStr' ELSE receive_second_packaging_date END");

                        DB::table('stage_plan')
                            ->whereIn('id', $idsArray)
                            ->update($updateData);

                        foreach ($idsArray as $sid) {
                            $update_row = DB::table('stage_plan')->where('id', $sid)->first();

                            // 🔹 Cập nhật cleaning ngay sau khi event kết thúc (luôn áp dụng cho move_selected_batches hoặc PXV1)
                            if (($isMoveSelectedBatches || session('user.production_code') == 'PXV1') && $update_row->start_clearning && $update_row->end_clearning) {
                                $durationSeconds = Carbon::parse($update_row->start_clearning)->diffInSeconds(Carbon::parse($update_row->end_clearning));
                                $new_start_clearning = $updateData['end']->copy();
                                $new_end_clearning = $new_start_clearning->copy()->addSeconds($durationSeconds);

                                DB::table('stage_plan')->where('id', $sid)->update([
                                    'start_clearning' => $new_start_clearning,
                                    'end_clearning' => $new_end_clearning,
                                ]);

                                if ($isMoveSelectedBatches) {
                                    $sharedStart = $new_end_clearning->copy();
                                }
                            } else {
                                if ($isMoveSelectedBatches) {
                                    $sharedStart = $updateData['end']->copy();
                                }
                            }
                        }
                    }

                    // 🔹 [Source of Truth: Frontend] 
                    // Toàn bộ logic Cascade đã được tính toán ở Frontend và gửi về qua mảng 'changes'.
                    // Loại bỏ cơ chế tự động tịnh tiến ở Backend để tránh sai lệch dữ liệu.



                    $syncedPrimaryIds = array_merge($syncedPrimaryIds, $idsArray);

                    foreach ($idsArray as $sid) {

                        $update_row = DB::table('stage_plan')->where('id', $sid)->first();



                        if ($update_row && $update_row->submit == 1) {

                            if ($update_row->start && (int) $update_row->stage_code === 7) {
                                $rowReceiveDate = Carbon::parse($update_row->start)->subDay();
                                while (in_array($rowReceiveDate->toDateString(), $offDays)) {
                                    $rowReceiveDate->subDay();
                                }
                                $rowReceiveDateStr = $rowReceiveDate->toDateString();

                                $this->syncPackagingDate($sid, $rowReceiveDateStr, 0, 'SchedualController.multiStore');
                                $this->syncPackagingDate($sid, $rowReceiveDateStr, 1, 'SchedualController.multiStore');
                            }

                            StagePlanHistory::record($update_row, $request->reason['reason'] ?? null);
                        } else {
                            Log::info('[History Debug] SKIP sid=' . $sid . ' (submit=' . ($update_row->submit ?? 'NULL') . ')');
                        }

                        // Cập nhật submit = 0 sau khi lưu lịch sử (Ngoại trừ lịch bảo trì)
                        DB::table('stage_plan')
                            ->where('id', $sid)
                            ->where('stage_code', '!=', 8)
                            ->update(['submit' => 0]);

                        // Lịch đã đổi thì xác nhận cũ của Lead không còn giá trị
                        LeadConfirmation::reset($sid);
                    }
                }
            }

            // Cân NL nhiều lần: lần sau cùng phòng với lần trước thì xếp liền, khác phòng thì trả VS-II cho lần trước
            // (user 10/12/2026). Dịch thêm sau khi người dùng thả nên ghi lịch sử cho dòng đã nộp.
            foreach ($this->normalizeWeighContiguity($allManualIds) as $sid) {
                $row = DB::table('stage_plan')->where('id', $sid)->first();
                if ($row && (int) $row->submit === 1) {
                    StagePlanHistory::record($row, 'Cân NL nhiều lần: xếp liền lần trước');
                    DB::table('stage_plan')->where('id', $sid)->update(['submit' => 0]);
                }
            }

            // PC / THT tách nhiều lần: vệ sinh giữa 2 lần cùng lô liền nhau trong phòng = VS-I, có lô chen giữa = VS-II
            foreach ($this->normalizeSplitRoomCleaning('post') as $sid) {
                $row = DB::table('stage_plan')->where('id', $sid)->first();
                if ($row && (int) $row->submit === 1) {
                    StagePlanHistory::record($row, 'PC / THT nhiều lần: đổi cấp vệ sinh theo lần kế tiếp trong phòng');
                    DB::table('stage_plan')->where('id', $sid)->update(['submit' => 0]);
                }
            }

            // Người dùng tự dời ĐGTC Offline đã bị tự đẩy lùi → coi như đã xem lại (bỏ ⚠)
            app(OfflineSecondaryService::class)->clearPushed($allManualIds);

            // Dời / sửa ĐGSC phòng Online → ĐGTC đi cùng giờ (gồm lô dời theo chiến dịch: $idsArray đã ghi vào $syncedPrimaryIds).
            // Dời riêng ĐGTC thì không đụng. ĐGSC Offline dời trễ → ĐGTC Offline tự đẩy lùi.
            $secondaryWarnings = $this->syncOnlineSecondary(
                array_merge($allManualIds, $syncedPrimaryIds),
                is_array($request->reason) ? ($request->reason['reason'] ?? null) : $request->reason
            );

            // ĐGSC đổi giờ → In Bao Bì (11) dời theo, trước ĐGSC 1 → 7 ngày (user 28/12/2026)
            $printWarnings = app(PrintPackagingScheduler::class)->follow(
                session('user.production_code'),
                array_merge($allManualIds, $syncedPrimaryIds),
                $primaryBefore,
                'In Bao Bì dời theo ĐGSC'
            );
            DB::commit();

            // ✅ Auto-reset expected_date_change = 0 cho các plan_master không còn vi phạm KCS
            // Sau khi lưu lịch thành công, kiểm tra lại các lô bị ảnh hưởng:
            // Nếu MAX(stage_plan.end) của stage_code=7 đã đáp ứng (end <= expected_date - 5 ngày),
            // tự động reset cờ expected_date_change về 0 để lô không còn "treo" ở tab Đề Nghị.
            try {
                // Thu thập tất cả plan_master_id từ các stage_plan vừa được cập nhật
                $affectedStagePlanIds = [];
                foreach ($changes as $c) {
                    $parts = explode('-', $c['id']);
                    $type = $parts[1] ?? null;
                    // Chỉ quan tâm đến stage_code=7 (đóng gói) vì đó là stage quyết định KCS
                    if (!$type || strpos($type, 'cleaning') === false) {
                        $idsInChange = explode(',', $parts[0]);
                        foreach ($idsInChange as $sid) {
                            if (is_numeric(trim($sid))) {
                                $affectedStagePlanIds[] = (int) trim($sid);
                            }
                        }
                    }
                }

                if (!empty($affectedStagePlanIds)) {
                    // Lấy plan_master_id của các stage_plan bị ảnh hưởng và có stage_code = 7
                    $affectedPlanMasterIds = DB::table('stage_plan')
                        ->whereIn('id', $affectedStagePlanIds)
                        ->whereIn('stage_code', Stage::PACKAGING)
                        ->pluck('plan_master_id')
                        ->unique()
                        ->toArray();

                    if (!empty($affectedPlanMasterIds)) {
                        // Tìm các plan_master đang có cờ expected_date_change = 1
                        $proposedPlans = DB::table('plan_master')
                            ->whereIn('id', $affectedPlanMasterIds)
                            ->where('expected_date_change', 1)
                            ->select('id', 'expected_date')
                            ->get();

                        foreach ($proposedPlans as $pm) {
                            if (!$pm->expected_date) continue;

                            // Kiểm tra xem MAX(end) của stage_code=7 có còn vi phạm không
                            $maxEnd = DB::table('stage_plan')
                                ->where('plan_master_id', $pm->id)
                                ->whereIn('stage_code', Stage::PACKAGING) // ĐGSC + ĐGTC: lấy dòng đóng gói kết thúc muộn nhất
                                ->where('active', 1)
                                ->where('finished', 0)
                                ->whereNotNull('start')
                                ->max('end');

                            if (!$maxEnd) continue;

                            $kcsDeadline = Carbon::parse($pm->expected_date)->subDays(5)->startOfDay();
                            $endDate = Carbon::parse($maxEnd)->startOfDay();

                            // Nếu ngày kết thúc đã đáp ứng (không còn vi phạm) → reset cờ
                            if ($endDate->lte($kcsDeadline)) {
                                DB::table('plan_master')
                                    ->where('id', $pm->id)
                                    ->update(['expected_date_change' => 0]);

                                Log::info("[SchedualController] Auto-reset expected_date_change=0 for plan_master_id={$pm->id} (maxEnd={$maxEnd}, deadline={$kcsDeadline})");
                            }
                        }
                    }
                }
            } catch (\Exception $resetEx) {
                // Lỗi reset cờ không nên làm hỏng toàn bộ response
                Log::warning('[SchedualController] Auto-reset expected_date_change failed: ' . $resetEx->getMessage());
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        $production = session('user.production_code');

        // Nếu startDate = null → đây là batch trung gian (không phải batch cuối)
        // → bỏ qua việc load lại events (rất nặng) để tránh timeout
        if (!$request->startDate || !$request->endDate) {
            return response()->json([
                'status' => 'ok',
                'batch' => 'intermediate',
                'campaign_shift_batches' => $campaignShiftBatches,
                'campaign_shift_minutes' => $campaignShiftMinutes,
            'secondary_warnings' => $secondaryWarnings ?? [],
            'print_warnings' => $printWarnings ?? [],
            ]);
        }

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);
        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');
        $resources = $this->getResources($production, $request->startDate, $request->endDate);

        return response()->json([
            'events' => $events,
            'resources' => $resources,
            'sumBatchByStage' => $sumBatchByStage,
            'campaign_shift_batches' => $campaignShiftBatches,
            'campaign_shift_minutes' => $campaignShiftMinutes,
            'secondary_warnings' => $secondaryWarnings ?? [],
            'print_warnings' => $printWarnings ?? [],
        ]);
    }

    public function updateClearning(Request $request)
    {

        $changes = $request->input('changes', []);

        if (ScopedScheduler::active()
            && (ScopedScheduler::hasForeignRoom(collect($changes)->pluck('resourceId')) || ScopedScheduler::blocks(collect($changes)->pluck('id')))) {
            return ScopedScheduler::deny();
        }

        try {

            foreach ($changes as $change) {

                // Tách id: "102-main" -> 102
                $idParts = explode('-', $change['id']);

                $realId = $idParts[0] ?? null;

                if (! $realId) {

                    continue;
                    // bỏ qua nếu id không hợp lệ
                }

                // Nếu là sự kiện vệ sinh (title chứa "VS-")

                DB::table('stage_plan')
                    ->where('id', $realId)
                    ->update([
                        'start_clearning' => $change['start'],
                        'end_clearning' => $change['end'],
                        'resourceId' => $change['resourceId'],
                        'schedualed_by' => session('user')['fullName'],
                        'schedualed_at' => now(),
                    ]);
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        $production = session('user.production_code');

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

        $plan_waiting = $this->getPlanWaiting($production);

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        return response()->json([
            'events' => $events,
            'plan' => $plan_waiting,
            'sumBatchByStage' => $sumBatchByStage,
        ]);
    }

    /**
     * Xóa lịch không đụng tới lịch đang thực thi (đã Nhận phòng ở trang Thực Thi Sản Xuất: có actual_start) hay đã hoàn thành
     * (finished = 1): mất resourceId thì phòng hiện Sẵn sàng dù lô còn trong phòng, lô quay lại lịch chờ sắp. Trả câu thông báo
     * các lịch được giữ nguyên trong $ids (null nếu không có). Lịch bảo trì (stage 8) không bao giờ bị xóa ở deActiveAll nên bỏ qua.
     */
    private function keptOnDelete($ids, bool $withMaintenance = false): ?string
    {
        $rows = DB::table('stage_plan')
            ->whereIn('id', collect($ids)->all())
            ->when(!$withMaintenance, fn($q) => $q->where('stage_code', '!=', 8))
            ->where(fn($q) => $q->whereNotNull('actual_start')->orWhere('finished', 1))
            ->get(['id', 'finished']);

        $running = $rows->filter(fn($r) => (int) $r->finished === 0)->pluck('id')->all();
        $done = $rows->count() - count($running);

        $msg = [];
        if ($running) {
            $msg[] = 'Giữ nguyên ' . count($running) . ' lịch đang thực thi (đã Nhận phòng): '
                . app(RoomOccupancyService::class)->planDetails($running)->pluck('label')->implode('; ');
        }
        if ($done) {
            $msg[] = 'Giữ nguyên ' . $done . ' lịch đã hoàn thành';
        }

        return $msg ? implode('. ', $msg) : null;
    }

    /**
     * Phạm vi xoá lan tỏa từ lịch $plan (cùng lô): chính nó + mọi công đoạn sau. Công đoạn tách nhiều lần (PC, THT -
     * WeighSplit), song song hay nối tiếp đều như nhau (user 10/12/2026): xoá lần k thì xoá cả các lần sau nó
     * (xoá PC1 → xoá PC2, xoá THT1 → xoá THT2), giữ các lần trước (xoá PC2 → giữ PC1).
     * In Bao Bì (11) không nằm trong phạm vi này: dùng chung cho cả nhóm chia lô nên chỉ xoá khi mọi ĐGSC của nhóm hết lịch
     * (PrintPackagingScheduler::clearOrphans, gọi sau khi xoá).
     */
    private function deleteCascadeScope(object $plan): \Closure
    {
        $stage = (int) $plan->stage_code;

        return function ($q) use ($plan, $stage) {
            $q->where(fn($later) => $later->where('stage_code', '>', $stage)->where('stage_code', '!=', Stage::PRINT_PACKAGING))
                ->orWhere(function ($same) use ($plan, $stage) {
                    $same->where('stage_code', $stage);
                    if (WeighSplit::isSplitStage($stage)) {
                        $same->where('weigh_index', '>=', max(1, (int) ($plan->weigh_index ?? 1)));
                    }
                });
        };
    }

    public function deActive(Request $request)
    {

        $items = collect($request->input('ids'));
        $targetIds = collect();

        if (ScopedScheduler::blocks($items->pluck('id'))) {
            return ScopedScheduler::deny();
        }

        try {

            foreach ($items as $item) {

                $rowId = explode('-', $item['id'])[0];
                // lấy id trước dấu -
                $stageCode = $item['stage_code'];

                // stage_code do client gửi: người sắp lịch giới hạn phạm vi luôn đi nhánh chỉ xóa đúng id (id đã kiểm tra ở trên),
                // không bao giờ xóa lan tỏa sang công đoạn sau
                if ($stageCode <= 2 || $stageCode >= 8 || ScopedScheduler::active()) {

                    // chỉ cóa cân k xóa các công đoạn khác
                    $targetIds = $targetIds->merge(explode(',', $rowId));

                    DB::table('stage_plan')
                        ->whereIn('id', explode(',', $rowId))
                        ->where('finished', 0)
                        ->whereNull('actual_start') // lịch đang thực thi (đã Nhận phòng) giữ nguyên
                        ->update([
                            'start' => null,
                            'end' => null,
                            'start_clearning' => null,
                            'end_clearning' => null,
                            'resourceId' => null,
                            // Sự Kiện Khác chỉ có tên ở cột title: giữ lại khi trả về danh sách chờ
                            'title' => DB::raw('CASE WHEN stage_code = 9 THEN title ELSE NULL END'),
                            'title_clearning' => null,
                            'accept_quarantine' => 0,
                            'schedualed' => 0,
                            'AHU_group' => 0,
                            'blister_mold_id' => null,
                            'schedualed_by' => session('user')['fullName'],
                            'schedualed_at' => now(),
                            'submit' => 0,
                            // Xoá lịch cũng là một thay đổi: gỡ xác nhận của Lead
                            'comfirm_of_lead' => 0,
                            'comfirm_of_lead_by' => null,
                            'comfirm_of_lead_at' => null,
                            'receive_packaging_date' => DB::raw("CASE WHEN received = 0 THEN NULL ELSE receive_packaging_date END"),
                            'receive_second_packaging_date' => DB::raw("CASE WHEN received_second_packaging = 0 THEN NULL ELSE receive_second_packaging_date END"),
                        ]);
                } else {

                    $plan = DB::table('stage_plan')->where('id', $rowId)->first();

                    $targetIds = $targetIds->merge(DB::table('stage_plan')
                        ->where('plan_master_id', $plan->plan_master_id)
                        ->where($this->deleteCascadeScope($plan))
                        ->where('stage_code', '!=', 8)
                        ->pluck('id'));

                    DB::table('stage_plan')
                        ->where('finished', 0)
                        ->whereNull('actual_start') // lịch đang thực thi (đã Nhận phòng) giữ nguyên, kể cả công đoạn sau bị xóa lan tỏa
                        ->where('plan_master_id', $plan->plan_master_id)
                        ->where($this->deleteCascadeScope($plan))
                        ->where('stage_code', '!=', 8) // CHẶN: không xóa lan tỏa tới bảo trì
                        ->update([
                            'start' => null,
                            'end' => null,
                            'start_clearning' => null,
                            'end_clearning' => null,
                            'resourceId' => null,
                            'title' => null,
                            'title_clearning' => null,
                            'accept_quarantine' => 0,
                            'schedualed' => 0,
                            'blister_mold_id' => null,
                            'schedualed_by' => session('user')['fullName'],
                            'schedualed_at' => now(),
                            'submit' => 0,
                            // Xoá lịch cũng là một thay đổi: gỡ xác nhận của Lead
                            'comfirm_of_lead' => 0,
                            'comfirm_of_lead_by' => null,
                            'comfirm_of_lead_at' => null,
                            'receive_packaging_date' => DB::raw("CASE WHEN received = 0 THEN NULL ELSE receive_packaging_date END"),
                            'receive_second_packaging_date' => DB::raw("CASE WHEN received_second_packaging = 0 THEN NULL ELSE receive_second_packaging_date END"),
                        ]);

                    app(PrintPackagingScheduler::class)->clearOrphans([$plan->plan_master_id]);
                }
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }

        $production = session('user.production_code');

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

        $plan_waiting = $this->getPlanWaiting($production);

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        $resources = $this->getResources($production, $request->startDate, $request->endDate);

        return response()->json([
            'events' => $events,
            'plan' => $plan_waiting,
            'resources' => $resources,
            'sumBatchByStage' => $sumBatchByStage,
            'kept_message' => $this->keptOnDelete($targetIds->unique(), true),
        ]);
    }

    public function deActiveAll(Request $request)
    {

        $production = session('user.production_code');

        try {

            if ($request->mode == 'step') {

                if ($request->selectedStep == 'CNL') {

                    $ids = DB::table('stage_plan')
                        ->where('deparment_code', $production)
                        ->whereNotNull('start')
                        ->where('start', '>=', $request->start_date)
                        ->where('active', 1)
                        ->where('finished', 0)
                        ->where('stage_code', '<=', 2)
                        ->pluck('id');
                } else {

                    $Step = ['PC' => 3,  'THT' => 4,  'ĐH' => 5,  'BP' => 6,  'ĐG' => 7];

                    $stage_code = $Step[$request->selectedStep];

                    $ids = DB::table('stage_plan')
                        ->where('deparment_code', $production)
                        ->whereNotNull('start')
                        ->where('start', '>=', $request->start_date)
                        ->where('active', 1)
                        ->where('finished', 0)
                        ->where('stage_code', '>=', $stage_code)
                        ->pluck('id');
                }
            } elseif ($request->mode == 'resource') {

                $stage_code = DB::table('room')->where('id', $request->resourceId)->value('stage_code');

                if ($stage_code >= 3) {

                    // Mỗi lô: xoá từ lịch SỚM NHẤT của lô trong phòng này trở đi (deleteCascadeScope). Phòng dùng chung PC / THT
                    // (11/12/2026: THT2 cán ép ở phòng PC S1): xoá S1 chỉ xoá THT2 → THT3 → công đoạn sau, giữ PC và THT1;
                    // lô PC thường ở phòng PC vẫn như cũ (từ PC trở đi).
                    $inRoom = DB::table('stage_plan')
                        ->where('resourceId', '=', $request->resourceId)
                        ->where('deparment_code', $production)
                        ->whereNotNull('start')
                        ->where('start', '>=', $request->start_date)
                        ->where('active', 1)
                        ->where('finished', 0)
                        ->get(['plan_master_id', 'stage_code', 'weigh_index']);

                    $ids = collect();
                    foreach ($inRoom->groupBy('plan_master_id') as $pmId => $rowsInRoom) {
                        $first = $rowsInRoom->sortBy(fn($r) => (int) $r->stage_code * 100 + max(1, (int) ($r->weigh_index ?? 1)))->first();
                        $ids = $ids->merge(DB::table('stage_plan')
                            ->where('plan_master_id', $pmId)
                            ->where($this->deleteCascadeScope($first))
                            ->pluck('id'));
                    }
                } else {

                    $ids = DB::table('stage_plan')
                        ->where('resourceId', '=', $request->resourceId)
                        ->where('deparment_code', $production)
                        ->whereNotNull('start')
                        ->where('start', '>=', $request->start_date)
                        ->where('active', 1)
                        ->where('finished', 0)
                        ->pluck('id');
                }
            }

            if ($ids->isEmpty()) {

                $production = session('user.production_code');

                $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

                $plan_waiting = $this->getPlanWaiting($production);

                $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

                $resources = $this->getResources($production, $request->startDate, $request->endDate);

                return response()->json([
                    'events' => $events,
                    'plan' => $plan_waiting,
                    'resources' => $resources,
                    'sumBatchByStage' => $sumBatchByStage,
                ]);
            }

            if ($ids->isNotEmpty()) {

                // Lấy danh sách campaign_code + stage_code của các dòng bị xoá. Bỏ lô không thuộc chiến dịch:
                // where('campaign_code', null) thành IS NULL, gom nhầm mọi lô lẻ cùng công đoạn có lịch trước start_date
                $deletedRows = DB::table('stage_plan')
                    ->where('deparment_code', $production)
                    ->whereIn('id', $ids)
                    ->whereNotNull('campaign_code')
                    ->where('campaign_code', '!=', '')
                    ->select('campaign_code', 'stage_code')
                    ->distinct()
                    ->get();

                // Lấy thêm các id khác cùng campaign_code & stage_code, start < start_date
                // (không có cặp nào thì bỏ qua: nhóm orWhere rỗng bị Laravel bỏ đi, sẽ lấy mọi lịch trước start_date)
                if ($deletedRows->isNotEmpty()) {
                    $relatedIds = DB::table('stage_plan')
                        ->where('deparment_code', $production)
                        ->where(function ($query) use ($deletedRows) {

                            foreach ($deletedRows as $row) {

                                $query->orWhere(function ($q) use ($row) {

                                    $q->where('campaign_code', $row->campaign_code)
                                        ->where('stage_code', $row->stage_code);
                                });
                            }
                        })
                        ->where('start', '<', $request->start_date)
                        ->pluck('id');

                    // Gộp danh sách id lại
                    $ids = $ids->merge($relatedIds)->unique();
                }
            }

            // Lịch đang thực thi (đã Nhận phòng) và lịch đã hoàn thành giữ nguyên — kể cả khi bị gộp theo chiến dịch
            // hay theo công đoạn sau của lô (2 bước đó không lọc finished)
            $keptMessage = $this->keptOnDelete($ids);

            DB::table('stage_plan')
                ->whereIn('id', $ids)
                ->where('stage_code', '!=', 8) // CHẶN: không xóa trắng công đoạn bảo trì
                ->where('finished', 0)
                ->whereNull('actual_start')
                ->update([
                    'start' => null,
                    'end' => null,
                    'start_clearning' => null,
                    'end_clearning' => null,
                    'resourceId' => null,
                    'title_clearning' => null,
                    'accept_quarantine' => 0,
                    'schedualed' => 0,
                    'AHU_group' => 0,
                    'blister_mold_id' => null,
                    'schedualed_by' => session('user')['fullName'],
                    'schedualed_at' => now(),
                    'submit' => 0,
                    // Xoá lịch cũng là một thay đổi: gỡ xác nhận của Lead
                    'comfirm_of_lead' => 0,
                    'comfirm_of_lead_by' => null,
                    'comfirm_of_lead_at' => null,
                ]);

            // In Bao Bì (11) đứng trước ĐGSC nên có thể nằm trước ngày bắt đầu xoá: ĐGSC hết lịch thì xoá theo
            foreach ($ids->chunk(1000) as $chunk) {
                app(PrintPackagingScheduler::class)->clearOrphans(DB::table('stage_plan')->whereIn('id', $chunk)
                    ->where('stage_code', Stage::PRIMARY_PACKAGING)->pluck('plan_master_id')->all());
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }

        $production = session('user.production_code');

        $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

        $plan_waiting = $this->getPlanWaiting($production);

        $sumBatchByStage = $this->yield($request->startDate, $request->endDate, 'stage_code');

        return response()->json([
            'events' => $events,
            'plan' => $plan_waiting,
            'sumBatchByStage' => $sumBatchByStage,
            'kept_message' => $keptMessage,
        ]);
    }

    public function finished(Request $request)
    {

        $ids = $request->id;

        try {

            if (isset($request->temp)) {

                foreach ($ids as $id) {

                    DB::table('stage_plan')
                        ->where('plan_master_id', $id)
                        ->where('stage_code', '<=', $request->stage_code)
                        ->update([
                            'finished' => 1,
                        ]);
                }
            } else {

                DB::table('stage_plan')
                    ->where('id', $ids)
                    ->update([
                        'quarantine_room_code' => $request->room,
                        'yields' => $request->input('yields'),
                        'finished' => 1,
                    ]);
            }

            // Cập nhật trạng thái Validation Tracking nếu đủ số lô
            $plan_master_ids = [];
            if (isset($request->temp)) {
                $plan_master_ids = is_array($ids) ? $ids : [$ids];
            } else {
                $plan_master_ids = DB::table('stage_plan')->whereIn('id', is_array($ids) ? $ids : [$ids])->pluck('plan_master_id')->unique()->toArray();
            }

            if (!empty($plan_master_ids)) {
                $vtpms = \App\Models\ValidationTrackingPlanMaster::whereIn('plan_master_id', $plan_master_ids)
                    ->where('active', 1)
                    ->get();
                foreach ($vtpms as $vtpm) {
                    $vt_ics = \App\Models\ValidationTrackingIntermediateCategory::where('validation_tracking_id', $vtpm->validation_tracking_id)->get();
                    foreach ($vt_ics as $vt_ic) {
                        if ($vt_ic->num_of_finished_batch >= $vt_ic->num_of_tracking_batch) {
                            $allFinished = !\App\Models\ValidationTrackingIntermediateCategory::where('validation_tracking_id', $vt_ic->validation_tracking_id)
                                ->where('active', 1)
                                ->whereColumn('num_of_finished_batch', '<', 'num_of_tracking_batch')
                                ->exists();

                            if ($allFinished) {
                                \App\Models\ValidationTracking::where('id', $vt_ic->validation_tracking_id)
                                    ->update(['status' => 'Hoàn thành']);
                            }
                        }
                    }
                }
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }

        $production = session('user.production_code');

        if (isset($request->temp)) {

            $plan_waiting = $this->getPlanWaiting($production);

            return response()->json([
                'plan_waiting' => $plan_waiting,
            ]);
        } else {

            $events = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);

            return response()->json([
                'events' => $events,
            ]);
        }
    }

    /**
     * Nhật ký tịnh tuyến theo xác nhận hoàn thành của một (hoặc nhiều) lô.
     * Trả cả các lần lô bị dịch (stage_plan_id) lẫn các lần lô là nguyên nhân (source_stage_plan_id).
     */
    public function rerouteLog(Request $request)
    {
        // Tính năng thử nghiệm: chỉ user được phép mới xem được lịch sử tịnh tuyến
        if (! ScheduleRerouteService::canUse()) {
            return response()->json(['message' => 'Bạn không có quyền xem lịch sử tịnh tuyến'], 403);
        }

        $ids = collect(is_array($request->ids) ? $request->ids : explode(',', (string) $request->ids))
            ->map(fn($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Server chưa chạy migration của tính năng thử nghiệm thì coi như chưa có nhật ký
        if (empty($ids) || ! \Illuminate\Support\Facades\Schema::hasTable('stage_plan_reroute_log')) {
            return response()->json(['logs' => []]);
        }

        $logs = DB::table('stage_plan_reroute_log as l')
            ->leftJoin('stage_plan as sp', 'sp.id', '=', 'l.stage_plan_id')
            ->leftJoin('room as r', 'r.id', '=', 'sp.resourceId')
            ->where(function ($q) use ($ids) {
                $q->whereIn('l.stage_plan_id', $ids)
                    ->orWhereIn('l.source_stage_plan_id', $ids);
            })
            ->orderByDesc('l.created_at')
            ->orderBy('l.old_start')
            ->limit(500)
            ->select(
                'l.*',
                'sp.title as target_title',
                'r.code as room_code'
            )
            ->get();

        return response()->json(['logs' => $logs, 'can_undo' => ScheduleRerouteService::canUse()]);
    }

    /**
     * Hoàn tác một lần tịnh tuyến (theo run_code).
     */
    public function rerouteUndo(Request $request)
    {
        if (! ScheduleRerouteService::canUse()) {
            return response()->json(['message' => 'Bạn không có quyền hoàn tác tịnh tuyến'], 403);
        }

        $runCode = (string) $request->run_code;

        if ($runCode === '') {
            return response()->json(['message' => 'Thiếu mã lần tịnh tuyến'], 422);
        }

        try {
            $result = app(ScheduleRerouteService::class)->undo($runCode);
        } catch (\App\Services\RerouteBusyException $e) {
            return response()->json(['message' => $e->getMessage()], 423);
        } catch (\Throwable $e) {
            Log::error('[Reroute] Hoàn tác thất bại', ['run_code' => $runCode, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Lỗi hệ thống khi hoàn tác'], 500);
        }

        return response()->json($result);
    }

    public function updateOrder(Request $request)
    {

        $data = $request->input('updateOrderData');
        // lấy đúng mảng
        $column_order = 'order_by';

        if ($request->isShowLine) {

            $column_order = 'order_by_line';
        }

        $cases = [];

        $codes = [];

        foreach ($data as $item) {

            $code = $item['code'];
            // vì $item bây giờ là array thực sự
            $orderBy = $item['order_by'];

            $cases[$code] = $orderBy;
            // dùng cho CASE WHEN
            $codes[] = $code;
            // dùng cho WHERE IN
        }

        $updateQuery = "UPDATE stage_plan SET $column_order = CASE code ";

        foreach ($cases as $code => $orderBy) {

            $updateQuery .= "WHEN '{$code}' THEN {$orderBy} ";
        }

        $updateQuery .= "END WHERE code IN ('" . implode("','", $codes) . "')";

        DB::statement($updateQuery);

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code'), $request->isShowLine),
        ]);
    }

    public function createManualCampain(Request $request)
    {

        $datas = $request->input('data');

        $modeCreate = true;

        $firstCode = null;

        try {

            if ($datas && count($datas) > 0) {

                foreach ($datas as $data) {

                    if ($data['campaign_code'] !== null) {

                        $modeCreate = false;

                        $firstCode = $data['campaign_code'];

                        break;
                    }
                }

                if ($modeCreate === true && count($datas) > 1) {

                    $firstCode = $datas[0]['predecessor_code'];

                    if ($firstCode === null) {

                        $firstCode = '0_' . $datas[0]['code'];
                    }

                    $ids = collect($datas)->pluck('id')->toArray();

                    DB::table('stage_plan')
                        ->whereIn('id', $ids)
                        ->update([
                            'campaign_code' => $firstCode,
                        ]);
                } else {

                    DB::table('stage_plan')
                        ->where('campaign_code', $firstCode)
                        ->update([
                            'campaign_code' => null,
                        ]);
                }
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    public function clearningValidation(Request $request)
    {

        $ids = $request->ids;

        if (is_array($ids)) {

            $ids = array_values($ids);
        }

        if (empty($ids)) {

            return response()->json(['error' => 'No id provided'], 400);
        }

        try {

            DB::table('stage_plan')
                ->whereIn('id', $ids)
                ->update([
                    'clearning_validation' => DB::raw('NOT clearning_validation'),
                ]);
        } catch (\Exception  $e) {

            Log::error('Lỗi toggle clearning_validation', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        $events = $this->getEvents(session('user.production_code'), $request->startDate, $request->endDate, true, $this->theory);

        return response()->json([
            'events' => $events,

        ]);
    }

    public function cleaninglevelchange(Request $request)
    {

        $ids = $request->ids;

        if (is_array($ids)) {

            $ids = array_values($ids);
        }

        if (empty($ids)) {

            return response()->json(['error' => 'No id provided'], 400);
        }

        try {

            $clearning_type = $request->clearning_type;

            $this->loadOffDate('asc');

            foreach ($ids as $id) {

                // 1. Lấy thông tin hiện tại của stage_plan để xác định process_code và thời gian bắt đầu vệ sinh
                $plan = DB::table('stage_plan as sp')
                    ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
                    ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                    ->where('sp.id', $id)
                    ->select(
                        'sp.id',
                        'sp.stage_code',
                        'sp.weigh_index',
                        'sp.resourceId',
                        'sp.end',  // Thời gian kết thúc sản xuất = Bắt đầu vệ sinh
                        'fpc.intermediate_code',
                        'fpc.finished_product_code'
                    )
                    ->first();

                if (! $plan) {
                    continue;
                }

                // 2. Với các stage_code >= 8 (bảo trì hoặc khác), chỉ cập nhật title
                if ($plan->stage_code > 7 && ! Stage::isPrintPackaging($plan->stage_code)) {

                    DB::table('stage_plan')->where('id', $id)->update(['title_clearning' => $clearning_type]);

                    continue;
                }

                // 3. Tra cứu quota (khớp chính xác, xem findQuota)
                $quota = $this->findQuota(
                    $plan->intermediate_code,
                    $plan->finished_product_code,
                    $plan->resourceId,
                    $plan->stage_code,
                    $plan->weigh_index
                );

                if ($quota) {

                    $duration = ($clearning_type === 'VS-I') ? (float) $quota->C1_time_minutes : (float) $quota->C2_time_minutes;

                    // 4. Cập nhật start_clearning (bằng thời gian kết thúc sản xuất) và end_clearning
                    $start_clearning = Carbon::parse($plan->end);

                    $new_end_clearning = $this->addWorkingMinutes($start_clearning->copy(), $duration, $plan->resourceId, $this->work_sunday);

                    DB::table('stage_plan')
                        ->where('id', $id)
                        ->update([
                            'title_clearning' => $clearning_type,
                            'start_clearning' => $start_clearning,
                            'end_clearning' => $new_end_clearning,
                        ]);
                } else {

                    // Nếu không tìm thấy quota, chỉ cập nhật tên cấp vệ sinh
                    DB::table('stage_plan')->where('id', $id)->update(['title_clearning' => $clearning_type]);
                }
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi toggle title_clearning', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        $events = $this->getEvents(session('user.production_code'), $request->startDate, $request->endDate, true, $this->theory);

        return response()->json([
            'events' => $events,

        ]);
    }

    public function createManualCampainStage(Request $request)
    {

        $datas = $request->input('data');

        $campaign_code = $datas[0]['predecessor_code'] ?? null;

        if (count($datas) <= 1) {

            return response()->json([]);
        }

        try {

            $plan_master_ids = collect($datas)->pluck('plan_master_id')->unique();

            DB::table('stage_plan')
                ->whereIn('plan_master_id', $plan_master_ids)
                ->update([
                    'campaign_code' => $campaign_code,
                ]);
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    public function createAutoCampain(Request $request)
    {

        $mode_date = 'expected_date';

        $mode_order_by = 'order_by';

        if ($request->mode == 'response') {

            $mode_date = 'responsed_date';

            $mode_order_by = 'order_by_line';
        }

        DB::beginTransaction();

        try {

            // ====================================================
            // 1. Reset campaign_code cho các plan chưa chạy
            // ====================================================
            DB::table('stage_plan')
                ->where('finished', 0)
                ->whereNull('start')
                ->where('active', 1)
                ->update(['campaign_code' => null]);

            // ====================================================
            // 2. Load toàn bộ dữ liệu 1 lần
            // ====================================================
            $stage_plans = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.stage_code',
                    'sp.plan_master_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'plan_master.expected_date',
                    'plan_master.responsed_date',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'finished_product_category.intermediate_code',
                    'finished_product_category.finished_product_code'
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
                ->leftJoin('finished_product_category', 'sp.product_caterogy_id', '=', 'finished_product_category.id')
                ->where('sp.finished', 0)
                ->whereNull('sp.start')
                ->where('sp.active', 1)
                ->orderBy("sp.$mode_order_by", 'asc')
                ->get();

            // ====================================================
            // 3. Theo dõi plan_master_id đã được gán campaign
            // ====================================================
            $processedPlanMasters = collect();

            // ====================================================
            // 4. loop qua các stage
            // ====================================================
            foreach (Stage::PRODUCTION as $i) {

                $product_code = ($i <= 6) ? 'intermediate_code' : 'finished_product_code';

                // ------------------------------------------------
                // 4.1. Lấy stage hiện tại + CHƯA xử lý
                // ------------------------------------------------
                $stage_plans_stage = $stage_plans
                    ->where('stage_code', $i)
                    ->whereNotIn('plan_master_id', $processedPlanMasters);

                if ($stage_plans_stage->isEmpty()) {

                    continue;
                }

                // ------------------------------------------------
                // 4.2. Filter code_val an toàn
                // ------------------------------------------------
                $stage_plans_stage = $stage_plans_stage->filter(function ($item) {

                    if ($item->code_val === null) {

                        return true;
                    }

                    $parts = explode('_', $item->code_val);

                    return isset($parts[1]) && (int) $parts[1] > 1;
                });

                if ($stage_plans_stage->isEmpty()) {

                    continue;
                }

                // ------------------------------------------------
                // 4.3. Group dữ liệu
                // ------------------------------------------------
                $groups = $stage_plans_stage
                    ->groupBy(function ($item) use ($product_code, $mode_date) {

                        // / đanh dấu nếu muốn tách lô thẩm định 2 và 3
                        // if ($item->code_val === null || explode('_', $item->code_val)[0] > 1) {
                        //         $cvflag = 'null';
                        // } else {
                        //         $cvflag = 1; //explode('_', $item->code_val)[0];
                        // }

                        return $item->$mode_date . '|' . $item->$product_code;
                        // . '|' . $cvFlag;
                    })
                    ->filter(fn($group) => $group->count() > 1);

                if ($groups->isEmpty()) {

                    continue;
                }

                // ------------------------------------------------
                // 4.4. Tạo campaign
                // ------------------------------------------------
                $updates = [];

                foreach ($groups as $groupKey => $items) {

                    [,  $code] = explode('|', $groupKey);

                    $quota = DB::table('quota')
                        ->where($product_code, $code)
                        ->where('stage_code', $i)
                        ->first();

                    $maxBatch = $quota->maxofbatch_campaign ?? 0;

                    if ($maxBatch <= 1) {

                        continue;
                    }

                    $items = $items->values();

                    $countInBatch = 0;

                    $campaignCode = $items[0]->predecessor_code ?? ('0_' . $items[0]->code);

                    foreach ($items as $item) {

                        if ($countInBatch >= $maxBatch) {

                            $campaignCode = $item->predecessor_code ?? ('0_' . $item->code);

                            $countInBatch = 0;
                        }

                        $updates[] = [
                            'plan_master_id' => $item->plan_master_id,
                            'campaign_code' => $campaignCode,
                        ];

                        $countInBatch++;
                    }
                }

                // ------------------------------------------------
                // 4.5. update db + đánh dấu đã xử lý
                // ------------------------------------------------
                if (! empty($updates)) {

                    $plan_master_ids = collect($updates)->pluck('plan_master_id')->unique()->implode(',');

                    $caseSql = 'CASE plan_master_id ';

                    foreach ($updates as $row) {

                        $caseSql .= "WHEN {$row['plan_master_id']} THEN '{$row['campaign_code']}' ";
                    }

                    $caseSql .= 'END';

                    DB::update("
                                        UPDATE stage_plan
                                        SET campaign_code = $caseSql
                                        WHERE plan_master_id IN ($plan_master_ids)
                                ");

                    // đánh dấu đã xử lý
                    $processedPlanMasters = $processedPlanMasters
                        ->merge(collect($updates)->pluck('plan_master_id'))
                        ->unique();
                }
            }

            DB::commit();

            return response()->json([
                'plan' => $this->getPlanWaiting(session('user.production_code')),
            ]);
        } catch (\Exception  $e) {

            DB::rollBack();

            Log::error('Lỗi createAutoCampain', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }
    }

    public function DeleteAutoCampain(Request $request)
    {

        $plan_master_ids = collect($request->data)->pluck('plan_master_id')->unique();

        DB::table('stage_plan')
            ->where('finished', 0)
            ->where('start', null)
            ->where('active', 1)
            ->whereIn('plan_master_id', $plan_master_ids)
            ->update(['campaign_code' => null]);

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    /** Tên Sự Kiện Khác trên Gantt = "<tên>-<số lô>"; thả lại sau khi xóa lịch thì không nối lặp số lô */
    private function orderPlanTitle(?string $title, ?string $batch): string
    {
        $title = trim((string) $title);
        $batch = trim((string) $batch);

        if ($batch === '') {
            return $title;
        }

        while (str_ends_with($title, '-' . $batch)) {
            $title = substr($title, 0, -strlen('-' . $batch));
        }

        return $title . '-' . $batch;
    }

    public function createOrderPlan(Request $request)
    {
        // Weighing Scheduler / Offline SP Scheduler: chỉ tạo sự kiện trong phân xưởng của mình
        if (ScopedScheduler::active() && ! ScopedScheduler::inOwnDepartment()) {
            return ScopedScheduler::deny('Chỉ được tạo Sự Kiện Khác ở phân xưởng của mình');
        }

        $title = trim((string) $request->title);
        $number_of_batch = max(1, (int) ($request->number_of_batch ?? 1));

        if ($title === '') {
            return response()->json(['message' => 'Tên sự kiện không được để trống'], 422);
        }

        try {

            DB::transaction(function () use ($request, $title, $number_of_batch) {

                $planMasterId = DB::table('plan_master')->insertGetId([
                    'plan_list_id' => 0,
                    'product_caterogy_id' => 0,
                    'level' => 4,
                    'batch' => trim((string) $request->batch) ?: 'NA',
                    'expected_date' => '2025-01-01',
                    'is_val' => false,
                    'only_parkaging' => false,
                    'percent_parkaging' => 1,
                    'note' => $request->note ?? 'NA',
                    'deparment_code' => session('user.production_code'),
                    'created_at' => now(),
                    'prepared_by' => session('user')['fullName'],
                ]);

                for ($i = 1; $i <= $number_of_batch; $i++) {

                    // Insert stage_plan và gán plan_master_id
                    DB::table('stage_plan')->insert([
                        'plan_list_id' => 0,
                        'product_caterogy_id' => 0,
                        'plan_master_id' => $planMasterId,
                        'schedualed' => 0,
                        'finished' => 0,
                        'active' => 1,
                        'stage_code' => 9,
                        'deparment_code' => session('user.production_code'),
                        'title' => $title,
                        'yields' => $request->checkedClearning ? 0 : -1,
                        'created_by' => session('user')['fullName'],
                        'created_date' => now(),
                    ]);
                }
            });
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    public function DeActiveOrderPlan(Request $request)
    {
        $weighing = ScopedScheduler::active(); // Weighing Scheduler / Offline SP Scheduler

        if ($weighing && ! ScopedScheduler::inOwnDepartment()) {
            return ScopedScheduler::deny('Chỉ được xoá Sự Kiện Khác ở phân xưởng của mình');
        }

        // lấy ra danh sách id
        $ids = collect($request->all())->pluck('id')->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return response()->json(['message' => 'Chọn sự kiện cần xoá'], 422);
        }

        // Chỉ xoá Sự Kiện Khác còn trong danh sách chờ; Weighing / Offline SP Scheduler chỉ xoá sự kiện do chính mình tạo
        $deletable = fn() => DB::table('stage_plan')
            ->whereIn('id', $ids)
            ->where('stage_code', WeighingScheduler::EVENT_STAGE)
            ->where('deparment_code', session('user.production_code'))
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNull('start')
            ->whereNull('actual_start')
            ->when($weighing, fn($q) => $q->where('created_by', session('user')['fullName']));

        if ($deletable()->count() !== $ids->count()) {
            return response()->json(['message' => $weighing
                ? 'Chỉ xoá được Sự Kiện Khác chưa xếp lịch và do chính bạn tạo'
                : 'Chỉ xoá được Sự Kiện Khác chưa xếp lịch của phân xưởng đang xem'], $weighing ? 403 : 422);
        }

        try {

            $deletable()
                ->update([
                    'active' => 0,
                    'finished_by' => session('user')['fullName'] ?? 'System',
                    'finished_date' => now(),
                ]);
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Lỗi hệ thống'], 500);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    public function groupGranulationAndBlending(Request $request)
    {
        $ids = $request->ids;
        if (empty($ids)) {
            return response()->json(['message' => 'Vui lòng chọn ít nhất một lô sản phẩm.'], 400);
        }

        $merged = 0;
        $skipped = []; // lô bị bỏ qua vì không có đủ cả PC (3) và THT (4)

        DB::beginTransaction();
        try {
            foreach ($ids as $id) {
                // Lấy thông tin công đoạn đang được chọn để gộp (3 hoặc 4)
                $currentStage = DB::table('stage_plan')->where('id', $id)->first();
                if (! $currentStage || ! in_array((int) $currentStage->stage_code, [3, 4], true)) {
                    continue;
                }

                $pmId = $currentStage->plan_master_id;

                // Chỉ gộp khi plan_master còn đủ cả 2 công đoạn PC (3) và THT (4) đang active.
                // Thiếu 1 trong 2 (kể cả đã gộp trước đó) thì bỏ qua plan_master này.
                $activeStages = DB::table('stage_plan')
                    ->where('plan_master_id', $pmId)
                    ->where('active', 1)
                    ->whereIn('stage_code', [3, 4])
                    ->distinct()
                    ->pluck('stage_code')
                    ->map(fn($c) => (int) $c)
                    ->all();

                if (! in_array(3, $activeStages, true) || ! in_array(4, $activeStages, true)) {
                    $skipped[] = DB::table('plan_master')->where('id', $pmId)->value('batch') ?? $pmId;
                    continue;
                }
                $currentCode = $currentStage->code;
                $preCode = $currentStage->predecessor_code;
                $nextCode = $currentStage->nextcessor_code;

                // 1. Vô hiệu hóa công đoạn hiện tại
                DB::table('stage_plan')
                    ->where('id', $id)
                    ->update(['active' => 0]);

                // 2. Cập nhật mắt xích phía trước trỏ thẳng tới công đoạn phía sau
                if ($preCode) {
                    DB::table('stage_plan')
                        ->where('plan_master_id', $pmId)
                        ->where('code', $preCode)
                        ->update(['nextcessor_code' => $nextCode]);
                }

                // 3. Cập nhật mắt xích phía sau trỏ ngược lại công đoạn phía trước
                if ($nextCode) {
                    DB::table('stage_plan')
                        ->where('plan_master_id', $pmId)
                        ->where('code', $nextCode)
                        ->update(['predecessor_code' => $preCode]);
                }

                $merged++;
            }
            DB::commit();
        } catch (\Exception  $e) {
            DB::rollBack();

            return response()->json(['message' => 'Lỗi khi xử lý gộp công đoạn: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
            'merged' => $merged,
            'skipped' => array_values(array_unique($skipped)),
        ]);
    }

    public function Sorted(Request $request)
    {

        if ($request->sortType === 'response') {

            if (
                $request->filled('plan_master_ids') &&
                is_array($request->plan_master_ids) &&
                count($request->plan_master_ids) > 0 &&
                $request->filled('response_date')
            ) {

                DB::table('plan_master')
                    ->whereIn('id', $request->plan_master_ids)
                    ->update([
                        'responsed_date' => $request->response_date,
                    ]);
            }

            $sortType = 'responsed_date';
        } else {

            $sortType = 'expected_date';
        }

        $stageCode = $request->stage_code ?? 3;

        // Danh sách cấu hình sắp xếp
        $stages = [
            ['codes' => [1,  2,  3],  'orderBy' => [
                [$sortType,  'asc'],
                ['level',  'asc'],
                [DB::raw('batch + 0'),  'asc'],
            ]],
            ['codes' => [4],  'orderBy' => [
                ['intermediate_category.quarantine_blending',  'asc'],
                [$sortType,  'asc'],
                ['level',  'asc'],
                [DB::raw('batch + 0'),  'asc'],
            ]],
            ['codes' => [5],  'orderBy' => [
                ['intermediate_category.quarantine_forming',  'asc'],
                [$sortType,  'asc'],
                ['level',  'asc'],
                [DB::raw('batch + 0'),  'asc'],
            ]],
            ['codes' => [6],  'orderBy' => [
                ['intermediate_category.quarantine_coating',  'asc'],
                [$sortType,  'asc'],
                ['level',  'asc'],
                [DB::raw('batch + 0'),  'asc'],
            ]],
        ];

        // Tìm stage group tương ứng với stage_code được gửi lên
        $stageGroup = collect($stages)->first(fn($group) => in_array($stageCode, $group['codes']));

        if (! $stageGroup) {

            return response()->json(['error' => 'Stage code không hợp lệ!'], 400);
        }

        // Xây query cho plan_master
        $query = DB::table('plan_master')
            ->leftJoin('finished_product_category', 'plan_master.product_caterogy_id', 'finished_product_category.id')
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', 'intermediate_category.intermediate_code');

        // thêm thứ tự sắp xếp tương ứng
        foreach ($stageGroup['orderBy'] as [$column,  $direction]) {

            $query->orderBy($column, $direction);
        }

        // Lấy danh sách ID
        $planMasters = $query->pluck('plan_master.id');

        if ($planMasters->isEmpty()) {

            return response()->json(['message' => 'Không có kế hoạch để sắp xếp.']);
        }

        // Cập nhật order_by cho stage được chọn
        DB::table('stage_plan')
            ->whereNull('start')
            ->where('stage_code', $stageCode)
            ->where('finished', 0)
            ->where('active', 1)
            ->where('deparment_code', session('user.production_code'))
            ->whereIn('plan_master_id', $planMasters)
            ->orderByRaw('FIELD(plan_master_id, ' . implode(',', $planMasters->toArray()) . ')')
            ->update([
                'order_by' => DB::raw('FIELD(plan_master_id, ' . implode(',', $planMasters->toArray()) . ')'),
            ]);

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
            'message' => "Đã sắp xếp lại kế hoạch cho stage {$stageCode}.",
        ]);
    }

    public function submit(Request $request)
    {

        // 1️⃣ Lấy danh sách các dòng sẽ update
        $submitType = $request->input('submit_type', 'production'); // production, HC, TB (BT), TI

        // Chặn submit_type lạ: nếu không hợp lệ thì dừng, tránh chạy query không có filter
        // stage_code (sẽ submit nhầm toàn bộ lịch sản xuất lẫn lịch bảo trì của loại khác).
        $maintenanceTypes = ['HC', 'TB', 'BT', 'TI'];
        if ($submitType !== 'production' && !in_array($submitType, $maintenanceTypes)) {
            return response()->json([
                'message' => "Loại submit không hợp lệ: {$submitType}",
                'type' => 'error',
            ], 422);
        }

        $weighingOnly = ScopedScheduler::active(); // Weighing Scheduler / Offline SP Scheduler
        if ($weighingOnly && $submitType !== 'production') {
            return response()->json(['message' => ScopedScheduler::denied(), 'type' => 'error'], 403);
        }

        $updatedRows = DB::table('stage_plan as sp')
            ->select(
                'sp.*',
                DB::raw("COALESCE(intermediate_category.intermediate_code, finished_product_category.finished_product_code) as product_code"),
                DB::raw("COALESCE(p2.name, p1.name) as real_product_name"),
                'plan_master.batch'
            )
            ->whereNotNull('sp.start')
            ->where('sp.finished', 0)
            ->where('sp.active', 1)
            ->where('sp.submit', 0)
            ->where('sp.deparment_code', session('user.production_code'))
            ->when($submitType === 'production', function ($query) use ($weighingOnly) {
                $query->where('sp.stage_code', '!=', 8);
                // Weighing Scheduler chỉ submit lịch cân + Sự Kiện Khác ở phòng cân; Offline SP Scheduler chỉ ĐGTC Offline +
                // Sự Kiện Khác ở khu ĐGTC. Lịch khác giữ nguyên chưa submit
                if ($weighingOnly) {
                    ScopedScheduler::scope($query, 'sp');
                }
            })
            ->when(in_array($submitType, $maintenanceTypes), function ($query) use ($submitType) {
                $query->where('sp.stage_code', 8)
                    ->where(function ($q) use ($submitType) {
                        // Lịch bảo trì thiết bị có 2 dạng hậu tố: '_TB' và '_8'
                        if (in_array($submitType, ['TB', 'BT'])) {
                            $q->where('sp.code', 'LIKE', '%\_TB')
                                ->orWhere('sp.code', 'LIKE', '%\_8');
                        } else {
                            $q->where('sp.code', 'LIKE', '%\_' . $submitType);
                        }
                    });
            })
            ->leftJoin('plan_master', 'sp.plan_master_id', '=', 'plan_master.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->whereNotIn('sp.stage_code', [Stage::MAINTENANCE, Stage::EVENT]);
            })
            ->leftJoin('product_name as p1', 'finished_product_category.product_name_id', '=', 'p1.id')
            ->leftJoin('intermediate_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'intermediate_category.id')
                    ->where('sp.stage_code', '<=', 2);
            })
            ->leftJoin('product_name as p2', 'intermediate_category.product_name_id', '=', 'p2.id')
            ->get();

        $notification = $request->input('notification');

        if ($updatedRows->isEmpty() && empty($notification)) {
            return response()->json(['message' => 'Không có lịch mới để submit!', 'type' => 'info']);
        }

        $newSchedules = 0;
        $modifiedSchedules = 0;

        if (!$updatedRows->isEmpty()) {
            // 2️⃣ Update submit = 1
            DB::table('stage_plan')
                ->whereIn('id', $updatedRows->pluck('id'))
                ->update(['submit' => 1]);

            $historyData = collect([]);
            foreach ($updatedRows as $row) {
                $latest_history = DB::table('stage_plan_history')
                    ->where('stage_plan_id', $row->id)
                    ->orderBy('version', 'desc')
                    ->first();

                $should_insert = true;
                if ($latest_history) {
                    if (
                        $latest_history->resourceId == $row->resourceId &&
                        $latest_history->start == $row->start &&
                        $latest_history->end == $row->end &&
                        $latest_history->start_clearning == $row->start_clearning &&
                        $latest_history->end_clearning == $row->end_clearning
                    ) {
                        $should_insert = false;
                    }
                }

                if ($should_insert) {
                    $maxVersion = $latest_history ? $latest_history->version : 0;
                    if ($maxVersion == 0) {
                        $newSchedules++;
                    } else {
                        $modifiedSchedules++;
                    }

                    $historyData->push([
                        'stage_plan_id' => $row->id,
                        'plan_list_id' => $row->plan_list_id,
                        'plan_master_id' => $row->plan_master_id,
                        'product_caterogy_id' => $row->product_caterogy_id,
                        'campaign_code' => $row->campaign_code,
                        'code' => $row->code,
                        'order_by' => $row->order_by,
                        'schedualed' => $row->schedualed,
                        'stage_code' => $row->stage_code,
                        'title' => $row->title,
                        'start' => $row->start,
                        'end' => $row->end,
                        'resourceId' => $row->resourceId,
                        'title_clearning' => $row->title_clearning,
                        'start_clearning' => $row->start_clearning,
                        'end_clearning' => $row->end_clearning,
                        'tank' => $row->tank,
                        'keep_dry' => $row->keep_dry,
                        'AHU_group' => $row->AHU_group,
                        'schedualed_by' => $row->schedualed_by,
                        'schedualed_at' => $row->schedualed_at,
                        'version' => $maxVersion + 1,
                        'note' => $row->note,
                        'deparment_code' => session('user.production_code'),
                        'type_of_change' => $maxVersion == 0 ? 'Tạo Mới Lịch' : 'Cập Nhật Lịch',
                        'created_date' => now(),
                        'created_by' => session('user')['fullName'],
                    ]);
                }
            }

            // 🔹 Chia nhỏ insert để tránh lỗi 1390
            if ($historyData->isNotEmpty()) {
                $historyData->chunk(500)->each(function ($chunk) {
                    DB::table('stage_plan_history')->insert($chunk->toArray());
                });
            }
        }

        // / Gửi thông Báo
        $senderName = session('user')['fullName'];
        $productionName = session('user')['production_name'];
        $sendDate = now()->format('d/m/Y H:i');
        $notification = $request->input('notification');

        $typeLabels = [
            'production' => 'Lịch Sản Xuất',
            'HC' => 'Lịch Hiệu Chuẩn',
            'BT' => 'Lịch Bảo Trì Thiết Bị',
            'TB' => 'Lịch Bảo Trì Thiết Bị',
            'TI' => 'Lịch Bảo Trì Tiện Ích',
        ];
        $typeLabel = $weighingOnly ? match (ScopedScheduler::kind()) { 'sp' => 'Lịch ĐGTC Offline', 'both' => 'Lịch Cân + ĐGTC Offline', default => 'Lịch Cân' } : ($typeLabels[$submitType] ?? 'Lịch Sản Xuất');

        $message = "{$senderName} đã Submit {$typeLabel} ngày {$sendDate} PX {$productionName}";
        if ($newSchedules > 0 || $modifiedSchedules > 0) {
            $message .= " (Bao gồm: {$newSchedules} tạo mới, {$modifiedSchedules} thay đổi)";
        }

        if ($notification) {
            $message .= "\nNhắc nhở: {$notification}";
        }

        $targetUrl = in_array($submitType, ['HC', 'BT', 'TB', 'TI'])
            ? url('/maintenance-calendar')
            : route('pages.Schedual.index');

        // Logic lọc người nhận: Không gửi cho 4 phân xưởng còn lại nếu người gửi thuộc 1 trong 5 phân xưởng
        $workshops = ['PXV1', 'PXV2', 'PXDN', 'PXTN', 'PXVH'];
        $myWorkshop = session('user.production_code');
        $targetUserIds = 'all';

        if (in_array($myWorkshop, $workshops)) {
            $excludeWorkshops = array_diff($workshops, [$myWorkshop]);
            $targetUserIds = DB::table('user_management')
                ->where('isActive', 1)
                ->whereNotIn('deparment', $excludeWorkshops)
                ->pluck('id')
                ->toArray();
        }
        // Trích xuất ID người được nhắc tên (@Tên[ID]) và thêm vào danh sách người nhận
        $mentionedUserIds = [];
        if ($notification) {
            preg_match_all('/@.*?\[(\d+)\]/', $notification, $matches);
            if (!empty($matches[1])) {
                $mentionedUserIds = array_unique(array_map('intval', $matches[1]));
                if ($targetUserIds !== 'all') {
                    $targetUserIds = array_unique(array_merge($targetUserIds, $mentionedUserIds));
                }
            }
        }

        $modalContentExtend = null;
        if (isset($updatedRows) && !$updatedRows->isEmpty()) {
            $html = '<div style="margin-top: 15px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">';

            foreach ($updatedRows as $row) {
                // Lấy 2 dòng lịch sử gần nhất
                $histories = DB::table('stage_plan_history')
                    ->where('stage_plan_id', $row->id)
                    ->orderBy('version', 'desc')
                    ->limit(2)
                    ->get();

                $currentSubmit = $histories->count() > 0 ? $histories[0] : null;
                $lastSubmit = $histories->count() > 1 ? $histories[1] : null;

                $oldRoomTitle = '-';
                $oldVersion = '';
                if ($lastSubmit) {
                    $oldStart = \Carbon\Carbon::parse($lastSubmit->start)->format('H:i d/m/Y');
                    $oldEnd = \Carbon\Carbon::parse($lastSubmit->end)->format('H:i d/m/Y');
                    $oldCreatedAt = \Carbon\Carbon::parse($lastSubmit->created_date)->format('H:i d/m/Y');
                    $oldVersion = "v." . $lastSubmit->version;

                    $oldRoomObj = DB::table('room')->where('id', $lastSubmit->resourceId)->first();
                    $oldRoomTitle = $oldRoomObj ? "{$oldRoomObj->name}" : '-';
                } else {
                    $oldStart = "-";
                    $oldEnd = "-";
                    $oldCreatedAt = "-";
                    $oldVersion = "v.0";
                }

                $start = \Carbon\Carbon::parse($row->start)->format('H:i d/m/Y');
                $end = \Carbon\Carbon::parse($row->end)->format('H:i d/m/Y');
                $createdAt = $currentSubmit ? \Carbon\Carbon::parse($currentSubmit->created_date)->format('H:i d/m/Y') : \Carbon\Carbon::parse($row->schedualed_at)->format('H:i d/m/Y');

                $code = $row->product_code ?: ($row->code ?: '-');
                $title = $row->title ?: ($row->real_product_name ? "{$row->real_product_name} - {$row->batch}" : '-');

                $room = DB::table('room')->where('id', $row->resourceId)->first();
                $roomTitle = $room ? "{$room->name}" : '-';

                $html .= '<div style="border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-family: \'Inter\', sans-serif;">';

                // Header - chỉ mã và tên, không có badge
                $html .= '<div style="padding: 8px 12px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">';
                $html .= "<span style='font-weight: 700; color: #1e293b; font-size: 13px;'>{$code}</span>";
                $html .= "<span style='color: #94a3b8; font-size: 12px;'>·</span>";
                $html .= "<span style='font-weight: 500; color: #334155; font-size: 12px;'>{$title}</span>";
                $html .= '</div>';

                // Content - 4 ô thông tin nằm ngang
                $html .= '<div style="display: flex; gap: 8px; padding: 10px; flex-wrap: wrap;">';

                // Phòng
                $html .= '<div style="flex: 1; min-width: 110px; border: 1px solid #fbbf24; border-radius: 5px; padding: 8px;">';
                $html .= '<div style="font-size: 10px; font-weight: 600; color: #64748b; margin-bottom: 6px; text-transform: uppercase;"><i class="fas fa-building" style="margin-right: 3px;"></i> PHÒNG</div>';
                $html .= '<div style="display: flex; justify-content: space-between; align-items: center; background: #fee2e2; color: #b91c1c; padding: 4px 6px; border-radius: 3px; font-size: 11px; margin-bottom: 4px; border: 1px solid #fca5a5;">';
                $html .= "<span>{$oldRoomTitle}</span>";
                $html .= "<span style='background: #dc2626; color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 10px; font-weight: bold; white-space: nowrap;'>{$oldVersion}</span>";
                $html .= '</div>';
                $html .= '<div style="display: flex; justify-content: space-between; align-items: center; background: #dcfce7; color: #15803d; padding: 4px 6px; border-radius: 3px; font-size: 11px; border: 1px solid #86efac;">';
                $html .= "<span>{$roomTitle}</span>";
                $html .= "<span style='background: #16a34a; color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 10px; font-weight: bold; white-space: nowrap;'>Hiện hành</span>";
                $html .= '</div></div>';

                // Bắt đầu
                $html .= '<div style="flex: 1; min-width: 110px; border: 1px solid #fbbf24; border-radius: 5px; padding: 8px;">';
                $html .= '<div style="font-size: 10px; font-weight: 600; color: #64748b; margin-bottom: 6px; text-transform: uppercase;"><i class="fas fa-play-circle" style="margin-right: 3px;"></i> BẮT ĐẦU</div>';
                $html .= '<div style="background: #fee2e2; color: #b91c1c; padding: 4px 6px; border-radius: 3px; font-size: 11px; margin-bottom: 4px; border: 1px solid #fca5a5;">';
                $html .= "<span>{$oldStart}</span></div>";
                $html .= '<div style="background: #dcfce7; color: #15803d; padding: 4px 6px; border-radius: 3px; font-size: 11px; border: 1px solid #86efac;">';
                $html .= "<span>{$start}</span></div></div>";

                // Kết thúc
                $html .= '<div style="flex: 1; min-width: 110px; border: 1px solid #fbbf24; border-radius: 5px; padding: 8px;">';
                $html .= '<div style="font-size: 10px; font-weight: 600; color: #64748b; margin-bottom: 6px; text-transform: uppercase;"><i class="fas fa-stop-circle" style="margin-right: 3px;"></i> KẾT THÚC</div>';
                $html .= '<div style="background: #fee2e2; color: #b91c1c; padding: 4px 6px; border-radius: 3px; font-size: 11px; margin-bottom: 4px; border: 1px solid #fca5a5;">';
                $html .= "<span>{$oldEnd}</span></div>";
                $html .= '<div style="background: #dcfce7; color: #15803d; padding: 4px 6px; border-radius: 3px; font-size: 11px; border: 1px solid #86efac;">';
                $html .= "<span>{$end}</span></div></div>";

                // Ngày tạo lịch
                $html .= '<div style="flex: 1; min-width: 110px; border: 1px solid #fbbf24; border-radius: 5px; padding: 8px;">';
                $html .= '<div style="font-size: 10px; font-weight: 600; color: #64748b; margin-bottom: 6px; text-transform: uppercase;"><i class="fas fa-calendar-plus" style="margin-right: 3px;"></i> NGÀY TẠO LỊCH</div>';
                $html .= '<div style="background: #fee2e2; color: #b91c1c; padding: 4px 6px; border-radius: 3px; font-size: 11px; margin-bottom: 4px; border: 1px solid #fca5a5;">';
                $html .= "<span>{$oldCreatedAt}</span></div>";
                $html .= '<div style="background: #dcfce7; color: #15803d; padding: 4px 6px; border-radius: 3px; font-size: 11px; border: 1px solid #86efac;">';
                $html .= "<span>{$createdAt}</span></div></div>";

                $html .= '</div></div>';
            }
            $html .= '</div>';
            $modalContentExtend = $html;
        }

        // Gửi thông báo chung
        \App\Http\Controllers\General\NotificationController::sendNotification(
            $message,
            "Submit {$typeLabel}",
            null,
            $targetUserIds,
            [],
            $targetUrl,
            $modalContentExtend
        );

        // Gửi thông báo riêng cho người được nhắc tên
        if (!empty($mentionedUserIds)) {
            \App\Http\Controllers\General\NotificationController::sendNotification(
                "{$senderName} đã nhắc đến bạn trong {$typeLabel} PX {$productionName}: {$notification}",
                'Nhắc tên',
                null,
                $mentionedUserIds,
                [],
                $targetUrl,
                $modalContentExtend
            );
        }

        $msg = $updatedRows->isEmpty()
            ? 'Đã gửi thông báo nhắc nhở.'
            : 'Đã submit ' . $updatedRows->count() . ' lịch.';
        $type = $updatedRows->isEmpty() ? 'info' : 'success';

        return response()->json(['message' => $msg, 'type' => $type]);
    }

    public function accpectQuarantine(Request $request)
    {

        // Log::info ($request->all());
        $items = collect($request->input('ids'));

        try {

            foreach ($items as $item) {

                $rowId = explode('-', $item['id'])[0];
                // lấy id trước dấu -
                DB::table('stage_plan')
                    ->where('id', $rowId)
                    ->where('finished', 0)
                    ->update([
                        'accept_quarantine' => 1,
                    ]);
            }
        } catch (\Exception  $e) {

            Log::error('Lỗi cập nhật sự kiện:', ['error' => $e->getMessage()]);

            return response()->json(['status' => 'error',  'message' => $e->getMessage()], 500);
        }

        $events = $this->getEvents(session('user.production_code'), $request->startDate, $request->endDate, true, $this->theory);

        return response()->json([
            'events' => $events,

        ]);
    }

    public function required_room(Request $request)
    {

        // Log::info ($request->all());
        $campaign_code = DB::table('stage_plan')->where('id', $request->stage_plan_id)->value('campaign_code');

        $room = DB::table('room')->where('code', $request->room_code)->first();

        // $room_id = db::table('room')->where ('code', $request->room_code)->value('id');
        // log::info (['request' => $request->all(),'stage_code' => $stage_code]);
        if ($campaign_code && ! $request->checked) {

            DB::table('stage_plan')
                ->where('id', $request->stage_plan_id)
                ->update(['required_room_code' => null]);
        } elseif ($campaign_code && $request->checked) {

            $plans = DB::table('stage_plan')
                ->leftJoin('finished_product_category', 'finished_product_category.id', 'stage_plan.product_caterogy_id')
                ->select(
                    'stage_plan.id',
                    'stage_plan.stage_code',
                    'finished_product_category.intermediate_code',
                    'finished_product_category.finished_product_code'
                )
                ->where('stage_plan.campaign_code', $campaign_code)
                ->where('stage_plan.stage_code', $room->stage_code)
                ->get();

            foreach ($plans as $p) {

                // tạo process_code đúng tiêu chí
                if ($p->stage_code < 7) {

                    // $process_code = $p->intermediate_code . "_NA_" . $room_id;
                    $quota = DB::table('quota')
                        ->where('room_id', $room->id)
                        ->where('intermediate_code', $p->intermediate_code)
                        ->first();
                } else {

                    // $process_code = $p->intermediate_code . "_" . $p->finished_product_code . "_" . $room_id;
                    $quota = DB::table('quota')
                        ->where('room_id', $room->id)
                        ->where('intermediate_code', $p->intermediate_code)
                        ->where('finished_product_code', $p->finished_product_code)
                        ->first();
                }

                if (! $quota) {

                    return response()->json([
                        'status' => 'error',
                        'message' => "Lô ID {$p->id} không có định mức cho phòng {$room->id}. Không thể yêu cầu phòng!",
                    ], 422);
                }
            }

            DB::table('stage_plan')
                ->where('campaign_code', $campaign_code)
                ->where('stage_plan.stage_code', $room->stage_code)
                ->update(['required_room_code' => $request->room_code]);
        } else {

            DB::table('stage_plan')
                ->where('id', $request->stage_plan_id)
                ->update(['required_room_code' => $request->checked ? $request->room_code : null]);
        }

        return response()->json([
            'plan' => $this->getPlanWaiting(session('user.production_code')),
        ]);
    }

    public function change_sheet(Request $request)
    {

        $roomCode = $request->room_code;

        $sheet = $request->sheet;
        // sheet_1 | sheet_2 | sheet_3 | sheet_regular
        $checked = (int) $request->checked;
        // 1 | 0

        // validate sheet name
        $validSheets = ['sheet_1',  'sheet_2',  'sheet_3',  'sheet_regular'];

        if (! in_array($sheet, $validSheets)) {

            return response()->json(['error' => 'Invalid sheet'], 400);
        }

        // dữ liệu update
        $update = [
            $sheet => $checked,
        ];

        // 🔥 case 1: bật hành chính
        if ($sheet === 'sheet_regular' && $checked === 1) {

            $update['sheet_1'] = 0;

            $update['sheet_2'] = 0;

            $update['sheet_3'] = 0;
        }

        // 🔥 case 2: bật ca 1 / 2 / 3
        if (in_array($sheet, ['sheet_1',  'sheet_2',  'sheet_3']) && $checked === 1) {

            $update['sheet_regular'] = 0;
        }

        DB::table('room')
            ->where('code', $roomCode)
            ->update($update);

        return response()->json([
            'success' => true,
            'update' => $update,
        ]);
    }


    public function createUndoRestorePoint($stage_plan_ids, $plan_master_ids = [])
    {
        $bkcCode = 'UNDO_' . \Carbon\Carbon::now()->format('Ymd_His') . '_' . session('user.id', rand(100, 999));
        DB::table('stage_plan_bkc')->insertUsing(
            [
                'stage_plan_id',
                'bkc_code',
                'plan_list_id',
                'plan_master_id',
                'product_caterogy_id',
                'blister_mold_id',
                'predecessor_code',
                'nextcessor_code',
                'campaign_code',
                'code',
                'order_by',
                'order_by_line',
                'clearning_validation',
                'schedualed',
                'finished',
                'active',
                'stage_code',
                'title',
                'first_in_campaign',
                'start',
                'end',
                'resourceId',
                'required_room_code',
                'title_clearning',
                'start_clearning',
                'end_clearning',
                'scheduling_direction',
                'tank',
                'keep_dry',
                'immediately',
                'submit',
                'AHU_group',
                'quarantine_time',
                'schedualed_by',
                'schedualed_at',
                'actual_start',
                'actual_end',
                'actual_start_clearning',
                'actual_end_clearning',
                'note',
                'yields',
                'yields_batch_qty',
                'number_of_boxes',
                'Theoretical_yields',
                'quarantine_room_code',
                'deparment_code',
                'created_date',
                'created_by',
                'finished_date',
                'finished_by',
                'quarantined_by',
                'quarantined_date'
            ],
            DB::table('stage_plan')->select([
                'id as stage_plan_id',
                DB::raw("'\$bkcCode' as bkc_code"),
                'plan_list_id',
                'plan_master_id',
                'product_caterogy_id',
                'blister_mold_id',
                'predecessor_code',
                'nextcessor_code',
                'campaign_code',
                'code',
                'order_by',
                'order_by_line',
                'clearning_validation',
                'schedualed',
                'finished',
                'active',
                'stage_code',
                'title',
                'first_in_campaign',
                'start',
                'end',
                'resourceId',
                'required_room_code',
                'title_clearning',
                'start_clearning',
                'end_clearning',
                'scheduling_direction',
                'tank',
                'keep_dry',
                'immediately',
                'submit',
                'AHU_group',
                'quarantine_time',
                'schedualed_by',
                'schedualed_at',
                'actual_start',
                'actual_end',
                'actual_start_clearning',
                'actual_end_clearning',
                'note',
                'yields',
                'yields_batch_qty',
                'number_of_boxes',
                'Theoretical_yields',
                'quarantine_room_code',
                'deparment_code',
                'created_date',
                'created_by',
                'finished_date',
                'finished_by',
                'quarantined_by',
                'quarantined_date'
            ])->whereIn('id', $stage_plan_ids)
        );

        session()->put('last_undo', [
            'bkc_code' => $bkcCode,
            'timestamp' => now()->toDateTimeString(),
            'stage_plan_ids' => $stage_plan_ids,
            'plan_master_ids' => $plan_master_ids
        ]);
    }

    public function undoBackend()
    {
        $lastUndo = session()->get('last_undo');
        if (!$lastUndo) {
            return response()->json(['success' => false, 'message' => 'Kh�ng c� d? li?u kh�i ph?c ho?c phi�n l�m vi?c d� h?t h?n.']);
        }

        DB::beginTransaction();
        try {
            // Kh�i ph?c stage_plan
            $bkcData = DB::table('stage_plan_bkc')->where('bkc_code', $lastUndo['bkc_code'])->get();
            foreach ($bkcData as $row) {
                $updateData = (array) $row;
                unset($updateData['id'], $updateData['bkc_code'], $updateData['bkc_created_at']);
                DB::table('stage_plan')->where('id', $row->stage_plan_id)->update($updateData);
            }

            // X�a history r�c m?i sinh
            DB::table('stage_plan_history')
                ->whereIn('stage_plan_id', $lastUndo['stage_plan_ids'])
                ->where('created_at', '>=', $lastUndo['timestamp'])
                ->delete();

            // Ph?c h?i expected_date_change cho plan_master
            if (!empty($lastUndo['plan_master_ids'])) {
                DB::table('plan_master')->whereIn('id', $lastUndo['plan_master_ids'])->update(['expected_date_change' => 1]);
            }

            DB::commit();
            session()->forget('last_undo');
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'L?i h? th?ng: ' . $e->getMessage()]);
        }
    }

    public function backup_schedualer()
    {

        $bkcCode = Carbon::now()->format('d/m/Y_H:i');

        DB::table('stage_plan_bkc')->insertUsing(
            [
                'stage_plan_id',
                'bkc_code',
                'plan_list_id',
                'plan_master_id',
                'product_caterogy_id',
                'blister_mold_id',
                'predecessor_code',
                'nextcessor_code',
                'campaign_code',
                'code',
                'order_by',
                'order_by_line',
                'clearning_validation',
                'schedualed',
                'finished',
                'active',
                'stage_code',
                'title',
                'first_in_campaign',
                'start',
                'end',
                'resourceId',
                'required_room_code',
                'title_clearning',
                'start_clearning',
                'end_clearning',
                'scheduling_direction',
                'tank',
                'keep_dry',
                'immediately',
                'submit',
                'AHU_group',
                'quarantine_time',
                'schedualed_by',
                'schedualed_at',
                'actual_start',
                'actual_end',
                'actual_start_clearning',
                'actual_end_clearning',
                'note',
                'yields',
                'yields_batch_qty',
                'number_of_boxes',
                'Theoretical_yields',
                'quarantine_room_code',
                'deparment_code',
                'created_date',
                'created_by',
                'finished_date',
                'finished_by',
                'quarantined_by',
                'quarantined_date',
            ],
            DB::table('stage_plan')
                ->select([
                    'id as stage_plan_id',
                    DB::raw("'" . $bkcCode . "' as bkc_code"),
                    'plan_list_id',
                    'plan_master_id',
                    'product_caterogy_id',
                    'blister_mold_id',
                    'predecessor_code',
                    'nextcessor_code',
                    'campaign_code',
                    'code',
                    'order_by',
                    'order_by_line',
                    'clearning_validation',
                    'schedualed',
                    'finished',
                    'active',
                    'stage_code',
                    'title',
                    'first_in_campaign',
                    'start',
                    'end',
                    'resourceId',
                    'required_room_code',
                    'title_clearning',
                    'start_clearning',
                    'end_clearning',
                    'scheduling_direction',
                    'tank',
                    'keep_dry',
                    'immediately',
                    'submit',
                    'AHU_group',
                    'quarantine_time',
                    'schedualed_by',
                    'schedualed_at',
                    'actual_start',
                    'actual_end',
                    'actual_start_clearning',
                    'actual_end_clearning',
                    'note',
                    'yields',
                    'yields_batch_qty',
                    'number_of_boxes',
                    'Theoretical_yields',
                    'quarantine_room_code',
                    'deparment_code',
                    'created_date',
                    'created_by',
                    'finished_date',
                    'finished_by',
                    'quarantined_by',
                    'quarantined_date',
                ])
                ->where('finished', 0)
                ->where('deparment_code', session('user.production_code'))
        );

        // Xóa các bản sao lưu cũ để chỉ giữ lại 5 bản gần nhất cho phân xưởng hiện tại
        $department = session('user.production_code');
        $recentBkcs = DB::table('stage_plan_bkc')
            ->where('deparment_code', $department)
            ->select('bkc_code')
            ->groupBy('bkc_code')
            ->orderByRaw('MAX(id) DESC')
            ->pluck('bkc_code')
            ->toArray();

        if (count($recentBkcs) > 5) {
            $bkcsToDelete = array_slice($recentBkcs, 5);
            DB::table('stage_plan_bkc')
                ->where('deparment_code', $department)
                ->whereIn('bkc_code', $bkcsToDelete)
                ->delete();
        }

        return response()->json([
            'bkcCode' => $bkcCode,
        ]);
    }

    public function restore_schedualer(Request $request)
    {

        $bkcCode = $request->input('bkc_code');
        // ⚠️ dùng đúng key axios gửi

        if (! $bkcCode) {

            Log::warning('Restore scheduler failed: missing bkc_code', [
                'payload' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Thiếu mã bản sao lưu',
            ], 422);
        }

        $department = session('user.production_code');

        try {
            // Giữ khóa tịnh tuyến: không để Nhận / Trả phòng hay lệnh quét mỗi giờ xen vào giữa lúc ghi đè lịch
            $result = RerouteLock::run($department, function () use ($bkcCode, $department) {
                $restored = DB::transaction(fn() => $this->restoreFromBackup($bkcCode, $department));

                // Bản sao lưu mang giờ cũ: xếp lại ngay lô đè lên các lô đang giữ phòng. Lỗi ở đây không hủy việc khôi phục
                try {
                    $reroute = app(ScheduleRerouteService::class)->rerouteOpenRooms($department, self::RESTORE_REROUTE_SECONDS);
                } catch (\Throwable $e) {
                    Log::error('Reroute after restore error', ['bkc_code' => $bkcCode, 'message' => $e->getMessage()]);
                    $reroute = ['rooms' => 0, 'shifted' => 0, 'errors' => 1, 'pending' => 0];
                }
                // Còn phòng chưa xếp lại: cho lệnh quét chạy lại ở lượt 15 phút kế tiếp dù giờ này đã quét xong
                if ($reroute['errors'] || $reroute['pending']) {
                    Cache::forget(RerouteOverdueBatches::DONE_KEY . $department);
                }

                return $restored + ['reroute' => $reroute];
            }, 20);

            return response()->json(['success' => true] + $result);
        } catch (RerouteBusyException $e) {

            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        } catch (\Throwable $e) {

            Log::error('Restore scheduler error', [
                'bkc_code' => $bkcCode,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Khôi phục thất bại, vui lòng kiểm tra log',
            ], 500);
        }
    }

    /**
     * Ghi giờ / phòng của bản sao lưu $bkcCode đè lên các lô CHƯA Nhận phòng, chưa hoàn thành của phân xưởng (gọi trong
     * transaction). Từ 28/12/2026: lô đã Nhận phòng giữ nguyên lịch (giờ lý thuyết là mốc tính giờ dự kiến trả phòng); lô có
     * đổi được ghi người / giờ sửa, stage_plan_history và 1 dòng Audit Trail cho cả lần khôi phục.
     *
     * @return array{affected: int, skipped_running: int}
     */
    private function restoreFromBackup(string $bkcCode, string $department): array
    {
        $columns = ['start', 'end', 'resourceId', 'start_clearning', 'end_clearning', 'schedualed', 'order_by', 'order_by_line',
            'campaign_code', 'immediately', 'blister_mold_id', 'first_in_campaign'];
        $differs = '(' . implode(' OR ', array_map(fn($c) => "NOT (sp.`$c` <=> bkc.`$c`)", $columns)) . ')';

        $base = fn() => DB::table('stage_plan as sp')
            ->join('stage_plan_bkc as bkc', 'bkc.stage_plan_id', '=', 'sp.id')
            ->where('sp.finished', 0)
            ->where('sp.deparment_code', $department)
            ->where('bkc.bkc_code', $bkcCode)
            ->whereRaw($differs);

        $running = $base()->whereNotNull('sp.actual_start')->distinct()->count('sp.id');

        $before = $base()->whereNull('sp.actual_start')->lockForUpdate()
            ->get(['sp.id', 'sp.submit'])->unique('id')->keyBy('id');

        if ($before->isNotEmpty()) {
            $versions = StagePlanHistory::versions($before->keys()->all());

            $base()->whereNull('sp.actual_start')->update(
                collect($columns)->mapWithKeys(fn($c) => ["sp.$c" => DB::raw("bkc.`$c`")])->all() + [
                    'sp.schedualed_by' => session('user')['fullName'] ?? 'System',
                    'sp.schedualed_at' => now(),
                ]
            );

            // Lịch bị ghi đè bằng bản sao lưu -> xác nhận của Lead phải được lấy lại
            foreach ($before->keys()->chunk(1000) as $chunk) {
                LeadConfirmation::reset($chunk);

                // Như tịnh tuyến: ghi lô đã submit hoặc đã có phiên bản; lô chưa submit lần nào thì lúc submit mới ghi
                foreach (DB::table('stage_plan')->whereIn('id', $chunk->values()->all())->get() as $row) {
                    if ((int) $before[$row->id]->submit === 1 || isset($versions[$row->id])) {
                        StagePlanHistory::record($row, 'Khôi phục bản sao lưu ' . $bkcCode, ($versions[$row->id] ?? 0) + 1);
                    }
                }
            }
        }

        AuditTrialController::log('Khôi phục bản sao lưu lịch', 'stage_plan', 0, 'NA',
            "Phân xưởng {$department} · bản sao lưu {$bkcCode} · {$before->count()} lô đổi lịch · bỏ qua {$running} lô đã Nhận phòng");

        return ['affected' => $before->count(), 'skipped_running' => $running];
    }

    protected function skipOffTime(Carbon $time, array $offDateList, ?int $roomId = null): Carbon
    {

        $busyList = [];

        if ($roomId) {

            $busyList = $this->loadRoomAvailability('asc', $roomId);
        }

        foreach ($offDateList as $off) {

            // đảm bảo kiểu Carbon
            $start = $off['start']  instanceof Carbon
                ? $off['start']
                : Carbon::parse($off['start']);

            $end = $off['end']  instanceof Carbon
                ? $off['end']
                : Carbon::parse($off['end']);

            // nếu time nằm trong khoảng off
            if ($time->gte($start) && $time->lt($end)) {

                return $end->copy();
                // nhảy tới cuối off
            }

            // vì offdatelist đã sort theo start
            if ($time->lt($start)) {

                break;
            }
        }

        if (! empty($busyList)) {

            foreach ($busyList as $off) {

                // đảm bảo kiểu Carbon
                $start = $off['start']  instanceof Carbon
                    ? $off['start']
                    : Carbon::parse($off['start']);

                $end = $off['end']  instanceof Carbon
                    ? $off['end']
                    : Carbon::parse($off['end']);

                // nếu time nằm trong khoảng off
                if ($time->gte($start) && $time->lt($end)) {

                    return $end->copy();
                    // nhảy tới cuối off
                }

                // vì offdatelist đã sort theo start
                if ($time->lt($start)) {

                    break;
                }
            }
        }

        return $time;
    }

    protected function loadRoomAvailability(string $sort, int $roomId)
    {

        $this->roomAvailability[$roomId] = [];

        // BT-HC-TI (stage_code 8) chưa bắt đầu không chặn chiến dịch khi sắp lịch tự động
        $skipMaintenance = function ($q) {
            if ($this->ignorePendingMaintenance) {
                $q->where(fn($q) => $q->where('stage_code', '!=', 8)->orWhereNotNull('actual_start'));
            }
        };

        $notCampaign = DB::table('stage_plan')
            ->where('resourceId', $roomId)
            ->where('finished', 0)
            ->whereNull('campaign_code')
            ->where($skipMaintenance)
            ->where(function ($q) {

                $q->where('end', '>=', now())
                    ->orWhere('end_clearning', '>=', now());
            })
            ->select(
                'start',
                DB::raw('COALESCE(end_clearning, end) as end')

            )
            ->orderBy('start')
            ->get();

        $campaign = DB::table('stage_plan')
            ->where('finished', 0)
            ->where('resourceId', $roomId)
            ->whereNotNull('campaign_code')
            ->where($skipMaintenance)
            ->where(function ($q) {

                $q->where('end', '>=', now())
                    ->orWhere('end_clearning', '>=', now());
            })
            ->select(
                // 'id',
                // 'resourceId',
                'campaign_code',
                DB::raw('MIN(start) as start'),
                DB::raw('MAX(COALESCE(end_clearning, end)) as end')

            )
            ->groupBy('campaign_code')
            ->orderBy('start')
            ->get();

        $blocks = collect()
            ->merge($notCampaign)
            ->merge($campaign)
            ->map(function ($row) {

                return [
                    'start' => Carbon::parse($row->start),
                    'end' => Carbon::parse($row->end),
                ];
            });

        // Lô đang giữ phòng (đã Nhận phòng, chưa Trả phòng): phòng bận tới giờ dự kiến trả phòng như thanh trên Gantt,
        // không theo giờ kế hoạch cũ (nhận phòng trễ / chạy quá giờ thì kế hoạch cũ đã qua, phòng bị coi là trống từ now)
        $this->heldUntil ??= app(RoomOccupancyService::class)->heldUntil();
        if (isset($this->heldUntil[$roomId])) {
            [$heldFrom, $heldTo] = $this->heldUntil[$roomId];
            $blocks->push(['start' => $heldFrom->copy(), 'end' => $heldTo->copy()]);
        }

        $blocks = $blocks->sortBy('start')->values();

        $merged = [];

        foreach ($blocks as $row) {

            if (empty($merged)) {

                $merged[] = $row;

                continue;
            }

            $lastIndex = count($merged) - 1;

            $last = $merged[$lastIndex];

            if ($row['start']->lte($last['end'])) {

                if ($row['end']->gt($last['end'])) {

                    $merged[$lastIndex]['end'] = $row['end'];
                }
            } else {

                $merged[] = $row;
            }
        }

        // foreach ($blocks as $row) {
        //         $start = Carbon::parse($row->start);
        //         $end   = Carbon::parse($row->end);

        //         // Khoảng đầu tiên
        //         if (empty($merged)) {
        //                 $merged[] = [
        //                 'start' => $start,
        //                 'end'   => $end,
        //                 ];
        //                 continue;
        //         }

        //         // Lấy khoảng cuối cùng đã gom
        //         $lastIndex = count($merged) - 1;
        //         $last      = $merged[$lastIndex];

        //         // Nếu khoảng mới nối / chồng khoảng cũ
        //         if ($start->lte($last['end'])) {

        //                 // kéo dài end nếu cần
        //                 if ($end->gt($last['end'])) {
        //                 $merged[$lastIndex]['end'] = $end;
        //                 }

        //         } else {
        //                 // Khoảng tách biệt → tạo block mới
        //                 $merged[] = [
        //                 'start' => $start,
        //                 'end'   => $end,
        //                 ];
        //         }
        // }

        $this->roomAvailability[$roomId] = $merged;

        // ===============================
        // 3. sắp xếp theo $sort
        // ===============================
        if (! empty($this->roomAvailability[$roomId])) {

            $this->roomAvailability[$roomId] = collect($this->roomAvailability[$roomId])
                ->sortBy('start', SORT_REGULAR, $sort === 'desc')
                ->values()
                ->toArray();
        }
    }

    protected function loadOffDate(string $sort)
    {

        $this->offDate = [];

        if (! empty($this->selectedDates) && is_array($this->selectedDates)) {

            // 2.1 Parse + sort ngày (chỉ lấy date)
            $dates = collect($this->selectedDates)
                ->map(fn($d) => Carbon::parse($d)->startOfDay())
                ->sort()
                ->values();

            $ranges = [];

            $currentStart = null;

            $currentEnd = null;

            $prevDate = null;

            // 2.2 duyệt từng ngày
            foreach ($dates as $date) {

                // Quy ước off: 06:00 hôm nay -> 06:00 hôm sau
                $start = $date->copy()->setTime(6, 0, 0);

                $end = $date->copy()->addDay()->setTime(6, 0, 0);

                // khoảng đầu tiên
                if ($currentStart === null) {

                    $currentStart = $start;

                    $currentEnd = $end;

                    $prevDate = $date;

                    continue;
                }

                // ✅ điều kiện gộp chuẩn: ngày hiện tại = ngày trước + 1
                if ($date->equalTo($prevDate->copy()->addDay())) {

                    // Kéo dài end
                    $currentEnd = $end;
                } else {

                    // Lưu khoảng cũ
                    $ranges[] = [
                        'start' => $currentStart,
                        'end' => $currentEnd,
                    ];

                    // Bắt đầu khoảng mới
                    $currentStart = $start;

                    $currentEnd = $end;
                }

                $prevDate = $date;
            }

            // 2.3 push khoảng cuối cùng
            if ($currentStart !== null) {

                $ranges[] = [
                    'start' => $currentStart,
                    'end' => $currentEnd,
                ];
            }

            $this->offDate = $ranges;
        }

        if (! empty($this->offDate)) {

            $this->offDate = collect($this->offDate)
                ->sortBy('start', SORT_REGULAR, $sort === 'desc')
                ->values()
                ->toArray();
        }
    }

    protected function findEarliestSlot2($roomId, $Earliest, $intervalTime, $C2_time_minutes, $requireTank = 0, $requireAHU = 0, $stage_plan_table = 'stage_plan', $maxTank = 1, $tankInterval = 60, $compatibleMolds = null)
    {

        $this->loadRoomAvailability('asc', $roomId);

        if (! isset($this->roomAvailability[$roomId])) {
            $this->roomAvailability[$roomId] = [];
        }

        $busyList = $this->roomAvailability[$roomId];
        $offDateList = $this->offDate ?? [];
        $current_start = Carbon::parse($Earliest);
        $current_start = $this->skipOffTime($current_start, $offDateList);

        // =========================================================
        $loop_count = 0;
        while (true) {
            $loop_count++;
            if ($loop_count > 1000) {
                return null;
            }
            $conflictFound = false;

            foreach ($busyList as $busy) {
                // ==== xét gap trước busy ====
                if ($current_start->lt($busy['start'])) {
                    $gap = $current_start->diffInMinutes($busy['start']);
                    $need = $intervalTime + $C2_time_minutes;

                    // ---- tính offTime kiểu expand ----
                    $offTime = 0;
                    do {
                        $current_end = $current_start->copy()->addMinutes($need + $offTime);
                        $newOffTime = 0;
                        foreach ($offDateList as $off) {
                            if ($off['end'] <= $current_start || $off['start'] >= $current_end) {
                                continue;
                            }
                            $overlapStart = $off['start']->greaterThan($current_start) ? $off['start'] : $current_start;
                            $overlapEnd = $off['end']->lessThan($current_end) ? $off['end'] : $current_end;
                            $newOffTime += $overlapStart->diffInMinutes($overlapEnd);
                        }
                        $changed = ($newOffTime > $offTime);
                        $offTime = $newOffTime;
                    } while ($changed);

                    if ($gap >= $need + $offTime) {
                        if ($compatibleMolds !== null) {
                            $moldId = $this->checkMoldAvailability($compatibleMolds, $current_start, $current_end);
                            if ($moldId) {
                                return ['start' => $current_start->copy(), 'mold_id' => $moldId];
                            } else {
                                $current_start = $current_start->addMinutes(30);
                                $current_start = $this->skipOffTime($current_start, $offDateList);
                                $conflictFound = true;
                                break;
                            }
                        } else {
                            return $current_start->copy();
                        }
                    }
                }

                // ==== nếu rơi vào busy → nhảy qua ====
                if ($current_start->lt($busy['end'])) {
                    $current_start = $busy['end']->copy();
                    $current_start = $this->skipOffTime($current_start, $offDateList);
                    $conflictFound = true;
                    break;
                }
            }

            // ==== sau tất cả busy ====
            if (!$conflictFound) {
                if ($compatibleMolds !== null) {
                    $need = $intervalTime + $C2_time_minutes;
                    $offTime = 0;
                    do {
                        $current_end = $current_start->copy()->addMinutes($need + $offTime);
                        $newOffTime = 0;
                        foreach ($offDateList as $off) {
                            if ($off['end'] <= $current_start || $off['start'] >= $current_end) {
                                continue;
                            }
                            $overlapStart = $off['start']->greaterThan($current_start) ? $off['start'] : $current_start;
                            $overlapEnd = $off['end']->lessThan($current_end) ? $off['end'] : $current_end;
                            $newOffTime += $overlapStart->diffInMinutes($overlapEnd);
                        }
                        $changed = ($newOffTime > $offTime);
                        $offTime = $newOffTime;
                    } while ($changed);

                    $moldId = $this->checkMoldAvailability($compatibleMolds, $current_start, $current_end);
                    if ($moldId) {
                        return ['start' => $current_start->copy(), 'mold_id' => $moldId];
                    } else {
                        $current_start = $current_start->addMinutes(30);
                        $current_start = $this->skipOffTime($current_start, $offDateList);
                        continue;
                    }
                }
                return $current_start->copy();
            }
        }
    }

    protected function saveSchedule($first_in_campaign, $stageId, $roomId, $start, $end, $start_clearning, $endCleaning, string $cleaningType, bool $direction, $blister_mold_id = null, $overlap = false)
    {

        DB::transaction(function () use ($first_in_campaign, $stageId, $roomId, $start, $end, $start_clearning, $endCleaning, $cleaningType, $direction, $blister_mold_id, $overlap) {

            if ($cleaningType == 2) {

                $titleCleaning = 'VS-II';
            } else {

                $titleCleaning = 'VS-I';
            }

            $AHU_group = DB::table('room')->where('id', $roomId)->value('AHU_group') ?? 0;

            $code = DB::table('stage_plan')->where('id', $stageId)->value('code');

            $offDays = DB::table('off_days')
                ->whereDate('off_date', '<=', $start)
                ->pluck('off_date')
                ->toArray();

            $receiveDate = Carbon::parse($start)->subDay();

            while (in_array($receiveDate->toDateString(), $offDays)) {

                $receiveDate->subDay();
            }

            $receiveDate = $receiveDate->toDateString();

            DB::table('stage_plan')
                ->where('id', $stageId)
                ->update([
                    'first_in_campaign' => $first_in_campaign ?? 0,
                    'resourceId' => $roomId,
                    'start' => $start,
                    'end' => $end,
                    'start_clearning' => $start_clearning,
                    'end_clearning' => $endCleaning,
                    'title_clearning' => $titleCleaning,
                    'scheduling_direction' => $direction,
                    'AHU_group' => $AHU_group ?? null,
                    'schedualed_at' => now(),
                    'receive_packaging_date' => DB::raw("CASE WHEN received = 0 AND stage_code = 7 THEN '$receiveDate' ELSE receive_packaging_date END"),
                    'receive_second_packaging_date' => DB::raw("CASE WHEN received_second_packaging = 0 AND stage_code = 7 THEN '$receiveDate' ELSE receive_second_packaging_date END"),
                    'blister_mold_id' => $blister_mold_id,
                    'overlap' => $overlap ? 1 : 0,
                ]);

            if ($blister_mold_id !== null) {
                if (!isset($this->moldSchedules[$blister_mold_id])) {
                    $this->moldSchedules[$blister_mold_id] = [];
                }
                $this->moldSchedules[$blister_mold_id][] = [
                    'start' => Carbon::parse($start),
                    'end' => Carbon::parse($end),
                    'resourceId' => $roomId
                ];
            }

            $submit = DB::table('stage_plan')->where('id', $stageId)->value('submit');

            // nếu muốn log cả cleaning vào room_schedule thì thêm block này:
            if ($submit == 1) {

                $plan_stage_code = DB::table('stage_plan')->where('id', $stageId)->value('stage_code');
                if ((int) $plan_stage_code === 7) {
                    $this->syncPackagingDate($stageId, $receiveDate, 0, 'SchedualController.update');
                    $this->syncPackagingDate($stageId, $receiveDate, 1, 'SchedualController.update');
                }

                $update_row = DB::table('stage_plan')->where('id', $stageId)->first();
                if ($update_row) {
                    $latest_history = DB::table('stage_plan_history')
                        ->where('stage_plan_id', $stageId)
                        ->orderBy('version', 'desc')
                        ->first();

                    $should_insert = true;
                    if ($latest_history) {
                        if (
                            $latest_history->resourceId == $update_row->resourceId &&
                            $latest_history->start == $update_row->start &&
                            $latest_history->end == $update_row->end &&
                            $latest_history->start_clearning == $update_row->start_clearning &&
                            $latest_history->end_clearning == $update_row->end_clearning
                        ) {
                            $should_insert = false;
                        }
                    }

                    if ($should_insert) {
                        DB::table('stage_plan_history')
                            ->insert([
                                'stage_plan_id' => $stageId,
                                'plan_list_id' => $update_row->plan_list_id,
                                'plan_master_id' => $update_row->plan_master_id,
                                'product_caterogy_id' => $update_row->product_caterogy_id,
                                'campaign_code' => $update_row->campaign_code,
                                'code' => $update_row->code,
                                'order_by' => $update_row->order_by,
                                'schedualed' => $update_row->schedualed,
                                'stage_code' => $update_row->stage_code,
                                'title' => $update_row->title,
                                'start' => $update_row->start,
                                'end' => $update_row->end,
                                'resourceId' => $update_row->resourceId,
                                'title_clearning' => $update_row->title_clearning,
                                'start_clearning' => $update_row->start_clearning,
                                'end_clearning' => $update_row->end_clearning,
                                'tank' => $update_row->tank,
                                'keep_dry' => $update_row->keep_dry,
                                'AHU_group' => $update_row->AHU_group,
                                'schedualed_by' => $update_row->schedualed_by,
                                'schedualed_at' => $update_row->schedualed_at,
                                'version' => $latest_history ? $latest_history->version + 1 : 1,
                                'note' => $update_row->note,
                                'deparment_code' => session('user.production_code'),
                                'type_of_change' => $this->reason ?? 'Lập Lịch Tự Động',
                                'created_date' => now(),
                                'created_by' => session('user')['fullName'],
                            ]);
                    }
                }
            }

            // Cập nhật submit = 0 sau khi lưu lịch sử (Ngoại trừ lịch bảo trì)
            DB::table('stage_plan')
                ->where('id', $stageId)
                ->whereNotIn('stage_code', [8, 9])
                ->update(['submit' => 0]);

            // Lịch đã đổi thì xác nhận cũ của Lead không còn giá trị
            LeadConfirmation::reset($stageId);
        });
    }

    public function scheduleAll(Request $request)
    {
        return $this->withSchedulingLock(fn() => $this->runScheduleAll($request));
    }

    public function scheduleAllPass2(Request $request)
    {
        return $this->withSchedulingLock(fn() => $this->runScheduleAllPass2($request));
    }

    /**
     * Bật is_scheduling cho phân xưởng trong lúc sắp lịch tự động, để các máy khác cùng
     * phân xưởng không xác nhận hoàn thành được (xem SchedualFinisedController::store).
     * Phân xưởng đang có người sắp lịch thì không cho chạy song song.
     */
    private function withSchedulingLock(callable $run)
    {
        $deparmentCode = session('user.production_code');

        if (!SchedulingLock::acquire($deparmentCode, session('user.fullName'))) {
            $lock = SchedulingLock::active($deparmentCode);

            return response()->json([
                'success' => false,
                'message' => $lock ? SchedulingLock::message($lock) : '⏳ Phân xưởng đang chạy sắp lịch tự động, vui lòng thử lại sau.',
            ], 423);
        }

        try {
            return $run();
        } finally {
            SchedulingLock::release($deparmentCode);
        }
    }

    private function runScheduleAll(Request $request)
    {
        set_time_limit(1200);
        ini_set('max_execution_time', 1200);


        $this->selectedDates = $request->selectedDates ?? [];

        $this->work_sunday = $request->work_sunday ?? false;

        $this->reason = $request->reason ?? 'NA';

        $this->prev_orderBy = $request->prev_orderBy ?? false;

        $this->limit_mold_change = filter_var($request->limit_mold_change ?? true, FILTER_VALIDATE_BOOLEAN);

        $this->mold_change_tolerance = max(0, (float) ($request->mold_change_tolerance ?? 72));

        $this->campaignSkipsMaintenance = (bool) config('scheduling.campaign_skip_maintenance', true);

        $this->loadOffDate('asc');

        $today = Carbon::now()->toDateString();

        $start_date = Carbon::createFromFormat('Y-m-d', $request->start_date ?? $today)->setTime(6, 0, 0);

        // / chạy công đoạn cân nl
        if ($request->selectedStep == 'CNL') {

            $this->scheduleWeightStage($start_date);

            return response()->json([]);
        }

        $Step = [
            'PC' => 3,
            'THT' => 4,
            'ĐH' => 5,
            'BP' => 6,
            'ĐG' => 7,
        ];

        $selectedStep = $Step[$request->selectedStep ?? 'ĐG'];

        $this->max_Step = $selectedStep;

        $stageCodes = DB::table('stage_plan as sp')
            ->distinct()
            ->whereIn('sp.stage_code', Stage::productionStagesUpTo($selectedStep))
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderBy('sp.stage_code')
            ->pluck('sp.stage_code');

        $waite_time = [];

        $waite_time[3] = ['waite_time_nomal_batch' => 0,  'waite_time_val_batch' => 0];

        $waite_time[4] = ['waite_time_nomal_batch' => (($request->wt_bleding ?? 0) * 24 * 60),  'waite_time_val_batch' => (($request->wt_bleding_val ?? 1) * 24 * 60)];

        $waite_time[5] = ['waite_time_nomal_batch' => (($request->wt_forming ?? 0) * 24 * 60),  'waite_time_val_batch' => (($request->wt_forming_val ?? 1) * 24 * 60)];

        $waite_time[6] = ['waite_time_nomal_batch' => (($request->wt_coating ?? 0) * 24 * 60),  'waite_time_val_batch' => (($request->wt_coating_val ?? 1) * 24 * 60)];

        $waite_time[7] = ['waite_time_nomal_batch' => (($request->wt_blitering ?? 0) * 24 * 60),  'waite_time_val_batch' => (($request->wt_blitering_val ?? 5) * 24 * 60)];

        // $this->schedulestartbackward($start_date, $waite_time);

        // Giờ ĐGSC trước lượt sắp lịch: lô nào đổi giờ thì In Bao Bì (11) xếp lại theo
        $primaryBefore = app(PrintPackagingScheduler::class)->primaryStarts(session('user.production_code'));

        // / chạy theo line
        if ($request->runType == 'line') {

            $stage_code_line = DB::table('room')->where('code', $request->lines)->value('stage_code');

            $this->normalizeSplitRoomCleaning('pre');
            $this->scheduleLine($request->lines, $request->stage_plan_ids, $stage_code_line, 0, 0, $start_date);
            $this->normalizeSplitRoomCleaning('post');
            $maintenanceShifted = $this->shiftMaintenanceAfterSchedule();
            $printWarnings = (int) $stage_code_line === Stage::PRIMARY_PACKAGING ? $this->schedulePrintPackaging($start_date, $primaryBefore) : [];

            return response()->json(['maintenance_shifted' => $maintenanceShifted, 'print_warnings' => $printWarnings]);
        }

        // PC / THT tách nhiều lần (11/12/2026): VS-I giữa 2 lần cùng lô còn khoảng trống → tạm VS-II cho lượt xếp (lô chen vào có
        // đủ vệ sinh), xếp xong rút lại VS-I nếu lần sau vẫn đứng liền sau trong phòng
        $this->normalizeSplitRoomCleaning('pre');

        // Các nhóm sắp lịch; lô sẽ trễ hạn HH NL chính / HH BB được chen lên trước rồi sắp lại
        $hardDeadline = $this->scheduleWithHardDeadlines($request, $start_date, $selectedStep, $stageCodes);

        $this->normalizeSplitRoomCleaning('post');

        // Lõi không xếp ĐGTC Offline; ĐGSC Offline vừa xếp lại trễ hơn ĐGTC đã có lịch → tự đẩy lùi ĐGTC (14/12/2026)
        $offlinePushed = DB::transaction(fn() => app(OfflineSecondaryService::class)
            ->push(session('user.production_code'), null, 'ĐGTC Offline tự đẩy lùi sau sắp lịch tự động'));

        $maintenanceShifted = $this->shiftMaintenanceAfterSchedule();

        // In Bao Bì (11): xếp lùi từ giờ ĐGSC vừa có, sau khi mọi lịch khác đã yên vị
        $printWarnings = $selectedStep === Stage::PRIMARY_PACKAGING ? $this->schedulePrintPackaging($start_date, $primaryBefore) : [];

        $overdueCampaigns = $this->scanOverdueTasks();

        return response()->json(['overdueCampaigns' => $overdueCampaigns, 'hard_deadline' => $hardDeadline, 'maintenance_shifted' => $maintenanceShifted, 'secondary_warnings' => $offlinePushed, 'print_warnings' => $printWarnings]);
    }

    /** Xếp In Bao Bì theo ĐGSC; trả về cảnh báo các lô chưa xếp được (App\Services\PrintPackagingScheduler) */
    protected function schedulePrintPackaging(?Carbon $start_date, array $primaryBefore): array
    {
        return app(PrintPackagingScheduler::class)
            ->run(session('user.production_code'), $start_date, $this->offDate, $primaryBefore, 'In Bao Bì xếp lại theo ĐGSC (sắp lịch tự động)');
    }

    /** Dời lịch BT-HC-TI bị chiến dịch xếp đè lên ra khe trống kế tiếp trong phòng */
    protected function shiftMaintenanceAfterSchedule(): array
    {
        $moved = app(\App\Services\MaintenanceShiftService::class)
            ->shiftOverlapping(session('user.production_code'), 'Dời BT-HC-TI sau lịch sản xuất (sắp lịch tự động)');
        if ($moved !== []) {
            Log::info('Sắp lịch: dời BT-HC-TI bị lịch sản xuất đè', ['count' => count($moved), 'moved' => $moved]);
        }

        return $moved;
    }

    /**
     * Các nhóm sắp lịch của runScheduleAll: (lô chen theo hạn) → bán thành phẩm → cảnh báo NL/BB
     * → nhạy cảm → thương mại → khuyến mãi.
     */
    protected function runScheduleGroups(Request $request, Carbon $start_date, int $selectedStep, $stageCodes): void
    {
        $this->scheduleDeadlinePriority($request, $start_date, $selectedStep);

        // ///bán thành phầm
        foreach (array_reverse(Stage::productionStagesUpTo($selectedStep)) as $i) {

            $this->scheduleIntermediate($i, 0, 0, $start_date);
        }

        // ///stage_plan có cảnh báo NL/BB (chạy sau bán thành phẩm, trước sản phẩm nhạy cảm)
        foreach (array_reverse(Stage::productionStagesUpTo($selectedStep)) as $i) {

            $this->scheduleWarningMR($i, 0, 0, $start_date);
        }

        // ///sản phẩm nhạy cảm
        foreach (Stage::productionStagesUpTo($selectedStep) as $i) {

            $this->scheduleSensitiveProduct($i, 0, 0, $start_date);
        }

        // / chạy theo stage_z - sản phẩm còn lại: thương mại (promotional_products = 0) chạy trước, khuyến mãi (= 1) chạy sau
        foreach ([0, 1] as $promotionalFilter) {

            foreach ($stageCodes as $i) {

                $waite_time_nomal_batch = 0;

                $waite_time_val_batch = 0;

                switch ($i) {

                    case 3:

                        $waite_time_nomal_batch = 0;

                        $waite_time_val_batch = 0;

                        break;

                    case 4:

                        $waite_time_nomal_batch = ($request->wt_bleding ?? 0) * 24 * 60;

                        $waite_time_val_batch = ($request->wt_bleding_val ?? 1) * 24 * 60;

                        break;

                    case 5:

                        $waite_time_nomal_batch = ($request->wt_forming ?? 0) * 24 * 60;

                        $waite_time_val_batch = ($request->wt_forming_val ?? 5) * 24 * 60;

                        break;

                    case 6:

                        $waite_time_nomal_batch = ($request->wt_coating ?? 0) * 24 * 60;

                        $waite_time_val_batch = ($request->wt_coating_val ?? 5) * 24 * 60;

                        break;

                    case 7:
                        // Đóng gói
                        $waite_time_nomal_batch = ($request->wt_blitering ?? 0) * 24 * 60;

                        $waite_time_val_batch = ($request->wt_blitering_val ?? 5) * 24 * 60;

                        break;
                }

                $this->Auto_scheduler_Stage_Forward($i, $waite_time_nomal_batch, $waite_time_val_batch, $start_date, $promotionalFilter);
            }
        }
    }

    /**
     * Ngày HH NL chính (PC) và Ngày HH BB (ĐG) không được vi phạm.
     *
     * Lõi xếp theo nhóm nên lô có hạn gần vẫn có thể bị lô hạn xa chiếm phòng trước. Sắp lịch một lượt
     * (trong savepoint), tìm lô bắt đầu sau hạn mà vẫn còn kịp (hạn không sớm hơn hôm nay / ngày có đủ
     * NL, BB), hoàn tác rồi sắp lại với các lô đó (và các lô cùng chiến dịch, để không tách chiến dịch)
     * được xếp trước mọi nhóm theo hạn gần nhất. Lặp tới config scheduling.hard_deadline_reruns lần (mặc định 3), lô bị chen làm
     * trễ hạn thì thêm vào danh sách ưu tiên; giữ lượt có ít lô trễ nhất.
     *
     * @return array{reruns: int, priority_lots: int, late: array<int, array>} lô vẫn trễ hạn sau cùng (kể cả lô hết cứu)
     */
    protected function scheduleWithHardDeadlines(Request $request, Carbon $start_date, int $selectedStep, $stageCodes): array
    {
        // Các dòng lượt này sẽ xếp: chỉ chúng mới được đánh giá trễ hạn
        $runIds = DB::table('stage_plan')
            ->where('deparment_code', session('user.production_code'))
            ->whereIn('stage_code', Stage::productionStagesUpTo($selectedStep))
            ->where('finished', 0)
            ->where('active', 1)
            ->whereNull('start')
            ->pluck('id')
            ->all();

        // Số lần sắp lại tối đa; 0 = tắt chen theo hạn
        $maxReruns = (int) config('scheduling.hard_deadline_reruns', 3);
        $pristine = clone $this;   // chưa có bộ nhớ đệm phòng/khuôn của lượt nào
        $today = $start_date->copy()->max(Carbon::today())->toDateString();
        $priority = [];
        $best = null;
        $reruns = 0;

        $run = function (array $priority, bool $first) use ($pristine, $request, $start_date, $selectedStep, $stageCodes, $runIds, $today) {
            DB::beginTransaction();
            try {
                $runner = $first ? $this : clone $pristine;
                $runner->deadlinePriority = $priority;
                $runner->runScheduleGroups($request, $start_date, $selectedStep, $stageCodes);

                return $this->hardDeadlineLate($runIds, $today);
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        };

        for ($attempt = 0;; $attempt++) {
            $late = $run($priority, $attempt === 0);

            $avoidable = array_filter($late, fn($l) => $l['avoidable']);
            $score = [count($avoidable), array_sum(array_column($avoidable, 'late_days'))];
            if ($best === null || $score < $best['score']) {
                $best = ['priority' => $priority, 'score' => $score, 'late' => $late, 'attempt' => $attempt];
            }

            $next = $this->expandDeadlinePriority($priority, $avoidable, $runIds);
            $stuck = $avoidable === [] || array_diff_key($next, $priority) === [];
            if ($stuck || $attempt >= $maxReruns) {
                if ($best['attempt'] !== $attempt) {
                    // Lượt cuối tệ hơn: sắp lại theo danh sách ưu tiên của lượt tốt nhất
                    DB::rollBack();
                    $reruns++;
                    $best['late'] = $run($best['priority'], false);
                }
                DB::commit();
                break;
            }

            DB::rollBack();
            $reruns++;
            $priority = $next;
        }

        $result = ['reruns' => $reruns, 'priority_lots' => count($best['priority']), 'late' => array_values($best['late'])];
        if ($result['late'] !== [] || $reruns > 0) {
            Log::info('Sắp lịch: chen lô theo hạn HH NL/BB', $result);
        }

        return $result;
    }

    /**
     * Lô (trong các dòng lượt này xếp) có PC bắt đầu sau Ngày HH NL chính hoặc ĐG bắt đầu sau Ngày HH BB,
     * so theo ngày như cảnh báo trên Gantt. avoidable = false khi hạn sớm hơn mốc sớm nhất lô được chạy
     * (hôm nay, Ngày có đủ NL / được phép cân, Ngày có đủ BB): chen lên cũng không kịp.
     *
     * @return array<int, array> plan_master_id => thông tin lô trễ
     */
    protected function hardDeadlineLate(array $runIds, string $today): array
    {
        $late = [];
        foreach (array_chunk($runIds, 2000) as $chunk) {
            $rows = DB::table('stage_plan as sp')
                ->join('plan_master as pm', 'pm.id', '=', 'sp.plan_master_id')
                ->whereIn('sp.id', $chunk)
                ->whereNotNull('sp.start')
                ->where(function ($q) {
                    $q->where(fn($q) => $q->where('sp.stage_code', 3)->whereNotNull('pm.expired_material_date'))
                        ->orWhere(fn($q) => $q->where('sp.stage_code', 7)->whereNotNull('pm.expired_packing_date'));
                })
                ->get(['sp.id', 'sp.plan_master_id', 'sp.stage_code', 'sp.start', 'pm.batch',
                    'pm.expired_material_date', 'pm.expired_packing_date', 'pm.after_weigth_date',
                    'pm.allow_weight_before_date', 'pm.after_parkaging_date']);

            foreach ($rows as $r) {
                $isPc = (int) $r->stage_code === 3;
                $deadline = substr($isPc ? $r->expired_material_date : $r->expired_packing_date, 0, 10);
                $day = substr($r->start, 0, 10);
                if ($day <= $deadline) {
                    continue;
                }

                $bounds = $isPc ? [$today, $r->after_weigth_date, $r->allow_weight_before_date] : [$today, $r->after_parkaging_date];
                $earliest = max(array_map(fn($d) => substr((string) $d, 0, 10), array_filter($bounds)));
                $pm = (int) $r->plan_master_id;
                $item = [
                    'stage_plan_id' => (int) $r->id,
                    'plan_master_id' => $pm,
                    'stage_code' => (int) $r->stage_code,
                    'batch' => $r->batch,
                    'rule' => $isPc ? 'Ngày HH NL chính' : 'Ngày HH BB',
                    'deadline' => $deadline,
                    'start' => $r->start,
                    'late_days' => (int) round((strtotime($day) - strtotime($deadline)) / 86400),
                    'avoidable' => $deadline >= $earliest,
                ];
                // Một lô trễ cả PC và ĐG: giữ dòng ở công đoạn sau để chen cả chuỗi
                if (! isset($late[$pm]) || $item['stage_code'] > $late[$pm]['stage_code']) {
                    $late[$pm] = $item;
                }
            }
        }

        return $late;
    }

    /**
     * Thêm lô trễ hạn vào danh sách ưu tiên: plan_master_id => [deadline, upto = công đoạn cuối cần chen].
     * Kéo theo các lô cùng chiến dịch ở những công đoạn đó (tới khi không thêm được nữa) vì chiến dịch
     * được xếp liền một mạch, không tách.
     */
    protected function expandDeadlinePriority(array $priority, array $late, array $runIds): array
    {
        $next = $priority;
        foreach ($late as $pm => $l) {
            $old = $next[$pm] ?? null;
            $next[$pm] = [
                'deadline' => $old ? min($old['deadline'], $l['deadline']) : $l['deadline'],
                'upto' => max($old['upto'] ?? 0, $l['stage_code']),
            ];
        }

        if ($next === $priority) {
            return $next;
        }

        $rows = [];
        foreach (array_chunk($runIds, 2000) as $chunk) {
            foreach (DB::table('stage_plan')->whereIn('id', $chunk)->whereNotNull('campaign_code')->get(['plan_master_id', 'stage_code', 'campaign_code']) as $r) {
                $rows[] = $r;
            }
        }
        $byCampaign = [];
        foreach ($rows as $r) {
            $byCampaign[$r->campaign_code][] = $r;
        }

        do {
            $changed = false;
            foreach ($rows as $r) {
                $pm = (int) $r->plan_master_id;
                if (! isset($next[$pm]) || (int) $r->stage_code > $next[$pm]['upto']) {
                    continue;
                }
                foreach ($byCampaign[$r->campaign_code] as $mate) {
                    $mpm = (int) $mate->plan_master_id;
                    $old = $next[$mpm] ?? null;
                    $want = [
                        'deadline' => $old ? min($old['deadline'], $next[$pm]['deadline']) : $next[$pm]['deadline'],
                        'upto' => max($old['upto'] ?? 0, (int) $mate->stage_code),
                    ];
                    if ($old !== $want) {
                        $next[$mpm] = $want;
                        $changed = true;
                    }
                }
            }
        } while ($changed);

        return $next;
    }

    /**
     * Nhóm chen theo hạn: xếp trước mọi nhóm các lô trong deadlinePriority, từ PC tới công đoạn cần
     * chen của từng lô, hạn gần nhất trước.
     */
    protected function scheduleDeadlinePriority(Request $request, Carbon $start_date, int $selectedStep): void
    {
        if ($this->deadlinePriority === []) {
            return;
        }

        foreach (Stage::productionStagesUpTo($selectedStep) as $stageCode) {
            $pms = array_keys(array_filter($this->deadlinePriority, fn($p) => $p['upto'] >= $stageCode));
            if ($pms === []) {
                continue;
            }

            $tasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',
                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',
                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market',
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->where('sp.stage_code', $stageCode)
                ->where('sp.finished', 0)
                ->where('sp.active', 1)
                ->whereNull('sp.start')
                ->where('sp.not_schedule', 0)
                ->whereNotExists($this->laterStageStarted('sp'))
                ->whereNotNull('plan_master.after_weigth_date')
                ->when(Stage::isPackaging($stageCode), fn($q) => $q->whereNotNull('plan_master.after_parkaging_date'))
                ->whereIn('sp.plan_master_id', $pms)
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('sp.order_by')
                ->get();

            // Hạn của chiến dịch = hạn gần nhất trong các lô của nó
            $deadlineOf = function ($task) use ($tasks) {
                $members = $task->campaign_code === null ? collect([$task]) : $tasks->where('campaign_code', $task->campaign_code);

                return $members->map(fn($t) => $this->deadlinePriority[(int) $t->plan_master_id]['deadline'])->min();
            };
            $tasks = $tasks->sortBy(fn($t) => $deadlineOf($t) . sprintf('%010d', (int) $t->order_by))->values();

            $processedCampaigns = [];
            foreach ($tasks as $task) {
                // Thời gian chờ 0 như nhóm bán thành phẩm / cảnh báo NL/BB mà các lô này vốn thuộc về
                $waite_time = 0;

                if ($task->campaign_code === null) {
                    $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date, null);
                } elseif (! in_array($task->campaign_code, $processedCampaigns, true)) {
                    $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');
                    $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date, null);
                    $processedCampaigns[] = $task->campaign_code;
                }
            }
        }
    }

    private function runScheduleAllPass2(Request $request)
    {
        set_time_limit(1200);
        ini_set('max_execution_time', 1200);
        $overdueCampaigns = $request->overdueCampaigns;

        if (empty($overdueCampaigns)) {
            $overdueCampaigns = $this->scanOverdueTasks();
        }

        if (empty($overdueCampaigns)) {
            return response()->json(['success' => false, 'message' => 'Không có sự kiện nào bị quá hạn biệt trữ.']);
        }

        $this->selectedDates = $request->selectedDates ?? [];
        $this->work_sunday = $request->work_sunday ?? false;
        $this->reason = $request->reason ?? 'NA';
        $this->prev_orderBy = $request->prev_orderBy ?? false;
        $this->limit_mold_change = filter_var($request->limit_mold_change ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->mold_change_tolerance = max(0, (float) ($request->mold_change_tolerance ?? 72));
        $this->campaignSkipsMaintenance = (bool) config('scheduling.campaign_skip_maintenance', true);
        $this->loadOffDate('asc');

        $today = Carbon::now()->toDateString();
        $start_date = Carbon::createFromFormat('Y-m-d', $request->start_date ?? $today)->setTime(6, 0, 0);

        $Step = [
            'PC' => 3,
            'THT' => 4,
            'ĐH' => 5,
            'BP' => 6,
            'ĐG' => 7,
        ];
        $selectedStep = $Step[$request->selectedStep ?? 'ĐG'];
        $this->max_Step = $selectedStep;

        // PC / THT tách: trả VS-II cho lịch VS-I còn khoảng trống tới lần sau cùng lô, để lô chen vào có đủ vệ sinh (11/12/2026)
        $this->normalizeSplitRoomCleaning('pre');

        // Giờ ĐGSC trước khi xoá để sắp lại: lô nào đổi giờ thì In Bao Bì (11) xếp lại theo
        $primaryBefore = app(PrintPackagingScheduler::class)->primaryStarts(session('user.production_code'));

        // --- BƯỚC 3: ROLLBACK LỊCH CHỌN LỌC ---
        // Lịch đã hoàn thành / đang thực thi (đã Nhận phòng) giữ nguyên như Xóa lịch: mất resourceId thì Lịch sử sản xuất
        // mất phòng, phòng hiện Sẵn sàng dù lô còn trong phòng
        foreach ($overdueCampaigns as $overdue) {
            $campaignCode = $overdue['campaign_code'] ?? null;
            $stageCode = $overdue['stage_code'];

            // overdueCampaigns có thể do client gửi lên: where('campaign_code', null) thành IS NULL, xóa nhầm mọi lô lẻ
            if ($campaignCode === null || $campaignCode === '') {
                continue;
            }

            if (in_array($stageCode, [1, 2])) {
                // Lỗi ở Cân: Chỉ xóa lịch Cân (stage_code 1, 2)
                DB::table('stage_plan')
                    ->where('campaign_code', $campaignCode)
                    ->whereIn('stage_code', [1, 2])
                    ->where('schedualed', 1)
                    ->where('finished', 0)
                    ->whereNull('actual_start')
                    ->update([
                        'start' => null,
                        'end' => null,
                        'start_clearning' => null,
                        'end_clearning' => null,
                        'resourceId' => null,
                        'schedualed' => 0,
                    ]);
            } else {
                // Lỗi ở đoạn khác: Xóa lịch toàn bộ các batch trong campaign đó, CHỪ STAGE 1, 2 và 3 ĐÃ CHỐT TRƯỚC (NẾU MUỐN).
                // Nhưng theo kế hoạch, nếu lỗi ở 4,5,7 thì xóa toàn bộ:
                DB::table('stage_plan')
                    ->where('campaign_code', $campaignCode)
                    ->where('schedualed', 1)
                    ->where('stage_code', '!=', 8) // CHẶN: không xóa trắng công đoạn bảo trì
                    ->where('finished', 0)
                    ->whereNull('actual_start')
                    ->update([
                        'start' => null,
                        'end' => null,
                        'start_clearning' => null,
                        'end_clearning' => null,
                        'resourceId' => null,
                        'blister_mold_id' => null,
                        'schedualed' => 0,
                    ]);
            }
        }

        // --- BƯỚC 4: CHẠY PASS 2 VỚI ĐỘ ƯU TIÊN TUYỆT ĐỐI ---
        $this->scheduleOverdueCampaigns($overdueCampaigns, $request, $start_date);

        // Sau đó chạy lại phần Auto Schedule bình thường cho các lô chưa xếp
        $stageCodes = DB::table('stage_plan as sp')
            ->distinct()
            ->whereIn('sp.stage_code', Stage::productionStagesUpTo($selectedStep))
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderBy('sp.stage_code')
            ->pluck('sp.stage_code');

        foreach (array_reverse(Stage::productionStagesUpTo($selectedStep)) as $i) {
            $this->scheduleIntermediate($i, 0, 0, $start_date);
        }

        foreach (array_reverse(Stage::productionStagesUpTo($selectedStep)) as $i) {
            $this->scheduleWarningMR($i, 0, 0, $start_date);
        }

        foreach (Stage::productionStagesUpTo($selectedStep) as $i) {
            $this->scheduleSensitiveProduct($i, 0, 0, $start_date);
        }

        // Sản phẩm còn lại: thương mại (promotional_products = 0) chạy trước, khuyến mãi (= 1) chạy sau
        foreach ([0, 1] as $promotionalFilter) {

            foreach ($stageCodes as $i) {
                $waite_time_nomal_batch = 0;
                $waite_time_val_batch = 0;

                switch ($i) {
                    case 3:
                        $waite_time_nomal_batch = 0;
                        $waite_time_val_batch = 0;
                        break;
                    case 4:
                        $waite_time_nomal_batch = ($request->wt_bleding ?? 0) * 24 * 60;
                        $waite_time_val_batch = ($request->wt_bleding_val ?? 1) * 24 * 60;
                        break;
                    case 5:
                        $waite_time_nomal_batch = ($request->wt_forming ?? 0) * 24 * 60;
                        $waite_time_val_batch = ($request->wt_forming_val ?? 5) * 24 * 60;
                        break;
                    case 6:
                        $waite_time_nomal_batch = ($request->wt_coating ?? 0) * 24 * 60;
                        $waite_time_val_batch = ($request->wt_coating_val ?? 5) * 24 * 60;
                        break;
                    case 7:
                        $waite_time_nomal_batch = ($request->wt_blitering ?? 0) * 24 * 60;
                        $waite_time_val_batch = ($request->wt_blitering_val ?? 5) * 24 * 60;
                        break;
                }

                $this->Auto_scheduler_Stage_Forward($i, $waite_time_nomal_batch, $waite_time_val_batch, $start_date, $promotionalFilter);
            }
        }

        $this->normalizeSplitRoomCleaning('post');

        $maintenanceShifted = $this->shiftMaintenanceAfterSchedule();

        return response()->json([
            'status' => 'Pass 2 Completed',
            'maintenance_shifted' => $maintenanceShifted,
            'print_warnings' => $this->schedulePrintPackaging($start_date, $primaryBefore),
        ]);
    }

    protected function scheduleOverdueCampaigns($overdueCampaigns, Request $request, $start_date)
    {
        $hasWeightFix = false;
        foreach ($overdueCampaigns as $overdue) {
            if (in_array($overdue['stage_code'], [1, 2])) {
                $hasWeightFix = true;
            }
        }

        // --- XỬ LÝ LỖI STAGE 1, 2: Xếp Backward Scheduling (cân sớm nhất có thể nhưng sát ngày Pha Chế) ---
        if ($hasWeightFix) {
            $this->scheduleWeightStage($start_date);
        }

        // --- XỬ LÝ LỖI STAGE 4, 5, 7: Xếp Tiến (Forward Scheduling) bằng Priority Engine ---
        $vipCampaigns = [];
        foreach ($overdueCampaigns as $overdue) {
            if (!in_array($overdue['stage_code'], [1, 2])) {
                $vipCampaigns[] = $overdue['campaign_code'];
            }
        }

        if (empty($vipCampaigns)) {
            return;
        }

        $Step = [
            'PC' => 3,
            'THT' => 4,
            'ĐH' => 5,
            'BP' => 6,
            'ĐG' => 7,
        ];
        $selectedStep = $Step[$request->selectedStep ?? 'ĐG'];

        $stageCodes = DB::table('stage_plan as sp')
            ->distinct()
            ->whereIn('sp.stage_code', Stage::productionStagesUpTo($selectedStep))
            ->whereIn('sp.campaign_code', $vipCampaigns)
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderBy('sp.stage_code')
            ->pluck('sp.stage_code');

        foreach ($stageCodes as $i) {
            $waite_time_nomal_batch = 0;
            $waite_time_val_batch = 0;

            switch ($i) {
                case 3:
                    $waite_time_nomal_batch = 0;
                    $waite_time_val_batch = 0;
                    break;
                case 4:
                    $waite_time_nomal_batch = ($request->wt_bleding ?? 0) * 24 * 60;
                    $waite_time_val_batch = ($request->wt_bleding_val ?? 1) * 24 * 60;
                    break;
                case 5:
                    $waite_time_nomal_batch = ($request->wt_forming ?? 0) * 24 * 60;
                    $waite_time_val_batch = ($request->wt_forming_val ?? 5) * 24 * 60;
                    break;
                case 6:
                    $waite_time_nomal_batch = ($request->wt_coating ?? 0) * 24 * 60;
                    $waite_time_val_batch = ($request->wt_coating_val ?? 5) * 24 * 60;
                    break;
                case 7:
                    $waite_time_nomal_batch = ($request->wt_blitering ?? 0) * 24 * 60;
                    $waite_time_val_batch = ($request->wt_blitering_val ?? 5) * 24 * 60;
                    break;
            }

            $this->autoScheduleVIPCampaigns($i, $waite_time_nomal_batch, $waite_time_val_batch, $start_date, $vipCampaigns);
        }
    }

    protected function autoScheduleVIPCampaigns(int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null, array $vipCampaigns = [])
    {
        if (empty($vipCampaigns)) return;

        $tasks = DB::table('stage_plan as sp')
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.campaign_code',
                'sp.code',
                'sp.stage_code',
                'sp.tank',
                'sp.keep_dry',
                'sp.order_by',
                'sp.required_room_code',
                'sp.immediately',
                'plan_master.batch',
                'plan_master.is_val',
                'plan_master.code_val',
                'plan_master.expected_date',
                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',
                'plan_master.allow_weight_before_date',
                'finished_product_category.product_name_id',
                'finished_product_category.market_id',
                'finished_product_category.finished_product_code',
                'finished_product_category.intermediate_code',
                'product_name.name',
                'market.code as market',
                'prev.start as prev_start'
            )
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
            ->leftJoin('stage_plan as prev', function ($join) {
                $join->on('prev.code', '=', 'sp.predecessor_code')
                    ->whereNotIn('prev.stage_code', [1, 2]);
            })
            ->where('sp.stage_code', $stageCode)
            ->where('sp.finished', 0)
            ->where('sp.active', 1)
            ->where('sp.not_schedule', 0)
            ->whereNotExists($this->laterStageStarted('sp'))
            ->whereNull('sp.start')
            ->whereNotNull('plan_master.after_weigth_date')
            ->whereIn('sp.campaign_code', $vipCampaigns)
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderByRaw("FIELD(sp.campaign_code, '" . implode("','", $vipCampaigns) . "') ASC")
            ->orderBy('plan_master.batch', 'asc')
            ->get();

        if ($tasks->isEmpty()) return;

        $processedCampaigns = [];

        foreach ($tasks as $task) {
            $waite_time = ($task->is_val === 1) ? $waite_time_val_batch : $waite_time_nomal_batch;
            $start_date_temp = $start_date;

            if ($task->campaign_code === null) {
                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date_temp, null);
            } else {
                if (in_array($task->campaign_code, $processedCampaigns)) continue;

                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');
                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date_temp, null);
                $processedCampaigns[] = $task->campaign_code;
            }
        }
    }

    protected function scanOverdueTasks()
    {
        $overdueCampaigns = [];

        $tasks = DB::table('stage_plan as sp')
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->whereNotNull('sp.start')
            ->where('sp.finished', 0)
            ->where('sp.active', 1)
            ->where('sp.not_schedule', 0)
            ->where('sp.deparment_code', session('user.production_code'))
            ->select('sp.id', 'sp.campaign_code', 'sp.stage_code', 'sp.start', 'plan_master.expired_material_date', 'plan_master.preperation_before_date', 'plan_master.blending_before_date', 'plan_master.forming_before_date', 'plan_master.coating_before_date', 'plan_master.parkaging_before_date', 'plan_master.expired_packing_date')
            ->get();

        foreach ($tasks as $task) {
            $overdueStart = null;
            $start = Carbon::parse($task->start);

            if (in_array($task->stage_code, [1, 2, 3])) {
                if ($task->expired_material_date && $start->gt(Carbon::parse($task->expired_material_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->expired_material_date)->setTime(6, 0, 0);
                } elseif ($task->preperation_before_date && $start->gt(Carbon::parse($task->preperation_before_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->preperation_before_date)->setTime(6, 0, 0);
                }
            } elseif ($task->stage_code == 4) {
                if ($task->blending_before_date && $start->gt(Carbon::parse($task->blending_before_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->blending_before_date)->setTime(6, 0, 0);
                }
            } elseif ($task->stage_code == 5) {
                if ($task->forming_before_date && $start->gt(Carbon::parse($task->forming_before_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->forming_before_date)->setTime(6, 0, 0);
                }
            } elseif ($task->stage_code == 5 || $task->stage_code == 6) {
                if ($task->coating_before_date && $start->gt(Carbon::parse($task->coating_before_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->coating_before_date)->setTime(6, 0, 0);
                }
            } elseif ($task->stage_code == 7) {
                if ($task->parkaging_before_date && $start->gt(Carbon::parse($task->parkaging_before_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->parkaging_before_date)->setTime(6, 0, 0);
                } elseif ($task->expired_packing_date && $start->gt(Carbon::parse($task->expired_packing_date)->setTime(6, 0, 0))) {
                    $overdueStart = Carbon::parse($task->expired_packing_date)->setTime(6, 0, 0);
                }
            }

            if ($overdueStart && $task->campaign_code) {
                $tardiness = $start->diffInMinutes($overdueStart);
                if (!isset($overdueCampaigns[$task->campaign_code]) || $overdueCampaigns[$task->campaign_code]['tardiness'] < $tardiness) {
                    $overdueCampaigns[$task->campaign_code] = [
                        'campaign_code' => $task->campaign_code,
                        'tardiness' => $tardiness,
                        'stage_code' => $task->stage_code
                    ];
                }
            }
        }

        $overdueArray = array_values($overdueCampaigns);
        usort($overdueArray, function ($a, $b) {
            return $b['tardiness'] <=> $a['tardiness'];
        });

        return $overdueArray;
    }

    /**
     * Nhóm 2b: Xếp lịch các stage_plan có ràng buộc cảnh báo NL/BB.
     * Chạy sau scheduleIntermediate, trước scheduleSensitiveProduct.
     * Lấy task chưa xếp lịch, có ít nhất 1 cột cảnh báo not null.
     * Sắp xếp theo ngày deadline chặt nhất (earliest deadline first) để tránh vi phạm.
     */
    public function scheduleWarningMR(int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null)
    {
        $tasks = DB::table('stage_plan as sp')
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.campaign_code',
                'sp.code',
                'sp.stage_code',
                'sp.tank',
                'sp.keep_dry',
                'sp.order_by',
                'sp.required_room_code',
                'sp.immediately',

                'plan_master.batch',
                'plan_master.is_val',
                'plan_master.code_val',
                'plan_master.expected_date',
                'plan_master.responsed_date',

                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',
                'plan_master.allow_weight_before_date',
                'plan_master.expired_material_date',
                'plan_master.expired_packing_date',
                'plan_master.preperation_before_date',
                'plan_master.blending_before_date',
                'plan_master.forming_before_date',
                'plan_master.coating_before_date',
                'plan_master.parkaging_before_date',

                'finished_product_category.product_name_id',
                'finished_product_category.market_id',
                'finished_product_category.finished_product_code',
                'finished_product_category.intermediate_code',
                'product_name.name',
                'market.code as market',
                'prev.start as prev_start',
            )
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
            ->leftJoin('stage_plan as prev', function ($join) {
                $join->on('prev.code', '=', 'sp.predecessor_code')
                    ->whereNotIn('prev.stage_code', [1, 2]);
            })
            ->where('sp.stage_code', $stageCode)
            ->where('sp.finished', 0)
            ->where('sp.not_schedule', 0)
            ->whereNotExists($this->laterStageStarted('sp'))
            ->where('sp.active', 1)
            ->whereNull('sp.start')
            ->whereNotNull('plan_master.after_weigth_date')
            ->where(function ($q) {
                // Chỉ sắp nếu predecessor đã có lịch hoặc không có predecessor (stage 3)
                $q->whereNotNull('prev.start')
                    ->orWhereNull('sp.predecessor_code');
            })
            // Chỉ lấy task có ít nhất 1 ràng buộc cảnh báo NL/BB not null
            ->where(function ($q) use ($stageCode) {
                $q->whereNotNull('plan_master.after_weigth_date')
                    ->orWhereNotNull('plan_master.allow_weight_before_date')
                    ->orWhereNotNull('plan_master.expired_material_date')
                    ->orWhereNotNull('plan_master.preperation_before_date')
                    ->orWhereNotNull('plan_master.blending_before_date')
                    ->orWhereNotNull('plan_master.forming_before_date')
                    ->orWhereNotNull('plan_master.coating_before_date');
                if (Stage::isPackaging($stageCode)) {
                    $q->orWhereNotNull('plan_master.after_parkaging_date')
                        ->orWhereNotNull('plan_master.expired_packing_date')
                        ->orWhereNotNull('plan_master.parkaging_before_date');
                }
            })
            ->where('sp.deparment_code', session('user.production_code'))
            // Sắp xếp: ưu tiên task có deadline chặt nhất trước (Earliest Deadline First)
            ->orderByRaw("
                LEAST(
                    COALESCE(plan_master.expired_material_date, '9999-12-31'),
                    COALESCE(plan_master.allow_weight_before_date, '9999-12-31'),
                    COALESCE(plan_master.preperation_before_date, '9999-12-31'),
                    COALESCE(plan_master.blending_before_date, '9999-12-31'),
                    COALESCE(plan_master.forming_before_date, '9999-12-31'),
                    COALESCE(plan_master.coating_before_date, '9999-12-31'),
                    COALESCE(plan_master.parkaging_before_date, '9999-12-31'),
                    COALESCE(plan_master.expired_packing_date, '9999-12-31')
                ) ASC
            ")
            ->orderBy('prev.start', 'asc')
            ->get();

        if (! $tasks->isNotEmpty()) {
            return;
        }

        $processedCampaigns = [];

        foreach ($tasks as $task) {

            if ($task->is_val === 1) {
                $waite_time = $waite_time_val_batch;
            } else {
                $waite_time = $waite_time_nomal_batch;
            }

            // ─── BƯỚC 1: Lower bound (operator '>') ───────────────────────────────────
            // Task phải bắt đầu SAU ngày có đủ NL / ngày được phép cân
            $start_date_effective = $start_date ? clone $start_date : null;

            $lowerBounds = array_filter([
                $task->after_weigth_date,
                $task->allow_weight_before_date,
            ]);

            foreach ($lowerBounds as $boundDate) {
                $bound = Carbon::parse($boundDate)->setTime(6, 0, 0);
                if ($start_date_effective === null || $bound->gt($start_date_effective)) {
                    $start_date_effective = $bound;
                }
            }

            // Bỏ BƯỚC 2: Không áp dụng Just-In-Time nữa để ưu tiên xếp khi có phòng trống sớm nhất


            if ($task->campaign_code === null) {

                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date_effective, null);
            } else {

                if (in_array($task->campaign_code, $processedCampaigns)) {
                    continue;
                }

                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');

                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date_effective, null);

                $processedCampaigns[] = $task->campaign_code;
            }
        }
    }

    public function scheduleIntermediate(int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null)
    {

        $tasks = DB::table('stage_plan as sp')
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.campaign_code',
                'sp.code',
                'sp.stage_code',
                'sp.campaign_code',
                'sp.tank',
                'sp.keep_dry',
                'sp.order_by',
                'sp.required_room_code',
                'sp.immediately',

                'plan_master.batch',
                'plan_master.is_val',
                'plan_master.code_val',
                'plan_master.expected_date',
                'plan_master.responsed_date',
                'plan_master.batch',

                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',
                'plan_master.allow_weight_before_date',

                'finished_product_category.product_name_id',
                'finished_product_category.market_id',
                'finished_product_category.finished_product_code',
                'finished_product_category.intermediate_code',
                'product_name.name',
                'market.code as market',
                'prev.start as prev_start',

            )
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
            ->leftJoin('stage_plan as prev', function ($join) {
                $join->on('prev.code', '=', 'sp.predecessor_code')
                    ->whereNotIn('prev.stage_code', [1, 2]);
            })
            ->where('sp.stage_code', $stageCode)
            ->where('sp.finished', 0)
            ->where('sp.not_schedule', 0)
            ->whereNotExists($this->laterStageStarted('sp'))
            ->where('sp.active', 1)
            ->whereNull('sp.start')
            ->whereNotNull('prev.start')
            ->whereNotNull('plan_master.after_weigth_date')
            ->when(Stage::isPackaging($stageCode), function ($q) {

                $q->whereNotNull('plan_master.after_parkaging_date');
            })
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderBy('prev.start', 'asc')
            ->get();

        if (! $tasks->isNotEmpty()) {

            return;
        }

        $processedCampaigns = [];
        // campaign đã xử lý

        foreach ($tasks as $task) {

            if ($task->is_val === 1) {

                $waite_time = $waite_time_val_batch;
            } else {

                $waite_time = $waite_time_nomal_batch;
            }

            if ($task->campaign_code === null) {

                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date, null);
            } else {

                if (in_array($task->campaign_code, $processedCampaigns)) {

                    continue;
                }

                // Gom nhóm campaign
                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');

                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date, null);

                // Đánh dấu campaign đã xử lý
                $processedCampaigns[] = $task->campaign_code;
            }

            // $this->order_by++;
        }
    }

    public function scheduleSensitiveProduct(int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null)
    {

        $tasks = DB::table('stage_plan as sp')
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.campaign_code',
                'sp.code',
                'sp.stage_code',
                'sp.campaign_code',
                'sp.tank',
                'sp.keep_dry',
                'sp.order_by',
                'sp.required_room_code',
                'sp.immediately',

                'plan_master.batch',
                'plan_master.is_val',
                'plan_master.code_val',
                'plan_master.expected_date',
                'plan_master.responsed_date',
                'plan_master.batch',

                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',
                'plan_master.allow_weight_before_date',

                'finished_product_category.product_name_id',
                'finished_product_category.market_id',
                'finished_product_category.finished_product_code',
                'finished_product_category.intermediate_code',
                'product_name.name',
                'market.code as market',

                'prev.start as prev_start',

                'intermediate_category.quarantine_total'   // lấy start của công đoạn trước
            )
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', 'intermediate_category.intermediate_code')
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
            ->leftJoin('stage_plan as prev', function ($join) {
                $join->on('prev.code', '=', 'sp.predecessor_code')
                    ->whereNotIn('prev.stage_code', [1, 2]);
            })
            ->where('sp.not_schedule', 0)
            ->whereNotExists($this->laterStageStarted('sp'))
            ->where('sp.stage_code', $stageCode)
            ->where('sp.finished', 0)
            ->where('sp.active', 1)
            ->where('intermediate_category.quarantine_total', '>', 0)
            ->whereNull('sp.start')
            ->whereNotNull('plan_master.after_weigth_date')
            ->when(Stage::isPackaging($stageCode), function ($q) {

                $q->whereNotNull('plan_master.after_parkaging_date');
            })
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderBy('prev.start', 'asc')
            ->get();

        if (! $tasks->isNotEmpty()) {

            return;
        }

        $processedCampaigns = [];
        // campaign đã xử lý

        foreach ($tasks as $task) {

            if ($task->is_val === 1) {

                $waite_time = $waite_time_val_batch;
            } else {

                $waite_time = $waite_time_nomal_batch;
            }

            $start_date_temp = $start_date;

            if ($task->campaign_code === null) {

                $startDate_responsed_date = Carbon::parse($task->responsed_date)->subDays((int) $task->quarantine_total);

                if ($startDate_responsed_date->gt($start_date)) {

                    $start_date_temp = $startDate_responsed_date;
                }

                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date_temp, null);
            } else {

                if (in_array($task->campaign_code, $processedCampaigns)) {

                    continue;
                }

                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');

                $startDate_responsed_date = Carbon::parse($task->responsed_date)->subDays((int) $task->quarantine_total);

                if ($startDate_responsed_date->gt($start_date)) {

                    $start_date_temp = $startDate_responsed_date;
                }

                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date_temp, null);

                // Đánh dấu campaign đã xử lý
                $processedCampaigns[] = $task->campaign_code;
            }

            // $this->order_by++;
        }
    }

    public function Auto_scheduler_Stage_Forward(int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null, ?int $promotionalFilter = null)
    {

        if ($this->prev_orderBy && $stageCode > 3) {

            $tasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',

                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',

                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',

                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market',

                    'prev.start as prev_start',

                    // 'intermediate_category.quarantine_total'   // lấy start của công đoạn trước
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                // ->leftJoin('intermediate_category', 'finished_product_category.intermediate_code', 'intermediate_category.intermediate_code')
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->leftJoin('stage_plan as prev', function ($join) {
                    $join->on('prev.code', '=', 'sp.predecessor_code')
                        ->whereNotIn('prev.stage_code', [1, 2]);
                })
                ->where('sp.stage_code', $stageCode)
                ->where('sp.finished', 0)
                ->where('sp.active', 1)
                ->whereNull('sp.start')
                ->where('sp.not_schedule', 0)
                ->whereNotExists($this->laterStageStarted('sp'))
                // ĐGTC chờ ĐGSC (công đoạn trước) có lịch, để xếp theo hình thức Online/Offline của phòng ĐGSC
                ->when($stageCode == Stage::SECONDARY_PACKAGING, fn($q) => $q->where(fn($w) => $w->whereNull('sp.predecessor_code')
                    ->orWhereExists(fn($e) => $e->select(DB::raw(1))->from('stage_plan as pre10')
                        ->whereColumn('pre10.code', 'sp.predecessor_code')
                        ->where(fn($x) => $x->whereNotNull('pre10.start')->orWhere('pre10.finished', 1)))))
                ->whereNotNull('plan_master.after_weigth_date')
                ->when($promotionalFilter !== null, function ($q) use ($promotionalFilter) {
                    $q->where('plan_master.promotional_products', $promotionalFilter);
                })
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('prev.start', 'asc')
                ->get();
        } else {

            $tasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',

                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',
                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',

                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market',
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->where('sp.stage_code', $stageCode)
                ->where('sp.finished', 0)
                ->where('sp.active', 1)
                ->whereNull('sp.start')
                ->where('sp.not_schedule', 0)
                ->whereNotExists($this->laterStageStarted('sp'))
                // ĐGTC chờ ĐGSC (công đoạn trước) có lịch, để xếp theo hình thức Online/Offline của phòng ĐGSC
                ->when($stageCode == Stage::SECONDARY_PACKAGING, fn($q) => $q->where(fn($w) => $w->whereNull('sp.predecessor_code')
                    ->orWhereExists(fn($e) => $e->select(DB::raw(1))->from('stage_plan as pre10')
                        ->whereColumn('pre10.code', 'sp.predecessor_code')
                        ->where(fn($x) => $x->whereNotNull('pre10.start')->orWhere('pre10.finished', 1)))))
                ->whereNotNull('plan_master.after_weigth_date')
                ->when(Stage::isPackaging($stageCode), function ($q) {

                    $q->whereNotNull('plan_master.after_parkaging_date');
                })
                ->when($promotionalFilter !== null, function ($q) use ($promotionalFilter) {
                    $q->where('plan_master.promotional_products', $promotionalFilter);
                })
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('order_by', 'asc')
                ->get();
        }


        //Log::info(['tasks' => $tasks]);
        //return;

        $processedCampaigns = [];
        // campaign đã xử lý

        foreach ($tasks as $task) {

            if ($task->is_val === 1) {

                $waite_time = $waite_time_val_batch;
            } else {

                $waite_time = $waite_time_nomal_batch;
            }

            if ($task->campaign_code === null) {

                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date, null);
            } else {

                if (in_array($task->campaign_code, $processedCampaigns)) {

                    continue;
                }

                // Gom nhóm campaign
                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');

                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date, null);

                // Đánh dấu campaign đã xử lý
                $processedCampaigns[] = $task->campaign_code;
            }

            // $this->order_by++;
        }
    }

    public function scheduleWeightStage(?Carbon $start_date = null)
    {

        $start_date = $start_date ?? now();

        $tasks = DB::table('stage_plan as sp')
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.product_caterogy_id',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.campaign_code',
                'sp.code',
                'sp.stage_code',
                'sp.weigh_index',
                'sp.campaign_code',
                'sp.tank',
                'sp.keep_dry',
                'sp.order_by',
                'sp.required_room_code',
                'sp.immediately',

                'plan_master.batch',
                'plan_master.is_val',
                'plan_master.code_val',
                'plan_master.expected_date',
                'plan_master.batch',

                'plan_master.after_weigth_date',
                'plan_master.after_parkaging_date',
                'plan_master.allow_weight_before_date',
                'plan_master.expired_material_date',

                'finished_product_category.product_name_id',
                'finished_product_category.market_id',
                'finished_product_category.finished_product_code',
                'finished_product_category.intermediate_code',
                'product_name.name',
                'market.code as market',

                'next.start as next_start',

            )
            ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
            ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
            ->leftJoin('finished_product_category', function ($join) {
                $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                    ->where('plan_list.type', '=', 1);
            })
            ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
            ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
            ->leftJoin('stage_plan as next', 'next.code', '=', 'sp.nextcessor_code')
            ->where('sp.active', 1)
            ->where('sp.not_schedule', 0)
            ->whereNotExists($this->laterStageStarted('sp'))
            ->where('next.active', 1)
            ->whereIn('sp.stage_code', [1,  2])
            ->whereNull('sp.start')
            ->where('sp.finished', 0)
            ->where('next.finished', 0)
            ->whereNotNull('next.start')
            ->where('next.start', '>', now())
            ->whereNotNull('plan_master.after_weigth_date')
            ->where('sp.deparment_code', session('user.production_code'))
            ->orderByRaw('CASE WHEN plan_master.expired_material_date IS NOT NULL OR plan_master.allow_weight_before_date IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('next.start', 'asc')
            // Cân NL nhiều lần: các lần của cùng lô liền nhau, lần nhỏ trước (lần sau xếp liền lần trước nếu cùng phòng)
            ->orderBy('sp.plan_master_id', 'asc')
            ->orderBy('sp.weigh_index', 'asc')
            ->get();

        $this->processed_stage_code_Id = [];

        // $processedcampaigns = [];
        foreach ($tasks as $task) {

            if ($task->campaign_code === null) {

                $this->scheduleweight($task, 0, false, $start_date);
            } else {

                // if (in_array($task->campaign_code . $task->stage_code , $processedcampaigns)) {continue;}
                if (in_array($task->id, $this->processed_stage_code_Id)) {

                    continue;
                }

                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->whereNotIn('id', $this->processed_stage_code_Id)->where('stage_code', $task->stage_code)
                    // Cân NL nhiều lần: chiến dịch gộp theo từng lần cân (định mức riêng), không gộp lần 1 với lần 2
                    ->filter(fn($t) => (int) ($t->weigh_index ?? 1) === (int) ($task->weigh_index ?? 1))
                    ->sortBy('batch');

                $this->scheduleweight($campaignTasks, 0, true, $start_date);

                // $processedCampaigns[] = $task->campaign_code . $task->stage_code;
            }
        }
    }

    public function scheduleLine(string $required_room, array $stage_plan_ids, int $stageCode, int $waite_time_nomal_batch = 0, int $waite_time_val_batch = 0, ?Carbon $start_date = null)
    {

        if ($this->prev_orderBy && $stageCode >= 4) {

            $tasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',

                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',

                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',

                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market',

                    'prev.start as prev_start'   // lấy start của công đoạn trước
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->leftJoin('stage_plan as prev', function ($join) {
                    $join->on('prev.code', '=', 'sp.predecessor_code')
                        ->whereNotIn('prev.stage_code', [1, 2]);
                })
                ->whereNotNull('prev.start')
                ->where('sp.not_schedule', 0)
                ->whereNotExists($this->laterStageStarted('sp'))
                ->whereIn('sp.id', $stage_plan_ids)
                ->whereNotNull('plan_master.after_weigth_date')
                ->when(Stage::isPackaging($stageCode), function ($q) {

                    $q->whereNotNull('plan_master.after_parkaging_date');
                })
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('prev.start', 'asc')
                ->get();
        } else {

            $tasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',
                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',

                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',

                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market'
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->whereIn('sp.id', $stage_plan_ids)
                ->whereNotNull('plan_master.after_weigth_date')
                ->when(Stage::isPackaging($stageCode), function ($q) {

                    $q->whereNotNull('plan_master.after_parkaging_date');
                })
                ->when($stageCode >= 4, function ($query) {

                    $query->leftJoin('stage_plan as prev', function ($join) {
                        $join->on('prev.code', '=', 'sp.predecessor_code')
                            ->whereNotIn('prev.stage_code', [1, 2]);
                    })
                        ->whereNotNull('prev.start');
                })
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('sp.order_by_line', 'asc')
                ->get();
        }

        $processedCampaigns = [];
        // campaign đã xử lý

        foreach ($tasks as $task) {

            if ($task->is_val === 1) {

                $waite_time = $waite_time_val_batch;
            } else {

                $waite_time = $waite_time_nomal_batch;
            }

            if ($task->campaign_code === null) {

                $this->sheduleNotCampaing($task, $stageCode, $waite_time, $start_date, $required_room);
            } else {

                if (in_array($task->campaign_code, $processedCampaigns)) {

                    continue;
                }

                // Gom nhóm campaign
                $campaignTasks = $tasks->where('campaign_code', $task->campaign_code)->sortBy('batch');

                $this->scheduleCampaign($campaignTasks, $stageCode, $waite_time, $start_date, $required_room);

                // Đánh dấu campaign đã xử lý
                $processedCampaigns[] = $task->campaign_code;
            }

            $this->order_by++;
        }
    }

    /**
     * Điều kiện loại công đoạn mà công đoạn SAU nó trên dòng chảy của lô đã nhận phòng hoặc đã
     * hoàn thành (vd bấm Nhận phòng thử nghiệm, ghi nhận sai lô): hàng đã đi qua nên không sắp
     * lịch tự động công đoạn này nữa, kể cả khi dòng vẫn còn.
     *
     * "Sau" đi theo liên kết công đoạn kế tiếp (nextcessor_code), không theo số công đoạn: Cân NL
     * khác (2) đi thẳng tới Bao phim (6) nên chỉ bị loại khi BP / ĐG đã chạy, không phải khi PC
     * đã chạy. Từ công đoạn kế tiếp trở đi (3 → 7) dòng chảy là tuyến tính nên xét mọi công đoạn
     * có số ≥ công đoạn kế tiếp của cùng lô (lô con đóng gói thì là lô của dòng kế tiếp).
     */
    protected function laterStageStarted(string $alias): \Closure
    {
        return function ($q) use ($alias) {
            $q->select(DB::raw(1))
                ->from('stage_plan as next_sp')
                ->join('stage_plan as later_sp', function ($join) {
                    $join->on('later_sp.plan_master_id', '=', 'next_sp.plan_master_id')
                        ->on('later_sp.stage_code', '>=', 'next_sp.stage_code');
                })
                ->whereColumn('next_sp.code', $alias . '.nextcessor_code')
                ->where('next_sp.active', 1)
                ->whereIn('later_sp.stage_code', Stage::PRODUCTION)
                ->where('later_sp.active', 1)
                ->where(fn($w) => $w->where('later_sp.finished', 1)->orWhereNotNull('later_sp.actual_start'));
        };
    }

    /**
     * Mốc sớm nhất bổ sung cho một lô khi sắp lịch tự động, mặc định không có.
     * Plugin Kiểm soát tồn BTP (app/Plugins/WipControl) ghi đè hàm này để lùi
     * đầu nguồn của các lô làm tồn bán thành phẩm vượt giới hạn.
     */
    protected function extraEarliestStart($task): ?Carbon
    {
        return null;
    }

    /** @var array<string, object>|null code ĐGSC (chung cho cả nhóm chia lô) => dòng In Bao Bì chưa in của phân xưởng, nạp 1 lần mỗi lượt sắp lịch */
    protected ?array $pendingPrintRows = null;

    /**
     * Lô phải In Bao Bì (11): ĐGSC bắt đầu sau khi in xong ít nhất 1 ngày (PrintPackagingScheduler::LEAD_MIN). In BB đã có
     * lịch → tính từ giờ kết thúc in; chưa có lịch → chừa đủ thời gian in (định mức In BB nhanh nhất) tính từ ngày có đủ BB /
     * ngày bắt đầu sắp lịch, phần xếp chỗ in do schedulePrintPackaging() làm sau cùng. Chưa có định mức In BB thì không ràng
     * buộc (sẽ cảnh báo).
     */
    protected function printPackagingReady($task, ?Carbon $start_date): ?Carbon
    {
        if ((int) ($task->stage_code ?? 0) !== Stage::PRIMARY_PACKAGING) {
            return null;
        }

        $this->pendingPrintRows ??= DB::table('stage_plan as s')
            ->join('plan_master as pm', 'pm.id', '=', 's.plan_master_id')
            ->join('finished_product_category as fpc', 'fpc.id', '=', 's.product_caterogy_id')
            ->where('s.stage_code', Stage::PRINT_PACKAGING)
            ->where('s.deparment_code', session('user.production_code'))
            ->where('s.active', 1)
            ->where('s.finished', 0)
            ->select('s.nextcessor_code', 's.end', 'pm.after_parkaging_date')
            ->selectSub(
                DB::table('quota as q')->join('room as r', 'r.id', '=', 'q.room_id')
                    ->whereColumn('q.intermediate_code', 'fpc.intermediate_code')
                    ->whereColumn('q.finished_product_code', 'fpc.finished_product_code')
                    ->where('q.stage_code', Stage::PRINT_PACKAGING)->where('q.active', 1)
                    ->where('r.active', 1)->where('r.print_packaging', 1)
                    ->selectRaw('MIN(TIME_TO_SEC(q.p_time) + TIME_TO_SEC(q.m_time))'),
                'print_seconds'
            )
            ->get()->keyBy('nextcessor_code')->all();

        $row = $this->pendingPrintRows[$task->code] ?? null;
        if (! $row) {
            return null;
        }
        if ($row->end) {
            return Carbon::parse($row->end)->addSeconds(PrintPackagingScheduler::LEAD_MIN);
        }
        if (! $row->print_seconds) {
            return null;
        }

        $from = collect([Carbon::now(), $start_date, $row->after_parkaging_date ? Carbon::parse($row->after_parkaging_date) : null])
            ->filter()->max()->copy();
        // Làm tròn lên 15 phút theo lưới Gantt
        $ts = $from->addSeconds((int) $row->print_seconds + PrintPackagingScheduler::LEAD_MIN)->getTimestamp();

        return Carbon::createFromTimestamp((int) (ceil($ts / 900) * 900), config('app.timezone'));
    }

    /**
     * Công đoạn tách nhiều lần (08/12/2026, App\Support\WeighSplit): weigh_index dùng để tra định mức của $task
     * (Cân NL / PC / THT theo lần, công đoạn khác luôn 1). Task chưa select sp.weigh_index thì đọc từ DB.
     */
    protected function quotaIndexOf($task): int
    {
        if (! WeighSplit::isSplitStage($task->stage_code ?? 0)) {
            return 1;
        }
        if (! isset($task->weigh_index)) {
            $task->weigh_index = (int) (DB::table('stage_plan')->where('id', $task->id)->value('weigh_index') ?? 1);
        }

        return WeighSplit::quotaIndex($task->stage_code, $task->weigh_index);
    }

    /**
     * Nhóm công đoạn trước: chính dòng predecessor_code, hoặc - khi công đoạn trước tách SONG SONG (Cân NL; PC / THT khai
     * song song ở danh mục BTP) - mọi lần cùng lô, cùng công đoạn, cùng nextcessor_code (WeighSplit::siblingQuery).
     * Công đoạn sau chờ xong TẤT CẢ các lần (user 08/12/2026), predecessor_code chỉ trỏ được 1 lần nên phải gom.
     * Nối tiếp (THT1 → THT2): mỗi lần có nextcessor riêng nên nhóm chỉ có chính dòng đó.
     */
    protected function predecessorGroup(?string $predCode): Collection
    {
        if (! $predCode) {
            return collect();
        }
        $cols = ['id', 'code', 'plan_master_id', 'stage_code', 'nextcessor_code', 'start', 'end', 'finished'];
        $pred = DB::table('stage_plan')->where('code', $predCode)->first($cols);
        if (! $pred) {
            return collect();
        }
        if ($siblings = WeighSplit::siblingQuery($pred)) {
            $group = $siblings->get($cols);
            if ($group->count() > 1) {
                return $group;
            }
        }

        return collect([$pred]);
    }

    /** parallelNextIds() cho danh sách mã công đoạn sau (xếp nối chiến dịch): thêm mã các lần song song còn lại */
    protected function withParallelNextCodes($codes): Collection
    {
        $codes = collect($codes)->filter()->unique()->values();
        if ($codes->isEmpty()) {
            return $codes;
        }
        $rows = DB::table('stage_plan')
            ->whereIn('code', $codes->all())
            ->whereIn('stage_code', array_keys(WeighSplit::STAGES))
            ->where('active', 1)
            ->whereNotNull('predecessor_code')
            ->get(['plan_master_id', 'stage_code', 'predecessor_code'])
            ->unique(fn ($r) => $r->plan_master_id . '_' . $r->stage_code . '_' . $r->predecessor_code);
        if ($rows->isEmpty()) {
            return $codes;
        }
        $extra = DB::table('stage_plan')
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNull('start')
            ->where(function ($q) use ($rows) {
                foreach ($rows as $r) {
                    $q->orWhere(fn ($w) => $w->where('plan_master_id', $r->plan_master_id)
                        ->where('stage_code', $r->stage_code)->where('predecessor_code', $r->predecessor_code));
                }
            })
            ->pluck('code');

        return $codes->merge($extra)->unique()->values();
    }

    /**
     * Các lần SONG SONG khác của công đoạn tách cùng nhóm với $next (cùng lô, cùng công đoạn, cùng predecessor_code),
     * chưa có lịch. Lõi xếp nối chuỗi chỉ đi theo nextcessor_code (mọi lần công đoạn trước trỏ lần ĐẦU công đoạn sau)
     * nên THT2 song song không được ai nối tới - xếp kèm ngay sau THT1 để THT2 không bị dồn tới lượt quét công đoạn 4.
     * Nối tiếp: THT2 có predecessor là THT1 (khác THT1) nên không thuộc nhóm.
     */
    protected function parallelNextIds($next): array
    {
        if (! $next || ! WeighSplit::isSplitStage($next->stage_code ?? 0) || empty($next->predecessor_code)) {
            return [];
        }

        return DB::table('stage_plan')
            ->where('plan_master_id', $next->plan_master_id)
            ->where('stage_code', (int) $next->stage_code)
            ->where('predecessor_code', $next->predecessor_code)
            ->where('code', '!=', $next->code)
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNull('start')
            ->orderBy('weigh_index')
            ->pluck('id')
            ->all();
    }

    /** Dòng ĐGSC (công đoạn trước của ĐGTC) với các cột cần cho PackagingFlow::readyTime() */
    protected function primaryPackagingRow(?string $code)
    {
        return $code ? DB::table('stage_plan')->where('code', $code)
            ->first(['id', 'code', 'stage_code', 'start', 'end', 'actual_start', 'actual_end', 'finished', 'resourceId']) : null;
    }

    /**
     * ĐGTC (10) có ĐGSC (7) nằm ở phòng Offline: lõi KHÔNG tự xếp, người lập lịch sắp riêng (user 10/12/2026).
     * ĐGSC chưa có phòng → không chặn ở đây (lô chưa đủ điều kiện xếp theo luật thường).
     */
    protected function offlineSecondaryPending($task): bool
    {
        if ((int) data_get($task, 'stage_code') !== Stage::SECONDARY_PACKAGING || ! data_get($task, 'predecessor_code')) {
            return false;
        }
        $pred = $this->primaryPackagingRow(data_get($task, 'predecessor_code'));

        return $pred && (int) $pred->stage_code === Stage::PRIMARY_PACKAGING && $pred->resourceId
            && ! PackagingFlow::isOnline($pred->resourceId);
    }

    /**
     * Sắp lịch thủ công ĐGSC ở phòng Online → ĐGTC nối sau đặt CÙNG GIỜ (user 10/12/2026): bắt đầu / kết thúc sản xuất
     * y như ĐGSC, vệ sinh theo định mức khu ĐGTC (VS-I → C1, VS-II → C2; không có định mức thì lấy như ĐGSC).
     * Khu: khu liên kết với phòng ĐGSC (ưu tiên khu ĐGTC đang ở, rồi khu còn trống giờ đó); chưa liên kết thì giữ khu
     * đang ở hoặc khu ĐGTC có định mức. Phòng Offline: không đụng, ĐGTC sắp riêng.
     * Bỏ qua ĐGTC đã Nhận phòng / hoàn thành. Trả danh sách cảnh báo cho người dùng.
     *
     * @param  int[]  $primaryIds  id dòng ĐGSC vừa sắp / dời
     * @return string[]
     */
    protected function syncOnlineSecondary(array $primaryIds, $reason = null): array
    {
        $reason = is_string($reason) && $reason !== '' ? $reason : null;
        $warnings = [];
        $primaryIds = array_values(array_unique(array_filter(array_map('intval', $primaryIds))));
        if (! $primaryIds) {
            return $warnings;
        }

        $rows = DB::table('stage_plan')
            ->whereIn('id', $primaryIds)
            ->where('stage_code', Stage::PRIMARY_PACKAGING)
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNotNull('start')->whereNotNull('end')->whereNotNull('resourceId')
            ->whereNotNull('nextcessor_code')
            ->orderBy('start')
            ->get();

        // Ghép trước mọi cặp ĐGSC Online → ĐGTC để biết các ĐGTC sẽ dời trong lượt này
        $pairs = [];
        foreach ($rows as $row) {
            if (! PackagingFlow::isOnline($row->resourceId)) {
                continue;
            }

            $sec = DB::table('stage_plan as sp')
                ->leftJoin('finished_product_category as fpc', 'fpc.id', '=', 'sp.product_caterogy_id')
                ->where('sp.code', $row->nextcessor_code)
                // Lô con chia thị trường dùng CHUNG mã với lô chính (vd 13294_10 có 4 dòng) → phải cùng plan_master
                ->where('sp.plan_master_id', $row->plan_master_id)
                ->where('sp.stage_code', Stage::SECONDARY_PACKAGING)
                ->where('sp.active', 1)
                // Mã dòng có thể trùng (dữ liệu nhân bản 7→10): chỉ lấy dòng chưa Nhận phòng / chưa hoàn thành
                ->where('sp.finished', 0)
                ->whereNull('sp.actual_start')
                ->select('sp.*', 'fpc.intermediate_code as q_intermediate', 'fpc.finished_product_code as q_finished')
                ->orderByDesc('sp.id')
                ->first();
            if ($sec && ! isset($pairs[$sec->id])) {
                $pairs[$sec->id] = [$row, $sec];
            }
        }
        // ĐGTC chưa dời trong lượt này: giờ đang lưu là giờ CŨ, không tính là khu bận
        // (dời cả chiến dịch: ĐGTC lô 1 giờ mới chồng giờ cũ của ĐGTC lô 2 → từng báo trùng giả / nhảy khu)
        $pendingSecIds = array_keys($pairs);

        foreach ($pairs as [$row, $sec]) {
            $pendingSecIds = array_values(array_diff($pendingSecIds, [$sec->id]));

            $quotaOf = fn ($roomId) => $this->findQuota($sec->q_intermediate, $sec->q_finished, $roomId, Stage::SECONDARY_PACKAGING);

            $linked = PackagingFlow::linkedSecondaryRooms($row->resourceId);
            if (! $linked) {
                $curIsSecondary = $sec->resourceId
                    && (int) DB::table('room')->where('id', $sec->resourceId)->value('stage_code') === Stage::SECONDARY_PACKAGING;
                $linked = $curIsSecondary ? [(int) $sec->resourceId] : DB::table('quota')
                    ->where('stage_code', Stage::SECONDARY_PACKAGING)->where('active', 1)
                    ->where('intermediate_code', $sec->q_intermediate)->where('finished_product_code', $sec->q_finished)
                    ->where('deparment_code', $sec->deparment_code)
                    ->pluck('room_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            }
            $roomCode = fn ($id) => DB::table('room')->where('id', $id)->value('code') ?: $id;
            $lotName = trim(($sec->title ?: $row->title) ?? $row->code);
            if (! $linked) {
                $warnings[] = "{$lotName}: phòng ĐGSC {$roomCode($row->resourceId)} (Online) chưa liên kết khu ĐGTC nào và chưa có định mức ĐGTC - chưa xếp được ĐGTC.";
                continue;
            }

            // Khu đang ở lên đầu, rồi khu có định mức
            usort($linked, fn ($a, $b) => [(int) ($a !== (int) $sec->resourceId), (int) ! $quotaOf($a)]
                <=> [(int) ($b !== (int) $sec->resourceId), (int) ! $quotaOf($b)]);

            $start = Carbon::parse($row->start);
            $end = Carbon::parse($row->end);
            $cleanType = $row->title_clearning ?: 'VS-II';
            $cleanMinutes = function ($roomId) use ($quotaOf, $cleanType, $row) {
                $q = $quotaOf($roomId);
                if ($q) {
                    return (float) ($cleanType === 'VS-II' ? $q->C2_time_minutes : $q->C1_time_minutes);
                }

                return ($row->start_clearning && $row->end_clearning)
                    ? Carbon::parse($row->start_clearning)->diffInSeconds(Carbon::parse($row->end_clearning)) / 60 : 0;
            };
            $busy = fn ($roomId, Carbon $to) => DB::table('stage_plan')
                ->where('resourceId', $roomId)
                ->where('stage_code', Stage::SECONDARY_PACKAGING)
                ->where('active', 1)
                ->where('id', '!=', $sec->id)
                ->when($pendingSecIds, fn ($q) => $q->whereNotIn('id', $pendingSecIds))
                ->where('start', '<', $to)
                ->whereRaw('COALESCE(end_clearning, end) > ?', [$start])
                ->exists();

            $roomId = null;
            foreach ($linked as $cand) {
                $to = $end->copy()->addSeconds((int) round($cleanMinutes($cand) * 60));
                if (! $busy($cand, $to)) {
                    $roomId = $cand;
                    break;
                }
            }
            if (! $roomId) {
                $roomId = $linked[0];
                $warnings[] = "{$lotName}: khu ĐGTC {$roomCode($roomId)} đang có lô khác cùng giờ - vẫn xếp cùng giờ ĐGSC, vui lòng kiểm tra trùng lịch.";
            }

            $endClean = $end->copy()->addSeconds((int) round($cleanMinutes($roomId) * 60));

            DB::table('stage_plan')->where('id', $sec->id)->update([
                'start' => $start,
                'end' => $end,
                'start_clearning' => $end,
                'end_clearning' => $endClean,
                'title_clearning' => $cleanType,
                'resourceId' => $roomId,
                'title' => $sec->title ?: $row->title,
                'schedualed' => 1,
                'schedualed_by' => session('user')['fullName'] ?? 'System',
                'schedualed_at' => now(),
            ]);

            $updated = DB::table('stage_plan')->where('id', $sec->id)->first();
            if ($updated && (int) $updated->submit === 1) {
                StagePlanHistory::record($updated, $reason ?? 'ĐGTC Online theo ĐGSC');
                DB::table('stage_plan')->where('id', $sec->id)->update(['submit' => 0]);
            }
            LeadConfirmation::reset($sec->id);
        }

        // ĐGSC phòng Offline bị dời trễ → ĐGTC Offline bắt đầu trước khi ĐGSC xong thì TỰ ĐẨY LÙI (user 14/12/2026)
        return array_merge($warnings, app(OfflineSecondaryService::class)->push(null, $rows->pluck('id')->all(), $reason));
    }

    /**
     * ĐGTC (10) có công đoạn trước là ĐGSC (7) đã có phòng: chỉ giữ các khu ĐGTC liên kết với phòng ĐGSC đó
     * (room_links). Phòng ĐGSC chưa liên kết, hoặc khu liên kết chưa có định mức → giữ nguyên danh sách.
     */
    protected function filterLinkedSecondaryRooms($rooms, $task)
    {
        if ((int) ($task->stage_code ?? 0) !== Stage::SECONDARY_PACKAGING || empty($task->predecessor_code) || ! $rooms || $rooms->isEmpty()) {
            return $rooms;
        }
        $pred = $this->primaryPackagingRow($task->predecessor_code);
        if (! $pred || (int) $pred->stage_code !== Stage::PRIMARY_PACKAGING || ! $pred->resourceId) {
            return $rooms;
        }
        $linked = PackagingFlow::linkedSecondaryRooms($pred->resourceId);
        if (! $linked) {
            return $rooms;
        }
        $filtered = $rooms->filter(fn ($r) => in_array((int) $r->room_id, $linked, true))->values();

        return $filtered->isEmpty() ? $rooms : $filtered;
    }

    /**
     * Mốc start_date truyền cho công đoạn kế tiếp khi xếp nối chuỗi: ĐGSC Online → ĐGTC bắt đầu cùng ĐGSC
     * nên truyền giờ bắt đầu; còn lại truyền giờ kết thúc như cũ.
     */
    protected function chainStartDate($stageCode, $nextStageCode, $roomId, Carbon $start, Carbon $end): Carbon
    {
        return PackagingFlow::isPrimaryToSecondary($stageCode, $nextStageCode) && PackagingFlow::isOnline($roomId)
            ? $start->copy()
            : $end->copy();
    }

    /**
     * Công đoạn tách nhiều lần: $task chưa được xếp vì công đoạn trước chưa có lịch đủ -
     * THT2 chờ THT1 (nối tiếp, cùng công đoạn) / THT chờ mọi lần PC (song song).
     * Khi lần còn thiếu được xếp, lõi xếp tiếp công đoạn sau theo nextcessor_code nên $task sẽ được xếp lúc đó.
     * Không áp cho công đoạn trước là Cân (1, 2): cân được xếp NGƯỢC theo công đoạn sau. Lô không tách giữ nguyên cách cũ.
     */
    protected function splitPredecessorPending($task): bool
    {
        if (empty($task->predecessor_code)) {
            return false;
        }
        $group = $this->predecessorGroup($task->predecessor_code);
        $pred = $group->firstWhere('code', $task->predecessor_code);
        if (! $pred || in_array((int) $pred->stage_code, [1, 2], true)) {
            return false;
        }
        $sequential = (int) $pred->stage_code === (int) ($task->stage_code ?? 0);
        if (! $sequential && $group->count() < 2) {
            return false;
        }

        return $group->contains(fn ($r) => empty($r->end) && ! $r->finished);
    }

    protected function sheduleNotCampaing($task, $stageCode, int $waite_time = 0, ?Carbon $start_date = null, ?string $Line = null)
    {
        // Công đoạn tách nhiều lần: THT2 có thể vừa được xếp nối theo THT1 trong cùng lượt (cùng công đoạn) → không xếp lại;
        // công đoạn trước chưa đủ lịch thì chờ (xem splitPredecessorPending)
        if (DB::table('stage_plan')->where('id', $task->id)->whereNotNull('start')->exists()
            || $this->splitPredecessorPending($task)
            // ĐGTC sau ĐGSC phòng Offline: sắp riêng (thủ công), lõi không tự xếp
            || $this->offlineSecondaryPending($task)) {
            return;
        }

        $pm = DB::table('plan_master')->where('id', $task->plan_master_id)->first();
        if ($pm && $pm->main_parkaging_id != $pm->id) {
            return; // Là lô con, sẽ được xếp lịch cùng lô mẹ
        }

        $mySubs = DB::table('stage_plan')
            ->join('plan_master', 'stage_plan.plan_master_id', '=', 'plan_master.id')
            ->where('plan_master.main_parkaging_id', $task->plan_master_id)
            ->where('stage_plan.plan_master_id', '!=', $task->plan_master_id)
            ->where('stage_plan.stage_code', $stageCode)
            ->where('stage_plan.finished', 0)
            ->whereNull('stage_plan.start')
            ->select('stage_plan.*', 'plan_master.main_parkaging_id as pm_main_id')
            ->orderBy('plan_master.id')
            ->get();

        if ($mySubs->isNotEmpty()) {
            $familyTasks = collect([$task])->concat($mySubs);
            return $this->scheduleCampaign($familyTasks, $stageCode, $waite_time, $start_date, $Line, 0);
        }

        $now = Carbon::now();

        $minute = $now->minute;

        $roundedMinute = ceil($minute / 15) * 15;

        if ($roundedMinute == 60) {

            $now->addHour();

            $roundedMinute = 0;
        }

        $now->minute($roundedMinute)->second(0)->microsecond(0);

        // Gom tất cả candidate time vào 1 mảng
        $candidates[] = $now;

        $candidates[] = $start_date;

        // nếu có after_weigth_date
        if ($stageCode <= 6) {

            if (! empty($task->after_weigth_date)) {

                $candidates[] = Carbon::parse($task->after_weigth_date);
            }

            if (! empty($task->allow_weight_before_date)) {

                $candidates[] = Carbon::parse($task->allow_weight_before_date);
            }
        } else {

            if (! empty($task->after_parkaging_date)) {

                $candidates[] = Carbon::parse($task->after_parkaging_date);
            }
        }

        if ($extraEarliest = $this->extraEarliestStart($task)) {

            $candidates[] = $extraEarliest;
        }

        if ($printReady = $this->printPackagingReady($task, $start_date)) {

            $candidates[] = $printReady;
        }

        if ($task->predecessor_code != null) {

            // Công đoạn trước tách song song (PC1, PC2...): lấy giờ xong muộn nhất của mọi lần
            $predGroup = $this->predecessorGroup($task->predecessor_code);

            $predRow = $predGroup->firstWhere('code', $task->predecessor_code);

            if ($predRow && PackagingFlow::isPrimaryToSecondary($predRow->stage_code, $task->stage_code)) {

                // ĐGSC → ĐGTC: Online bắt đầu cùng ĐGSC, Offline sau khi ĐGSC xong; không thời gian chờ
                if ($ready = PackagingFlow::readyTime($this->primaryPackagingRow($task->predecessor_code))) {
                    $candidates[] = $ready;
                }
            } elseif ($predGroup->isNotEmpty()) {

                // THT2 nối THT1 (cùng công đoạn): không áp thời gian chờ giữa 2 công đoạn
                $sameStage = (int) ($predRow->stage_code ?? 0) === (int) $task->stage_code;

                $candidates[] = Carbon::parse($predGroup->pluck('end')->filter()->max())->addMinutes($sameStage ? 0 : $waite_time);
            }
        }

        // Lấy max
        $earliestStart = collect($candidates)->max();

        // chọn phòng sx
        if ($task->required_room_code != null || $Line != null) {

            if ($task->required_room_code != null) {

                $room_code = $task->required_room_code;
            } else {

                $room_code = $Line;
            }

            $room_id = DB::table('room')->where('code', $room_code)->value('id');

            $rooms = DB::table('quota')->select(
                'room_id',
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
            )
                ->when($task->stage_code <= 6, function ($query) use ($task) {

                    return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                }, function ($query) use ($task) {

                    return $query->where('finished_product_code', $task->finished_product_code)
                        ->where('intermediate_code', $task->intermediate_code);
                })
                ->where('room_id', $room_id)
                ->get();
        } else {

            if ($task->code_val !== null && $task->stage_code == 3 && isset($parts[1]) && $parts[1] > 1) {

                $code_val_first = $parts[0] . '_1';

                $room_id_first = DB::table('stage_plan as sp')
                    ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                    ->where('code_val', $code_val_first)
                    ->where('stage_code', $task->stage_code)
                    ->first();

                if ($room_id_first) {

                    $rooms = DB::table('quota')
                        ->select(
                            'room_id',
                            DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                            DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                        )
                        ->when($task->stage_code <= 6, function ($query) use ($task) {

                            return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                        }, function ($query) use ($task) {

                            return $query->where('finished_product_code', $task->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('room_id', $room_id_first->resourceId)
                        ->get();
                } else {

                    $rooms = DB::table('quota')->select(
                        'room_id',
                        DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                        DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                    )
                        ->when($task->stage_code <= 6, function ($query) use ($task) {

                            return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                        }, function ($query) use ($task) {

                            return $query->where('finished_product_code', $task->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $task->stage_code)
                        ->get();
                }
            } elseif ($task->code_val !== null && $task->stage_code > 3 && isset($parts[1]) && $parts[1] > 1) {

                $code_val_first = $parts[0];

                $room_id_first = DB::table('stage_plan as sp')
                    ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                    ->where(DB::raw("SUBSTRING_INDEX(pm.code_val, '_', 1)"), '=', $parts[0])
                    ->where('sp.stage_code', $task->stage_code)
                    ->whereNotNull('start')
                    ->get();

                if ($room_id_first) {

                    $rooms = DB::table('quota')
                        ->select(
                            'room_id',
                            DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                            DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                        )
                        ->when($task->stage_code <= 6, function ($query) use ($task) {

                            return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                        }, function ($query) use ($task) {

                            return $query->where('finished_product_code', $task->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $task->stage_code)
                        ->get();

                    if ($rooms->count() > $room_id_first->count()) {

                        foreach ($room_id_first as $first) {

                            $rooms = $rooms->where('room_id', '!=', $first->resourceId);
                        }
                    }
                } else {

                    $rooms = DB::table('quota')->select(
                        'room_id',
                        DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                        DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                    )
                        ->when($task->stage_code <= 6, function ($query) use ($task) {

                            return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                        }, function ($query) use ($task) {

                            return $query->where('finished_product_code', $task->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $task->stage_code)
                        ->get();
                }
            } else {

                $rooms = DB::table('quota')->select(
                    'room_id',
                    DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                    DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                    DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                    DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                )
                    ->when($task->stage_code <= 6, function ($query) use ($task) {

                        return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
                    }, function ($query) use ($task) {

                        return $query->where('finished_product_code', $task->finished_product_code);
                    })
                    ->where('active', 1)
                    ->where('stage_code', $task->stage_code)
                    ->get();
            }
        }

        // --- NEW LOGIC: Room Linking ---
        if ($stageCode == 4 && $task->predecessor_code != null) {
            $pred = DB::table('stage_plan')->where('code', $task->predecessor_code)->first();
            // Liên kết phòng chỉ áp PC → THT; THT nối tiếp (THT2, THT3 chờ lần THT trước, có thể ở phòng PC như cán ép S1)
            // chọn phòng theo định mức của chính lần đó (11/12/2026)
            if ($pred && $pred->resourceId && (int) $pred->stage_code !== (int) $task->stage_code) {
                // Check if there is a mandatory link
                $link = DB::table('room_links')
                    ->where('source_room_id', $pred->resourceId)
                    ->where('active', 1)
                    ->first();
                if ($link) {
                    $filtered = $rooms->where('room_id', $link->target_room_id)->values();
                    if (!$filtered->isEmpty()) {
                        $rooms = $filtered;
                    }
                }
            }
        }

        // ĐGTC: chỉ xếp vào khu ĐGTC liên kết với phòng ĐGSC của lô (nếu có liên kết và có định mức)
        $rooms = $this->filterLinkedSecondaryRooms($rooms, $task);
        // -------------------------------

        // phòng phù hợp (quota)
        if ($rooms->isEmpty()) {
            return;
        }

        $bestRoom = null;
        $bestStart = null;
        $bestMoldId = null;

        // Toàn bộ phương án phòng khả thi, dùng cho tuỳ chọn "hạn chế xuống khuôn"
        $moldCandidates = [];

        // tim phòng tối ưu
        $ratio = 1;

        if (Stage::isPackaging($stageCode)) {
            $pm = DB::table('plan_master')
                ->where('id', $task->plan_master_id)
                ->select('only_parkaging', 'percent_parkaging')
                ->first();

            if ($pm) {
                $ratio = (float) ($pm->percent_parkaging ?? 1);
            }
        }

        foreach ($rooms as $room) {
            $p_adj = (float) $room->p_time_minutes * $ratio;
            $m_adj = (float) $room->m_time_minutes * $ratio;
            $intervalTimeMinutes = $p_adj + $m_adj;

            $C2_time_minutes = (float) $room->C2_time_minutes;

            // Khuôn: lọc theo loại máy của phòng; CĐ 5 chỉ phòng ĐH có loại máy.
            // null = sắp lịch bình thường (phòng không kiểm soát khuôn hoặc SP chưa khai báo khuôn)
            $compatibleMolds = $this->moldsForRoom($stageCode, $task->product_caterogy_id, $room->room_id);
            if ($compatibleMolds !== null) {
                if (empty($compatibleMolds)) {
                    continue; // Phòng này không có khuôn lắp vừa → bỏ qua
                }

                // Hạn chế xuống khuôn (chỉ ĐG): đẩy khuôn đang lắp sẵn của phòng lên đầu danh sách
                // để checkMoldAvailability() chọn đúng khuôn đó nếu còn trống.
                if ($stageCode == 7 && $this->limit_mold_change) {
                    $mountedMold = $this->getPreviousMoldInRoom($room->room_id);

                    if ($mountedMold) {
                        usort($compatibleMolds, function ($a, $b) use ($mountedMold) {
                            return ((int) $b->id === (int) $mountedMold) <=> ((int) $a->id === (int) $mountedMold);
                        });
                    }
                }
            }

            $candidate = $this->findEarliestSlot2(
                $room->room_id,
                $earliestStart,
                $intervalTimeMinutes,
                $C2_time_minutes,
                $task->tank,
                $task->keep_dry,
                'stage_plan',
                2,
                60,
                $compatibleMolds
            );

            $candidateStart = is_array($candidate) ? $candidate['start'] : $candidate;
            $candidateMoldId = is_array($candidate) ? $candidate['mold_id'] : null;

            if ($candidateStart !== null) {

                $moldCandidates[] = [
                    'room' => $room->room_id,
                    'start' => $candidateStart,
                    'mold_id' => $candidateMoldId,
                    'interval' => $intervalTimeMinutes,
                    'c2' => $C2_time_minutes,
                ];

                if ($bestStart === null || $candidateStart->lt($bestStart)) {
                    $bestRoom = $room->room_id;
                    $bestStart = $candidateStart;
                    $bestMoldId = $candidateMoldId;
                    $bestEnd = $bestStart->copy()->addMinutes($intervalTimeMinutes);
                    $start_clearning = $bestEnd->copy();
                    $end_clearning = $bestStart->copy()->addMinutes($intervalTimeMinutes + $C2_time_minutes);
                }
            }
        }

        // ===== Hạn chế xuống khuôn =====
        // Trong các phòng trống không trễ quá ngưỡng, chọn phòng sớm nhất mà sự kiện ĐG
        // liền trước dùng đúng mã khuôn sẽ gán → không phải tháo/lắp lại khuôn.
        if ($this->limit_mold_change && $stageCode == 7 && $bestStart !== null) {

            $toleranceMinutes = (float) $this->mold_change_tolerance * 60;

            $keepMoldPick = null;

            foreach ($moldCandidates as $c) {

                if (empty($c['mold_id'])) {
                    continue;
                }

                // Trễ hơn phương án sớm nhất quá ngưỡng → bỏ, ưu tiên tiến độ
                $delay = $bestStart->diffInMinutes($c['start'], false);

                if ($delay > $toleranceMinutes) {
                    continue;
                }

                $prevMold = $this->getPreviousMoldInRoom($c['room'], $c['start']);

                if ($prevMold && (int) $prevMold === (int) $c['mold_id']) {

                    if ($keepMoldPick === null || $c['start']->lt($keepMoldPick['start'])) {
                        $keepMoldPick = $c;
                    }
                }
            }

            if ($keepMoldPick !== null) {
                $bestRoom = $keepMoldPick['room'];
                $bestStart = $keepMoldPick['start'];
                $bestMoldId = $keepMoldPick['mold_id'];
                $bestEnd = $bestStart->copy()->addMinutes($keepMoldPick['interval']);
                $start_clearning = $bestEnd->copy();
                $end_clearning = $bestStart->copy()->addMinutes($keepMoldPick['interval'] + $keepMoldPick['c2']);
            }
        }

        if ($bestRoom === null || $bestStart === null) {
            return;
        }

        $bestStart = $this->skipOffTime($bestStart, $this->offDate, $bestRoom);

        // PC / THT tách: lịch ngay trước trong phòng là lần khác của cùng lô → chỉ VS-I, bắt đầu sớm hơn (11/12/2026)
        $bestStart = $this->pullAfterSameLotPart($task, (int) $bestRoom, $bestStart, Carbon::parse($earliestStart));

        // Re-fetch bestRoom quota to ensure we have the correct product context
        $bestQuota = DB::table('quota')
            ->where('room_id', $bestRoom)
            ->when($task->stage_code <= 6, function ($query) use ($task) {
                return $query->where('intermediate_code', $task->intermediate_code)->where('weigh_index', $this->quotaIndexOf($task));
            }, function ($query) use ($task) {
                return $query->where('finished_product_code', $task->finished_product_code)
                    ->where('intermediate_code', $task->intermediate_code);
            })
            ->select(
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_min'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_min'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as c2_min')
            )
            ->first();

        if (! $bestQuota) {
            return;
        }

        $finalInterval = (float) ($bestQuota->p_min * $ratio) + (float) ($bestQuota->m_min * $ratio);
        if ($finalInterval < 15) {
            $finalInterval = 15;
        }

        $C2_time_minutes = (float) $bestQuota->c2_min;

        $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $finalInterval, $bestRoom, $this->work_sunday);

        $start_clearning = $bestEnd->copy();

        $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $C2_time_minutes, $bestRoom, $this->work_sunday);

        $this->saveSchedule(
            1,
            $task->id,
            $bestRoom,
            $bestStart,
            $bestEnd,
            $start_clearning,
            $end_clearning,
            2,
            1,
            $bestMoldId
        );

        // Làm liên tục các công cộng sau
        $nextTasks = collect();

        $next_stage_code = isset($task->nextcessor_code) ? (int) (explode('_', $task->nextcessor_code)[1] ?? 0) : 0;

        if ($task->nextcessor_code && $next_stage_code && Stage::withinStep($next_stage_code, $this->max_Step)) {
            // && $task->immediately

            $nextQuery = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',

                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',

                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'plan_master.allow_weight_before_date',

                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market'
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->where('sp.finished', 0)
                ->where('sp.active', 1)
                ->when(Stage::isPackaging($stageCode), function ($q) {

                    $q->whereNotNull('plan_master.after_parkaging_date');
                })
                ->where('sp.deparment_code', session('user.production_code'));

            $nextTasks = (clone $nextQuery)->where('sp.code', $task->nextcessor_code)->first();

            if ($nextTasks) {

                $chainStart = $this->chainStartDate($stageCode, $next_stage_code, $bestRoom, $bestStart, $bestEnd);

                $this->sheduleNotCampaing(
                    $nextTasks,
                    $next_stage_code,
                    $waite_time,
                    $chainStart->copy(),
                    null
                );

                // Công đoạn sau tách SONG SONG (vd THT1, THT2 khai song song): xếp kèm các lần còn lại cùng mốc
                foreach ($this->parallelNextIds($nextTasks) as $siblingId) {
                    if ($sibling = (clone $nextQuery)->where('sp.id', $siblingId)->first()) {
                        $this->sheduleNotCampaing($sibling, $next_stage_code, $waite_time, $chainStart->copy(), null);
                    }
                }
            }
        }
    }

    protected function scheduleCampaign($campaignTasks, $stageCode, int $waite_time = 0, ?Carbon $start_date = null, ?string $Line = null, ?float $totalTimeCampaign = 0)
    {
        // Công đoạn tách nhiều lần (08/12/2026): campaign_code gán theo lô nên PC1 và PC2 (THT1, THT2) của các lô cùng
        // chiến dịch về chung một nhóm - tách theo lần (weigh_index) vì mỗi lần có định mức/phòng riêng; xếp lần nhỏ trước.
        $campaignTasks = collect($campaignTasks);
        $byIndex = $campaignTasks->groupBy(fn ($t) => $this->quotaIndexOf($t))->sortKeys();

        foreach ($byIndex as $group) {
            // Bỏ lô vừa được xếp nối theo lần trước trong cùng lượt, và lô còn chờ đủ lịch công đoạn trước
            $scheduled = DB::table('stage_plan')->whereIn('id', $group->pluck('id')->all())->whereNotNull('start')->pluck('id')->all();
            // + ĐGTC sau ĐGSC phòng Offline: sắp riêng (thủ công), lõi không tự xếp
            $group = $group->reject(fn ($t) => in_array($t->id, $scheduled) || $this->splitPredecessorPending($t)
                || $this->offlineSecondaryPending($t))->values();
            if ($group->isEmpty()) {
                continue;
            }

            $previous = $this->ignorePendingMaintenance;
            $this->ignorePendingMaintenance = $this->campaignSkipsMaintenance;
            try {
                $this->scheduleCampaignBody($group, $stageCode, $waite_time, $start_date, $Line, $totalTimeCampaign);
            } finally {
                $this->ignorePendingMaintenance = $previous;
            }
        }
    }

    protected function scheduleCampaignBody($campaignTasks, $stageCode, int $waite_time = 0, ?Carbon $start_date = null, ?string $Line = null, ?float $totalTimeCampaign = 0)
    {
        $main_ids = $campaignTasks->pluck('plan_master_id')->unique();
        $subTasks = DB::table('stage_plan')
            ->join('plan_master', 'stage_plan.plan_master_id', '=', 'plan_master.id')
            ->whereIn('plan_master.main_parkaging_id', $main_ids)
            ->whereNotIn('stage_plan.plan_master_id', $main_ids)
            ->where('stage_plan.stage_code', $stageCode)
            ->where('stage_plan.finished', 0)
            ->whereNull('stage_plan.start')
            ->select('stage_plan.*', 'plan_master.main_parkaging_id as pm_main_id')
            ->orderBy('plan_master.id')
            ->get();

        if ($subTasks->isNotEmpty()) {
            $finalCampaignTasks = collect();
            foreach ($campaignTasks as $ev) {
                $finalCampaignTasks->push($ev);
                $subs = $subTasks->where('pm_main_id', $ev->plan_master_id);
                foreach ($subs as $sub) {
                    $finalCampaignTasks->push($sub);
                }
            }
            $campaignTasks = $finalCampaignTasks;
        }

        // Chuẩn hoá về key liên tục 0..n-1 để đối chiếu lô ↔ công đoạn trước theo đúng vị trí
        $campaignTasks = collect($campaignTasks)->values();

        $firstTask = $campaignTasks->first();

        $now = Carbon::now();

        $minute = $now->minute;

        $roundedMinute = ceil($minute / 15) * 15;

        if ($roundedMinute == 60) {

            $now->addHour();

            $roundedMinute = 0;
        }

        $now->minute($roundedMinute)->second(0)->microsecond(0);

        // Gom tất cả candidate time vào 1 mảng
        $candidates[] = $now;

        $candidates[] = $start_date;

        // Ngày có đủ NL / ngày được phép cân (ĐG: ngày có đủ BB) của MỌI lô trong campaign: campaign chạy liền
        // một mạch nên phải bắt đầu sau ngày muộn nhất. Trước đây chỉ xét lô đầu, và điều kiện ngày được phép cân
        // kiểm tra nhầm biến $task (không tồn tại trong hàm này) nên mốc đó luôn bị bỏ qua.
        foreach ($campaignTasks as $campaignTask) {
            $fields = $stageCode <= 6 ? ['after_weigth_date', 'allow_weight_before_date'] : ['after_parkaging_date'];
            foreach ($fields as $field) {
                if (! empty($campaignTask->$field)) {
                    $candidates[] = Carbon::parse($campaignTask->$field);
                }
            }
        }

        foreach ($campaignTasks as $campaignTask) {

            if ($extraEarliest = $this->extraEarliestStart($campaignTask)) {

                $candidates[] = $extraEarliest;
            }

            if ($printReady = $this->printPackagingReady($campaignTask, $start_date)) {

                $candidates[] = $printReady;
            }
        }

        // $pre_campaign_first_batch_end = [];
        $pre_campaign_codes = [];

        // Mốc sẵn sàng của công đoạn trước cho TỪNG lô, theo đúng thứ tự lô trong campaign.
        // predReadyList[N] = pred_end[N] + waite_time → lô thứ N không được bắt đầu trước mốc này.
        $predReadyList = [];

        foreach ($campaignTasks as $campaignTask) {

            $predReady = null;

            // Công đoạn trước tách song song (PC1, PC2...): mốc = giờ xong muộn nhất của mọi lần
            $predGroup = $this->predecessorGroup($campaignTask->predecessor_code);
            $pred = $predGroup->firstWhere('code', $campaignTask->predecessor_code);
            $predEnd = $predGroup->pluck('end')->filter()->max();

            if ($pred && PackagingFlow::isPrimaryToSecondary($pred->stage_code, $campaignTask->stage_code)) {

                // ĐGSC → ĐGTC: Online bắt đầu cùng ĐGSC, Offline sau khi ĐGSC xong; không thời gian chờ
                $predReady = PackagingFlow::readyTime($this->primaryPackagingRow($campaignTask->predecessor_code));
            } elseif ($pred && !in_array($pred->stage_code, [1, 2]) && !empty($predEnd)) {

                // THT2 nối THT1 (cùng công đoạn): không áp thời gian chờ giữa 2 công đoạn
                $predReady = Carbon::parse($predEnd)->addMinutes((int) $pred->stage_code === (int) $campaignTask->stage_code ? 0 : $waite_time);
            }

            $predReadyList[] = $predReady;
        }

        // earliestStart khi CHƯA tính ràng buộc công đoạn trước (phần dùng chung cho mọi phòng).
        // Ràng buộc công đoạn trước phụ thuộc nhịp lô của từng phòng nên phải tính riêng cho mỗi phòng
        // trong vòng chọn phòng bên dưới (trước đây dùng trung bình m_time của mọi phòng nên bị sai lệch).
        $baseEarliestStart = collect($candidates)->max();

        // phòng phù hợp (quota)
        if ($firstTask->required_room_code != null || $Line != null) {

            if ($firstTask->required_room_code != null) {

                $room_code = $firstTask->required_room_code;
            } else {

                $room_code = $Line;
            }

            $room_id = DB::table('room')->where('code', $room_code)->value('id');

            $rooms = DB::table('quota')->select(
                'room_id',
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
            )
                ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                    return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                }, function ($query) use ($firstTask) {

                    return $query->where('finished_product_code', $firstTask->finished_product_code)
                        ->where('intermediate_code', $firstTask->intermediate_code);
                })
                ->where('room_id', $room_id)
                ->get();
        } else {

            if ($firstTask->code_val !== null && $firstTask->stage_code == 3 && isset($parts[1]) && $parts[1] > 1) {

                $code_val_first = $parts[0] . '_1';

                $room_id_first = DB::table('stage_plan as sp')
                    ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                    ->where('code_val', $code_val_first)
                    ->where('stage_code', $firstTask->stage_code)
                    ->first();

                if ($room_id_first) {

                    $rooms = DB::table('quota')
                        ->select(
                            'room_id',
                            DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                            DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                        )
                        ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                            return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                        }, function ($query) use ($firstTask) {

                            return $query->where('finished_product_code', $firstTask->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('room_id', $room_id_first->resourceId)
                        ->get();
                } else {

                    $rooms = DB::table('quota')->select(
                        'room_id',
                        DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                        DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                    )
                        ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                            return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                        }, function ($query) use ($firstTask) {

                            return $query->where('finished_product_code', $firstTask->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $firstTask->stage_code)
                        ->get();
                }
            } elseif ($firstTask->code_val !== null && $firstTask->stage_code > 3 && isset($parts[1]) && $parts[1] > 1) {

                $code_val_first = $parts[0];

                $room_id_first = DB::table('stage_plan as sp')
                    ->leftJoin('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
                    ->where(DB::raw("SUBSTRING_INDEX(pm.code_val, '_', 1)"), '=', $parts[0])
                    ->where('sp.stage_code', $firstTask->stage_code)
                    ->whereNotNull('start')
                    ->get();

                if ($room_id_first) {

                    $rooms = DB::table('quota')
                        ->select(
                            'room_id',
                            DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                            DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                            DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                        )
                        ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                            return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                        }, function ($query) use ($firstTask) {

                            return $query->where('finished_product_code', $firstTask->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $firstTask->stage_code)
                        ->get();

                    if ($rooms->count() > $room_id_first->count()) {

                        foreach ($room_id_first as $first) {

                            $rooms = $rooms->where('room_id', '!=', $first->resourceId);
                        }
                    }
                } else {

                    $rooms = DB::table('quota')->select(
                        'room_id',
                        DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                        DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                        DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                    )
                        ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                            return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                        }, function ($query) use ($firstTask) {

                            return $query->where('finished_product_code', $firstTask->finished_product_code);
                        })
                        ->where('active', 1)
                        ->where('stage_code', $firstTask->stage_code)
                        ->get();
                }
            } else {

                $rooms = DB::table('quota')->select(
                    'room_id',
                    DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                    DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                    DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                    DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
                )
                    ->when($firstTask->stage_code <= 6, function ($query) use ($firstTask) {

                        return $query->where('intermediate_code', $firstTask->intermediate_code)->where('weigh_index', $this->quotaIndexOf($firstTask));
                    }, function ($query) use ($firstTask) {

                        return $query->where('finished_product_code', $firstTask->finished_product_code)
                            ->where('intermediate_code', $firstTask->intermediate_code);
                    })
                    ->where('active', 1)
                    ->where('stage_code', $firstTask->stage_code)
                    ->get();
            }
        }

        if (! $rooms) {
            return;
        }

        // liên hê giữa pc và tht (Room Links logic)
        if ($stageCode == 4 && $firstTask->predecessor_code && $rooms->count() > 1) {
            $prevRow = DB::table('stage_plan')
                ->where('code', $firstTask->predecessor_code)
                ->first(['resourceId', 'stage_code']);
            // Chỉ PC → THT; lần THT nối tiếp (CĐ trước cũng là THT) không bị liên kết phòng ép (11/12/2026)
            $resourceId_prev = $prevRow && (int) $prevRow->stage_code !== 4 ? $prevRow->resourceId : null;
            if ($resourceId_prev) {
                $link = DB::table('room_links')
                    ->where('source_room_id', $resourceId_prev)
                    ->where('active', 1)
                    ->first();
                if ($link) {
                    $filtered = $rooms->where('room_id', $link->target_room_id)->values();
                    if (!$filtered->isEmpty()) {
                        $rooms = $filtered;
                    }
                }
            }
        }

        // ĐGTC: chỉ xếp vào khu ĐGTC liên kết với phòng ĐGSC của lô đầu chiến dịch
        $rooms = $this->filterLinkedSecondaryRooms($rooms, $firstTask);

        $bestRoom = null;
        $bestStart = null;
        $bestMoldId = null;
        $bestTotalMunites = 0;
        $bestCompatibleMolds = null;

        // Toàn bộ phương án phòng khả thi, dùng cho tuỳ chọn "hạn chế xuống khuôn"
        $moldCandidates = [];

        // tim phòng tối ưu
        $campaign_ratio = 1;
        if (Stage::isPackaging($stageCode)) {
            $cpm = DB::table('plan_master')->where('id', $firstTask->plan_master_id)->select('only_parkaging', 'percent_parkaging')->first();
            if ($cpm) {
                $campaign_ratio = (float) ($cpm->percent_parkaging ?? 1);
            }
        }

        foreach ($rooms as $room) {
            $p_adj = (float) $room->p_time_minutes * $campaign_ratio;
            $m_adj = (float) $room->m_time_minutes * $campaign_ratio;

            $totalMunites = $p_adj + ($campaignTasks->count() * $m_adj)
                + ($campaignTasks->count() - 1) * ($room->C1_time_minutes)
                + $room->C2_time_minutes;

            if ($totalTimeCampaign > 0 && $totalTimeCampaign > $totalMunites) {
                $totalMunites = $totalTimeCampaign;
            }

            // Khuôn: lọc theo loại máy của phòng; CĐ 5 chỉ phòng ĐH có loại máy.
            // null = sắp lịch bình thường (phòng không kiểm soát khuôn hoặc SP chưa khai báo khuôn)
            $compatibleMolds = $this->moldsForRoom($stageCode, $firstTask->product_caterogy_id, $room->room_id);
            if ($compatibleMolds !== null) {
                if (empty($compatibleMolds)) {
                    continue; // Phòng này không có khuôn lắp vừa → bỏ qua
                }

                // Hạn chế xuống khuôn (chỉ ĐG): đẩy khuôn đang lắp sẵn của phòng lên đầu danh sách
                // để checkMoldAvailability() chọn đúng khuôn đó nếu còn trống.
                if ($stageCode == 7 && $this->limit_mold_change) {
                    $mountedMold = $this->getPreviousMoldInRoom($room->room_id);

                    if ($mountedMold) {
                        usort($compatibleMolds, function ($a, $b) use ($mountedMold) {
                            return ((int) $b->id === (int) $mountedMold) <=> ((int) $a->id === (int) $mountedMold);
                        });
                    }
                }
            }

            // Nhịp mỗi lô của CHÍNH phòng này (m_time + C1_time), không dùng trung bình các phòng nữa.
            // Lô thứ N bắt đầu tại T + N*slot → để lô N không sớm hơn công đoạn trước: T >= predReady[N] - N*slot
            $slot_room = $m_adj + (float) $room->C1_time_minutes;

            // ĐGTC: lô N (N ≥ 1) còn lùi thêm thời gian chuẩn bị của lô đầu, nếu không ĐGTC Online bị trễ đúng p_time so với ĐGSC
            $leadMinutes = $stageCode == Stage::SECONDARY_PACKAGING ? $p_adj : 0;

            $roomEarliestStart = $this->campaignEarliestStart($baseEarliestStart, $predReadyList, $slot_room, $leadMinutes);

            $candidate = $this->findEarliestSlot2(
                $room->room_id,
                $roomEarliestStart,
                $totalMunites,
                0,
                $firstTask->tank,
                $firstTask->keep_dry,
                'stage_plan',
                2,
                60,
                $compatibleMolds
            );

            $candidateStart = is_array($candidate) ? $candidate['start'] : $candidate;
            $candidateMoldId = is_array($candidate) ? $candidate['mold_id'] : null;

            if ($candidateStart !== null) {

                $moldCandidates[] = [
                    'room' => $room,
                    'start' => $candidateStart,
                    'mold_id' => $candidateMoldId,
                    'total' => $totalMunites,
                    'molds' => $compatibleMolds,
                ];

                if ($bestStart === null || $candidateStart->lt($bestStart)) {
                    $bestRoom = $room;
                    $bestStart = $candidateStart;
                    $bestMoldId = $candidateMoldId;
                    $bestTotalMunites = $totalMunites;
                    $bestCompatibleMolds = $compatibleMolds;
                }
            }
        }

        // ===== Hạn chế xuống khuôn =====
        // Trong các phòng trống không trễ quá ngưỡng, chọn phòng sớm nhất mà sự kiện ĐG
        // liền trước dùng đúng mã khuôn sẽ gán → không phải tháo/lắp lại khuôn.
        if ($this->limit_mold_change && $stageCode == 7 && $bestStart !== null) {

            $toleranceMinutes = (float) $this->mold_change_tolerance * 60;

            $keepMoldPick = null;

            foreach ($moldCandidates as $c) {

                if (empty($c['mold_id'])) {
                    continue;
                }

                // Trễ hơn phương án sớm nhất quá ngưỡng → bỏ, ưu tiên tiến độ
                $delay = $bestStart->diffInMinutes($c['start'], false);

                if ($delay > $toleranceMinutes) {
                    continue;
                }

                $prevMold = $this->getPreviousMoldInRoom($c['room']->room_id, $c['start']);

                if ($prevMold && (int) $prevMold === (int) $c['mold_id']) {

                    if ($keepMoldPick === null || $c['start']->lt($keepMoldPick['start'])) {
                        $keepMoldPick = $c;
                    }
                }
            }

            if ($keepMoldPick !== null) {
                $bestRoom = $keepMoldPick['room'];
                $bestStart = $keepMoldPick['start'];
                $bestMoldId = $keepMoldPick['mold_id'];
                $bestTotalMunites = $keepMoldPick['total'];
                $bestCompatibleMolds = $keepMoldPick['molds'];
            }
        }

        if ($bestRoom === null || $bestStart === null) {
            return;
        }

        // Xếp thử toàn bộ lô của campaign rồi ĐỐI CHIẾU TỪNG LÔ với công đoạn trước.
        // Nếu còn lô bắt đầu sớm hơn thời điểm công đoạn trước kết thúc → dời CẢ chiến dịch,
        // không chèn khoảng trống giữa các lô (campaign phải chạy liên tục, chỉ vệ sinh cấp 1 xen giữa).
        $batchPlan = $this->buildCampaignBatchTimes($campaignTasks, $bestRoom, $bestStart, $stageCode);

        for ($attempt = 0; $attempt < 5; $attempt++) {

            $shiftMinutes = 0;

            foreach ($batchPlan as $index => $row) {

                $predReady = $predReadyList[$index] ?? null;

                if ($predReady && $row['start']->lt($predReady)) {

                    $gap = (int) ceil(($predReady->getTimestamp() - $row['start']->getTimestamp()) / 60);

                    if ($gap > $shiftMinutes) {
                        $shiftMinutes = $gap;
                    }
                }
            }

            if ($shiftMinutes <= 0) {
                break;
            }

            // Dời cả chiến dịch rồi tìm lại slot trống của chính phòng đã chọn
            $candidate = $this->findEarliestSlot2(
                $bestRoom->room_id,
                $bestStart->copy()->addMinutes($shiftMinutes),
                $bestTotalMunites,
                0,
                $firstTask->tank,
                $firstTask->keep_dry,
                'stage_plan',
                2,
                60,
                $bestCompatibleMolds
            );

            $candidateStart = is_array($candidate) ? $candidate['start'] : $candidate;

            // Không tìm được slot mới hoặc không tiến triển → giữ phương án hiện tại, tránh lặp vô hạn
            if ($candidateStart === null || !$candidateStart->gt($bestStart)) {
                break;
            }

            $bestStart = $candidateStart;

            if (is_array($candidate)) {
                $bestMoldId = $candidate['mold_id'];
            }

            $batchPlan = $this->buildCampaignBatchTimes($campaignTasks, $bestRoom, $bestStart, $stageCode);
        }

        // Lưu Sự Kiện
        $firstBatachStart = null;
        $lastBatachEnd = null;

        foreach ($batchPlan as $row) {

            $this->saveSchedule(
                $row['first_in_campaign'],
                $row['task']->id,
                $bestRoom->room_id,
                $row['start'],
                $row['end'],
                $row['start_clearning'],
                $row['end_clearning'],
                $row['cleaningType'],
                1,
                $bestMoldId
            );

            if ($firstBatachStart === null) {
                $firstBatachStart = $row['start']->copy();
            }

            if ($row['cleaningType'] == 2) {
                $lastBatachEnd = $row['end_clearning']->copy();
            }
        }

        if ($firstBatachStart && $lastBatachEnd) {
            $totalTimeCampaign = abs($firstBatachStart->diffInMinutes($lastBatachEnd));
        }

        // Làm liên tục các công cộng sau
        $nextcessor_codes = collect();

        $nextTasks = collect();

        $next_stage_code = isset($firstTask->nextcessor_code)
            ? (int) (explode('_', $firstTask->nextcessor_code)[1] ?? 0)
            : 0;

        // Luôn xếp tiếp công đoạn sau tới max_Step (cột stage_plan.immediately không còn dùng, 06/11/2026)
        if (Stage::withinStep($next_stage_code, $this->max_Step)) {

            // + các lần song song còn lại của công đoạn sau tách (THT2 khi THT khai song song)
            $nextcessor_codes = $this->withParallelNextCodes($campaignTasks->pluck('nextcessor_code'));

            $nextTasks = DB::table('stage_plan as sp')
                ->select(
                    'sp.id',
                    'sp.plan_master_id',
                    'sp.product_caterogy_id',
                    'sp.predecessor_code',
                    'sp.nextcessor_code',
                    'sp.campaign_code',
                    'sp.code',
                    'sp.stage_code',
                    'sp.campaign_code',
                    'sp.tank',
                    'sp.keep_dry',
                    'sp.order_by',
                    'sp.required_room_code',
                    'sp.immediately',
                    'plan_master.batch',
                    'plan_master.is_val',
                    'plan_master.code_val',
                    'plan_master.expected_date',
                    'plan_master.batch',
                    'plan_master.after_weigth_date',
                    'plan_master.after_parkaging_date',
                    'finished_product_category.product_name_id',
                    'finished_product_category.market_id',
                    'finished_product_category.finished_product_code',
                    'finished_product_category.intermediate_code',
                    'product_name.name',
                    'market.code as market',
                    'prev.start as prev_start'
                )
                ->leftJoin('plan_master', 'sp.plan_master_id', 'plan_master.id')
                ->leftJoin('plan_list', 'plan_master.plan_list_id', 'plan_list.id')
                ->leftJoin('finished_product_category', function ($join) {
                    $join->on('sp.product_caterogy_id', '=', 'finished_product_category.id')
                        ->where('plan_list.type', '=', 1);
                })
                ->leftJoin('product_name', 'finished_product_category.product_name_id', 'product_name.id')
                ->leftJoin('market', 'finished_product_category.market_id', 'market.id')
                ->leftJoin('stage_plan as prev', function ($join) {
                    $join->on('prev.code', '=', 'sp.predecessor_code')
                        ->whereNotIn('prev.stage_code', [1, 2]);
                })
                ->whereIn('sp.code', $nextcessor_codes)
                // ->where('sp.stage_code', $nextcessor_code)
                ->where('sp.active', 1)
                ->where('sp.finished', 0)
                ->where('sp.not_schedule', 0)
                ->whereNotExists($this->laterStageStarted('sp'))
                ->whereNull('sp.start')  // Chỉ sắp task chưa có lịch
                ->whereNotNull('plan_master.after_weigth_date')
                ->where('sp.deparment_code', session('user.production_code'))
                ->orderBy('prev.start', 'asc')
                ->get();

            if ($nextTasks->isNotEmpty()) {

                $this->scheduleCampaign(
                    $nextTasks,
                    $next_stage_code,
                    $waite_time,
                    $start_date,
                    null,
                    $totalTimeCampaign,
                );
            }
        }
    }

    /**
     * Thời điểm sớm nhất một campaign được phép bắt đầu, ứng với nhịp lô (slot) của MỘT phòng cụ thể.
     *
     * Lô thứ N bắt đầu tại T + N*slot → để lô N không sớm hơn công đoạn trước: T >= predReady[N] - N*slot.
     * Lấy MAX trên toàn bộ lô để không lô nào bị vi phạm.
     *
     * @param  array  $predReadyList  Mốc sẵn sàng (pred_end + waite_time) của từng lô, null nếu chưa có
     */
    protected function campaignEarliestStart(Carbon $baseEarliestStart, array $predReadyList, float $slotMinutes, float $leadMinutes = 0): Carbon
    {
        $earliest = $baseEarliestStart->copy();

        if ($slotMinutes < 1) {
            $slotMinutes = 1;
        }

        foreach ($predReadyList as $index => $predReady) {

            if (! $predReady) {
                continue;
            }

            // $leadMinutes: thời gian chuẩn bị của lô đầu (lô N ≥ 1 bắt đầu tại T + p + N*slot - chỉ truyền cho ĐGTC)
            $required = $predReady->copy()->subMinutes((int) round($index * $slotMinutes + ($index > 0 ? $leadMinutes : 0)));

            if ($required->gt($earliest)) {
                $earliest = $required;
            }
        }

        return $earliest;
    }

    /**
     * Tính trước thời gian của TẤT CẢ các lô trong campaign khi bắt đầu tại $campaignStart.
     *
     * Tách riêng để có thể xếp thử → kiểm tra ràng buộc công đoạn trước → dời cả chiến dịch
     * rồi mới ghi DB, đảm bảo lịch kiểm tra và lịch lưu luôn khớp nhau tuyệt đối.
     *
     * @return array Danh sách [task, start, end, start_clearning, end_clearning, cleaningType, first_in_campaign]
     */
    protected function buildCampaignBatchTimes($campaignTasks, $bestRoom, Carbon $campaignStart, int $stageCode): array
    {
        $batchPlan = [];

        $counter = 1;

        $total = $campaignTasks->count();

        $cursor = $campaignStart->copy();

        foreach ($campaignTasks as $task) {

            $cursor = $this->skipOffTime($cursor, $this->offDate, $bestRoom->room_id);

            // Tỉ lệ theo từng batch
            $task_ratio = 1;
            if (Stage::isPackaging($stageCode)) {
                $tpm = DB::table('plan_master')->where('id', $task->plan_master_id)->select('only_parkaging', 'percent_parkaging')->first();
                if ($tpm) {
                    $task_ratio = (float) ($tpm->percent_parkaging ?? 1);
                }
            }

            $p_task_adj = (float) $bestRoom->p_time_minutes * $task_ratio;
            $m_task_adj = (float) $bestRoom->m_time_minutes * $task_ratio;

            if ($counter == 1) {
                // Lô đầu: chuẩn bị + sản xuất. Nếu campaign chỉ có 1 lô thì vệ sinh cấp 2 luôn.
                $duration = $p_task_adj + $m_task_adj;
                $cleaningMinutes = ($total == 1) ? (float) $bestRoom->C2_time_minutes : (float) $bestRoom->C1_time_minutes;
                $cleaningType = ($total == 1) ? 2 : 1;
                $first_in_campaign = 1;
            } elseif ($counter == $total) {
                // Lô cuối: chỉ sản xuất, vệ sinh cấp 2
                $duration = $m_task_adj;
                $cleaningMinutes = (float) $bestRoom->C2_time_minutes;
                $cleaningType = 2;
                $first_in_campaign = 0;
            } else {
                // Lô giữa: chỉ sản xuất, vệ sinh cấp 1
                $duration = $m_task_adj;
                $cleaningMinutes = (float) $bestRoom->C1_time_minutes;
                $cleaningType = 1;
                $first_in_campaign = 0;
            }

            if ($duration < 15) {
                $duration = 15;
            }

            $start = $cursor->copy();
            $end = $this->addWorkingMinutes($start->copy(), $duration, $bestRoom->room_id, $this->work_sunday);
            $start_clearning = $end->copy();
            $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), $cleaningMinutes, $bestRoom->room_id, $this->work_sunday);

            $batchPlan[] = [
                'task' => $task,
                'start' => $start,
                'end' => $end,
                'start_clearning' => $start_clearning,
                'end_clearning' => $end_clearning,
                'cleaningType' => $cleaningType,
                'first_in_campaign' => $first_in_campaign,
            ];

            $cursor = $end_clearning->copy();

            $counter++;
        }

        return $batchPlan;
    }

    // protected function scheduleweight($tasks, int $waite_time = 0, $mode = false, ?Carbon $start_date = null)
    // {

    //     $now = Carbon::now();

    //     $minute = $now->minute;

    //     $roundedMinute = ceil($minute / 15) * 15;

    //     if ($roundedMinute == 60) {

    //         $now->addHour();

    //         $roundedMinute = 0;
    //     }

    //     $now->minute($roundedMinute)->second(0)->microsecond(0);

    //     $candidates[] = $now;

    //     if ($mode) {

    //         $task = $tasks->first();

    //         $start = Carbon::parse($tasks->min('next_start'))->setTime(6, 0, 0);
    //     } else {

    //         $task = $tasks;

    //         $start = Carbon::parse($task->next_start)->setTime(6, 0, 0);
    //     }

    //     $daysToSubtract = 3;

    //     while ($daysToSubtract > 0) {

    //         $start->subDay();

    //         // nếu không phải ngày nghỉ → tính là 1 ngày làm việc
    //         if (! in_array($start->toDateString(), $this->selectedDates, true)) {

    //             $daysToSubtract--;
    //         }
    //     }

    //     $candidates[] = $start;

    //     $candidates[] = $start_date;

    //     // nếu có after_weigth_date
    //     if (! empty($task->after_weigth_date)) {

    //         $candidates[] = Carbon::parse($task->after_weigth_date);
    //     }

    //     if (! empty($task->allow_weight_before_date)) {

    //         $candidates[] = Carbon::parse($task->allow_weight_before_date);
    //     }

    //     // Lấy max
    //     $earliestStart = collect($candidates)->max();

    //     // chọn phòng sx
    //     if ($task->required_room_code != null) {

    //         if ($task->required_room_code != null) {

    //             $room_code = $task->required_room_code;
    //         }

    //         $room_id = DB::table('room')->where('code', $room_code)->value('id');

    //         $rooms = DB::table('quota')->select(
    //             'room_id',
    //             'campaign_index',
    //             'maxofbatch_campaign',
    //             DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
    //         )
    //             ->where('intermediate_code', $task->intermediate_code)
    //             ->where('stage_code', $task->stage_code)
    //             ->where('room_id', $room_id)
    //             ->get();
    //     } else {

    //         $rooms = DB::table('quota')->select(
    //             'room_id',
    //             'campaign_index',
    //             'maxofbatch_campaign',
    //             DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
    //             DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
    //         )
    //             ->where('intermediate_code', $task->intermediate_code)
    //             ->where('stage_code', $task->stage_code)
    //             ->where('active', 1)
    //             ->orderBy('room_id', 'desc')
    //             ->get();
    //     }

    //     // phòng phù hợp (quota)

    //     $bestRoom = null;

    //     $bestStart = null;

    //     $clearning_type = 2;

    //     $maxofbatch_campaign = 1;

    //     // tim phòng tối ưu
    //     foreach ($rooms as $room) {

    //         if ($mode) {

    //             $campaign_index = 1 + ($room->campaign_index - 1) * $tasks->count();
    //         } else {

    //             $campaign_index = 1;
    //         }

    //         $intervalTimeMinutes = (float) $room->p_time_minutes + ((float) $room->m_time_minutes) * (float) $campaign_index;

    //         if ((float) $room->C2_time_minutes > 0) {

    //             $C2_time_minutes = (float) $room->C2_time_minutes;

    //             $clearning_type = 2;
    //         } else {

    //             $C2_time_minutes = (float) $room->C1_time_minutes;

    //             $clearning_type = 1;
    //         }

    //         $candidateStart = $this->findEarliestSlot2(
    //             $room->room_id,
    //             $earliestStart,
    //             $intervalTimeMinutes,
    //             $C2_time_minutes,
    //             $task->tank,
    //             $task->keep_dry,
    //             'stage_plan',
    //             2,
    //             60
    //         );

    //         if ($bestStart === null || $candidateStart->lt($bestStart)) {

    //             $bestRoom = $room->room_id;

    //             $bestStart = $candidateStart;

    //             $bestEnd = $bestStart->copy()->addMinutes($intervalTimeMinutes);

    //             $start_clearning = $bestEnd->copy();

    //             $end_clearning = $bestStart->copy()->addMinutes($intervalTimeMinutes + $C2_time_minutes);

    //             $maxofbatch_campaign = $room->maxofbatch_campaign;
    //         }
    //     }

    //     $bestStart = $this->skipOffTime($bestStart, $this->offDate, $bestRoom);

    //     $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $intervalTimeMinutes, $bestRoom, $this->work_sunday);

    //     $start_clearning = $bestEnd->copy();

    //     $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $C2_time_minutes, $bestRoom, $this->work_sunday);

    //     if ($mode) {

    //         $count_max = 1;

    //         foreach ($tasks as $task) {

    //             $this->saveSchedule(
    //                 1,
    //                 $task->id,
    //                 $bestRoom,
    //                 $bestStart,
    //                 $bestEnd,
    //                 $start_clearning,
    //                 $end_clearning,
    //                 $clearning_type,
    //                 1,
    //             );

    //             $count_max++;

    //             $this->processed_stage_code_Id[] = $task->id;

    //             if ($count_max > $maxofbatch_campaign) {
    //                 return;
    //             }
    //         }
    //     } else {

    //         $this->saveSchedule(
    //             1,
    //             $task->id,
    //             $bestRoom,
    //             $bestStart,
    //             $bestEnd,
    //             $start_clearning,
    //             $end_clearning,
    //             $clearning_type,
    //             1,
    //         );

    //         $this->processed_stage_code_Id[] = $task->id;
    //     }
    // }

    /**
     * Cân NL nhiều lần (user 10/12/2026): lần k ≥ 2 xếp CÙNG PHÒNG với lần k-1 thì LIÊN TỤC - bắt đầu ngay khi lần k-1 xong,
     * giữa 2 lần chỉ vệ sinh cấp I (C1 định mức lần k-1) thay vì cấp II; khác phòng thì chạy song song được.
     * Trả về lần k-1 đã có lịch của lô đầu nhóm (kèm danh sách lô cùng nhóm chiến dịch $tasks) hoặc null.
     */
    protected function previousWeighPart($task, $tasks)
    {
        if ((int) ($task->stage_code ?? 0) !== 1 || (int) ($task->weigh_index ?? 1) < 2) {
            return null;
        }
        $prev = DB::table('stage_plan')
            ->where('plan_master_id', $task->plan_master_id)
            ->where('stage_code', 1)
            ->where('weigh_index', (int) $task->weigh_index - 1)
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNotNull('start')
            ->whereNotNull('end')
            ->whereNotNull('resourceId')
            ->first(['id', 'resourceId', 'start', 'end', 'start_clearning', 'end_clearning', 'title_clearning', 'weigh_index']);
        if (! $prev) {
            return null;
        }
        // Các dòng cùng khối với lần trước (chiến dịch cân: mọi lô chung 1 khối giờ ở cùng phòng)
        $prev->block_ids = DB::table('stage_plan')
            ->whereIn('plan_master_id', collect($tasks)->pluck('plan_master_id')->push($task->plan_master_id)->unique()->values())
            ->where('stage_code', 1)
            ->where('weigh_index', (int) $prev->weigh_index)
            ->where('resourceId', $prev->resourceId)
            ->where('start', $prev->start)
            ->where('finished', 0)
            ->pluck('id')
            ->all();
        $prev->c1 = (float) (DB::table('quota')
            ->where('intermediate_code', $task->intermediate_code)
            ->where('stage_code', 1)
            ->where('weigh_index', (int) $prev->weigh_index)
            ->where('room_id', $prev->resourceId)
            ->value(DB::raw('TIME_TO_SEC(C1_time)/60')) ?? 0);

        return $prev;
    }

    /** Giờ kết thúc vệ sinh cấp I của lần trước = giờ lần sau bắt đầu nếu xếp liền (đã bỏ thời gian ngoài ca) */
    protected function contiguousStartAfter($prevPart): Carbon
    {
        $end = Carbon::parse($prevPart->end);

        return $prevPart->c1 > 0
            ? $this->addWorkingMinutes($end->copy(), (int) round($prevPart->c1), (int) $prevPart->resourceId, $this->work_sunday)
            : $end->copy();
    }

    /**
     * Khe liền sau lần cân trước ở phòng $roomId (vệ sinh lần trước tạm rút về cấp I để thử), null nếu khe đó đã có lịch
     * khác chiếm. Không đổi dữ liệu: thử xong trả vệ sinh lần trước về như cũ.
     */
    protected function contiguousWeighStart($prevPart, int $roomId, float $intervalTimeMinutes, float $C2_time_minutes, $task): ?Carbon
    {
        $contigStart = $this->contiguousStartAfter($prevPart);
        $original = DB::table('stage_plan')->whereIn('id', $prevPart->block_ids)->get(['id', 'start_clearning', 'end_clearning', 'title_clearning']);

        try {
            $this->setWeighBlockCleaning($prevPart, $contigStart);
            $slot = $this->findEarliestSlot2($roomId, $contigStart->copy(), $intervalTimeMinutes, $C2_time_minutes, $task->tank, $task->keep_dry, 'stage_plan', 2, 60);
        } finally {
            foreach ($original as $o) {
                DB::table('stage_plan')->where('id', $o->id)->update([
                    'start_clearning' => $o->start_clearning,
                    'end_clearning' => $o->end_clearning,
                    'title_clearning' => $o->title_clearning,
                ]);
            }
        }
        $expected = $this->skipOffTime($contigStart->copy(), $this->offDate ?? []);

        return ($slot instanceof Carbon && $slot->eq($expected)) ? $slot : null;
    }

    /**
     * Cân NL nhiều lần - thao tác tay (kéo thả, thả từ danh sách chờ; user 10/12/2026 "cùng phòng thì liên tục, khác phòng
     * thì song song cũng được"): sau khi ghi, lần k ≥ 2 CÙNG PHÒNG với lần k-1 được kéo về liền sau lần k-1 (start = end
     * lần k-1 + C1, cả khối cân chung dịch theo, giữ thời lượng) và vệ sinh lần k-1 rút về VS-I. Lần k nằm KHÁC phòng mà
     * lần k-1 còn VS-I (do từng xếp liền) thì trả vệ sinh lần k-1 về VS-II (C2 định mức). Bỏ qua lần đã nhận phòng / xong.
     *
     * @param  array<int|string>  $ids  id stage_plan vừa thay đổi (dòng cân lần k hoặc k-1)
     * @return int[]  id các dòng bị dịch / đổi vệ sinh thêm
     */
    protected function normalizeWeighContiguity(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids) {
            return [];
        }

        $pairs = [];
        $rows = DB::table('stage_plan')->whereIn('id', $ids)->where('stage_code', 1)->where('active', 1)
            ->get(['plan_master_id', 'weigh_index']);
        foreach ($rows as $r) {
            $k = max(1, (int) $r->weigh_index);
            if ($k >= 2) {
                $pairs["{$r->plan_master_id}|{$k}"] = [(int) $r->plan_master_id, $k];
            }
            $pairs[$r->plan_master_id . '|' . ($k + 1)] = [(int) $r->plan_master_id, $k + 1];
        }
        uasort($pairs, fn($a, $b) => $a[1] <=> $b[1]);

        $touched = [];
        foreach ($pairs as [$pm, $k]) {
            $cur = DB::table('stage_plan')->where('plan_master_id', $pm)->where('stage_code', 1)
                ->where('weigh_index', $k)->where('active', 1)->first();
            if (! $cur || (int) $cur->finished === 1 || $cur->actual_start || ! $cur->start || ! $cur->end || ! $cur->resourceId) {
                continue;
            }
            $block = $this->withWeighBlockSiblings(collect([$cur]))
                ->filter(fn($r) => (int) $r->finished === 0 && ! $r->actual_start)->values();
            $intermediate = DB::table('finished_product_category')->where('id', $cur->product_caterogy_id)->value('intermediate_code');
            $task = (object) ['stage_code' => 1, 'weigh_index' => $k, 'plan_master_id' => $pm, 'intermediate_code' => $intermediate];
            $prev = $this->previousWeighPart($task, $block->map(fn($r) => (object) ['plan_master_id' => $r->plan_master_id]));
            if (! $prev) {
                continue;
            }

            if ((int) $prev->resourceId === (int) $cur->resourceId) {
                $contig = $this->contiguousStartAfter($prev);
                $delta = $contig->getTimestamp() - Carbon::parse($cur->start)->getTimestamp();
                if ($delta !== 0) {
                    foreach ($block as $r) {
                        $shift = fn($t) => $t ? Carbon::parse($t)->addSeconds($delta) : null;
                        DB::table('stage_plan')->where('id', $r->id)->update([
                            'start' => $shift($r->start),
                            'end' => $shift($r->end),
                            'start_clearning' => $shift($r->start_clearning),
                            'end_clearning' => $shift($r->end_clearning),
                        ]);
                        $touched[] = (int) $r->id;
                    }
                }
                $this->shrinkPreviousWeighCleaning($prev);
                $touched = array_merge($touched, array_map('intval', $prev->block_ids));
            } elseif ($prev->title_clearning === 'VS-I') {
                $c2 = (float) (DB::table('quota')
                    ->where('intermediate_code', $intermediate)
                    ->where('stage_code', 1)
                    ->where('weigh_index', (int) $prev->weigh_index)
                    ->where('room_id', $prev->resourceId)
                    ->value(DB::raw('TIME_TO_SEC(C2_time)/60')) ?? 0);
                if ($c2 > 0) {
                    $end = Carbon::parse($prev->end);
                    DB::table('stage_plan')->whereIn('id', $prev->block_ids)->update([
                        'start_clearning' => $end,
                        'end_clearning' => $this->addWorkingMinutes($end->copy(), (int) round($c2), (int) $prev->resourceId, $this->work_sunday),
                        'title_clearning' => 'VS-II',
                    ]);
                    $touched = array_merge($touched, array_map('intval', $prev->block_ids));
                }
            }
        }

        return array_values(array_unique($touched));
    }

    /**
     * PC / THT tách nhiều lần – vệ sinh giữa 2 lần CÙNG LÔ nằm liền nhau trong một phòng (user 11/12/2026: THT1 TĐN S13 →
     * THT2 cán ép S1 → THT3 S13; S13 cho lô khác chen vào giữa, không có lô chen thì chỉ vệ sinh cấp I vì cùng sản phẩm).
     *
     * $phase 'post' (sau khi xếp / thả / lưu): lịch P (chưa nhận phòng, chưa xong) mà lịch kế tiếp trong phòng là lần PC / THT
     * khác của CÙNG LÔ → vệ sinh P rút về VS-I (C1 định mức của P); P đang VS-I (không thuộc chiến dịch) mà lịch kế tiếp là lô
     * khác / không còn → trả VS-II (C2).
     * $phase 'pre' (trước khi sắp lịch tự động / thủ công): trả VS-II cho lịch VS-I loại này còn KHOẢNG TRỐNG ≥ C2 tới lần sau
     * để bộ tìm khe thấy phòng bận đủ C2 – lô chen vào giữa luôn có đủ VS-II; lượt 'post' rút lại nếu không có lô chen.
     *
     * Chỉ xét lô của phân xưởng có PC / THT tách (weigh_index > 1). Trả về id các dòng đã đổi vệ sinh.
     */
    protected function normalizeSplitRoomCleaning(string $phase = 'post', ?string $production = null): array
    {
        $production = $production ?? session('user.production_code');
        $pmIds = DB::table('stage_plan')
            ->where('deparment_code', $production)
            ->whereIn('stage_code', WeighSplit::SHARED_ROOM_STAGES)
            ->where('weigh_index', '>', 1)
            ->where('active', 1)
            ->where('finished', 0)
            ->distinct()
            ->pluck('plan_master_id');
        if ($pmIds->isEmpty()) {
            return [];
        }

        $rows = DB::table('stage_plan as sp')
            ->leftJoin('finished_product_category as fpc', 'sp.product_caterogy_id', '=', 'fpc.id')
            ->whereIn('sp.plan_master_id', $pmIds)
            ->whereIn('sp.stage_code', WeighSplit::SHARED_ROOM_STAGES)
            ->where('sp.active', 1)
            ->where('sp.finished', 0)
            ->whereNull('sp.actual_start')
            ->whereNotNull('sp.start')
            ->whereNotNull('sp.end')
            ->whereNotNull('sp.resourceId')
            ->get(['sp.id', 'sp.plan_master_id', 'sp.stage_code', 'sp.weigh_index', 'sp.resourceId', 'sp.start', 'sp.end',
                'sp.start_clearning', 'sp.end_clearning', 'sp.title_clearning', 'sp.campaign_code', 'fpc.intermediate_code']);

        $quotaMin = function ($row, string $col) {
            $v = DB::table('quota')
                ->where('intermediate_code', $row->intermediate_code)
                ->where('stage_code', $row->stage_code)
                ->where('weigh_index', WeighSplit::quotaIndex($row->stage_code, $row->weigh_index))
                ->where('room_id', $row->resourceId)
                ->value(DB::raw("TIME_TO_SEC({$col})/60"));

            return $v === null ? null : (int) round((float) $v);
        };

        $touched = [];
        foreach ($rows as $p) {
            $next = DB::table('stage_plan')
                ->where('resourceId', $p->resourceId)
                ->where('active', 1)
                ->where('id', '!=', $p->id)
                ->whereNotNull('start')
                ->where('start', '>=', $p->end)
                ->orderBy('start')
                ->first(['id', 'plan_master_id', 'stage_code', 'start']);
            $sameLotNext = $next && (int) $next->plan_master_id === (int) $p->plan_master_id
                && in_array((int) $next->stage_code, WeighSplit::SHARED_ROOM_STAGES, true);
            $end = Carbon::parse($p->end);

            if ($phase === 'pre') {
                if ($p->title_clearning !== 'VS-I' || $p->campaign_code) {
                    continue;
                }
                $c2 = $quotaMin($p, 'C2_time');
                if ($c2 === null) {
                    continue;
                }
                $c2End = $this->addWorkingMinutes($end->copy(), $c2, (int) $p->resourceId, (bool) ($this->work_sunday ?? false));
                // Lần sau cùng lô nằm sát (khoảng trống < C2): giữ VS-I, không lô nào chen vừa
                if ($sameLotNext && Carbon::parse($next->start)->lt($c2End)) {
                    continue;
                }
                DB::table('stage_plan')->where('id', $p->id)->update(['start_clearning' => $end, 'end_clearning' => $c2End, 'title_clearning' => 'VS-II']);
                $touched[] = (int) $p->id;
                continue;
            }

            if ($sameLotNext && $p->title_clearning !== 'VS-I') {
                $c1 = $quotaMin($p, 'C1_time');
                if ($c1 === null) {
                    continue;
                }
                $c1End = $this->addWorkingMinutes($end->copy(), $c1, (int) $p->resourceId, (bool) ($this->work_sunday ?? false));
                DB::table('stage_plan')->where('id', $p->id)->update(['start_clearning' => $end, 'end_clearning' => $c1End, 'title_clearning' => 'VS-I']);
                $touched[] = (int) $p->id;
            } elseif (! $sameLotNext && $p->title_clearning === 'VS-I' && ! $p->campaign_code) {
                $c2 = $quotaMin($p, 'C2_time');
                if ($c2 === null) {
                    continue;
                }
                $c2End = $this->addWorkingMinutes($end->copy(), $c2, (int) $p->resourceId, (bool) ($this->work_sunday ?? false));
                DB::table('stage_plan')->where('id', $p->id)->update(['start_clearning' => $end, 'end_clearning' => $c2End, 'title_clearning' => 'VS-II']);
                $touched[] = (int) $p->id;
            }
        }

        if ($touched) {
            $this->roomAvailability = []; // cache phòng của lượt sắp lịch đang chạy không còn đúng
        }

        return array_values(array_unique($touched));
    }

    /**
     * Lõi (sheduleNotCampaing): lần PC / THT của lô tách chọn phòng mà lịch đứng ngay trước trong phòng là lần PC / THT khác
     * của CÙNG LÔ → vệ sinh lịch đó chỉ cấp I, lần này được bắt đầu ngay sau VS-I (không phải chờ hết VS-II). Trả về giờ bắt
     * đầu mới (hoặc giờ cũ nếu không áp dụng). Ghi luôn VS-I cho lịch trước.
     */
    protected function pullAfterSameLotPart($task, int $roomId, Carbon $bestStart, Carbon $earliestStart): Carbon
    {
        if (! in_array((int) $task->stage_code, WeighSplit::SHARED_ROOM_STAGES, true)) {
            return $bestStart;
        }
        $prev = DB::table('stage_plan')
            ->where('resourceId', $roomId)
            ->where('active', 1)
            ->where('id', '!=', $task->id)
            ->whereNotNull('start')
            ->where('start', '<', $bestStart)
            ->orderBy('start', 'desc')
            ->first(['id', 'plan_master_id', 'stage_code', 'weigh_index', 'end', 'end_clearning', 'title_clearning', 'finished', 'actual_start']);
        if (! $prev || (int) $prev->plan_master_id !== (int) $task->plan_master_id
            || ! in_array((int) $prev->stage_code, WeighSplit::SHARED_ROOM_STAGES, true)
            || (int) $prev->finished === 1 || $prev->actual_start || ! $prev->end) {
            return $bestStart;
        }
        $c1 = DB::table('quota')
            ->where('intermediate_code', $task->intermediate_code)
            ->where('stage_code', $prev->stage_code)
            ->where('weigh_index', WeighSplit::quotaIndex($prev->stage_code, $prev->weigh_index))
            ->where('room_id', $roomId)
            ->value(DB::raw('TIME_TO_SEC(C1_time)/60'));
        if ($c1 === null) {
            return $bestStart;
        }
        $end = Carbon::parse($prev->end);
        $c1End = $this->addWorkingMinutes($end->copy(), (int) round((float) $c1), $roomId, (bool) ($this->work_sunday ?? false));
        if ($prev->end_clearning && Carbon::parse($prev->end_clearning)->gt($bestStart)) {
            return $bestStart; // lịch trước vẫn chồng sang khe đã chọn: không đụng
        }
        DB::table('stage_plan')->where('id', $prev->id)->update(['start_clearning' => $end, 'end_clearning' => $c1End, 'title_clearning' => 'VS-I']);
        $candidate = $this->skipOffTime($c1End->copy()->max($earliestStart), $this->offDate ?? [], $roomId);

        return $candidate->lt($bestStart) ? $candidate : $bestStart;
    }

    /** Lần cân sau đã chọn xếp liền: rút hẳn vệ sinh của khối lần trước về cấp I */
    protected function shrinkPreviousWeighCleaning($prevPart): void
    {
        $this->setWeighBlockCleaning($prevPart, $this->contiguousStartAfter($prevPart));
    }

    private function setWeighBlockCleaning($prevPart, Carbon $cleanEnd): void
    {
        DB::table('stage_plan')->whereIn('id', $prevPart->block_ids)->update([
            'start_clearning' => Carbon::parse($prevPart->end),
            'end_clearning' => $cleanEnd,
            'title_clearning' => 'VS-I',
        ]);
    }

    protected function scheduleweight($tasks, int $waite_time = 0, $mode = false, ?Carbon $start_date = null)
    {

        $now = Carbon::now();

        $minute = $now->minute;

        $roundedMinute = ceil($minute / 15) * 15;

        if ($roundedMinute == 60) {

            $now->addHour();

            $roundedMinute = 0;
        }

        $now->minute($roundedMinute)->second(0)->microsecond(0);

        $candidates[] = $now;

        $exactNextStartStr = null;
        $expiredDate = null;
        if ($mode) {

            $task = $tasks->first();

            $exactNextStartStr = $tasks->min('next_start');
            $start = Carbon::parse($exactNextStartStr)->setTime(6, 0, 0);
            $exactNextStart = $exactNextStartStr ? Carbon::parse($exactNextStartStr) : null;

            $expiredDateStr = $tasks->min('expired_material_date');
            $expiredDate = $expiredDateStr ? Carbon::parse($expiredDateStr)->startOfDay() : null;
        } else {

            $task = $tasks;

            $exactNextStartStr = $task->next_start;
            $start = Carbon::parse($exactNextStartStr)->setTime(6, 0, 0);
            $exactNextStart = $exactNextStartStr ? Carbon::parse($exactNextStartStr) : null;

            $expiredDateStr = $task->expired_material_date ?? null;
            $expiredDate = $expiredDateStr ? Carbon::parse($expiredDateStr)->startOfDay() : null;
        }

        $daysToSubtract = 7;

        while ($daysToSubtract > 0) {

            $start->subDay();

            // nếu không phải ngày nghỉ → tính là 1 ngày làm việc
            if (! in_array($start->toDateString(), $this->selectedDates, true)) {

                $daysToSubtract--;
            }
        }

        $candidates[] = $start;

        $candidates[] = $start_date;

        // nếu có after_weigth_date
        if (! empty($task->after_weigth_date)) {

            $candidates[] = Carbon::parse($task->after_weigth_date);
        }

        if (! empty($task->allow_weight_before_date)) {

            $candidates[] = Carbon::parse($task->allow_weight_before_date);
        }

        // Lấy max
        $earliestStart = collect($candidates)->max();

        // chọn phòng sx
        if ($task->required_room_code != null) {

            if ($task->required_room_code != null) {

                $room_code = $task->required_room_code;
            }

            $room_id = DB::table('room')->where('code', $room_code)->value('id');

            $rooms = DB::table('quota')->select(
                'room_id',
                'campaign_index',
                'maxofbatch_campaign',
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
            )
                ->where('intermediate_code', $task->intermediate_code)
                ->where('stage_code', $task->stage_code)
                ->where('weigh_index', WeighSplit::quotaIndex($task->stage_code, $task->weigh_index ?? 1))
                ->where('room_id', $room_id)
                ->get();
        } else {

            $rooms = DB::table('quota')->select(
                'room_id',
                'campaign_index',
                'maxofbatch_campaign',
                DB::raw('(TIME_TO_SEC(p_time)/60) as p_time_minutes'),
                DB::raw('(TIME_TO_SEC(m_time)/60) as m_time_minutes'),
                DB::raw('(TIME_TO_SEC(C1_time)/60) as C1_time_minutes'),
                DB::raw('(TIME_TO_SEC(C2_time)/60) as C2_time_minutes')
            )
                ->where('intermediate_code', $task->intermediate_code)
                ->where('stage_code', $task->stage_code)
                ->where('weigh_index', WeighSplit::quotaIndex($task->stage_code, $task->weigh_index ?? 1))
                ->where('active', 1)
                ->orderBy('room_id', 'desc')
                ->get();
        }

        // phòng phù hợp (quota)

        $bestRoom = null;

        $bestStart = null;

        $clearning_type = 2;

        $maxofbatch_campaign = 1;

        // Cân NL nhiều lần (user 10/12/2026): lần k ≥ 2 xếp CÙNG PHÒNG với lần k-1 thì phải liên tục, khác phòng thì song song
        $prevPart = $this->previousWeighPart($task, $mode ? $tasks : collect([$task]));

        $contig = null;

        $fallback = null;

        // tim phòng tối ưu
        foreach ($rooms as $room) {

            if ($mode) {
                // Khối n lô = P + M × (1 + (hệ số − 1) × (n − 1)): lô đầu trọn M, mỗi lô thêm (hệ số − 1) × M.
                // Khớp WeighingAssistService::planChunk (user 25/11/2026; trước đây × n nên chiến dịch 1 lô dài hơn lô lẻ).
                $campaign_index = 1 + (max(1.0, (float) $room->campaign_index) - 1) * max(0, $tasks->count() - 1);
            } else {

                $campaign_index = 1;
            }

            $intervalTimeMinutes = (float) $room->p_time_minutes + ((float) $room->m_time_minutes) * (float) $campaign_index;

            if ((float) $room->C2_time_minutes > 0) {

                $C2_time_minutes = (float) $room->C2_time_minutes;

                $clearning_type = 2;
            } else {

                $C2_time_minutes = (float) $room->C1_time_minutes;

                $clearning_type = 1;
            }

            $candidateStart = $this->findEarliestSlot2(
                $room->room_id,
                $earliestStart,
                $intervalTimeMinutes,
                $C2_time_minutes,
                $task->tank,
                $task->keep_dry,
                'stage_plan',
                2,
                60
            );

            if ($prevPart && (int) $room->room_id === (int) $prevPart->resourceId) {

                // Cùng phòng với lần trước: chỉ nhận đúng khe liền sau lần trước; không liền được thì bỏ phòng này
                // (giữ làm phương án cuối nếu không còn phòng nào khác)
                $fallback = ['room' => $room, 'start' => $candidateStart, 'interval' => $intervalTimeMinutes, 'c2' => $C2_time_minutes, 'type' => $clearning_type];
                $contigStart = $this->contiguousWeighStart($prevPart, (int) $room->room_id, $intervalTimeMinutes, $C2_time_minutes, $task);
                if (! $contigStart) {
                    continue;
                }
                $candidateStart = $contigStart;
            }

            if ($bestStart === null || $candidateStart->lt($bestStart)) {

                $bestRoom = $room->room_id;

                $bestStart = $candidateStart;

                $bestEnd = $bestStart->copy()->addMinutes($intervalTimeMinutes);

                $start_clearning = $bestEnd->copy();

                $end_clearning = $bestStart->copy()->addMinutes($intervalTimeMinutes + $C2_time_minutes);

                $maxofbatch_campaign = $room->maxofbatch_campaign;

                // Thời lượng / vệ sinh của phòng được chọn (trước đây sau vòng lặp dùng số của phòng duyệt CUỐI)
                $best = ['interval' => $intervalTimeMinutes, 'c2' => $C2_time_minutes, 'type' => $clearning_type];

                $contig = ($prevPart && (int) $room->room_id === (int) $prevPart->resourceId) ? $bestStart->copy() : null;
            }
        }

        if ($bestRoom === null && $fallback) {

            // Chỉ còn phòng của lần trước mà không liền được: xếp khe sớm nhất như cũ
            $bestRoom = $fallback['room']->room_id;
            $bestStart = $fallback['start'];
            $maxofbatch_campaign = $fallback['room']->maxofbatch_campaign;
            $best = ['interval' => $fallback['interval'], 'c2' => $fallback['c2'], 'type' => $fallback['type']];
        }

        if (isset($best)) {

            $intervalTimeMinutes = $best['interval'];
            $C2_time_minutes = $best['c2'];
            $clearning_type = $best['type'];
        }

        // Liền sau lần trước cùng phòng: rút vệ sinh của lần trước về cấp I (giữa 2 lần cân của cùng lô)
        if ($contig) {
            $this->shrinkPreviousWeighCleaning($prevPart);
        }

        $bestStart = $this->skipOffTime($bestStart, $this->offDate, $bestRoom);

        $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $intervalTimeMinutes, $bestRoom, $this->work_sunday);

        $isOverlap = false;

        // Upper Bound 1: Không được bắt đầu sau khi NL hết hạn
        if ($expiredDate && $bestStart->startOfDay()->gt($expiredDate)) {
            $bestStart = $expiredDate->copy()->setTime(8, 0);
            // Tránh ngày nghỉ bằng cách lùi về (subDay) cho đến khi gặp ngày làm việc
            while (in_array($bestStart->toDateString(), $this->selectedDates, true) || in_array($bestStart->toDateString(), $this->offDate)) {
                $bestStart->subDay();
            }
            $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $intervalTimeMinutes, $bestRoom, $this->work_sunday);
            $isOverlap = true;
        }

        // Upper Bound 2: Không được kết thúc sau khi công đoạn tiếp theo bắt đầu
        if (isset($exactNextStart) && $exactNextStart && $bestEnd->gt($exactNextStart)) {
            $isOverlap = true;
            $bestEnd = $exactNextStart->copy();
            $bestStart = $bestEnd->copy()->subMinutes((int) $intervalTimeMinutes);
            while (in_array($bestStart->toDateString(), $this->selectedDates, true) || in_array($bestStart->toDateString(), $this->offDate)) {
                $bestStart->subDay();
            }
        }

        // Lower Bound: Đảm bảo không bị lùi về quá khứ hoặc trước earliestStart (ngày nguyên liệu về)
        if (isset($earliestStart) && $bestStart->lt($earliestStart)) {
            $bestStart = $earliestStart->copy();
            $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $intervalTimeMinutes, $bestRoom, $this->work_sunday);
            $isOverlap = true;
        }

        if ($bestStart->lt($now)) {
            $bestStart = $now->copy();
            $bestEnd = $this->addWorkingMinutes($bestStart->copy(), (float) $intervalTimeMinutes, $bestRoom, $this->work_sunday);
        }

        $start_clearning = $bestEnd->copy();

        $end_clearning = $this->addWorkingMinutes($start_clearning->copy(), (float) $C2_time_minutes, $bestRoom, $this->work_sunday);

        if ($mode) {

            $count_max = 1;

            foreach ($tasks as $task) {

                $this->saveSchedule(
                    1,
                    $task->id,
                    $bestRoom,
                    $bestStart,
                    $bestEnd,
                    $start_clearning,
                    $end_clearning,
                    $clearning_type,
                    1,
                    null,
                    $isOverlap
                );

                $count_max++;

                $this->processed_stage_code_Id[] = $task->id;

                if ($count_max > $maxofbatch_campaign) {
                    return;
                }
            }
        } else {

            $this->saveSchedule(
                1,
                $task->id,
                $bestRoom,
                $bestStart,
                $bestEnd,
                $start_clearning,
                $end_clearning,
                $clearning_type,
                1,
                null,
                $isOverlap
            );

            $this->processed_stage_code_Id[] = $task->id;
        }
    }

    public function addWorkingMinutes(Carbon $start, int $minutes, int $roomId, bool $workSunday = false): Carbon
    {

        $room = DB::table('room')->where('id', $roomId)->first();

        if (! $room) {
            return $start;
        }

        $current = $start->copy();

        $remain = $minutes;

        // ===== Khai báo ca làm việc =====
        $shifts = [];

        if ($room->sheet_regular == 1) {

            // Ca hành chánh
            $shifts[] = ['start' => 7,  'end' => 16];
        } else {

            if ($room->sheet_1 == 1) {
                $shifts[] = ['start' => 6,   'end' => 14];
            }

            if ($room->sheet_2 == 1) {
                $shifts[] = ['start' => 14,  'end' => 22];
            }

            if ($room->sheet_3 == 1) {
                $shifts[] = ['start' => 22,  'end' => 30];
            }
            // qua ngày
        }

        if (empty($shifts)) {
            return $current;
        }

        while ($remain > 0) {

            // ===== chủ nhật =====
            // Chủ nhật phân xưởng của phòng được đánh dấu đi làm (off_days_exception) thì tính là ngày làm
            if (! $workSunday && $current->isSunday()
                && ! isset(OffDays::exceptionDates($room->deparment_code ?? null)[$current->toDateString()])) {

                $current = $current->addDay()->setTime($shifts[0]['start'] % 24, 0, 0);

                continue;
            }

            $hour = $current->hour + ($current->hour < 6 ? 24 : 0);

            // ===== Tìm ca hiện tại =====
            $currentShift = null;

            foreach ($shifts as $shift) {

                if ($hour >= $shift['start'] && $hour < $shift['end']) {

                    $currentShift = $shift;

                    break;
                }
            }

            // ===== ngoài ca → nhảy ca kế =====
            if (! $currentShift) {

                $jumped = false;

                foreach ($shifts as $shift) {

                    if ($hour < $shift['start']) {

                        $current = $current->setTime($shift['start'] % 24, 0, 0);

                        $jumped = true;

                        break;
                    }
                }

                if (! $jumped) {

                    $current = $current->addDay()
                        ->setTime($shifts[0]['start'] % 24, 0, 0);
                }

                continue;
            }

            // ===== Trong ca =====
            $endOfShift = $current->copy()->setTime(
                $currentShift['end'] % 24,
                0,
                0
            );

            if ($currentShift['end'] >= 24) {

                $endOfShift->addDay();
            }

            $canWork = $current->diffInMinutes($endOfShift);

            // ===== làm chưa hết ca =====
            if ($remain <= $canWork) {

                return $current->addMinutes($remain);
            }

            // ===== Làm hết ca =====
            $remain -= $canWork;

            $current = $endOfShift;
        }

        return $current;
    }

    protected function findLatestSlot(
        $roomId,
        $latestEnd,
        $beforeIntervalMinutes,
        $afterIntervalMinutes,
        $time_clearning_tank = 60,

        ?Carbon $start_date = null,
        bool $requireTank = false,
        bool $requireAHU = false,
        int $maxTank = 2,
        string $stage_plan_table = 'stage_plan'
    ) {

        $this->loadRoomAvailability('desc', $roomId);

        $start_date = $start_date ?? Carbon::now();

        $AHU_group = DB::table('room')->where('id', $roomId)->value('AHU_group');

        if (! isset($this->roomAvailability[$roomId])) {

            $this->roomAvailability[$roomId] = [];
        }

        $busyList = $this->roomAvailability[$roomId];
        // collect($this->roomAvailability[$roomId])->sortByDesc('end');
        $current_end_clearning = Carbon::parse($latestEnd)->copy()->addMinutes($afterIntervalMinutes);

        $tryCount = 0;
        $loop_count2 = 0;

        while (true) {
            $loop_count2++;
            if ($loop_count2 > 1000) {
                return null;
            }

            foreach ($busyList as $busy) {

                // nếu current nằm sau block bận
                if ($current_end_clearning->gt($busy['end'])) {

                    $gap = $current_end_clearning->diffInMinutes($busy['end']);

                    if ($gap >= ($beforeIntervalMinutes + $afterIntervalMinutes)) {

                        // kiểm tra tank nếu cần
                        if ($requireTank == true) {

                            $bestEnd = $current_end_clearning->copy()->subMinutes($afterIntervalMinutes);

                            $bestStart = $bestEnd->copy()->subMinutes($beforeIntervalMinutes);

                            $overlapTankCount = DB::table($stage_plan_table)
                                ->whereNotNull('start')
                                ->where('tank', 1)
                                ->where('stage_code', 3)
                                ->where('start', '<', $bestEnd)
                                ->where('end', '>', $bestStart)
                                ->count();

                            if ($overlapTankCount >= $maxTank) {

                                // Nếu tank đã đầy thì lùi thêm 15 phút và thử lại
                                $current_end_clearning = $bestStart->copy()->addMinutes($beforeIntervalMinutes + $time_clearning_tank);

                                $tryCount++;

                                if ($tryCount > 100) {
                                    return false;
                                }

                                // tránh vòng lặp vô hạn
                                continue;
                                // quay lại while
                            }
                        }

                        if ($requireAHU == true && $AHU_group == true) {

                            $bestEnd = $current_end_clearning->copy()->subMinutes($afterIntervalMinutes);

                            $bestStart = $bestEnd->copy()->subMinutes($beforeIntervalMinutes);

                            $overlapAHUCount = DB::table($stage_plan_table)
                                ->whereNotNull('start')
                                ->where('stage_code', 7)
                                ->where('keep_dry', 1)
                                ->where('AHU_group', $AHU_group)
                                ->where('start', '<', $bestEnd)
                                ->where('end', '>', $bestStart)
                                ->count();

                            if ($overlapAHUCount >= 3) {

                                $current_end_clearning = $bestStart
                                    ->copy()
                                    ->addMinutes($beforeIntervalMinutes);

                                $tryCount++;

                                if ($tryCount > 100) {
                                    return false;
                                }

                                // tránh vòng lặp vô hạn
                                continue;
                                // quay lại vòng while
                            }
                        }

                        return $current_end_clearning;
                    }
                }

                // nếu current rơi vào block bận
                if ($current_end_clearning->gt($busy['start'])) {

                    $current_end_clearning = $busy['start']->copy();
                }
            }

            if (($current_end_clearning->copy()->subMinutes($beforeIntervalMinutes + $afterIntervalMinutes))->lt($start_date)) {

                return false;
            }

            // kiểm tra tank ở vị trí cuối cùng (ngoài busylist)
            if ($requireTank == true) {

                $bestEnd = $current_end_clearning->copy()->subMinutes($afterIntervalMinutes);

                $bestStart = $bestEnd->copy()->subMinutes($beforeIntervalMinutes);

                $overlapTankCount = DB::table($stage_plan_table)
                    ->whereNotNull('start')
                    ->where('tank', 1)
                    ->where('stage_code', 3)
                    ->where('start', '<', $bestEnd)
                    ->where('end', '>', $bestStart)
                    ->count();

                if ($overlapTankCount >= $maxTank) {

                    // $current_end_clearning = $bestStart->copy()->subMinutes(15);
                    $current_end_clearning = $bestStart->copy()->addMinutes($beforeIntervalMinutes + $time_clearning_tank);

                    $tryCount++;

                    if ($tryCount > 100) {
                        return false;
                    }

                    continue;
                    // thử lại
                }
            }

            if ($requireAHU == true && $AHU_group == true) {

                $bestEnd = $current_end_clearning->copy()->subMinutes($afterIntervalMinutes);

                $bestStart = $bestEnd->copy()->subMinutes($beforeIntervalMinutes);

                $overlapAHUCount = DB::table($stage_plan_table)
                    ->whereNotNull('start')
                    ->where('stage_code', 7)
                    ->where('keep_dry', 1)
                    ->where('AHU_group', $AHU_group)
                    ->where('start', '<', $bestEnd)
                    ->where('end', '>', $bestStart)
                    ->count();

                if ($overlapAHUCount >= $maxTank) {

                    // $current_end_clearning = $bestStart->copy()->subMinutes(15);
                    $current_end_clearning = $bestStart->copy()->addMinutes($beforeIntervalMinutes);

                    $tryCount++;

                    if ($tryCount > 100) {
                        return false;
                    }

                    continue;
                    // thử lại
                }
            }

            return $current_end_clearning;
        }
    }


    protected function syncPackagingDate($stagePlanId, $date, $type, $updateType = null)
    {
        $plan = DB::table('stage_plan')->where('id', $stagePlanId)->first(['received', 'received_second_packaging']);
        if ($plan) {
            if ($type == 0 && $plan->received == 1) {
                return;
            }
            if ($type == 1 && $plan->received_second_packaging == 1) {
                return;
            }
        }

        $latest = DB::table('packaging_issuance_date')
            ->where('stage_plane_id', $stagePlanId)
            ->where('type_packaging', $type)
            ->orderBy('ver', 'desc')
            ->first();

        $latestDateStr = ($latest && $latest->receive_packaging_date) ? \Carbon\Carbon::parse($latest->receive_packaging_date)->format('Y-m-d') : null;
        $newDateStr = $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : null;

        if (! $latest || $latestDateStr !== $newDateStr) {
            DB::table('packaging_issuance_date')->insert([
                'stage_plane_id' => $stagePlanId,
                'type_packaging' => $type,
                'receive_packaging_date' => $date,
                'ver' => ($latest->ver ?? 0) + 1,
                'type' => $updateType,
                'created_at' => now(),
                'created_by' => session('user')['fullName'] ?? 'System',
            ]);
        }
    }
    // Lấy danh sách phòng đã định mức trực tiếp từ bảng quota (không dùng dữ liệu đã load sẵn ở frontend)
    public function checkQuotaRoom(Request $request)
    {
        $products = $request->input('products', []);

        if (empty($products)) {

            return response()->json(['products' => []]);
        }

        $production = session('user.production_code');

        $quota = DB::table('quota')
            ->leftJoin('room', 'quota.room_id', '=', 'room.id')
            ->where('quota.active', 1)
            ->where('quota.deparment_code', $production)
            ->select(
                'quota.intermediate_code',
                'quota.finished_product_code',
                'quota.stage_code',
                'quota.weigh_index',
                'quota.room_id',
                'room.code'
            )
            ->get();

        $quotaByIntermediate = $quota->groupBy(function ($q) {

            // Cân NL nhiều lần: mỗi lần cân có định mức (phòng) riêng
            return $q->intermediate_code . '_' . $q->stage_code . '_' . WeighSplit::quotaIndex($q->stage_code, $q->weigh_index);
        });

        $quotaByFinished = $quota->groupBy(function ($q) {

            return $q->intermediate_code . '_' . $q->finished_product_code . '_' . $q->stage_code;
        });

        $result = [];

        foreach ($products as $product) {

            $stage_code = (int) ($product['stage_code'] ?? 0);

            if ($stage_code <= 6) {

                $key = ($product['intermediate_code'] ?? '') . '_' . $stage_code . '_' . WeighSplit::quotaIndex($stage_code, $product['weigh_index'] ?? 1);

                $matched = $quotaByIntermediate[$key] ?? collect();
            } elseif (Stage::isByProduct($stage_code)) {

                $key = ($product['intermediate_code'] ?? '') . '_' . ($product['finished_product_code'] ?? '') . '_' . $stage_code;

                $matched = $quotaByFinished[$key] ?? collect();
            } else {

                $matched = collect();
            }

            $permisson_room = collect($matched)->pluck('code', 'room_id')->unique();

            $result[] = [
                'id' => $product['id'] ?? null,
                'permisson_room' => $permisson_room,
                'permisson_room_filter' => $permisson_room->values()->implode(', '),
            ];
        }

        return response()->json(['products' => $result]);
    }

    /**
     * Lô sắp tới thuộc công đoạn có sắp khuôn: CĐ 7 mọi phòng, CĐ 5 chỉ phòng ĐH có loại máy.
     */
    protected function upcomingMoldPlansQuery($productionCode)
    {
        $moldRoomIds = DB::table('room')->where('stage_code', 5)->whereNotNull('blister_type_code')->pluck('id')->all();

        return DB::table('stage_plan')
            ->where(function ($q) use ($moldRoomIds) {
                $q->where('stage_code', 7)
                    ->orWhere(function ($q5) use ($moldRoomIds) {
                        $q5->where('stage_code', 5)->whereIn('resourceId', $moldRoomIds ?: [0]);
                    });
            })
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNotNull('start')
            ->where('start', '>=', now())
            ->when($productionCode, fn ($q) => $q->where('deparment_code', $productionCode));
    }

    public function checkMissingMoldQuotas(Request $request)
    {
        try {
            $type = $request->input('type', 'missing');
            $productionCode = session('user')['production_code'] ?? null;

            $query = $this->upcomingMoldPlansQuery($productionCode);

            if ($type === 'missing') {
                $query->whereNull('blister_mold_id');
            }

            $plans = $query->get();

            $missingProducts = [];

            foreach ($plans as $plan) {
                // Sản phẩm chưa khai báo khuôn (CĐ 7 theo TP, CĐ 5 theo BTP)
                if ($plan->product_caterogy_id && $this->declaredMolds($plan->stage_code, $plan->product_caterogy_id)->isEmpty()) {
                    $missingProducts[] = ((int) $plan->stage_code === 5 ? '[ĐH] ' : '') . $plan->title;
                }
            }

            // Loại bỏ trùng lặp tên sản phẩm nếu có nhiều lô cùng sản phẩm
            $missingProducts = array_values(array_unique($missingProducts));

            return response()->json([
                'success' => true,
                'missing' => $missingProducts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi kiểm tra định mức khuôn: ' . $e->getMessage()
            ], 500);
        }
    }

    public function autoAllocateMold(Request $request)
    {
        try {
            $type = $request->input('type', 'missing');
            $productionCode = session('user')['production_code'] ?? null;

            if ($type === 'all') {
                // Gỡ khuôn của mọi lô ĐG/ĐH sắp tới (kể cả lô ĐH ở phòng không kiểm soát khuôn)
                DB::table('stage_plan')
                    ->whereIn('stage_code', self::MOLD_STAGES)
                    ->where('finished', 0)
                    ->where('start', '>=', now())
                    ->when($productionCode, fn ($q) => $q->where('deparment_code', $productionCode))
                    ->update(['blister_mold_id' => null]);
            }

            $plans = $this->upcomingMoldPlansQuery($productionCode)
                ->whereNull('blister_mold_id')
                ->orderBy('start', 'asc')
                ->get();

            $allocatedCount = 0;
            $allocatedByStage = [5 => 0, 7 => 0];
            $unallocatedByStage = [5 => 0, 7 => 0];

            foreach ($plans as $plan) {
                $moldId = $this->pickBlisterMoldForPlan(
                    $plan->product_caterogy_id,
                    $plan->resourceId,
                    $plan->start,
                    $plan->end,
                    $plan->id,
                    null,
                    $plan->stage_code
                );

                if ($moldId) {
                    DB::table('stage_plan')
                        ->where('id', $plan->id)
                        ->update(['blister_mold_id' => $moldId]);
                    $allocatedCount++;
                    $allocatedByStage[(int) $plan->stage_code] = ($allocatedByStage[(int) $plan->stage_code] ?? 0) + 1;
                } elseif ($plan->product_caterogy_id && $this->declaredMolds($plan->stage_code, $plan->product_caterogy_id)->isNotEmpty()) {
                    // Có định mức khuôn nhưng mọi khuôn đều bận / không lắp vừa phòng → lô báo Thiếu Khuôn trên lịch
                    $unallocatedByStage[(int) $plan->stage_code] = ($unallocatedByStage[(int) $plan->stage_code] ?? 0) + 1;
                }
            }

            $message = "Đã phân bổ khuôn cho {$allocatedCount} lô (Đóng gói: {$allocatedByStage[7]}, Định hình: {$allocatedByStage[5]}).";
            $unallocated = array_sum($unallocatedByStage);
            if ($unallocated > 0) {
                $message .= " Còn {$unallocated} lô không có khuôn rảnh trong giờ chạy (Đóng gói: {$unallocatedByStage[7]}, Định hình: {$unallocatedByStage[5]}), lô hiện cảnh báo Thiếu Khuôn: dời lô, chạy lại sắp lịch tự động hoặc tăng số bộ khuôn.";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'allocated' => $allocatedByStage,
                'unallocated' => $unallocated,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateBlisterMold(Request $request)
    {
        try {
            $stagePlanId = $request->input('stage_plan_id');
            $moldId = $request->input('blister_mold_id');

            $plan = DB::table('stage_plan')->where('id', $stagePlanId)->first();

            if (! $plan) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch'], 404);
            }

            $validMoldId = $this->sanitizeBlisterMoldId($moldId, $plan->product_caterogy_id, $plan->resourceId, $plan->stage_code);

            if ($moldId && ! $validMoldId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khuôn không nằm trong định mức của sản phẩm hoặc không lắp được cho máy của phòng này'
                ], 422);
            }

            DB::table('stage_plan')
                ->where('id', $stagePlanId)
                ->update(['blister_mold_id' => $validMoldId]);

            $plan_waiting = $this->getSumaryDataArray(session('user.production_code'));
            return response()->json([
                'success' => true,
                'plan' => $plan_waiting
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ], 500);
        }
    }
}

function toMinutes($time)
{

    [$hours,  $minutes] = explode(':', $time);

    return ((int) $hours) * 60 + (int) $minutes;
}

function minutesToDayHoursMinutesString(int $minutes): string
{

    $days = intdiv($minutes, 1440);
    // 60 * 24
    $remain = $minutes % 1440;

    $hours = intdiv($remain, 60);

    $mins = $remain % 60;

    return ($days > 0 ? "{$days}d " : '')
        . ($hours > 0 ? "{$hours}h" : '')
        . "{$mins}p";
}

function minutesToHoursMinutes(int $minutes): array
{

    $hours = intdiv($minutes, 60);

    $mins = $minutes % 60;

    return [$hours,  $mins];
}
