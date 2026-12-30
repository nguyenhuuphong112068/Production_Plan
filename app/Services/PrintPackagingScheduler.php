<?php

namespace App\Services;

use App\Services\Concerns\FindsRoomSlots;
use App\Support\LeadConfirmation;
use App\Support\Stage;
use App\Support\StagePlanHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Xếp lịch In Bao Bì (stage 11) theo ĐGSC, dùng chung cho sắp lịch tự động và thủ công (user 28/12/2026).
 *
 * In Bao Bì là công đoạn phụ của ĐGSC, độc lập với Bao phim: mỗi lô in một lần, in XONG trước khi ĐGSC của lô bắt đầu
 * 1 → 7 ngày, ưu tiên 1 ngày. Xếp LÙI từ mốc 1 ngày trước ĐGSC, phòng nào in được trễ nhất trong khung thì chọn.
 *  - Lô chia thị trường: cả lô chính lẫn lô chia chung MỘT dòng in (nextcessor_code = code ĐGSC dùng chung), in trọn lô,
 *    tính theo ĐGSC bắt đầu SỚM NHẤT trong nhóm (user 29/12/2026).
 *  - Phòng: có cờ "Phòng in BB" (room.print_packaging) và có định mức In Bao Bì (quota.stage_code = 11) của BTP + thành phẩm.
 *  - Không sớm hơn: ngày bắt đầu sắp lịch, hiện tại, Ngày có đủ BB (after_parkaging_date).
 *  - Theo ca của phòng, tránh ngày nghỉ và mọi lịch đang có trong phòng (kể cả lô ĐGSC cùng phòng).
 *  - Lô cùng chiến dịch + cùng thành phẩm in liền nhau (lô đầu có chuẩn bị, giữa các lô VS-I, cuối VS-II); cả cụm không vừa
 *    thì chia đôi dần tới từng lô.
 * Khung 1 → 7 ngày hết chỗ (phòng bận, nghỉ dài): xếp SỚM HƠN 7 ngày, gần ĐGSC nhất có thể (user 29/12/2026), sau khi mọi lô
 * khác đã được thử trong khung. Vẫn không có chỗ (không đủ 1 ngày để in): giữ nguyên hiện trạng và trả về cảnh báo.
 *
 * 1. run():          cuối lượt sắp lịch tự động: xếp lô chưa có lịch, xếp lại lô nằm ngoài khung vì ĐGSC vừa đổi giờ.
 * 2. follow():       thả / kéo ĐGSC trên Gantt: In BB xếp hoặc dời theo (không đụng dòng In BB người dùng tự kéo cùng lúc).
 * 3. clearOrphans(): ĐGSC bị xoá lịch thì xoá lịch In BB của lô.
 * primaryStarts() chụp giờ ĐGSC trước khi đổi để biết lô nào vừa đổi giờ.
 */
class PrintPackagingScheduler
{
    use FindsRoomSlots;

    /** In xong trước giờ bắt đầu ĐGSC ít nhất 1 ngày (mốc ưu tiên); bắt đầu in không sớm hơn 7 ngày, trừ khi hết chỗ */
    public const LEAD_MIN = 86400;
    public const LEAD_MAX = 7 * 86400;

    private string $tz;

    /** @var array<string, Collection> BTP|TP => định mức In Bao Bì ở các phòng gắn cờ */
    private array $quotas = [];

    public function __construct()
    {
        $this->tz = config('app.timezone');
    }

    /** Giờ bắt đầu ĐGSC đang có lịch của các lô phải In Bao Bì: id dòng ĐGSC => start */
    public function primaryStarts(string $production): array
    {
        return DB::table('stage_plan as p')
            ->join('stage_plan as s', fn ($j) => $this->joinPrint($j))
            ->where('p.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('p.deparment_code', $production)
            ->where('p.active', 1)
            ->where('p.finished', 0)
            ->whereNotNull('p.start')
            ->pluck('p.start', 'p.id')->all();
    }

    /**
     * @param  Carbon|null  $startDate  ngày bắt đầu sắp lịch
     * @param  array|null  $offDates  ngày nghỉ của lượt sắp lịch [['start' => Carbon, 'end' => Carbon], ...]; null = theo bảng ngày nghỉ
     * @param  array  $before  primaryStarts() trước lượt sắp lịch
     * @return string[]  cảnh báo các lô chưa xếp được
     */
    public function run(string $production, ?Carbon $startDate, ?array $offDates, array $before, ?string $reason = null): array
    {
        $this->clearOrphans(DB::table('stage_plan')->whereIn('id', array_keys($before))->pluck('plan_master_id')->all());

        $lots = $this->lots($production)->filter(function ($l) use ($before) {
            if (! $l->start || $l->end_ts > $l->due_ts) {
                return true;
            }

            // ĐGSC vừa có lịch / vừa đổi giờ mà In BB ra ngoài khung 1 → 7 ngày
            return $this->dueBefore($l, $before) !== $l->due && ! $this->inWindow($l);
        })->values();

        return $this->place($lots, $production, $startDate, $offDates, $reason);
    }

    /**
     * Người dùng thả / kéo ĐGSC: In BB chưa có lịch thì xếp, đã có lịch thì dời theo khi giờ ĐGSC đổi.
     *
     * @param  array  $rowIds  id các dòng vừa đổi (lẫn công đoạn khác cũng được)
     * @param  array  $before  primaryStarts() trước khi đổi
     * @return string[]  cảnh báo
     */
    public function follow(string $production, array $rowIds, array $before, ?string $reason = null): array
    {
        $ids = array_flip(array_map('intval', $rowIds));
        $lots = $this->lots($production)->filter(function ($l) use ($ids, $before) {
            if (! array_intersect_key($ids, array_flip($l->primary_ids)) || isset($ids[$l->id])) {
                return false;
            }
            if (! $l->start || $l->end_ts > $l->due_ts) {
                return true;
            }

            $was = $this->dueBefore($l, $before);

            return $was ? $was !== $l->due : ! $this->inWindow($l);
        })->values();

        return $this->place($lots, $production, null, null, $reason);
    }

    /** Giờ ĐGSC sớm nhất của lô (gồm lô chia) trước khi đổi; null = chưa có lịch */
    private function dueBefore(object $l, array $before): ?string
    {
        $times = array_intersect_key($before, array_flip($l->primary_ids));

        return $times ? min($times) : null;
    }

    /**
     * ĐGSC của lô không còn lịch thì xoá lịch In BB (trừ dòng in đã Nhận phòng / hoàn thành). Lô chia thị trường: chỉ xoá khi
     * KHÔNG còn lô nào trong nhóm có lịch ĐGSC. Trả về số dòng đã xoá lịch.
     */
    public function clearOrphans(array $planMasterIds): int
    {
        if (! $planMasterIds) {
            return 0;
        }
        $ids = DB::table('stage_plan as s')
            ->join('stage_plan as p', fn ($j) => $this->joinPrint($j))
            ->whereIn('p.plan_master_id', $planMasterIds)
            ->where('p.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('p.active', 1)
            ->whereNotNull('s.start')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('stage_plan as k')
                ->whereColumn('k.code', 'p.code')
                ->where('k.stage_code', Stage::PRIMARY_PACKAGING)
                ->where('k.active', 1)
                ->where(fn ($w) => $w->whereNotNull('k.start')->orWhereNotNull('k.actual_start')->orWhere('k.finished', 1)))
            ->pluck('s.id')->unique();
        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('stage_plan')->whereIn('id', $ids)->update([
            'start' => null, 'end' => null, 'start_clearning' => null, 'end_clearning' => null, 'resourceId' => null,
            'title' => null, 'title_clearning' => null, 'schedualed' => 0, 'AHU_group' => 0, 'submit' => 0,
            'schedualed_by' => session('user')['fullName'] ?? 'System', 'schedualed_at' => now(),
            'comfirm_of_lead' => 0, 'comfirm_of_lead_by' => null, 'comfirm_of_lead_at' => null,
        ]);
    }

    /** Ghép ĐGSC (p) ↔ dòng In Bao Bì chưa in (s) của lô; lô chia thị trường chung code ĐGSC nên nhiều p ↔ một s */
    private function joinPrint($j): void
    {
        $j->on('s.nextcessor_code', '=', 'p.code')
            ->where('s.stage_code', Stage::PRINT_PACKAGING)
            ->where('s.active', 1)
            ->where('s.finished', 0)
            ->whereNull('s.actual_start');
    }

    private function inWindow(object $l): bool
    {
        return $l->end_ts <= $l->due_ts - self::LEAD_MIN && $l->start_ts >= $l->due_ts - self::LEAD_MAX;
    }

    /** @return string[] */
    private function place(Collection $lots, string $production, ?Carbon $startDate, ?array $offDates, ?string $reason): array
    {
        if ($lots->isEmpty()) {
            return [];
        }

        if ($offDates === null) {
            $this->loadOffRanges($production);
        } else {
            $this->offRanges = collect($offDates)
                ->map(fn ($o) => [Carbon::parse($o['start'])->getTimestamp(), Carbon::parse($o['end'])->getTimestamp()])
                ->sortBy(0)->values()->all();
        }
        $floor = $this->ceilStep(max(Carbon::now()->getTimestamp(), $startDate ? $startDate->getTimestamp() : 0));

        return DB::transaction(function () use ($lots, $floor, $reason) {
            // Lịch In BB cũ: tạm bỏ khỏi khoảng bận để tìm chỗ mới, không có chỗ thì trả về như cũ
            $old = $lots->whereNotNull('start')->keyBy('id');
            if ($old->isNotEmpty()) {
                DB::table('stage_plan')->whereIn('id', $old->keys())->update(['start' => null]);
            }
            $this->busy = [];

            // Từ ĐGSC muộn nhất về sớm nhất: lô sau giữ chỗ sát ĐGSC của nó, lô trước lùi dần ra trước.
            // Lượt 1 trong khung 1 → 7 ngày; lượt 2 cho các lô hết chỗ: sớm hơn 7 ngày, gần ĐGSC nhất có thể
            $rest = $this->groups($lots);
            foreach ([true, false] as $capped) {
                $failed = [];
                foreach ($rest as $group) {
                    if ($left = $this->placeGroup($group, $floor, $reason, $capped)) {
                        $failed[] = collect($left)->sortBy('due_ts')->values();
                    }
                }
                $rest = $failed;
            }

            $warnings = [];
            foreach ($rest as $group) {
                foreach ($group->reverse() as $lot) {
                    $warnings[] = $this->warning($lot, $floor);
                    if (isset($old[$lot->id])) {
                        DB::table('stage_plan')->where('id', $lot->id)->update(['start' => $old[$lot->id]->start]);
                    }
                }
            }
            $this->busy = [];

            return array_reverse($warnings);
        });
    }

    /** Mọi dòng In Bao Bì chưa in của phân xưởng có ĐGSC đã có lịch và chưa chạy; due = ĐGSC sớm nhất trong nhóm chia lô */
    private function lots(string $production): Collection
    {
        return DB::table('stage_plan as p')
            ->join('stage_plan as s', fn ($j) => $this->joinPrint($j))
            ->join('plan_master as pm', 'pm.id', '=', 's.plan_master_id')
            ->join('finished_product_category as fpc', 'fpc.id', '=', 's.product_caterogy_id')
            ->leftJoin('product_name as pn', 'pn.id', '=', 'fpc.product_name_id')
            ->where('p.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('p.active', 1)
            ->where(fn ($q) => $q->whereNotNull('p.start')->orWhereNotNull('p.actual_start'))
            ->where('s.deparment_code', $production)
            ->where('s.not_schedule', 0)
            ->orderBy('p.start')->orderBy('s.plan_master_id')
            ->select(
                's.id', 's.plan_master_id', 's.campaign_code', 's.start', 's.end', 's.submit', 's.required_room_code',
                'p.id as primary_id', 'p.plan_master_id as primary_pm', 'p.start as due', 'p.title as primary_title', 'p.actual_start as primary_actual', 'p.finished as primary_finished',
                'pm.after_parkaging_date',
                'fpc.intermediate_code', 'fpc.finished_product_code', 'pn.name as product_name',
                DB::raw('COALESCE(pm.actual_batch, pm.batch) as batch')
            )
            ->get()
            ->groupBy('id')
            // Có lô trong nhóm đã vào ĐGSC (hoặc quá giờ bắt đầu): bao bì phải có rồi, không tự xếp nữa
            ->reject(fn ($g) => $g->contains(fn ($l) => $l->primary_actual || (int) $l->primary_finished || $l->due <= Carbon::now()->format('Y-m-d H:i:s')))
            ->map(function ($g) {
                $l = $g->first(); // ĐGSC sớm nhất
                $l->primary_title = $g->firstWhere('primary_pm', $l->plan_master_id)->primary_title ?? null; // tên theo lô của dòng in
                $l->primary_ids = $g->pluck('primary_id')->map(fn ($id) => (int) $id)->all();

                return $l;
            })
            ->each(function ($l) {
                $l->due_ts = Carbon::parse($l->due, $this->tz)->getTimestamp();
                $l->start_ts = $l->start ? Carbon::parse($l->start, $this->tz)->getTimestamp() : null;
                $l->end_ts = $l->end ? Carbon::parse($l->end, $this->tz)->getTimestamp() : null;
            })
            ->values();
    }

    /** Cụm in liền nhau: cùng chiến dịch + cùng BTP/TP + cùng phòng chỉ định; cụm có ĐGSC muộn nhất đứng trước */
    private function groups(Collection $lots): array
    {
        return $lots
            ->groupBy(fn ($l) => $l->campaign_code
                ? implode('|', [$l->campaign_code, $l->intermediate_code, $l->finished_product_code, $l->required_room_code])
                : 'lot' . $l->id)
            ->flatMap(function ($g) {
                // Không ghép quá số lô tối đa của chiến dịch khai trong định mức In Bao Bì
                $max = (int) $this->quotaOf($g->first())->min('maxofbatch_campaign');

                return $max > 0 ? $g->values()->chunk($max)->map->values() : [$g->values()];
            })
            ->sortByDesc(fn ($g) => $g->first()->due_ts)
            ->values()->all();
    }

    /** @return object[] các lô không xếp được */
    private function placeGroup(Collection $group, int $floor, ?string $reason, bool $capped): array
    {
        if ($this->placeBest($group, $floor, $reason, $capped)) {
            return [];
        }
        if ($group->count() === 1) {
            return [$group->first()];
        }

        // Cả cụm không vừa: chia đôi, nửa có ĐGSC muộn hơn xếp trước
        $half = intdiv($group->count() + 1, 2);

        return array_merge(
            $this->placeGroup($group->slice($half)->values(), $floor, $reason, $capped),
            $this->placeGroup($group->take($half)->values(), $floor, $reason, $capped)
        );
    }

    private function placeBest(Collection $group, int $floor, ?string $reason, bool $capped): bool
    {
        $best = null;
        foreach ($this->quotaOf($group->first()) as $quota) {
            $slot = $this->findLatestSlot($quota, $group, $this->earliest($group, $floor), $capped);
            if ($slot && (! $best || $slot[0]['start'] > $best[1][0]['start'])) {
                $best = [$quota, $slot];
            }
        }
        if (! $best) {
            return false;
        }

        [$quota, $slot] = $best;
        foreach ($slot as $i => $s) {
            $this->save($group[$i], (int) $quota->room_id, $quota->AHU_group, $s, $i === 0, $reason);
        }
        $this->addBusy((int) $quota->room_id, $slot[0]['start'], end($slot)['clean_end']);

        return true;
    }

    private function earliest(Collection $group, int $floor): int
    {
        return $group->reduce(fn ($t, $l) => $l->after_parkaging_date
            ? max($t, Carbon::parse($l->after_parkaging_date, $this->tz)->getTimestamp()) : $t, $floor);
    }

    /** Định mức In Bao Bì đang dùng của lô ở các phòng gắn cờ (đúng phòng chỉ định nếu có) */
    private function quotaOf(object $lot): Collection
    {
        $key = $lot->intermediate_code . '|' . $lot->finished_product_code;
        $rows = $this->quotas[$key] ??= DB::table('quota as q')
            ->join('room as r', 'r.id', '=', 'q.room_id')
            ->where('q.stage_code', Stage::PRINT_PACKAGING)
            ->where('q.active', 1)
            ->where('q.intermediate_code', $lot->intermediate_code)
            ->where('q.finished_product_code', $lot->finished_product_code)
            ->where('r.active', 1)
            ->where('r.print_packaging', 1)
            ->orderBy('r.code')
            ->select(
                'q.room_id', 'q.maxofbatch_campaign', 'r.code as room_code', 'r.AHU_group',
                DB::raw('TIME_TO_SEC(q.p_time) as p'), DB::raw('TIME_TO_SEC(q.m_time) as m'),
                DB::raw('TIME_TO_SEC(q.C1_time) as c1'), DB::raw('TIME_TO_SEC(q.C2_time) as c2')
            )
            ->get();

        return $lot->required_room_code ? $rows->where('room_code', $lot->required_room_code)->values() : $rows;
    }

    /**
     * Giờ bắt đầu MUỘN NHẤT >= $from trong phòng sao cho mỗi lô in xong trước ĐGSC của nó 1 ngày; $capped: không sớm hơn 7 ngày.
     *
     * @return array<int, array{start:int,end:int,clean_end:int}>|null
     */
    private function findLatestSlot(object $quota, Collection $group, int $from, bool $capped): ?array
    {
        $room = $this->room((int) $quota->room_id);
        $windows = $this->shiftWindows($room);
        $busy = $this->busyOf((int) $quota->room_id);
        $t = $this->floorStep((int) $group->min('due_ts') - self::LEAD_MIN);

        for ($i = 0; $i < 5000 && $t >= $from; $i++) {
            // Ngoài ca: lùi về cuối ca trước đó
            if ($windows && $this->alignToShift($t, $windows) !== $t) {
                $t -= self::STEP;
                continue;
            }

            $plan = $this->chain($quota, $group, $t, $windows);

            // Lô nào in xong trễ hơn mốc 1 ngày trước ĐGSC thì lùi đúng phần vượt; đã sớm quá 7 ngày thì hết chỗ trong khung
            $over = 0;
            foreach ($plan as $k => $s) {
                if ($capped && $s['start'] < $group[$k]->due_ts - self::LEAD_MAX) {
                    return null;
                }
                $over = max($over, $s['end'] - ($group[$k]->due_ts - self::LEAD_MIN));
            }
            // Chạm ngày nghỉ / lịch khác của phòng (tính cả vệ sinh): lùi cho xong trước khoảng đó
            $stop = end($plan)['clean_end'];
            foreach ([$this->offRanges, $busy] as $ranges) {
                foreach ($ranges as $r) {
                    if ($r[0] >= $stop) {
                        break;
                    }
                    if ($r[1] > $t) {
                        $over = max($over, $stop - $r[0]);
                        break;
                    }
                }
            }

            if ($over <= 0) {
                return $plan;
            }
            $t = $this->floorStep($t - max(1, min($over, 86400)));
        }

        return null;
    }

    /** Giờ từng lô khi cụm bắt đầu lúc $t: chuẩn bị + in lô đầu, VS-I giữa các lô, VS-II sau lô cuối */
    private function chain(object $quota, Collection $group, int $t, array $windows): array
    {
        $out = [];
        $last = $group->count() - 1;
        foreach ($group as $i => $lot) {
            $start = $i === 0 ? $t : $this->alignToShift($t, $windows);
            $end = $this->walk($start, (int) round(($i === 0 ? $quota->p : 0) + $quota->m), $windows);
            $t = $this->walk($end, (int) ($i === $last ? $quota->c2 : $quota->c1), $windows);
            $out[] = ['start' => $start, 'end' => $end, 'clean_end' => $t, 'clean' => $i === $last ? 'VS-II' : 'VS-I'];
        }

        return $out;
    }

    private function save(object $lot, int $roomId, $ahuGroup, array $s, bool $first, ?string $reason): void
    {
        $at = fn (int $ts) => Carbon::createFromTimestamp($ts, $this->tz)->format('Y-m-d H:i:s');

        DB::table('stage_plan')->where('id', $lot->id)->update([
            'start' => $at($s['start']),
            'end' => $at($s['end']),
            'start_clearning' => $at($s['end']),
            'end_clearning' => $at($s['clean_end']),
            'title_clearning' => $s['clean'],
            'resourceId' => $roomId,
            'AHU_group' => $ahuGroup ?? 0,
            'title' => $lot->primary_title ?: trim($lot->product_name . '-' . $lot->batch, '-'),
            'first_in_campaign' => $first ? 1 : 0,
            'schedualed' => 1,
            'schedualed_by' => session('user')['fullName'] ?? 'System',
            'schedualed_at' => now(),
        ]);

        if ((int) $lot->submit === 1) {
            StagePlanHistory::record(DB::table('stage_plan')->where('id', $lot->id)->first(), $reason ?: 'In Bao Bì xếp lại theo ĐGSC');
            DB::table('stage_plan')->where('id', $lot->id)->update(['submit' => 0]);
        }
        LeadConfirmation::reset($lot->id);
    }

    private function warning(object $lot, int $floor): string
    {
        $name = trim($lot->product_name . ' - ' . $lot->batch, ' -');
        $due = Carbon::parse($lot->due)->format('H:i d/m/Y');
        if ($this->quotaOf($lot)->isEmpty()) {
            return "{$name}: chưa có định mức In Bao Bì ở phòng in BB"
                . ($lot->required_room_code ? " {$lot->required_room_code} (phòng chỉ định)" : '') . ' – chưa xếp được.';
        }
        $from = $this->earliest(collect([$lot]), $floor);
        $to = $lot->due_ts - self::LEAD_MIN;
        $at = fn (int $ts) => Carbon::createFromTimestamp($ts, $this->tz)->format('H:i d/m/Y');
        $why = $from >= $to
            ? 'không còn đủ 1 ngày để in trước ĐGSC'
            : "phòng in BB không còn chỗ trống từ {$at($from)} đến {$at($to)}";

        return "{$name}: {$why}, ĐGSC lúc {$due}"
            . ($lot->start ? ' – giữ lịch In BB cũ, cần kiểm tra lại.' : ' – In BB chưa xếp được.');
    }

    private function floorStep(int $ts): int
    {
        return intdiv($ts, self::STEP) * self::STEP;
    }
}
