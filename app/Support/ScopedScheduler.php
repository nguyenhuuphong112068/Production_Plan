<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Người sắp lịch BỊ GIỚI HẠN PHẠM VI trên Lịch Sản Xuất Chart - một lớp gọi chung cho:
 *  - Weighing Scheduler  (WeighingScheduler):  công đoạn cân + Sự Kiện Khác ở phòng cân;
 *  - Offline SP Scheduler (OfflineSpScheduler): ĐGTC Offline + Sự Kiện Khác ở khu ĐGTC (14/12/2026).
 * Không phải 2 role trên thì active() = false và mọi kiểm tra cho qua.
 *
 * Chặn 2 lớp: RestrictWeighingScheduler (route nào được gọi) + guard trong từng hàm ghi (id nào được sửa).
 */
final class ScopedScheduler
{
    public const ROLES = [WeighingScheduler::ROLE, OfflineSpScheduler::ROLE];

    public const EVENT_STAGE = 9;

    /** 'weigh' | 'sp' | null */
    public static function kind(): ?string
    {
        return match (session('user')['userGroup'] ?? null) {
            WeighingScheduler::ROLE => 'weigh',
            OfflineSpScheduler::ROLE => 'sp',
            default => null,
        };
    }

    public static function active(): bool
    {
        return self::kind() !== null;
    }

    public static function denied(): string
    {
        return self::kind() === 'sp' ? OfflineSpScheduler::DENIED : WeighingScheduler::DENIED;
    }

    public static function deny(?string $message = null)
    {
        $message ??= self::denied();

        return response()->json(['message' => $message, 'error' => $message], 403);
    }

    /** Phân xưởng đang xem = phòng ban của tài khoản (BOD: mọi phân xưởng) */
    public static function inOwnDepartment(): bool
    {
        return WeighingScheduler::inOwnDepartment();
    }

    /** room.stage_code của phòng được thả lịch vào */
    public static function isOwnRoomStage($stageCode): bool
    {
        return self::kind() === 'sp' ? OfflineSpScheduler::isOwnRoomStage($stageCode) : WeighingScheduler::isWeighingStage($stageCode);
    }

    /** id các phòng được thả lịch vào */
    public static function roomIds(): array
    {
        return self::kind() === 'sp' ? OfflineSpScheduler::roomIds() : WeighingScheduler::weighingRoomIds();
    }

    /** true nếu danh sách phòng đích (bỏ qua null) có phòng ngoài phạm vi */
    public static function hasForeignRoom(iterable $roomIds): bool
    {
        if (! self::active()) {
            return false;
        }
        $rooms = collect($roomIds)->filter()->map(fn ($id) => (int) $id)->unique();

        return $rooms->diff(self::roomIds())->isNotEmpty();
    }

    /** Phạm vi dạng điều kiện truy vấn ($alias = tên bảng stage_plan trong câu truy vấn) */
    public static function scope($query, string $alias = 'stage_plan')
    {
        return self::kind() === 'sp' ? OfflineSpScheduler::scope($query, $alias) : WeighingScheduler::scope($query, $alias);
    }

    /** Tách id dạng số hoặc chuỗi "12,13" / "12-cleaning" như Gantt gửi lên */
    public static function parseIds(iterable $rawIds): array
    {
        $ids = [];
        foreach ($rawIds as $raw) {
            foreach (explode(',', explode('-', (string) $raw)[0]) as $id) {
                if (is_numeric(trim($id))) {
                    $ids[] = (int) trim($id);
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** id (trong danh sách) thuộc phạm vi, dạng [id => true] */
    public static function coveredIds(iterable $rawIds, bool $allowWaiting = false): array
    {
        $ids = self::parseIds($rawIds);
        if (! $ids) {
            return [];
        }

        return DB::table('stage_plan')
            ->whereIn('id', $ids)
            ->where(function ($q) use ($allowWaiting) {
                $q->where(fn ($s) => self::scope($s));
                // Lúc thả từ danh sách chờ: nhận cả Sự Kiện Khác chưa xếp lịch của phân xưởng đang xem
                if ($allowWaiting) {
                    $q->orWhere(fn ($w) => $w->where('stage_code', self::EVENT_STAGE)->whereNull('start')
                        ->where('deparment_code', session('user.production_code')));
                }
            })
            ->pluck('id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    /** true nếu đang là người sắp lịch giới hạn phạm vi và danh sách có lịch ngoài phạm vi (id không tồn tại cũng tính) */
    public static function blocks(iterable $rawIds, bool $allowWaiting = false): bool
    {
        if (! self::active()) {
            return false;
        }
        $ids = self::parseIds($rawIds);

        return $ids !== [] && count(self::coveredIds($ids, $allowWaiting)) !== count($ids);
    }
}
