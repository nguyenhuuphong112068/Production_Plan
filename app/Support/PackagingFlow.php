<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Hình thức chuyển ĐGSC (7) → ĐGTC (10), khai báo ở phòng ĐGSC (room.secondary_online, 10/12/2026):
 *  - Online  (1, mặc định): ĐGTC chạy SONG SONG với ĐGSC → ĐGTC sớm nhất bắt đầu cùng lúc ĐGSC.
 *  - Offline (0): ĐGSC chạy xong mới chuyển ra khu ĐGTC → ĐGTC sớm nhất bắt đầu khi ĐGSC kết thúc.
 * ĐGTC xếp vào khu ĐGTC liên kết với phòng ĐGSC (room_links, nút 🔗 ở Phòng Sản Xuất); phòng chưa liên kết
 * thì xếp vào mọi khu có định mức. Không áp thời gian chờ giữa ĐGSC và ĐGTC.
 * Mã chỉ ĐGTC (không có dòng 7) giữ quy tắc thường: CĐ trước kết thúc + thời gian chờ.
 */
final class PackagingFlow
{
    /** @var array<int, bool> */
    private static array $online = [];

    /** @var array<int, int[]> */
    private static array $links = [];

    /** Phòng ĐGSC có chạy Online (song song) với ĐGTC không */
    public static function isOnline($roomId): bool
    {
        if (! $roomId) {
            return false;
        }
        $roomId = (int) $roomId;
        if (! array_key_exists($roomId, self::$online)) {
            $room = DB::table('room')->where('id', $roomId)->first(['stage_code', 'secondary_online']);
            self::$online[$roomId] = $room
                && (int) $room->stage_code === Stage::PRIMARY_PACKAGING
                && (int) ($room->secondary_online ?? 1) === 1;
        }

        return self::$online[$roomId];
    }

    /** Khu ĐGTC (10) đang liên kết với phòng ĐGSC $roomId */
    public static function linkedSecondaryRooms($roomId): array
    {
        if (! $roomId) {
            return [];
        }
        $roomId = (int) $roomId;
        if (! array_key_exists($roomId, self::$links)) {
            self::$links[$roomId] = DB::table('room_links as l')
                ->join('room as t', 't.id', '=', 'l.target_room_id')
                ->where('l.source_room_id', $roomId)
                ->where('l.active', 1)
                ->where('t.stage_code', Stage::SECONDARY_PACKAGING)
                ->where('t.active', 1)
                ->pluck('t.id')->map(fn ($id) => (int) $id)->all();
        }

        return self::$links[$roomId];
    }

    /** Phòng ĐGSC đang liên kết với khu ĐGTC $roomId (chiều ngược của linkedSecondaryRooms) */
    public static function linkedPrimaryRooms(int $roomId): array
    {
        return DB::table('room_links as l')
            ->join('room as r', 'r.id', '=', 'l.source_room_id')
            ->where('l.target_room_id', $roomId)
            ->where('l.active', 1)
            ->where('r.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('r.active', 1)
            ->pluck('r.id')->map(fn ($id) => (int) $id)->all();
    }

    /** Dòng $stageCode có công đoạn trước $predStageCode là cặp ĐGSC → ĐGTC */
    public static function isPrimaryToSecondary($predStageCode, $stageCode): bool
    {
        return (int) $predStageCode === Stage::PRIMARY_PACKAGING && (int) $stageCode === Stage::SECONDARY_PACKAGING;
    }

    /**
     * Mốc sớm nhất ĐGTC được bắt đầu theo dòng ĐGSC $pred (cần start, end, resourceId, actual_*, finished nếu có):
     * Online → giờ bắt đầu ĐGSC, Offline → giờ kết thúc ĐGSC. Trả null nếu ĐGSC chưa có lịch.
     */
    public static function readyTime($pred): ?Carbon
    {
        $finished = (int) data_get($pred, 'finished', 0) === 1;
        if (self::isOnline(data_get($pred, 'resourceId'))) {
            $t = ($finished && data_get($pred, 'actual_start')) ? data_get($pred, 'actual_start') : data_get($pred, 'start');
        } else {
            $t = ($finished && data_get($pred, 'actual_end')) ? data_get($pred, 'actual_end') : data_get($pred, 'end');
        }

        return $t ? Carbon::parse($t) : null;
    }

    /** Phòng ĐGSC Online của phân xưởng (cho Gantt tô màu / dồn lịch phía trình duyệt) */
    public static function onlineRoomIds(string $department): array
    {
        return DB::table('room')->where('deparment_code', $department)
            ->where('stage_code', Stage::PRIMARY_PACKAGING)
            ->where('secondary_online', 1)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** Xoá bộ nhớ tạm (sau khi đổi khai báo phòng / liên kết trong cùng request) */
    public static function flush(): void
    {
        self::$online = [];
        self::$links = [];
    }
}
