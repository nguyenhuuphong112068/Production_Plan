<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Danh Mục › API (17/12/2026).
 *
 * Mỗi dòng api_material là 1 mã RA của MMS (mstmaterial.MatTY1 = 'RA' - nguyên liệu hoạt chất; tá dược là 'RE').
 * Người dùng khai báo nhóm cho từng mã (ProductGroup::GROUPS, chọn 1 hoặc nhiều). Phân loại sản phẩm của
 * BTP / TP KHÔNG khai báo tay nữa mà tính theo API trong công thức (ApiProductGroup).
 * Đồng bộ MMS: ApiMmsSync (lệnh api:sync-mms mỗi giờ + nút Đồng bộ MMS). SQL: database/sql/2026_12_17_api_material.sql
 */
class ApiMaterial
{
    public const PERMISSION = 'category_api_update';

    public const TABLE = 'api_material';
    public const HISTORY_TABLE = 'api_material_history';
    public const BOM_TABLE = 'api_bom';
    public const BOM_ITEM_TABLE = 'api_bom_item';
    public const SYNC_LOG_TABLE = 'api_sync_log';

    public const TABLES = [self::TABLE, self::HISTORY_TABLE, self::BOM_TABLE, self::BOM_ITEM_TABLE, self::SYNC_LOG_TABLE];

    /** Nhãn cột action của api_material_history */
    public const ACTIONS = [
        'classify' => 'Khai báo nhóm',
        'mms_new' => 'MMS: mã mới',
        'mms_change' => 'MMS: thay đổi',
        'mms_missing' => 'MMS: không còn mã RA',
    ];

    private static ?bool $ready = null;

    /** Đã chạy file SQL tạo bảng chưa (server có thể chạy code trước SQL) */
    public static function ready(): bool
    {
        if (self::$ready === null) {
            try {
                self::$ready = collect(self::TABLES)->every(fn ($t) => Schema::hasTable($t));
            } catch (\Throwable) {
                self::$ready = false;
            }
        }

        return self::$ready;
    }

    /**
     * Mã được hiển thị / liên kết với BTP (user 18/12/2026): còn là mã RA, hiệu lực (MatSTS = 0) và đã duyệt (MatAP = 1)
     * trên MMS. Mã không hợp lệ không hiện ở Danh Mục › API và không tính vào phân loại BTP / TP.
     */
    public static function isValid(object $row): bool
    {
        return (int) $row->mms_active === 1 && (int) $row->mms_approved === 1 && (int) $row->mms_missing === 0;
    }

    /** Điều kiện isValid() cho query builder */
    public static function whereValid($query, string $alias = '')
    {
        $p = $alias !== '' ? $alias . '.' : '';

        return $query->where($p . 'mms_active', 1)->where($p . 'mms_approved', 1)->where($p . 'mms_missing', 0);
    }

    public static function canEdit(): bool
    {
        $user = session('user');

        return $user && self::ready() && user_has_permission($user['userId'], self::PERMISSION, 'boolean');
    }

    /** Tên MMS bỏ xuống dòng / khoảng trắng thừa ("Aceclofenac (Jiangxi...)\r\n" -> 1 dòng) */
    public static function cleanName($name): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $name));
    }

    /**
     * Tên hoạt chất = phần tên MMS trước dấu "(" đầu tiên (phần trong ngoặc thường là nhà cung cấp / tiêu chuẩn):
     * "Losartan Potassium (C5082) (IPCA...)" -> "Losartan Potassium". Chỉ dùng để gợi ý các mã cùng hoạt chất.
     */
    public static function apiName($matName): string
    {
        $name = self::cleanName($matName);
        $base = trim(preg_split('/\s*\(/u', $name)[0] ?? '');

        return $base !== '' ? $base : $name;
    }

    /** Khoá so sánh tên hoạt chất (không phân biệt hoa thường) */
    public static function apiKey($apiName): string
    {
        return mb_strtolower(self::cleanName($apiName));
    }

    /**
     * Tách tên MMS thành [tên API không có nhà sản xuất, NSX đọc từ tên] (18/12/2026, cột NSX riêng).
     * MatNM thường là "Hoạt chất (đặc tính) (NSX, Nước) (nhà máy)": cắt tại nhóm ngoặc đầu tiên là NSX.
     *  1. Nhóm có từ đầu trùng tên NSX khai trên MMS (MSTSUPMAT.mfgid -> MSTSUP.SupNM). Không lấy ngay nhóm có dấu
     *     phẩy vì ngoặc đặc tính cũng có: "Paracetamol (powder, code 6375 - EP) (SpecGx LLC, USA)".
     *  2. Nhóm có dấu phẩy mà phần sau dấu phẩy cuối (nước) trùng từ trong tên NSX MMS - tên ghi NSX cũ / viết tắt:
     *     "Paracetamol (...) (Mallinckrodt, USA)" khi MMS là "SpecGx LLC, USA".
     *  3. MMS không khai NSX: nhóm có dấu phẩy ("Tên, Nước"). Không có nhóm nào như vậy thì giữ nguyên tên.
     *
     * @param  array  $mfgNames  tên NSX trên MMS của mã
     * @return array{0: string, 1: ?string, 2: ?string} [tên API, NSX trong tên, tên NSX MMS khớp ở bước 1]
     */
    public static function splitName($matName, array $mfgNames = []): array
    {
        $name = self::cleanName($matName);
        $mfgWords = [];
        foreach ($mfgNames as $m) {
            $mfgWords += array_flip(self::words($m));
        }

        $groups = [];
        foreach (self::parenGroups($name) as [$start, $end]) {
            if ($start > 0) {
                $groups[] = [$start, trim(mb_substr($name, $start + 1, $end - $start - 1))];
            }
        }
        $cut = function (int $start, string $inner, ?string $mfg) use ($name) {
            $label = rtrim(trim(mb_substr($name, 0, $start)), ' -,');

            return [$label !== '' ? $label : $name, $inner, $mfg];
        };

        if ($mfgWords) {
            foreach ($groups as [$start, $inner]) {
                $first = self::words($inner)[0] ?? null;
                if ($first !== null && isset($mfgWords[$first])) {
                    $matched = collect($mfgNames)->first(fn ($m) => in_array($first, self::words($m), true));

                    return $cut($start, $inner, $matched);
                }
            }
            foreach ($groups as [$start, $inner]) {
                $pos = mb_strrpos($inner, ',');
                if ($pos !== false && array_intersect_key(array_flip(self::words(mb_substr($inner, $pos + 1))), $mfgWords)) {
                    return $cut($start, $inner, null);
                }
            }
        } else {
            foreach ($groups as [$start, $inner]) {
                if (str_contains($inner, ',')) {
                    return $cut($start, $inner, null);
                }
            }
        }

        return [$name, null, null];
    }

    /** Từ (>= 3 ký tự, chữ thường) để so tên NSX */
    private static function words($text): array
    {
        return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $text)),
            fn ($w) => mb_strlen($w) >= 3));
    }

    /** Vị trí [mở, đóng] các nhóm ngoặc ngoài cùng (có thể lồng nhau: "(Cipla, India (Unit II))") */
    private static function parenGroups(string $name): array
    {
        $groups = [];
        $depth = 0;
        $start = null;
        $chars = mb_str_split($name);
        foreach ($chars as $i => $c) {
            if ($c === '(') {
                if ($depth === 0) {
                    $start = $i;
                }
                $depth++;
            } elseif ($c === ')' && $depth > 0) {
                $depth--;
                if ($depth === 0) {
                    $groups[] = [$start, $i];
                }
            }
        }
        if ($depth > 0 && $start !== null) {
            $groups[] = [$start, count($chars) - 1];
        }

        return $groups;
    }
}
