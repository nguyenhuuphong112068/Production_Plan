{{-- Danh Mục › API (17/12/2026) - ApiMaterialController@index. Modal + script ở modals.blade.php --}}
<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/category-catalog.css') }}?v=20261218b" rel="stylesheet">
<style>
    .api-explain {
        font-size: .86rem;
        padding: .55rem .9rem;
    }

    .api-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

    /* Đồng bộ MMS + Khai báo nhóm: cùng hàng lọc, dồn phải */
    .api-filter-actions {
        margin-left: auto;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .api-filter .btn-group .btn {
        font-size: .82rem;
    }

    .api-filter select,
    .api-filter input {
        font-size: .85rem;
        height: calc(1.8rem + 2px);
        padding: .2rem .5rem;
    }

    .api-filter label {
        margin: 0;
        font-size: .82rem;
        color: #6c7a89;
    }

    .api-btp-info {
        background: #f3f8fe;
        border: 1px solid #cfe2f7;
        border-radius: .4rem;
        padding: .45rem .8rem;
        margin-bottom: 10px;
        font-size: .86rem;
    }

    /* Số lần thay đổi ở góc nút Lịch sử (như Danh mục BTP) */
    .api-history-count {
        position: absolute;
        top: -6px;
        right: -6px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 9px;
        background: #dc3545;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        line-height: 17px;
        text-align: center;
        box-shadow: 0 0 0 2px #fff;
    }

    .api-hint {
        margin-top: 4px;
        font-size: .72rem;
        color: #6c7a89;
    }

    .api-hint a {
        cursor: pointer;
    }

    .catalog-page table.catalog-table th.col-check,
    .catalog-page table.catalog-table td.col-check {
        width: 28px;
        text-align: center;
    }

    .col-check input {
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .catalog-page .cell-name .name-main {
        font-weight: 600;
        color: #1f2d3d;
    }

    .catalog-page .cell-name .name-sub {
        font-size: .74rem;
        color: #8a94a3;
    }

    .catalog-page .cell-name .api-note {
        font-size: .74rem;
        color: #6c7a89;
        font-style: italic;
        margin-top: 2px;
    }

    .catalog-page td.cell-mfg {
        font-size: .8rem;
        color: #44505e;
        white-space: normal;
        min-width: 150px;
        max-width: 230px;
    }

    .catalog-page td.cell-mfg .mfg-none {
        color: #b4bcc7;
    }

    /* Phân loại: 5 cột nhỏ, có nhóm = dấu tick */
    #api_table th.pg-head {
        text-align: center;
        border-bottom: 2px solid #dfe5ec;
    }

    #api_table th.pg-col {
        width: 46px;
        min-width: 46px;
        padding: 4px 2px !important;
        text-align: center;
        vertical-align: bottom;
        font-size: .66rem;
        line-height: 1.15;
        white-space: normal;
        text-transform: none;
        letter-spacing: 0;
    }

    #api_table th.pg-col .pg-col-no {
        display: block;
        font-size: .74rem;
        font-weight: 700;
    }

    #api_table th.pg-col-1 {
        background: #fdecec !important;
        color: #a61b1b;
    }

    #api_table th.pg-col-2 {
        background: #eaf4ff !important;
        color: #1b5fae;
    }

    #api_table th.pg-col-3 {
        background: #fff4e5 !important;
        color: #a3570c;
    }

    #api_table th.pg-col-4 {
        background: #ebf7ef !important;
        color: #1c7a3e;
    }

    #api_table th.pg-col-5 {
        background: #f3edfd !important;
        color: #6b35b8;
    }

    #api_table td.pg-tick {
        width: 46px;
        text-align: center;
        vertical-align: middle;
        padding: 4px 2px;
        border-left: 1px solid #eef1f5;
    }

    #api_table td.pg-tick i {
        font-size: 1.05rem;
    }

    #api_table td.pg-tick-1 i {
        color: #c0392b;
    }

    #api_table td.pg-tick-2 i {
        color: #1b5fae;
    }

    #api_table td.pg-tick-3 i {
        color: #d27a12;
    }

    #api_table td.pg-tick-4 i {
        color: #1c7a3e;
    }

    #api_table td.pg-tick-5 i {
        color: #6b35b8;
    }

    #api_table tr.api-unclassified td.pg-tick {
        background: #fffaf0;
    }

    #api_table tr.api-unclassified td.pg-tick-1 {
        border-left: 2px solid #f6d6ab;
    }

    #api_table tr.api-unclassified td.pg-tick-5 {
        border-right: 2px solid #f6d6ab;
    }

    /* BTP sử dụng: mã + tên sản phẩm */
    .catalog-page td.cell-usage {
        min-width: 240px;
        max-width: 340px;
        white-space: normal;
    }

    .api-btp {
        display: flex;
        gap: 6px;
        font-size: .78rem;
        line-height: 1.3;
        padding: 1px 0;
    }

    .api-btp .api-btp-code {
        font-weight: 600;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .api-btp .api-btp-name {
        color: #44505e;
    }

    .api-btp.inactive .api-btp-code,
    .api-btp.inactive .api-btp-name {
        color: #a0a8b3;
        text-decoration: line-through;
    }

    .catalog-page a.api-btp-more {
        display: inline-block;
        margin-top: 3px;
        font-size: .72rem;
        color: #1d7fa8;
        cursor: pointer;
    }

    .catalog-page a.api-btp-more:hover {
        text-decoration: underline;
        color: #135c7a;
    }
</style>

@php
    $groupNames = \App\Support\ProductGroup::GROUPS;
    $summary = $lastSync->summary ?? [];
    $usageShown = 3; // số BTP hiện ngay trong ô, còn lại xem ở modal
@endphp

<div class="content-wrapper catalog-page">
    @php
        // Thông tin lượt đồng bộ gần nhất: hiện khi di chuột lên nút Đồng bộ MMS (header trang đã bỏ - user 18/12/2026)
        if (!$lastSync) {
            $syncTitle = 'Chưa đồng bộ MMS lần nào';
        } else {
            $syncTitle = 'Đồng bộ MMS lần cuối: '
                . \Carbon\Carbon::parse($lastSync->finished_at ?? $lastSync->started_at)->format('d/m/Y H:i')
                . ' (' . $lastSync->triggered_by . ')' . "\n"
                . ($lastSync->success
                    ? ($summary['ra_new'] ?? 0) . ' mã mới · ' . ($summary['ra_changed'] ?? 0) . ' mã đổi · '
                        . ($summary['bom_changed'] ?? 0) . ' công thức đổi'
                    : 'Lỗi: ' . $lastSync->error);
        }
    @endphp
    <div class="card catalog-card">
        <div class="card-body">
            @unless ($ready)
                <div class="alert alert-danger">
                    Chưa có bảng Danh mục API. Chạy file <code>database/sql/2026_12_17_api_material.sql</code> trên CSDL rồi
                    tải lại trang.
                </div>
            @endunless



            <form method="GET" class="api-filter">
                <label for="api-group-filter">Nhóm</label>
                <select name="group" id="api-group-filter" class="form-control w-auto" onchange="this.form.submit()">
                    <option value="">Tất cả</option>
                    <option value="none" {{ $group === 'none' ? 'selected' : '' }}>Chưa phân loại</option>
                    @foreach ($groupNames as $id => $name)
                        <option value="{{ $id }}" {{ $group === (string) $id ? 'selected' : '' }}>Nhóm
                            {{ $id }}: {{ $name }}</option>
                    @endforeach
                </select>
                <label for="api-btp-filter">Mã BTP</label>
                <input type="text" name="btp" id="api-btp-filter" class="form-control w-auto"
                    value="{{ $btp }}" placeholder="VD IS000000461" style="width: 150px !important;">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Lọc</button>
                @if ($btp !== '' || $group !== '')
                    <a href="{{ route('pages.category.api.list') }}" class="btn btn-sm btn-light">Bỏ lọc</a>
                @endif
                @if ($canEdit)
                    <div class="api-filter-actions">
                        @if ($lastSync && !$lastSync->success)
                            <span class="text-danger" title="{{ $syncTitle }}"><i class="fas fa-exclamation-triangle"></i></span>
                        @endif
                        <button type="button" class="btn btn-sm btn-outline-primary" id="api-sync-btn" title="{{ $syncTitle }}">
                            <i class="fas fa-sync-alt mr-1"></i> Đồng bộ MMS
                        </button>
                        <button type="button" class="btn btn-sm btn-success" id="api-bulk-btn" disabled>
                            <i class="fas fa-tags mr-1"></i> Khai báo nhóm (<span id="api-checked-count">0</span> mã)
                        </button>
                    </div>
                @endif
            </form>

            @if ($btp !== '')
                <div class="api-btp-info">
                    @if (!$btpInfo || $btpInfo->status === 'no_bom')
                        BTP <b>{{ $btp }}</b> chưa có công thức trên MMS (và không có công thức giả định) nên
                        chưa tính được phân loại.
                    @else
                        API trong công thức của BTP <b>{{ $btp }}</b>
                        ({{ $btpInfo->source === 'mms' ? 'MMS Ver. ' . $btpInfo->revision . ($btpInfo->bom_approved ? '' : ' - chưa duyệt') : 'công thức giả định' }}).
                        Phân loại sản phẩm:
                        @forelse ($btpInfo->groups as $g)
                            <span class="pg-badge pg-{{ $g }}"><span
                                    class="pg-no">N{{ $g }}</span>{{ $groupNames[$g] }}</span>
                        @empty
                            @if ($btpInfo->status === 'invalid_only')
                                <span class="pg-warn">{{ \App\Support\ApiProductGroup::STATUS_LABELS['invalid_only'] }}</span>
                            @else
                                <span
                                    class="pg-none">{{ $btpInfo->status === 'no_api' ? 'Không có API' : 'Chưa phân loại' }}</span>
                            @endif
                        @endforelse
                        @if ($btpInfo->unclassified)
                            <span class="pg-warn">⚠ {{ $btpInfo->unclassified }} API chưa phân loại</span>
                        @endif
                        @if (!empty($btpInfo->ignored))
                            <div class="text-muted small mt-1">Không tính {{ count($btpInfo->ignored) }} mã API không hiệu lực /
                                chưa duyệt trên MMS: {{ implode(', ', $btpInfo->ignored) }}</div>
                        @endif
                    @endif
                </div>
            @endif

            <table id="api_table" class="table table-striped catalog-table">
                <thead style="position: sticky; top: 60px; background-color: white; z-index: 1020">
                    <tr>
                        @if ($canEdit)
                            <th rowspan="2" class="col-check no-sort"><input type="checkbox" id="api-check-all"
                                    title="Chọn tất cả mã đang lọc"></th>
                        @endif
                        <th rowspan="2">STT</th>
                        <th rowspan="2">Mã API</th>
                        <th rowspan="2" class="col-name">Tên API</th>
                        <th rowspan="2">Nhà Sản Xuất</th>
                        <th colspan="{{ count($groupNames) }}" class="pg-head">Phân Loại</th>
                        <th rowspan="2">BTP Sử Dụng</th>
                        <th rowspan="2" class="col-person">Người Khai Báo</th>
                        <th rowspan="2" class="col-act no-sort">Khai Báo</th>
                        <th rowspan="2" class="col-act no-sort text-center">Lịch Sử</th>
                    </tr>
                    <tr>
                        @foreach ($groupNames as $id => $name)
                            <th class="pg-col pg-col-{{ $id }} no-sort"
                                title="Nhóm {{ $id }}: {{ $name }}">
                                <span class="pg-col-no">N{{ $id }}</span>{{ $name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $groups = \App\Support\ProductGroup::parse($row->product_group);
                            $used = $usage[(string) $row->mat_id] ?? [];
                            // Gợi ý: các mã cùng hoạt chất đã khai báo nhóm (khác nhau thì liệt kê từng bộ nhóm)
                            $siblingSets = collect($siblings[$row->id] ?? [])
                                ->pluck('groups')
                                ->filter()
                                ->map(fn($g) => implode(',', $g))
                                ->countBy();
                        @endphp
                        <tr data-id="{{ $row->id }}" class="{{ $groups ? '' : 'api-unclassified' }}">
                            @if ($canEdit)
                                <td class="col-check"><input type="checkbox" class="api-check"
                                        value="{{ $row->id }}"></td>
                            @endif
                            <td class="cell-stt" data-order="{{ $loop->iteration }}">{{ $loop->iteration }}</td>
                            {{-- Chỉ mã hiệu lực + đã duyệt trên MMS (18/12/2026) nên không còn nhãn trạng thái MMS --}}
                            <td class="cell-code text-success">
                                <div class="code-main">{{ $row->mat_id }}</div>
                            </td>
                            <td class="cell-name" title="Tên MMS: {{ $row->mat_name }}">
                                <div class="name-main">{{ $row->api_label ?: $row->mat_name }}</div>
                                @if ($row->mat_uom)
                                    <div class="name-sub">ĐVT: {{ $row->mat_uom }}</div>
                                @endif
                                @if ($row->note)
                                    <div class="api-note"><i class="far fa-sticky-note"></i> {{ $row->note }}
                                    </div>
                                @endif
                                {{-- Khai báo trước quy tắc 18/12/2026 (vd N2 + N3) -> cần khai báo lại --}}
                                @if ($groups && ($invalidGroups = \App\Support\ProductGroup::validateSelection($groups)))
                                    <div class="mt-1"><span class="pg-warn" title="{{ $invalidGroups }}">⚠ Nhóm khai báo không hợp lệ - khai báo lại</span></div>
                                @endif
                                @if (!$groups && $siblingSets->isNotEmpty())
                                    <div class="api-hint">Mã cùng hoạt chất:
                                        @foreach ($siblingSets as $set => $count)
                                            @if ($canEdit)
                                                <a class="api-apply-hint text-primary"
                                                    data-groups="{{ $set }}"
                                                    title="Mở khai báo với nhóm này">
                                            @endif
                                            {{ implode(', ', array_map(fn($g) => 'N' . $g, explode(',', $set))) }}
                                            ({{ $count }} mã)
                                            @if ($canEdit)
                                                </a>
                                            @endif
                                            @if (!$loop->last)
                                                ·
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="cell-mfg">
                                @if ($row->mfg_name)
                                    {{ $row->mfg_name }}
                                @else
                                    <span class="mfg-none">—</span>
                                @endif
                            </td>
                            @foreach ($groupNames as $id => $name)
                                <td class="pg-tick pg-tick-{{ $id }}"
                                    data-order="{{ in_array($id, $groups, true) ? 0 : 1 }}"
                                    title="Nhóm {{ $id }}: {{ $name }}">
                                    @if (in_array($id, $groups, true))
                                        <i class="fas fa-check-circle"></i>
                                    @endif
                                </td>
                            @endforeach
                            <td class="cell-usage" data-order="{{ count($used) }}">
                                @forelse (array_slice($used, 0, $usageShown) as $u)
                                    <div class="api-btp {{ $u['active'] ? '' : 'inactive' }}"
                                        title="{{ $u['active'] ? '' : 'BTP vô hiệu' }}">
                                        <a class="api-btp-code"
                                            href="{{ route('pages.category.api.list', ['btp' => $u['code']]) }}"
                                            title="Xem các API của {{ $u['code'] }}">{{ $u['code'] }}</a>
                                        <span class="api-btp-name">{{ $u['name'] }}</span>
                                    </div>
                                @empty
                                    <span class="pg-none">—</span>
                                @endforelse
                                @if ($used)
                                    <a role="button" class="api-btp-more btn-usage" data-mat="{{ $row->mat_id }}">
                                        @if (count($used) > $usageShown)
                                            + {{ count($used) - $usageShown }} BTP khác · chi tiết
                                        @else
                                            Chi tiết công thức
                                        @endif
                                    </a>
                                    {{-- Tìm kiếm của bảng tìm được cả mã / tên BTP bị ẩn --}}
                                    <span
                                        class="d-none">{{ collect(array_slice($used, $usageShown))->map(fn($u) => $u['code'] . ' ' . $u['name'])->implode(' ') }}</span>
                                @endif
                            </td>
                            <td class="cell-meta">
                                <div>{{ $row->classified_by }}</div>
                                <div class="meta-sub">
                                    {{ $row->classified_at ? \Carbon\Carbon::parse($row->classified_at)->format('d/m/Y H:i') : '' }}
                                </div>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-warning btn-edit"
                                    {{ $canEdit ? '' : 'disabled' }} data-id="{{ $row->id }}"
                                    data-mat="{{ $row->mat_id }}"
                                    data-name="{{ $row->api_label ?: $row->mat_name }}"
                                    data-mfg="{{ $row->mfg_name }}" data-api="{{ $row->api_name }}"
                                    data-groups="{{ $row->product_group }}" data-note="{{ $row->note }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                            <td class="text-center">
                                {{-- Cùng kiểu nút Lịch sử của Danh mục BTP: số lần thay đổi ở góc trên phải --}}
                                <button type="button" class="btn btn-info btn-history position-relative"
                                    data-id="{{ $row->id }}" data-mat="{{ $row->mat_id }}" title="Lịch sử thay đổi">
                                    <i class="fas fa-history"></i>
                                    @if (($historyCounts[$row->id] ?? 0) > 0)
                                        <span class="api-history-count">{{ $historyCounts[$row->id] }}</span>
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
