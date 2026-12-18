<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Tách công đoạn thành nhiều lần/phần có định mức riêng.
 *
 * 08/12/2026 Cân NL nhiều lần; cùng ngày mở rộng cho Pha Chế (PC1, PC2) và Trộn Hoàn Tất (THT1, THT2).
 *
 * Danh mục BTP: ô tick "Cân nhiều lần" / "PC nhiều lần" / "THT nhiều lần" (2 – MAX_PARTS lần, 11/12/2026; trước đó chỉ 2 lần).
 * Song song: tỷ lệ khối lượng a:b(:c...) ở ô; Nối tiếp (PC / THT): SỐ LẦN ("3"), mỗi lần 100% cỡ lô (yieldShare). Ô
 * intermediate_category.weight_1 / prepering / blending, tên từng phần ở weight_1_names /
 * prepering_names / blending_names ("A|B"). Gửi kế hoạch tạo mỗi phần 1 dòng stage_plan
 * (code "<lô>_<CĐ>_<phần>", weigh_index = phần, weigh_name = tên), khối lượng lý thuyết chia theo tỷ lệ.
 * (Cột tên weigh_index / weigh_name giữ từ bản Cân NL, nay dùng chung cho mọi công đoạn tách.)
 *
 * Cách nối công đoạn (user chốt 08/12/2026, đổi 10/12/2026):
 *  - SONG SONG: mọi phần cùng chờ công đoạn trước (predecessor_code = lần cuối của công đoạn trước) và cùng nối
 *    (nextcessor_code) vào phần ĐẦU của công đoạn sau; công đoạn sau chờ XONG TẤT CẢ các phần.
 *  - NỐI TIẾP: phần 1 → phần 2 → ... → công đoạn sau (predecessor của phần k là phần k-1).
 *  - Cân NL (1) luôn song song (lịch cân xếp riêng; từ 10/12/2026 lần k xếp CÙNG PHÒNG với lần k-1 thì liên tục,
 *    khác phòng thì chạy song song). PC (3) và THT (4) theo ô "Song song / Nối tiếp" của danh mục BTP
 *    (intermediate_category.prepering_parallel / blending_parallel, mặc định 1 = song song).
 *  - Khi chạy, "nhóm song song" nhận theo LIÊN KẾT chứ không theo công đoạn: các phần cùng lô, cùng công đoạn,
 *    cùng nextcessor_code (xem siblingQuery()). Phần nối tiếp có nextcessor khác nhau nên mỗi phần một nhóm.
 *
 * Mỗi phần có định mức riêng: quota.weigh_index = phần; process_code của phần ≥ 2 thêm hậu tố
 * "_L<phần>" (vd "<BTP>_NA_<phòng>_L2") để không trùng định mức phần 1.
 */
class WeighSplit
{
    /** Công đoạn được tách: stage_code => [cột tỷ lệ, cột tên, tên mặc định] */
    public const STAGES = [
        1 => ['ratio' => 'weight_1', 'names' => 'weight_1_names', 'prefix' => 'Cân NL PC', 'label' => 'Cân', 'mode' => null],
        3 => ['ratio' => 'prepering', 'names' => 'prepering_names', 'prefix' => 'PC', 'label' => 'PC', 'mode' => 'prepering_parallel'],
        4 => ['ratio' => 'blending', 'names' => 'blending_names', 'prefix' => 'THT', 'label' => 'THT', 'mode' => 'blending_parallel'],
    ];

    /** Danh mục BTP chưa khai chế độ (cột null / thiếu): song song (user 10/12/2026) */
    public const DEFAULT_PARALLEL = true;

    /** Số lần tối đa của một công đoạn tách (11/12/2026: THT 3 lần TĐN → cán ép → THT; trang định mức nhân dòng tới 6) */
    public const MAX_PARTS = 5;

    /**
     * Công đoạn dùng chung phòng cho các lần tách (user 11/12/2026: THT2 cán ép chạy ở S1 – phòng Pha Chế): định mức của
     * lần tách PC / THT chọn được phòng của cả Pha Chế lẫn Trộn Hoàn Tất. Phòng giữ công đoạn gốc (room.stage_code).
     */
    public const SHARED_ROOM_STAGES = [3, 4];

    /** stage_code các phòng định mức của công đoạn $stageCode được chọn khi là lần tách */
    public static function roomStages($stageCode): array
    {
        $stageCode = (int) $stageCode;

        return in_array($stageCode, self::SHARED_ROOM_STAGES, true) ? self::SHARED_ROOM_STAGES : [$stageCode];
    }

    /**
     * Hậu tố process_code khi định mức đặt ở phòng của công đoạn khác (vd THT2 ở phòng PC S1): "_S<CĐ định mức>" để không
     * trùng mã với định mức của chính công đoạn phòng đó (PC1 ở S1 = "<BTP>_NA_<S1>", THT1 ở S1 = "<BTP>_NA_<S1>_S4").
     * Gantt tra định mức theo mã + stage_code nên thử cả 2 dạng (quotaCodesFor trong FullCalender.jsx).
     */
    public static function crossRoomSuffix($stageCode, $roomStage): string
    {
        // Chỉ PC ⇄ THT dùng chung phòng mới cần hậu tố. Cân NL khác (2) vốn đặt ở phòng cân (room.stage_code = 1) và có
        // dạng mã riêng "_2" — từng bị gắn nhầm "_S2" (12–18/12/2026) nên Gantt báo Thiếu Định Mức khi kéo lô.
        if ($roomStage === null || ! in_array((int) $stageCode, self::SHARED_ROOM_STAGES, true)) {
            return '';
        }

        return (int) $roomStage !== (int) $stageCode ? '_S' . (int) $stageCode : '';
    }

    /**
     * Khối lượng lý thuyết của lần tách: SONG SONG chia lô theo tỷ lệ (3:1 → 75% / 25%); NỐI TIẾP cả lô đi qua từng lần nên
     * mỗi lần 100% cỡ lô (user 11/12/2026). Trả về [phần, tổng] để nhân với cỡ lô.
     */
    public static function yieldShare(bool $parallel, float $ratioPart, float $totalRatio): array
    {
        return $parallel ? [$ratioPart, $totalRatio] : [1.0, 1.0];
    }

    /**
     * Các phần của công đoạn $stageCode (dòng $category của intermediate_category, hoặc object / mảng có cột
     * <cột>_parallel) chạy song song không. Cân NL (cột mode null) luôn song song.
     */
    public static function isParallel($category, $stageCode): bool
    {
        $col = self::STAGES[(int) $stageCode]['mode'] ?? null;
        if ($col === null) {
            return true;
        }
        $value = is_array($category) ? ($category[$col] ?? null) : ($category->{$col} ?? null);

        return $value === null || $value === '' ? self::DEFAULT_PARALLEL : (bool) (int) $value;
    }

    /**
     * Các phần CÙNG NHÓM SONG SONG với dòng $row (cần plan_master_id, stage_code, nextcessor_code): cùng lô, cùng công
     * đoạn tách, cùng nextcessor_code, còn hiệu lực. Dòng không thuộc công đoạn tách / thiếu nextcessor → null.
     * Nối tiếp (THT1 → THT2): mỗi phần có nextcessor khác nhau nên nhóm chỉ có chính nó.
     */
    public static function siblingQuery(object $row)
    {
        if (! self::isSplitStage($row->stage_code ?? 0) || empty($row->nextcessor_code) || empty($row->plan_master_id)) {
            return null;
        }

        return DB::table('stage_plan')
            ->where('plan_master_id', $row->plan_master_id)
            ->where('stage_code', (int) $row->stage_code)
            ->where('nextcessor_code', $row->nextcessor_code)
            ->where('active', 1);
    }

    /**
     * Nối lại các phần của công đoạn tách $stageCode của 1 lô theo chế độ mới (đổi ô Song song / Nối tiếp ở danh mục BTP).
     * Chỉ đổi liên kết BÊN TRONG nhóm phần: phần 1 giữ predecessor (lần cuối công đoạn trước), phần cuối giữ nextcessor
     * (phần đầu công đoạn sau); công đoạn trước / sau không đổi. Lô đã có phần nhận phòng / hoàn thành giữ nguyên.
     * Trả về số dòng đã đổi.
     */
    public static function relinkLot(int $planMasterId, int $stageCode, bool $parallel): int
    {
        $parts = DB::table('stage_plan')
            ->where('plan_master_id', $planMasterId)
            ->where('stage_code', $stageCode)
            ->where('active', 1)
            ->orderBy('weigh_index')
            ->get(['id', 'code', 'predecessor_code', 'nextcessor_code', 'finished', 'actual_start'])
            ->values();
        if ($parts->count() < 2 || $parts->contains(fn ($p) => $p->finished || $p->actual_start)) {
            return 0;
        }
        $outerPred = $parts->first()->predecessor_code;
        $outerNext = $parts->last()->nextcessor_code;
        $last = $parts->count() - 1;
        $changed = 0;
        foreach ($parts as $i => $p) {
            $pred = ($parallel || $i === 0) ? $outerPred : $parts[$i - 1]->code;
            $next = ($parallel || $i === $last) ? $outerNext : $parts[$i + 1]->code;
            if ($pred !== $p->predecessor_code || $next !== $p->nextcessor_code) {
                $changed += DB::table('stage_plan')->where('id', $p->id)
                    ->update(['predecessor_code' => $pred, 'nextcessor_code' => $next]);
            }
        }

        return $changed;
    }

    /** relinkLot() cho mọi lô đã Gửi (kế hoạch chính thức) của BTP $intermediateCode. Trả về số dòng đã đổi. */
    public static function relinkCategory(?string $intermediateCode, int $stageCode, bool $parallel): int
    {
        if (! $intermediateCode || ! self::isSplitStage($stageCode)) {
            return 0;
        }
        $lots = DB::table('stage_plan as sp')
            ->join('plan_master as pm', 'sp.plan_master_id', '=', 'pm.id')
            ->join('plan_list as pl', 'pm.plan_list_id', '=', 'pl.id')
            ->join('finished_product_category as fpc', 'pm.product_caterogy_id', '=', 'fpc.id')
            ->where('pl.type', 1)
            ->where('fpc.intermediate_code', $intermediateCode)
            ->where('sp.stage_code', $stageCode)
            ->where('sp.weigh_index', '>', 1)
            ->where('sp.active', 1)
            ->distinct()
            ->pluck('sp.plan_master_id');

        return $lots->sum(fn ($pm) => self::relinkLot((int) $pm, $stageCode, $parallel));
    }

    public static function isSplitStage($stageCode): bool
    {
        return isset(self::STAGES[(int) $stageCode]);
    }

    /**
     * Công đoạn tách chỉ xác nhận hoàn thành ở PHẦN CHÍNH (user 11/12/2026): PC, THT. Phần chính nhận 100% cỡ lô; các phần
     * còn lại (sự kiện con) không có ở trang Xác nhận hoàn thành, tự hoàn thành lúc Trả phòng. Cân NL vẫn xác nhận từng lần.
     */
    public const MAIN_PART_STAGES = [3, 4];

    /** Khối lượng lý thuyết của dòng (stage_plan.Theoretical_yields; WipCoverageService đặt tên theoretical_yields) */
    public static function theory(object $row): float
    {
        return (float) ($row->Theoretical_yields ?? $row->theoretical_yields ?? 0);
    }

    /**
     * Phần chính trong các phần cùng lô + công đoạn: khối lượng lý thuyết lớn nhất; bằng nhau (nối tiếp mỗi lần 100%,
     * song song 1:1) lấy phần SAU CÙNG (weigh_index lớn nhất) – với nối tiếp đó là lần ra bán thành phẩm của công đoạn.
     */
    public static function mainOf(iterable $parts): ?object
    {
        $best = null;
        foreach ($parts as $p) {
            if ($best === null) {
                $best = $p;
                continue;
            }
            $diff = self::theory($p) - self::theory($best);
            if ($diff > 1e-6 || (abs($diff) <= 1e-6 && (int) ($p->weigh_index ?? 1) > (int) ($best->weigh_index ?? 1))) {
                $best = $p;
            }
        }

        return $best;
    }

    /**
     * Khối lượng 100% cỡ lô của công đoạn tách: SONG SONG (mọi phần cùng nextcessor_code) = tổng các phần; NỐI TIẾP = khối
     * lượng của phần chính (mỗi lần đã là 100%).
     */
    public static function fullTheory(iterable $parts, ?object $main = null): float
    {
        $parts = collect($parts);
        $main ??= self::mainOf($parts);
        if ($parts->pluck('nextcessor_code')->unique()->count() <= 1) {
            return (float) $parts->sum(fn ($p) => self::theory($p));
        }

        return $main ? self::theory($main) : 0.0;
    }

    /**
     * Phần chính của các lô có công đoạn $stageCode (PC / THT) tách từ 2 phần trở lên.
     *
     * @return array<int, array{main: object, parts: \Illuminate\Support\Collection, full: float}> plan_master_id => …
     */
    public static function mainParts(array $planMasterIds, int $stageCode): array
    {
        $planMasterIds = array_values(array_unique(array_filter(array_map('intval', $planMasterIds))));
        if (! $planMasterIds || ! in_array($stageCode, self::MAIN_PART_STAGES, true)) {
            return [];
        }
        $rows = DB::table('stage_plan')
            ->whereIn('plan_master_id', $planMasterIds)
            ->where('stage_code', $stageCode)
            ->where('active', 1)
            ->orderBy('weigh_index')
            ->get(['id', 'plan_master_id', 'stage_code', 'weigh_index', 'weigh_name', 'Theoretical_yields', 'nextcessor_code',
                'finished', 'actual_start', 'actual_end_clearning']);
        $out = [];
        foreach ($rows->groupBy('plan_master_id') as $pm => $parts) {
            if ($parts->count() < 2) {
                continue;
            }
            $main = self::mainOf($parts);
            $out[(int) $pm] = ['main' => $main, 'parts' => $parts->values(), 'full' => self::fullTheory($parts, $main)];
        }

        return $out;
    }

    /** mainParts() của lô chứa dòng $row (cần plan_master_id, stage_code); null nếu công đoạn không tách */
    public static function mainPartOf(object $row): ?array
    {
        return self::mainParts([(int) ($row->plan_master_id ?? 0)], (int) ($row->stage_code ?? 0))[(int) ($row->plan_master_id ?? 0)] ?? null;
    }

    /** Dòng $row là sự kiện con (phần không phải phần chính) của PC / THT nhiều lần */
    public static function isSubPart(object $row): bool
    {
        $info = self::mainPartOf($row);

        return $info !== null && (int) $info['main']->id !== (int) $row->id;
    }

    /** Cột stage_plan cần cho subPartFinishColumns() */
    public const SUB_FINISH_COLS = ['id', 'finished', 'actual_start', 'actual_end', 'actual_start_clearning', 'start_clearning', 'end_clearning'];

    /**
     * Cột ghi khi sự kiện con tự hoàn thành lúc Trả phòng $releasedAt (không có bước xác nhận): kết thúc sản xuất ước = giờ trả
     * phòng − thời gian vệ sinh lý thuyết của dòng (không sớm hơn lúc nhận phòng), vệ sinh từ đó tới giờ trả phòng; mốc đã có
     * giữ nguyên. Không ghi sản lượng (sản lượng 100% cỡ lô ghi ở phần chính). Khóa = cột, chỉ gồm cột thực sự đổi.
     */
    public static function subPartFinishColumns(object $row, \Carbon\Carbon $releasedAt, ?string $by): array
    {
        $cleanMinutes = ($row->start_clearning && $row->end_clearning)
            ? max(0, (int) round(\Carbon\Carbon::parse($row->start_clearning)->diffInMinutes(\Carbon\Carbon::parse($row->end_clearning), false)))
            : 0;
        $cleanFrom = $releasedAt->copy()->subMinutes($cleanMinutes);
        $cols = ['actual_end_clearning' => $releasedAt->copy()];
        $end = $row->actual_end ? \Carbon\Carbon::parse($row->actual_end) : null;
        if (! $end) {
            $end = $cleanFrom->copy();
            if ($row->actual_start && $end->lt(\Carbon\Carbon::parse($row->actual_start))) {
                $end = \Carbon\Carbon::parse($row->actual_start);
            }
            $cols['actual_end'] = $end;
        }
        if (! $row->actual_start_clearning) {
            $cols['actual_start_clearning'] = $cleanFrom->lt($end) ? $end->copy() : $cleanFrom;
        }
        if (! (int) $row->finished) {
            $cols += ['finished' => 1, 'finished_date' => now(), 'finished_by' => $by];
        }

        return $cols;
    }

    /** stage_code theo tên cột của danh mục BTP (weight_1 / prepering / blending), null nếu không tách được */
    public static function stageOfColumn(string $column): ?int
    {
        foreach (self::STAGES as $stage => $cfg) {
            if ($cfg['ratio'] === $column) {
                return $stage;
            }
        }

        return null;
    }

    /** Số phần theo giá trị ô tỷ lệ ("0" = không có, "1" = 1 phần, "3" = 3 phần (nối tiếp), "1:1" = 2 phần) */
    public static function count($value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return 0;
        }
        if (str_contains($value, ':')) {
            return count(array_filter(explode(':', $value), fn ($x) => $x !== ''));
        }

        return max(0, (int) $value);
    }

    public static function defaultName(int $index, int $stageCode = 1): string
    {
        return (self::STAGES[$stageCode]['prefix'] ?? 'Phần ') . $index;
    }

    /** Tên phần thứ $index (1-based) từ cột tên ("A|B") của công đoạn */
    public static function name(?string $names, int $index, int $stageCode = 1): string
    {
        $parts = $names ? explode('|', $names) : [];
        $name = trim($parts[$index - 1] ?? '');

        return $name !== '' ? $name : self::defaultName($index, $stageCode);
    }

    /** Hậu tố process_code của định mức phần (phần 1 không có hậu tố) */
    public static function quotaSuffix($weighIndex): string
    {
        $weighIndex = (int) ($weighIndex ?: 1);

        return $weighIndex > 1 ? '_L' . $weighIndex : '';
    }

    /** weigh_index dùng để tra định mức: công đoạn tách (1, 3, 4) theo phần, công đoạn khác luôn 1 */
    public static function quotaIndex($stageCode, $weighIndex): int
    {
        return self::isSplitStage($stageCode) ? max(1, (int) ($weighIndex ?: 1)) : 1;
    }
}
