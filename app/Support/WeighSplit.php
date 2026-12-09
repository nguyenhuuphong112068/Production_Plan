<?php

namespace App\Support;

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
 * Cách nối công đoạn (user chốt 08/12/2026):
 *  - Cân NL (1) và PC (3) là phần SONG SONG: mọi phần đều nối (nextcessor_code) vào phần ĐẦU của công
 *    đoạn sau; công đoạn sau chờ XONG TẤT CẢ các phần (lõi lấy giờ kết thúc muộn nhất của cả nhóm,
 *    xem predecessorGroupStages()).
 *  - THT (4) là phần NỐI TIẾP: THT1 → THT2 → ... → công đoạn sau (predecessor của THT2 là THT1).
 *
 * Mỗi phần có định mức riêng: quota.weigh_index = phần; process_code của phần ≥ 2 thêm hậu tố
 * "_L<phần>" (vd "<BTP>_NA_<phòng>_L2") để không trùng định mức phần 1.
 */
class WeighSplit
{
    /** Công đoạn được tách: stage_code => [cột tỷ lệ, cột tên, tên mặc định] */
    public const STAGES = [
        1 => ['ratio' => 'weight_1', 'names' => 'weight_1_names', 'prefix' => 'Cân NL PC', 'label' => 'Cân'],
        3 => ['ratio' => 'prepering', 'names' => 'prepering_names', 'prefix' => 'PC', 'label' => 'PC'],
        4 => ['ratio' => 'blending', 'names' => 'blending_names', 'prefix' => 'THT', 'label' => 'THT'],
    ];

    /** Công đoạn tách song song (công đoạn sau chờ xong mọi phần) */
    public const PARALLEL = [1, 3];

    /** Công đoạn tách nối tiếp (phần k chờ phần k-1) */
    public const SEQUENTIAL = [4];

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
