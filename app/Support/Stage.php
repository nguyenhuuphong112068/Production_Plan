<?php

namespace App\Support;

/**
 * Mã công đoạn (stage_plan.stage_code, room.stage_code, quota.stage_code).
 *
 * Tách Đóng gói (12/2026): 7 = Đóng Gói Sơ Cấp (ĐGSC), 10 = Đóng Gói Thứ Cấp (ĐGTC).
 * Danh mục TP: primary_parkaging → ĐGSC (7), secondary_parkaging → ĐGTC (10); thường có cả 2, có mã chỉ ĐGTC.
 * Chuỗi dữ liệu: CĐ trước → ĐGSC (7) → ĐGTC (10); mã chỉ ĐGTC: CĐ trước → 10.
 * Lô gửi trước 08/12/2026 chỉ có dòng 7 = ĐGSC-ĐGTC gộp.
 * 8 = Bảo Trì - Hiệu Chuẩn - Tiện Ích, 9 = Sự Kiện Khác (không phải lô sản xuất).
 *
 * 11 = In Bao Bì (28/12/2026): công đoạn phụ của ĐGSC, danh mục TP tick print_packaging. NHÁNH PHỤ như Cân NL khác (2):
 * predecessor NULL (độc lập Bao phim), nextcessor = ĐGSC; dòng ĐGSC không trỏ về nó. Chạy ở phòng ĐGSC gắn cờ
 * room.print_packaging ("Phòng in BB"), phòng vẫn giữ stage_code 7. KHÔNG nằm trong PACKAGING / PRODUCTION: mã 11 lớn hơn
 * ĐGSC / ĐGTC nhưng không phải công đoạn sau, nên mọi MAX(stage_code) xét tiến độ lô phải bỏ nó (NOT_PROGRESS).
 */
final class Stage
{
    public const PRIMARY_PACKAGING = 7;   // ĐGSC
    public const SECONDARY_PACKAGING = 10; // ĐGTC
    public const MAINTENANCE = 8;
    public const EVENT = 9;
    public const PRINT_PACKAGING = 11;    // In Bao Bì (công đoạn phụ trước ĐGSC)

    /** Công đoạn đóng gói: định mức/tên theo mã thành phẩm, chia thị trường theo main_parkaging_id */
    public const PACKAGING = [self::PRIMARY_PACKAGING, self::SECONDARY_PACKAGING];

    public static function isPackaging($stageCode): bool
    {
        return in_array((int) $stageCode, self::PACKAGING, true);
    }

    /** Công đoạn có định mức / tên / thị trường theo mã thành phẩm: ĐGSC, ĐGTC và In Bao Bì */
    public const BY_PRODUCT = [self::PRIMARY_PACKAGING, self::SECONDARY_PACKAGING, self::PRINT_PACKAGING];

    /** Dòng lịch không phản ánh tiến độ lô: Bảo Trì và In Bao Bì – bỏ ra khi lấy MAX(stage_code) đã xong / của lô */
    public const NOT_PROGRESS = [self::MAINTENANCE, self::PRINT_PACKAGING];

    public static function isByProduct($stageCode): bool
    {
        return in_array((int) $stageCode, self::BY_PRODUCT, true);
    }

    public static function isPrintPackaging($stageCode): bool
    {
        return (int) $stageCode === self::PRINT_PACKAGING;
    }

    /**
     * Hậu tố quota.process_code của In Bao Bì: phòng in là phòng ĐGSC nên cùng TP + phòng có thể có cả định mức ĐGSC
     * "<BTP>_<TP>_<phòng>" lẫn định mức in "<BTP>_<TP>_<phòng>_11" (process_code là khóa duy nhất).
     */
    public static function printQuotaSuffix($stageCode): string
    {
        return self::isPrintPackaging($stageCode) ? '_' . self::PRINT_PACKAGING : '';
    }

    /** Lô bán / dòng lịch thật (không phải Bảo Trì 8, Sự Kiện Khác 9) – thay cho các chỗ so stage_code >= 8 */
    public static function isNotLot($stageCode): bool
    {
        return in_array((int) $stageCode, [self::MAINTENANCE, self::EVENT], true);
    }

    /**
     * Công đoạn $stageCode có nằm trong phạm vi sắp lịch tới công đoạn $maxStep (3..7) không.
     * ĐGTC (10) đứng ngay sau ĐGSC (7) trong dòng chảy nên thuộc phạm vi khi $maxStep >= 7.
     */
    public static function withinStep($stageCode, $maxStep): bool
    {
        $stageCode = (int) $stageCode;

        return $stageCode === self::SECONDARY_PACKAGING ? (int) $maxStep >= self::PRIMARY_PACKAGING : $stageCode <= (int) $maxStep;
    }

    /** Công đoạn sản xuất từ 3 tới $maxStep theo dòng chảy (3, 4, 5, 6, 7, 10) */
    public static function productionStagesUpTo($maxStep): array
    {
        $stages = range(3, max(3, min((int) $maxStep, self::PRIMARY_PACKAGING)));
        if ((int) $maxStep >= self::PRIMARY_PACKAGING) {
            $stages[] = self::SECONDARY_PACKAGING;
        }

        return $stages;
    }

    /** Công đoạn sản xuất (3 → 7 và 10), dùng cho whereIn */
    public const PRODUCTION = [3, 4, 5, 6, 7, self::SECONDARY_PACKAGING];
}
