<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Phân loại sản phẩm của BTP / TP tính theo API (user 17/12/2026, thay ô khai báo tay ở Danh mục BTP).
 *
 * BTP: các mã RA trong công thức hiện hành trên MMS (api_bom_item, đồng bộ bởi ApiMmsSync); mã chưa có công thức
 * MMS thì dùng công thức giả định của danh mục (bom_item, mat_par_type = 0). Nhóm = ProductGroup::combine của nhóm
 * các API (hợp, bỏ Normal khi đã có nhóm khác, bỏ N3 khi có N1 / N2). TP lấy theo mã BTP của nó.
 *
 * status: ok | partial (còn API chưa phân loại) | unclassified (chưa API nào phân loại) | no_api (công thức không có
 * API, vd placebo) | invalid_only (công thức chỉ có mã API không hiệu lực / chưa duyệt) | no_bom (chưa có công thức).
 *
 * 17/12/2026 (user): mã API không hiệu lực / chưa duyệt trên MMS (ApiMaterial::isValid) KHÔNG liên kết với BTP - bỏ
 * khỏi apis và không tính nhóm; chỉ đếm ở 'ignored' để cảnh báo (7 BTP hiệu lực có công thức MMS chỉ dùng mã như vậy).
 */
class ApiProductGroup
{
    public const STATUS_LABELS = [
        'no_api' => 'Không có API',
        'invalid_only' => '⚠ API không hiệu lực / chưa duyệt trên MMS',
        'no_bom' => 'Chưa có công thức',
    ];

    /**
     * @param  iterable  $codes  mã BTP
     * @return array [mã BTP => object]; rỗng nếu chưa chạy SQL tạo bảng
     */
    public static function forIntermediates(iterable $codes): array
    {
        $codes = collect($codes)->map(fn ($c) => trim((string) $c))->filter()->unique()->values();
        if ($codes->isEmpty() || ! ApiMaterial::ready()) {
            return [];
        }

        $result = [];
        $headers = collect();
        $items = collect();
        foreach ($codes->chunk(500) as $chunk) {
            $headers = $headers->merge(DB::table(ApiMaterial::BOM_TABLE)->whereIn('prd_id', $chunk->all())->get());
            $items = $items->merge(DB::table(ApiMaterial::BOM_ITEM_TABLE)->whereIn('prd_id', $chunk->all())->get(['prd_id', 'mat_id']));
        }
        $headers = $headers->keyBy(fn ($h) => (string) $h->prd_id);
        $matsByPrd = $items->groupBy(fn ($i) => (string) $i->prd_id)->map(fn ($rows) => $rows->pluck('mat_id')->map(fn ($m) => (string) $m)->unique()->values()->all());

        // Chưa có công thức MMS: công thức giả định của danh mục BTP (mã NL trong bom_item là mã MMS)
        $hypothesis = [];
        $missing = $codes->reject(fn ($c) => $headers->has($c))->values();
        if ($missing->isNotEmpty()) {
            $ids = DB::table('intermediate_category')->whereIn('intermediate_code', $missing->all())->pluck('id', 'intermediate_code');
            if ($ids->isNotEmpty()) {
                $rows = DB::table('bom_item')->where('active', 1)->where('mat_par_type', 0)
                    ->whereIn('product_caterogy_id', $ids->values()->all())->get(['product_caterogy_id', 'code']);
                $codeOfId = $ids->flip();
                foreach ($rows as $r) {
                    $hypothesis[(string) $codeOfId[$r->product_caterogy_id]][] = trim((string) $r->code);
                }
            }
        }

        $allMats = $matsByPrd->flatten()->merge(collect($hypothesis)->flatten())->unique()->values();
        $materials = collect();
        foreach ($allMats->chunk(500) as $chunk) {
            $materials = $materials->merge(DB::table(ApiMaterial::TABLE)->whereIn('mat_id', $chunk->map(fn ($m) => (string) $m)->all())
                ->get(['mat_id', 'mat_name', 'api_label', 'mfg_name', 'product_group', 'mms_active', 'mms_approved', 'mms_missing']));
        }
        $materials = $materials->keyBy(fn ($m) => (string) $m->mat_id);

        foreach ($codes as $code) {
            $header = $headers->get($code);
            if ($header) {
                $mats = $matsByPrd->get($code, []);
                $source = 'mms';
            } else {
                // Trong công thức giả định chỉ mã có trong Danh mục API (mã RA) mới là API
                $mats = array_values(array_unique(array_filter($hypothesis[$code] ?? [], fn ($m) => $materials->has((string) $m))));
                $source = isset($hypothesis[$code]) ? 'hypothesis' : null;
            }

            $apis = [];
            $groupLists = [];
            $unclassified = 0;
            $ignored = [];
            foreach ($mats as $mat) {
                $m = $materials->get((string) $mat);
                if ($m && ! ApiMaterial::isValid($m)) {
                    $ignored[] = $mat;
                    continue;
                }
                $groups = $m ? ProductGroup::parse($m->product_group) : [];
                $apis[] = (object) [
                    'mat_id' => $mat,
                    'mat_name' => $m->mat_name ?? '',
                    'label' => ($m->api_label ?? null) ?: ($m->mat_name ?? $mat),
                    'mfg' => $m->mfg_name ?? null,
                    'groups' => $groups,
                ];
                if ($groups) {
                    $groupLists[] = $groups;
                } else {
                    $unclassified++;
                }
            }

            if ($source === null) {
                $status = 'no_bom';
            } elseif (! $apis) {
                $status = $ignored ? 'invalid_only' : 'no_api';
            } elseif ($unclassified === 0) {
                $status = 'ok';
            } else {
                $status = $unclassified < count($apis) ? 'partial' : 'unclassified';
            }

            $result[$code] = (object) [
                'status' => $status,
                'groups' => ProductGroup::combine($groupLists),
                'apis' => $apis,
                'unclassified' => $unclassified,
                'ignored' => $ignored,
                'source' => $source,
                'revision' => $header->revision ?? null,
                'bom_approved' => $header ? (bool) $header->bom_approved : null,
            ];
        }

        return $result;
    }

    /**
     * API của 1 BTP gộp theo tên API (cùng hoạt chất khác NSX là 1 dòng) để hiện ở cột API của Danh mục BTP.
     *
     * @return array [[label, groups (hợp nhóm các mã đã phân loại), codes, unclassified (số mã chưa phân loại)]]
     */
    public static function apiLines(?object $info): array
    {
        $lines = [];
        foreach ($info->apis ?? [] as $api) {
            $key = mb_strtolower($api->label);
            $lines[$key] ??= ['label' => $api->label, 'groups' => [], 'codes' => [], 'unclassified' => 0];
            $lines[$key]['codes'][] = $api->mat_id;
            if ($api->groups) {
                $lines[$key]['groups'] = array_values(array_unique(array_merge($lines[$key]['groups'], $api->groups)));
                sort($lines[$key]['groups']);
            } else {
                $lines[$key]['unclassified']++;
            }
        }

        return array_values($lines);
    }

    /** Dòng mô tả để hiện khi di chuột (title) trên ô Phân loại sản phẩm */
    public static function tooltip(?object $info): string
    {
        if (! $info) {
            return '';
        }
        $lines = [];
        if ($info->source === 'mms') {
            $lines[] = 'Theo công thức MMS Ver. ' . $info->revision . ($info->bom_approved ? '' : ' (chưa duyệt)');
        } elseif ($info->source === 'hypothesis') {
            $lines[] = 'Theo công thức giả định';
        } else {
            $lines[] = 'Chưa có công thức trên MMS nên chưa tính được phân loại';
        }
        foreach ($info->apis as $api) {
            // Không hiện nhóm từng API (user 17/12/2026: Danh mục BTP chỉ hiện phân loại sản phẩm)
            $lines[] = '• ' . $api->mat_id . ' ' . $api->label . ($api->mfg ? ' (' . $api->mfg . ')' : '')
                . ($api->groups ? '' : ' — chưa phân loại');
        }
        if (! empty($info->ignored)) {
            $lines[] = 'Không tính ' . count($info->ignored) . ' mã API không hiệu lực / chưa duyệt trên MMS: '
                . implode(', ', $info->ignored);
        }
        if ($info->status === 'no_api') {
            $lines[] = 'Công thức không có nguyên liệu API (mã RA)';
        }
        if (count($info->groups) && (count($info->apis) > 1 || $info->groups !== ($info->apis[0]->groups ?? []))) {
            $lines[] = 'Phân loại = hợp nhóm các API, bỏ Normal khi đã có nhóm khác, bỏ N3 (1 < PDE ≤ 10) khi có N1 hoặc N2';
        }

        return implode("\n", $lines);
    }
}
