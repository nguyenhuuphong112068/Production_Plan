<?php

namespace App\Support;

/**
 * Danh sách nhóm phân loại (PDE / Kháng sinh / Normal / Oncology + Hormone).
 * 10/12/2026 khai báo tay ở Danh mục BTP (intermediate_category.product_group - cột này nay bỏ, không đọc / ghi).
 * Từ 17/12/2026 khai báo theo mã API ở Danh Mục › API (api_material.product_group); BTP / TP tự tính bằng
 * ApiProductGroup theo API trong công thức (combine). Một mã thuộc được nhiều nhóm: lưu mã nhóm tăng dần,
 * ngăn bởi dấu phẩy (vd '2,5'); NULL = chưa phân loại.
 */
class ProductGroup
{
    /** Nhóm "Normal": bị bỏ khi sản phẩm còn API thuộc nhóm khác */
    public const NORMAL = 4;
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

    /**
     * Nhóm không được khai báo cùng nhau cho 1 mã API (user 17/12/2026): N4 Normal, N5 Oncology + Hormone đứng một
     * mình; 1 mã khai báo được 2 nhóm N1 + N2 hoặc N2 + N3; N1 + N3 không (PDE ≤ 1 và 1 < PDE ≤ 10 mâu thuẫn).
     * Bộ hợp lệ: 1 · 2 · 3 · 4 · 5 · 1,2 · 2,3. (Phân loại SẢN PHẨM vẫn bỏ N3 khi có N1 / N2 - xem combine.)
     */
    public const CONFLICTS = [
        1 => [3, 4, 5],
        2 => [4, 5],
        3 => [1, 4, 5],
        4 => [1, 2, 3, 5],
        5 => [1, 2, 3, 4],
    ];

    /** Nhóm 1 < PDE ≤ 10: bị bỏ ở phân loại sản phẩm khi sản phẩm có N1 (PDE ≤ 1) hoặc N2 (Kháng sinh) */
    public const PDE_10 = 3;
    public const OVERRIDE_PDE_10 = [1, 2];

    /**
     * Kiểm tra bộ nhóm khai báo cho 1 mã API theo CONFLICTS.
     *
     * @return string|null thông báo lỗi, null nếu hợp lệ
     */
    public static function validateSelection($input): ?string
    {
        $ids = self::parse(is_array($input) ? implode(',', $input) : $input);
        foreach ($ids as $id) {
            $clash = array_values(array_intersect($ids, self::CONFLICTS[$id] ?? []));
            if ($clash) {
                return 'Không khai báo cùng lúc ' . self::label($id) . ' và ' . self::label($clash[0])
                    . '. Chỉ được chọn: N1, N2, N3, N4, N5, N1 + N2 hoặc N2 + N3.';
            }
        }

        return null;
    }

    /**
     * Nhóm của sản phẩm từ nhóm của các API:
     *  - hợp mọi nhóm, bỏ Normal khi đã có nhóm khác (user 17/12/2026): N3 + N4 -> N3; N2 + N5 -> N2, N5;
     *  - bỏ N3 (1 < PDE ≤ 10) khi có N1 (PDE ≤ 1) hoặc N2 (Kháng sinh) (user 17/12/2026): N2 + N3 -> N2; N1 + N3 -> N1.
     * Chỉ là Normal khi mọi API đều Normal.
     *
     * @param  array  $groupLists  mỗi phần tử là mảng mã nhóm hoặc chuỗi '2,5' của 1 API
     */
    public static function combine(array $groupLists): array
    {
        $ids = [];
        foreach ($groupLists as $list) {
            foreach (is_array($list) ? $list : self::parse($list) as $id) {
                $ids[(int) $id] = true;
            }
        }
        if (count($ids) > 1) {
            unset($ids[self::NORMAL]);
        }
        if (array_intersect_key($ids, array_flip(self::OVERRIDE_PDE_10))) {
            unset($ids[self::PDE_10]);
        }
        $ids = array_keys($ids);
        sort($ids);

        return $ids;
    }
}
