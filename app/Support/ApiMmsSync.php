<?php

namespace App\Support;

use App\Http\Controllers\General\NotificationController;
use Illuminate\Support\Facades\DB;

/**
 * Đồng bộ Danh Mục › API từ MMS (17/12/2026). Chỉ SELECT trên MMS.
 *
 *  1. Mã API = mstmaterial.MatTY1 = 'RA' -> api_material (mã mới thêm vào ở trạng thái Chưa phân loại; đổi tên /
 *     trạng thái MMS thì cập nhật và ghi lịch sử; mã không còn trên MMS thì đánh dấu mms_missing, không xoá).
 *     NSX (18/12/2026): MSTSUPMAT.mfgid -> MSTSUP.SupNM (565/589 mã có đúng 1 NSX, vài mã 2-3, vài mã chưa khai);
 *     api_label = tên MMS bỏ phần NSX (ApiMaterial::splitName).
 *  2. Công thức NL hiện hành của mọi sản phẩm trên MMS -> api_bom (đầu công thức) + api_bom_item (chỉ dòng API).
 *     Bảng gốc: MstBOM (PrdID, RevNo, Revno1 = Version, BOMAp, bomApon) nối MstBOMItem theo PrdID + RevNo.
 *     Chọn bản đã duyệt (BOMAp = 1) có RevNo lớn nhất; sản phẩm chưa có bản duyệt nào thì lấy bản mới nhất
 *     (bom_approved = 0). Chỉ lấy công thức nguyên liệu (có dòng RA / RE / RC), bỏ công thức bao bì của TP.
 *     Bẫy MMS: MstBOM có dòng trùng PrdID + RevNo (IS000000012) và một mã RA có thể lặp ở 2 công đoạn của cùng
 *     công thức -> gộp theo PrdID + MatID.
 *  3. Công thức đổi làm BTP của PMS có thêm API chưa phân loại -> thông báo người có quyền category_api_update
 *     (bỏ qua lượt đồng bộ đầu tiên để không dội ~330 thông báo).
 *
 * Mỗi lượt ghi 1 dòng api_sync_log (kể cả lỗi) để biết lịch tự động còn chạy.
 */
class ApiMmsSync
{
    private const LOCK = 'pms_api_mms_sync';

    /** Mỗi danh sách trong tóm tắt giữ tối đa bấy nhiêu phần tử (lượt đầu có ~590 mã mới) */
    private const LIST_LIMIT = 100;

    /**
     * @return array tóm tắt; ['busy' => true] nếu đang có lượt đồng bộ khác
     */
    public static function run(string $triggeredBy, bool $system = false): array
    {
        if (! ApiMaterial::ready()) {
            throw new \RuntimeException('Chưa có bảng api_material: chạy database/sql/2026_12_17_api_material.sql');
        }

        $locked = (int) (DB::selectOne('SELECT GET_LOCK(?, 0) AS l', [self::LOCK])->l ?? 0);
        if ($locked !== 1) {
            return ['busy' => true];
        }

        $logId = DB::table(ApiMaterial::SYNC_LOG_TABLE)->insertGetId([
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
            'success' => 0,
        ]);

        try {
            [$materials, $headers, $items, $mfgs] = self::fetchMms();

            $summary = DB::transaction(fn () => self::apply($materials, $headers, $items, $mfgs, $triggeredBy));

            DB::table(ApiMaterial::SYNC_LOG_TABLE)->where('id', $logId)->update([
                'finished_at' => now(),
                'success' => 1,
                'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
            ]);

            self::notify($summary, $system);

            return $summary;
        } catch (\Throwable $e) {
            DB::table(ApiMaterial::SYNC_LOG_TABLE)->where('id', $logId)->update([
                'finished_at' => now(),
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);
            throw $e;
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [self::LOCK]);
        }
    }

    /** Lượt đồng bộ gần nhất (thành công hoặc lỗi) để hiện trên màn hình */
    public static function lastLog(): ?object
    {
        if (! ApiMaterial::ready()) {
            return null;
        }
        $log = DB::table(ApiMaterial::SYNC_LOG_TABLE)->orderByDesc('id')->first();
        if ($log) {
            $log->summary = json_decode((string) $log->summary, true) ?: [];
        }

        return $log;
    }

    private static function fetchMms(): array
    {
        $mms = DB::connection('mms');

        // 'TESTING' là mã thử nghiệm của MMS ("Testing Dafa Flow"), không phải nguyên liệu
        $materials = $mms->select("
            SELECT MatID, MatNM, MatUOM, MatSTS, MatAP
            FROM mstmaterial
            WHERE MatTY1 = 'RA' AND MatID <> 'TESTING'
        ");

        $pick = "
            WITH pick AS (
                SELECT a.PrdID,
                       COALESCE(ap.r, a.r) AS r,
                       CASE WHEN ap.r IS NULL THEN 0 ELSE 1 END AS approved
                FROM (SELECT PrdID, MAX(RevNo) AS r FROM MstBOM GROUP BY PrdID) a
                LEFT JOIN (SELECT PrdID, MAX(RevNo) AS r FROM MstBOM WHERE BOMAp = 1 GROUP BY PrdID) ap
                       ON ap.PrdID = a.PrdID
            )";

        $headers = $mms->select("$pick
            SELECT p.PrdID, p.r AS RevNo, MAX(b.Revno1) AS Revno1, p.approved, MAX(b.bomApon) AS bomApon
            FROM pick p
            JOIN MstBOM b       ON b.PrdID = p.PrdID AND b.RevNo = p.r
            JOIN MstBOMItem bi  ON bi.PrdID = p.PrdID AND bi.RevNo = p.r
            JOIN mstmaterial mm ON mm.MatID = bi.MatID
            WHERE mm.MatTY1 IN ('RA', 'RE', 'RC')
            GROUP BY p.PrdID, p.r, p.approved
        ");

        $items = $mms->select("$pick
            SELECT p.PrdID, bi.MatID, bi.PrdStage, bi.MatQty, bi.uom
            FROM pick p
            JOIN MstBOMItem bi  ON bi.PrdID = p.PrdID AND bi.RevNo = p.r
            JOIN mstmaterial mm ON mm.MatID = bi.MatID
            WHERE mm.MatTY1 = 'RA' AND bi.MatID <> 'TESTING'
        ");

        // NSX của từng mã (MSTSUPMAT.MatID kiểu nchar có khoảng trắng cuối -> trim ở PHP)
        $mfgs = $mms->select("
            SELECT sm.MatID, mf.SupNM, sm.SupmatSTS, sm.SupmatAP
            FROM MSTSUPMAT sm
            JOIN mstmaterial mm ON mm.MatID = sm.MatID
            JOIN MSTSUP mf      ON mf.SupID = sm.mfgid
            WHERE mm.MatTY1 = 'RA'
        ");

        // MMS trả rỗng bất thường thì dừng, tránh đánh dấu mọi mã "không còn trên MMS" / xoá hết công thức
        if (empty($materials) || empty($headers)) {
            throw new \RuntimeException('MMS trả về ' . count($materials) . ' mã RA, ' . count($headers)
                . ' công thức - bất thường, không đồng bộ lượt này.');
        }

        return [$materials, $headers, $items, $mfgs];
    }

    /**
     * [mã => [tên NSX => 1 nếu NSX đang hiệu lực + đã duyệt]]
     */
    private static function mfgMap(array $mfgs): array
    {
        $map = [];
        foreach ($mfgs as $r) {
            $mat = trim((string) $r->MatID);
            $name = ApiMaterial::cleanName($r->SupNM);
            if ($mat === '' || $name === '') {
                continue;
            }
            $ok = (float) $r->SupmatSTS == 0 && (float) $r->SupmatAP == 1 ? 1 : 0;
            $map[$mat][$name] = max($map[$mat][$name] ?? 0, $ok);
        }

        return $map;
    }

    /**
     * Tên hiển thị + NSX của 1 mã: NSX lấy tên MMS khớp với NSX ghi trong tên mã; không khớp thì NSX MMS (nhiều NSX
     * thì ưu tiên NSX hiệu lực đã duyệt); MMS chưa khai NSX thì lấy NSX ghi trong tên.
     *
     * @return array{0: string, 1: ?string} [api_label, mfg_name]
     */
    public static function labelAndMfg(string $matName, array $mmsMfgs): array
    {
        [$label, $fromName, $matched] = ApiMaterial::splitName($matName, array_keys($mmsMfgs));
        if ($matched !== null) {
            $mfg = $matched;
        } elseif ($mmsMfgs) {
            $approved = array_keys(array_filter($mmsMfgs));
            $mfg = implode('; ', $approved ?: array_keys($mmsMfgs));
        } else {
            $mfg = $fromName;
        }

        return [$label, $mfg !== null && $mfg !== '' ? $mfg : null];
    }

    private static function apply(array $materials, array $headers, array $items, array $mfgs, string $by): array
    {
        $now = now();
        $summary = [
            'ra_total' => count($materials),
            'ra_new' => 0, 'ra_new_codes' => [],
            'ra_changed' => 0, 'ra_changed_list' => [],
            'ra_missing' => 0, 'ra_missing_codes' => [],
            'bom_total' => 0,
            'bom_new' => 0, 'bom_new_codes' => [],
            'bom_changed' => 0, 'bom_changed_list' => [],
            'bom_removed' => 0, 'bom_removed_codes' => [],
            'unclassified_links' => [],
        ];

        // ---- 1. Mã API ----
        $existing = DB::table(ApiMaterial::TABLE)->get()->keyBy('mat_id');
        $mfgMap = self::mfgMap($mfgs);
        $seen = [];
        $newRows = [];
        $history = [];

        foreach ($materials as $m) {
            $code = trim((string) $m->MatID);
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;

            $row = [
                'mat_name' => mb_substr(ApiMaterial::cleanName($m->MatNM), 0, 255),
                'mat_uom' => mb_substr(trim((string) $m->MatUOM), 0, 20),
                'mms_active' => (float) $m->MatSTS == 0 ? 1 : 0,
                'mms_approved' => (float) $m->MatAP == 1 ? 1 : 0,
                'mms_missing' => 0,
            ];
            $row['api_name'] = mb_substr(ApiMaterial::apiName($row['mat_name']), 0, 255);
            [$label, $mfg] = self::labelAndMfg($row['mat_name'], $mfgMap[$code] ?? []);
            $row['api_label'] = mb_substr($label, 0, 255);
            $row['mfg_name'] = $mfg !== null ? mb_substr($mfg, 0, 500) : null;

            $old = $existing->get($code);
            if (! $old) {
                $newRows[] = ['mat_id' => $code] + $row + ['synced_at' => $now, 'created_at' => $now, 'updated_at' => $now];
                continue;
            }

            $changes = self::describeChanges($old, $row);
            // Lần đầu có cột NSX / tên API (18/12/2026): điền im lặng, không ghi lịch sử cho cả 589 mã
            if (! $changes && $old->api_label === null) {
                DB::table(ApiMaterial::TABLE)->where('id', $old->id)
                    ->update(['api_label' => $row['api_label'], 'mfg_name' => $row['mfg_name'], 'api_name' => $row['api_name']]);
            }
            if ($changes) {
                DB::table(ApiMaterial::TABLE)->where('id', $old->id)->update($row + ['synced_at' => $now, 'updated_at' => $now]);
                $history[] = self::historyRow($old->id, $code, 'mms_change', $old->product_group, implode('; ', $changes), $now);
                $summary['ra_changed']++;
                self::push($summary['ra_changed_list'], ['mat_id' => $code, 'changes' => implode('; ', $changes)]);
            }
        }

        foreach (array_chunk($newRows, 300) as $chunk) {
            DB::table(ApiMaterial::TABLE)->insert($chunk);
        }
        if ($newRows) {
            $newIds = DB::table(ApiMaterial::TABLE)->whereIn('mat_id', array_column($newRows, 'mat_id'))->pluck('id', 'mat_id');
            foreach ($newRows as $r) {
                $history[] = self::historyRow($newIds[$r['mat_id']], $r['mat_id'], 'mms_new', null, 'Tên MMS: ' . $r['mat_name'], $now);
                $summary['ra_new']++;
                self::push($summary['ra_new_codes'], $r['mat_id']);
            }
        }

        foreach ($existing as $old) {
            $code = (string) $old->mat_id;
            if (! isset($seen[$code]) && ! $old->mms_missing) {
                DB::table(ApiMaterial::TABLE)->where('id', $old->id)->update(['mms_missing' => 1, 'updated_at' => $now]);
                $history[] = self::historyRow($old->id, $code, 'mms_missing', $old->product_group,
                    'Không còn là mã RA trên MMS (đã xoá hoặc đổi loại vật tư)', $now);
                $summary['ra_missing']++;
                self::push($summary['ra_missing_codes'], $code);
            }
        }

        DB::table(ApiMaterial::TABLE)->whereIn('mat_id', array_map('strval', array_keys($seen)))->update(['synced_at' => $now]);

        foreach (array_chunk($history, 300) as $chunk) {
            DB::table(ApiMaterial::HISTORY_TABLE)->insert($chunk);
        }

        // ---- 2. Công thức ----
        $newItems = [];
        foreach ($items as $it) {
            $prd = trim((string) $it->PrdID);
            $mat = trim((string) $it->MatID);
            if ($prd === '' || $mat === '') {
                continue;
            }
            $key = $prd . '|' . $mat;
            $stage = trim((string) $it->PrdStage);
            if (! isset($newItems[$key])) {
                $newItems[$key] = ['prd_id' => $prd, 'mat_id' => $mat, 'stages' => [], 'mat_qty' => 0.0,
                    'uom' => mb_substr(trim((string) $it->uom), 0, 20)];
            }
            if ($stage !== '') {
                $newItems[$key]['stages'][$stage] = true;
            }
            $newItems[$key]['mat_qty'] += (float) $it->MatQty;
        }

        $matsByPrd = [];
        foreach ($newItems as $it) {
            $matsByPrd[$it['prd_id']][$it['mat_id']] = true;
        }

        $newHeaders = [];
        foreach ($headers as $h) {
            $prd = trim((string) $h->PrdID);
            if ($prd === '' || isset($newHeaders[$prd])) {
                continue;
            }
            $newHeaders[$prd] = [
                'prd_id' => $prd,
                'rev_no' => (float) $h->RevNo,
                'revision' => MmsBom::formatRevision($h->Revno1),
                'bom_approved' => (int) $h->approved,
                'approved_at' => $h->bomApon ? substr((string) $h->bomApon, 0, 19) : null,
                'api_count' => count($matsByPrd[$prd] ?? []),
                'synced_at' => $now,
            ];
        }
        $summary['bom_total'] = count($newHeaders);

        $oldHeaders = DB::table(ApiMaterial::BOM_TABLE)->get()->keyBy('prd_id');
        $oldMats = [];
        foreach (DB::table(ApiMaterial::BOM_ITEM_TABLE)->get(['prd_id', 'mat_id']) as $r) {
            $oldMats[$r->prd_id][$r->mat_id] = true;
        }
        $firstSync = $oldHeaders->isEmpty();
        $newLinks = [];

        foreach ($newHeaders as $prd => $h) {
            $prd = (string) $prd;
            $now_mats = array_map('strval', array_keys($matsByPrd[$prd] ?? []));
            $old = $oldHeaders->get($prd);
            if (! $old) {
                if (! $firstSync) {
                    $summary['bom_new']++;
                    self::push($summary['bom_new_codes'], $prd . ' (Ver. ' . $h['revision'] . ')');
                }
                foreach ($now_mats as $mat) {
                    $newLinks[] = [$prd, $mat];
                }
                continue;
            }
            $before = array_map('strval', array_keys($oldMats[$prd] ?? []));
            $added = array_values(array_diff($now_mats, $before));
            $removed = array_values(array_diff($before, $now_mats));
            if ((float) $old->rev_no != $h['rev_no'] || $added || $removed || (int) $old->bom_approved !== $h['bom_approved']) {
                $summary['bom_changed']++;
                self::push($summary['bom_changed_list'], [
                    'prd_id' => $prd,
                    'from' => $old->revision . ((int) $old->bom_approved ? '' : ' (chưa duyệt)'),
                    'to' => $h['revision'] . ($h['bom_approved'] ? '' : ' (chưa duyệt)'),
                    'added' => $added,
                    'removed' => $removed,
                ]);
            }
            foreach ($added as $mat) {
                $newLinks[] = [$prd, $mat];
            }
        }
        foreach ($oldHeaders as $old) {
            if (! isset($newHeaders[$old->prd_id])) {
                $summary['bom_removed']++;
                self::push($summary['bom_removed_codes'], $old->prd_id);
            }
        }

        DB::table(ApiMaterial::BOM_ITEM_TABLE)->delete();
        DB::table(ApiMaterial::BOM_TABLE)->delete();
        foreach (array_chunk(array_values($newHeaders), 300) as $chunk) {
            DB::table(ApiMaterial::BOM_TABLE)->insert($chunk);
        }
        $itemRows = array_map(fn ($it) => [
            'prd_id' => $it['prd_id'],
            'mat_id' => $it['mat_id'],
            'prd_stage' => mb_substr(implode(', ', array_keys($it['stages'])), 0, 255) ?: null,
            'mat_qty' => $it['mat_qty'],
            'uom' => $it['uom'] ?: null,
        ], array_values($newItems));
        foreach (array_chunk($itemRows, 300) as $chunk) {
            DB::table(ApiMaterial::BOM_ITEM_TABLE)->insert($chunk);
        }

        // ---- 3. API chưa phân loại vừa vào công thức của BTP đang dùng ở PMS ----
        if (! $firstSync && $newLinks) {
            $prds = array_unique(array_column($newLinks, 0));
            $pmsBtp = DB::table('intermediate_category')->where('cancel', 0)->where('active', 1)
                ->whereIn('intermediate_code', $prds)->pluck('intermediate_code')->flip();
            // Mã không hiệu lực / chưa duyệt không liên kết BTP (18/12/2026) nên không cần báo
            $unclassified = ApiMaterial::whereValid(DB::table(ApiMaterial::TABLE))->whereNull('product_group')
                ->whereIn('mat_id', array_unique(array_column($newLinks, 1)))->pluck('mat_name', 'mat_id');
            foreach ($newLinks as [$prd, $mat]) {
                if (isset($pmsBtp[$prd]) && isset($unclassified[$mat])) {
                    $summary['unclassified_links'][$mat]['name'] = $unclassified[$mat];
                    $summary['unclassified_links'][$mat]['btp'][] = $prd;
                }
            }
        }

        return $summary;
    }

    private static function describeChanges(object $old, array $new): array
    {
        $yesNo = fn ($v, $yes, $no) => $v ? $yes : $no;
        $changes = [];
        if ((string) $old->mat_name !== $new['mat_name']) {
            $changes[] = 'Tên: ' . $old->mat_name . ' → ' . $new['mat_name'];
        }
        if ((string) $old->mat_uom !== $new['mat_uom']) {
            $changes[] = 'ĐVT: ' . $old->mat_uom . ' → ' . $new['mat_uom'];
        }
        if ((int) $old->mms_active !== $new['mms_active']) {
            $changes[] = 'Trạng thái MMS: ' . $yesNo($old->mms_active, 'Hiệu lực', 'Không hiệu lực') . ' → '
                . $yesNo($new['mms_active'], 'Hiệu lực', 'Không hiệu lực');
        }
        if ((int) $old->mms_approved !== $new['mms_approved']) {
            $changes[] = 'Duyệt MMS: ' . $yesNo($old->mms_approved, 'Đã duyệt', 'Chưa duyệt') . ' → '
                . $yesNo($new['mms_approved'], 'Đã duyệt', 'Chưa duyệt');
        }
        if ((int) $old->mms_missing === 1) {
            $changes[] = 'Có lại trên MMS';
        }
        // Cột NSX đã điền (khác NULL) mới so - lượt đầu sau khi thêm cột không tính là thay đổi
        if ($old->api_label !== null && (string) $old->mfg_name !== (string) $new['mfg_name']) {
            $changes[] = 'NSX: ' . ($old->mfg_name ?: '(trống)') . ' → ' . ($new['mfg_name'] ?: '(trống)');
        }
        if ($changes === [] && $old->api_label !== null && (string) $old->api_label !== $new['api_label']) {
            $changes[] = 'Tên API: ' . $old->api_label . ' → ' . $new['api_label'];
        }
        if ($changes === [] && (string) $old->api_name !== $new['api_name']) {
            $changes[] = 'Tên hoạt chất: ' . $old->api_name . ' → ' . $new['api_name'];
        }

        return $changes;
    }

    private static function historyRow(int $id, string $code, string $action, ?string $group, string $detail, $now): array
    {
        return [
            'api_material_id' => $id,
            'mat_id' => $code,
            'action' => $action,
            'product_group_old' => $group,
            'product_group_new' => $group,
            'detail' => mb_substr($detail, 0, 1000),
            'created_by' => 'Đồng bộ MMS',
            'created_at' => $now,
        ];
    }

    private static function push(array &$list, $value): void
    {
        if (count($list) < self::LIST_LIMIT) {
            $list[] = $value;
        }
    }

    /** Người dùng đang hoạt động có quyền category_api_update (nhóm quyền + quyền cấp riêng) */
    public static function editorIds(): array
    {
        $permissionId = DB::table('permissions')->where('name', ApiMaterial::PERMISSION)->value('id');
        if (! $permissionId) {
            return [];
        }
        $ids = DB::table('user_role')
            ->join('role_permission', 'role_permission.role_id', '=', 'user_role.role_id')
            ->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('roles.active', 1)
            ->where('role_permission.permission_id', $permissionId)
            ->pluck('user_role.user_id')->flip()->map(fn () => true)->all();
        foreach (DB::table('user_permission')->where('permission_id', $permissionId)->pluck('is_denied', 'user_id') as $userId => $denied) {
            if ($denied) {
                unset($ids[$userId]);
            } else {
                $ids[$userId] = true;
            }
        }

        return DB::table('user_management')->whereIn('id', array_keys($ids))->where('isActive', 1)->pluck('id')->all();
    }

    private static function notify(array $summary, bool $system): void
    {
        $links = $summary['unclassified_links'] ?? [];
        if (! $links) {
            return;
        }
        $recipients = self::editorIds();
        if (! $recipients) {
            return;
        }

        $message = 'Đồng bộ MMS: ' . count($links) . ' mã API chưa phân loại vừa có trong công thức BTP ('
            . implode(', ', array_slice(array_keys($links), 0, 5)) . (count($links) > 5 ? ', ...' : '')
            . '). Phân loại sản phẩm của các BTP / TP này chưa đủ - vui lòng khai báo nhóm ở Danh Mục › API.';
        $html = '<ul class="mb-0">' . collect($links)->map(fn ($v, $mat) => '<li><b>' . e($mat) . '</b> ' . e($v['name'])
            . ' - BTP: ' . e(implode(', ', array_unique($v['btp']))) . '</li>')->implode('') . '</ul>';

        try {
            NotificationController::sendNotification($message, 'Danh mục API', null, $recipients, [],
                route('pages.category.api.list', ['group' => 'none'], false), $html, $system);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Không gửi được thông báo API chưa phân loại: ' . $e->getMessage());
        }
    }
}
