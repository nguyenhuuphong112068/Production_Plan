<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nhóm quyền "Offline SP Scheduler" - người sắp lịch Đóng Gói Thứ Cấp OFFLINE (user 14/12/2026).
 *
 * Nhóm quyền CHÍNH (user_management.userGroup) là Offline SP Scheduler thì trên Lịch Sản Xuất Chart chỉ được sắp lịch
 * ĐGTC (stage_code 10) có ĐGSC (7) liền trước nằm ở phòng OFFLINE (room.secondary_online = 0), chỉ đặt vào khu ĐGTC
 * (room.stage_code 10); và "9. Sự Kiện Khác" ở khu ĐGTC. ĐGTC Online đi cùng giờ ĐGSC (syncOnlineSecondary) và mã chỉ
 * có ĐGTC (không có ĐGSC) không thuộc role này (user chọn "chỉ Offline").
 * ĐGSC chưa có phòng thì chưa biết Online / Offline → chưa thuộc phạm vi.
 *
 * Cùng khuôn WeighingScheduler; nơi gọi dùng ScopedScheduler để không phải phân nhánh từng role.
 */
final class OfflineSpScheduler
{
    public const ROLE = 'Offline SP Scheduler';

    public const EVENT_STAGE = 9;

    public const DENIED = '❌ Nhóm quyền Offline SP Scheduler chỉ được sắp lịch ĐGTC Offline và Sự Kiện Khác ở khu ĐGTC';

    public static function active(): bool
    {
        // 17/12/2026: user có role này trong mọi role được gán và không có Admin / Schedualer
        return ScopedScheduler::hasKind('sp');
    }

    /** id các khu ĐGTC (room.stage_code 10) */
    public static function roomIds(): array
    {
        return DB::table('room')->where('stage_code', Stage::SECONDARY_PACKAGING)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public static function isOwnRoomStage($stageCode): bool
    {
        return (int) $stageCode === Stage::SECONDARY_PACKAGING;
    }

    /**
     * Điều kiện "ĐGTC có ĐGSC liền trước ở phòng Offline" trên bảng stage_plan $alias.
     * Ghép theo code + plan_master_id (lô con chia thị trường dùng chung mã).
     */
    public static function whereOfflineSecondary($query, string $alias = 'stage_plan')
    {
        return $query->where("$alias.stage_code", Stage::SECONDARY_PACKAGING)
            ->whereExists(fn ($e) => $e->select(DB::raw(1))
                ->from('stage_plan as osp_p')
                ->join('room as osp_r', 'osp_r.id', '=', 'osp_p.resourceId')
                ->whereColumn('osp_p.code', "$alias.predecessor_code")
                ->whereColumn('osp_p.plan_master_id', "$alias.plan_master_id")
                ->where('osp_p.stage_code', Stage::PRIMARY_PACKAGING)
                ->where('osp_p.active', 1)
                ->where('osp_r.stage_code', Stage::PRIMARY_PACKAGING)
                ->where('osp_r.secondary_online', 0));
    }

    /** Phạm vi dạng điều kiện truy vấn: ĐGTC Offline, hoặc Sự Kiện Khác đang ở khu ĐGTC */
    public static function scope($query, string $alias = 'stage_plan')
    {
        return $query->where(fn ($q) => $q
            ->where(fn ($s) => self::whereOfflineSecondary($s, $alias))
            ->orWhere(fn ($e) => $e
                ->where("$alias.stage_code", self::EVENT_STAGE)
                ->whereIn("$alias.resourceId", self::roomIds())));
    }
}
