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
 */
final class Stage
{
    public const PRIMARY_PACKAGING = 7;   // ĐGSC
    public const SECONDARY_PACKAGING = 10; // ĐGTC
    public const MAINTENANCE = 8;
    public const EVENT = 9;

    /** Công đoạn đóng gói: định mức/tên theo mã thành phẩm, chia thị trường theo main_parkaging_id */
    public const PACKAGING = [self::PRIMARY_PACKAGING, self::SECONDARY_PACKAGING];

    public static function isPackaging($stageCode): bool
    {
        return in_array((int) $stageCode, self::PACKAGING, true);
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
