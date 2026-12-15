<?php

namespace App\Services\Concerns;

use App\Services\RoomOccupancyService;
use App\Support\OffDays;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tìm giờ trống của một phòng theo ca làm việc, ngày nghỉ và lịch đang có (tách từ WeighingAssistService 14/12/2026,
 * dùng chung cho Gợi ý lịch cân và Gợi ý ĐGTC Offline). Lớp dùng phải có thuộc tính $tz (múi giờ).
 */
trait FindsRoomSlots
{
    /** Bước làm tròn giờ bắt đầu (phút), khớp lưới 15 phút của Gantt */
    private const STEP = 15 * 60;

    /** Không tìm quá số ngày này kể từ mốc sớm nhất */
    private const HORIZON_DAYS = 120;

    /** @var array<int, array{0:int,1:int}> khoảng ngày nghỉ [06:00, 06:00 hôm sau), đã gộp, tăng dần */
    private array $offRanges = [];

    /** @var array<int, array<int, array{0:int,1:int}>> room id => khoảng bận (timestamp), tăng dần */
    private array $busy = [];

    /** @var array<int, object> */
    private array $rooms = [];

    private function room(int $id): object
    {
        return $this->rooms[$id] ??= DB::table('room')->where('id', $id)
            ->first(['id', 'code', 'name', 'sheet_regular', 'sheet_1', 'sheet_2', 'sheet_3']);
    }

    /**
     * Ngày nghỉ (off_days, đồng bộ eO2 + mọi Chủ nhật) thành khoảng 06:00 → 06:00 hôm sau, gộp ngày liền nhau.
     * Bỏ các ngày phân xưởng $production đi làm (off_days_exception, 15/12/2026).
     */
    private function loadOffRanges(?string $production = null): void
    {
        $dates = OffDays::query($production)
            ->where('off_date', '>=', Carbon::today()->subDay()->toDateString())
            ->orderBy('off_date')
            ->pluck('off_date');

        $ranges = [];
        foreach ($dates as $d) {
            $s = Carbon::parse($d, $this->tz)->setTime(6, 0)->getTimestamp();
            $e = $s + 86400;
            if ($ranges && $ranges[count($ranges) - 1][1] >= $s) {
                $ranges[count($ranges) - 1][1] = max($ranges[count($ranges) - 1][1], $e);
            } else {
                $ranges[] = [$s, $e];
            }
        }
        $this->offRanges = $ranges;
    }

    /** Khoảng bận của phòng: lịch chưa hoàn thành (kể cả BT-HC-TI) + lô đang giữ phòng */
    private function busyOf(int $roomId): array
    {
        if (isset($this->busy[$roomId])) {
            return $this->busy[$roomId];
        }

        $now = Carbon::now();
        $list = DB::table('stage_plan')
            ->where('resourceId', $roomId)
            ->where('active', 1)
            ->where('finished', 0)
            ->whereNotNull('start')
            ->whereRaw('GREATEST(`end`, COALESCE(end_clearning, `end`)) > ?', [$now])
            ->selectRaw('start, GREATEST(`end`, COALESCE(end_clearning, `end`)) as stop')
            ->get()
            ->map(fn($r) => [Carbon::parse($r->start, $this->tz)->getTimestamp(), Carbon::parse($r->stop, $this->tz)->getTimestamp()])
            ->all();

        $held = app(RoomOccupancyService::class)->heldUntil([$roomId])[$roomId] ?? null;
        if ($held) {
            $list[] = [$held[0]->getTimestamp(), max($held[1]->getTimestamp(), $now->getTimestamp())];
        }

        usort($list, fn($a, $b) => $a[0] <=> $b[0]);

        return $this->busy[$roomId] = $list;
    }

    private function addBusy(int $roomId, int $start, int $stop): void
    {
        $list = $this->busyOf($roomId);
        $list[] = [$start, $stop];
        usort($list, fn($a, $b) => $a[0] <=> $b[0]);
        $this->busy[$roomId] = $list;
    }

    /* ------------------------------------------------------------------
     | Tìm giờ trống
     * ------------------------------------------------------------------ */

    /**
     * Giờ bắt đầu sớm nhất >= $from sao cho cả khối cân + vệ sinh nằm trong ca làm việc của phòng,
     * không chạm ngày nghỉ và không chồng lịch khác của phòng.
     *
     * @return array{start:int,end:int,end_clearning:int}|null
     */
    private function findSlot(object $room, int $from, int $dur, int $clean): ?array
    {
        $windows = $this->shiftWindows($room);
        $limit = $from + self::HORIZON_DAYS * 86400;
        $busy = $this->busyOf((int) $room->id);
        $t = $from;

        for ($i = 0; $i < 5000 && $t < $limit; $i++) {
            $t = $this->ceilStep($this->alignToShift($t, $windows));

            $end = $this->walk($t, $dur, $windows);
            $stop = $this->walk($end, $clean, $windows);

            // Khối không được chạm ngày nghỉ: dời tới hết ngày nghỉ
            $off = $this->firstOverlap($this->offRanges, $t, $stop);
            if ($off) {
                $t = $off[1];
                continue;
            }

            $hit = $this->firstOverlap($busy, $t, $stop);
            if ($hit) {
                $t = $hit[1];
                continue;
            }

            return ['start' => $t, 'end' => $end, 'end_clearning' => $stop];
        }

        return null;
    }

    /** Ca làm việc của phòng, phút tính từ 00:00 (có thể > 1440 = qua ngày), giống addWorkingMinutes */
    private function shiftWindows(object $room): array
    {
        if ((int) $room->sheet_regular === 1) {
            return [[7 * 60, 16 * 60]];
        }

        $shifts = [];
        if ((int) $room->sheet_1 === 1) $shifts[] = [6 * 60, 14 * 60];
        if ((int) $room->sheet_2 === 1) $shifts[] = [14 * 60, 22 * 60];
        if ((int) $room->sheet_3 === 1) $shifts[] = [22 * 60, 30 * 60];
        if (! $shifts) {
            return [[6 * 60, 30 * 60]];
        }

        $merged = [];
        foreach ($shifts as [$a, $b]) {
            $last = count($merged) - 1;
            if ($last >= 0 && $merged[$last][1] >= $a) {
                $merged[$last][1] = max($merged[$last][1], $b);
            } else {
                $merged[] = [$a, $b];
            }
        }

        // 3 ca liền = chạy suốt ngày đêm
        if (count($merged) === 1 && $merged[0][1] - $merged[0][0] >= 1440) {
            return [];
        }

        return $merged;
    }

    /** Khung ca chứa $t hoặc khung ca kế tiếp: [bắt đầu, kết thúc] (timestamp) */
    private function windowAt(int $t, array $windows): array
    {
        $day = Carbon::createFromTimestamp($t, $this->tz)->startOfDay()->subDay();
        for ($d = 0; $d < 4; $d++, $day->addDay()) {
            $base = $day->getTimestamp();
            foreach ($windows as [$a, $b]) {
                $ws = $base + $a * 60;
                $we = $base + $b * 60;
                if ($we > $t) {
                    return [$ws, $we];
                }
            }
        }

        return [$t, $t + 86400];
    }

    private function alignToShift(int $t, array $windows): int
    {
        if (! $windows) {
            return $t;
        }
        [$ws] = $this->windowAt($t, $windows);

        return max($t, $ws);
    }

    /** Cộng $seconds thời gian làm việc từ $t theo ca của phòng (ngoài ca thì tạm dừng) */
    private function walk(int $t, int $seconds, array $windows): int
    {
        if (! $windows) {
            return $t + $seconds;
        }

        $remain = $seconds;
        for ($i = 0; $remain > 0 && $i < 400; $i++) {
            [$ws, $we] = $this->windowAt($t, $windows);
            $t = max($t, $ws);
            $take = min($remain, $we - $t);
            $t += $take;
            $remain -= $take;
        }

        return $t;
    }

    /** Khoảng đầu tiên (danh sách tăng dần) giao với [$s, $e) */
    private function firstOverlap(array $ranges, int $s, int $e): ?array
    {
        foreach ($ranges as $r) {
            if ($r[0] >= $e) {
                break;
            }
            if ($r[1] > $s) {
                return $r;
            }
        }

        return null;
    }

    private function ceilStep(int $ts): int
    {
        return (int) (ceil($ts / self::STEP) * self::STEP);
    }
}
