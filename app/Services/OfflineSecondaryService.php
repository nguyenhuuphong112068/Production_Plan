<?php

namespace App\Services;

use App\Services\Concerns\FindsRoomSlots;
use App\Support\LeadConfirmation;
use App\Support\PackagingFlow;
use App\Support\Stage;
use App\Support\StagePlanHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sắp lịch ĐGTC OFFLINE (user 14/12/2026, nhóm quyền Offline SP Scheduler; Admin / Schedualer cũng dùng được).
 *
 * ĐGTC Offline = dòng ĐGTC (10) có ĐGSC (7) liền trước nằm ở phòng Offline (room.secondary_online = 0): ĐGSC chạy xong
 * mới chuyển ra khu ĐGTC, lõi sắp lịch tự động KHÔNG xếp (SchedualController::offlineSecondaryPending) → người sắp lịch
 * xếp tay. Ghép ĐGSC ↔ ĐGTC theo code (= predecessor_code của ĐGTC) + plan_master_id (lô con chia thị trường chung mã).
 *
 * 1. status():  danh sách ĐGTC Offline chưa hoàn thành của phân xưởng + trạng thái ĐGSC (cho nút "📦 ĐGTC Offline").
 * 2. suggest(): xếp các ĐGTC chưa có lịch vào khu ĐGTC liên kết với phòng ĐGSC (room_links), trống SỚM NHẤT sau khi
 *               ĐGSC kết thúc, theo ca phòng, tránh ngày nghỉ; lô cùng thành phẩm nối liền trong cùng khu thì ghép
 *               chiến dịch (lô trước VS-I, lô sau không tính thời gian chuẩn bị). Không ghi DB.
 * 3. apply():   ghi các khối người dùng đã duyệt (kiểm tra lại khu trống, khu liên kết, sau giờ ĐGSC xong).
 * 4. validateMoves(): kéo thả của Offline SP Scheduler - khu phải liên kết, không bắt đầu trước khi ĐGSC xong.
 * 5. push():    ĐGSC bị dời làm ĐGTC Offline bắt đầu trước khi ĐGSC xong → TỰ ĐẨY LÙI ĐGTC tới khe trống đầu tiên sau
 *               giờ ĐGSC xong trong khu đang ở hoặc khu liên kết khác (giữ nguyên thời lượng, chỉ lùi, không kéo sớm,
 *               không chồng lô khác),
 *               đánh dấu stage_plan.secondary_pushed_at để người sắp lịch xem lại (Gantt badge ⚠).
 * Thiếu định mức ĐGTC (user 15/12/2026): khu chỉ xếp được khi có định mức ĐGTC (quota stage 10) của BTP + thành phẩm.
 *   status() → state no_quota / room_no_quota, eventInfo() → no_quota, primaryNoQuota() → nhãn trên lô ĐGSC;
 *   suggest() bỏ khu thiếu, apply() / validateQuota() (mọi nhóm quyền, /Schedual/update) từ chối, push() chỉ đẩy sang
 *   khu có định mức. store() đã chặn sẵn (SchedualController::findQuota).
 */
class OfflineSecondaryService
{
    use FindsRoomSlots;

    private string $tz;

    /** @var array<int,string> */
    private array $roomCodes = [];

    /** @var array<string,int[]> BTP|TP => khu có định mức ĐGTC */
    private array $quotaRoomCache = [];

    public function __construct()
    {
        $this->tz = config('app.timezone');
    }

    /* ------------------------------------------------------------------
     | Dữ liệu
     * ------------------------------------------------------------------ */

    /** Cặp ĐGTC (s) ← ĐGSC (p) ở phòng Offline, kèm tên / mã sản phẩm. Lọc phân xưởng khi $production khác null */
    private function pairQuery(?string $production = null)
    {
        return DB::table('stage_plan as s')
            ->join('stage_plan as p', function ($j) {
                $j->on('p.code', '=', 's.predecessor_code')->on('p.plan_master_id', '=', 's.plan_master_id');
            })
            ->join('room as pr', 'pr.id', '=', 'p.resourceId')
            ->leftJoin('room as sr', 'sr.id', '=', 's.resourceId')
            ->leftJoin('plan_master as pm', 'pm.id', '=', 's.plan_master_id')
            ->leftJoin('finished_product_category as fpc', 'fpc.id', '=', 's.product_caterogy_id')
            ->leftJoin('product_name as pn', 'pn.id', '=', 'fpc.product_name_id')
            ->where('s.stage_code', Stage::SECONDARY_PACKAGING)
            ->where('s.active', 1)
            ->where('p.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('p.active', 1)
            ->where('pr.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('pr.secondary_online', 0)
            ->when($production, fn ($q) => $q->where('s.deparment_code', $production))
            ->select(
                's.id', 's.code', 's.plan_master_id', 's.deparment_code', 's.start', 's.end', 's.start_clearning',
                's.end_clearning', 's.title_clearning', 's.resourceId', 's.finished', 's.actual_start', 's.submit',
                's.secondary_pushed_at', 's.campaign_code', 's.first_in_campaign',
                'sr.code as room_code',
                'p.id as p_id', 'p.start as p_start', 'p.end as p_end', 'p.actual_start as p_actual_start',
                'p.actual_end as p_actual_end', 'p.finished as p_finished', 'p.resourceId as p_room', 'pr.code as p_room_code',
                'fpc.intermediate_code', 'fpc.finished_product_code',
                DB::raw('COALESCE(pm.actual_batch, pm.batch) as batch'),
                DB::raw('COALESCE(s.title, p.title, CONCAT(COALESCE(pn.name, fpc.finished_product_code), \'-\', COALESCE(pm.actual_batch, pm.batch))) as title')
            )
            ->orderBy('s.id')
            ->orderByDesc('p.id');
    }

    /** Mỗi ĐGTC một dòng: mã ĐGSC có thể trùng (dòng cũ đã xong + dòng mới) → giữ dòng ĐGSC id lớn nhất */
    private function pairs($query): Collection
    {
        return $query->get()->unique('id')->values();
    }

    /** Giờ ĐGTC Offline được bắt đầu sớm nhất = ĐGSC kết thúc (thực tế nếu đã xong) */
    private function readyOf(object $r): ?Carbon
    {
        // 29/12/2026: ĐGSC đang thực thi / chờ xác nhận hoàn thành cũng sắp được ĐGTC Offline:
        //  - đã Trả phòng (actual_end, chưa ✓✓) → xong lúc Trả phòng;
        //  - đang giữ phòng (actual_start, chưa Trả) → Nhận phòng + thời lượng theo lịch, không sớm hơn bây giờ
        //    (cùng cách vẽ thanh "đang diễn ra" trên Gantt).
        if ((int) $r->p_finished !== 1 && $r->p_actual_end) {
            return Carbon::parse($r->p_actual_end);
        }
        if ((int) $r->p_finished !== 1 && $r->p_actual_start) {
            $dur = ($r->p_start && $r->p_end) ? max(0, Carbon::parse($r->p_start)->diffInSeconds(Carbon::parse($r->p_end), false)) : 0;

            return Carbon::parse($r->p_actual_start)->addSeconds((int) $dur)->max(now());
        }

        return PackagingFlow::readyTime((object) [
            'resourceId' => $r->p_room, 'start' => $r->p_start, 'end' => $r->p_end,
            'actual_start' => $r->p_actual_start, 'actual_end' => $r->p_actual_end, 'finished' => $r->p_finished,
        ]);
    }

    /** Khu ĐGTC được xếp: khu liên kết với phòng ĐGSC; chưa liên kết → khu ĐGTC có định mức của thành phẩm */
    private function candidateRooms(object $r, string $production): array
    {
        $linked = PackagingFlow::linkedSecondaryRooms($r->p_room);
        if ($linked) {
            return $linked;
        }

        return DB::table('quota as q')->join('room as rm', 'rm.id', '=', 'q.room_id')
            ->where('q.stage_code', Stage::SECONDARY_PACKAGING)->where('q.active', 1)
            ->where('q.intermediate_code', $r->intermediate_code)->where('q.finished_product_code', $r->finished_product_code)
            ->where('rm.stage_code', Stage::SECONDARY_PACKAGING)->where('rm.active', 1)->where('rm.deparment_code', $production)
            ->orderBy('rm.order_by')
            ->pluck('q.room_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** Định mức ĐGTC của thành phẩm tại khu (phút) */
    private function quotaOf(object $r, int $roomId): ?object
    {
        return DB::table('quota')
            ->where('stage_code', Stage::SECONDARY_PACKAGING)->where('active', 1)
            ->where('intermediate_code', $r->intermediate_code)->where('finished_product_code', $r->finished_product_code)
            ->where('room_id', $roomId)
            ->selectRaw('TIME_TO_SEC(p_time)/60 as p, TIME_TO_SEC(m_time)/60 as m, TIME_TO_SEC(C1_time)/60 as c1, TIME_TO_SEC(C2_time)/60 as c2')
            ->first();
    }

    private function roomCode(int $id): string
    {
        return $this->roomCodes[$id] ??= (string) (DB::table('room')->where('id', $id)->value('code') ?: $id);
    }

    /** Mọi khu có định mức ĐGTC (đang dùng) của BTP + thành phẩm */
    private function quotaRooms(object $r): array
    {
        $key = $r->intermediate_code . '|' . $r->finished_product_code;

        return $this->quotaRoomCache[$key] ??= DB::table('quota')
            ->where('stage_code', Stage::SECONDARY_PACKAGING)->where('active', 1)
            ->where('intermediate_code', $r->intermediate_code)->where('finished_product_code', $r->finished_product_code)
            ->pluck('room_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Thiếu định mức ĐGTC (user 15/12/2026): [khu xếp được, khu liên kết CHƯA có định mức].
     * Khu xếp được = khu liên kết có định mức; phòng ĐGSC chưa liên kết → khu có định mức cùng phân xưởng.
     */
    private function quotaCheck(object $r): array
    {
        $linked = PackagingFlow::linkedSecondaryRooms($r->p_room);
        if (! $linked) {
            return [$this->candidateRooms($r, (string) $r->deparment_code), []];
        }
        $have = $this->quotaRooms($r);

        return [array_values(array_intersect($linked, $have)), array_values(array_diff($linked, $have))];
    }

    /** Lý do không xếp được ĐGTC vì thiếu định mức (null = có khu xếp được) */
    private function noQuotaReason(object $r): ?string
    {
        [$usable, $missing] = $this->quotaCheck($r);
        if ($usable) {
            return null;
        }

        return $missing
            ? 'khu ' . implode(', ', array_map(fn ($id) => $this->roomCode($id), $missing)) . ' chưa có định mức ĐGTC của thành phẩm '
                . $r->finished_product_code
            : "phòng ĐGSC {$r->p_room_code} chưa liên kết khu ĐGTC và chưa khu ĐGTC nào có định mức của thành phẩm "
                . $r->finished_product_code;
    }

    /* ------------------------------------------------------------------
     | 1. Danh sách
     * ------------------------------------------------------------------ */

    /**
     * ĐGTC Offline chưa hoàn thành của phân xưởng.
     * state: need (chưa có lịch) | planned | pushed (vừa bị tự đẩy lùi, cần xem lại) | early (bắt đầu trước khi ĐGSC
     * xong) | running (đã Nhận phòng). primary_state: planned | running | done.
     */
    public function status(string $production): array
    {
        $rows = $this->pairs($this->pairQuery($production)->where('s.finished', 0));

        return $rows->map(function ($r) {
            $ready = $this->readyOf($r);
            [$usable, $missing] = $this->quotaCheck($r);
            $state = $r->actual_start ? 'running'
                : (! $r->start ? ($usable ? 'need' : 'no_quota')
                    : ($r->secondary_pushed_at ? 'pushed'
                        : ($ready && Carbon::parse($r->start)->lt($ready) ? 'early' : 'planned')));

            return [
                'id' => (int) $r->id,
                'title' => $r->title,
                'batch' => $r->batch,
                'state' => $state,
                'start' => $r->start,
                'end' => $r->end,
                'room_code' => $r->room_code,
                'pushed_at' => $r->secondary_pushed_at,
                'primary_id' => (int) $r->p_id,
                'primary_room' => (int) $r->p_room,
                'primary_room_code' => $r->p_room_code,
                'primary_start' => $r->p_actual_start ?: $r->p_start,
                'primary_ready' => $ready?->format('Y-m-d H:i:s'),
                'primary_state' => (int) $r->p_finished === 1 ? 'done' : ($r->p_actual_start ? 'running' : 'planned'),
                'rooms' => PackagingFlow::linkedSecondaryRooms($r->p_room),
                // Thiếu định mức ĐGTC (15/12/2026): khu xếp được, khu liên kết chưa có định mức, lý do (state no_quota),
                // lịch đang nằm ở khu chưa có định mức của thành phẩm
                'quota_rooms' => $usable,
                'missing_quota' => array_map(fn ($id) => $this->roomCode($id), $missing),
                'no_quota_reason' => $usable ? null : $this->noQuotaReason($r),
                'room_no_quota' => $r->start && $r->resourceId && ! $r->actual_start
                    && ! in_array((int) $r->resourceId, $this->quotaRooms($r), true),
            ];
        })->sortBy(fn ($x) => $x['primary_ready'] ?? '9999')->values()->all();
    }

    /**
     * Thông tin gắn vào lịch ĐGTC trên Gantt (getEvents): id ĐGTC => [ready, room ĐGSC, khu liên kết, bị đẩy lùi].
     *
     * @param  int[]  $ids
     */
    public function eventInfo(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $out = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            foreach ($this->pairs($this->pairQuery()->whereIn('s.id', $chunk)) as $r) {
                $out[(int) $r->id] = [
                    'ready' => $this->readyOf($r)?->format('Y-m-d H:i:s'),
                    'primary_id' => (int) $r->p_id,
                    'primary_room' => (int) $r->p_room,
                    'primary_room_code' => $r->p_room_code,
                    'rooms' => PackagingFlow::linkedSecondaryRooms($r->p_room),
                    'pushed_at' => $r->secondary_pushed_at,
                    // Lịch đang nằm ở khu chưa có định mức ĐGTC của thành phẩm (15/12/2026, nhãn ⛔ trên Gantt)
                    'no_quota' => (int) $r->finished === 0 && ! $r->actual_start && $r->resourceId
                        && ! in_array((int) $r->resourceId, $this->quotaRooms($r), true),
                ];
            }
        }

        return $out;
    }

    /**
     * Lô ĐGSC Offline có ĐGTC CHƯA xếp lịch mà không khu nào xếp được vì thiếu định mức (15/12/2026):
     * id ĐGSC => lý do (nhãn "📦 ĐGTC thiếu định mức" trên lô ĐGSC ở Gantt).
     *
     * @param  int[]  $primaryIds
     */
    public function primaryNoQuota(array $primaryIds): array
    {
        if (! $primaryIds) {
            return [];
        }
        $out = [];
        foreach (array_chunk($primaryIds, 1000) as $chunk) {
            $rows = $this->pairs($this->pairQuery()->whereIn('p.id', $chunk)
                ->where('s.finished', 0)->whereNull('s.start')->whereNull('s.actual_start'));
            foreach ($rows as $r) {
                if ($reason = $this->noQuotaReason($r)) {
                    $out[(int) $r->p_id] = "ĐGTC {$r->title}: {$reason}";
                }
            }
        }

        return $out;
    }

    /* ------------------------------------------------------------------
     | 2. Gợi ý
     * ------------------------------------------------------------------ */

    /**
     * @param  int[]  $ids       id ĐGTC (hoặc id ĐGSC - tự đổi sang ĐGTC của nó)
     * @param  array  $reserved  khối nháp chưa lưu đang giữ chỗ: [{room_id, start, end_clearning}]
     */
    public function suggest(string $production, array $ids, array $reserved = []): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $rows = $this->pairs($this->pairQuery($production)
            ->where(fn ($q) => $q->whereIn('s.id', $ids ?: [0])->orWhereIn('p.id', $ids ?: [0])));

        $skipped = $this->outOfScope($production, $ids, $rows);
        $notes = [];
        $todo = $rows->filter(function ($r) use (&$skipped) {
            if ((int) $r->finished === 1 || $r->actual_start) {
                $skipped[] = ['title' => $r->title, 'reason' => 'ĐGTC đã Nhận phòng / hoàn thành'];
                return false;
            }
            if ($r->start) {
                // 15/12/2026: ghi rõ khu + giờ (user chọn 2 lô Partamol thấy "đã có lịch" mà lịch nằm ngoài khung đang xem)
                $skipped[] = ['title' => $r->title, 'reason' => 'đã có lịch ĐGTC ở ' . ($r->room_code ?: 'khu ?')
                    . ' từ ' . Carbon::parse($r->start)->format('H:i d/m') . ' đến ' . Carbon::parse($r->end)->format('H:i d/m')
                    . ' (kéo thả khối đó để đổi giờ / khu)'];
                return false;
            }
            return true;
        })->map(function ($r) {
            $r->ready_ts = $this->readyOf($r)?->getTimestamp();
            return $r;
        })->filter(function ($r) use (&$skipped) {
            if (! $r->ready_ts) {
                $skipped[] = ['title' => $r->title, 'reason' => 'ĐGSC chưa có lịch'];
                return false;
            }
            return true;
        })->sortBy('ready_ts')->values();

        $this->loadOffRanges($production);
        foreach ($reserved as $b) {
            try {
                $this->addBusy((int) $b['room_id'], Carbon::parse($b['start'], $this->tz)->getTimestamp(),
                    Carbon::parse($b['end_clearning'] ?? $b['end'], $this->tz)->getTimestamp());
            } catch (\Throwable $e) {
                // bỏ khối giữ chỗ lỗi
            }
        }

        $now = $this->ceilStep(Carbon::now($this->tz)->getTimestamp());
        $blocks = [];
        $lastInRoom = []; // room id => index khối cuối cùng vừa gợi ý trong khu

        foreach ($todo as $r) {
            $rooms = $this->candidateRooms($r, $production);
            if (! $rooms) {
                $skipped[] = ['title' => $r->title, 'quota' => true, 'reason' => "phòng ĐGSC {$r->p_room_code} chưa liên kết khu ĐGTC và chưa có định mức ĐGTC"];
                continue;
            }
            $earliest = max($now, $this->ceilStep($r->ready_ts));
            $best = null;
            $noQuota = [];

            foreach ($rooms as $roomId) {
                $q = $this->quotaOf($r, $roomId);
                if (! $q) {
                    $noQuota[] = $this->roomCode($roomId);
                    continue;
                }
                $room = $this->room($roomId);
                $m = (int) round((float) $q->m * 60);
                $p = (int) round((float) $q->p * 60);
                $c2 = (int) round((float) ($q->c2 > 0 ? $q->c2 : $q->c1) * 60);

                // a) nối chiến dịch: lô trước trong khu cùng thành phẩm, nối liền sau VS-I của lô trước
                $prevIdx = $lastInRoom[$roomId] ?? null;
                if ($prevIdx !== null && $blocks[$prevIdx]['finished_product_code'] === $r->finished_product_code) {
                    $prev = &$blocks[$prevIdx];
                    $windows = $this->shiftWindows($room);
                    $contigStop = $this->walk($prev['end_ts'], (int) round($prev['c1'] * 60), $windows);
                    $expected = $this->ceilStep($this->alignToShift($contigStop, $windows));
                    if ($expected >= $earliest) {
                        $saved = $this->busyOf($roomId);
                        $this->replaceBusyRange($roomId, $prev['start_ts'], $prev['stop_ts'], $contigStop);
                        $slot = $this->findSlot($room, $contigStop, $m, $c2);
                        $this->busy[$roomId] = $saved;
                        if ($slot && $slot['start'] === $expected && (! $best || $slot['end'] < $best['end'])) {
                            $best = $slot + ['room_id' => $roomId, 'q' => $q, 'contig' => $prevIdx, 'contig_stop' => $contigStop];
                        }
                    }
                    unset($prev);
                }

                // b) lô đứng riêng: chuẩn bị + sản xuất, vệ sinh cấp II
                $slot = $this->findSlot($room, $earliest, $p + $m, $c2);
                if ($slot && (! $best || $slot['end'] < $best['end'])) {
                    $best = $slot + ['room_id' => $roomId, 'q' => $q, 'contig' => null];
                }
            }

            if (! $best) {
                $allMissing = $noQuota && count($noQuota) === count($rooms);
                $skipped[] = ['title' => $r->title, 'quota' => $allMissing, 'reason' => $allMissing
                    ? 'khu ' . implode(', ', $noQuota) . ' chưa có định mức ĐGTC của thành phẩm ' . $r->finished_product_code
                    : 'không tìm được giờ trống trong ' . self::HORIZON_DAYS . ' ngày tới'];
                continue;
            }
            if ($noQuota) {
                $notes[] = "{$r->title}: khu " . implode(', ', $noQuota) . ' chưa có định mức ĐGTC, không xét.';
            }

            $roomId = $best['room_id'];
            if ($best['contig'] !== null) {
                $pi = $best['contig'];
                $this->replaceBusyRange($roomId, $blocks[$pi]['start_ts'], $blocks[$pi]['stop_ts'], $best['contig_stop']);
                $blocks[$pi]['stop_ts'] = $best['contig_stop'];
                $blocks[$pi]['end_clearning'] = $this->fmt($best['contig_stop']);
                $blocks[$pi]['clearning_type'] = 'VS-I';
            }
            $this->addBusy($roomId, $best['start'], $best['end_clearning']);

            $blocks[] = [
                'ids' => [(int) $r->id],
                'room_id' => $roomId,
                'room_code' => $this->roomCode($roomId),
                'start' => $this->fmt($best['start']),
                'end' => $this->fmt($best['end']),
                'start_clearning' => $this->fmt($best['end']),
                'end_clearning' => $this->fmt($best['end_clearning']),
                'clearning_type' => 'VS-II',
                'first_in_campaign' => $best['contig'] === null ? 1 : 0,
                'start_ts' => $best['start'],
                'end_ts' => $best['end'],
                'stop_ts' => $best['end_clearning'],
                'c1' => (float) $best['q']->c1,
                'finished_product_code' => $r->finished_product_code,
                'lot' => [
                    'id' => (int) $r->id,
                    'code' => $r->code,
                    'title' => $r->title,
                    'batch' => $r->batch,
                    'plan_master_id' => (int) $r->plan_master_id,
                    'intermediate_code' => $r->intermediate_code,
                    'finished_product_code' => $r->finished_product_code,
                    'primary_id' => (int) $r->p_id,
                    'primary_room_code' => $r->p_room_code,
                    'primary_ready' => $this->fmt($r->ready_ts),
                    'wait_minutes' => (int) round(($best['start'] - $r->ready_ts) / 60),
                ],
            ];
            $lastInRoom[$roomId] = count($blocks) - 1;
        }

        // Bỏ cột nội bộ
        $blocks = array_map(fn ($b) => array_diff_key($b, array_flip(['start_ts', 'end_ts', 'stop_ts', 'c1'])), $blocks);

        return ['blocks' => $blocks, 'skipped' => $skipped, 'notes' => $notes];
    }

    /**
     * Lô được chọn mà không phải ĐGTC Offline (user 15/12/2026: chọn nhầm khối ĐGTC Online Azicine ở SP2-KV15 → báo
     * "Không có lô ĐGTC nào để xếp" mà không rõ lý do) → [{title, reason}] cho mục "lô không gợi ý".
     */
    private function outOfScope(string $production, array $ids, Collection $rows): array
    {
        $found = $rows->flatMap(fn ($r) => [(int) $r->id, (int) $r->p_id])->all();
        $other = array_values(array_diff($ids, $found));
        if (! $other) {
            return [];
        }

        $out = [];
        $list = DB::table('stage_plan as x')->leftJoin('room as xr', 'xr.id', '=', 'x.resourceId')
            ->whereIn('x.id', $other)
            ->select('x.id', 'x.title', 'x.stage_code', 'x.code', 'x.predecessor_code', 'x.plan_master_id', 'x.deparment_code',
                'xr.code as room_code', 'xr.secondary_online')
            ->get();
        foreach ($list as $x) {
            $reason = null;
            if ($x->deparment_code !== $production) {
                $reason = 'lô của phân xưởng khác';
            } elseif ((int) $x->stage_code === Stage::PRIMARY_PACKAGING) {
                $reason = ! $x->room_code ? 'ĐGSC chưa có phòng'
                    : ((int) $x->secondary_online === 1
                        ? "phòng ĐGSC {$x->room_code} là Online: ĐGTC xếp cùng giờ với ĐGSC, không dùng Gợi ý ĐGTC Offline"
                        : 'lô không có ĐGTC');
            } elseif ((int) $x->stage_code === Stage::SECONDARY_PACKAGING) {
                $p = $x->predecessor_code ? DB::table('stage_plan as p')->leftJoin('room as pr', 'pr.id', '=', 'p.resourceId')
                    ->where('p.code', $x->predecessor_code)->where('p.plan_master_id', $x->plan_master_id)->where('p.active', 1)
                    ->orderByDesc('p.id')->select('p.stage_code', 'pr.code as room_code', 'pr.secondary_online')->first() : null;
                $reason = ! $p || (int) $p->stage_code !== Stage::PRIMARY_PACKAGING
                    ? 'sản phẩm chỉ có ĐGTC (không có ĐGSC): xếp như công đoạn thường, thả từ danh sách lô chờ'
                    : (! $p->room_code ? 'ĐGSC của lô chưa có phòng / lịch'
                        : ((int) $p->secondary_online === 1
                            ? "ĐGTC Online theo ĐGSC {$p->room_code}: xếp cùng giờ với ĐGSC, không dùng Gợi ý ĐGTC Offline"
                            : 'không xác định được ĐGSC Offline của lô'));
            } else {
                $reason = 'không phải lô Đóng gói sơ cấp / thứ cấp';
            }
            $out[] = ['title' => $x->title ?: "#{$x->id}", 'reason' => $reason];
        }

        return $out;
    }

    /** Đổi khoảng bận [start, stop] của khu thành [start, newStop] */
    private function replaceBusyRange(int $roomId, int $start, int $stop, int $newStop): void
    {
        $list = $this->busyOf($roomId);
        foreach ($list as $i => $r) {
            if ($r[0] === $start && $r[1] === $stop) {
                $list[$i][1] = $newStop;
                break;
            }
        }
        $this->busy[$roomId] = $list;
    }

    private function fmt(int $ts): string
    {
        return Carbon::createFromTimestamp($ts, $this->tz)->format('Y-m-d H:i:s');
    }

    /* ------------------------------------------------------------------
     | 3. Ghi
     * ------------------------------------------------------------------ */

    public function apply(string $production, array $blocks): array
    {
        $problems = [];
        $saved = 0;
        $occupancy = app(RoomOccupancyService::class);
        $applyIds = collect($blocks)->pluck('ids')->flatten()->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($production, $blocks, $occupancy, $applyIds, &$problems, &$saved) {
            foreach ($blocks as $b) {
                $roomId = (int) ($b['room_id'] ?? 0);
                $ids = array_values(array_filter(array_map('intval', (array) ($b['ids'] ?? []))));
                $room = DB::table('room')->where('id', $roomId)->where('deparment_code', $production)
                    ->where('stage_code', Stage::SECONDARY_PACKAGING)->first();

                try {
                    $start = Carbon::parse($b['start']);
                    $end = Carbon::parse($b['end']);
                    $startClean = Carbon::parse($b['start_clearning'] ?? $b['end']);
                    $endClean = Carbon::parse($b['end_clearning']);
                } catch (\Throwable $e) {
                    $problems[] = 'Khối có giờ không hợp lệ, bỏ qua.';
                    continue;
                }
                if (! $room || ! $ids || $start->gte($end) || $startClean->lt($end) || $startClean->gt($endClean)) {
                    $problems[] = 'Khối ' . ($room->code ?? $roomId) . ' không hợp lệ (phải là khu ĐGTC của phân xưởng), bỏ qua.';
                    continue;
                }

                foreach ($this->pairs($this->pairQuery($production)->whereIn('s.id', $ids)) as $r) {
                    if ((int) $r->finished === 1 || $r->start !== null || $r->actual_start) {
                        $problems[] = "{$r->title}: vừa được xếp lịch / hoàn thành ở nơi khác, bỏ qua.";
                        continue;
                    }
                    $ready = $this->readyOf($r);
                    if ($ready && $start->lt($ready)) {
                        $problems[] = "{$r->title}: bắt đầu trước khi ĐGSC {$r->p_room_code} xong (" . $ready->format('H:i d/m') . '), bỏ qua.';
                        continue;
                    }
                    $linked = PackagingFlow::linkedSecondaryRooms($r->p_room);
                    if ($linked && ! in_array($roomId, $linked, true)) {
                        $problems[] = "{$r->title}: khu {$room->code} không liên kết với phòng ĐGSC {$r->p_room_code}, bỏ qua.";
                        continue;
                    }
                    if (! in_array($roomId, $this->quotaRooms($r), true)) {
                        $problems[] = "{$r->title}: khu {$room->code} chưa có định mức ĐGTC của thành phẩm {$r->finished_product_code}, bỏ qua.";
                        continue;
                    }

                    $clash = DB::table('stage_plan')
                        ->where('resourceId', $roomId)->where('active', 1)->where('finished', 0)
                        ->whereNotNull('start')->whereNotIn('id', $applyIds ?: [0])
                        ->where('start', '<', $endClean)
                        ->whereRaw('GREATEST(`end`, COALESCE(end_clearning, `end`)) > ?', [$start])
                        ->value('title');
                    $held = $occupancy->heldUntil([$roomId])[$roomId] ?? null;
                    if ($clash || ($held && $held[0]->lt($endClean) && $held[1]->gt($start))) {
                        $problems[] = "Khu {$room->code} lúc " . $start->format('H:i d/m') . ' vừa có lịch khác ('
                            . ($clash ?: 'lô đang giữ phòng') . '), bấm Gợi ý lại.';
                        continue;
                    }

                    DB::table('stage_plan')->where('id', $r->id)->update([
                        'resourceId' => $roomId,
                        'start' => $start,
                        'end' => $end,
                        'start_clearning' => $startClean,
                        'end_clearning' => $endClean,
                        'title' => $r->title,
                        'title_clearning' => ($b['clearning_type'] ?? '') === 'VS-I' ? 'VS-I' : 'VS-II',
                        'first_in_campaign' => (int) ($b['first_in_campaign'] ?? 1) === 0 ? 0 : 1,
                        'AHU_group' => $room->AHU_group ?? 0,
                        'schedualed' => 1,
                        'schedualed_by' => session('user')['fullName'] ?? null,
                        'schedualed_at' => now(),
                        'secondary_pushed_at' => null,
                        'submit' => 0,
                    ]);
                    LeadConfirmation::reset($r->id);
                    $saved++;
                }
            }
        });

        return ['saved_lots' => $saved, 'problems' => $problems];
    }

    /* ------------------------------------------------------------------
     | 4. Kiểm tra kéo thả (Offline SP Scheduler)
     * ------------------------------------------------------------------ */

    /**
     * Thay đổi từ Gantt (/Schedual/update): ĐGTC Offline phải ở khu liên kết và không bắt đầu trước khi ĐGSC xong.
     * Trả thông báo lỗi đầu tiên hoặc null.
     */
    public function validateMoves(array $changes): ?string
    {
        $mains = collect($changes)->filter(fn ($c) => ! str_contains((string) ($c['id'] ?? ''), '-cleaning'));
        $byId = [];
        foreach ($mains as $c) {
            foreach (explode(',', explode('-', (string) $c['id'])[0]) as $id) {
                if (is_numeric($id)) {
                    $byId[(int) $id] = $c;
                }
            }
        }
        if (! $byId) {
            return null;
        }
        foreach ($this->pairs($this->pairQuery()->whereIn('s.id', array_keys($byId))) as $r) {
            $c = $byId[(int) $r->id];
            $linked = PackagingFlow::linkedSecondaryRooms($r->p_room);
            if ($linked && ! empty($c['resourceId']) && ! in_array((int) $c['resourceId'], $linked, true)) {
                return "❌ {$r->title}: khu " . $this->roomCode((int) $c['resourceId']) . " không liên kết với phòng ĐGSC {$r->p_room_code}"
                    . ' (khu được phép: ' . implode(', ', array_map(fn ($id) => $this->roomCode($id), $linked)) . ').';
            }
            $ready = $this->readyOf($r);
            if ($ready && ! empty($c['start']) && Carbon::parse($c['start'])->getTimestamp() < $ready->getTimestamp()) {
                return "❌ {$r->title}: ĐGTC không được bắt đầu trước khi ĐGSC {$r->p_room_code} xong (" . $ready->format('H:i d/m') . ').';
            }
        }

        return null;
    }

    /**
     * Mọi nhóm quyền (15/12/2026): ĐGTC Offline đổi sang khu CHƯA có định mức ĐGTC của thành phẩm → từ chối.
     * Chỉ xét dòng đổi khu (resourceId khác khu đang ở); giữ khu cũ thì không chặn. Trả thông báo lỗi đầu tiên hoặc null.
     */
    public function validateQuota(array $changes): ?string
    {
        $target = [];
        foreach ($changes as $c) {
            $id = (string) ($c['id'] ?? '');
            if (str_contains($id, '-cleaning') || empty($c['resourceId']) || ! is_numeric($c['resourceId'])) {
                continue;
            }
            foreach (explode(',', explode('-', $id)[0]) as $one) {
                if (is_numeric($one)) {
                    $target[(int) $one] = (int) $c['resourceId'];
                }
            }
        }
        if (! $target) {
            return null;
        }
        foreach (array_chunk(array_keys($target), 1000, true) as $chunk) {
            foreach ($this->pairs($this->pairQuery()->whereIn('s.id', $chunk)) as $r) {
                $roomId = $target[(int) $r->id];
                if ($roomId === (int) $r->resourceId || in_array($roomId, $this->quotaRooms($r), true)) {
                    continue;
                }
                $have = array_values(array_intersect(
                    PackagingFlow::linkedSecondaryRooms($r->p_room) ?: $this->quotaRooms($r), $this->quotaRooms($r)));

                return "❌ {$r->title}: khu " . $this->roomCode($roomId) . " chưa có định mức ĐGTC của thành phẩm {$r->finished_product_code}"
                    . ($have
                        ? ' (khu có định mức: ' . implode(', ', array_map(fn ($id) => $this->roomCode($id), $have)) . ').'
                        : '. Khai báo định mức ở Định Mức › Sản Xuất (công đoạn Đóng Gói Thứ Cấp) trước khi sắp lịch.');
            }
        }

        return null;
    }

    /** Người dùng tự dời ĐGTC → đã xem lại, bỏ dấu "bị đẩy lùi" */
    public function clearPushed(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids) {
            DB::table('stage_plan')->whereIn('id', $ids)->where('stage_code', Stage::SECONDARY_PACKAGING)
                ->whereNotNull('secondary_pushed_at')->update(['secondary_pushed_at' => null]);
        }
    }

    /* ------------------------------------------------------------------
     | 5. Tự đẩy lùi
     * ------------------------------------------------------------------ */

    /**
     * ĐGTC Offline (chưa Nhận phòng, đã có lịch) đang bắt đầu trước khi ĐGSC xong → đẩy lùi.
     * $primaryIds: chỉ xét các ĐGSC này; null = cả phân xưởng $production. Gọi trong transaction của nơi gọi.
     *
     * @return string[] cảnh báo cho người dùng
     */
    public function push(?string $production, ?array $primaryIds = null, ?string $reason = null): array
    {
        if ($primaryIds !== null) {
            $primaryIds = array_values(array_unique(array_filter(array_map('intval', $primaryIds))));
            if (! $primaryIds) {
                return [];
            }
        }
        $rows = $this->pairs($this->pairQuery($production)
            ->where('s.finished', 0)->whereNull('s.actual_start')->whereNotNull('s.start')->whereNotNull('s.resourceId')
            ->when($primaryIds !== null, fn ($q) => $q->whereIn('p.id', $primaryIds)));

        $warnings = [];
        foreach ($rows->sortBy('start') as $r) {
            $ready = $this->readyOf($r);
            if (! $ready || ! Carbon::parse($r->start)->lt($ready)) {
                continue;
            }

            $sStart = Carbon::parse($r->start);
            $prod = $sStart->diffInSeconds(Carbon::parse($r->end));
            $cleanS = $r->start_clearning ? Carbon::parse($r->start_clearning) : Carbon::parse($r->end);
            $cleanE = $r->end_clearning ? Carbon::parse($r->end_clearning) : $cleanS;
            $gap = Carbon::parse($r->end)->diffInSeconds($cleanS);
            $clean = $cleanS->diffInSeconds($cleanE);
            $total = $prod + $gap + $clean;

            // Khe trống sớm nhất trong các khu liên kết (khu đang ở được ưu tiên khi bằng giờ); chỉ xét khu CÓ định mức
            // ĐGTC của thành phẩm (15/12/2026) - không khu nào có thì đẩy lùi tại chỗ
            $from = $this->ceilStep($ready->getTimestamp());
            $have = $this->quotaRooms($r);
            $rooms = array_values(array_filter(
                array_unique(array_merge([(int) $r->resourceId], PackagingFlow::linkedSecondaryRooms($r->p_room))),
                fn ($id) => in_array($id, $have, true)
            )) ?: [(int) $r->resourceId];
            $roomId = (int) $r->resourceId;
            $newStart = null;
            foreach ($rooms as $cand) {
                $t = $this->freeFrom($cand, $from, (int) $total, (int) $r->id);
                if ($newStart === null || $t < $newStart) {
                    [$newStart, $roomId] = [$t, $cand];
                }
            }

            $ns = Carbon::createFromTimestamp($newStart, $this->tz);
            $ne = $ns->copy()->addSeconds($prod);
            $ncs = $ne->copy()->addSeconds($gap);
            $nce = $ncs->copy()->addSeconds($clean);

            $before = DB::table('stage_plan')->where('id', $r->id)->first();
            if ($before && (int) $before->submit === 1) {
                StagePlanHistory::record($before, $reason ?: 'ĐGTC Offline tự đẩy lùi theo ĐGSC');
            }
            DB::table('stage_plan')->where('id', $r->id)->update([
                'start' => $ns->format('Y-m-d H:i:s'),
                'end' => $ne->format('Y-m-d H:i:s'),
                'start_clearning' => $r->start_clearning ? $ncs->format('Y-m-d H:i:s') : null,
                'end_clearning' => $r->end_clearning ? $nce->format('Y-m-d H:i:s') : null,
                'resourceId' => $roomId,
                'secondary_pushed_at' => now(),
                'submit' => 0,
            ]);
            LeadConfirmation::reset($r->id);

            $warnings[] = "{$r->title}: ĐGTC tự đẩy lùi tới " . $ns->format('H:i d/m') . ' ở ' . $this->roomCode($roomId)
                . " (ĐGSC {$r->p_room_code} xong lúc " . $ready->format('H:i d/m') . ')'
                . (in_array($roomId, $have, true) ? '' : ', khu này CHƯA có định mức ĐGTC của thành phẩm')
                . ' - người sắp lịch ĐGTC xem lại.';
        }

        return $warnings;
    }

    /**
     * Giờ bắt đầu sớm nhất >= $from có đủ $seconds liền mạch trong khu (không chồng lịch khác, bỏ qua chính $selfId).
     * Giữ nguyên thời lượng, không xét ca / ngày nghỉ (dịch trễ như tịnh tuyến).
     */
    private function freeFrom(int $roomId, int $from, int $seconds, int $selfId): int
    {
        $busy = DB::table('stage_plan')
            ->where('resourceId', $roomId)->where('active', 1)->where('finished', 0)
            ->where('id', '!=', $selfId)->whereNotNull('start')
            ->whereRaw('GREATEST(`end`, COALESCE(end_clearning, `end`)) > ?', [Carbon::createFromTimestamp($from, $this->tz)->format('Y-m-d H:i:s')])
            ->selectRaw('start, GREATEST(`end`, COALESCE(end_clearning, `end`)) as stop')
            ->orderBy('start')
            ->get()
            ->map(fn ($b) => [Carbon::parse($b->start, $this->tz)->getTimestamp(), Carbon::parse($b->stop, $this->tz)->getTimestamp()])
            ->all();
        $held = app(RoomOccupancyService::class)->heldUntil([$roomId])[$roomId] ?? null;
        if ($held) {
            $busy[] = [$held[0]->getTimestamp(), max($held[1]->getTimestamp(), time())];
            usort($busy, fn ($a, $b) => $a[0] <=> $b[0]);
        }

        $t = $from;
        for ($i = 0; $i < 2000; $i++) {
            $hit = $this->firstOverlap($busy, $t, $t + $seconds);
            if (! $hit) {
                return $t;
            }
            $t = $this->ceilStep($hit[1]);
        }

        return $t;
    }
}
