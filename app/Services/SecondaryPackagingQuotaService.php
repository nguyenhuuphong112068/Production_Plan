<?php

namespace App\Services;

use App\Support\Stage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Định mức ĐGTC (stage_code 10) nhân bản từ định mức ĐGSC (stage_code 7) theo liên kết phòng
 * ĐGSC → ĐGTC (room_links, nút 🔗 ở Phòng Sản Xuất). Phương án 2 (user chốt 10/12/2026):
 * dòng ĐGTC là bản sao ĐỘC LẬP – sau khi tạo, sửa riêng, không tự đồng bộ theo ĐGSC.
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
