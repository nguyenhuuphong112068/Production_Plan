<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Tách công đoạn thành nhiều lần/phần có định mức riêng.
 *
 * 08/12/2026 Cân NL nhiều lần; cùng ngày mở rộng cho Pha Chế (PC1, PC2) và Trộn Hoàn Tất (THT1, THT2).
 *
 * Danh mục BTP: ô tick "Cân 2 lần" / "PC 2 lần" / "THT 2 lần" + tỷ lệ khối lượng a:b ở ô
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

    /** Số phần theo giá trị ô tỷ lệ ("0" = không có, "1" = 1 phần, "2" = 2 phần, "1:1" = 2 phần) */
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
