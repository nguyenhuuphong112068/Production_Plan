<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Người sắp lịch BỊ GIỚI HẠN PHẠM VI trên Lịch Sản Xuất Chart - một lớp gọi chung cho:
 *  - Weighing Scheduler  (WeighingScheduler):  công đoạn cân + Sự Kiện Khác ở phòng cân;
 *  - Offline SP Scheduler (OfflineSpScheduler): ĐGTC Offline + Sự Kiện Khác ở khu ĐGTC (14/12/2026).
 * Không phải 2 role trên thì active() = false và mọi kiểm tra cho qua.
 * 17/12/2026: xét MỌI role được gán (UserRoles), không chỉ role chính; có Admin / Schedualer thì không giới hạn;
 * có cả 2 role giới hạn thì phạm vi = hợp 2 phạm vi.
 *
 * Chặn 2 lớp: RestrictWeighingScheduler (route nào được gọi) + guard trong từng hàm ghi (id nào được sửa).
 */
final class ScopedScheduler
{
    public const ROLES = [WeighingScheduler::ROLE, OfflineSpScheduler::ROLE];

    public const EVENT_STAGE = 9;

    /**
     * Các loại phạm vi của người đăng nhập: ['weigh'], ['sp'] hoặc ['weigh', 'sp'] (user 17/12/2026: nhiều role = hợp
     * quyền của các role). Có role sắp lịch đầy đủ (Admin / Schedualer) thì không giới hạn → [].
     */
    public static function kinds(): array
    {
        if (UserRoles::hasAny(UserRoles::FULL_SCHEDULERS)) {
            return [];
        }
        $kinds = [];
        if (UserRoles::has(WeighingScheduler::ROLE)) {
            $kinds[] = 'weigh';
        }
        if (UserRoles::has(OfflineSpScheduler::ROLE)) {
            $kinds[] = 'sp';
        }

        return $kinds;
    }

    /** 'weigh' | 'sp' | 'both' (có cả 2 role giới hạn) | null */
    public static function kind(): ?string
    {
        $kinds = self::kinds();

        return match (count($kinds)) {
            0 => null,
            1 => $kinds[0],
            default => 'both',
        };
    }

    public static function hasKind(string $kind): bool
    {
        return in_array($kind, self::kinds(), true);
    }

    public static function active(): bool
    {
        return self::kinds() !== [];
    }

    public static function denied(): string
    {
        return match (self::kind()) {
            'sp' => OfflineSpScheduler::DENIED,
            'both' => '❌ Bạn chỉ được sắp lịch công đoạn cân, ĐGTC Offline và Sự Kiện Khác ở phòng cân / khu ĐGTC',
            default => WeighingScheduler::DENIED,
        };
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
        return (self::hasKind('sp') && OfflineSpScheduler::isOwnRoomStage($stageCode))
            || (self::hasKind('weigh') && WeighingScheduler::isWeighingStage($stageCode));
    }

    /** id các phòng được thả lịch vào */
    public static function roomIds(): array
    {
        $ids = [];
        if (self::hasKind('weigh')) {
            $ids = WeighingScheduler::weighingRoomIds();
        }
        if (self::hasKind('sp')) {
            $ids = array_merge($ids, OfflineSpScheduler::roomIds());
        }

        return array_values(array_unique($ids));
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
        $kinds = self::kinds() ?: ['weigh'];

        return $query->where(function ($q) use ($kinds, $alias) {
            foreach ($kinds as $kind) {
                $q->orWhere(fn ($k) => $kind === 'sp'
                    ? OfflineSpScheduler::scope($k, $alias)
                    : WeighingScheduler::scope($k, $alias));
            }
        });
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
