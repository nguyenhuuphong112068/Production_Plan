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
}
