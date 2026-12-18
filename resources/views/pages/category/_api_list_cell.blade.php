{{-- Ô "API" của Danh mục BTP (17/12/2026, thay ô Phân Loại Sản Phẩm): tên các API trong công thức (gộp theo tên API,
     bỏ NSX) + PHÂN LOẠI SẢN PHẨM (ProductGroup::combine). Không hiện nhóm của từng API (user 17/12/2026) - nhóm từng mã
     xem ở Danh Mục › API; API chưa khai báo nhóm chỉ đánh dấu ⚠.
     Biến: $info (kết quả App\Support\ApiProductGroup cho mã BTP, có thể null), $btpCode. --}}
@php
    $pgGroups = $info->groups ?? [];
    $apiLines = \App\Support\ApiProductGroup::apiLines($info);
    $pgOrder = $pgGroups ? implode('', $pgGroups) : ($info && in_array($info->status, ['partial', 'unclassified', 'invalid_only']) ? 8 : 9);
@endphp
<td data-order="{{ $pgOrder }}" class="cell-api-list" title="{{ \App\Support\ApiProductGroup::tooltip($info) }}">
    @if (!$info)
        <span class="pg-none" title="Chưa đồng bộ Danh mục API">—</span>
    @elseif (isset(\App\Support\ApiProductGroup::STATUS_LABELS[$info->status]))
        <span class="{{ $info->status === 'invalid_only' ? 'pg-warn' : 'pg-none' }}">{{ \App\Support\ApiProductGroup::STATUS_LABELS[$info->status] }}</span>
    @endif
    @if ($apiLines)
        <div class="api-names">
            @foreach ($apiLines as $line)
                <div class="api-line-name">
                    {{ $line['label'] }}
                    @if ($line['unclassified'])
                        <span class="api-line-unc" title="Chưa khai báo nhóm{{ count($line['codes']) > 1 ? ' (' . $line['unclassified'] . '/' . count($line['codes']) . ' mã)' : '' }}">⚠</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="api-product-groups">
            @foreach ($pgGroups as $groupId)
                <span class="pg-badge pg-{{ $groupId }}"><span class="pg-no">N{{ $groupId }}</span>{{ \App\Support\ProductGroup::GROUPS[$groupId] }}</span>
            @endforeach
            @if ($info->unclassified)
                <span class="pg-warn" title="Phân loại sản phẩm chưa đủ khi còn API chưa khai báo nhóm">⚠ {{ $info->unclassified }} API chưa phân loại</span>
            @endif
        </div>
    @endif
    @if ($info && $info->apis)
        <a class="pg-api-link" href="{{ route('pages.category.api.list', ['btp' => $btpCode]) }}" target="_blank"
            title="Xem / khai báo nhóm các API của {{ $btpCode }}">
            Khai báo nhóm <i class="fas fa-external-link-alt"></i>
        </a>
    @endif
</td>
