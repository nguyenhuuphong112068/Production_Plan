<?php

namespace App\Support;

/**
 * Phân loại sản phẩm của Danh mục BTP (intermediate_category.product_group, 10/12/2026).
 * Một BTP thuộc được nhiều nhóm: cột lưu mã nhóm tăng dần, ngăn bởi dấu phẩy (vd '2,5'); NULL = chưa phân loại.
 */
class ProductGroup
{
    public const GROUPS = [
        1 => 'PDE ≤ 1',
        2 => 'Kháng sinh',
        3 => '1 < PDE ≤ 10',
        4 => 'Normal',
        5 => 'Oncology + Hormone',
    ];

    /** '2,5' -> [2, 5] (bỏ mã không hợp lệ) */
    public static function parse($value): array
    {
        $ids = array_map('intval', preg_split('/\s*,\s*/', (string) $value, -1, PREG_SPLIT_NO_EMPTY));
        $ids = array_values(array_unique(array_filter($ids, fn ($id) => isset(self::GROUPS[$id]))));
        sort($ids);
        return $ids;
    }

    /** Giá trị từ form (mảng hoặc chuỗi) -> chuỗi lưu CSDL '2,5', hoặc null nếu không chọn nhóm nào */
    public static function toStorage($input): ?string
    {
        $ids = self::parse(is_array($input) ? implode(',', $input) : $input);
        return $ids ? implode(',', $ids) : null;
    }

    /** "Nhóm 2: Kháng sinh" cho một mã nhóm, hoặc '' */
    public static function label($group): string
    {
        $g = (int) $group;
        return isset(self::GROUPS[$g]) ? 'Nhóm ' . $g . ': ' . self::GROUPS[$g] : '';
    }

    /** Nhãn của mọi nhóm trong giá trị đã lưu, vd ['Nhóm 2: Kháng sinh', 'Nhóm 5: Oncology + Hormone'] */
    public static function labels($value): array
    {
        return array_map([self::class, 'label'], self::parse($value));
    }
}
