<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nhóm quyền "Weighing Scheduler" - người sắp lịch trung tâm cân.
 *
 * Nhóm quyền CHÍNH (user_management.userGroup) là Weighing Scheduler thì trên Lịch Sản Xuất Chart chỉ được sắp lịch
 * công đoạn cân (stage_code 1 Cân NL, 2 Cân NL khác), không được đổi lịch các công đoạn khác, và Submit chỉ submit
 * lịch cân. Từ 30/11/2026 thêm "9. Sự Kiện Khác" ở PHÒNG CÂN: được tạo, thả, dời, xoá lịch, Submit; sự kiện nằm ở phòng
 * công đoạn khác vẫn bị khóa. Điều kiện phân xưởng giống Schedualer: phân xưởng đang xem = phòng ban của tài khoản.
 *
 * Chặn 2 lớp: RestrictWeighingScheduler (route nào được gọi) + guard trong từng hàm ghi (id nào được sửa).
 * Tên role so sánh cứng như 'Admin' / 'Schedualer' - đổi tên role ở /User/role thì phải sửa ROLE (và FullCalender.jsx).
 */
final class WeighingScheduler
{
    public const ROLE = 'Weighing Scheduler';

    /** stage_code lớn nhất của công đoạn cân */
    public const MAX_STAGE = 2;

    /** stage_code của "9. Sự Kiện Khác" (rây nguyên liệu, vệ sinh cấp phát...) */
    public const EVENT_STAGE = 9;

    public const DENIED = '❌ Nhóm quyền Weighing Scheduler chỉ được sắp lịch công đoạn cân và Sự Kiện Khác ở phòng cân';

    public static function active(): bool
    {
        // 17/12/2026: user có role này trong mọi role được gán và không có Admin / Schedualer
        return ScopedScheduler::hasKind('weigh');
    }

    public static function isWeighingStage($stageCode): bool
    {
        return is_numeric($stageCode) && (int) $stageCode >= 1 && (int) $stageCode <= self::MAX_STAGE;
    }

    /** Phân xưởng đang xem = phòng ban của tài khoản (BOD: mọi phân xưởng) - cùng điều kiện nút sửa trên Gantt */
    public static function inOwnDepartment(): bool
    {
        $user = session('user') ?? [];
        $department = DB::table('user_management')->where('userName', $user['userName'] ?? null)->value('deparment');

        return $department === 'BOD' || ($department !== null && $department === ($user['production_code'] ?? null));
    }

    /** id các phòng cân */
    public static function weighingRoomIds(): array
    {
        return DB::table('room')->whereBetween('stage_code', [1, self::MAX_STAGE])->pluck('id')->map(fn($id) => (int) $id)->all();
    }

    /** true nếu danh sách phòng đích (bỏ qua null) có phòng không phải phòng cân */
    public static function hasForeignRoom(iterable $roomIds): bool
    {
        $rooms = collect($roomIds)->filter()->map(fn($id) => (int) $id)->unique();

        return $rooms->diff(self::weighingRoomIds())->isNotEmpty();
    }

    /** Lịch thuộc phạm vi người sắp lịch cân: công đoạn cân, hoặc Sự Kiện Khác đang nằm ở phòng cân */
    public static function covers($stageCode, $resourceId, ?array $weighingRooms = null): bool
    {
        return self::isWeighingStage($stageCode)
            || ((int) $stageCode === self::EVENT_STAGE && $resourceId
                && in_array((int) $resourceId, $weighingRooms ?? self::weighingRoomIds(), true));
    }

    /** covers() dạng điều kiện truy vấn, $alias = tên bảng stage_plan trong câu truy vấn */
    public static function scope($query, string $alias = 'stage_plan')
    {
        return $query->where(fn($q) => $q
            ->whereBetween("$alias.stage_code", [1, self::MAX_STAGE])
            ->orWhere(fn($e) => $e
                ->where("$alias.stage_code", self::EVENT_STAGE)
                ->whereIn("$alias.resourceId", self::weighingRoomIds())));
    }

    /**
     * Các id stage_plan ngoài phạm vi (không phải công đoạn cân, không phải Sự Kiện Khác ở phòng cân) trong danh sách
     * (id không tồn tại cũng tính là sai). $allowWaiting: nhận cả Sự Kiện Khác chưa xếp lịch của phân xưởng đang xem (lúc thả).
     * Nhận id dạng số hoặc chuỗi "12,13" / "12-cleaning" như Gantt gửi lên.
     */
    public static function foreignIds(iterable $rawIds, bool $allowWaiting = false): array
    {
        $ids = [];
        foreach ($rawIds as $raw) {
            foreach (explode(',', explode('-', (string) $raw)[0]) as $id) {
                if (is_numeric(trim($id))) {
                    $ids[] = (int) trim($id);
                }
            }
        }
        $ids = array_values(array_unique($ids));
        if (! $ids) {
            return [];
        }

        $weighing = DB::table('stage_plan')
            ->whereIn('id', $ids)
            ->where(function ($q) use ($allowWaiting) {
                self::scope($q);
                if ($allowWaiting) {
                    $q->orWhere(fn($w) => $w->where('stage_code', self::EVENT_STAGE)->whereNull('start')
                        ->where('deparment_code', session('user.production_code')));
                }
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        return array_values(array_diff($ids, $weighing));
    }

    /** true nếu người đăng nhập là Weighing Scheduler và danh sách có lịch ngoài phạm vi (xem covers) */
    public static function blocks(iterable $rawIds, bool $allowWaiting = false): bool
    {
        return self::active() && self::foreignIds($rawIds, $allowWaiting) !== [];
    }

    public static function deny(?string $message = null)
    {
        return response()->json(['message' => $message ?? self::DENIED, 'error' => $message ?? self::DENIED], 403);
    }
}
