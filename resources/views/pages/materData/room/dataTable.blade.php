<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
@php
    $auth_store = user_has_permission(session('user')['userId'], 'materData_room_store', 'boolean');
    $auth_update = user_has_permission(session('user')['userId'], 'materData_room_update', 'disabled');
    $auth_deActive = user_has_permission(session('user')['userId'], 'materData_room_deActive', 'disabled');
    $currentPx = session('user')['production_code'];

    // Màu + biểu tượng theo công đoạn (chỉ để nhìn, không lưu CSDL)
    $stageStyle = [
        1 => ['#0284c7', 'fa-balance-scale'],
        2 => ['#0891b2', 'fa-balance-scale-left'],
        3 => ['#7c3aed', 'fa-flask'],
        4 => ['#4f46e5', 'fa-blender'],
        5 => ['#d97706', 'fa-capsules'],
        6 => ['#db2777', 'fa-paint-roller'],
        7 => ['#059669', 'fa-box-open'],
        10 => ['#0d9488', 'fa-boxes'],
        8 => ['#64748b', 'fa-tools'],
        9 => ['#94a3b8', 'fa-calendar-alt'],
    ];
    $parallelLabel = fn ($n) => (int) $n >= \App\Services\RoomOccupancyService::PARALLEL_UNLIMITED ? 'Gói đầu ∞' : 'Gói đầu ' . (int) $n . ' lô';
    $totalRooms = $datas->count();
    $totalActive = $datas->where('active', 1)->count();
@endphp

<style>
    /* topNAV là fixed-top: chừa chỗ bằng chiều cao thật của nó (JS đo lại khi tải / đổi cỡ cửa sổ), 70px là mặc định */
    .rm-page { font-size: .92rem; padding-top: 70px; }
    /* Tab phân xưởng */
    .rm-px-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 14px; }
    .rm-px-tab { display: flex; align-items: center; gap: 10px; padding: 8px 14px; border: 1px solid #dee2e6; border-radius: 8px;
        background: #fff; color: #495057; text-decoration: none !important; transition: all .15s; min-width: 150px; }
    .rm-px-tab:hover { border-color: #28a745; color: #28a745; box-shadow: 0 2px 6px rgba(0,0,0,.08); }
    .rm-px-tab .px-code { font-weight: 700; font-size: 1rem; line-height: 1.1; }
    .rm-px-tab .px-name { font-size: .75rem; color: #868e96; line-height: 1.1; }
    .rm-px-tab .px-count { margin-left: auto; background: #f1f3f5; color: #495057; border-radius: 12px; padding: 2px 9px; font-size: .8rem; font-weight: 600; }
    .rm-px-tab.active { background: #28a745; border-color: #28a745; color: #fff; box-shadow: 0 2px 8px rgba(40,167,69,.35); }
    .rm-px-tab.active .px-name { color: rgba(255,255,255,.85); }
    .rm-px-tab.active .px-count { background: rgba(255,255,255,.25); color: #fff; }

    /* Thanh công cụ */
    .rm-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 12px; }
    .rm-toolbar .rm-search { position: relative; flex: 0 1 320px; }
    .rm-toolbar .rm-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #adb5bd; }
    .rm-toolbar .rm-search input { padding-left: 30px; }
    .rm-toolbar .rm-summary { color: #6c757d; margin-left: auto; }
    .rm-toolbar label { margin: 0; cursor: pointer; user-select: none; font-weight: normal; }

    /* Dải tóm tắt công đoạn */
    .rm-stage-strip { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
    .rm-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 16px; cursor: pointer;
        background: #fff; border: 1px solid #dee2e6; font-size: .82rem; color: #495057; transition: all .15s; }
    .rm-chip:hover { border-color: var(--stage); color: var(--stage); }
    .rm-chip .dot { width: 9px; height: 9px; border-radius: 50%; background: var(--stage); }
    .rm-chip b { color: var(--stage); }

    /* Khối công đoạn */
    .rm-stage { border: 1px solid #e3e6ea; border-left: 5px solid var(--stage); border-radius: 8px; margin-bottom: 14px; background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,.04); scroll-margin-top: 80px; }
    .rm-stage-head { display: flex; align-items: center; gap: 12px; padding: 10px 14px; cursor: pointer; user-select: none;
        background: linear-gradient(90deg, color-mix(in srgb, var(--stage) 9%, #fff), #fff 60%); border-radius: 0 8px 8px 0; }
    .rm-stage-head .ico { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
        background: var(--stage); color: #fff; font-size: 1rem; flex: none; }
    .rm-stage-head .title { font-weight: 700; font-size: 1.02rem; color: #343a40; }
    .rm-stage-head .sub { font-size: .78rem; color: #868e96; }
    .rm-stage-head .cnt { display: flex; gap: 6px; margin-left: 6px; }
    .rm-pill { border-radius: 10px; padding: 1px 8px; font-size: .75rem; font-weight: 600; }
    .rm-pill.on { background: #e6f4ea; color: #1e7e34; }
    .rm-pill.off { background: #fdecea; color: #c82333; }
    .rm-stage-head .actions { margin-left: auto; display: flex; align-items: center; gap: 8px; }
    .rm-stage-head .chev { color: #adb5bd; transition: transform .2s; width: 16px; text-align: center; }
    .rm-stage.collapsed .chev { transform: rotate(-90deg); }
    .rm-stage.collapsed .rm-stage-body { display: none; }
    .rm-stage.collapsed.searching .rm-stage-body { display: block; }
    .rm-stage-body { padding: 0 6px 6px; overflow-x: auto; }

    .rm-table { width: 100%; margin: 0; border-collapse: separate; border-spacing: 0; table-layout: fixed; min-width: 1100px; }
    .rm-table .w-code { width: 150px; } .rm-table .w-cap { width: 140px; }
    .rm-table .w-machine { width: 140px; } .rm-table .w-link { width: 230px; } .rm-table .w-group { width: 150px; }
    .rm-table .w-meta { width: 160px; } .rm-table .w-act { width: 145px; }
    .rm-table td { overflow-wrap: anywhere; }
    .rm-table th { font-size: .76rem; text-transform: uppercase; letter-spacing: .02em; color: #6c757d; font-weight: 600;
        border-bottom: 2px solid #e9ecef; padding: 8px; white-space: nowrap; background: #fafbfc; }
    .rm-table td { padding: 7px 8px; border-bottom: 1px solid #f1f3f5; vertical-align: middle; }
    .rm-table tbody tr:hover td { background: #f8f9fa; }
    .rm-table tbody tr:last-child td { border-bottom: none; }
    .rm-table .c-idx { width: 36px; color: #adb5bd; text-align: center; }
    .rm-table .c-code { font-weight: 700; white-space: nowrap; color: var(--stage); }
    .rm-table .c-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rm-table .c-act { white-space: nowrap; text-align: center; }
    .rm-table .c-meta { font-size: .78rem; color: #868e96; white-space: nowrap; }
    .rm-table tr.is-off td { color: #adb5bd; }
    .rm-table tr.is-off .c-code { color: #dc3545; text-decoration: line-through; }
    .rm-tag { display: inline-block; border-radius: 4px; padding: 1px 6px; font-size: .74rem; font-weight: 600; margin: 1px 2px 1px 0; white-space: nowrap; }
    .rm-tag.machine { background: #fff4e5; color: #b45309; border: 1px solid #fde3bf; }
    .rm-tag.print { background: #f3e8ff; color: #7e22ce; border: 1px solid #e3cffb; }
    .rm-tag.par { background: #e7f1ff; color: #1d4ed8; border: 1px solid #c9ddff; }
    .rm-tag.off { background: #fdecea; color: #c82333; }
    .rm-tag.to { background: #e6f4ea; color: #1e7e34; border: 1px solid #c3e6cb; }
    .rm-tag.from { background: #e7f1ff; color: #1d4ed8; border: 1px solid #c9ddff; }
    .rm-tag.online { background: #fff4e5; color: #b45309; border: 1px solid #fcd9a8; }
    .rm-tag.offline { background: #f1f3f5; color: #495057; border: 1px solid #dee2e6; }
    .rm-muted { color: #ced4da; }
    .rm-actions .btn { padding: 3px 8px; font-size: .8rem; }
    .rm-actions .btn + .btn, .rm-actions form { margin-left: 3px; }
    .rm-actions form { display: inline; }
    .rm-hist-badge { position: absolute; top: -6px; right: -6px; padding: 2px 5px; border-radius: 10px; font-size: 9px; }
    .rm-empty { text-align: center; color: #868e96; padding: 30px 0; }
    .rm-page.hide-off tr.is-off { display: none; }
</style>

<div class="content-wrapper">
    <div class="card rm-page" id="rmPage">
        <div class="card-body pt-2">

            {{-- Phân xưởng: bấm tab = đổi phân xưởng đang chọn (giống menu trái) --}}
            <div class="rm-px-tabs">
                @foreach ($productions as $px)
                    <a class="rm-px-tab {{ $px->code === $currentPx ? 'active' : '' }}"
                        href="{{ route('switch', ['production_code' => $px->code, 'redirect' => route('pages.materData.room.list')]) }}"
                        title="{{ $px->active }} phòng đang hoạt động / {{ $px->total }} phòng">
                        <i class="fas fa-industry"></i>
                        <span>
                            <div class="px-code">{{ $px->code }}</div>
                            <div class="px-name">{{ $px->name }}</div>
                        </span>
                        <span class="px-count">{{ $px->active }}</span>
                    </a>
                @endforeach
            </div>

            <div class="rm-toolbar">
                @if ($auth_store)
                    <button class="btn btn-success btn-create" data-toggle="modal" data-target="#createModal">
                        <i class="fas fa-plus"></i> Thêm phòng
                    </button>
                @endif
                <div class="rm-search">
                    <i class="fas fa-search"></i>
                    <input type="search" class="form-control form-control-sm" id="rmSearch"
                        placeholder="Tìm mã, tên phòng, thiết bị, tổ, loại máy...">
                </div>
                <label><input type="checkbox" id="rmHideOff"> Ẩn phòng ngưng hoạt động</label>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="rmToggleAll">
                    <i class="fas fa-compress-alt"></i> <span>Thu gọn tất cả</span>
                </button>
                <span class="rm-summary">
                    <b>{{ $productions->firstWhere('code', $currentPx)->name ?? $currentPx }}</b>:
                    {{ $stageSections->count() }} công đoạn · {{ $totalActive }} phòng hoạt động
                    @if ($totalRooms > $totalActive)
                        · <span class="text-danger">{{ $totalRooms - $totalActive }} ngưng</span>
                    @endif
                </span>
            </div>

            {{-- Tóm tắt công đoạn: bấm để nhảy tới khối --}}
            <div class="rm-stage-strip">
                @foreach ($stageSections as $sec)
                    @php [$color] = $stageStyle[$sec->code] ?? ['#6c757d']; @endphp
                    <span class="rm-chip" style="--stage: {{ $color }}" data-target="stage-{{ $sec->code }}">
                        <span class="dot"></span>{{ $sec->name }} <b>{{ $sec->active }}</b>
                    </span>
                @endforeach
            </div>

            @forelse ($stageSections as $sec)
                @php
                    [$color, $icon] = $stageStyle[$sec->code] ?? ['#6c757d', 'fa-door-open'];
                    $isDGSC = $sec->code == \App\Support\Stage::PRIMARY_PACKAGING;
                    $isDGTC = $sec->code == \App\Support\Stage::SECONDARY_PACKAGING;
                    $hasMachine = in_array($sec->code, [5, 7], true);
                    $groups = $sec->rooms->pluck('production_group')->filter(fn ($g) => $g && $g !== 'NA')->countBy()->sortDesc();
                    $mainGroup = $groups->keys()->first();
                @endphp
                <div class="rm-stage" id="stage-{{ $sec->code }}" data-stage="{{ $sec->code }}" style="--stage: {{ $color }}">
                    <div class="rm-stage-head">
                        <div class="ico"><i class="fas {{ $icon }}"></i></div>
                        <div>
                            <div class="title">{{ $sec->name }}</div>
                            <div class="sub">Công đoạn {{ $sec->code }}@if ($groups->count()) · Tổ: {{ $groups->keys()->join(', ') }}@endif</div>
                        </div>
                        <div class="cnt">
                            <span class="rm-pill on" title="Đang hoạt động">{{ $sec->active }} phòng</span>
                            @if ($sec->rooms->count() > $sec->active)
                                <span class="rm-pill off" title="Ngưng hoạt động">{{ $sec->rooms->count() - $sec->active }} ngưng</span>
                            @endif
                        </div>
                        <div class="actions">
                            @if ($auth_store)
                                <button type="button" class="btn btn-sm btn-outline-success btn-create-in"
                                    data-stage="{{ $sec->code }}" data-group="{{ $mainGroup }}"
                                    title="Thêm phòng vào công đoạn {{ $sec->name }}">
                                    <i class="fas fa-plus"></i>
                                </button>
                            @endif
                            <i class="fas fa-chevron-down chev"></i>
                        </div>
                    </div>

                    <div class="rm-stage-body">
                        <table class="rm-table">
                            <thead>
                                <tr>
                                    <th class="c-idx">#</th>
                                    <th class="w-code">Mã Phòng</th>
                                    <th>Tên Phòng</th>
                                    <th>Thiết Bị Chính</th>
                                    <th class="c-num w-cap">Công Suất (ĐV/giờ)</th>
                                    @if ($hasMachine)
                                        <th class="w-machine">{{ $sec->code == 5 ? 'Loại Máy ĐH' : 'Loại Máy Ép Vỉ' }}</th>
                                    @endif
                                    @if ($isDGSC)
                                        <th class="w-link">Chuyển sang ĐGTC</th>
                                    @elseif ($isDGTC)
                                        <th class="w-link">Nhận từ ĐGSC</th>
                                    @endif
                                    <th class="w-group">Tổ Quản Lý</th>
                                    <th class="w-meta">Người Cập Nhật</th>
                                    <th class="c-act w-act">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sec->rooms as $data)
                                    @php
                                        $machine = $data->blister_type_code ? ($blisterTypeNames[$data->blister_type_code] ?? $data->blister_type_code) : null;
                                        $packTargets = $isDGSC ? $linksBySource->get($data->id, collect()) : collect();
                                        $packSources = $isDGTC ? $linksByTarget->get($data->id, collect()) : collect();
                                        $search = mb_strtolower(implode(' ', [$data->code, $data->name, $data->main_equiment_name,
                                            $data->production_group, $machine, (int) ($data->print_packaging ?? 0) ? 'phòng in bb' : '', $packTargets->pluck('target_code')->join(' '),
                                            $packSources->pluck('source_code')->join(' ')]));
                                    @endphp
                                    <tr class="{{ $data->active ? '' : 'is-off' }}" data-search="{{ $search }}">
                                        <td class="c-idx">{{ $loop->iteration }}</td>
                                        <td class="c-code">{{ $data->code }}</td>
                                        <td>
                                            {{ $data->name }}
                                            @if ((int) ($data->max_parallel ?? 1) > 1)
                                                <span class="rm-tag par" title="Số lô giữ phòng cùng lúc">{{ $parallelLabel($data->max_parallel) }}</span>
                                            @endif
                                            @if ((int) ($data->print_packaging ?? 0) === 1)
                                                <span class="rm-tag print" title="Phòng in BB: khai được định mức In Bao Bì">Phòng in BB</span>
                                            @endif
                                            @if (! $data->active)
                                                <span class="rm-tag off">Ngưng</span>
                                            @endif
                                        </td>
                                        <td>{!! filled($data->main_equiment_name) && $data->main_equiment_name !== 'NA' ? e($data->main_equiment_name) : '<span class="rm-muted">—</span>' !!}</td>
                                        <td class="c-num">{!! $data->capacity ? e(rtrim(rtrim(number_format($data->capacity, 2, ',', '.'), '0'), ',')) : '<span class="rm-muted">—</span>' !!}</td>
                                        @if ($hasMachine)
                                            <td>
                                                @if ($machine)
                                                    <span class="rm-tag machine">{{ $machine }}</span>
                                                @else
                                                    <span class="rm-muted">—</span>
                                                @endif
                                            </td>
                                        @endif
                                        @if ($isDGSC)
                                            <td>
                                                @php $packOnline = (int) ($data->secondary_online ?? 1) === 1; @endphp
                                                <span class="rm-tag {{ $packOnline ? 'online' : 'offline' }}"
                                                    title="{{ $packOnline ? 'Online: ĐGTC chạy song song với ĐGSC' : 'Offline: ĐGSC xong mới chuyển ra ĐGTC' }}">{{ $packOnline ? 'Online' : 'Offline' }}</span>
                                                @foreach ($packTargets as $lk)
                                                    <span class="rm-tag to" title="{{ $lk->target_name }}">{{ $lk->target_code }}</span>
                                                @endforeach
                                                @if ($data->active)
                                                    <button type="button" class="btn btn-sm btn-outline-primary btn-pack-link py-0 px-1"
                                                        title="Chọn khu ĐGTC nhận hàng từ phòng này"
                                                        data-id="{{ $data->id }}" data-code="{{ $data->code }}" data-name="{{ $data->name }}"
                                                        data-targets="{{ $packTargets->pluck('target_room_id')->implode(',') }}"
                                                        data-online="{{ (int) ($data->secondary_online ?? 1) }}"
                                                        {{ $auth_update }}>
                                                        <i class="fas fa-link"></i>
                                                    </button>
                                                @endif
                                            </td>
                                        @elseif ($isDGTC)
                                            <td>
                                                @forelse ($packSources as $lk)
                                                    <span class="rm-tag from">{{ $lk->source_code }}</span>
                                                @empty
                                                    <span class="rm-muted">—</span>
                                                @endforelse
                                            </td>
                                        @endif
                                        <td>{{ $data->production_group }}</td>
                                        <td class="c-meta">
                                            {{ $data->prepareBy }}
                                            @if ($data->updated_at ?? $data->created_at)
                                                <br>{{ \Carbon\Carbon::parse($data->updated_at ?? $data->created_at)->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td class="c-act rm-actions">
                                            <button type="button" class="btn btn-warning btn-edit" title="Sửa"
                                                data-id="{{ $data->id }}"
                                                data-code="{{ $data->code }}"
                                                data-name="{{ $data->name }}"
                                                data-stage_code="{{ $data->stage_code }}"
                                                data-production_group="{{ $data->production_group }}"
                                                data-capacity="{{ $data->capacity }}"
                                                data-main_equiment_name="{{ $data->main_equiment_name }}"
                                                data-blister_type_code="{{ $data->blister_type_code }}"
                                                data-max_parallel="{{ $data->max_parallel ?? 1 }}"
                                                data-print_packaging="{{ (int) ($data->print_packaging ?? 0) }}"
                                                data-toggle="modal" data-target="#updateModal" {{ $auth_update }}>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form class="form-deActive" action="{{ route('pages.materData.room.deActive') }}" method="post">
                                                @csrf
                                                <input type="hidden" name="id" value="{{ $data->id }}">
                                                <input type="hidden" name="active" value="{{ $data->active }}">
                                                <button type="submit" class="btn {{ $data->active ? 'btn-danger' : 'btn-success' }}"
                                                    title="{{ $data->active ? 'Vô hiệu hoá' : 'Kích hoạt lại' }}"
                                                    data-active="{{ $data->active }}"
                                                    data-name="{{ $data->code . ' - ' . $data->name }}" {{ $auth_deActive }}>
                                                    <i class="fas {{ $data->active ? 'fa-lock' : 'fa-unlock' }}"></i>
                                                </button>
                                            </form>
                                            <button class="btn btn-info btn-history position-relative" data-id="{{ $data->id }}" title="Lịch sử thay đổi">
                                                <i class="fas fa-history"></i>
                                                @if (isset($historyCounts[$data->id]))
                                                    <span class="badge badge-danger rm-hist-badge">{{ $historyCounts[$data->id]->total }}</span>
                                                @endif
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="rm-empty">
                    <i class="fas fa-door-closed fa-2x mb-2"></i><br>
                    Phân xưởng chưa có phòng nào.
                </div>
            @endforelse

            <div class="rm-empty d-none" id="rmNoResult">
                <i class="fas fa-search fa-2x mb-2"></i><br>
                Không có phòng phù hợp bộ lọc.
            </div>
        </div>
    </div>
</div>


<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>

@if (session('error'))
    <script>
        Swal.fire({ title: 'Lỗi!', text: @json(session('error')), icon: 'error' });
    </script>
@endif

@if (session('success'))
    <script>
        Swal.fire({
            title: 'Thành công!',
            text: @json(session('success')),
            icon: 'success',
            timer: 2000, // tự đóng sau 2 giây
            showConfirmButton: false
        });
    </script>
@endif

<script>
    $(document).ready(function() {
        document.body.style.overflowY = "auto";
        const page = $('#rmPage');

        // Đẩy nội dung xuống dưới topNAV (fixed-top), chiều cao topNAV đổi theo cỡ chữ / thu phóng trình duyệt
        function fitUnderTopNav() {
            const nav = $('nav.main-header.fixed-top');
            if (nav.length) page.css('padding-top', Math.ceil(nav.outerHeight()) + 12);
        }
        fitUnderTopNav();
        $(window).on('resize', fitUnderTopNav);
        const STORE_COLLAPSED = 'room_list_collapsed';
        const STORE_HIDE_OFF = 'room_list_hide_off';

        // ---- Thu gọn / mở khối công đoạn (nhớ theo trình duyệt) ----
        let collapsed = [];
        try { collapsed = JSON.parse(localStorage.getItem(STORE_COLLAPSED) || '[]'); } catch (e) {}
        $('.rm-stage').each(function() {
            if (collapsed.includes(String($(this).data('stage')))) $(this).addClass('collapsed');
        });

        function saveCollapsed() {
            const list = $('.rm-stage.collapsed').map(function() { return String($(this).data('stage')); }).get();
            localStorage.setItem(STORE_COLLAPSED, JSON.stringify(list));
            const allCollapsed = $('.rm-stage').length && $('.rm-stage:not(.collapsed)').length === 0;
            $('#rmToggleAll span').text(allCollapsed ? 'Mở tất cả' : 'Thu gọn tất cả');
            $('#rmToggleAll i').attr('class', allCollapsed ? 'fas fa-expand-alt' : 'fas fa-compress-alt');
        }
        saveCollapsed();

        $('.rm-stage-head').on('click', function(e) {
            if ($(e.target).closest('button').length) return;
            $(this).closest('.rm-stage').toggleClass('collapsed');
            saveCollapsed();
        });

        $('#rmToggleAll').on('click', function() {
            const anyOpen = $('.rm-stage:not(.collapsed)').length > 0;
            $('.rm-stage').toggleClass('collapsed', anyOpen);
            saveCollapsed();
        });

        $('.rm-chip').on('click', function() {
            const sec = $('#' + $(this).data('target'));
            sec.removeClass('collapsed');
            saveCollapsed();
            sec[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        // ---- Ẩn phòng ngưng hoạt động ----
        $('#rmHideOff').prop('checked', localStorage.getItem(STORE_HIDE_OFF) === '1').on('change', function() {
            localStorage.setItem(STORE_HIDE_OFF, this.checked ? '1' : '0');
            applyFilter();
        });

        // ---- Tìm kiếm: lọc dòng, ẩn khối không còn dòng nào ----
        function applyFilter() {
            const q = $('#rmSearch').val().trim().toLowerCase();
            const hideOff = $('#rmHideOff').is(':checked');
            page.toggleClass('hide-off', hideOff);
            let anyVisible = false;
            $('.rm-stage').each(function() {
                const sec = $(this);
                let shown = 0;
                sec.find('tbody tr').each(function() {
                    const row = $(this);
                    const match = !q || String(row.data('search')).includes(q);
                    row.toggle(match);
                    if (match && !(hideOff && row.hasClass('is-off'))) shown++;
                });
                sec.toggle(shown > 0 || (!q && !hideOff));
                sec.toggleClass('searching', !!q);
                if (shown > 0) anyVisible = true;
            });
            $('#rmNoResult').toggleClass('d-none', anyVisible || $('.rm-stage').length === 0);
        }
        $('#rmSearch').on('input', applyFilter);
        applyFilter();

        // ---- Sửa phòng ----
        $('.btn-edit').click(function() {
            const button = $(this);
            const modal = $('#updateModal');
            modal.find('input[name="id"]').val(button.data('id'));
            modal.find('input[name="code"]').val(button.data('code'));
            modal.find('input[name="name"]').val(button.data('name'));
            modal.find('select[name="stage_code"]').val(button.data('stage_code'));
            modal.find('select[name="production_group"]').val(button.data('production_group'));
            modal.find('input[name="main_equiment_name"]').val(button.data('main_equiment_name'));
            modal.find('input[name="capacity"]').val(button.data('capacity'));
            modal.find('select[name="blister_type_code"]').val(button.data('blister_type_code'));
            modal.find('select[name="max_parallel"]').val(String(button.data('max_parallel') || 1));
            modal.find('input[type="checkbox"][name="print_packaging"]').prop('checked', String(button.data('print_packaging')) === '1');
            roomMachineTypeToggle('update', button.data('stage_code'));
        });

        // ---- Thêm phòng ngay trong khối công đoạn: chọn sẵn Công Đoạn + Tổ Quản Lý hay gặp nhất của khối ----
        $('.btn-create-in').on('click', function() {
            const modal = $('#createModal');
            modal.find('#create_stage_code').val(String($(this).data('stage'))).trigger('change');
            const group = $(this).data('group');
            if (group) modal.find('select[name="production_group"]').val(group);
            modal.modal('show');
        });

        // ---- Liên kết ĐGSC → ĐGTC: tick các khu ĐGTC đang liên kết rồi mở hộp thoại ----
        page.on('click', '.btn-pack-link', function() {
            const button = $(this);
            const modal = $('#packLinkModal');
            const targets = String(button.data('targets') || '').split(',').filter(Boolean);
            modal.find('input[name="source_room_id"]').val(button.data('id'));
            modal.find('.pack-link-source').text(button.data('code') + ' - ' + button.data('name'));
            modal.find('input[name="target_room_ids[]"]').each(function() {
                this.checked = targets.includes(String(this.value));
            });
            modal.find('input[name="secondary_online"][value="' + (String(button.data('online')) === '0' ? '0' : '1') + '"]').prop('checked', true);
            modal.modal('show');
        });

        // ---- Vô hiệu / kích hoạt ----
        $('.form-deActive').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            const btn = $(form).find('button[type="submit"]');
            const title = btn.data('active')
                ? 'Bạn chắc chắn muốn vô hiệu hóa phòng sản xuất?'
                : 'Bạn chắc chắn muốn phục hồi phòng sản xuất?';
            Swal.fire({
                title: title,
                text: ` ${btn.data('name')}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
</script>

<script>
    $(document).ready(function() {
        $('.btn-history').off('click').on('click', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('pages.materData.room.history') }}",
                type: "GET",
                data: { id: id },
                success: function(res) {
                    var tbody = $('#data_table_history_body');
                    tbody.empty();
                    var cell = function(v) {
                        return '<td class="text-center align-middle">' + (v !== null && v !== undefined ? $('<div>').text(v).html() : '') + '</td>';
                    };
                    var fields = ['active', 'code', 'name', 'main_equiment_name', 'capacity', 'stage_code', 'blister_type_code', 'print_packaging', 'production_group', 'deparment_code'];
                    var current = res.current;
                    if (current) {
                        var html = '<tr style="background-color: #e8f4f8; font-weight: bold;">';
                        html += '<td class="text-center align-middle">Hiện Hành</td>';
                        html += cell(current.created_by || current.prepareBy || current.prepared_by || '');
                        fields.forEach(function(f) { html += cell(current[f]); });
                        tbody.append(html + '</tr>');
                    }
                    if (res.history.length === 0) {
                        tbody.append('<tr><td colspan="100%" class="text-center align-middle">Chưa có lịch sử thay đổi</td></tr>');
                    } else {
                        res.history.forEach(function(item) {
                            var html = '<tr>';
                            html += cell(item.updated_at ? item.updated_at : item.created_at);
                            html += cell(item.created_by || item.prepareBy || item.prepared_by || '');
                            fields.forEach(function(f) { html += cell(item[f]); });
                            tbody.append(html + '</tr>');
                        });
                    }
                    $('#historyModal').modal('show');
                },
                error: function() {
                    Swal.fire('Lỗi', 'Không thể lấy lịch sử thay đổi', 'error');
                }
            });
        });
    });
</script>
