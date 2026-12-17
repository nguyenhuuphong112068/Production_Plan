{{-- Ô "Phân Loại Sản Phẩm" của Danh mục BTP / TP (17/12/2026): tính theo API trong công thức (App\Support\ApiProductGroup),
     không khai báo tay. Biến: $info (kết quả ApiProductGroup cho mã BTP, có thể null), $btpCode (mã BTP để mở Danh Mục › API). --}}
@php
    $pgGroups = $info->groups ?? [];
    $pgOrder = $pgGroups ? implode('', $pgGroups) : ($info && in_array($info->status, ['partial', 'unclassified', 'invalid_only']) ? 8 : 9);
@endphp
<td data-order="{{ $pgOrder }}" class="cell-api-group" title="{{ \App\Support\ApiProductGroup::tooltip($info) }}">
    @foreach ($pgGroups as $groupId)
        <span class="pg-badge pg-{{ $groupId }}"><span class="pg-no">N{{ $groupId }}</span>{{ \App\Support\ProductGroup::GROUPS[$groupId] }}</span>
    @endforeach
    @if (!$info)
        <span class="pg-none" title="Chưa đồng bộ Danh mục API">—</span>
    @elseif (in_array($info->status, ['partial', 'unclassified']))
        <span class="pg-warn">⚠ {{ $info->unclassified }} API chưa phân loại</span>
    @elseif (isset(\App\Support\ApiProductGroup::STATUS_LABELS[$info->status]))
        <span class="{{ $info->status === 'invalid_only' ? 'pg-warn' : 'pg-none' }}">{{ \App\Support\ApiProductGroup::STATUS_LABELS[$info->status] }}</span>
    @endif
    @if ($info && $info->apis)
        <a class="pg-api-link" href="{{ route('pages.category.api.list', ['btp' => $btpCode]) }}" target="_blank"
            title="Xem / khai báo nhóm các API của {{ $btpCode }}">
            {{ count($info->apis) }} API <i class="fas fa-external-link-alt"></i>
        </a>
    @endif
</td>
