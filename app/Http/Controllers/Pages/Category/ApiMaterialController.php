<?php

namespace App\Http\Controllers\Pages\Category;

use App\Http\Controllers\Controller;
use App\Support\ApiMaterial;
use App\Support\ApiMmsSync;
use App\Support\ApiProductGroup;
use App\Support\ProductGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Danh Mục › API (17/12/2026): mỗi dòng 1 mã RA của MMS (đồng bộ tự động - ApiMmsSync), người có quyền
 * category_api_update khai báo nhóm (1 hoặc nhiều trong 5 nhóm ProductGroup). Phân loại sản phẩm của BTP / TP
 * tính theo API trong công thức (ApiProductGroup), không khai báo ở Danh mục BTP nữa.
 */
class ApiMaterialController extends Controller
{
    public function index(Request $request)
    {
        session()->put(['title' => 'DANH MỤC API (HOẠT CHẤT)']);

        $ready = ApiMaterial::ready();
        $group = (string) $request->input('group', '');
        $btp = trim((string) $request->input('btp', ''));

        $rows = collect();
        $usage = [];
        $sameApi = [];
        $historyCounts = collect();
        $stats = ['total' => 0, 'valid' => 0, 'used' => 0, 'used_unclassified' => 0];
        $btpInfo = null;

        if ($ready) {
            // Chỉ mã hiệu lực + đã duyệt trên MMS (user 17/12/2026); mã khác không hiện, không liên kết BTP
            $stats['total'] = DB::table(ApiMaterial::TABLE)->count();
            $all = ApiMaterial::whereValid(DB::table(ApiMaterial::TABLE))->orderBy('api_name')->orderBy('mat_id')->get();

            // BTP của PMS (chưa huỷ) đang dùng từng mã API theo công thức hiện hành trên MMS
            $links = DB::table(ApiMaterial::BOM_ITEM_TABLE . ' as i')
                ->join(ApiMaterial::TABLE . ' as m', 'm.mat_id', '=', 'i.mat_id')
                ->where(fn ($q) => ApiMaterial::whereValid($q, 'm'))
                ->join(ApiMaterial::BOM_TABLE . ' as b', 'b.prd_id', '=', 'i.prd_id')
                ->join('intermediate_category as ic', 'ic.intermediate_code', '=', 'i.prd_id')
                ->leftJoin('product_name as pn', 'pn.id', '=', 'ic.product_name_id')
                ->where('ic.cancel', 0)
                ->orderBy('ic.deparment_code')->orderBy('i.prd_id')
                ->get(['i.mat_id', 'i.prd_id', 'i.prd_stage', 'i.mat_qty', 'i.uom', 'b.revision', 'b.bom_approved',
                    'ic.deparment_code', 'ic.active', 'ic.IsHypothesis', 'pn.name as product_name']);
            $btpGroups = ApiProductGroup::forIntermediates($links->pluck('prd_id'));
            foreach ($links as $l) {
                $info = $btpGroups[(string) $l->prd_id] ?? null;
                $usage[(string) $l->mat_id][] = [
                    'code' => $l->prd_id,
                    'name' => $l->product_name,
                    'dept' => $l->deparment_code,
                    'revision' => $l->revision . ($l->bom_approved ? '' : ' (chưa duyệt)'),
                    'stage' => $l->prd_stage,
                    'qty' => $l->mat_qty !== null ? rtrim(rtrim(number_format((float) $l->mat_qty, 4, '.', ''), '0'), '.') . ' ' . $l->uom : '',
                    'active' => (bool) $l->active,
                    'groups' => $info->groups ?? [],
                    'unclassified' => $info->unclassified ?? 0,
                ];
            }

            foreach ($all as $r) {
                $sameApi[ApiMaterial::apiKey($r->api_name)][] = $r;
            }

            $stats['valid'] = $all->count();
            $stats['used'] = $all->filter(fn ($r) => isset($usage[(string) $r->mat_id]))->count();
            $stats['used_unclassified'] = $all->filter(fn ($r) => isset($usage[(string) $r->mat_id]) && ! $r->product_group)->count();

            if ($btp !== '') {
                $btpInfo = ApiProductGroup::forIntermediates([$btp])[$btp] ?? null;
                $codes = collect($btpInfo->apis ?? [])->pluck('mat_id')->map(fn ($m) => (string) $m)->flip();
                $rows = $all->filter(fn ($r) => $codes->has((string) $r->mat_id));
            } else {
                // Chỉ mã đang có trong công thức BTP (user 17/12/2026)
                $rows = $all->filter(fn ($r) => isset($usage[(string) $r->mat_id]));
            }

            if ($group === 'none') {
                $rows = $rows->filter(fn ($r) => ! $r->product_group);
            } elseif (isset(ProductGroup::GROUPS[(int) $group])) {
                $rows = $rows->filter(fn ($r) => in_array((int) $group, ProductGroup::parse($r->product_group), true));
            }
            $rows = $rows->values();

            $historyCounts = DB::table(ApiMaterial::HISTORY_TABLE)
                ->select('api_material_id', DB::raw('count(*) as total'))
                ->groupBy('api_material_id')
                ->pluck('total', 'api_material_id');
        }

        // Mã khác cùng hoạt chất (cùng tên trước dấu "(") - để "Áp dụng cho các mã cùng hoạt chất"
        $siblings = [];
        foreach ($rows as $r) {
            $siblings[$r->id] = collect($sameApi[ApiMaterial::apiKey($r->api_name)] ?? [])
                ->reject(fn ($s) => $s->id === $r->id)
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'mat_id' => $s->mat_id,
                    'mat_name' => $s->mat_name,
                    'label' => $s->api_label ?: $s->mat_name,
                    'mfg' => $s->mfg_name,
                    'groups' => ProductGroup::parse($s->product_group),
                    'used' => isset($usage[(string) $s->mat_id]),
                ])->filter(fn ($s) => $s['used'])->values()->all();
        }

        return view('pages.category.api.list', [
            'ready' => $ready,
            'rows' => $rows,
            'usage' => $usage,
            'siblings' => $siblings,
            'historyCounts' => $historyCounts,
            'stats' => $stats,
            'group' => $group,
            'btp' => $btp,
            'btpInfo' => $btpInfo,
            'lastSync' => ApiMmsSync::lastLog(),
            'canEdit' => ApiMaterial::canEdit(),
        ]);
    }

    /** Khai báo nhóm cho 1 hoặc nhiều mã API (ids[]); đổi nhóm đã khai báo thì bắt buộc lý do */
    public function update(Request $request)
    {
        if (! ApiMaterial::canEdit()) {
            return redirect()->back()->with('error', 'Bạn không có quyền khai báo nhóm API.');
        }

        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'product_group' => 'nullable|array',
            'product_group.*' => 'in:' . implode(',', array_keys(ProductGroup::GROUPS)),
            'note' => 'nullable|string|max:500',
            'update_note' => 'nullable|boolean',
            'change_reason' => 'nullable|string|max:500',
        ], [
            'ids.required' => 'Chưa chọn mã API nào.',
            'product_group.*.in' => 'Nhóm không hợp lệ.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
            'change_reason.max' => 'Lý do thay đổi tối đa 500 ký tự.',
        ]);

        if ($invalid = ProductGroup::validateSelection($data['product_group'] ?? [])) {
            return redirect()->back()->with('error', $invalid);
        }
        $newGroup = ProductGroup::toStorage($data['product_group'] ?? []);
        $reason = trim((string) ($data['change_reason'] ?? ''));
        $targets = ApiMaterial::whereValid(DB::table(ApiMaterial::TABLE))->whereIn('id', $data['ids'])->get();
        if ($targets->isEmpty()) {
            return redirect()->back()->with('error', 'Không tìm thấy mã API (mã không hiệu lực / chưa duyệt trên MMS không khai báo được).');
        }

        // Ghi chú chỉ sửa khi khai báo 1 mã (form 1 mã), khai báo nhiều mã giữ nguyên ghi chú từng mã
        $updateNote = $request->boolean('update_note');
        $note = $updateNote ? (trim((string) ($data['note'] ?? '')) ?: null) : null;

        $changed = $targets->filter(fn ($t) => $t->product_group !== $newGroup || ($updateNote && $t->note !== $note));
        if ($changed->isEmpty()) {
            return redirect()->back()->with('success', 'Không có thay đổi.');
        }
        $reclassified = $changed->filter(fn ($t) => $t->product_group !== null && $t->product_group !== $newGroup);
        if ($reclassified->isNotEmpty() && $reason === '') {
            return redirect()->back()->with('error', 'Vui lòng nhập lý do thay đổi: '
                . $reclassified->pluck('mat_id')->take(5)->implode(', ') . ($reclassified->count() > 5 ? '...' : '')
                . ' đã được khai báo nhóm trước đó.');
        }

        $user = session('user')['fullName'] ?? 'Admin';
        DB::transaction(function () use ($changed, $newGroup, $updateNote, $note, $reason, $user) {
            foreach ($changed as $t) {
                $update = ['updated_at' => now()];
                if ($t->product_group !== $newGroup) {
                    $update += ['product_group' => $newGroup, 'classified_by' => $user, 'classified_at' => now()];
                }
                if ($updateNote) {
                    $update['note'] = $note;
                }
                DB::table(ApiMaterial::TABLE)->where('id', $t->id)->update($update);
                DB::table(ApiMaterial::HISTORY_TABLE)->insert([
                    'api_material_id' => $t->id,
                    'mat_id' => $t->mat_id,
                    'action' => 'classify',
                    'product_group_old' => $t->product_group,
                    'product_group_new' => $newGroup,
                    'note' => $updateNote ? $note : $t->note,
                    'change_reason' => $reason !== '' ? $reason : null,
                    'created_by' => $user,
                    'created_at' => now(),
                ]);
            }
        });

        $label = $newGroup ? implode(', ', ProductGroup::labels($newGroup)) : 'Chưa phân loại';

        return redirect()->back()->with('success', 'Đã khai báo ' . $changed->count() . ' mã API: ' . $label
            . '. Phân loại BTP / TP dùng các mã này cập nhật ngay.');
    }

    public function history(Request $request)
    {
        if (! ApiMaterial::ready()) {
            return response()->json(['history' => []]);
        }

        $rows = DB::table(ApiMaterial::HISTORY_TABLE)
            ->where('api_material_id', (int) $request->input('id'))
            ->orderByDesc('id')
            ->get()
            ->map(fn ($h) => [
                'at' => $h->created_at ? \Carbon\Carbon::parse($h->created_at)->format('d/m/Y H:i') : '',
                'by' => $h->created_by,
                'action' => ApiMaterial::ACTIONS[$h->action] ?? $h->action,
                'old' => ProductGroup::labels($h->product_group_old),
                'new' => ProductGroup::labels($h->product_group_new),
                'group_changed' => $h->action === 'classify' && $h->product_group_old !== $h->product_group_new,
                'note' => $h->note,
                'reason' => $h->change_reason,
                'detail' => $h->detail,
            ]);

        return response()->json(['history' => $rows]);
    }

    /** Nút "Đồng bộ MMS" */
    public function sync(Request $request)
    {
        if (! ApiMaterial::canEdit()) {
            return response()->json(['message' => 'Bạn không có quyền đồng bộ Danh mục API.'], 403);
        }

        try {
            $summary = ApiMmsSync::run(session('user')['fullName'] ?? 'Người dùng');
        } catch (\Throwable $e) {
            Log::error('Đồng bộ Danh mục API từ MMS lỗi: ' . $e->getMessage());

            return response()->json(['message' => 'Không đồng bộ được từ MMS: ' . $e->getMessage()], 500);
        }

        if (! empty($summary['busy'])) {
            return response()->json(['message' => 'Đang có lượt đồng bộ khác chạy, vui lòng thử lại sau ít phút.'], 409);
        }

        return response()->json(['summary' => $summary]);
    }
}
