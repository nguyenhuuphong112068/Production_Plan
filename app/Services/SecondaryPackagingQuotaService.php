<?php

namespace App\Services;

use App\Support\Stage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Định mức ĐGTC (stage_code 10) nhân bản từ định mức ĐGSC (stage_code 7) theo liên kết phòng
 * ĐGSC → ĐGTC (room_links, nút 🔗 ở Phòng Sản Xuất). Phương án 2 (user chốt 10/12/2026):
 * dòng ĐGTC là bản sao ĐỘC LẬP – sau khi tạo, sửa riêng, không tự đồng bộ theo ĐGSC.
 * Trang Định mức (user 14–15/12/2026): CHỈ phòng ĐGSC ONLINE ảnh hưởng ĐGTC – syncOnlineFromPrimary() tạo mới /
 * cập nhật ĐGTC theo mỗi lần thêm hoặc sửa định mức ĐGSC; phòng Offline không đụng tới ĐGTC.
 * cloneFromPrimary() chỉ còn dùng cho lệnh pms:clone-dgtc-quota (nạp dữ liệu ban đầu).
 *
 * - Chỉ tạo dòng chưa có (khoá intermediate_code + finished_product_code + room_id + stage_code 10,
 *   tính cả dòng đã vô hiệu) → chạy lại nhiều lần không sinh trùng, không ghi đè dòng đã sửa.
 * - Một khu ĐGTC nhận từ nhiều phòng ĐGSC (vd SP1-KV15 ← S63, S64, S65, S84) mà cùng một sản phẩm
 *   có định mức ở nhiều phòng nguồn: lấy dòng có thời gian sản xuất (m_time) DÀI NHẤT (an toàn khi sắp lịch).
 */
class SecondaryPackagingQuotaService
{
    public const PREPARED_BY = 'Auto-generate (ĐGSC→ĐGTC)';

    /**
     * @param  string|null  $department      Chỉ phân xưởng này (null = mọi phân xưởng)
     * @param  array|null   $sourceQuotaIds  Chỉ nhân bản từ các dòng quota ĐGSC này (null = mọi dòng đang hiệu lực)
     * @return array{links:int, sources:int, candidates:int, existing:int, conflicts:int, created:int, by_department:array, rows:Collection}
     */
    public function cloneFromPrimary(?string $department = null, ?array $sourceQuotaIds = null, bool $dryRun = false): array
    {
        $links = DB::table('room_links as l')
            ->join('room as s', 's.id', '=', 'l.source_room_id')
            ->join('room as t', 't.id', '=', 'l.target_room_id')
            ->where('l.active', 1)
            ->where('s.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('t.stage_code', Stage::SECONDARY_PACKAGING)
            ->where('t.active', 1)
            ->when($department, fn ($q) => $q->where('s.deparment_code', $department))
            ->get(['l.source_room_id', 'l.target_room_id', 's.code as source_code', 't.code as target_code', 't.deparment_code as target_department']);

        $stats = ['links' => $links->count(), 'sources' => 0, 'candidates' => 0, 'existing' => 0, 'conflicts' => 0, 'created' => 0, 'by_department' => [], 'rows' => collect()];
        if ($links->isEmpty()) {
            return $stats;
        }
        $targetsBySource = $links->groupBy('source_room_id');

        $sources = DB::table('quota')
            ->where('stage_code', Stage::PRIMARY_PACKAGING)
            ->where('active', 1)
            ->whereIn('room_id', $targetsBySource->keys()->all())
            ->when($sourceQuotaIds !== null, fn ($q) => $q->whereIn('id', $sourceQuotaIds ?: [0]))
            ->get();
        $stats['sources'] = $sources->count();

        // Gom ứng viên theo khoá đích; nhiều phòng nguồn cùng đổ về một khu → giữ dòng m_time dài nhất
        $candidates = [];
        $hits = [];
        foreach ($sources as $q) {
            foreach ($targetsBySource[$q->room_id] as $link) {
                $key = $q->intermediate_code . '|' . $q->finished_product_code . '|' . $link->target_room_id;
                $hits[$key] = ($hits[$key] ?? 0) + 1;
                if (! isset($candidates[$key]) || $this->minutes($q->m_time) > $this->minutes($candidates[$key]['quota']->m_time)) {
                    $candidates[$key] = ['quota' => $q, 'link' => $link];
                }
            }
        }
        $stats['candidates'] = count($candidates);
        $stats['conflicts'] = count(array_filter($hits, fn ($n) => $n > 1));

        // Dòng ĐGTC đã có (kể cả vô hiệu) – không tạo lại, không ghi đè
        $existing = DB::table('quota')
            ->where('stage_code', Stage::SECONDARY_PACKAGING)
            ->whereIn('room_id', $links->pluck('target_room_id')->unique()->all())
            ->get(['intermediate_code', 'finished_product_code', 'room_id', 'process_code']);
        $existingKeys = $existing->mapWithKeys(fn ($e) => [$e->intermediate_code . '|' . $e->finished_product_code . '|' . $e->room_id => true]);
        $usedCodes = DB::table('quota')
            ->whereIn('process_code', collect($candidates)->map(fn ($c) => $this->processCode($c['quota'], $c['link']->target_room_id))->values()->all() ?: [''])
            ->pluck('process_code')->flip();

        $now = now();
        $rows = [];
        foreach ($candidates as $key => $c) {
            $q = $c['quota'];
            $code = $this->processCode($q, $c['link']->target_room_id);
            if (isset($existingKeys[$key]) || isset($usedCodes[$code])) {
                $stats['existing']++;
                continue;
            }
            $rows[] = [
                'process_code' => $code,
                'intermediate_code' => $q->intermediate_code,
                'finished_product_code' => $q->finished_product_code,
                'room_id' => $c['link']->target_room_id,
                'p_time' => $q->p_time,
                'm_time' => $q->m_time,
                'C1_time' => $q->C1_time,
                'C2_time' => $q->C2_time,
                'campaign_index' => $q->campaign_index,
                'stage_code' => Stage::SECONDARY_PACKAGING,
                'weigh_index' => 1,
                'maxofbatch_campaign' => $q->maxofbatch_campaign,
                'note' => mb_substr('Nhân bản từ ĐGSC ' . $c['link']->source_code . ' (quota #' . $q->id . ')', 0, 255),
                'deparment_code' => $c['link']->target_department ?: $q->deparment_code,
                'tank' => $q->tank,
                'is_surplus_recovery' => $q->is_surplus_recovery,
                'keep_dry' => $q->keep_dry,
                'active' => 1,
                'prepared_by' => self::PREPARED_BY,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $dep = $rows[array_key_last($rows)]['deparment_code'];
            $stats['by_department'][$dep] = ($stats['by_department'][$dep] ?? 0) + 1;
        }

        $stats['created'] = count($rows);
        $stats['rows'] = collect($rows);
        if (! $dryRun && $rows) {
            DB::transaction(function () use ($rows) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('quota')->insert($chunk);
                }
            });
        }

        return $stats;
    }

    /** Cột định mức ĐGTC chép theo ĐGSC Online (ghi chú, phân xưởng, trạng thái hiệu lực giữ riêng) */
    public const SYNC_FIELDS = ['p_time', 'm_time', 'C1_time', 'C2_time', 'maxofbatch_campaign', 'campaign_index', 'keep_dry'];

    /** Tách các dòng quota thành [Online, còn lại]: Online = ĐGSC ở phòng khai Online (room.secondary_online = 1) */
    public function splitOnline(array $quotaIds): array
    {
        $online = DB::table('quota as q')
            ->join('room as r', 'r.id', '=', 'q.room_id')
            ->whereIn('q.id', $quotaIds ?: [0])
            ->where('q.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('r.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('r.secondary_online', 1)
            ->pluck('q.id')->map(fn ($id) => (int) $id)->all();

        return [$online, array_values(array_diff(array_map('intval', $quotaIds), $online))];
    }

    /**
     * ĐGSC ở phòng ONLINE (user 14/12/2026): thêm mới / sửa định mức ĐGSC thì định mức ĐGTC ở các khu liên kết
     * (room_links) được tạo mới (nếu chưa có) hoặc cập nhật theo y hệt các cột SYNC_FIELDS. Lý do: Online thì ĐGTC
     * chạy cùng giờ ĐGSC nên định mức phải đi cùng. Phòng Offline bị lọc bỏ (không ảnh hưởng ĐGTC).
     * Một khu ĐGTC nhận từ nhiều phòng ĐGSC: chỉ phòng Online cập nhật; nhiều phòng Online cùng sản phẩm → lần sửa sau cùng thắng.
     *
     * @param  array|null  $fields  Chỉ đồng bộ các cột này (sửa nhanh một ô); null = mọi cột SYNC_FIELDS
     * @return array{created:int, updated:int}
     */
    public function syncOnlineFromPrimary(array $sourceQuotaIds, string $preparedBy, ?array $fields = null): array
    {
        $stats = ['created' => 0, 'updated' => 0];
        [$onlineIds] = $this->splitOnline($sourceQuotaIds);
        if (! $onlineIds) {
            return $stats;
        }
        $fields = $fields === null ? self::SYNC_FIELDS : array_values(array_intersect(self::SYNC_FIELDS, $fields));
        if (! $fields) {
            return $stats;
        }

        // Chỉ ĐGSC đang hiệu lực (cùng điều kiện khoá dòng ĐGTC ở onlineFedMap)
        $sources = DB::table('quota')->whereIn('id', $onlineIds)->where('active', 1)->get();
        $now = now();

        DB::transaction(function () use ($sources, $fields, $preparedBy, $now, &$stats) {
            foreach ($sources as $q) {
                $targets = DB::table('room_links as l')
                    ->join('room as t', 't.id', '=', 'l.target_room_id')
                    ->where('l.source_room_id', $q->room_id)
                    ->where('l.active', 1)
                    ->where('t.stage_code', Stage::SECONDARY_PACKAGING)
                    ->where('t.active', 1)
                    ->get(['t.id', 't.deparment_code']);

                foreach ($targets as $t) {
                    $rows = DB::table('quota')
                        ->where('stage_code', Stage::SECONDARY_PACKAGING)
                        ->where('intermediate_code', $q->intermediate_code)
                        ->where('finished_product_code', $q->finished_product_code)
                        ->where('room_id', $t->id)
                        ->get();

                    if ($rows->isEmpty()) {
                        $code = $this->processCode($q, (int) $t->id);
                        if (DB::table('quota')->where('process_code', $code)->exists()) {
                            continue; // mã trùng ở công đoạn khác – không ghi đè
                        }
                        DB::table('quota')->insert([
                            'process_code' => $code,
                            'intermediate_code' => $q->intermediate_code,
                            'finished_product_code' => $q->finished_product_code,
                            'room_id' => $t->id,
                            'p_time' => $q->p_time,
                            'm_time' => $q->m_time,
                            'C1_time' => $q->C1_time,
                            'C2_time' => $q->C2_time,
                            'campaign_index' => $q->campaign_index,
                            'stage_code' => Stage::SECONDARY_PACKAGING,
                            'weigh_index' => 1,
                            'maxofbatch_campaign' => $q->maxofbatch_campaign,
                            'note' => mb_substr('Theo ĐGSC Online quota #' . $q->id, 0, 255),
                            'deparment_code' => $t->deparment_code ?: $q->deparment_code,
                            'tank' => $q->tank,
                            'is_surplus_recovery' => $q->is_surplus_recovery,
                            'keep_dry' => $q->keep_dry,
                            'active' => 1,
                            'prepared_by' => $preparedBy,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $stats['created']++;
                        continue;
                    }

                    foreach ($rows as $row) {
                        $changes = [];
                        foreach ($fields as $f) {
                            if ((string) $row->{$f} !== (string) $q->{$f}) {
                                $changes[$f] = $q->{$f};
                            }
                        }
                        if (! $changes) {
                            continue;
                        }
                        $this->logHistory($row, $preparedBy);
                        DB::table('quota')->where('id', $row->id)->update($changes + [
                            'prepared_by' => $preparedBy,
                            'updated_at' => $now,
                        ]);
                        $stats['updated']++;
                    }
                }
            }
        });

        return $stats;
    }

    /**
     * Định mức ĐGTC "theo ĐGSC Online" (khoá ở trang Định mức, user 15/12/2026): khu ĐGTC liên kết với phòng ĐGSC Online
     * và phòng đó có định mức ĐGSC đang hiệu lực cho cùng BTP + TP. Khu nhận cả phòng Online lẫn Offline (SP2-KV15/16)
     * vẫn tính là theo Online.
     *
     * @return array<string, string>  khoá "BTP|TP|khu_id" → mã các phòng ĐGSC Online nguồn (vd "S48A, S48B")
     */
    public function onlineFedMap(?string $department = null, ?string $intermediateCode = null, ?string $finishedCode = null, ?int $roomId = null): array
    {
        return DB::table('quota as p')
            ->join('room as s', function ($j) {
                $j->on('s.id', '=', 'p.room_id')
                    ->where('s.stage_code', Stage::PRIMARY_PACKAGING)
                    ->where('s.secondary_online', 1);
            })
            ->join('room_links as l', function ($j) {
                $j->on('l.source_room_id', '=', 's.id')->where('l.active', 1);
            })
            ->join('room as t', function ($j) {
                $j->on('t.id', '=', 'l.target_room_id')
                    ->where('t.stage_code', Stage::SECONDARY_PACKAGING)
                    ->where('t.active', 1);
            })
            ->where('p.stage_code', Stage::PRIMARY_PACKAGING)
            ->where('p.active', 1)
            ->when($department, fn ($q) => $q->where('t.deparment_code', $department))
            ->when($intermediateCode !== null, fn ($q) => $q->where('p.intermediate_code', $intermediateCode))
            ->when($finishedCode !== null, fn ($q) => $q->where('p.finished_product_code', $finishedCode))
            ->when($roomId !== null, fn ($q) => $q->where('t.id', $roomId))
            ->groupBy('p.intermediate_code', 'p.finished_product_code', 't.id')
            ->get([
                'p.intermediate_code', 'p.finished_product_code', 't.id as target_room_id',
                DB::raw("GROUP_CONCAT(DISTINCT s.code ORDER BY s.code SEPARATOR ', ') as sources"),
            ])
            ->mapWithKeys(fn ($r) => [$r->intermediate_code . '|' . $r->finished_product_code . '|' . $r->target_room_id => $r->sources])
            ->all();
    }

    /** Dòng quota (id) là ĐGTC theo ĐGSC Online → trả mã phòng ĐGSC nguồn, ngược lại null */
    public function onlineSourceOf($quotaId): ?string
    {
        $q = DB::table('quota')->where('id', $quotaId)->first(['stage_code', 'intermediate_code', 'finished_product_code', 'room_id']);
        if (! $q || (int) $q->stage_code !== Stage::SECONDARY_PACKAGING) {
            return null;
        }
        $map = $this->onlineFedMap(null, (string) $q->intermediate_code, (string) $q->finished_product_code, (int) $q->room_id);

        return $map ? reset($map) : null;
    }

    /** Ghi bản cũ của dòng quota vào quota_history (nút Lịch sử ở trang Định mức) */
    public function logHistory(object $quota, string $preparedBy): void
    {
        DB::table('quota_history')->insert([
            'quota_id' => $quota->id,
            'process_code' => $quota->process_code . '_' . time() . '_' . rand(100, 999),
            'intermediate_code' => $quota->intermediate_code ?? '',
            'finished_product_code' => $quota->finished_product_code ?? '',
            'room_id' => $quota->room_id ?? 0,
            'p_time' => $quota->p_time ?? '0',
            'm_time' => $quota->m_time ?? '0',
            'C1_time' => $quota->C1_time ?? '0',
            'C2_time' => $quota->C2_time ?? '0',
            'stage_code' => $quota->stage_code ?? 0,
            'maxofbatch_campaign' => $quota->maxofbatch_campaign ?? 0,
            'note' => $quota->note ?? '',
            'deparment_code' => $quota->deparment_code ?? '',
            'active' => $quota->active ?? 1,
            'prepared_by' => $preparedBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** process_code cùng quy tắc màn hình Định mức: BTP_TP_phòng */
    private function processCode(object $q, int $roomId): string
    {
        return $q->intermediate_code . '_' . $q->finished_product_code . '_' . $roomId;
    }

    /** "HH:MM" (hoặc số giờ thập phân) → phút */
    private function minutes($t): float
    {
        $t = trim((string) $t);
        if (preg_match('/^(\d+):(\d{1,2})/', $t, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        return is_numeric($t) ? (float) $t * 60 : 0;
    }
}
