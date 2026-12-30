<?php

namespace App\Services;

use App\Support\OffDays;
use App\Support\PackagingDate;
use App\Support\PackagingFlow;
use App\Support\Stage;
use App\Support\StagePlanHistory;
use App\Support\WeighSplit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Tịnh tuyến lịch lý thuyết theo xác nhận hoàn thành.
 *
 * Chạy khi bấm [Trả phòng] ở trang Thực Thi Sản Xuất / Ghi Nhận Sản Xuất (rerouteOnRelease, từ 06/10/2026): dịch 2 chiều
 * theo giờ Trả phòng (= actual_end_clearning), lô chưa cần xác nhận ✓.
 * Và khi bấm [Nhận phòng] trễ từ RECEIVE_MIN_LATE_SECONDS (rerouteOnReceive, từ 06/10/2026): CHỈ ĐẨY TRỄ theo giờ kết thúc
 * dự kiến = giờ kết thúc lý thuyết + độ trễ bắt đầu. Lúc Trả phòng, lô đã tịnh tuyến khi Nhận phòng được so với giờ dự kiến
 * đó (không phải giờ lý thuyết gốc), nên chỉ bù phần chênh còn lại theo 2 chiều. Nút ✓✓ ở trang Xác nhận hoàn thành KHÔNG còn dịch lịch
 * (reroute() giữ lại, hiện không nơi nào gọi); ✓ cũng không dịch (rerouteAfterProduction() không nơi nào gọi).
 * Và lệnh quét reroute:overdue mỗi giờ (rerouteOverdue, từ 26/11/2026; trùng khóa thì thử lại sau 15 phút): lô quá giờ bắt
 * đầu lý thuyết mà chưa Nhận phòng (trong 2 ngày gần nhất), ở phòng đang không mở, được dời tới giờ quét, các lô sau CHỈ đẩy lui.
 * Cùng lệnh đó (rerouteOverrun, từ 27/11/2026): phòng đang mở bởi lô sản xuất đã quá giờ dự kiến trả phòng thì coi lô xong lúc
 * giờ quét, CHỈ đẩy lui các lô sau trên phòng và công đoạn sau.
 *
 * Khi một lô được xác nhận hoàn thành, giờ kết thúc thực tế thường lệch so với lý thuyết.
 * Service này dịch chuyển (2 chiều) các lô chịu ảnh hưởng, giữ nguyên thứ tự lô:
 *   - lô kế tiếp trên CÙNG PHÒNG (cùng hoặc khác sản phẩm),
 *   - công đoạn kế tiếp theo liên kết predecessor_code -> code,
 * rồi lan truyền tiếp cho tới khi khoảng trống trên lịch hấp thụ hết độ lệch.
 * Lô gốc là Cân / Cấp phát (stage_code 1, 2; từ 26/11/2026): CHỈ dịch các lịch trên chính phòng cân đó, không lan sang
 * công đoạn sau; lô gốc công đoạn khác vẫn không dịch lịch cân (SKIP_STAGES).
 *
 * Quy tắc cho từng lô bị ảnh hưởng:
 *   earliest = max(kết thúc mới của các lô đứng trước trên phòng, kết thúc mới của công đoạn trước)
 *   shiftIn  = max(độ dịch của các lô đứng liền trước mà lô này đang bám sát)
 *   newStart = max(earliest, startGốc + min(0, shiftIn))
 * => trễ thì khoảng trống hấp thụ độ trễ; sớm thì chỉ kéo lùi đúng lượng lô trước sớm lên,
 *    khoảng trống cố ý vẫn giữ. Không kéo sớm hơn hiện tại và ngày có NL/BB.
 *
 * Ngày nghỉ: dịch trễ thì được chạy trong ngày nghỉ (tăng ca) để hấp thụ trễ; lô mà lịch gốc kéo dài
 * vắt ngang ngày nghỉ chỉ lấn vào phần nghỉ vừa đủ, còn kịp thì giữ giờ kết thúc cũ. Kéo sớm thì không tăng ca.
 *
 * Mọi thay đổi được ghi vào stage_plan_reroute_log (kèm giờ cũ để hoàn tác).
 */
class ScheduleRerouteService
{
    /** Chỉ xét các lô bắt đầu từ 1 ngày trước lô gốc tới khoảng này sau giờ kết thúc của lô gốc. */
    public const WINDOW_DAYS = 45;

    /**
     * Lô được coi là "bám sát" lô trước nếu khoảng hở không quá ngưỡng này; lô trước xong sớm thì lô bám sát
     * được kéo sớm theo. Khoảng hở nhỏ thường không cố ý: làm tròn lưới 15 phút, hoặc phần dư khi lịch chừa
     * chỗ p_time + m_time mà lô chỉ chạy m_time (vd. Paracetamol EG FORTE ở S20: hở đúng p_time = 2h).
     * Khoảng hở lớn hơn coi là khoảng trống cố ý, giữ nguyên.
     */
    public const TIGHT_TOLERANCE_SECONDS = 7200;

    /** Lệch dưới ngưỡng này thì bỏ qua. */
    public const MIN_SHIFT_SECONDS = 60;

    /**
     * Chốt chặn (12/12/2026): một lần tịnh tuyến dịch lô quá mức này (cùng ngưỡng nhắc nhầm năm / tháng của Gantt,
     * SchedualController::FAR_SCHEDULE_DAYS) hoặc lan truyền không hội tụ thì coi là lỗi, không ghi gì
     */
    public const MAX_SHIFT_SECONDS = 180 * 86400;

    /**
     * Công đoạn Cân / Cấp phát không tạo ràng buộc (giống predecessorReadyTimes): lô gốc khác công đoạn không bao giờ dịch
     * lịch cân. Từ 26/11/2026 Nhận / Trả phòng ở chính phòng cân thì tịnh tuyến RIÊNG các lịch của phòng đó ($roomOnly).
     */
    public const SKIP_STAGES = [1, 2];

    /** Lịch bảo trì - hiệu chuẩn: cố định, không dịch. */
    public const MAINTENANCE_STAGE = 8;

    /** Lịch giữ phòng không phải lô sản xuất (BT-HC-TI, Sự Kiện Khác từ 30/11/2026): Nhận / Trả phòng tịnh tuyến như nhau */
    public const HOLD_STAGES = RoomOccupancyService::NOT_LOT_STAGES;

    public const TYPE_OF_CHANGE_UNDO = 'Hoàn tác tịnh tuyến';

    /** Nút ✓ "Xác nhận sản xuất": đã có giờ kết thúc sản xuất, vệ sinh chưa làm. */
    public const TRIGGER_PRODUCTION = 'production';

    /** Nút ✓✓ "Xác nhận toàn bộ": đã có giờ vệ sinh thực tế. */
    public const TRIGGER_FINISHED = 'finished';

    /** [Trả phòng] (trang Thực Thi / Ghi Nhận Sản Xuất): giờ trả phòng = giờ kết thúc vệ sinh thực tế, lô có thể chưa ✓. */
    public const TRIGGER_RELEASE = 'release';

    /** [Nhận phòng]: dự kiến theo thời lượng lý thuyết từ giờ nhận phòng, chỉ đẩy trễ. */
    public const TRIGGER_RECEIVE = 'receive';

    /** [Nhận phòng] trễ dưới ngưỡng này so với giờ bắt đầu lý thuyết thì không tịnh tuyến (khoảng trống trên lịch hấp thụ). */
    public const RECEIVE_MIN_LATE_SECONDS = 1800;

    /** Đầu câu lý do (ghi vào lịch sử đổi lịch của các lô bị dịch) của lần tịnh tuyến khi Nhận phòng. */
    public const RECEIVE_REASON_PREFIX = 'Tịnh tuyến theo Nhận phòng';

    /**
     * Lệnh quét định kỳ reroute:overdue (mỗi giờ, trùng khóa thì thử lại sau 15 phút; từ 26/11/2026): lô quá giờ bắt đầu lý
     * thuyết mà chưa Nhận phòng, ở phòng đang không mở, thì dời chính lô đó tới giờ quét và đẩy các lô sau theo (chỉ đẩy lui).
     */
    public const TRIGGER_OVERDUE = 'overdue';

    /**
     * Quét lô quá giờ: chỉ xét lô có giờ bắt đầu lý thuyết trong khoảng này trước giờ quét (user chọn 26/11/2026: 2 ngày).
     * Lô cũ hơn chưa từng Nhận phòng coi như dữ liệu bỏ dở, không đẩy.
     */
    public const OVERDUE_LOOKBACK_SECONDS = 2 * 86400;

    /** Công đoạn có Nhận / Trả phòng (Cân → ĐGSC, khu ĐGTC từ 10/12/2026 - RoomOccupancyService::ROOM_STAGES; In Bao Bì từ 28/12/2026), lô quá giờ thuộc các công đoạn này mới bị dời. */
    public const OVERDUE_STAGES = [...RoomOccupancyService::ROOM_STAGES, Stage::PRINT_PACKAGING];

    public const OVERDUE_REASON_PREFIX = 'Tịnh tuyến tự động: quá giờ chưa Nhận phòng';

    public const OVERDUE_SOURCE_REASON = 'Quá giờ bắt đầu lý thuyết mà chưa Nhận phòng, dời tới giờ quét';

    /**
     * Giờ mới của lô quá giờ = giờ quét làm tròn lên mốc 15 phút, sau khi lùi khoảng này (user yêu cầu 27/11/2026): lượt quét
     * 08:00 trên server chạy lúc 08:00:01 từng bị làm tròn lên 08:15. Quét 08:00–08:05 → 08:00; chạy tay 08:07 → 08:15.
     */
    public const OVERDUE_ROUND_GRACE_SECONDS = 300;

    /**
     * Lệnh quét reroute:overdue, phòng ĐANG MỞ bởi lô sản xuất đã quá giờ dự kiến trả phòng (Nhận phòng + thời lượng theo
     * lịch) từ RECEIVE_MIN_LATE_SECONDS (user duyệt 27/11/2026): coi lô đang chạy xong lúc giờ quét, CHỈ đẩy lui các lô sau
     * trên phòng và công đoạn sau. Lô đang chạy giữ nguyên; giờ sau vẫn chưa Trả phòng thì đẩy tiếp. Không giới hạn thời gian
     * giữ phòng (user bỏ mốc "quá 2 ngày coi như quên Trả phòng"). Lịch BT/HC giữ phòng thì không áp dụng.
     */
    public const TRIGGER_OVERRUN = 'overrun';

    public const OVERRUN_REASON_PREFIX = 'Tịnh tuyến tự động: chưa Trả phòng quá giờ dự kiến';

    /** Lần quét đẩy lô nhận lệch thứ tự đè lên khoảng giữ phòng của lô đang chạy (chưa quá giờ, 28/11/2026) */
    public const HELD_REASON_PREFIX = 'Tịnh tuyến tự động: lô đè lên lô đang giữ phòng';

    /**
     * Lần quét với phòng đang mở CHƯA quá giờ dự kiến trả phòng (user duyệt 28/12/2026): lô đứng SAU lô đang giữ phòng mà bắt đầu
     * trước giờ dự kiến trả phòng từ ngưỡng này thì bị đẩy ra sau. Chồng ít hơn thì để khoảng trống trên lịch hấp thụ.
     */
    public const HELD_OVERLAP_MIN_SECONDS = 1800;

    /**
     * [Nhận phòng] lịch BT / HC / TI (user duyệt 28/11/2026, thay quy tắc 07/10/2026 "nhận phòng bảo trì không tịnh tuyến"):
     * phòng bị lịch bảo trì giữ từ Nhận phòng tới giờ dự kiến trả phòng (maintenanceProjectedFinish). Lô sản xuất chưa Nhận
     * phòng nằm đè lên khoảng đó (kể cả chồng giờ có sẵn trên lịch lý thuyết) bị đẩy ra sau, các lô sau đẩy theo. Chỉ đẩy lui.
     */
    public const TRIGGER_MAINTENANCE_RECEIVE = 'maintenance_receive';

    /**
     * Lệnh quét mỗi giờ với phòng đang mở bởi lịch bảo trì: quá giờ dự kiến trả phòng từ RECEIVE_MIN_LATE_SECONDS thì coi
     * bảo trì xong lúc giờ quét; chưa quá giờ thì vẫn đẩy lô đang đè lên khoảng bảo trì dự kiến. Chỉ đẩy lui.
     */
    public const TRIGGER_MAINTENANCE_OVERRUN = 'maintenance_overrun';

    public const MAINTENANCE_RECEIVE_REASON_PREFIX = 'Tịnh tuyến theo Nhận phòng bảo trì';

    public const MAINTENANCE_OVERRUN_REASON_PREFIX = 'Tịnh tuyến tự động: bảo trì chưa Trả phòng';

    public const EVENT_RECEIVE_REASON_PREFIX = 'Tịnh tuyến theo Nhận phòng sự kiện';

    public const EVENT_OVERRUN_REASON_PREFIX = 'Tịnh tuyến tự động: sự kiện chưa Trả phòng';

    public const SOURCE_CLEANING_REASON = 'Dời vệ sinh của chính lô ra sau giờ kết thúc sản xuất thực tế';

    /**
     * Tính năng thử nghiệm: chỉ các user id này được thấy và bật công tắc tịnh tuyến,
     * xem "Lịch sử tịnh tuyến" trên lịch và hoàn tác.
     */
    public const ALLOWED_USER_IDS = [1];

    public static function canUse(): bool
    {
        return in_array((int) (session('user')['userId'] ?? 0), self::ALLOWED_USER_IDS, true);
    }

    /** @var array<int, array> */
    private array $nodes = [];

    /**
     * Lần chạy đang đẩy lịch trễ hơn (delta > 0): các lô bị lan tới mà đang trùng giờ với lô đứng trước CÙNG PHÒNG + CÙNG
     * CÔNG ĐOẠN thì được giãn ra (bắt đầu sau khi lô trước xong), thứ tự các lô trên phòng giữ nguyên. Dịch sớm hơn
     * (delta < 0) vẫn giữ nguyên lượng chồng lấn gốc.
     */
    private bool $spreadOverlaps = false;

    /**
     * Lệnh quét lô quá giờ (runOverdueUnlocked): CHỈ đẩy lui, không lô nào được bắt đầu / kết thúc sớm hơn lịch hiện tại
     * (user quy định 26/11/2026). Các lần tịnh tuyến khác (Trả phòng) vẫn dịch 2 chiều.
     */
    private bool $pushOnly = false;

    /**
     * Lô gốc là Cân / Cấp phát (SKIP_STAGES): chỉ nạp và dịch các lịch của phòng này (user chọn, 26/11/2026), không lan
     * sang công đoạn kế tiếp; null = tịnh tuyến thường (bỏ qua mọi lịch cân).
     */
    private ?int $roomOnly = null;

    /**
     * Lô đã được đặt giờ ngoài lan truyền (lô gốc quét quá giờ): propagate không tính lại, cặp ĐGSC/ĐGTC của nó bám theo
     * như với lô cố định. @var array<int, true>
     */
    private array $pinned = [];

    /** @var array<int, array<int, int>> resourceId => danh sách id theo thứ tự trên phòng */
    private array $roomOrder = [];

    /** @var array<int, int> id => vị trí trong roomOrder */
    private array $roomIndex = [];

    /** @var array<string, array<int, int>> code => id các lô có predecessor_code = code */
    private array $successorsByCode = [];

    /** @var array<string, int> code => id */
    private array $idByCode = [];

    /**
     * @var array<string, array<int, int>> code => mọi id mang code đó. Lô con chia thị trường dùng chung code với lô chính
     * (13326_7 cho cả lô 13326 và 13327), idByCode chỉ giữ được 1 id - xem predIdFor()
     */
    private array $idsByCode = [];

    /** @var array<int, array{0: int, 1: int}> các khoảng ngày nghỉ [start, end) dạng timestamp */
    private array $offRanges = [];

    /** @var array<int, array<int, array{0: int, 1: int}>> resourceId => ngày nghỉ thực sự của phòng */
    private array $roomOffRanges = [];

    /**
     * Nút ✓✓ "Xác nhận toàn bộ": tịnh tuyến theo giờ kết thúc vệ sinh thực tế (dịch 2 chiều).
     * Độ lệch = giờ kết thúc vệ sinh thực tế - giờ kết thúc vệ sinh lý thuyết hiện tại của lô.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function reroute(int $stagePlanId): array
    {
        $source = $this->loadSource($stagePlanId);

        $actualFinishRaw = $source ? ($source->actual_end_clearning ?? $source->actual_end) : null;
        if (! $actualFinishRaw) {
            return $this->emptyResult();
        }

        return $this->run($source, self::TRIGGER_FINISHED, Carbon::parse($actualFinishRaw)->getTimestamp());
    }

    /**
     * [Trả phòng]: tịnh tuyến 2 chiều theo giờ trả phòng (actual_end_clearning vừa ghi). Lô chưa xác nhận ✓ vẫn chạy.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOnRelease(int $stagePlanId, ?string $receiveRunCode = null): array
    {
        $source = $this->loadSource($stagePlanId, false);
        if (! $source || ! $source->actual_end_clearning) {
            return $this->emptyResult();
        }

        // Đã đẩy lịch lúc Nhận phòng: so với giờ kết thúc dự kiến khi đó, các lô sau được kéo về / đẩy thêm đúng phần chênh
        return $this->run($source, self::TRIGGER_RELEASE, Carbon::parse($source->actual_end_clearning)->getTimestamp(),
            $receiveRunCode ? $this->receiveProjectedFinish($source, $receiveRunCode) : null);
    }

    /**
     * [Nhận phòng]: lô bắt đầu trễ từ RECEIVE_MIN_LATE_SECONDS so với giờ bắt đầu lý thuyết thì đẩy các lô sau theo giờ
     * kết thúc dự kiến = giờ kết thúc lý thuyết (gồm vệ sinh) + độ trễ. Chỉ đẩy trễ, không kéo sớm: giờ kết thúc mới là dự
     * đoán, phần chênh được bù ở lúc Trả phòng.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOnReceive(int $stagePlanId): array
    {
        $source = $this->loadSource($stagePlanId, false);
        if (! $source || ! $source->actual_start || $source->actual_end_clearning) {
            return $this->emptyResult();
        }

        $late = Carbon::parse($source->actual_start)->getTimestamp() - Carbon::parse($source->start)->getTimestamp();
        $theoryFinish = Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp();

        // Trễ dưới 30 phút (kể cả nhận sớm / lệch thứ tự): không đẩy lô sau theo lịch, nhưng lô chưa Nhận phòng đứng TRƯỚC
        // lô này trên lịch lý thuyết mà đè lên khoảng giữ phòng vẫn bị đẩy ra sau (placeHeldOverlaps, 28/11/2026)
        return $this->run($source, self::TRIGGER_RECEIVE, $late >= self::RECEIVE_MIN_LATE_SECONDS ? $theoryFinish + $late : $theoryFinish);
    }

    /**
     * [Trả phòng] lần cuối của lịch bảo trì (stage_code 8): Trả phòng vệ sinh sau BT (actual_end_clearning), hoặc Trả phòng
     * lịch không có vệ sinh (HC, đã xác nhận hoàn thành → actual_end). Tịnh tuyến 2 chiều các lô sau trên phòng theo giờ trả
     * phòng, so với giờ kết thúc mà các lô đã được đẩy theo lúc Nhận phòng / quét quá giờ (maintenanceBaseline, 28/11/2026);
     * chưa từng đẩy thì so với giờ kết thúc lý thuyết. Trả phòng phần bảo trì còn chờ vệ sinh thì không tịnh tuyến.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOnMaintenanceRelease(int $stagePlanId): array
    {
        $source = $this->findRow($stagePlanId);
        if (! $source || ! self::isHoldStage($source->stage_code) || ! $source->start || ! $source->end) {
            return $this->emptyResult();
        }
        $released = $source->actual_end_clearning ?? ((int) $source->finished === 1 ? $source->actual_end : null);
        if (! $released) {
            return $this->emptyResult();
        }

        return $this->run($source, self::TRIGGER_RELEASE, Carbon::parse($released)->getTimestamp(), $this->maintenanceBaseline($source));
    }

    /**
     * [Nhận phòng] lịch bảo trì: đẩy lô chưa Nhận phòng đè lên khoảng Nhận phòng → dự kiến trả phòng của lịch bảo trì.
     * Nhiều dòng bảo trì nhận cùng lúc: RoomOccupancyService gọi với dòng có giờ dự kiến trả phòng muộn nhất.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOnMaintenanceReceive(int $stagePlanId): array
    {
        $source = $this->findRow($stagePlanId);
        if (! self::isHeldMaintenance($source)) {
            return $this->emptyResult();
        }

        return RerouteLock::run($source->deparment_code, function () use ($source) {
            $fresh = $this->findRow($source->id);
            if (! self::isHeldMaintenance($fresh)) {
                return $this->emptyResult();
            }
            $theory = Carbon::parse($fresh->end_clearning ?? $fresh->end)->getTimestamp();
            $projected = self::maintenanceProjectedFinish($fresh);

            return $this->runMaintenanceUnlocked($fresh, self::TRIGGER_MAINTENANCE_RECEIVE, $theory, $projected);
        });
    }

    /** Lịch BT-HC-TI hoặc Sự Kiện Khác */
    private static function isHoldStage($stage): bool
    {
        return in_array((int) $stage, self::HOLD_STAGES, true);
    }

    /** Dòng stage_plan; sự kiện không có vệ sinh thì bỏ giờ vệ sinh lý thuyết (khối ẩn, giờ không còn đúng) */
    private function findRow($id): ?object
    {
        return RoomOccupancyService::dropUnusedCleaning(DB::table('stage_plan')->where('id', $id)->first());
    }

    /** Lịch bảo trì / sự kiện khác đã Nhận phòng, chưa Trả phòng lần cuối, có phòng và giờ lý thuyết */
    private static function isHeldMaintenance(?object $row): bool
    {
        return $row && self::isHoldStage($row->stage_code) && (int) $row->active === 1
            && (int) $row->finished === 0 && $row->actual_start && ! $row->actual_end_clearning
            && $row->resourceId && $row->start && $row->end;
    }

    /**
     * Lô sản xuất (Cân → Đóng gói) đang giữ phòng: đã Nhận phòng (từ mốc RoomOccupancyService::TRACK_FROM), chưa Trả phòng,
     * chưa hoàn thành, phòng không phải phòng đôi gói đầu ($row->max_parallel nếu có).
     */
    public static function isHeldProduction(?object $row): bool
    {
        return $row && in_array((int) $row->stage_code, self::OVERDUE_STAGES, true) && (int) $row->active === 1
            && (int) $row->finished === 0 && $row->actual_start && ! $row->actual_end_clearning
            && $row->actual_start >= RoomOccupancyService::TRACK_FROM
            && $row->resourceId && $row->start && $row->end
            && (int) ($row->max_parallel ?? 1) <= 1;
    }

    /**
     * Giờ dự kiến trả phòng (lần cuối) của lịch bảo trì / lô sản xuất đang giữ phòng, theo thời lượng lý thuyết:
     * - đang vệ sinh sau BT: Nhận phòng vệ sinh + thời lượng vệ sinh;
     * - đã Trả phòng phần bảo trì, chờ vệ sinh: giờ trả + (KT vệ sinh − KT bảo trì) lý thuyết;
     * - đang bảo trì: Nhận phòng + (KT vệ sinh (hoặc KT bảo trì) − BĐ) lý thuyết — cùng cách tính thanh "Đang bảo trì" trên Gantt.
     */
    public static function maintenanceProjectedFinish(object $row): int
    {
        $ts = fn($v) => Carbon::parse($v)->getTimestamp();

        if ($row->actual_start_clearning && $row->start_clearning && $row->end_clearning) {
            return $ts($row->actual_start_clearning) + max(0, $ts($row->end_clearning) - $ts($row->start_clearning));
        }
        if ($row->actual_end) {
            return $ts($row->actual_end) + ($row->end_clearning ? max(0, $ts($row->end_clearning) - $ts($row->end)) : 0);
        }

        return $ts($row->actual_start) + max(0, $ts($row->end_clearning ?? $row->end) - $ts($row->start));
    }

    /**
     * Giờ kết thúc mà lịch đã được đẩy theo cho lịch bảo trì $source (lần Nhận phòng / quét quá giờ gần nhất chưa hoàn tác,
     * của chính dòng này hoặc các dòng bảo trì nhận phòng cùng lúc trên cùng phòng). null = chưa đẩy lần nào.
     */
    private function maintenanceBaseline(object $source): ?int
    {
        $siblings = DB::table('stage_plan')
            ->where('resourceId', $source->resourceId)
            ->where('stage_code', $source->stage_code)
            ->where('actual_start', $source->actual_start)
            ->pluck('id')
            ->push($source->id)
            ->unique()
            ->all();

        $log = DB::table('stage_plan_reroute_log as l')
            ->join('stage_plan as sp', 'sp.id', '=', 'l.source_stage_plan_id')
            ->whereIn('l.source_stage_plan_id', $siblings)
            ->whereNull('l.undone_at')
            ->where('l.created_at', '>=', $source->actual_start)
            ->orderByDesc('l.id')
            ->first(['l.source_delta_minutes', 'sp.stage_code', 'sp.yields', 'sp.end', 'sp.start_clearning', 'sp.end_clearning']);
        RoomOccupancyService::dropUnusedCleaning($log);

        return $log ? Carbon::parse($log->end_clearning ?? $log->end)->getTimestamp() + (int) $log->source_delta_minutes * 60 : null;
    }
    /**
     * Quét lô quá giờ (lệnh reroute:overdue): lô chưa Nhận phòng mà giờ bắt đầu lý thuyết đã qua từ RECEIVE_MIN_LATE_SECONDS
     * (và không quá OVERDUE_LOOKBACK_SECONDS), ở phòng đang KHÔNG mở (openRoomIds), thì dời CHÍNH lô đó tới giờ quét (mốc 15
     * phút của giờ quét, OVERDUE_ROUND_GRACE_SECONDS; tránh khối cố định trên phòng) rồi đẩy các lô sau như tịnh tuyến thường. Chỉ đẩy trễ. Lô vẫn chưa nhận
     * phòng tới lần quét sau thì bị dời tiếp. Lô cân (SKIP_STAGES) chỉ dịch các lịch trên chính phòng cân đó.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOverdue(int $stagePlanId): array
    {
        $source = $this->loadSource($stagePlanId, false);
        if (! $source || ! self::isOverdue($source, now()->getTimestamp())) {
            return $this->emptyResult();
        }

        // Không chờ khóa: đang có Nhận / Trả phòng (hay tịnh tuyến khác) thì ném RerouteBusyException ngay, lệnh quét bỏ qua
        // lượt này và thử lại sau 15 phút (user quy định 26/11/2026)
        return RerouteLock::run($source->deparment_code, function () use ($source) {
            // Đọc lại sau khi có khóa: lần quét / Nhận phòng vừa xong có thể đã dời hoặc nhận lô này, hoặc mở phòng bằng lô khác
            $fresh = DB::table('stage_plan')->where('id', $source->id)->first();
            $now = now()->getTimestamp();
            if (! $fresh || ! self::isOverdue($fresh, $now) || self::openRoomIds([(int) $fresh->resourceId])) {
                return $this->emptyResult();
            }

            return $this->runOverdueUnlocked($fresh, self::scanSlot($now));
        }, 0);
    }

    /** Mốc 15 phút của giờ quét: cron gọi trễ vài giây sau 08:00 thì vẫn là 08:00, không nhảy lên 08:15 */
    private static function scanSlot(int $now): int
    {
        return (int) ceil(($now - self::OVERDUE_ROUND_GRACE_SECONDS) / 900) * 900;
    }

    /**
     * Quét phòng đang mở quá giờ (lệnh reroute:overdue): lô $stagePlanId đang giữ phòng, quá giờ dự kiến trả phòng
     * (overrunHolds) → coi lô xong lúc giờ quét, CHỈ đẩy lui các lô sau trên phòng và công đoạn sau (TRIGGER_OVERRUN).
     * Mốc so sánh là giờ dự kiến trả phòng, nên giờ sau đẩy tiếp đúng phần trễ thêm, không cộng dồn.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteOverrun(int $stagePlanId): array
    {
        $row = $this->findRow($stagePlanId);
        $maintenance = $row && self::isHoldStage($row->stage_code);
        $source = $maintenance ? (self::isHeldMaintenance($row) ? $row : null) : $this->loadSource($stagePlanId, false);
        if (! $source || ! $source->resourceId) {
            return $this->emptyResult();
        }

        // Không chờ khóa, như rerouteOverdue
        return RerouteLock::run($source->deparment_code, function () use ($source, $maintenance) {
            // Đọc lại sau khi có khóa: phòng có thể vừa được Trả phòng
            $fresh = $this->findRow($source->id);
            $now = now()->getTimestamp();
            $hold = $fresh ? (self::overrunHolds([(int) $fresh->resourceId], $now)[(int) $fresh->resourceId] ?? null) : null;
            if (! $hold || $hold['id'] !== (int) $fresh->id) {
                return $this->emptyResult();
            }

            if ($maintenance) {
                // Quá giờ dự kiến trả phòng: coi bảo trì xong lúc giờ quét; chưa quá giờ: vẫn đẩy lô đang đè lên khoảng bảo trì
                $finish = $hold['overrun'] ? max($hold['projected'], self::scanSlot($now)) : $hold['projected'];

                return $this->runMaintenanceUnlocked($fresh, self::TRIGGER_MAINTENANCE_OVERRUN, $hold['projected'], $finish);
            }

            // Chưa quá giờ (độ lệch 0): đẩy lô nhận lệch thứ tự đè lên khoảng giữ phòng, và lô đứng sau bắt đầu trước giờ dự
            // kiến trả phòng từ HELD_OVERLAP_MIN_SECONDS (28/12/2026)
            return $this->runUnlocked($fresh, self::TRIGGER_OVERRUN, $hold['overrun'] ? self::scanSlot($now) : $hold['projected'], $hold['projected']);
        }, 0);
    }

    /**
     * Xếp lại ngay các phòng đang mở của phân xưởng (sau khi khôi phục bản sao lưu lịch, 28/12/2026): như bước 1 của lệnh quét
     * mỗi giờ, từng phòng một. Lỗi ở 1 phòng không chặn phòng khác. Công tắc tịnh tuyến tắt thì không làm gì.
     * Quá $maxSeconds thì dừng, số phòng chưa xét trả ở pending (nơi gọi để lệnh quét làm nốt).
     *
     * @return array{rooms: int, shifted: int, errors: int, pending: int}
     */
    public function rerouteOpenRooms(string $deparmentCode, ?int $maxSeconds = null): array
    {
        $startedAt = microtime(true);
        $result = ['rooms' => 0, 'shifted' => 0, 'errors' => 0, 'pending' => 0];
        if (! RealtimeRerouteSwitch::enabled($deparmentCode)) {
            return $result;
        }

        $roomIds = DB::table('room')
            ->where('deparment_code', $deparmentCode)
            ->where('active', 1)
            ->where('only_maintenance', 0)
            ->whereIn('stage_code', self::OVERDUE_STAGES)
            ->pluck('id')->map(fn($id) => (int) $id)->all();

        $holds = collect(self::overrunHolds($roomIds, now()->getTimestamp()))->sortBy('projected');
        // Giờ bắt đầu sớm nhất của lô chưa Nhận phòng trên từng phòng
        $firstWaiting = DB::table('stage_plan')
            ->whereIn('resourceId', $holds->keys()->all())
            ->where('active', 1)->where('finished', 0)->whereNull('actual_start')
            ->where('start', '>=', now()->subSeconds(self::OVERDUE_LOOKBACK_SECONDS))
            ->groupBy('resourceId')->selectRaw('resourceId, MIN(start) as s')->pluck('s', 'resourceId');

        foreach ($holds as $roomId => $hold) {
            // Chưa quá giờ và không lô nào bắt đầu trước giờ dự kiến trả phòng: không có gì để đẩy, khỏi nạp cả lịch
            if (! $hold['overrun'] && (! isset($firstWaiting[$roomId])
                || Carbon::parse($firstWaiting[$roomId])->getTimestamp() >= $hold['projected'])) {
                continue;
            }
            if ($maxSeconds !== null && microtime(true) - $startedAt > $maxSeconds) {
                $result['pending']++;

                continue;
            }
            try {
                $r = $this->rerouteOverrun($hold['id']);
            } catch (\Throwable $e) {
                $result['errors']++;
                Log::error('[Reroute] Xếp lại phòng đang mở thất bại cho stage_plan ' . $hold['id'], [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                continue;
            }
            if ($r['run_code']) {
                $result['rooms']++;
                $result['shifted'] += count($r['changes']);
            }
        }

        return $result;
    }

    /**
     * Phòng đang mở bởi lô sản xuất (Cân → Đóng gói) đã quá giờ dự kiến trả phòng từ RECEIVE_MIN_LATE_SECONDS. Giờ dự kiến trả
     * phòng = Nhận phòng + thời lượng theo lịch (KT vệ sinh − BĐ), cùng cách tính với thanh "đang diễn ra" trên Gantt
     * (RoomOccupancyService::heldUntil) và tịnh tuyến khi Nhận phòng. Phòng đôi / phòng cân giữ nhiều lô: lấy lô trả phòng muộn
     * nhất.
     *
     * Phòng đang mở bởi lịch BT/HC/TI (từ 28/11/2026) hoặc Sự Kiện Khác (từ 30/11/2026): luôn trả về (maintenance = true), giờ dự kiến trả phòng theo
     * maintenanceProjectedFinish, overrun = đã quá giờ đó từ RECEIVE_MIN_LATE_SECONDS. rerouteOverrun đẩy lô đang đè lên
     * khoảng bảo trì kể cả khi chưa quá giờ (không có lô đè thì không ghi gì).
     *
     * @param  int[]  $roomIds
     * @return array<int, array{id: int, projected: int, maintenance: bool, overrun: bool}> room id => lô đang giữ phòng, giờ dự kiến trả phòng
     */
    public static function overrunHolds(array $roomIds, int $now): array
    {
        $open = app(RoomOccupancyService::class)->openPlansOf($roomIds);
        if ($open->isEmpty()) {
            return [];
        }

        $plans = DB::table('stage_plan')
            ->whereIn('id', $open->flatten()->pluck('id')->all())
            ->get(['id', 'stage_code', 'yields', 'active', 'finished', 'resourceId', 'start', 'end', 'start_clearning', 'end_clearning',
                'actual_start', 'actual_end', 'actual_start_clearning', 'actual_end_clearning'])
            ->each(fn($p) => RoomOccupancyService::dropUnusedCleaning($p))
            ->keyBy('id');

        $result = [];
        foreach ($open as $roomId => $rows) {
            $hold = null;
            $maintenance = false;
            foreach ($rows as $r) {
                $p = $plans->get($r->id);
                if (! $p) {
                    continue;
                }
                if (self::isHoldStage($p->stage_code)) {
                    if (! self::isHeldMaintenance($p)) {
                        continue;
                    }
                    $projected = self::maintenanceProjectedFinish($p);
                    if (! $maintenance || $projected > $hold['projected']) {
                        $hold = ['id' => (int) $p->id, 'projected' => $projected];
                    }
                    $maintenance = true;

                    continue;
                }
                if ($maintenance || ! in_array((int) $p->stage_code, self::OVERDUE_STAGES, true)
                    || ! $p->start || ! ($p->end_clearning ?? $p->end)) {
                    continue;
                }
                $duration = max(0, Carbon::parse($p->end_clearning ?? $p->end)->getTimestamp() - Carbon::parse($p->start)->getTimestamp());
                $projected = Carbon::parse($p->actual_start)->getTimestamp() + $duration;
                if ($hold === null || $projected > $hold['projected']) {
                    $hold = ['id' => (int) $p->id, 'projected' => $projected];
                }
            }
            if (! $hold) {
                continue;
            }
            // Chưa quá giờ vẫn trả về: rerouteOverrun đẩy lô đè lên khoảng giữ phòng (BT: mọi lô; lô sản xuất: lô nhận lệch
            // thứ tự), không có lô đè thì không ghi gì (28/11/2026)
            $overrun = $hold['projected'] <= $now - self::RECEIVE_MIN_LATE_SECONDS;
            $result[(int) $roomId] = $hold + ['maintenance' => $maintenance, 'overrun' => $overrun];
        }

        return $result;
    }

    /**
     * Chốt chặn cuối của "chỉ đẩy lui" (lệnh quét): có lô nào giờ mới sớm hơn giờ cũ thì ghi log lỗi, trả true để hủy lần dời.
     */
    private function movesEarlier(array $changes, int $sourceId): bool
    {
        foreach ($changes as $c) {
            foreach (['start', 'end', 'end_clearning'] as $f) {
                if ($c['old'][$f] && $c['new'][$f] && strtotime($c['new'][$f]) < strtotime($c['old'][$f])) {
                    \Illuminate\Support\Facades\Log::error('[Reroute] Quét tự động: lô bị kéo sớm, hủy lần dời', [
                        'source' => $sourceId, 'stage_plan' => $c['id'], 'field' => $f, 'old' => $c['old'][$f], 'new' => $c['new'][$f],
                    ]);

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Phòng đang mở (user quy định 26/11/2026: quét lô quá giờ chỉ dời phòng KHÔNG mở): có lô / lịch bảo trì đã Nhận phòng mà
     * chưa Trả phòng (Phòng Bận, Chờ / Đang VS sau BT) — cùng quy tắc trạng thái phòng ở trang Thực Thi Sản Xuất. Lô quá giờ của
     * phòng đang mở chờ lô đang chạy; lúc Trả phòng, tịnh tuyến theo Trả phòng xếp lại, lần quét sau đó xét tiếp.
     *
     * @param  int[]  $roomIds
     * @return int[]
     */
    public static function openRoomIds(array $roomIds): array
    {
        return array_keys(app(RoomOccupancyService::class)->heldUntil(array_values(array_unique($roomIds))));
    }

    /** Lô chưa Nhận phòng, giờ bắt đầu lý thuyết đã qua từ RECEIVE_MIN_LATE_SECONDS, trong OVERDUE_LOOKBACK_SECONDS gần nhất. */
    public static function isOverdue(object $row, int $now): bool
    {
        if ((int) $row->active !== 1 || (int) $row->finished !== 0 || $row->actual_start || ! $row->start || ! $row->end
            || ! $row->resourceId || ! in_array((int) $row->stage_code, self::OVERDUE_STAGES, true)) {
            return false;
        }

        $start = Carbon::parse($row->start)->getTimestamp();

        return $start <= $now - self::RECEIVE_MIN_LATE_SECONDS && $start >= $now - self::OVERDUE_LOOKBACK_SECONDS;
    }

    /**
     * Giờ kết thúc dự kiến đã dùng khi tịnh tuyến lúc Nhận phòng ($runCode: mã lần chạy, RoomOccupancyService lưu ở
     * audittriallog). null nếu lần chạy đó đã hoàn tác hết.
     */
    private function receiveProjectedFinish(object $source, string $runCode): ?int
    {
        $minutes = DB::table('stage_plan_reroute_log')
            ->where('run_code', $runCode)
            ->where('source_stage_plan_id', $source->id)
            ->whereNull('undone_at')
            ->value('source_delta_minutes');

        return $minutes === null ? null
            : Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp() + (int) $minutes * 60;
    }

    /**
     * Nút ✓ "Xác nhận sản xuất" (vệ sinh chưa làm): nếu lô đã trễ so với lịch lý thuyết thì dời
     * vệ sinh của chính lô ra ngay sau giờ kết thúc sản xuất thực tế và dịch các lô sau theo.
     * Chỉ dịch về sau, không kéo sớm: bấm ✓ theo ca thì lô có thể vẫn đang chạy tiếp.
     * Bấm ✓ nhiều lần thì mỗi lần chỉ bù phần trễ thêm so với lần trước.
     *
     * @return array{run_code: ?string, delta_minutes: int, changes: array, source_cleaning_moved: bool}
     */
    public function rerouteAfterProduction(int $stagePlanId): array
    {
        $source = $this->loadSource($stagePlanId);

        if (! $source || ! $source->actual_end || $source->actual_start_clearning) {
            return $this->emptyResult();
        }

        return $this->run($source, self::TRIGGER_PRODUCTION, Carbon::parse($source->actual_end)->getTimestamp());
    }

    /**
     * @param  int  $actualTs  TRIGGER_FINISHED: giờ kết thúc thực tế của lô; TRIGGER_PRODUCTION: giờ kết thúc sản xuất thực tế;
     *                         TRIGGER_RECEIVE: giờ kết thúc dự kiến
     * @param  ?int $baselineFinish  mốc so sánh thay cho giờ kết thúc lý thuyết (Trả phòng sau khi đã tịnh tuyến lúc Nhận phòng)
     *
     * Đọc → tính → ghi trong khóa tịnh tuyến của phân xưởng (RerouteLock): các lần tịnh tuyến chạy lần lượt.
     */
    private function run(object $source, string $trigger, int $actualTs, ?int $baselineFinish = null): array
    {
        return RerouteLock::run($source->deparment_code, function () use ($source, $trigger, $baselineFinish, $actualTs) {
            // Đọc lại lô gốc sau khi có khóa: lần tịnh tuyến trước có thể vừa dời vệ sinh của chính lô này
            $fresh = $this->findRow($source->id);

            return $this->runUnlocked($fresh ?: $source, $trigger, $actualTs, $baselineFinish);
        });
    }

    private function runUnlocked(object $source, string $trigger, int $actualTs, ?int $baselineFinish = null): array
    {
        $plannedFinish = Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp();
        $theoryFinish = $baselineFinish ?? $plannedFinish;

        $windowStart = $this->at(min(
            Carbon::parse($source->start)->getTimestamp(),
            $source->actual_start ? Carbon::parse($source->actual_start)->getTimestamp() : PHP_INT_MAX
        ))->subDay();
        $windowEnd = $this->at(max($theoryFinish, $actualTs))->addDays(self::WINDOW_DAYS);

        // Lịch BT / sự kiện ở phòng cân: xét theo công đoạn của phòng (như runMaintenanceUnlocked), không theo stage_code 8 / 9
        $scopeStage = self::isHoldStage($source->stage_code)
            ? (int) DB::table('room')->where('id', $source->resourceId)->value('stage_code') : (int) $source->stage_code;
        $this->roomOnly = in_array($scopeStage, self::SKIP_STAGES, true) ? (int) $source->resourceId : null;
        if ($this->roomOnly === 0) {
            return $this->emptyResult();
        }

        $this->loadGraph($windowStart, $windowEnd);
        $this->loadOffRanges($windowStart, $windowEnd->copy()->addDays(self::WINDOW_DAYS), $source->deparment_code);
        $this->spreadOverlaps = false;
        // Quét phòng mở quá giờ: chỉ đẩy lui (các lần tịnh tuyến khác giữ nguyên quy tắc của chúng)
        $this->pushOnly = $trigger === self::TRIGGER_OVERRUN;

        if (! isset($this->nodes[$source->id])) {
            return $this->emptyResult();
        }

        $sourceCleaning = null;
        $actualFinish = $actualTs;

        if ($trigger === self::TRIGGER_PRODUCTION) {
            $sourceCleaning = $this->projectSourceCleaning($source, $actualTs);
            $actualFinish = $sourceCleaning['finish'];
        }

        // Độ lệch giờ kết thúc của lô gốc => quyết định dịch các lô sau
        $delta = $actualFinish - $theoryFinish;

        // Đẩy lịch trễ hơn thì giãn luôn các lô trùng giờ bị lan tới
        $this->spreadOverlaps = $delta >= self::MIN_SHIFT_SECONDS;

        // Độ lệch báo cho người dùng / ghi lý do: ✓ = sản xuất trễ bao nhiêu so với giờ kết thúc sản xuất lý thuyết;
        // Trả phòng luôn so với giờ lý thuyết gốc (mốc dự kiến lúc Nhận phòng chỉ dùng để dịch);
        // Nhận phòng = độ trễ bắt đầu (receiveProjectedFinish đọc lại số này từ source_delta_minutes)
        $reportDelta = match ($trigger) {
            self::TRIGGER_PRODUCTION => $actualTs - Carbon::parse($source->end)->getTimestamp(),
            self::TRIGGER_RELEASE    => $actualTs - $plannedFinish,
            default                  => $delta,
        };

        // ✓, Nhận phòng và quét phòng mở quá giờ chỉ dịch khi lô trễ; ✓✓ và Trả phòng dịch cả 2 chiều
        $propagate = in_array($trigger, [self::TRIGGER_PRODUCTION, self::TRIGGER_RECEIVE, self::TRIGGER_OVERRUN], true)
            ? $delta >= self::MIN_SHIFT_SECONDS
            : abs($delta) >= self::MIN_SHIFT_SECONDS;

        // Vệ sinh của lô gốc vẫn dời dù phần trễ đã được hấp thụ hết (vệ sinh vốn dừng qua ngày nghỉ)
        $sourceChange = $this->sourceCleaningChange($source, $sourceCleaning);

        if ($propagate) {
            // Lô gốc: thời điểm kết thúc lý thuyết -> thực tế (✓: dự kiến, gồm cả vệ sinh đã dời)
            $this->nodes[$source->id]['origStart'] = Carbon::parse($source->start)->getTimestamp();
            $this->nodes[$source->id]['origFinish'] = $theoryFinish;
            $this->nodes[$source->id]['curFinish'] = $actualFinish;
        }

        // Lô gốc đang giữ phòng (Nhận phòng, ✓, quét quá giờ): lô chưa Nhận phòng đứng TRƯỚC nó trên lịch lý thuyết mà đè
        // lên khoảng giữ phòng (lô nhận lệch thứ tự) bị đẩy ra sau giờ dự kiến trả phòng (28/11/2026)
        // Quét phòng chưa quá giờ: thêm lô đứng SAU bắt đầu trước giờ dự kiến trả phòng (28/12/2026); đã quá giờ thì propagate lo
        $seeds = $this->nodes[$source->id]['held']
            ? $this->placeHeldOverlaps((int) $source->id, true, $trigger === self::TRIGGER_OVERRUN && ! $propagate) : [];

        // Nhận phòng 1 dòng của cặp ĐGSC / ĐGTC Online, trễ dưới ngưỡng (không lan truyền): dòng kia vẫn về cùng giờ bắt đầu,
        // giữ thời lượng; các lô sau không bị đẩy (như quy tắc trễ dưới 30 phút của chính dòng được Nhận phòng)
        $pairId = $this->nodes[$source->id]['partner'];
        $pairSync = ! $propagate && $trigger === self::TRIGGER_RECEIVE && $pairId !== null && $this->nodes[$pairId]['movable']
            && abs($this->nodes[$pairId]['curStart'] - $this->nodes[$source->id]['curStart']) >= self::MIN_SHIFT_SECONDS;
        if ($pairSync) {
            $now = (int) ceil(now()->getTimestamp() / 900) * 900;
            foreach ($this->placePair($pairId, $now) as $pid => [$placed, $reasonId, $reasonType]) {
                $this->setPlaced($pid, $placed);
                $seeds[$pid] = [$reasonId, $reasonType];
            }
        }

        if (! $propagate && ! $sourceChange && ! $seeds) {
            return $this->emptyResult();
        }

        $changes = ($propagate || $seeds)
            ? $this->propagate(array_merge($propagate ? [(int) $source->id] : [], array_keys(array_diff_key($seeds, $pairSync ? [$pairId => true] : []))), $seeds)
            : [];

        $result = ['run_code' => null, 'delta_minutes' => intdiv($reportDelta, 60), 'changes' => [], 'source_cleaning_moved' => false];

        if (empty($changes) && ! $sourceChange) {
            return $result;
        }

        if ($this->pushOnly && $this->movesEarlier($changes, (int) $source->id)) {
            return $this->emptyResult();
        }

        $runCode = (string) Str::uuid();
        $this->apply($runCode, $source, intdiv($reportDelta, 60), $changes, $sourceChange, $this->runReason($source, $trigger, $reportDelta));

        return ['run_code' => $runCode, 'changes' => array_values($changes), 'source_cleaning_moved' => (bool) $sourceChange] + $result;
    }

    /**
     * Lô quá giờ chưa Nhận phòng ($source, đã kiểm isOverdue): đặt lô bắt đầu từ $newStart (giữ thời lượng làm việc, tránh
     * khối cố định trên phòng như lô đang giữ phòng / bảo trì), rồi lan truyền như tịnh tuyến đẩy trễ (giãn lô trùng giờ).
     * Khác run(): lô gốc là lô dịch được nên chính nó cũng có trong $changes (dòng nhật ký của nó đổi cả giờ sản xuất).
     */
    private function runOverdueUnlocked(object $source, int $newStart): array
    {
        $id = (int) $source->id;
        $origStart = Carbon::parse($source->start)->getTimestamp();
        $theoryFinish = Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp();

        $windowStart = $this->at($origStart)->subDay();
        $windowEnd = $this->at(max($theoryFinish, $newStart + ($theoryFinish - $origStart)))->addDays(self::WINDOW_DAYS);

        $this->roomOnly = in_array((int) $source->stage_code, self::SKIP_STAGES, true) ? (int) $source->resourceId : null;
        $this->loadGraph($windowStart, $windowEnd);
        $this->loadOffRanges($windowStart, $windowEnd->copy()->addDays(self::WINDOW_DAYS), $source->deparment_code);

        if (! isset($this->nodes[$id]) || ! $this->nodes[$id]['movable']) {
            return $this->emptyResult();
        }

        // Chỉ đẩy trễ: giãn luôn các lô trùng giờ bị lan tới (giống Nhận phòng trễ), không lô nào bị kéo sớm
        $this->spreadOverlaps = true;
        $this->pushOnly = true;

        $placed = $this->avoidFixedBlocks($id, $this->place($id, $newStart));
        $delta = $placed['start'] - $origStart;
        if ($delta < self::MIN_SHIFT_SECONDS) {
            return $this->emptyResult();
        }

        $this->setPlaced($id, $placed);
        $this->pinned[$id] = true; // cặp ĐGTC / ĐGSC Online bám theo giờ mới của lô gốc

        $changes = $this->propagate($id);
        if (isset($changes[$id])) {
            $changes[$id]['reason'] = self::OVERDUE_SOURCE_REASON;
        }
        if (empty($changes)) {
            return $this->emptyResult();
        }

        // Chốt chặn cuối của "chỉ đẩy lui": lô nào có giờ mới sớm hơn giờ cũ thì không ghi gì cả
        if ($this->movesEarlier($changes, $id)) {
            return $this->emptyResult();
        }

        $runCode = (string) Str::uuid();
        $this->apply($runCode, $source, intdiv($delta, 60), $changes, null, $this->runReason($source, self::TRIGGER_OVERDUE, $delta));

        return ['run_code' => $runCode, 'delta_minutes' => intdiv($delta, 60), 'changes' => array_values($changes), 'source_cleaning_moved' => false];
    }

    /**
     * Lịch bảo trì $source đang giữ phòng từ Nhận phòng tới $finish: lô chưa Nhận phòng trên cùng phòng đè lên khoảng này
     * (kể cả chồng giờ có sẵn trên lịch lý thuyết) được đặt nối tiếp nhau từ $finish, rồi lan truyền như tịnh tuyến đẩy trễ
     * (giãn lô trùng giờ, chỉ đẩy lui). $baseline: giờ kết thúc mà lịch đã được đẩy theo (lý thuyết / lần quét trước), chỉ
     * dùng cho độ lệch báo cáo và giữ khoảng trống của các lô sau. Lịch bảo trì không bị dịch.
     *
     * source_delta_minutes ghi = $finish − giờ kết thúc lý thuyết của $source: maintenanceBaseline đọc lại lúc Trả phòng.
     */
    private function runMaintenanceUnlocked(object $source, string $trigger, int $baseline, int $finish): array
    {
        $id = (int) $source->id;
        $room = (int) $source->resourceId;
        $blockStart = Carbon::parse($source->actual_start)->getTimestamp();
        $theory = Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp();

        $windowStart = $this->at(min(Carbon::parse($source->start)->getTimestamp(), $blockStart))->subDay();
        $windowEnd = $this->at(max($baseline, $finish, $theory))->addDays(self::WINDOW_DAYS);

        // Bảo trì ở phòng cân: chỉ các lịch của phòng đó (như lô gốc là lô cân)
        $roomStage = (int) DB::table('room')->where('id', $room)->value('stage_code');
        $this->roomOnly = in_array($roomStage, self::SKIP_STAGES, true) ? $room : null;
        $this->loadGraph($windowStart, $windowEnd);
        $this->loadOffRanges($windowStart, $windowEnd->copy()->addDays(self::WINDOW_DAYS), $source->deparment_code);

        if (! isset($this->nodes[$id])) {
            return $this->emptyResult();
        }

        $this->spreadOverlaps = true;
        $this->pushOnly = true;

        // Khối bảo trì: từ Nhận phòng tới $finish (loadGraph đã đánh dấu held, khối này không được chồng lấn)
        $this->nodes[$id]['origFinish'] = $baseline;
        $this->nodes[$id]['curStart'] = $blockStart;
        $this->nodes[$id]['curFinish'] = $finish;

        // Lô đè lên khối bảo trì: đặt nối tiếp nhau sau $finish theo thứ tự trên phòng
        $seeds = $this->placeHeldOverlaps($id, false);

        $changes = $this->propagate(array_merge([$id], array_keys($seeds)), $seeds);
        if (empty($changes) || $this->movesEarlier($changes, $id)) {
            return $this->emptyResult();
        }

        $deltaMinutes = intdiv($finish - $theory, 60);
        $runCode = (string) Str::uuid();
        $this->apply($runCode, $source, $deltaMinutes, $changes, null, $this->runReason($source, $trigger, $finish - $theory));

        return ['run_code' => $runCode, 'delta_minutes' => $deltaMinutes, 'changes' => array_values($changes), 'source_cleaning_moved' => false];
    }

    /**
     * Lô chưa Nhận phòng trên cùng phòng đè lên khoảng giữ phòng [curStart, curFinish) của lô / lịch BT $id (held): đặt nối
     * tiếp nhau từ curFinish theo thứ tự trên phòng (tránh khối cố định). $onlyPlannedBefore: chỉ xét lô có giờ bắt đầu lý
     * thuyết TRƯỚC giờ bắt đầu lý thuyết của $id (lô sản xuất nhận lệch thứ tự); lô đứng sau theo dõi quy tắc trễ 30 phút /
     * quét quá giờ như cũ. Lịch bảo trì: mọi lô đè lên.
     * $pushLater (quét phòng chưa quá giờ, 28/12/2026): xét cả lô đứng SAU, nếu bắt đầu trước curFinish từ
     * HELD_OVERLAP_MIN_SECONDS — kể cả lô đã trôi qua trọn trước giờ Nhận phòng (chưa chạy thì vẫn phải chờ phòng), trong
     * OVERDUE_LOOKBACK_SECONDS gần nhất như lệnh quét lô quá giờ.
     *
     * @return array<int, array{0: int, 1: string}> id lô đã đặt => [id lô ràng buộc, loại ràng buộc] (cho propagate)
     */
    private function placeHeldOverlaps(int $id, bool $onlyPlannedBefore, bool $pushLater = false): array
    {
        $h = $this->nodes[$id];
        if ($h['room'] === null) {
            return [];
        }
        $type = $h['stage'] === self::MAINTENANCE_STAGE ? 'maintenance' : 'held';

        $cursor = $h['curFinish'];
        $seeds = [];
        foreach ($this->roomOrder[$h['room']] ?? [] as $other) {
            $o = $this->nodes[$other];
            if ($other === $id || ! $o['movable'] || $o['curStart'] >= $h['curFinish'] || $this->samePackGroup($h, $o)) {
                continue;
            }
            if ($onlyPlannedBefore && $o['origStart'] >= $h['planStart']) {
                if (! $pushLater || $h['curFinish'] - $o['curStart'] < self::HELD_OVERLAP_MIN_SECONDS
                    || $o['curStart'] < now()->getTimestamp() - self::OVERDUE_LOOKBACK_SECONDS) {
                    continue;
                }
            } elseif ($o['curFinish'] <= $h['curStart']) {
                continue;
            }
            $placed = $this->avoidFixedBlocks($other, $this->place($other, max($cursor, $o['curStart'])));
            foreach (['start' => 'curStart', 'end' => 'curEnd', 'cleanStart' => 'curCleanStart', 'cleanEnd' => 'curCleanEnd', 'finish' => 'curFinish'] as $k => $f) {
                $this->nodes[$other][$f] = $placed[$k];
            }
            $cursor = $placed['finish'];
            $seeds[$other] = [$id, $type];
        }

        return $seeds;
    }

    /** Hai lô cùng nhóm chia thị trường (plan_master.main_parkaging_id) trên Đóng gói: chạy chung phòng, không đẩy nhau */
    private function samePackGroup(array $a, array $b): bool
    {
        return $a['packGroup'] !== null && $a['packGroup'] === $b['packGroup'];
    }

    /** $requireFinished = false: Trả phòng, lô có thể chưa xác nhận ✓ */
    private function loadSource(int $stagePlanId, bool $requireFinished = true): ?object
    {
        $source = DB::table('stage_plan')->where('id', $stagePlanId)->first();

        if (! $source || ($requireFinished && (int) $source->finished !== 1) || ! $source->start || ! $source->end) {
            return null;
        }

        // Lô cân (SKIP_STAGES) vẫn là lô gốc được: runUnlocked chỉ tịnh tuyến trong phòng của nó
        // Lịch BT / sự kiện đi đường riêng (rerouteOnMaintenance*, runMaintenanceUnlocked)
        if (self::isHoldStage($source->stage_code)) {
            return null;
        }

        return $source;
    }

    private function emptyResult(): array
    {
        return ['run_code' => null, 'delta_minutes' => 0, 'changes' => [], 'source_cleaning_moved' => false];
    }

    /**
     * Vệ sinh chưa làm của lô gốc khi sản xuất kết thúc trễ: bắt đầu ngay khi kết thúc sản xuất thực tế,
     * giữ thời lượng làm việc theo kế hoạch. Giống lô dịch trễ trong place(): được chạy trong ngày nghỉ,
     * vệ sinh vốn dừng qua ngày nghỉ thì còn kịp thì giữ giờ kết thúc cũ. Chưa trễ thì giữ nguyên kế hoạch.
     *
     * @return array{start: ?int, end: ?int, finish: int}  start = null nếu vệ sinh không dời
     */
    private function projectSourceCleaning(object $source, int $actualEnd): array
    {
        if (! $source->start_clearning || ! $source->end_clearning) {
            return ['start' => null, 'end' => null, 'finish' => $actualEnd];
        }

        $cs = Carbon::parse($source->start_clearning)->getTimestamp();
        $ce = Carbon::parse($source->end_clearning)->getTimestamp();

        // Chưa trễ: lô có thể vẫn đang chạy tiếp ca sau, không kéo vệ sinh sớm lên
        if ($actualEnd <= $cs) {
            return ['start' => null, 'end' => null, 'finish' => $ce];
        }

        $work = $this->workSeconds($cs, $ce, $this->offRangesFor($this->nodes[$source->id]));
        $newCe = max($ce, $actualEnd + ($work > 0 ? $work : max(0, $ce - $cs)));

        return ['start' => $actualEnd, 'end' => $newCe, 'finish' => $newCe];
    }

    private function sourceCleaningChange(object $source, ?array $projected): ?array
    {
        if (! $projected || $projected['start'] === null) {
            return null;
        }

        $oldCs = Carbon::parse($source->start_clearning)->getTimestamp();
        $oldCe = Carbon::parse($source->end_clearning)->getTimestamp();

        if (abs($projected['start'] - $oldCs) < self::MIN_SHIFT_SECONDS && abs($projected['end'] - $oldCe) < self::MIN_SHIFT_SECONDS) {
            return null;
        }

        return [
            'old' => ['start_clearning' => $source->start_clearning, 'end_clearning' => $source->end_clearning],
            'new' => ['start_clearning' => $this->fmt($projected['start']), 'end_clearning' => $this->fmt($projected['end'])],
            'shift_minutes' => intdiv($projected['start'] - $oldCs, 60),
        ];
    }

    /**
     * Hoàn tác một lần tịnh tuyến. Chỉ khôi phục lô chưa chạy và chưa bị đổi lịch lần nữa.
     *
     * @return array{restored: int, skipped: int}
     */
    public function undo(string $runCode): array
    {
        $department = DB::table('stage_plan_reroute_log')->where('run_code', $runCode)->value('deparment_code');

        return RerouteLock::run($department, fn() => $this->undoUnlocked($runCode));
    }

    private function undoUnlocked(string $runCode): array
    {
        $logs = DB::table('stage_plan_reroute_log')
            ->where('run_code', $runCode)
            ->whereNull('undone_at')
            ->get();

        if ($logs->isEmpty()) {
            return ['restored' => 0, 'skipped' => 0];
        }

        $offDays = DB::table('off_days')->pluck('off_date')->map(fn($d) => Carbon::parse($d)->toDateString())->all();
        $user = session('user')['fullName'] ?? 'System';

        $restored = 0;
        $skipped = 0;

        DB::transaction(function () use ($logs, $offDays, $user, $runCode, &$restored, &$skipped) {
            $versions = StagePlanHistory::versions($logs->pluck('stage_plan_id')->map(fn($id) => (int) $id)->unique()->values()->all());
            foreach ($logs as $log) {
                $row = DB::table('stage_plan')->where('id', $log->stage_plan_id)->first();

                // Dòng của chính lô gốc (nút ✓): chỉ khôi phục vệ sinh, khi vệ sinh chưa làm và chưa bị dời lần nữa.
                // Lô gốc quá giờ chưa Nhận phòng (TRIGGER_OVERDUE) đổi cả giờ sản xuất → khôi phục như lô bị dịch bên dưới.
                if ((int) $log->stage_plan_id === (int) $log->source_stage_plan_id && $this->sameTime($log->old_start, $log->new_start)) {
                    $unchanged = $row
                        && ! $row->actual_start_clearning
                        && $this->sameTime($row->start_clearning, $log->new_start_clearning)
                        && $this->sameTime($row->end_clearning, $log->new_end_clearning);

                    if (! $unchanged) {
                        $skipped++;

                        continue;
                    }

                    $this->writeSourceCleaning($row, $log->old_start_clearning, $log->old_end_clearning, self::TYPE_OF_CHANGE_UNDO,
                        $versions[$row->id] ?? 0);
                    $restored++;

                    continue;
                }

                $unchanged = $row
                    && (int) $row->finished === 0
                    && ! $row->actual_start
                    && $this->sameTime($row->start, $log->new_start)
                    && $this->sameTime($row->end, $log->new_end);

                if (! $unchanged) {
                    $skipped++;

                    continue;
                }

                $this->writeTimes($row, [
                    'start' => $log->old_start,
                    'end' => $log->old_end,
                    'start_clearning' => $log->old_start_clearning,
                    'end_clearning' => $log->old_end_clearning,
                ], $offDays, $user, self::TYPE_OF_CHANGE_UNDO, $versions[$row->id] ?? 0);

                $restored++;
            }

            DB::table('stage_plan_reroute_log')
                ->where('run_code', $runCode)
                ->whereNull('undone_at')
                ->update(['undone_at' => now(), 'undone_by' => $user]);
        });

        return ['restored' => $restored, 'skipped' => $skipped];
    }

    // =====================================================================
    // Dựng đồ thị
    // =====================================================================

    private function loadGraph(Carbon $windowStart, Carbon $windowEnd): void
    {
        $this->nodes = [];
        $this->pinned = [];
        $this->roomOrder = [];
        $this->roomIndex = [];
        $this->successorsByCode = [];
        $this->idByCode = [];
        $this->idsByCode = [];

        $rows = DB::table('stage_plan as sp')
            ->leftJoin('plan_master as pm', 'pm.id', '=', 'sp.plan_master_id')
            ->leftJoin('room as r', 'r.id', '=', 'sp.resourceId')
            ->where('sp.active', 1)
            // Phòng cân: mọi lịch của phòng (lô cân, BT-HC-TI cố định); tịnh tuyến thường: bỏ qua lịch cân
            ->when($this->roomOnly !== null,
                fn($q) => $q->where('sp.resourceId', $this->roomOnly),
                fn($q) => $q->whereNotIn('sp.stage_code', self::SKIP_STAGES))
            ->where(function ($q) use ($windowStart, $windowEnd) {
                $q->whereBetween('sp.start', [$windowStart, $windowEnd])
                    ->orWhereBetween('sp.actual_start', [$windowStart, $windowEnd]);
            })
            ->select(
                'sp.id',
                'sp.plan_master_id',
                'sp.code',
                'sp.predecessor_code',
                'sp.nextcessor_code',
                'sp.stage_code',
                'sp.yields',
                'sp.resourceId',
                'sp.title',
                'sp.finished',
                'sp.start',
                'sp.end',
                'sp.start_clearning',
                'sp.end_clearning',
                'sp.actual_start',
                'sp.actual_end',
                'sp.actual_start_clearning',
                'sp.actual_end_clearning',
                'sp.active',
                'r.max_parallel',
                'pm.after_weigth_date',
                'pm.allow_weight_before_date',
                'pm.after_parkaging_date',
                'pm.main_parkaging_id'
            )
            ->get();

        foreach ($rows as $r) {
            $stage = (int) $r->stage_code;
            RoomOccupancyService::dropUnusedCleaning($r);

            $movable = (int) $r->finished === 0
                && ! $r->actual_start
                && $stage !== self::MAINTENANCE_STAGE
                && $r->start && $r->end;

            $ts = fn($v) => $v ? Carbon::parse($v)->getTimestamp() : null;

            if ($movable) {
                $start = $ts($r->start);
                $end = $ts($r->end);
                $cStart = $ts($r->start_clearning);
                $cEnd = $ts($r->end_clearning);
                $finish = $cEnd ?? $end;
            } else {
                // Lô cố định: ưu tiên giờ thực tế
                $start = $ts($r->actual_start) ?? $ts($r->start);
                $end = $ts($r->actual_end) ?? $ts($r->end);
                $cStart = $ts($r->actual_start_clearning) ?? $ts($r->start_clearning);
                $cEnd = $ts($r->actual_end_clearning) ?? $ts($r->end_clearning);
                // Đã xác nhận sản xuất (✓) nhưng chưa xác nhận vệ sinh: phòng còn bận tới hết vệ sinh theo kế hoạch
                $finish = $ts($r->actual_end_clearning) ?? (max($end ?? 0, $cEnd ?? 0) ?: null);
            }

            // Lịch bảo trì đang giữ phòng (đã Nhận phòng, chưa Trả phòng lần cuối): phòng bận tới giờ dự kiến trả phòng,
            // và không lô nào được chồng lên khối này, kể cả chồng giờ có sẵn trên lịch lý thuyết (28/11/2026).
            // KHÔNG lấy giờ kết thúc lý thuyết (24/12/2026): bảo trì làm sớm nhiều ngày thì giờ lý thuyết còn xa, dòng nhận cùng
            // lúc với lịch gốc (S92 23/12/2026: PDS-262 nhận cùng PDS-250, lịch 30/12) từng chặn phòng cả tuần
            $held = self::isHeldMaintenance($r); // lịch BT hoặc sự kiện khác
            if ($held && $finish !== null) {
                $finish = self::maintenanceProjectedFinish($r);
            }

            // Lô sản xuất đang giữ phòng (28/11/2026): khối = Nhận phòng → giờ dự kiến trả phòng (theo thời lượng lý thuyết,
            // ✓ rồi thì KT sản xuất thực tế + vệ sinh), KHÔNG theo giờ kết thúc lý thuyết (lô nhận sớm / lệch thứ tự có giờ
            // lý thuyết cách xa). Giữ nguyên lượng chồng lấn gốc với lô sau nên ràng buộc thường không tự đẩy thêm lô nào.
            // Phòng đôi gói đầu (max_parallel > 1) chạy song song có chủ đích: không áp.
            if (! $held && self::isHeldProduction($r)) {
                $held = true;
                $finish = self::maintenanceProjectedFinish($r);
                $end = $ts($r->actual_end) ?? ($ts($r->actual_start) + max(0, $ts($r->end) - $ts($r->start)));
            }

            if ($start === null || $finish === null) {
                continue;
            }

            // Ngày có NL/BB: chặn dưới khi kéo sớm (cùng quy ước với criticalChecks)
            $material = null;
            if ($stage <= 3) {
                foreach ([$r->after_weigth_date, $r->allow_weight_before_date] as $d) {
                    if ($d) {
                        $material = max($material ?? 0, Carbon::parse($d)->startOfDay()->getTimestamp());
                    }
                }
            }
            if (Stage::isByProduct($stage) && $r->after_parkaging_date) { // ĐGSC, ĐGTC (mã chỉ ĐGTC), In Bao Bì
                $material = max($material ?? 0, Carbon::parse($r->after_parkaging_date)->startOfDay()->getTimestamp());
            }

            $this->nodes[$r->id] = [
                'id' => (int) $r->id,
                'pm' => (int) $r->plan_master_id,
                'partner' => null,
                'code' => $r->code,
                'pred_code' => $r->predecessor_code,
                'next_code' => $r->nextcessor_code,
                'stage' => $stage,
                'room' => $r->resourceId ? (int) $r->resourceId : null,
                'title' => $r->title,
                'movable' => $movable,
                'held' => $held,
                // Nhóm chia thị trường (Đóng gói): các lô cùng nhóm chạy chung phòng, không đẩy nhau
                'packGroup' => $r->main_parkaging_id ? (int) $r->main_parkaging_id : null,
                'material' => $material,

                // Thứ tự trên phòng theo giờ LÝ THUYẾT (thứ tự đã sắp lịch), kể cả với lô đã chạy: lô bắt đầu thực tế trễ
                // vẫn đứng trước các lô sau nó. Lô đã Nhận phòng SỚM hơn lịch (lệch thứ tự) đứng theo giờ Nhận phòng: các lô
                // bị đẩy ra sau nó (placeHeldOverlaps) là lô sau, Trả phòng thì được kéo về (28/11/2026).
                'orderStart' => $r->actual_start && $ts($r->start) ? min($ts($r->start), $ts($r->actual_start)) : ($ts($r->start) ?? $start),
                'planStart' => $ts($r->start) ?? $start,

                'origStart' => $start,
                'origEnd' => $end,
                'origCleanStart' => $cStart,
                'origCleanEnd' => $cEnd,
                'origFinish' => $finish,

                'curStart' => $start,
                'curEnd' => $end,
                'curCleanStart' => $cStart,
                'curCleanEnd' => $cEnd,
                'curFinish' => $finish,

                // thời lượng làm việc (đã trừ ngày nghỉ) - tính sau khi có offRanges
                'mainWork' => null,
                'cleanGap' => ($cStart !== null && $end !== null) ? max(0, $cStart - $end) : null,
                'cleanWork' => null,
            ];

            // Phòng cân: chỉ ràng buộc cùng phòng, không nối công đoạn trước / sau
            if ($this->roomOnly !== null) {
                continue;
            }
            if ($r->code) {
                $this->idByCode[(string) $r->code] = (int) $r->id;
                $this->idsByCode[(string) $r->code][] = (int) $r->id;
            }
            if ($r->predecessor_code) {
                $this->successorsByCode[(string) $r->predecessor_code][] = (int) $r->id;
            }
        }

        // Công đoạn trước tách SONG SONG (Cân NL; PC / THT khai song song ở danh mục BTP - WeighSplit): lô sau chỉ trỏ
        // (predecessor_code) lần cuối nhưng phải chờ MỌI lần cùng nhóm → gom các lần theo "<lô>_<CĐ>" + nextcessor_code
        // (nối tiếp THT1 → THT2: mỗi lần nextcessor khác nhau nên không gom), nối lô sau với từng lần
        // (ràng buộc công đoạn trước + đẩy lan truyền khi bất kỳ lần nào bị dời).
        $splitKey = function (?string $code): ?string {
            $id = $code !== null ? ($this->idByCode[$code] ?? null) : null;
            if ($id === null || ! preg_match('/^(\d+)_(\d+)_\d+$/', $code, $m) || ! WeighSplit::isSplitStage((int) $m[2])
                || empty($this->nodes[$id]['next_code'])) {
                return null;
            }

            return $m[1] . '_' . $m[2] . '>' . $this->nodes[$id]['next_code'];
        };
        $splitGroups = [];
        foreach ($this->idByCode as $code => $id) {
            if (($key = $splitKey((string) $code)) !== null) {
                $splitGroups[$key][] = $id;
            }
        }
        foreach ($this->nodes as $id => $n) {
            $predIds = [];
            if ($n['pred_code'] && isset($this->idByCode[(string) $n['pred_code']])) {
                $predIds[] = $this->predIdFor((string) $n['pred_code'], $n['pm']);
                $key = $splitKey((string) $n['pred_code']);
                if ($key !== null && count($splitGroups[$key] ?? []) > 1) {
                    $predIds = $splitGroups[$key];
                    foreach ($predIds as $pid) {
                        $pcode = (string) $this->nodes[$pid]['code'];
                        if (! in_array($id, $this->successorsByCode[$pcode] ?? [], true)) {
                            $this->successorsByCode[$pcode][] = $id;
                        }
                    }
                }
            }
            $this->nodes[$id]['pred_ids'] = $predIds;
        }

        $this->linkPrintPackaging();
        $this->pairOnlinePackaging();

        // Thứ tự trên phòng theo giờ bắt đầu gốc
        foreach ($this->nodes as $id => $n) {
            if ($n['room'] !== null) {
                $this->roomOrder[$n['room']][] = $id;
            }
        }
        foreach ($this->roomOrder as $room => $ids) {
            usort($ids, fn($a, $b) => [$this->nodes[$a]['orderStart'], $a] <=> [$this->nodes[$b]['orderStart'], $b]);
            $this->roomOrder[$room] = $ids;
            foreach ($ids as $i => $id) {
                $this->roomIndex[$id] = $i;
            }
        }
    }

    /**
     * In Bao Bì (11, 28/12/2026): công đoạn phụ phải xong trước ĐGSC nhưng ĐGSC chỉ trỏ predecessor về công đoạn trước thật
     * (Bao phim...) → nối thêm dòng in vào ràng buộc của ĐGSC: in trễ thì ĐGSC lùi theo, như công đoạn trước.
     * Lô chia thị trường chung một dòng in: nối theo code ĐGSC (nextcessor_code của dòng in), không theo plan_master_id.
     */
    private function linkPrintPackaging(): void
    {
        if ($this->roomOnly !== null) {
            return;
        }
        $prints = [];
        foreach ($this->nodes as $id => $n) {
            if ($n['stage'] === Stage::PRINT_PACKAGING && $n['code'] && $n['next_code']) {
                $prints[(string) $n['next_code']] = $id;
            }
        }
        if (! $prints) {
            return;
        }
        foreach ($this->nodes as $id => $n) {
            if ($n['stage'] !== Stage::PRIMARY_PACKAGING || ! isset($prints[(string) $n['code']])) {
                continue;
            }
            $printId = $prints[(string) $n['code']];
            $this->nodes[$id]['pred_ids'][] = $printId;
            $this->successorsByCode[(string) $this->nodes[$printId]['code']][] = $id;
        }
    }

    /**
     * Cặp ĐGSC (7) – ĐGTC (10) chạy Online (user 10/12/2026): phòng ĐGSC khai Online (room.secondary_online) và dòng ĐGTC
     * nằm ở khu ĐGTC liên kết với phòng đó (room_links) thì 2 dòng của cùng lô luôn đi song song, CÙNG GIỜ khi tịnh tuyến:
     * dịch một dòng thì dòng kia dịch theo (propagate / placePair). Ghép theo plan_master_id (lô con chia thị trường dùng
     * chung code với lô chính nên không ghép theo code).
     */
    private function pairOnlinePackaging(): void
    {
        if ($this->roomOnly !== null) {
            return;
        }
        $secondary = [];
        foreach ($this->nodes as $id => $n) {
            if ($n['stage'] === Stage::SECONDARY_PACKAGING && $n['room'] !== null) {
                $secondary[$n['pm']][] = $id;
            }
        }
        foreach ($this->nodes as $id => $n) {
            if ($n['stage'] !== Stage::PRIMARY_PACKAGING || $n['room'] === null || empty($secondary[$n['pm']])
                || ! PackagingFlow::isOnline($n['room'])) {
                continue;
            }
            $linked = PackagingFlow::linkedSecondaryRooms($n['room']);
            foreach ($secondary[$n['pm']] as $sid) {
                if ($this->nodes[$sid]['partner'] === null && in_array($this->nodes[$sid]['room'], $linked, true)) {
                    $this->nodes[$id]['partner'] = $sid;
                    $this->nodes[$sid]['partner'] = $id;
                    break;
                }
            }
        }
    }

    /**
     * Dòng công đoạn trước của một lô theo predecessor_code. Code trùng (lô con chia thị trường dùng chung code ĐGSC với lô
     * chính): lấy dòng CÙNG plan_master_id. Trước 12/12/2026 lấy dòng nạp sau cùng, ĐGTC của lô chính trỏ nhầm ĐGSC của lô
     * con → cùng cặp Online + giãn trùng giờ thành vòng tròn, mỗi vòng cộng thêm phần chồng giờ, đẩy lô tới năm 2036.
     */
    private function predIdFor(string $predCode, int $pm): int
    {
        $ids = $this->idsByCode[$predCode] ?? [];
        if (count($ids) > 1) {
            foreach ($ids as $id) {
                if ($this->nodes[$id]['pm'] === $pm) {
                    return $id;
                }
            }
        }

        return $this->idByCode[$predCode];
    }

    /** Ngày nghỉ công ty trừ các ngày phân xưởng của lô gốc đi làm (off_days_exception, 15/12/2026) */
    private function loadOffRanges(Carbon $from, Carbon $to, ?string $production = null): void
    {
        $this->offRanges = OffDays::query($production)
            ->whereBetween('off_date', [$from->copy()->subDay()->toDateString(), $to->toDateString()])
            ->orderBy('off_date')
            ->pluck('off_date')
            ->map(function ($d) {
                // Cùng quy ước với frontend: ngày nghỉ tính từ 06:00 tới 06:00 hôm sau
                $start = Carbon::parse(Carbon::parse($d)->toDateString() . ' 06:00:00')->getTimestamp();

                return [$start, $start + 86400];
            })
            ->all();

        // Ngày nghỉ công ty nhưng phòng vẫn có lô bắt đầu / kết thúc / nằm trong ngày đó
        // => với phòng này, ngày đó là ngày làm việc (tăng ca), không được bỏ qua.
        // Lô chỉ vắt ngang trọn ngày nghỉ (bắt đầu trước, kết thúc sau) thì KHÔNG tính: lô đó đang dừng
        // qua ngày nghỉ (lịch gốc kéo dài lô vì ngày nghỉ), tức phòng nghỉ ngày đó.
        $this->roomOffRanges = [];
        foreach ($this->roomOrder as $room => $ids) {
            $this->roomOffRanges[$room] = array_values(array_filter($this->offRanges, function ($range) use ($ids) {
                foreach ($ids as $id) {
                    $n = $this->nodes[$id];
                    foreach ([['origStart', 'origEnd'], ['origCleanStart', 'origCleanEnd'], ['curStart', 'curEnd'], ['curCleanStart', 'curCleanEnd']] as [$a, $b]) {
                        if ($n[$a] !== null && $n[$b] !== null && $this->worksInside($n[$a], $n[$b], $range)) {
                            return false;
                        }
                    }
                }

                return true;
            }));
        }

        foreach ($this->nodes as $id => $n) {
            if (! $n['movable']) {
                continue;
            }
            $ranges = $this->offRangesFor($n);

            // Thời lượng làm việc không bao giờ được về 0: nếu toàn bộ lô nằm trong ngày nghỉ
            // thì giữ nguyên thời lượng thực của lịch gốc.
            $wall = $n['origEnd'] - $n['origStart'];
            $work = $this->workSeconds($n['origStart'], $n['origEnd'], $ranges);
            $this->nodes[$id]['mainWork'] = $work > 0 ? $work : $wall;

            if ($n['origCleanStart'] !== null && $n['origCleanEnd'] !== null) {
                $cWall = $n['origCleanEnd'] - $n['origCleanStart'];
                $cWork = $this->workSeconds($n['origCleanStart'], $n['origCleanEnd'], $ranges);
                $this->nodes[$id]['cleanWork'] = $cWork > 0 ? $cWork : $cWall;
            }

            // Khoảng chờ giữa sản xuất và vệ sinh chỉ tính giờ làm: vệ sinh chờ qua ngày nghỉ
            // (vd. sản xuất xong 06:00 CN, vệ sinh 06:00 T2) thì khi dời lô, vệ sinh làm ngay sau sản xuất.
            if ($n['cleanGap'] !== null && $n['cleanGap'] > 0) {
                $this->nodes[$id]['cleanGap'] = $this->workSeconds($n['origEnd'], $n['origCleanStart'], $ranges);
            }
        }
    }

    /**
     * Khoảng [start, end] có làm việc trong ngày nghỉ $range: chồng lên ngày nghỉ nhưng không vắt ngang trọn ngày nghỉ.
     * Bắt đầu đúng lúc ngày nghỉ bắt đầu (vd. vệ sinh 06:00 CN -> 06:30 T2) vẫn là vắt ngang: dừng suốt ngày nghỉ.
     *
     * @param  array{0: int, 1: int}  $range
     */
    private function worksInside(int $start, int $end, array $range): bool
    {
        [$os, $oe] = $range;

        return $start < $oe && $end > $os && ! ($start <= $os && $end >= $oe);
    }

    /**
     * @return array<int, array{0: int, 1: int}>
     */
    private function offRangesFor(array $node): array
    {
        return $node['room'] !== null ? ($this->roomOffRanges[$node['room']] ?? $this->offRanges) : $this->offRanges;
    }

    // =====================================================================
    // Lan truyền
    // =====================================================================

    /**
     * @return array<int, array> id => thông tin thay đổi
     */
    /**
     * @param  int|int[]  $sourceIds  lô gốc (nhiều lô: lịch bảo trì + các lô đã đặt sẵn ra sau khối bảo trì)
     * @param  array<int, array{0: ?int, 1: ?string}>  $cause  lý do dịch của các lô đã đặt sẵn
     */
    private function propagate(int|array $sourceIds, array $cause = []): array
    {
        // Mốc "không kéo sớm hơn hiện tại": làm tròn lên theo lưới 15 phút của lịch
        $now = (int) ceil(now()->getTimestamp() / 900) * 900;
        $queue = [];

        foreach ((array) $sourceIds as $sourceId) {
            foreach ($this->successorsOf($sourceId) as $succ) {
                $queue[$succ] = true;
            }
        }

        $guard = 0;
        $maxIterations = max(1000, count($this->nodes) * 20);

        while (! empty($queue) && $guard++ < $maxIterations) {
            // Luôn xử lý lô có giờ bắt đầu gốc sớm nhất trước (gần đúng thứ tự topo)
            $id = null;
            foreach (array_keys($queue) as $candidate) {
                if ($id === null || $this->nodes[$candidate]['origStart'] < $this->nodes[$id]['origStart']) {
                    $id = $candidate;
                }
            }
            unset($queue[$id]);

            $n = $this->nodes[$id];
            if (! $n['movable'] || isset($this->pinned[$id])) {
                continue;
            }

            // Cặp ĐGSC / ĐGTC Online: đặt cả 2 dòng cùng giờ
            if ($n['partner'] !== null) {
                foreach ($this->placePair($id, $now) as $pid => [$placed, $reasonId, $reasonType]) {
                    $pn = $this->nodes[$pid];
                    if (abs($placed['start'] - $pn['curStart']) < self::MIN_SHIFT_SECONDS
                        && abs($placed['end'] - $pn['curEnd']) < self::MIN_SHIFT_SECONDS
                        && abs($placed['finish'] - $pn['curFinish']) < self::MIN_SHIFT_SECONDS) {
                        continue;
                    }
                    $this->setPlaced($pid, $placed);
                    $cause[$pid] = [$reasonId, $reasonType];
                    foreach ($this->successorsOf($pid) as $succ) {
                        $queue[$succ] = true;
                    }
                }
                continue;
            }

            [$newStart, $reasonId, $reasonType] = $this->computeStart($id, $now);

            $placed = $this->place($id, $newStart);
            $placed = $this->avoidFixedBlocks($id, $placed);

            if (abs($placed['start'] - $n['curStart']) < self::MIN_SHIFT_SECONDS
                && abs($placed['finish'] - $n['curFinish']) < self::MIN_SHIFT_SECONDS) {
                continue;
            }

            $this->setPlaced($id, $placed);
            $cause[$id] = [$reasonId, $reasonType];

            foreach ($this->successorsOf($id) as $succ) {
                $queue[$succ] = true;
            }
        }

        // Hết vòng mà hàng đợi chưa rỗng = ràng buộc tạo vòng tròn, lô bị đẩy mãi (lỗi 2036 ngày 12/12/2026): không ghi gì
        if (! empty($queue)) {
            Log::error('[Reroute] Lan truyền không hội tụ, hủy lần dời', [
                'source_ids' => (array) $sourceIds,
                'iterations' => $maxIterations,
                'pending_ids' => array_slice(array_keys($queue), 0, 20),
            ]);

            return [];
        }

        $changes = [];
        foreach ($this->nodes as $id => $n) {
            if (! $n['movable']) {
                continue;
            }
            if (abs($n['curStart'] - $n['origStart']) < self::MIN_SHIFT_SECONDS
                && abs($n['curFinish'] - $n['origFinish']) < self::MIN_SHIFT_SECONDS) {
                continue;
            }
            if (abs($n['curStart'] - $n['origStart']) > self::MAX_SHIFT_SECONDS) {
                Log::error('[Reroute] Lô bị dịch quá ' . intdiv(self::MAX_SHIFT_SECONDS, 86400) . ' ngày, hủy lần dời', [
                    'source_ids' => (array) $sourceIds,
                    'stage_plan_id' => $id,
                    'old_start' => $this->fmt($n['origStart']),
                    'new_start' => $this->fmt($n['curStart']),
                ]);

                return [];
            }

            [$reasonId, $reasonType] = $cause[$id] ?? [null, null];

            $changes[$id] = [
                'id' => $id,
                'title' => $n['title'],
                'room' => $n['room'],
                'old' => [
                    'start' => $this->fmt($n['origStart']),
                    'end' => $this->fmt($n['origEnd']),
                    'start_clearning' => $this->fmt($n['origCleanStart']),
                    'end_clearning' => $this->fmt($n['origCleanEnd']),
                ],
                'new' => [
                    'start' => $this->fmt($n['curStart']),
                    'end' => $this->fmt($n['curEnd']),
                    'start_clearning' => $this->fmt($n['curCleanStart']),
                    'end_clearning' => $this->fmt($n['curCleanEnd']),
                ],
                'shift_minutes' => intdiv($n['curStart'] - $n['origStart'], 60),
                'reason' => $this->reasonText($reasonId, $reasonType),
            ];
        }

        return $changes;
    }

    /**
     * @return array{0: int, 1: ?int, 2: string, 3: int}  [newStart, id lô ràng buộc, loại ràng buộc, mốc sớm nhất theo ràng buộc]
     */
    private function computeStart(int $id, int $now): array
    {
        $n = $this->nodes[$id];
        $origStart = $n['origStart'];

        $bindingShift = null;
        $bindingId = null;
        $earliest = PHP_INT_MIN;
        $earliestId = null;
        $earliestType = 'room';

        // Ràng buộc cùng phòng: sau MỌI lô đứng trước trên phòng
        if ($n['room'] !== null) {
            $order = $this->roomOrder[$n['room']];
            $idx = $this->roomIndex[$id];

            for ($i = 0; $i < $idx; $i++) {
                $p = $this->nodes[$order[$i]];
                $c = $this->constraintFrom($p, $origStart);

                // Đẩy trễ: lô đang trùng giờ với lô trước cùng phòng + cùng công đoạn thì bắt đầu sau khi lô trước xong
                // (không giữ phần chồng lấn gốc nữa). Thứ tự không đổi vì mọi lô trước trên phòng đều là ràng buộc.
                $spread = $this->spreadOverlaps && $this->overlapsSameStage($n, $p);
                if ($spread) {
                    $c = max($c, $p['curFinish']);
                }
                // Lịch bảo trì đang giữ phòng: bắt đầu sau giờ dự kiến trả phòng, không giữ chồng lấn gốc
                $heldBlock = $p['held'] && $p['curFinish'] > $c && ! $this->samePackGroup($p, $n);
                if ($heldBlock) {
                    $c = $p['curFinish'];
                }

                if ($c > $earliest) {
                    $earliest = $c;
                    $earliestId = $p['id'];
                    $earliestType = $heldBlock ? ($p['stage'] === self::MAINTENANCE_STAGE ? 'maintenance' : 'held')
                        : ($spread && $c > $this->constraintFrom($p, $origStart) ? 'spread' : 'room');
                }
            }

            if ($idx > 0) {
                $prev = $this->nodes[$order[$idx - 1]];
                $this->considerBinding($prev, $origStart, $bindingShift, $bindingId);
            }
        }

        // Ràng buộc công đoạn trước (PC tách song song: mọi lần PC của lô - xem pred_ids)
        foreach ($n['pred_ids'] ?? [] as $predId) {
            if ($predId === $n['partner']) { // cặp ĐGSC / ĐGTC Online chạy cùng giờ (placePair), không chờ nhau
                continue;
            }
            $pred = $this->nodes[$predId];
            $c = $this->constraintFrom($pred, $origStart);
            if ($c > $earliest) {
                $earliest = $c;
                $earliestId = $pred['id'];
                $earliestType = 'stage';
            }
            $this->considerBinding($pred, $origStart, $bindingShift, $bindingId);
        }

        $candidate = $origStart + min(0, $bindingShift ?? 0);

        if ($earliest >= $candidate) {
            $newStart = $earliest;
            $reasonId = $earliestId;
            $reasonType = $earliestType;
        } else {
            $newStart = $candidate;
            $reasonId = $bindingId;
            $reasonType = ($bindingId !== null && $this->nodes[$bindingId]['room'] === $n['room']) ? 'room' : 'stage';
        }

        // Kéo sớm: không sớm hơn hiện tại, không sớm hơn ngày có NL/BB
        if ($newStart < $origStart) {
            $lower = min($origStart, max($now, $n['material'] ?? 0));
            if ($newStart < $lower) {
                $newStart = $lower;
            }
        }

        // Quét lô quá giờ: chỉ đẩy lui
        if ($this->pushOnly && $newStart < $origStart) {
            $newStart = $origStart;
        }

        return [$newStart, $reasonId, $reasonType, $earliest];
    }

    /**
     * Cặp ĐGSC / ĐGTC Online ($id và partner): giờ bắt đầu chung = muộn nhất trong 2 dòng theo ràng buộc của từng dòng
     * (phòng, công đoạn trước, giới hạn kéo sớm / chỉ đẩy lui). Dòng kia cố định (đã Nhận phòng / xong) hoặc là lô gốc đã đặt
     * giờ (pinned): dòng này bám giờ bắt đầu của nó, không sớm hơn ràng buộc phòng của chính nó. Cả 2 dịch được thì ĐGTC
     * kết thúc cùng giờ ĐGSC (vệ sinh dịch theo).
     *
     * @return array<int, array{0: array, 1: ?int, 2: string}>  id => [placed, id lô ràng buộc, loại ràng buộc]
     */
    private function placePair(int $id, int $now): array
    {
        $n = $this->nodes[$id];
        $pid = $n['partner'];
        $p = $this->nodes[$pid];
        $partnerMoves = $p['movable'] && ! isset($this->pinned[$pid]);

        [$own, $reasonId, $reasonType, $ownEarliest] = $this->computeStart($id, $now);

        if ($partnerMoves) {
            [$other, $otherReasonId, $otherReasonType] = $this->computeStart($pid, $now);
            $start = max($own, $other);
            if ($other > $own) {
                [$reasonId, $reasonType] = [$otherReasonId, $otherReasonType];
            }
        } else {
            $start = max($p['curStart'], $ownEarliest);
            [$reasonId, $reasonType] = [$pid, 'pair'];
            if ($start < $n['origStart']) {
                $start = max($start, min($n['origStart'], max($now, $n['material'] ?? 0)));
            }
            if ($this->pushOnly && $start < $n['origStart']) {
                $start = $n['origStart'];
            }
        }

        $ids = $partnerMoves ? [$id, $pid] : [$id];
        $placed = [];
        for ($guard = 0; $guard < 10; $guard++) {
            foreach ($ids as $x) {
                $placed[$x] = $this->avoidFixedBlocks($x, $this->place($x, $start));
            }
            $latest = max(array_map(fn($pl) => $pl['start'], $placed));
            if ($latest <= $start) {
                break;
            }
            $start = $latest; // một dòng vướng khối cố định → dời cả cặp
        }

        if ($partnerMoves) {
            $primary = $n['stage'] === Stage::PRIMARY_PACKAGING ? $id : $pid;
            $secondary = $primary === $id ? $pid : $id;
            $shift = $placed[$primary]['end'] - $placed[$secondary]['end'];
            if ($shift !== 0) {
                $placed[$secondary]['end'] += $shift;
                foreach (['cleanStart', 'cleanEnd'] as $k) {
                    if ($placed[$secondary][$k] !== null) {
                        $placed[$secondary][$k] += $shift;
                    }
                }
                $placed[$secondary]['finish'] = $placed[$secondary]['cleanEnd'] ?? $placed[$secondary]['end'];
            }
        }

        return array_map(fn($pl) => [$pl, $reasonId, $reasonType], $placed);
    }

    private function setPlaced(int $id, array $placed): void
    {
        $this->nodes[$id]['curStart'] = $placed['start'];
        $this->nodes[$id]['curEnd'] = $placed['end'];
        $this->nodes[$id]['curCleanStart'] = $placed['cleanStart'];
        $this->nodes[$id]['curCleanEnd'] = $placed['cleanEnd'];
        $this->nodes[$id]['curFinish'] = $placed['finish'];
    }

    /**
     * Lô $n và lô trước $p (cùng phòng) trùng giờ theo lịch gốc, cùng công đoạn (trừ Cân NL / Cân NL Khác và bảo trì,
     * giống quy tắc tô lịch trùng giờ trên Gantt)?
     */
    private function overlapsSameStage(array $n, array $p): bool
    {
        return $n['stage'] === $p['stage']
            && ! in_array($n['stage'], self::SKIP_STAGES, true)
            && $n['stage'] !== self::MAINTENANCE_STAGE
            && $p['origFinish'] > $n['origStart'];
    }

    /**
     * Mốc sớm nhất lô trước $pred cho phép lô này bắt đầu.
     *
     * Lịch lý thuyết hiện có có thể đã chồng giờ sẵn (slack âm). Tịnh tuyến không có nhiệm vụ
     * sửa chồng lấn cũ, chỉ không được làm nó tệ hơn: giữ nguyên lượng chồng lấn gốc.
     * Lô trước không đổi thì mốc này luôn <= giờ bắt đầu gốc, nên không tự đẩy lô nào.
     */
    private function constraintFrom(array $pred, int $origStart): int
    {
        $slack = $origStart - $pred['origFinish'];

        return $pred['curFinish'] + min(0, $slack);
    }

    /**
     * Lô trước được coi là ràng buộc (lô này đang bám sát nó) thì lấy độ dịch của nó.
     */
    private function considerBinding(array $pred, int $origStart, ?int &$bindingShift, ?int &$bindingId): void
    {
        if ($pred['origFinish'] < $origStart - self::TIGHT_TOLERANCE_SECONDS) {
            return;
        }

        $shift = $pred['curFinish'] - $pred['origFinish'];

        if ($bindingShift === null || $shift > $bindingShift) {
            $bindingShift = $shift;
            $bindingId = $pred['id'];
        }
    }

    /**
     * @return array<int, int>
     */
    private function successorsOf(int $id): array
    {
        $n = $this->nodes[$id];
        $result = [];

        if ($n['room'] !== null) {
            $order = $this->roomOrder[$n['room']];
            // Lô kế tiếp trên phòng; nếu lô kế là lô cố định thì đi tiếp tới lô dịch được đầu tiên
            for ($i = $this->roomIndex[$id] + 1; $i < count($order); $i++) {
                $result[] = $order[$i];
                if ($this->nodes[$order[$i]]['movable']) {
                    break;
                }
            }
        }

        if ($n['code'] && isset($this->successorsByCode[(string) $n['code']])) {
            foreach ($this->successorsByCode[(string) $n['code']] as $succ) {
                // Code trùng (lô con chia thị trường): chỉ lô thật sự nhận dòng này làm công đoạn trước (predIdFor)
                if (in_array($id, $this->nodes[$succ]['pred_ids'] ?? [], true)) {
                    $result[] = $succ;
                }
            }
        }

        // Cặp ĐGSC / ĐGTC Online: dịch một dòng thì dòng kia dịch theo (cả khi lô gốc là dòng ĐGTC)
        if ($n['partner'] !== null) {
            $result[] = $n['partner'];
        }

        return array_unique($result);
    }

    // =====================================================================
    // Đặt lô vào lịch
    // =====================================================================

    /**
     * Đặt lô bắt đầu từ $start, giữ nguyên thời lượng làm việc.
     *
     * - Dịch trễ: được chạy cả trong ngày nghỉ (tăng ca) để hấp thụ trễ. Lô vốn dừng qua ngày nghỉ
     *   (lịch gốc kéo dài lô vì ngày nghỉ) chỉ lấn vào phần nghỉ vừa đủ: còn kịp thì giữ giờ kết thúc cũ.
     * - Kéo sớm: không tự sinh tăng ca, bỏ qua ngày nghỉ phòng không làm.
     *
     * @return array{start: int, end: int, cleanStart: ?int, cleanEnd: ?int, finish: int}
     */
    private function place(int $id, int $start): array
    {
        $n = $this->nodes[$id];

        // Không dịch thì giữ nguyên giờ gốc (kể cả khi lịch gốc cố ý đặt trên ngày nghỉ)
        if (abs($start - $n['origStart']) < self::MIN_SHIFT_SECONDS) {
            return [
                'start' => $n['origStart'],
                'end' => $n['origEnd'],
                'cleanStart' => $n['origCleanStart'],
                'cleanEnd' => $n['origCleanEnd'],
                'finish' => $n['origFinish'],
            ];
        }

        $mainWork = $n['mainWork'] ?? ($n['origEnd'] - $n['origStart']);

        if ($start > $n['origStart']) {
            $e = max($n['origEnd'], $start + $mainWork);

            $cs = null;
            $ce = null;
            if ($n['cleanWork'] !== null) {
                $cs = $e + ($n['cleanGap'] ?? 0);
                $ce = max($n['origCleanEnd'], $cs + $n['cleanWork']);
            }

            return ['start' => $start, 'end' => $e, 'cleanStart' => $cs, 'cleanEnd' => $ce, 'finish' => $ce ?? $e];
        }

        $ranges = $this->offRangesFor($n);

        [$s, $e] = $this->placeForward($start, $mainWork, $ranges);

        $cs = null;
        $ce = null;
        if ($n['cleanWork'] !== null) {
            [$cs, $ce] = $this->placeForward($e + ($n['cleanGap'] ?? 0), $n['cleanWork'], $ranges);
        }

        return ['start' => $s, 'end' => $e, 'cleanStart' => $cs, 'cleanEnd' => $ce, 'finish' => $ce ?? $e];
    }

    /**
     * Nếu lô bị dịch chồng lên lô cố định (bảo trì, lô đang chạy / đã xong) trên cùng phòng,
     * đẩy lô qua sau lô cố định đó.
     */
    private function avoidFixedBlocks(int $id, array $placed): array
    {
        $n = $this->nodes[$id];
        if ($n['room'] === null) {
            return $placed;
        }

        for ($guard = 0; $guard < 50; $guard++) {
            $conflictEnd = null;

            foreach ($this->roomOrder[$n['room']] as $otherId) {
                if ($otherId === $id) {
                    continue;
                }
                $o = $this->nodes[$otherId];
                if ($o['movable']) {
                    continue;
                }
                // Chồng lấn đã có sẵn trong lịch gốc thì bỏ qua, không phải do tịnh tuyến gây ra
                // (trừ lịch bảo trì đang giữ phòng: phòng thật sự bận, 28/11/2026)
                if ((! $o['held'] || $this->samePackGroup($o, $n)) && $o['origStart'] < $n['origFinish'] && $o['origFinish'] > $n['origStart']) {
                    continue;
                }
                if ($o['curStart'] < $placed['finish'] && $o['curFinish'] > $placed['start']) {
                    $conflictEnd = max($conflictEnd ?? 0, $o['curFinish']);
                }
            }

            if ($conflictEnd === null) {
                return $placed;
            }

            $placed = $this->place($id, $conflictEnd);
        }

        return $placed;
    }

    private function workSeconds(int $start, int $end, array $ranges): int
    {
        $total = max(0, $end - $start);

        foreach ($ranges as [$os, $oe]) {
            $overlap = min($end, $oe) - max($start, $os);
            if ($overlap > 0) {
                $total -= $overlap;
            }
        }

        return max(0, $total);
    }

    /**
     * @return array{0: int, 1: int}  [start thực, end]
     */
    private function placeForward(int $start, int $work, array $ranges): array
    {
        $cursor = $start;

        // Nếu điểm bắt đầu rơi vào ngày nghỉ thì dời tới hết ngày nghỉ
        foreach ($ranges as [$os, $oe]) {
            if ($cursor >= $os && $cursor < $oe) {
                $cursor = $oe;
            }
        }
        $realStart = $cursor;
        $remain = $work;

        foreach ($ranges as [$os, $oe]) {
            if ($oe <= $cursor) {
                continue;
            }
            if ($os >= $cursor + $remain) {
                break;
            }
            $remain -= max(0, $os - $cursor);
            $cursor = $oe;
        }

        return [$realStart, $cursor + $remain];
    }

    // =====================================================================
    // Ghi DB
    // =====================================================================

    /**
     * @param  ?array  $sourceChange  Vệ sinh của chính lô gốc được dời (nút ✓), null nếu không dời
     * @param  string  $reason  Lý do ghi vào stage_plan_history.type_of_change
     */
    private function apply(string $runCode, object $source, int $deltaMinutes, array $changes, ?array $sourceChange, string $reason): void
    {
        $offDays = DB::table('off_days')->pluck('off_date')->map(fn($d) => Carbon::parse($d)->toDateString())->all();
        $user = session('user')['fullName'] ?? 'System';
        $department = session('user.production_code') ?? $source->deparment_code;

        DB::transaction(function () use ($runCode, $source, $deltaMinutes, $changes, $sourceChange, $reason, $offDays, $user, $department) {
            $logs = [];
            $versions = StagePlanHistory::versions(array_merge($sourceChange ? [(int) $source->id] : [], array_keys($changes)));

            if ($sourceChange) {
                $this->writeSourceCleaning($source, $sourceChange['new']['start_clearning'], $sourceChange['new']['end_clearning'], $reason,
                    $versions[$source->id] ?? 0);

                $logs[] = [
                    'run_code' => $runCode,
                    'source_stage_plan_id' => $source->id,
                    'source_title' => $source->title,
                    'source_delta_minutes' => $deltaMinutes,
                    'stage_plan_id' => $source->id,
                    'old_start' => $source->start,
                    'old_end' => $source->end,
                    'old_start_clearning' => $sourceChange['old']['start_clearning'],
                    'old_end_clearning' => $sourceChange['old']['end_clearning'],
                    'new_start' => $source->start,
                    'new_end' => $source->end,
                    'new_start_clearning' => $sourceChange['new']['start_clearning'],
                    'new_end_clearning' => $sourceChange['new']['end_clearning'],
                    'shift_minutes' => $sourceChange['shift_minutes'],
                    'reason' => self::SOURCE_CLEANING_REASON,
                    'deparment_code' => $department,
                    'created_by' => $user,
                    'created_at' => now(),
                ];
            }

            foreach ($changes as $id => $c) {
                $row = DB::table('stage_plan')->where('id', $id)->first();
                if (! $row) {
                    continue;
                }

                $this->writeTimes($row, $c['new'], $offDays, $user, $reason, $versions[$id] ?? 0);

                $logs[] = [
                    'run_code' => $runCode,
                    'source_stage_plan_id' => $source->id,
                    'source_title' => $source->title,
                    'source_delta_minutes' => $deltaMinutes,
                    'stage_plan_id' => $id,
                    'old_start' => $c['old']['start'],
                    'old_end' => $c['old']['end'],
                    'old_start_clearning' => $c['old']['start_clearning'],
                    'old_end_clearning' => $c['old']['end_clearning'],
                    'new_start' => $c['new']['start'],
                    'new_end' => $c['new']['end'],
                    'new_start_clearning' => $c['new']['start_clearning'],
                    'new_end_clearning' => $c['new']['end_clearning'],
                    'shift_minutes' => $c['shift_minutes'],
                    'reason' => Str::limit($c['reason'], 500, '...'),
                    'deparment_code' => $department,
                    'created_by' => $user,
                    'created_at' => now(),
                ];
            }

            foreach (array_chunk($logs, 200) as $chunk) {
                DB::table('stage_plan_reroute_log')->insert($chunk);
            }
        });
    }

    /**
     * Ghi giờ mới cho một lô, kèm các hiệu ứng phụ giống SchedualController::update():
     * ngày nhận bao bì (ĐG), lịch sử phiên bản khi lịch đã submit.
     * Khác update(): giữ nguyên cờ submit và xác nhận của Lead (comfirm_of_lead), vì đây là dịch tự động theo
     * xác nhận hoàn thành, không phải người lập lịch sửa tay; thay đổi đã được ghi vào stage_plan_history kèm lý do.
     */
    private function writeTimes(object $row, array $times, array $offDays, string $user, string $typeOfChange, int $version): void
    {
        $update = [
            'start' => $times['start'],
            'end' => $times['end'],
            'schedualed_by' => $user,
            'schedualed_at' => now(),
            'accept_quarantine' => 0,
        ];

        if ($row->start_clearning !== null || $times['start_clearning'] !== null) {
            $update['start_clearning'] = $times['start_clearning'];
            $update['end_clearning'] = $times['end_clearning'];
        }

        $receiveDate = null;
        if ((int) $row->stage_code === 7 && $times['start']) {
            $receiveDate = PackagingDate::receiveDateFor($times['start'], $offDays);
            $update['receive_packaging_date'] = DB::raw("CASE WHEN received = 0 THEN '$receiveDate' ELSE receive_packaging_date END");
            $update['receive_second_packaging_date'] = DB::raw("CASE WHEN received_second_packaging = 0 THEN '$receiveDate' ELSE receive_second_packaging_date END");
        }

        DB::table('stage_plan')->where('id', $row->id)->update($update);

        if ((int) $row->submit === 1 && $receiveDate) {
            PackagingDate::sync($row->id, $receiveDate, 0, 'ScheduleRerouteService');
            PackagingDate::sync($row->id, $receiveDate, 1, 'ScheduleRerouteService');
        }

        $this->recordHistory($row, $typeOfChange, $version);
    }

    /**
     * Dời vệ sinh lý thuyết của lô gốc. Lô đang chạy / đã chạy nên chỉ đổi giờ vệ sinh,
     * không đụng giờ sản xuất lý thuyết và các cờ submit / xác nhận của lô.
     */
    private function writeSourceCleaning(object $row, ?string $startClearning, ?string $endClearning, string $typeOfChange, int $version): void
    {
        DB::table('stage_plan')->where('id', $row->id)->update([
            'start_clearning' => $startClearning,
            'end_clearning' => $endClearning,
        ]);

        $this->recordHistory($row, $typeOfChange, $version);
    }

    /**
     * Ghi phiên bản vào stage_plan_history kèm lý do tịnh tuyến.
     *
     * Ngoài lô đã submit, còn ghi cả lô đã có phiên bản nhưng đang submit = 0 (người lập lịch đã sửa tay,
     * chưa submit lại), để không mất dấu lần tịnh tuyến. Lô chưa submit lần nào thì bỏ qua:
     * lúc submit sẽ ghi "Tạo Mới Lịch". Submit bỏ qua lô có phiên bản mới nhất trùng giờ, nên không bị ghi trùng.
     *
     * @param  object  $row  Dòng stage_plan TRƯỚC khi cập nhật (để lấy cờ submit cũ)
     * @param  int  $version  số phiên bản mới nhất hiện có (StagePlanHistory::versions), 0 = chưa có
     */
    private function recordHistory(object $row, string $typeOfChange, int $version): void
    {
        if ((int) $row->submit !== 1 && $version === 0) {
            return;
        }

        StagePlanHistory::record(DB::table('stage_plan')->where('id', $row->id)->first(), $typeOfChange, $version + 1);
    }

    // =====================================================================
    // Tiện ích
    // =====================================================================

    /**
     * Lý do ghi vào stage_plan_history: lô nào (sản phẩm, số lô, công đoạn, phòng),
     * xác nhận lúc nào, giờ kết thúc thực tế và lệch bao nhiêu so với lịch lý thuyết.
     * Cùng 1 chuỗi cho mọi lô trong lần tịnh tuyến, để trang Lịch Sử Thay Đổi tính là 1 lần thay đổi.
     */
    private function runReason(object $source, string $trigger, int $deltaSeconds): string
    {
        $info = DB::table('stage_plan as sp')
            ->leftJoin('plan_master as pm', 'pm.id', '=', 'sp.plan_master_id')
            ->leftJoin('finished_product_category as fpc', 'fpc.id', '=', 'sp.product_caterogy_id')
            ->leftJoin('intermediate_category as ic', 'ic.intermediate_code', '=', 'fpc.intermediate_code')
            ->leftJoin('product_name as pn', 'pn.id', '=', 'ic.product_name_id')
            ->leftJoin('room as r', 'r.id', '=', 'sp.resourceId')
            ->where('sp.id', $source->id)
            ->select('pn.name as product_name', DB::raw('COALESCE(pm.actual_batch, pm.batch) as batch'), 'r.code as room_code', 'r.stage as stage_name')
            ->first();

        // Lịch bảo trì: product_caterogy_id là thiết bị (quota_maintenance), không phải thành phẩm → dùng tiêu đề lịch
        $maintenance = (int) $source->stage_code === self::MAINTENANCE_STAGE;
        // Tiêu đề nhóm "<thiết bị> : - <từng thiết bị> ... Ngày tới hạn ..." → chỉ lấy phần trước dấu ':'
        $device = trim(Str::before(strip_tags(str_replace(['<br/>', '<br>'], ' ', (string) $source->title)), ':'));
        $event = (int) $source->stage_code === RoomOccupancyService::EVENT_STAGE;
        $batch = $maintenance || $event
            ? (in_array($trigger, [self::TRIGGER_MAINTENANCE_RECEIVE, self::TRIGGER_MAINTENANCE_OVERRUN], true) || ! $source->actual_end_clearning
                ? ($event ? 'Sự kiện ' : 'BT ') : ($event ? 'VS sau sự kiện ' : 'VS sau ')) . ($event ? trim((string) $source->title) : $device)
            : ($info->product_name ?? $source->title) . ($info && $info->batch ? ' - lô ' . $info->batch : '');
        $where = implode(', ', array_filter([$info->stage_name ?? null, ($info->room_code ?? null) ? 'phòng ' . $info->room_code : null]));
        $confirmedAt = Carbon::parse($source->finished_date ?? now())->format('H:i d/m/Y');
        $lag = ($deltaSeconds < 0 ? 'sớm ' : 'trễ ') . $this->durationText($deltaSeconds);

        if ($trigger === self::TRIGGER_MAINTENANCE_RECEIVE || $trigger === self::TRIGGER_MAINTENANCE_OVERRUN) {
            $received = Carbon::parse($source->actual_start)->format('H:i d/m/Y');
            $until = $this->at(Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp() + $deltaSeconds)->format('H:i d/m/Y');
            $prefix = $trigger === self::TRIGGER_MAINTENANCE_RECEIVE
                ? ($event ? self::EVENT_RECEIVE_REASON_PREFIX : self::MAINTENANCE_RECEIVE_REASON_PREFIX)
                : ($event ? self::EVENT_OVERRUN_REASON_PREFIX : self::MAINTENANCE_OVERRUN_REASON_PREFIX);
            $text = $prefix
                . ": {$batch}" . ($where !== '' ? " ({$where})" : '') . ", nhận phòng lúc {$received}, phòng bận tới {$until}"
                . ($trigger === self::TRIGGER_MAINTENANCE_OVERRUN ? ', quét lúc ' . now()->format('H:i d/m/Y') : '');

            return Str::limit($text, 250, '...');
        }

        if ($trigger === self::TRIGGER_RECEIVE) {
            $received = Carbon::parse($source->actual_start)->format('H:i d/m/Y');
            $startLag = Carbon::parse($source->actual_start)->getTimestamp() - Carbon::parse($source->start)->getTimestamp();
            $text = self::RECEIVE_REASON_PREFIX . ": {$batch}" . ($where !== '' ? " ({$where})" : '')
                . ", nhận phòng lúc {$received}, bắt đầu " . ($startLag < 0 ? 'sớm ' : 'trễ ') . $this->durationText($startLag)
                . ', dự kiến theo thời lượng lý thuyết';

            return Str::limit($text, 250, '...');
        }

        if ($trigger === self::TRIGGER_OVERRUN) {
            $received = Carbon::parse($source->actual_start);
            $duration = max(0, Carbon::parse($source->end_clearning ?? $source->end)->getTimestamp() - Carbon::parse($source->start)->getTimestamp());
            $text = (abs($deltaSeconds) < self::MIN_SHIFT_SECONDS ? self::HELD_REASON_PREFIX : self::OVERRUN_REASON_PREFIX)
                . ": {$batch}" . ($where !== '' ? " ({$where})" : '')
                . ', nhận phòng lúc ' . $received->format('H:i d/m/Y')
                . ', dự kiến trả phòng ' . $received->copy()->addSeconds($duration)->format('H:i d/m/Y')
                . ', quét lúc ' . now()->format('H:i d/m/Y')
                . (abs($deltaSeconds) < self::MIN_SHIFT_SECONDS ? ', đẩy lô đè lên khoảng giữ phòng' : ", đẩy lô sau {$lag}");

            return Str::limit($text, 250, '...');
        }

        if ($trigger === self::TRIGGER_OVERDUE) {
            $planned = Carbon::parse($source->start)->format('H:i d/m/Y');
            $text = self::OVERDUE_REASON_PREFIX . ": {$batch}" . ($where !== '' ? " ({$where})" : '')
                . ", bắt đầu lý thuyết {$planned}, quét lúc " . now()->format('H:i d/m/Y') . ", dời {$lag}";

            return Str::limit($text, 250, '...');
        }

        if ($trigger === self::TRIGGER_RELEASE) {
            $released = Carbon::parse($source->actual_end_clearning ?? $source->actual_end)->format('H:i d/m/Y');
            $text = "Tịnh tuyến theo Trả phòng: {$batch}" . ($where !== '' ? " ({$where})" : '') . ", trả phòng lúc {$released}, {$lag}";

            return Str::limit($text, 250, '...');
        }

        if ($trigger === self::TRIGGER_PRODUCTION) {
            $head = 'Tịnh tuyến theo xác nhận sản xuất';
            $actual = 'KT sản xuất thực tế ' . Carbon::parse($source->actual_end)->format('H:i d/m/Y');
        } else {
            $head = 'Tịnh tuyến theo xác nhận hoàn thành';
            $actual = 'KT vệ sinh thực tế ' . Carbon::parse($source->actual_end_clearning ?? $source->actual_end)->format('H:i d/m/Y');
        }

        $text = "{$head}: {$batch}" . ($where !== '' ? " ({$where})" : '')
            . ", xác nhận lúc {$confirmedAt}, {$actual}, {$lag}";

        // stage_plan_history.type_of_change là varchar(255)
        return Str::limit($text, 250, '...');
    }

    private function durationText(int $seconds): string
    {
        $minutes = intdiv(abs($seconds), 60);
        $hours = intdiv($minutes, 60);
        $minutes %= 60;

        if ($hours === 0) {
            return "{$minutes} phút";
        }

        return $minutes > 0 ? "{$hours} giờ {$minutes} phút" : "{$hours} giờ";
    }

    private function reasonText(?int $reasonId, ?string $reasonType): string
    {
        if ($reasonId === null || ! isset($this->nodes[$reasonId])) {
            return 'Dịch theo lô đứng trước';
        }

        $title = $this->nodes[$reasonId]['title'] ?? ('#' . $reasonId);
        if ($this->nodes[$reasonId]['stage'] === self::MAINTENANCE_STAGE) {
            // Tiêu đề lịch bảo trì nhóm nhiều thiết bị: chỉ lấy phần trước dấu ':'
            $title = 'BT ' . trim(Str::before(strip_tags(str_replace(['<br/>', '<br>'], ' ', (string) $title)), ':'));
        }
        $label = match ($reasonType) {
            'stage' => 'công đoạn trước',
            'spread' => 'cùng phòng, giãn lô trùng giờ',
            'maintenance' => 'phòng đang bảo trì, đẩy ra sau giờ dự kiến trả phòng',
            'held' => 'lô / sự kiện đang giữ phòng, đẩy ra sau giờ dự kiến trả phòng',
            'pair' => 'ĐGSC / ĐGTC Online chạy cùng giờ',
            default => 'cùng phòng',
        };

        return "Theo lô \"{$title}\" ({$label})";
    }

    private function fmt(?int $ts): ?string
    {
        return $ts === null ? null : $this->at($ts)->format('Y-m-d H:i:s');
    }

    /** Carbon 3 mặc định tạo từ timestamp theo UTC, phải truyền múi giờ ứng dụng. */
    private function at(int $ts): Carbon
    {
        return Carbon::createFromTimestamp($ts, date_default_timezone_get());
    }

    private function sameTime($a, $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }

        return abs(Carbon::parse($a)->getTimestamp() - Carbon::parse($b)->getTimestamp()) < 60;
    }
}
