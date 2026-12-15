<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lịch nghỉ của công ty (bảng off_days), dùng để loại ngày nghỉ ra khỏi các phép
 * đếm "số ngày làm việc".
 *
 * Bảng này đã liệt kê đủ mọi Chủ nhật trong năm, cộng thêm các thứ Bảy nghỉ luân
 * phiên và các đợt nghỉ lễ / nghỉ công ty. Vẫn giữ quy ước "Chủ nhật luôn là ngày
 * nghỉ" bên cạnh bảng này để những năm chưa được nhập lịch (trước 2026 bảng gần
 * như trống) không bị đếm nhầm cả 7 ngày trong tuần.
 *
 * Nạp một lần cho mỗi request rồi giữ trong bộ nhớ: mỗi năm chỉ khoảng 90 dòng,
 * trong khi trang theo dõi hồ sơ KCS gọi tới hàng trăm lần khi tính lại cả lưới.
 */
class OffDays
{
    /** @var array<string, true>|null  Ngày nghỉ dạng ['Y-m-d' => true], null là chưa nạp */
    private static ?array $dates = null;

    /**
     * Toàn bộ ngày nghỉ theo lịch công ty.
     *
     * @return array<string, true>
     */
    public static function all(): array
    {
        if (self::$dates !== null) {
            return self::$dates;
        }

        self::$dates = DB::table('off_days')
            ->pluck('off_date')
            ->mapWithKeys(fn($date) => [substr((string) $date, 0, 10) => true])
            ->all();

        return self::$dates;
    }

    /** Ngày này có nghỉ không (Chủ nhật hoặc có trong lịch nghỉ công ty) */
    public static function isRestDay(Carbon $date): bool
    {
        return $date->dayOfWeek === Carbon::SUNDAY
            || isset(self::all()[$date->format('Y-m-d')]);
    }

    /**
     * Xoá bộ nhớ đệm, dùng khi lịch nghỉ vừa thay đổi trong cùng một tiến trình
     * (lệnh backfill chạy dài, test...).
     */
    public static function flush(): void
    {
        self::$dates = null;
        self::$hasExceptionTable = null;
        self::$exceptionDates = [];
    }

    // ---------------------------------------------------------------------
    // Ngày nghỉ công ty nhưng phân xưởng đi làm (bảng off_days_exception, 15/12/2026)
    // ---------------------------------------------------------------------

    public const EXCEPTION_TABLE = 'off_days_exception';

    /** Các phân xưởng sản xuất (khớp menu chọn phân xưởng ở leftNAV) */
    public const PRODUCTIONS = [
        'PXV1' => 'PXV1',
        'PXV2' => 'PXV2',
        'PXVH' => 'PXVH',
        'PXTN' => 'PXN',
        'PXDN' => 'PXDN',
    ];

    private static ?bool $hasExceptionTable = null;

    /** Server chưa chạy SQL 2026_12_15_off_days_exception thì coi như không có ngoại lệ */
    public static function hasExceptionTable(): bool
    {
        return self::$hasExceptionTable ??= Schema::hasTable(self::EXCEPTION_TABLE);
    }

    /**
     * Ngày nghỉ áp cho một phân xưởng: bảng off_days bỏ đi các ngày phân xưởng đó đi làm
     * (off_days_exception). $production null = lịch nghỉ chung của công ty.
     *
     * Dùng cho sắp lịch (Gantt, sắp lịch tự động, kéo thả, tịnh tuyến, gợi ý lịch). Các phép
     * tính theo lịch công ty (ngày nhận hàng kho, hồ sơ KCS, báo cáo) vẫn đọc thẳng off_days.
     */
    public static function query(?string $production = null): Builder
    {
        $q = DB::table('off_days');

        if ($production && self::hasExceptionTable()) {
            $q->whereNotExists(function ($s) use ($production) {
                $s->selectRaw('1')
                    ->from(self::EXCEPTION_TABLE . ' as ex')
                    ->whereColumn('ex.off_date', 'off_days.off_date')
                    ->where('ex.deparment_code', $production);
            });
        }

        return $q;
    }

    /** @var array<string, array<string, true>> phân xưởng => ['Y-m-d' => true] */
    private static array $exceptionDates = [];

    /**
     * Các ngày nghỉ công ty mà phân xưởng đi làm, dạng ['Y-m-d' => true] (nạp một lần mỗi request).
     * Dùng cho các phép tính bỏ qua Chủ nhật cứng (addWorkingMinutes).
     *
     * @return array<string, true>
     */
    public static function exceptionDates(?string $production): array
    {
        if (! $production || ! self::hasExceptionTable()) {
            return [];
        }

        return self::$exceptionDates[$production] ??= DB::table(self::EXCEPTION_TABLE)
            ->where('deparment_code', $production)
            ->pluck('off_date')
            ->mapWithKeys(fn($date) => [substr((string) $date, 0, 10) => true])
            ->all();
    }

    /**
     * Danh sách ngày đi làm của phân xưởng từ $from trở đi (hiển thị ở Gantt / hộp thoại Sắp Lịch Tự Động).
     *
     * @return array<int, array{date: string, note: ?string, created_by: ?string}>
     */
    public static function exceptions(?string $production, string $from): array
    {
        if (! $production || ! self::hasExceptionTable()) {
            return [];
        }

        return DB::table(self::EXCEPTION_TABLE)
            ->where('deparment_code', $production)
            ->where('off_date', '>=', $from)
            ->orderBy('off_date')
            ->get(['off_date', 'note', 'created_by'])
            ->map(fn($e) => [
                'date' => substr((string) $e->off_date, 0, 10),
                'note' => $e->note,
                'created_by' => $e->created_by,
            ])
            ->all();
    }
}
