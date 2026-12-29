<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('assets/vendor/select2/select2.min.css') }}" rel="stylesheet" />
<link rel="stylesheet" href="{{ asset('assets/plugins/local_cdn/flatpickr.min.css') }}">
<link href="{{ asset('assets/plugins/nouislider/nouislider.min.css') }}" rel="stylesheet" />
<style>
    /* Slider Styling */
    .time-slider .noUi-handle {
        width: 14px !important;
        height: 14px !important;
        right: -7px !important;
        top: -5px !important;
        border-radius: 50% !important;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.4) !important;
        border: 2px solid #fff !important;
        background: #555 !important;
        cursor: grab;
    }

    .time-slider .noUi-handle:active {
        cursor: grabbing;
    }

    .time-slider .noUi-handle::before,
    .time-slider .noUi-handle::after {
        display: none !important;
    }

    .time-slider {
        border: none !important;
        background: #e9ecef !important;
        height: 4px !important;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1) !important;
        margin-top: 5px;
    }

    .shift-1-slider .noUi-connect {
        background: #007bff !important;
    }

    .shift-2-slider .noUi-connect {
        background: #28a745 !important;
    }

    .shift-3-slider .noUi-connect {
        background: #dc3545 !important;
    }
</style>

<style>
    @keyframes blink {
        0% {
            opacity: 1;
        }

        50% {
            opacity: 0.3;
        }

        100% {
            opacity: 1;
        }
    }

    .blink-animation {
        animation: blink 1s infinite;
    }

    :root {
        --primary-gold: #007bff;
        --light-gold: #e7f3ff;
        --border-color: #ddd;
    }

    .content-wrapper {

        background-color: #f4f6f9;
        height: calc(100vh);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .table-container {
        flex: 1;
        overflow: auto;
        padding: 0;
        background: #fff;
        position: relative;
    }

    /* Sidebar Styles */
    .main-content-layout {
        display: flex;
        flex: 1;
        overflow: hidden;
        position: relative;
    }

    .personnel-sidebar {
        width: 350px;
        background: #fff;
        border-left: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        transition: all 0.3s ease;
        z-index: 100;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1);
    }

    .personnel-sidebar.collapsed {
        width: 0;
        margin-right: -350px;
        opacity: 0;
    }

    .sidebar-toggle-btn {
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
        z-index: 101;
        background: #003A4F;
        color: white;
        border: none;
        padding: 15px 5px;
        border-radius: 8px 0 0 8px;
        cursor: pointer;
        transition: right 0.3s ease;
    }

    .sidebar-toggle-btn:hover {
        background: #005a7a;
    }

    .sidebar-toggle-btn.active {
        right: 350px;
    }

    .shift-badge {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: white;
        font-size: 0.8rem;
    }

    .shift-c1 {
        background-color: #007bff;
    }

    .shift-c2 {
        background-color: #28a745;
    }

    .shift-c3 {
        background-color: #dc3545;
    }

    .shift-c4 {
        background-color: #6f42c1;
    }

    .shift-hc {
        background-color: #ffc107;
        color: black;
    }

    .shift-p {
        background-color: #6c757d;
    }

    .selected-for-drag {
        background-color: #d1ecf1 !important;
        border-left: 3px solid #0c5460 !important;
    }

    .room-row:has(.btn-save-room.is-dirty) .btn-clone-row,
    .room-row:has(.btn-save-room.btn-warning) .btn-clone-row,
    .room-row:has(.btn-save-room.is-dirty) .btn-clone-shift,
    .room-row:has(.btn-save-room.btn-warning) .btn-clone-shift {
        display: none !important;
    }

    .table-assignment {
        border-collapse: separate;
        border-spacing: 0;
        background: #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        table-layout: fixed;
        width: max-content;
        min-width: 100%;
    }

    .table-assignment thead th {
        position: sticky;
        top: -1px;
        z-index: 10;
        background-color: #c5c500 !important;
        color: #fff;
        font-weight: bold;
        text-align: center;
        border: 1px solid #aaa !important;
        padding: 10px 5px;
        font-size: 0.95rem;
    }

    .table-assignment tbody td {
        border: 1px solid var(--border-color) !important;
        vertical-align: top !important;
        padding: 0 !important;
    }

    .room-name-cell {
        background-color: #fff;
        font-weight: bold;
        text-align: center;
        padding: 10px !important;
    }

    .theory-cell {
        background-color: var(--light-gold);
        font-size: 0.85rem;
        padding: 10px !important;
        position: relative;
    }

    .off-stream-row,
    .off-stream-row .room-name-cell,
    .off-stream-row .theory-cell,
    .off-stream-row .assignment-inner-table td {
        background-color: #fa9898 !important;
    }

    .btn-copy-theory {
        position: absolute;
        right: 5px;
        top: 50%;
        transform: translateY(-50%);
        background: #007bff;
        color: white;
        border: none;
        border-radius: 3px;
        padding: 2px 6px;
        font-size: 0.75rem;
        cursor: pointer;
        opacity: 0.7;
        transition: opacity 0.2s;
    }

    .job-desc {
        min-height: 80px;
        padding: 10px;
        border: 1px solid #c0daf5;
        border-radius: 4px;
        background-color: #fff;
        text-align: left;
        white-space: pre-wrap;
        font-size: 1rem;
        font-weight: bold;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .job-desc.active-target {
        border-color: #007bff;
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
    }

    .job-desc * {
        font-family: inherit !important;
        font-size: inherit !important;
        color: inherit !important;
        background-color: transparent !important;
        line-height: inherit !important;
    }

    /* Cảnh báo NV chưa được khai báo sản phẩm của lô trong ô Hoạt động (Nhân sự - Sản phẩm) */
    .product-auth-warn {
        margin-top: 4px;
        padding: 4px 8px;
        border-left: 3px solid #fd7e14;
        border-radius: 3px;
        background: #fff4e5;
        color: #8a4b00;
        font-size: 0.75rem;
        line-height: 1.35;
        text-align: left;
    }

    .product-auth-warn .paw-title {
        font-weight: 600;
    }

    /* Nút [+] thêm lô từ lịch phòng, góc trên phải ô Hoạt động */
    .btn-add-lot {
        position: absolute;
        top: 6px;
        right: 8px;
        z-index: 2;
        padding: 0 6px;
        font-size: 0.75rem;
        line-height: 1.6;
    }

    .job-desc.has-add-lot {
        padding-right: 34px;
    }

    /* Nút × nổi để xoá một dòng lô (đặt lên dòng đang rê chuột) */
    #pi-del-btn {
        position: absolute;
        z-index: 1050;
        width: 20px;
        height: 20px;
        padding: 0;
        border: none;
        border-radius: 50%;
        background: #dc3545;
        color: #fff;
        font-size: 0.7rem;
        line-height: 20px;
        text-align: center;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
        cursor: pointer;
    }

    .job-desc[contenteditable="true"] .plan-item:hover {
        background-color: #fff5f5 !important;
    }

    /* Dòng lô (chép >> hoặc thêm [+]): không sửa chữ được (contenteditable=false), chỉ xoá cả dòng */
    .job-desc .plan-item[contenteditable="false"] {
        cursor: default;
        border-left: 3px solid #90caf9 !important;
        padding-left: 4px;
        margin: 1px 0;
    }

    #add-lot-table td {
        vertical-align: middle;
    }

    #add-lot-table td.add-lot-actions {
        white-space: nowrap;
    }

    #add-lot-table .btn-pick-lot,
    #add-lot-table .btn-picked {
        padding: 1px 8px;
        font-size: 0.75rem;
    }

    #add-lot-table tr.lot-past td {
        color: #9e9e9e;
    }

    #add-lot-table tr.in-day td,
    .add-lot-legend {
        background: #e3f2fd;
    }

    .add-lot-legend {
        display: inline-block;
        width: 22px;
        height: 10px;
        border: 1px solid #90caf9;
        vertical-align: middle;
    }

    /* Badge sau dòng lô trong ô Hoạt động: vẽ bằng ::after nên không thành chữ khi lưu / xuất Excel */
    .job-desc .paw-flag::after {
        content: "⚠ Nhân viên chưa được đào tạo sản phẩm";
        display: inline-block;
        margin-left: 6px;
        padding: 0 7px;
        border-radius: 8px;
        background: #fd7e14;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 600;
        line-height: 1.6;
        vertical-align: middle;
        white-space: nowrap;
    }

    .product-auth-warn .paw-code {
        color: #a0522d;
        font-family: monospace;
    }

    .btn-save-room.is-dirty {
        background-color: #ffc107 !important;
        border-color: #ffc107 !important;
        color: #000 !important;
    }

    .personnel-label {
        width: 22px;
        height: 22px;
        background-color: #003A4F;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
        margin-right: 8px;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    }

    .btn-copy-theory:hover {
        opacity: 1;
    }

    .assignment-inner-table {
        width: 100%;
        margin-bottom: 0;
        border: none;
        table-layout: fixed;
    }

    .assignment-inner-table td {
        border: none !important;
        border-bottom: 1px solid var(--border-color) !important;
        padding: 5px !important;
        vertical-align: top !important;
    }

    .assignment-inner-table tr:last-child td {
        border-bottom: none !important;
    }

    .form-control-sm {
        border-radius: 2px;
        border: 1px solid #ccc;
    }

    .select2-container--default .select2-selection--single {
        height: 31px !important;
        border-radius: 2px !important;
        border: 1px solid #ccc !important;
    }

    .btn-add-shift {
        color: #28a745;
        cursor: pointer;
        font-size: 1.0rem;
        margin-left: 10px;
    }

    .btn-remove-shift {
        color: #dc3545;
        cursor: pointer;
        font-size: 1rem;
    }

    /* Tùy chỉnh Select2 Multiple hiển thị xuống dòng và chữ đen */
    .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-direction: column !important;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        display: block !important;
        width: 95% !important;
        float: none !important;
        color: #000 !important;
        background-color: #f1f3f4 !important;
        border: 1px solid #ccc !important;
        margin: 2px 0 !important;
        padding: 2px 8px !important;
        font-size: 13px !important;
    }

    .btn-sync-person-time {
        color: #e0a800;
        text-decoration: none !important;
        font-size: 0.8rem;
        padding: 1px 5px;
        border: 1px solid #e0a800;
        border-radius: 3px;
        line-height: 1.2;
    }

    .btn-sync-person-time:hover {
        color: #fff;
        background: #e0a800;
    }

    .btn-add-person {
        color: #007bff;
        text-decoration: none !important;
        font-weight: bold;
        font-size: 0.9rem;
        padding: 2px 5px;
    }

    .job-desc:empty:before {
        content: attr(placeholder);
        color: #adb5bd;
        font-style: italic;
    }

    .theory-cell .btn-copy-theory {
        display: none;
    }

    .plan-item:hover .btn-copy-plan {
        display: block !important;
    }

    .draggable-person {
        cursor: grab;
        user-select: none;
    }

    .draggable-person:active {
        cursor: grabbing;
    }

    .personnel-container.drag-over {
        background-color: #e7f3ff !important;
        border: 2px dashed #007bff !important;
        min-height: 40px;
    }

    .personnel-row.shift-mismatch {
        background-color: #ffe8cc !important;
    }

    /* Icon xem lịch sử chỉnh giờ công tác, đặt cuối thanh trượt thời gian */
    .btn-time-history:hover {
        color: #007bff !important;
        opacity: 1 !important;
    }

    /* Styles for assigned personnel in sidebar */
    .draggable-person.person-assigned {
        opacity: 0.6;
    }

    .draggable-person.person-assigned::after {
        display: none;
    }

    .person-assigned-c1 {
        background-color: rgba(40, 167, 69, 0.15) !important;
        border-left: 4px solid #28a745 !important;
    }

    .person-assigned-c2 {
        background-color: rgba(0, 123, 255, 0.15) !important;
        border-left: 4px solid #007bff !important;
    }

    .person-assigned-c3 {
        background-color: rgba(220, 53, 69, 0.15) !important;
        border-left: 4px solid #dc3545 !important;
    }

    .person-assigned-hc {
        background-color: rgba(255, 193, 7, 0.15) !important;
        border-left: 4px solid #ffc107 !important;
    }

    .person-assigned-khác {
        background-color: rgba(108, 117, 125, 0.15) !important;
        border-left: 4px solid #6c757d !important;
    }

    .theory-col {
        display: none;
    }

    .overlap-warning .select2-container--default .select2-selection--single {
        border-color: #dc3545 !important;
        background-color: #ffe6e6 !important;
    }

    /* Giờ nhân sự dùng <input type="time"> chỉ đọc, hiển thị như chữ thường,
       để trình duyệt định dạng 12h/24h giống hệt ô giờ ca */
    .time-display .time-display-range {
        white-space: nowrap;
    }

    .time-display .time-display-field {
        display: inline-block;
        width: auto;
        height: auto;
        padding: 0;
        margin: 0;
        border: 0;
        background: transparent;
        font: inherit;
        color: inherit;
        line-height: inherit;
        vertical-align: baseline;
        pointer-events: none;
    }

    .time-display .time-display-field::-webkit-calendar-picker-indicator {
        display: none;
    }

    .time-display .time-display-field::-webkit-datetime-edit,
    .time-display .time-display-field::-webkit-datetime-edit-fields-wrapper,
    .time-display .time-display-field::-webkit-datetime-edit-hour-field,
    .time-display .time-display-field::-webkit-datetime-edit-minute-field,
    .time-display .time-display-field::-webkit-datetime-edit-ampm-field,
    .time-display .time-display-field::-webkit-datetime-edit-text {
        padding: 0;
    }

    /* Chrome chừa ~0.5em trống cuối ô time, bù bên phải dấu "-" cho cân */
    .time-display .time-display-sep {
        padding-right: 0.5em;
    }
</style>
@php
    $production_code = session('user')['production_code'];
    $reportedDateObj = \Carbon\Carbon::parse($reportedDate)->startOfDay();
    $todayObj = \Carbon\Carbon::today();
    // Cho phép chỉnh sửa dữ liệu của ngày hôm nay và 1 ngày trước đó (hôm qua)
    $isPastDate = $reportedDateObj->lt($todayObj->copy()->subDay(1));
    $hasEditPermission = user_has_permission(session('user')['userId'], 'production_assignment', 'boolean');
    $hasAuthorizeOvertime = user_has_permission(session('user')['userId'], 'Authorize_overtime', 'boolean');
    $hasEoSync = user_has_permission(session('user')['userId'], 'e-o_synchronization', 'boolean');
    $canEdit = $hasEditPermission && !$isPastDate && (!empty($group_code) || $production_code != 'PXV1');
@endphp

<div class="content-wrapper">
    <div class="content-header py-2 px-3" style="margin-top: 60px;">
        <div class="d-flex justify-content-between align-items-center">
            <form action="{{ route('pages.assignment.production.index') }}" method="GET" class="form-inline">
                <span class="mr-2 font-weight-bold">Tổ:</span>
                <select name="group_code" class="form-control form-control-sm mr-4 shadow-sm"
                    style="border: 2px solid #003A4F" onchange="this.form.submit()"
                    {{ $isLocked || $production_code != 'PXV1' ? 'disabled' : '' }}>
                    <option value="">-- Tất cả --</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->group_code }}" {{ $group_code == $g->group_code ? 'selected' : '' }}>
                            {{ $g->production_group }}</option>
                    @endforeach
                </select>

                <span class="mr-2 font-weight-bold">Chọn Ngày:</span>
                <input type="date" name="reportedDate" value="{{ $reportedDate }}"
                    class="form-control form-control-sm shadow-sm" style="border: 2px solid #003A4F"
                    onchange="this.form.submit()">
            </form>

            <div class="d-flex align-items-center">
                @if ($hasAuthorizeOvertime)
                    {{-- Nút luôn được render; JS sẽ ẩn/hiện và đổi nhãn tuỳ theo lịch đã duyệt hay cần duyệt lại --}}
                    <button class="btn btn-sm btn-warning shadow-sm ml-2" id="btn-approve-overtime"
                        style="display:none;" title="Chấp Nhân Vượt Trần Chính Sách Tăng ca ">
                        <i class="fas fa-check-circle"></i> <span class="approve-ot-label">Chấp Nhân Tăng ca</span>
                    </button>
                @endif
                @if (trim($production_code) === 'PXV1')
                    <button class="btn btn-sm btn-outline-secondary shadow-sm ml-2" id="btn-overtime-history"
                        title="Lịch sử duyệt giờ tăng ca của các tổ">
                        <i class="fas fa-history"></i> Lịch sử duyệt TC
                    </button>
                @endif
                <a class="btn btn-sm btn-outline-primary shadow-sm ml-2"
                    href="{{ route('pages.assignment.production.weekly') }}?group_code={{ $group_code }}&reportedDate={{ $reportedDate }}"
                    title="Xem lịch công tác cả tuần">
                    <i class="fas fa-calendar-week"></i> Xem theo tuần
                </a>
                <button class="btn btn-sm btn-secondary shadow-sm ml-2" id="btn-view-report"
                    title="Xem báo cáo tình hình nhân sự hiện tại">
                    <i class="fas fa-chart-bar"></i> Xem báo cáo
                </button>
                <button class="btn btn-sm btn-success shadow-sm ml-2" id="btn-export-excel"
                    title="Xuất file Excel lịch công tác">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </button>

                @if ($canEdit)
                    <button class="btn btn-sm btn-success shadow-sm ml-2" id="btn-add-custom-task">
                        <i class="fas fa-plus"></i> Thêm Công Tác Khác
                    </button>
                    <button class="btn btn-sm btn-info shadow-sm ml-2" id="btn-auto-assign"
                        title="Sắp xếp tự động nhân sự cho các phòng">
                        <i class="fas fa-robot"></i> Tự động phân công
                    </button>
                    <button class="btn btn-sm btn-primary shadow-sm ml-2" id="btn-save-all">
                        <i class="fas fa-save"></i> Lưu toàn bộ lịch
                    </button>
                @endif
                <button class="btn btn-sm btn-info shadow-sm ml-2" id="btn-toggle-theory"
                    title="Ẩn/Hiện cột Lịch Lý Thuyết">
                    <i class="fas fa-eye"></i>
                </button>

                <button class="btn btn-sm btn-dark shadow-sm ml-2" id="btn-print-schedule" title="In lịch công tác"
                    data-url="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('pages.assignment.production.public', now()->addHours(12), [
                        'production_code' => $production_code,
                        'group_code' => $group_code,
                        'reportedDate' => $reportedDate,
                        'print' => 1,
                    ]) }}">
                    <i class="fas fa-print"></i> In Lịch
                </button>
            </div>
        </div>
        <div id="overtimePolicyBadgeContainer"
            style="display:none; padding: 4px 12px 4px 12px; background: #fff3cd; border-top: 1px solid #ffc107; flex-wrap: wrap; gap: 4px; margin-top: 5px;">
        </div>
    </div>

    <div class="main-content-layout">
        <div class="table-container">
            <table class="table table-assignment">
                <thead>
                    <tr>
                        <th style="width: 100px">Phòng / Thiết Bị</th>
                        <th style="width: 150px" class="theory-col">Lịch Lý Thuyết</th>
                        <th style="width: 100px">Ca / SL</th>
                        <th style="width: 250px">Nhân sự</th>
                        <th style="width: 350px">Hoạt Động</th>
                        {{-- <th style="width: 150px">Chi Tiết Công Việc</th> --}}
                        <th style="width: 60px">Hủy</th>
                        <th style="width: 60px" class="text-center">Lưu</th>
                        {{-- <th style="width: 200px">Báo cáo hoạt động</th> --}}
                    </tr>
                </thead>
                <tbody id="main-assignment-tbody">
                    @foreach ($tasks as $task)
                        <tr class="room-row {{ $task->assignments->first()->off_stream ?? 0 ? 'off-stream-row' : '' }}"
                            data-sp-id="{{ $task->sp_id ?: (count($task->assignments) > 0 ? 'EXT_EXISTING_' . $task->assignments[0]->id : '') }}"
                            data-room-id="{{ $task->room_id ?? ($task->room_name !== 'Công tác khác' ? $task->room_name : '') }}"
                            data-group-code="{{ $task->group_code }}"
                            data-n1="{{ $task->number_of_employes_on_sheet1 }}"
                            data-n2="{{ $task->number_of_employes_on_sheet2 }}"
                            data-n3="{{ $task->number_of_employes_on_sheet3 }}"
                            data-n4="{{ $task->number_of_employes_on_sheet4 }}"
                            data-nr="{{ $task->number_of_employes_on_sheet_regular }}">
                            <td class="room-name-cell">
                                @if (!$task->room_id || str_starts_with($task->sp_id, 'EXT_'))
                                    <div class="mb-1 text-primary font-weight-bold" style="font-size: 11px;">Công tác
                                        khác</div>
                                    <input type="text" list="room-list-options"
                                        class="form-control form-control-sm room-select-custom mb-2"
                                        value="{{ $task->room_name !== 'Công tác khác' ? $task->room_name : '' }}"
                                        placeholder="-- Vị trí công tác --">
                                @else
                                    <div><b>{{ $task->room_code }}</b></div>
                                    <div>{{ $task->room_name }}</div>
                                    @if (!empty($task->main_equiment_name))
                                        <div class="text-muted" style="font-size: 0.85em;">
                                            {{ $task->main_equiment_name }}
                                        </div>
                                    @endif
                                @endif
                                <div class="suggestion-container mt-2"></div>
                                <div class="mt-2 text-center">
                                    <button class="btn btn-outline-success btn-circle btn-add-shift mb-1"
                                        title="Thêm ca làm việc" {{ !$canEdit ? 'disabled' : '' }}>
                                        <i class="fas fa-plus"></i> Thêm Ca
                                    </button>
                                    <br>
                                    <button class="btn btn-outline-info btn-circle btn-clone-row"
                                        title="Nhân bản toàn bộ ca" {{ !$canEdit ? 'disabled' : '' }}>
                                        <i class="fas fa-copy"></i>
                                    </button>
                                    {{-- Cùng quyền với slider giờ từng nhân viên ($canEdit): không có quyền thì hiện mờ, không bấm được --}}
                                    <br>
                                    <a href="javascript:void(0)"
                                        class="btn-sync-person-time mt-1 d-inline-block {{ !$canEdit ? 'disabled' : '' }}"
                                        title="Đồng bộ giờ nhân sự theo giờ ca (mọi ca của phòng)"
                                        style="{{ !$canEdit ? 'opacity: 0.6; pointer-events: none;' : '' }}"><i
                                            class="fas fa-user-clock"></i></a>
                                </div>
                                @if (!$task->room_id || str_starts_with($task->sp_id, 'EXT_'))
                                    @php
                                        $uniqueOsId = $task->room_id
                                            ? 'os_' . $task->room_id
                                            : 'os_ext_' . ($task->sp_id ?: rand(1000, 9999));
                                    @endphp
                                    <div class="custom-control custom-checkbox mt-2 text-center">
                                        <input type="checkbox" class="custom-control-input off-stream-check"
                                            id="{{ $uniqueOsId }}"
                                            {{ $task->assignments->first()->off_stream ?? 0 ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="{{ $uniqueOsId }}"
                                            style="font-size: 11px; cursor: pointer;">Không chính qui</label>
                                    </div>
                                @endif
                            </td>
                            <td class="theory-cell text-left position-relative theory-col">
                                <div class="theory-content">{!! $task->theory_display !!}</div>
                                @if ($task->theory_display != '<span class="text-muted italic">Không có lịch</span>')
                                    <button class="btn btn-xs btn-outline-primary btn-copy-theory-all mt-2"
                                        title="Chép toàn bộ" style="font-size: 10px; padding: 2px 6px;"
                                        {{ !$canEdit ? 'disabled' : '' }}>
                                        >>>
                                    </button>
                                @endif
                            </td>
                            <td colspan="4" class="p-0">
                                <table class="assignment-inner-table">
                                    <tbody class="assignment-container">
                                        @forelse($task->assignments as $assignment)
                                            @if ($assignment->is_foreign ?? false)
                                                @continue
                                            @endif
                                            <tr class="assignment-item {{ $assignment->is_foreign ?? false ? 'foreign-assignment' : '' }}"
                                                data-id="{{ $assignment->id }}"
                                                data-stage-group="{{ $assignment->stage_groups_code ?? '' }}"
                                                data-theory-start="{{ $task->theory_start }}"
                                                data-theory-end="{{ $task->theory_end }}">
                                                <td style="width: 100px">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <select class="form-control form-control-sm shift-select mb-1"
                                                            {{ !$canEdit ? 'disabled' : '' }}>
                                                            <option value="1"
                                                                {{ $assignment->Sheet == 1 ? 'selected' : '' }}>1
                                                            </option>
                                                            <option value="2"
                                                                {{ $assignment->Sheet == 2 ? 'selected' : '' }}>2
                                                            </option>
                                                            <option value="3"
                                                                {{ $assignment->Sheet == 3 ? 'selected' : '' }}>3
                                                            </option>
                                                            <option value="6"
                                                                {{ $assignment->Sheet == 6 ? 'selected' : '' }}>4
                                                            </option>
                                                            <option value="4"
                                                                {{ $assignment->Sheet == 4 ? 'selected' : '' }}>HC
                                                            </option>
                                                            <option value="5"
                                                                {{ $assignment->Sheet == 5 ? 'selected' : '' }}>Khác
                                                            </option>
                                                        </select>
                                                        <input type="time"
                                                            class="form-control form-control-sm start-time-input mb-1"
                                                            value="{{ $assignment->start_time_display }}"
                                                            {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                        <input type="time"
                                                            class="form-control form-control-sm end-time-input mb-1"
                                                            value="{{ $assignment->end_time_display }}"
                                                            {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                        <div class="input-group input-group-sm">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"><i
                                                                        class="fas fa-users"></i></span>
                                                            </div>
                                                            <input type="number"
                                                                class="form-control person-count-input"
                                                                value="{{ $assignment->number_of_employes ?? 1 }}"
                                                                min="1" title="Số lượng nhân sự cần"
                                                                {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                        </div>
                                                        <div class="input-group input-group-sm mt-1"
                                                            title="Nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"
                                                                    style="font-size:0.7rem;padding:2px 5px;"><i
                                                                        class="fas fa-star"></i></span>
                                                            </div>
                                                            <input type="number"
                                                                class="form-control professional-count-input"
                                                                value="{{ $assignment->Num_of_per_Level_3 ?? 1 }}"
                                                                min="0" style="font-size:0.75rem;"
                                                                title="Số lượng nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có"
                                                                placeholder="Cấp ≥3"
                                                                {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="p-0" style="width: 350px">
                                                    <div class="personnel-container">
                                                        @foreach ($assignment->personnel_data as $p_info)
                                                            <div class="personnel-row d-flex flex-column p-1 border-bottom"
                                                                data-p-start="{{ $p_info->start ?? '' }}"
                                                                data-p-end="{{ $p_info->end ?? '' }}">
                                                                <div class="d-flex align-items-center w-100">
                                                                    <div class="personnel-label">
                                                                        {{ chr(65 + $loop->index) }}
                                                                    </div>
                                                                    <div style="flex: 1"
                                                                        class="d-flex align-items-center">
                                                                        <select
                                                                            class="form-control form-control-sm person-select mr-1"
                                                                            style="width: 65%; font-size: 0.75rem;"
                                                                            data-selected="{{ $p_info->personnel_id }}"
                                                                            data-op-type="{{ $p_info->operation_type ?? 'thủ công' }}"
                                                                            {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                                            <option value="">-- Chọn NV --
                                                                            </option>
                                                                        </select>
                                                                        @if (strtolower($p_info->operation_type ?? 'thủ công') == 'tự động')
                                                                            <i class="fas fa-robot text-info mr-1 op-icon"
                                                                                title="Sắp tự động"
                                                                                style="font-size: 0.8rem;"></i>
                                                                        @elseif(strtolower($p_info->operation_type ?? 'thủ công') == 'nhân bản')
                                                                            <i class="fas fa-copy text-success mr-1 op-icon"
                                                                                title="Nhân bản"
                                                                                style="font-size: 0.8rem;"></i>
                                                                        @else
                                                                            <i class="fas fa-hand-paper text-secondary mr-1 op-icon"
                                                                                title="Sắp thủ công"
                                                                                style="font-size: 0.8rem;"></i>
                                                                        @endif
                                                                        <input type="text"
                                                                            class="form-control form-control-sm person-notif ml-1"
                                                                            style="width: 25%; font-size: 0.7rem; height: 28px; padding: 2px 5px;"
                                                                            value="{{ $p_info->notification ?? '' }}"
                                                                            placeholder="Lưu ý (nếu có)..."
                                                                            {{ !$canEdit || ($assignment->is_foreign ?? false) ? 'disabled' : '' }}>
                                                                    </div>

                                                                    @if ($canEdit && !($assignment->is_foreign ?? false))
                                                                        <i
                                                                            class="fas fa-times text-danger ml-1 btn-remove-person cursor-pointer"></i>
                                                                    @endif
                                                                </div>
                                                                <div class="d-flex align-items-center w-100 pl-4 pr-2 mt-1 mb-1 time-slider-container"
                                                                    style="{{ !$canEdit || ($assignment->is_foreign ?? false) ? 'opacity: 0.6; pointer-events: none;' : '' }}">
                                                                    <div class="time-slider flex-grow-1"></div>
                                                                    <div class="time-display ml-2 font-weight-bold"
                                                                        style="font-size: 0.7rem; width: 140px; text-align: right; line-height: 1.4; flex-shrink: 0;">
                                                                    </div>
                                                                    @if (!empty($assignment->id) && !($assignment->is_foreign ?? false))
                                                                        {{-- pointer-events: auto để vẫn xem được lịch sử khi hàng ở chế độ chỉ đọc --}}
                                                                        <i class="fas fa-history text-muted ml-2 btn-time-history cursor-pointer"
                                                                            title="Lịch sử chỉnh giờ công tác"
                                                                            style="font-size: 0.8rem; flex-shrink: 0; pointer-events: auto; opacity: 0.75;"></i>
                                                                    @endif
                                                                    <input type="hidden" class="p-start-input"
                                                                        value="{{ $p_info->start ? \Carbon\Carbon::parse($p_info->start)->format('H:i') : '' }}">
                                                                    <input type="hidden" class="p-end-input"
                                                                        value="{{ $p_info->end ? \Carbon\Carbon::parse($p_info->end)->format('H:i') : '' }}">
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @if ($canEdit)
                                                        <div class="text-left p-1"
                                                            style="border-top: 1px dashed #eee">
                                                            <a href="javascript:void(0)" class="btn-add-person"><i
                                                                    class="fas fa-plus-square"></i></a>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="width: 500px">
                                                    @php
                                                        $isJobEditable =
                                                            $canEdit && !($assignment->is_foreign ?? false);
                                                    @endphp
                                                    <div class="form-control form-control-sm job-desc"
                                                        contenteditable="{{ $isJobEditable ? 'true' : 'false' }}"
                                                        style="min-height: 80px; height: auto; white-space: pre-wrap;"
                                                        placeholder="Nội dung...">{!! $assignment->Job_description !!}</div>

                                                    @if (!empty($assignment->id) && !empty($assignment->assigner_name))
                                                        <div class="mt-1 text-muted text-right"
                                                            style="font-size: 0.75rem; font-style: italic;">
                                                            <i class="fas fa-user-edit"></i> Phân công bởi:
                                                            {{ $assignment->assigner_name }}
                                                            @if (!empty($assignment->created_at))
                                                                lúc
                                                                {{ \Carbon\Carbon::parse($assignment->created_at)->format('d/m/Y H:i') }}
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="width: 60px" class="text-center">
                                                    @if ($canEdit && !($assignment->is_foreign ?? false))
                                                        <i class="fas fa-times-circle btn-remove-shift cursor-pointer text-danger mb-2"
                                                            style="font-size: 1.1rem" title="Xóa ca này"></i>
                                                        <br />
                                                        <i class="fas fa-copy btn-clone-shift cursor-pointer text-info mt-1"
                                                            style="font-size: 1.1rem; display: none;"
                                                            title="Nhân bản ca này"></i>
                                                    @else
                                                        <i class="fas fa-lock text-muted"
                                                            title="Không thể chỉnh sửa"></i>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="assignment-item" data-theory-start="{{ $task->theory_start }}"
                                                data-theory-end="{{ $task->theory_end }}">
                                                <td style="width: 100px">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <select class="form-control form-control-sm shift-select mb-1"
                                                            {{ !$canEdit ? 'disabled' : '' }}>
                                                            <option value="1"
                                                                {{ $production_code == 'PXV1' ? 'selected' : '' }}>1
                                                            </option>
                                                            <option value="2">2</option>
                                                            <option value="3">3</option>
                                                            <option value="6">4</option>
                                                            <option value="4"
                                                                {{ $production_code == 'PXV1' ? '' : 'selected' }}>HC
                                                            </option>
                                                            <option value="5">Khác</option>
                                                        </select>
                                                        <input type="time"
                                                            class="form-control form-control-sm start-time-input mb-1"
                                                            value="{{ $production_code == 'PXV1' ? '06:00' : '07:15' }}"
                                                            {{ !$canEdit ? 'disabled' : '' }}>
                                                        <input type="time"
                                                            class="form-control form-control-sm end-time-input mb-1"
                                                            value="{{ $production_code == 'PXV1' ? '14:00' : '16:00' }}"
                                                            {{ !$canEdit ? 'disabled' : '' }}>
                                                        <div class="input-group input-group-sm">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"><i
                                                                        class="fas fa-users"></i></span>
                                                            </div>
                                                            <input type="number"
                                                                class="form-control person-count-input" value="1"
                                                                min="1" title="Số lượng nhân sự cần"
                                                                {{ !$canEdit ? 'disabled' : '' }}>
                                                        </div>
                                                        <div class="input-group input-group-sm mt-1"
                                                            title="Nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"
                                                                    style="font-size:0.7rem;padding:2px 5px;"><i
                                                                        class="fas fa-star"></i></span>
                                                            </div>
                                                            <input type="number"
                                                                class="form-control professional-count-input"
                                                                value="1" min="0"
                                                                style="font-size:0.75rem;"
                                                                title="Số lượng nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có"
                                                                placeholder="Cấp ≥3"
                                                                {{ !$canEdit ? 'disabled' : '' }}>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="p-0" style="width: 350px">
                                                    <div class="personnel-container">
                                                        <div
                                                            class="personnel-row d-flex flex-column p-1 border-bottom">
                                                            <div class="d-flex align-items-center w-100">
                                                                <div class="personnel-label">A</div>
                                                                <div style="flex: 1"
                                                                    class="d-flex align-items-center">
                                                                    <select
                                                                        class="form-control form-control-sm person-select mr-1"
                                                                        style="width: 65%; font-size: 0.75rem;"
                                                                        data-op-type="thủ công"
                                                                        {{ !$canEdit ? 'disabled' : '' }}>
                                                                        <option value="">-- Chọn NV --</option>
                                                                    </select>
                                                                    <i class="fas fa-hand-paper text-secondary ml-1 op-icon"
                                                                        title="Sắp thủ công"
                                                                        style="font-size: 0.8rem;"></i>
                                                                    <input type="text"
                                                                        class="form-control form-control-sm person-notif ml-1"
                                                                        style="width: 25%; font-size: 0.7rem; height: 28px; padding: 2px 5px;"
                                                                        placeholder="Lưu ý (nếu có)..."
                                                                        {{ !$canEdit ? 'disabled' : '' }}>
                                                                </div>
                                                                @if ($canEdit)
                                                                    <i
                                                                        class="fas fa-times text-danger ml-1 btn-remove-person cursor-pointer"></i>
                                                                @endif
                                                            </div>
                                                            <div class="d-flex align-items-center w-100 pl-4 pr-2 mt-1 mb-1 time-slider-container"
                                                                style="{{ !$canEdit ? 'opacity: 0.6; pointer-events: none;' : '' }}">
                                                                <div class="time-slider flex-grow-1"></div>
                                                                <div class="time-display ml-2 font-weight-bold"
                                                                    style="font-size: 0.7rem; width: 140px; text-align: right; line-height: 1.4; flex-shrink: 0;">
                                                                </div>
                                                                <input type="hidden" class="p-start-input"
                                                                    value="">
                                                                <input type="hidden" class="p-end-input"
                                                                    value="">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @if ($canEdit)
                                                        <div class="text-left p-1"
                                                            style="border-top: 1px dashed #eee">
                                                            <a href="javascript:void(0)" class="btn-add-person"><i
                                                                    class="fas fa-plus-square"></i></a>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="width: 500px">
                                                    <div class="form-control form-control-sm job-desc"
                                                        contenteditable="{{ $canEdit ? 'true' : 'false' }}"
                                                        style="min-height: 80px; height: auto; white-space: pre-wrap;"
                                                        placeholder="Nội dung..."></div>
                                                </td>
                                                <td style="width: 60px" class="text-center">
                                                    @if ($canEdit)
                                                        <i class="fas fa-times-circle btn-remove-shift cursor-pointer text-danger mb-2"
                                                            style="font-size: 1.1rem" title="Xóa ca này"></i>
                                                        <br />
                                                        <i class="fas fa-copy btn-clone-shift cursor-pointer text-info mt-1"
                                                            style="font-size: 1.1rem; display: none;"
                                                            title="Nhân bản ca này"></i>
                                                    @else
                                                        <i class="fas fa-lock text-muted"
                                                            title="Không thể chỉnh sửa"></i>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot class="timeline-tfoot">
                                        <tr>
                                            <td colspan="4" class="pt-2 pb-2 px-1 border-top-0">
                                                <div class="timeline-container position-relative"
                                                    style="height: 6px; background: #e9ecef; border-radius: 3px; width: 100%; margin-top: 25px; margin-bottom: 5px;">
                                                    <div
                                                        style="position: absolute; left: 0%; top: -6px; width:1px; height:18px; border-left:1px solid #aaa;">
                                                    </div>
                                                    <div
                                                        style="position: absolute; left: 0%; top: -18px; font-size: 10px; color:#000; font-weight: 600; transform:translateX(-50%);">
                                                        06h</div>

                                                    <div
                                                        style="position: absolute; left: 25%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;">
                                                    </div>
                                                    <div
                                                        style="position: absolute; left: 25%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">
                                                        12h</div>

                                                    <div
                                                        style="position: absolute; left: 50%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;">
                                                    </div>
                                                    <div
                                                        style="position: absolute; left: 50%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">
                                                        18h</div>

                                                    <div
                                                        style="position: absolute; left: 75%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;">
                                                    </div>
                                                    <div
                                                        style="position: absolute; left: 75%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">
                                                        00h</div>

                                                    <div
                                                        style="position: absolute; left: 100%; top: -6px; width:1px; height:18px; border-left:1px solid #aaa;">
                                                    </div>
                                                    <div
                                                        style="position: absolute; left: 100%; top: -18px; font-size: 10px; color:#000; font-weight: 600; transform:translateX(-50%);">
                                                        06h</div>

                                                    <div class="timeline-bg"
                                                        style="position: absolute; top:0; left:0; width: 100%; height: 100%; overflow: hidden; border-radius: 3px;">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </td>
                            <td class="text-center" style="vertical-align: middle !important; width: 60px;">
                                @php
                                    $isDirty = false;
                                    foreach ($task->assignments as $a) {
                                        if (is_null($a->id)) {
                                            $isDirty = true;
                                            break;
                                        }
                                    }
                                @endphp
                                <button
                                    class="btn btn-xs {{ $isDirty ? 'is-dirty' : 'btn-primary' }} btn-save-room shadow-sm"
                                    {{ !$canEdit ? 'disabled' : '' }}>
                                    <i class="fas fa-save"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Sidebar Nhân Sự -->
        <div class="personnel-sidebar" id="personnel-sidebar">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light shadow-sm">
                <h6 class="mb-0 font-weight-bold text-primary"><i class="fas fa-users mr-2"></i>Tình Hình Nhân Sự</h6>
                <div class="d-flex align-items-center">
                    @if ($hasEoSync)
                        <button class="btn btn-sm btn-link text-primary p-0 mr-3" id="refresh-shifts-btn"
                            title="Đồng bộ: lấy lại lịch trực mới nhất từ eO2 PMS"><i
                                class="fas fa-sync-alt"></i></button>
                    @endif
                    <button class="btn btn-sm btn-link text-muted p-0" id="close-sidebar-btn"><i
                            class="fas fa-times"></i></button>
                </div>
            </div>
            <div class="p-2 border-bottom bg-white">
                <div class="input-group input-group-sm shadow-sm mb-2">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white border-right-0"><i
                                class="fas fa-search text-muted"></i></span>
                    </div>
                    <input type="text" class="form-control border-left-0" id="sidebar-personnel-search"
                        placeholder="Tìm tên hoặc mã NV...">
                </div>
                <div class="d-flex align-items-center mt-2">
                    <div class="custom-control custom-switch pl-5 mr-3">
                        <input type="checkbox" class="custom-control-input" id="filter-under-8h">
                        <label class="custom-control-label small text-muted font-weight-bold cursor-pointer"
                            for="filter-under-8h">Nhân sự < 8h</label>
                    </div>
                    <div class="custom-control custom-switch pl-4">
                        <input type="checkbox" class="custom-control-input" id="filter-over-8h">
                        <label class="custom-control-label small text-muted font-weight-bold cursor-pointer"
                            for="filter-over-8h">Nhân sự > 8h</label>
                    </div>
                </div>
            </div>
            <div class="sidebar-body p-0 overflow-auto" id="sidebar-data-container" style="flex: 1">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="mt-2 text-muted">Đang tải dữ liệu...</div>
                </div>
            </div>
            <div class="p-2 border-top bg-light">
                <div class="d-flex justify-content-around font-weight-bold small text-center"
                    style="font-size: 0.75rem;">
                    <div>
                        <div class="shift-badge shift-c1 mx-auto mb-1">C1</div>
                        <div>Ca 1</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-c1">0</span></div>
                    </div>
                    <div>
                        <div class="shift-badge shift-c2 mx-auto mb-1">C2</div>
                        <div>Ca 2</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-c2">0</span></div>
                    </div>
                    <div>
                        <div class="shift-badge shift-c3 mx-auto mb-1">C3</div>
                        <div>Ca 3</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-c3">0</span></div>
                    </div>
                    <div>
                        <div class="shift-badge shift-c4 mx-auto mb-1">C4</div>
                        <div>Ca 4</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-c4">0</span></div>
                    </div>
                    <div>
                        <div class="shift-badge shift-hc mx-auto mb-1">HC</div>
                        <div>HC</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-hc">0</span></div>
                    </div>
                    <div>
                        <div class="shift-badge shift-p mx-auto mb-1">P</div>
                        <div>Phép</div>
                        <div class="text-primary mt-1"><span id="sidebar-count-p">0</span></div>
                    </div>
                </div>
            </div>
        </div>

        <button class="sidebar-toggle-btn active" id="toggle-sidebar-btn" title="Xem lịch trực nhân sự">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>
</div>

<!-- Modal Xem Bậc Kỹ Năng -->
<div class="modal fade" id="modalSkillView" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-graduation-cap mr-2"></i>Bậc Kỹ Năng Nhân Sự
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="p-3 bg-light border-bottom d-flex align-items-center">
                    <div class="avatar-circle mr-3 bg-info text-white d-flex align-items-center justify-content-center"
                        style="width: 45px; height: 45px; border-radius: 50%; font-size: 1.2rem; font-weight: bold;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 font-weight-bold text-dark" id="skill-modal-name">Họ và Tên</h6>
                        <small class="text-muted" id="skill-modal-code">Mã NV: 00000</small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light small font-weight-bold">
                            <tr>
                                <th class="border-top-0">Phòng Sản Xuất</th>
                                <th class="border-top-0 text-center" style="width: 100px;">Bậc</th>
                            </tr>
                        </thead>
                        <tbody id="skill-modal-body">
                            <!-- Data injected here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Clone Custom Task -->
<div class="modal fade" id="modalCloneCustomTask" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-copy mr-2"></i>Nhân Bản Công Tác Khác
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {{-- <div class="alert alert-warning small">
                    <i class="fas fa-info-circle mr-1"></i> Chọn các ngày trong tương lai (lớn hơn ngày hiện tại) để nhân bản công tác này. Dữ liệu công tác và nhân sự sẽ được sao chép nguyên trạng.
                </div> --}}
                <div class="form-group d-flex justify-content-center">
                    <input type="text" id="clone-date-input" class="d-none">
                </div>
                <div class="mt-3">
                    <label class="font-weight-bold">Các ngày đã chọn:</label>
                    <div id="clone-dates-container" class="d-flex flex-wrap"
                        style="gap: 8px; min-height: 40px; border: 1px dashed #ccc; padding: 10px; border-radius: 5px;">
                        <span class="text-muted small w-100 text-center" id="clone-dates-empty">Chưa có ngày nào được
                            chọn</span>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="clone-as-suggestion" value="1">
                        <label class="custom-control-label font-weight-bold text-info" for="clone-as-suggestion">
                            <i class="fas fa-lightbulb mr-1"></i> Chỉ lưu làm Gợi ý Nhân sự (Không lưu thành phân công
                            chính thức)
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-info font-weight-bold" id="btn-confirm-clone">
                    <i class="fas fa-check mr-1"></i> Xác nhận Clone
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal thêm lô vào ô Hoạt động (nút [+]): lô đã sắp lịch ở phòng, chưa hoàn thành, chưa nhận phòng -->
<div class="modal fade" id="modalAddLot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-plus-circle mr-2"></i>Thêm lô vào Hoạt động
                    – <span id="add-lot-room"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body pt-2">
                <div class="d-flex align-items-center mb-2">
                    <input type="text" class="form-control form-control-sm" id="add-lot-search"
                        placeholder="Tìm sản phẩm / số lô..." style="max-width: 280px;">
                    <span class="ml-auto small text-muted">Lô chưa hoàn thành và chưa nhận phòng. <span
                            class="add-lot-legend"></span> nằm trong ngày công tác đang xem.</span>
                </div>
                <div style="max-height: 60vh; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0" id="add-lot-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 150px;">Thời gian</th>
                                <th>Sản phẩm</th>
                                <th style="width: 80px;">Số lô</th>
                                <th style="width: 170px;" class="text-center">Thêm</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- Shared Datalist cho Công tác khác -->
<datalist id="room-list-options">
    @foreach ($allRooms as $r)
        <option value="{{ $r->name }}">{{ $r->code }} - {{ $r->name }}</option>
    @endforeach
</datalist>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/plugins/nouislider/nouislider.min.js') }}"></script>
<script src="{{ asset('assets/plugins/local_cdn/flatpickr.min.js') }}"></script>
<script src="{{ asset('assets/plugins/local_cdn/xlsx.bundle.js') }}"></script>

<script>
    const stageGroupsMap = {
        @foreach (\DB::table('stage_groups')->get() as $sg)
            "{{ $sg->code }}": "{{ $sg->name }}",
        @endforeach
    };
    const dbAssignments = @json($dbAssignments ?? []);
    const assignmentSuggestions = @json($suggestions ?? []);
    const person_options = `{!! implode(
        '',
        array_map(function ($p) {
            return '<option value=\"' . $p->id . '\">' . htmlspecialchars($p->name, ENT_QUOTES) . '</option>';
        }, $personnel->toArray()),
    ) !!}`;

    const orderedPersonnelIds = {!! json_encode($personnel->pluck('id')) !!};
    window.roomPersonOptionsCache = {};

    function getPersonOptionsForRoom(roomId, isCustom = false) {
        if (!roomId || isCustom) return '<option value="">-- Chọn NV --</option>' + person_options;
        if (window.roomPersonOptionsCache[roomId]) return window.roomPersonOptionsCache[roomId];
        let localPersonOptions = '<option value="">-- Chọn NV --</option>';
        for (let i = 0; i < orderedPersonnelIds.length; i++) {
            let pid = orderedPersonnelIds[i];
            let name = personnelInfo[pid].name;
            let levelStr = '';
            if (personnelSkills[pid]) {
                let skills = personnelSkills[pid].split('|');
                for (let s of skills) {
                    if (!s) continue;
                    let parts = s.split(':');
                    if (parts[0] == roomId) {
                        levelStr = '[B' + parts[1] + '] ';
                        break;
                    }
                }
            }
            if (levelStr !== '') {
                localPersonOptions += `<option value="${pid}">${levelStr}${name}</option>`;
            }
        }
        window.roomPersonOptionsCache[roomId] = localPersonOptions;
        return localPersonOptions;
    }

    function formatPersonSelect2(option) {
        if (!option.id) {
            return option.text;
        }
        let text = option.text;
        let match = text.match(/^\[B(\d+)\]\s+(.*)$/);
        if (match) {
            let level = match[1];
            let name = match[2];
            let bgClass = 'badge-success';
            if (level == '1') bgClass = 'badge-secondary';
            else if (level == '2') bgClass = 'badge-info';
            else if (level == '3') bgClass = 'badge-primary';
            else if (level == '4') bgClass = 'badge-success';

            return $(
                `<span><span class="badge ${bgClass} mr-1" style="padding: 3px 5px; font-size: 0.65rem">B${level}</span>${name}</span>`
            );
        }
        return option.text;
    }

    function initPersonSelect2(element) {
        if (!element) {
            element = $('.person-select');
        }
        element.select2({
            templateResult: formatPersonSelect2,
            templateSelection: formatPersonSelect2,
            width: 'resolve',
            placeholder: '-- Chọn NV --',
            allowClear: true
        });
    }

    $(document).ready(function() {
        $('.person-select').each(function() {
            let roomId = $(this).closest('.room-row').attr('data-room-id');
            let isCustom = $(this).closest('.room-row').find('.room-select-custom').length > 0;
            if (!roomId) roomId = $(this).closest('.room-row').find('.room-select-custom').val();
            let optionsHtml = getPersonOptionsForRoom(roomId, isCustom);
            let selectedVal = $(this).attr('data-selected');
            $(this).html(optionsHtml);
            if (selectedVal) {
                $(this).val(selectedVal);
            }
        });
        initPersonSelect2();
    });

    const employeeCodeToId = {
        @foreach ($personnel as $p)
            "{{ $p->code }}": "{{ $p->id }}",
        @endforeach
    };

    let personnelInfo = {
        @foreach ($personnel as $p)
            "{{ $p->id }}": {
                name: {!! json_encode($p->name) !!},
                code: "{{ $p->code }}"
            },
        @endforeach
    };

    const roomNames = {
        @foreach (DB::table('room')->where('deparment_code', $production_code)->get() as $r)
            "{{ $r->id }}": {!! json_encode($r->name) !!},
        @endforeach
    };

    const personnelSkills = {
        @foreach ($skills as $pid => $s)
            "{{ $pid }}": "{{ $s->allowed_rooms_with_levels }}",
        @endforeach
    };

    // ===== Nhân sự - Sản phẩm (employee_products) =====
    // Cảnh báo khi NV trong ca chưa được khai báo (đào tạo) sản phẩm của lô mà ô Hoạt động tham chiếu (mục .plan-item
    // mang data-sp-id): badge "Nhân viên chưa được đào tạo sản phẩm" ngay sau dòng lô (CSS ::after của .paw-flag, server
    // gỡ lớp này trước khi lưu) + khung liệt kê NV bên dưới ô. Chỉ cảnh báo, không chặn. BTP áp cho CĐ 1-6, TP cho CĐ 7.
    // Từ 15/10/2026 xét MỌI NV, kể cả NV chưa khai báo sản phẩm nào. Mục vệ sinh và chữ gõ tay không xét.
    const productAuth = @json($productAuth);
    // EMPLOYEE_PRODUCT_WARNING: false = không cảnh báo, dòng lô sửa chữ tự do như trước (xoá bớt / thêm số lô)
    const productWarning = @json($productWarning);

    function productTypeForStage(stage) {
        stage = parseInt(stage, 10);
        if (stage >= 1 && stage <= 6) return 'BTP';
        return stage === 7 ? 'TP' : null;
    }

    function pawEsc(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    // Lô sản xuất mà một mục .plan-item trong ô Hoạt động tham chiếu; null = vệ sinh / không liên kết
    function planOfItem($pi, $row) {
        let spId = $pi.attr('data-sp-id');
        let kind = $pi.attr('data-kind');
        if (!spId) {
            // Mục chép trước khi có liên kết: dò theo giờ bắt đầu trong lịch lý thuyết của phòng
            const start = $pi.attr('data-start');
            if (!start) return null;
            const $theory = $row.find('.theory-cell .plan-item').filter(function() {
                return $(this).attr('data-start') === start;
            }).first();
            spId = $theory.attr('data-sp-id');
            kind = $theory.attr('data-kind');
        }
        if (!spId || (kind || 'SX') !== 'SX') return null;
        return productAuth.plans[spId] || null;
    }

    // ===== Dòng lô trong ô Hoạt động (.plan-item) =====
    // Mọi dòng lô (chép bằng >> / >>> / tự điền theo ca, hoặc thêm bằng nút [+]) đều KHÔNG sửa chữ được
    // (contenteditable=false) để chữ luôn khớp lô mà data-sp-id trỏ tới, và Enter không nhân bản liên kết sang dòng gõ
    // tay. Sau dòng lô cuối luôn chừa một dòng trống sửa được để gõ thêm ghi chú.
    // Tắt EMPLOYEE_PRODUCT_WARNING thì ngược lại: mở khoá mọi dòng lô (kể cả dòng đã lưu khi còn khoá).
    function lockJobDescItems($desc) {
        if (!$desc.length || $desc.attr('contenteditable') !== 'true') return;
        if (!productWarning) {
            $desc.find('.plan-item').removeAttr('contenteditable');
            return;
        }
        $desc.find('.plan-item').attr('contenteditable', 'false');
        if ($desc.children().last().hasClass('plan-item')) {
            $desc.append('<div><br></div>');
        }
    }

    // Sau mỗi lần chép / thêm lô: khoá chữ, bỏ phần thời gian "| (06:00-10:30)" và đánh số lại 1, 2, 3... theo thứ tự
    // các dòng lô trong ô (số cũ "N. " chép từ lịch lý thuyết được thay bằng ô số .pi-no).
    function normalizeJobDesc($desc) {
        let no = 0;
        $desc.find('.plan-item').each(function() {
            const $pi = $(this);
            $pi.find('.time-text').remove();
            let $no = $pi.find('.pi-no').first();
            if (!$no.length) {
                const walker = document.createTreeWalker(this, NodeFilter.SHOW_TEXT);
                let node;
                while ((node = walker.nextNode()) && node.nodeValue.trim() === '') {}
                if (node) node.nodeValue = node.nodeValue.replace(/^\s*\d+\.\s*/, '');
                $no = $('<span class="pi-no"></span>');
                const $holder = $pi.find('b').first().length ? $pi.find('b').first() :
                    ($pi.find('.plan-text').first().length ? $pi.find('.plan-text').first() : $pi);
                $holder.prepend($no);
            }
            $no.text(++no + '. ');
        });
        lockJobDescItems($desc);
    }

    // Nút × xoá một dòng lô: dòng lô khoá chữ nên không xoá bằng bàn phím tiện được. Nút là MỘT phần tử nổi gắn vào
    // <body> (ngoài .job-desc) và chỉ đặt lên dòng đang rê chuột, nên không bị lưu vào Job_description hay lọt vào
    // innerText khi xuất Excel. Xoá xong đánh số lại và đánh dấu phòng chưa lưu.
    $(function() {
        const $piDel = $('<button type="button" id="pi-del-btn" title="Bỏ dòng này khỏi Hoạt động">' +
            '<i class="fas fa-times"></i></button>').appendTo('body').hide();
        let piDelTarget = null;
        let piDelTimer = null;

        $(document).on('mouseover', '.job-desc[contenteditable="true"] .plan-item', function() {
            const el = $(this).closest('.plan-item')[0];
            clearTimeout(piDelTimer);
            if (piDelTarget === el && $piDel.is(':visible')) return;
            piDelTarget = el;
            const r = el.getBoundingClientRect();
            $piDel.css({
                top: r.top + window.pageYOffset + Math.max(0, (Math.min(r.height, 26) - 20) / 2),
                left: r.right + window.pageXOffset - 24
            }).show();
        });
        $(document).on('mouseleave', '.job-desc .plan-item', function() {
            piDelTimer = setTimeout(function() {
                $piDel.hide();
            }, 300);
        });
        $piDel.on('mouseenter', function() {
            clearTimeout(piDelTimer);
        }).on('mouseleave', function() {
            $piDel.hide();
        }).on('mousedown', function(e) {
            e.preventDefault(); // giữ con trỏ trong ô Hoạt động
        }).on('click', function() {
            const el = piDelTarget;
            $piDel.hide();
            piDelTarget = null;
            if (!el || !document.body.contains(el)) return;
            const $desc = $(el).closest('.job-desc');
            $(el).remove();
            normalizeJobDesc($desc);
            markRoomDirty($desc.closest('.room-row'));
        });
        // Cuộn trang hoặc vùng bảng thì vị trí nút không còn đúng → ẩn (scroll không nổi bọt nên bắt ở pha capture)
        document.addEventListener('scroll', function() {
            $piDel.hide();
        }, true);
    });

    // ===== Nút [+] ở ô Hoạt động: chọn lô từ lịch của phòng =====
    // Liệt kê lô đã sắp ở phòng, chưa hoàn thành và chưa nhận phòng; dòng chèn vào mang data-sp-id nên đối chiếu được
    // sản phẩm. Dòng chèn vào là contenteditable=false: không sửa chữ được (tránh chữ một đằng, liên kết một nẻo) và
    // Enter không nhân bản liên kết sang dòng gõ tay kế tiếp.
    const addLotState = {
        $item: null,
        lots: []
    };
    const workDayStart = '{{ \App\Support\WorkingDay::start($reportedDate)->format('Y-m-d H:i:s') }}';
    const workDayEnd = '{{ \App\Support\WorkingDay::end($reportedDate)->format('Y-m-d H:i:s') }}';

    function ensureAddLotButton($item) {
        const $desc = $item.find('.job-desc');
        const roomId = $item.closest('.room-row').attr('data-room-id');
        if (!$desc.length || !/^\d+$/.test(roomId || '') || $desc.attr('contenteditable') !== 'true') return;
        if ($item.find('.btn-add-lot').length) return;
        $desc.addClass('has-add-lot').parent().css('position', 'relative');
        $desc.after('<button type="button" class="btn btn-xs btn-outline-primary btn-add-lot" ' +
            'title="Thêm lô từ lịch của phòng"><i class="fas fa-plus"></i></button>');
    }

    function fmtLotTime(start, end) {
        const d = s => s ? s.substr(8, 2) + '/' + s.substr(5, 2) : '';
        const t = s => s ? s.substr(11, 5) : '';
        if (!start) return '';
        return d(start) + ' ' + t(start) + (end ? ' – ' + (d(end) !== d(start) ? d(end) + ' ' : '') + t(end) : '');
    }

    function cleaningLabel(titleClearning) {
        if (titleClearning === 'VS-II') return 'Vệ sinh cấp II';
        if (titleClearning === 'VS-I') return 'Vệ sinh cấp I';
        return 'Vệ sinh';
    }

    function lotLineHtml(lot, kind) {
        const isVs = kind === 'VS';
        const start = isVs ? lot.start_clearning : lot.start;
        const product = `${lot.name} - ${lot.batch}`;
        const text = isVs ? `${cleaningLabel(lot.title_clearning)} (${product})` : product;
        return `<div class="plan-item" contenteditable="false" data-start="${pawEsc(start)}" data-sp-id="${lot.sp_id}" data-kind="${kind}">` +
            `<div class="plan-text"><b><span class="pi-no"></span>${pawEsc(text)}</b></div></div>`;
    }

    function renderAddLotTable() {
        const q = ($('#add-lot-search').val() || '').trim().toLowerCase();
        const $desc = addLotState.$item ? addLotState.$item.find('.job-desc') : $();
        const has = (id, kind) => $desc.find(`.plan-item[data-sp-id="${id}"][data-kind="${kind}"]`).length > 0;
        let html = '';
        // Lô trong ngày công tác đang xem lên đầu, rồi lô sắp tới, cuối cùng lô quá hạn mà chưa nhận phòng
        const group = lot => (lot.start < workDayEnd && lot.end > workDayStart) ? 0 : (lot.start >= workDayEnd ? 1 : 2);
        const lots = addLotState.lots.slice().sort((a, b) => group(a) - group(b) || (a.start < b.start ? -1 : 1));
        lots.forEach(lot => {
            const isTp = [7, 11].includes(lot.stage_code); // ĐGSC và In Bao Bì theo mã TP
            const code = isTp ? lot.tp : lot.btp;
            if (q && (lot.name + ' ' + lot.batch + ' ' + code).toLowerCase().indexOf(q) === -1) return;
            const g = group(lot);
            const btn = (kind, label) => has(lot.sp_id, kind) ?
                `<button class="btn btn-light btn-picked" disabled><i class="fas fa-check"></i> ${label}</button>` :
                `<button class="btn btn-primary btn-pick-lot" data-sp-id="${lot.sp_id}" data-kind="${kind}"><i class="fas fa-plus"></i> ${label}</button>`;
            html += `<tr class="${g === 0 ? 'in-day' : (g === 2 ? 'lot-past' : '')}">
                <td class="small">${pawEsc(fmtLotTime(lot.start, lot.end))}${g === 2 ? '<br><span class="badge badge-light">quá hạn</span>' : ''}</td>
                <td>${pawEsc(lot.name)} <span class="text-muted small">(${isTp ? 'TP' : 'BTP'} ${pawEsc(code)})</span></td>
                <td>${pawEsc(lot.batch)}</td>
                <td class="text-center add-lot-actions">${btn('SX', 'Sản xuất')} ${lot.start_clearning ? btn('VS', 'VS') : ''}</td>
            </tr>`;
        });
        $('#add-lot-table tbody').html(html ||
            '<tr><td colspan="4" class="text-center text-muted py-3">Không có lô nào chưa nhận phòng ở phòng này.</td></tr>');
    }

    $(document).on('click', '.btn-add-lot', function() {
        const $item = $(this).closest('.assignment-item');
        const $row = $item.closest('.room-row');
        addLotState.$item = $item;
        addLotState.lots = [];
        $('#add-lot-room').text($row.find('.room-name-cell b').first().text() || '');
        $('#add-lot-search').val('');
        $('#add-lot-table tbody').html('<tr><td colspan="4" class="text-center text-muted py-3">Đang tải...</td></tr>');
        $('#modalAddLot').modal('show');
        $.getJSON("{{ route('pages.assignment.production.room_lots') }}", {
            room_id: $row.attr('data-room-id')
        }).done(function(res) {
            addLotState.lots = (res && res.lots) || [];
            renderAddLotTable();
        }).fail(function() {
            $('#add-lot-table tbody').html('<tr><td colspan="4" class="text-center text-danger py-3">Không tải được danh sách lô.</td></tr>');
        });
    });

    $(document).on('input', '#add-lot-search', renderAddLotTable);

    $(document).on('click', '.btn-pick-lot', function() {
        const $item = addLotState.$item;
        if (!$item) return;
        const spId = String($(this).attr('data-sp-id'));
        const kind = $(this).attr('data-kind');
        const lot = addLotState.lots.find(l => String(l.sp_id) === spId);
        if (!lot) return;

        // Cho phần đối chiếu sản phẩm biết lô này (có thể nằm ngoài lịch lý thuyết của ngày đang xem)
        productAuth.plans[spId] = {
            stage_code: lot.stage_code,
            room_id: lot.room_id,
            btp: lot.btp,
            tp: lot.tp,
            name: lot.name,
            batch: lot.batch
        };

        const $desc = $item.find('.job-desc');
        const $last = $desc.children().last();
        const lastIsEmptyLine = $last.length && !$last.hasClass('plan-item') && $.trim($last.text()) === '';
        if (lastIsEmptyLine) {
            $last.before(lotLineHtml(lot, kind));
        } else {
            // Chừa một dòng trống sửa được ở cuối để vẫn gõ thêm ghi chú sau dòng lô (dòng lô không đặt con trỏ được)
            $desc.append(lotLineHtml(lot, kind));
        }
        normalizeJobDesc($desc);
        markRoomDirty($item.closest('.room-row'));
        renderAddLotTable();
    });

    function refreshProductAuthWarning($item) {
        ensureAddLotButton($item);
        lockJobDescItems($item.find('.job-desc'));
        const $desc = $item.find('.job-desc');
        if (!$desc.length) return;
        if (!productWarning) {
            $desc.find('.paw-flag').removeClass('paw-flag');
            $item.find('.product-auth-warn').remove();
            return;
        }
        const $row = $item.closest('.room-row');

        const persons = [];
        $item.find('.personnel-row').each(function() {
            const pid = $(this).find('.person-select').val();
            if (!pid) return;
            persons.push({
                pid: pid,
                label: $(this).find('.personnel-label').first().text().trim(),
                declared: productAuth.declared[pid] || {}
            });
        });

        $desc.find('.paw-flag').removeClass('paw-flag');
        const missingByPerson = {}; // pid => {key: html}
        $desc.find('.plan-item').each(function() {
            const plan = planOfItem($(this), $row);
            const type = plan ? productTypeForStage(plan.stage_code) : null;
            if (!type) return;
            const code = type === 'TP' ? plan.tp : plan.btp;
            if (!code) return;

            let flagged = false;
            persons.forEach(p => {
                if ((p.declared[type] || {})[code]) return;
                flagged = true;
                missingByPerson[p.pid] = missingByPerson[p.pid] || {};
                missingByPerson[p.pid][type + code] =
                    `${pawEsc(plan.name)} <span class="paw-code">(${type} ${pawEsc(code)})</span>`;
            });
            if (flagged) {
                // Gắn badge vào dòng chữ (.plan-text) để badge nằm cùng hàng với nội dung
                const $text = $(this).find('.plan-text').first();
                ($text.length ? $text : $(this)).addClass('paw-flag');
            }
        });

        const lines = persons.filter(p => missingByPerson[p.pid]).map(p => {
            const info = personnelInfo[p.pid] || {};
            return `<div><b>${pawEsc(p.label)}. ${pawEsc(info.name || p.pid)}</b>: ${Object.values(missingByPerson[p.pid]).join(', ')}</div>`;
        });

        let $warn = $item.find('.product-auth-warn');
        if (!lines.length) {
            $warn.remove();
            return;
        }
        if (!$warn.length) {
            $warn = $('<div class="product-auth-warn"></div>');
            $desc.after($warn);
        }
        $warn.html(
            '<div class="paw-title"><i class="fas fa-exclamation-triangle"></i> Nhân viên chưa được đào tạo sản phẩm:</div>' +
            lines.join(''));
    }

    function scheduleProductAuthRefresh(row) {
        const el = row && row[0];
        if (!el) return;
        clearTimeout(el._productAuthTimer);
        el._productAuthTimer = setTimeout(function() {
            row.find('.assignment-item').each(function() {
                refreshProductAuthWarning($(this));
            });
        }, 150);
    }

    $(document).ready(function() {
        $('.room-row').each(function() {
            scheduleProductAuthRefresh($(this));
        });
    });

    function getPersonLevel(pid, roomId) {
        if (!pid || !roomId) return 0;
        const skillsStr = personnelSkills[pid] || '';
        if (!skillsStr) return 0;
        const pairs = skillsStr.split('|');
        for (const pair of pairs) {
            const parts = pair.split(':');
            if (parts[0] === roomId.toString()) return parseInt(parts[1] || 0);
        }
        return 0;
    }

    function validateProfRequirement($item) {
        const roomId = $item.closest('.room-row').attr('data-room-id');
        if (!roomId) return;
        const requiredProf = parseInt($item.find('.professional-count-input').val()) || 0;
        let actualProfCount = 0;
        $item.find('.personnel-container .person-select').each(function() {
            const pid = $(this).val();
            if (pid && getPersonLevel(pid, roomId) >= 3) {
                actualProfCount++;
            }
        });

        if (requiredProf > 0 && actualProfCount < requiredProf) {
            $item.find('.professional-count-input').addClass('is-invalid');
            $item.find('.professional-count-input').closest('.input-group').find('.input-group-text').addClass(
                'bg-danger text-white');
        } else {
            $item.find('.professional-count-input').removeClass('is-invalid');
            $item.find('.professional-count-input').closest('.input-group').find('.input-group-text').removeClass(
                'bg-danger text-white');
        }
    }

    let currentSidebarData = [];
    let currentSidebarDay = null;

    function validateShiftDiscrepancy($item) {
        if (!currentSidebarData || currentSidebarData.length === 0) return;

        const shiftVal = $item.find('.shift-select').val();
        let shiftName = '';
        switch (shiftVal) {
            case '1':
                shiftName = 'C1';
                break;
            case '2':
                shiftName = 'C2';
                break;
            case '3':
                shiftName = 'C3';
                break;
            case '4':
                shiftName = 'HC';
                break;
            case '6':
                shiftName = 'C4';
                break;
            default:
                shiftName = 'Khác';
                break;
        }

        $item.find('.personnel-row').each(function() {
            const pid = $(this).find('.person-select').val();
            let isDiscrepancy = false;

            if (pid) {
                const dayKey = 'day' + currentSidebarDay;
                const personCode = Object.keys(employeeCodeToId).find(key => employeeCodeToId[key] == pid);

                if (personCode) {
                    const personData = currentSidebarData.find(p => (p.employeeId || p.code) == personCode);
                    if (personData) {
                        const personShift = (personData.days && personData.days[dayKey]) ? (personData.days[
                            dayKey]?.shift ?? personData.days[dayKey]).toString().toUpperCase() : 'HC';
                        if (shiftName !== 'Khác' && personShift !== 'P' && personShift !== shiftName) {
                            isDiscrepancy = true;
                        }
                    }
                }
            }

            if (isDiscrepancy) {
                $(this).css('background-color', '#ffe8d6');
            } else {
                $(this).css('background-color', '');
            }
        });
    }


    // Helper: extract basic minute intervals [start, end] excluding lunch break if applicable
    function extractBasicIntervals(startStr, endStr, shiftVal = null) {
        if (!startStr || !endStr) return [];

        function getMins(t) {
            const p = t.split(':');
            return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
        }
        let sMin = getMins(startStr);
        let eMin = getMins(endStr);
        if (eMin <= sMin) eMin += 24 * 60;

        let isNoLunchBreakShift = false;
        if (shiftVal && ['1', '2', '3', '6'].includes(shiftVal.toString())) {
            isNoLunchBreakShift = true;
        }

        if (!isNoLunchBreakShift) {
            const lunchStart = 11 * 60 + 30; // 690
            const lunchEnd = 12 * 60 + 15; // 735
            const overlapStart = Math.max(sMin, lunchStart);
            const overlapEnd = Math.min(eMin, lunchEnd);
            if (overlapStart < overlapEnd) {
                let res = [];
                if (overlapStart > sMin) res.push([sMin, overlapStart]);
                if (eMin > overlapEnd) res.push([overlapEnd, eMin]);
                return res;
            }
        }
        return [
            [sMin, eMin]
        ];
    }

    // Helper: merge overlapping intervals and return total duration in hours
    function getMergedDurationHours(intervals) {
        if (!intervals || intervals.length === 0) return 0;
        let sorted = intervals.map(i => [...i]).sort((a, b) => a[0] - b[0]);
        let merged = [sorted[0]];
        for (let i = 1; i < sorted.length; i++) {
            let current = sorted[i];
            let last = merged[merged.length - 1];
            if (current[0] <= last[1]) {
                last[1] = Math.max(last[1], current[1]);
            } else {
                merged.push(current);
            }
        }
        let totalMins = 0;
        merged.forEach(m => {
            totalMins += (m[1] - m[0]);
        });
        return totalMins / 60;
    }

    function updateSidebarPersonnelTimes() {
        function timeStrToMins(t) {
            if (!t) return 0;
            const parts = t.split(':');
            return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
        }

        // ================= NEW: ROBUST TIME DISPLAY UPDATE =================
        const dbAssignments = typeof window.dbPersonnelAssignments !== 'undefined' ? window.dbPersonnelAssignments : {};

        // Step 1: Pre-calculate reverse mapping of employee ID to employee Code
        let employeeIdToCode = {};
        for (let code in employeeCodeToId) {
            employeeIdToCode[employeeCodeToId[code]] = code;
        }

        // Step 2: Single-pass DOM scan to group assignments by personId
        let personAssignments = {}; // personId -> array of assignments

        $('.room-row .assignment-item:not(.foreign-assignment)').each(function() {
            const $item = $(this);
            const shiftVal = $item.find('.shift-select').val() || '4';
            const itemStart = $item.find('.start-time-input').val() || '';
            const itemEnd = $item.find('.end-time-input').val() || '';

            $item.find('.personnel-row').each(function() {
                const $row = $(this);
                const pid = $row.find('.person-select').val();
                if (pid) {
                    const pidStr = pid.toString();
                    if (!personAssignments[pidStr]) {
                        personAssignments[pidStr] = [];
                    }
                    const start = $row.find('.p-start-input').val() || itemStart;
                    const end = $row.find('.p-end-input').val() || itemEnd;
                    personAssignments[pidStr].push({
                        element: $row,
                        start: start,
                        end: end,
                        shift: shiftVal,
                        is_local: true
                    });
                }
            });
        });

        let personCumulativeTimes = {}; // personId -> totalHrs

        // Step 3: Combine with DB assignments and calculate cumulative hours
        const allPersonIds = new Set([...Object.keys(personAssignments), ...Object.keys(dbAssignments)]);

        allPersonIds.forEach(personId => {
            let assignments = [];

            // Add local assignments
            const locals = personAssignments[personId] || [];
            locals.forEach(la => {
                assignments.push({
                    element: la.element,
                    start: la.start,
                    end: la.end,
                    shift: la.shift,
                    is_local: true
                });
            });

            // Add DB assignments
            const dbList = dbAssignments[personId] || [];
            dbList.forEach(dbAss => {
                assignments.push({
                    element: null,
                    start: dbAss.start_time,
                    end: dbAss.end_time,
                    shift: dbAss.shift_code,
                    is_local: false
                });
            });

            if (assignments.length === 0) return;

            assignments.sort((a, b) => {
                const startA = a.start ? timeStrToMins(a.start) : 0;
                const startB = b.start ? timeStrToMins(b.start) : 0;
                return startA - startB;
            });

            let cumulativeHours = 0;
            let mergedIntervals = [];

            assignments.forEach(a => {
                let basicIntervals = extractBasicIntervals(a.start, a.end, a.shift);
                let allIntervals = [...mergedIntervals, ...basicIntervals];
                let newCumulativeHours = getMergedDurationHours(allIntervals);
                let effectiveDuration = newCumulativeHours - cumulativeHours;

                if (a.element) {
                    const displayEl = a.element.find('.time-display');
                    let tc = 0;
                    if (cumulativeHours >= 8) {
                        tc = effectiveDuration;
                    } else if (newCumulativeHours > 8) {
                        tc = newCumulativeHours - 8;
                    }

                    let html = displayEl.html() || '';
                    html = html.replace(/<span style="color:#dc3545[^>]*>.*?<\/span>/g, '').trim();

                    if (tc > 0.01) {
                        html +=
                            ` <span style="color:#dc3545;font-weight:bold;">TC:${tc.toFixed(1)}h</span>`;
                    }
                    displayEl.html(html);
                }

                mergedIntervals = [...mergedIntervals, ...basicIntervals];
                // sort & merge again for next iteration to keep it clean
                mergedIntervals = mergedIntervals.sort((a, b) => a[0] - b[0]);
                let tempMerged = [];
                if (mergedIntervals.length > 0) {
                    tempMerged.push([...mergedIntervals[0]]);
                    for (let i = 1; i < mergedIntervals.length; i++) {
                        let current = mergedIntervals[i];
                        let last = tempMerged[tempMerged.length - 1];
                        if (current[0] <= last[1]) {
                            last[1] = Math.max(last[1], current[1]);
                        } else {
                            tempMerged.push([...current]);
                        }
                    }
                }
                mergedIntervals = tempMerged;
                cumulativeHours = newCumulativeHours;
            });

            personCumulativeTimes[personId] = Math.round(cumulativeHours * 100) / 100;
        });

        // Step 4: Index currentSidebarData for fast lookup
        let sidebarDataMap = {};
        if (currentSidebarData) {
            currentSidebarData.forEach(p => {
                const c = p.employeeId || p.code;
                if (c) sidebarDataMap[c.toString()] = p;
            });
        }

        // Step 5: Update warnings on each personnel row in the main table
        $('.room-row .assignment-item:not(.foreign-assignment) .personnel-row').each(function() {
            const $row = $(this);
            const pid = $row.find('.person-select').val();

            // Remove old warning badges first
            $row.find('.custom-warning-badge').remove();

            if (!pid) return;

            // 1. Check Leave (Nghỉ phép)
            let isOnLeave = false;
            let isOnLongLeave = false;
            const personCode = employeeIdToCode[pid];
            if (personCode && currentSidebarData) {
                const personData = sidebarDataMap[personCode.toString()];
                if (personData) {
                    const dayKey = 'day' + currentSidebarDay;
                    const personShift = (personData.days && personData.days[dayKey]) ? (personData.days[
                        dayKey]?.shift ?? personData.days[dayKey]).toString().toUpperCase() : 'HC';
                    if (personShift === 'P' || personData.on_maternity_leave == 1) {
                        isOnLeave = true;
                    }
                    if (personData.on_long_leave == 1) {
                        isOnLongLeave = true;
                    }
                }
            }

            // 2. Check Overtime >= 8h
            const totalHours = personCumulativeTimes[pid.toString()] || 0;
            const overtime = Math.max(0, totalHours - 8);
            const isOvertimeExceeded = overtime >= 8;

            let headerRow = $row.find('.d-flex.align-items-center.w-100').first();

            if (isOnLeave) {
                const leaveBadge = $(
                    '<span class="badge badge-danger custom-warning-badge blink-animation ml-1 cursor-pointer" title="Nhân sự đang trong trạng thái nghỉ phép!" style="font-size:0.7rem;"><i class="fas fa-plane-departure mr-1"></i>Nghỉ phép</span>'
                );
                if (headerRow.find('.btn-remove-person').length > 0) {
                    leaveBadge.insertBefore(headerRow.find('.btn-remove-person'));
                } else {
                    headerRow.append(leaveBadge);
                }
            }

            if (isOnLongLeave) {
                const longLeaveBadge = $(
                    '<span class="badge custom-warning-badge blink-animation ml-1 cursor-pointer" title="Nhân sự đang nghỉ phép dài hạn!" style="font-size:0.7rem; color:#fff; background-color:#6f42c1;"><i class="fas fa-calendar-times mr-1"></i>Nghỉ phép dài hạn</span>'
                );
                if (headerRow.find('.btn-remove-person').length > 0) {
                    longLeaveBadge.insertBefore(headerRow.find('.btn-remove-person'));
                } else {
                    headerRow.append(longLeaveBadge);
                }
            }

            if (isOvertimeExceeded) {
                const otExceededBadge = $(
                    `<span class="badge badge-warning custom-warning-badge blink-animation ml-1 cursor-pointer" title="Tăng ca quá nhiều (TC: ${overtime.toFixed(1)}h >= 8h)!" style="font-size:0.7rem; color: #fff; background-color: #fd7e14;"><i class="fas fa-exclamation-triangle mr-1"></i>TC >= 8h (${overtime.toFixed(1)}h)</span>`
                );
                if (headerRow.find('.btn-remove-person').length > 0) {
                    otExceededBadge.insertBefore(headerRow.find('.btn-remove-person'));
                } else {
                    headerRow.append(otExceededBadge);
                }
            }
        });
        // ====================================================================

        if (!currentSidebarData) return;

        const filterUnder8h = $('#filter-under-8h').is(':checked');
        const filterOver8h = $('#filter-over-8h').is(':checked');

        $('.draggable-person').each(function() {
            const $el = $(this);
            const code = $el.attr('data-code');
            const personId = employeeCodeToId[code];
            const isLeave = $el.attr('data-shift-key') === 'P';

            // Remove existing badges container
            $el.find('.personnel-time-ranges').remove();

            let totalHours = 0;

            if (personId) {
                totalHours = personCumulativeTimes[personId.toString()] || 0;

                const assignments = [];

                // Get local assignments from Step 2 map instead of query selector inside loop
                const locals = personAssignments[personId.toString()] || [];
                locals.forEach(la => {
                    const roomRow = la.element.closest('.room-row');
                    const isSaved = !roomRow.find('.btn-save-room').hasClass('is-dirty');
                    const assId = la.element.closest('.assignment-item').attr('data-id');

                    let roomCode = 'Khác';
                    const customSelect = roomRow.find('.room-select-custom');
                    if (customSelect.length > 0) {
                        const selectedOption = customSelect.find('option:selected');
                        const selectedText = selectedOption.text().trim();
                        if (selectedText && !selectedText.startsWith('--')) {
                            roomCode = selectedText.split('-')[0].trim();
                        } else {
                            roomCode = 'Khác';
                        }
                    } else {
                        roomCode = roomRow.find('.room-name-cell b').text().trim() || 'NA';
                    }

                    assignments.push({
                        element: la.element,
                        assignment_id: assId,
                        room: roomCode,
                        start: la.start,
                        end: la.end,
                        is_local: true,
                        shift: la.shift,
                        is_saved: isSaved
                    });
                });

                // 2. Scan DB assignments from other groups/departments
                const dbList = dbAssignments[personId.toString()] || [];
                dbList.forEach(dbAss => {
                    const existsInDom = dbAss.assignment_id && $(
                        `.assignment-item[data-id="${dbAss.assignment_id}"]`).length > 0;
                    if (!existsInDom) {
                        assignments.push({
                            assignment_id: dbAss.assignment_id,
                            room: dbAss.room_code || 'Khác',
                            start: dbAss.start,
                            end: dbAss.end,
                            is_local: false,
                            group_name: dbAss.group_name,
                            is_saved: true
                        });
                    }
                });

                if (assignments.length > 0) {
                    // Sort by start time chronologically
                    assignments.sort((a, b) => {
                        const startA = a.start ? timeStrToMins(a.start) : 0;
                        const startB = b.start ? timeStrToMins(b.start) : 0;
                        return startA - startB;
                    });

                    let hasUnsaved = assignments.some(a => a.is_local && !a.is_saved);
                    let totalBadgeClass = hasUnsaved ? 'badge-danger' : 'badge-success';

                    let badgeHtml = '<div class="personnel-time-ranges mt-1">';
                    badgeHtml +=
                        `<span class="badge ${totalBadgeClass} text-white mr-1" style="font-size: 0.65rem; padding: 2px 4px; font-weight: bold;"><i class="fas fa-hourglass-half mr-1"></i>Tổng: ${totalHours}h</span>`;
                    assignments.forEach(a => {
                        if (a.is_local) {
                            let localBadgeClass = a.is_saved ? 'badge-info' : 'badge-danger';
                            badgeHtml +=
                                `<span class="badge ${localBadgeClass} text-white mr-1" style="font-size: 0.65rem; padding: 2px 4px; font-weight: normal;"><i class="far fa-clock mr-1"></i>${a.room}: ${a.start}-${a.end}</span>`;
                        } else {
                            badgeHtml +=
                                `<span class="badge text-white mr-1" style="font-size: 0.65rem; padding: 2px 4px; font-weight: normal; background-color: #6c757d;" title="Tổ khác: ${a.group_name}"><i class="fas fa-exchange-alt mr-1"></i>${a.group_name} (${a.room}): ${a.start}-${a.end}</span>`;
                        }
                    });
                    badgeHtml += '</div>';
                    $el.append(badgeHtml);
                }
            }

            // Apply filter under 8h / over 8h
            let showEl = true;
            if (filterUnder8h || filterOver8h) {
                showEl = false;
                if (filterUnder8h && totalHours < 8 && !isLeave) showEl = true;
                if (filterOver8h && totalHours > 8 && !isLeave) showEl = true;
            }
            if (showEl) {
                $el.show();
            } else {
                $el.hide();
            }
        });

        // Hide empty shift headers or update visible count
        $('.shift-header-item').each(function() {
            const shiftKey = $(this).attr('data-shift-key');
            const visibleCount = $(`.draggable-person[data-shift-key="${shiftKey}"]:visible`).length;
            if (visibleCount === 0) {
                $(this).hide();
            } else {
                $(this).show();
                $(this).find('.shift-count-badge').text(visibleCount);
            }
        });

        validateAllOverlaps();
    }

    function validateAllOverlaps() {
        $('.personnel-row').removeClass('overlap-warning');
        $('.personnel-row .overlap-badge-container, .personnel-row .overlap-badge').remove();

        let overlapExists = false;
        const personnelData = [];

        $('.room-row .assignment-item:not(.foreign-assignment)').each(function() {
            const $item = $(this);
            const startStr = $item.find('.start-time-input').val();
            const endStr = $item.find('.end-time-input').val();
            if (!startStr || !endStr) return;

            const sOffset = timeToOffset(startStr);
            let eOffset = timeToOffset(endStr);
            if (eOffset <= sOffset) {
                eOffset += 24.0;
            }

            $item.find('.personnel-row').each(function() {
                const $row = $(this);
                const pid = $row.find('.person-select').val();
                if (pid) {
                    const roomCode = $item.closest('.room-row').find('.room-name-cell b').text()
                        .trim() || 'Khác';
                    personnelData.push({
                        pid: pid.toString(),
                        start: sOffset,
                        end: eOffset,
                        $row: $row,
                        room: roomCode,
                        startStr: startStr,
                        endStr: endStr
                    });
                }
            });
        });

        for (let i = 0; i < personnelData.length; i++) {
            for (let j = i + 1; j < personnelData.length; j++) {
                const p1 = personnelData[i];
                const p2 = personnelData[j];
                if (p1.pid === p2.pid) {
                    if (p1.start < p2.end && p2.start < p1.end) {
                        overlapExists = true;

                        p1.$row.addClass('overlap-warning');
                        if (p1.$row.find('.overlap-badge').length === 0) {
                            let headerRow1 = p1.$row.find('.d-flex.align-items-center.w-100').first();
                            let badgeHtml1 =
                                `<span class="badge badge-danger overlap-badge ml-1 cursor-pointer" title="Trùng lịch với ca khác (${p2.startStr}-${p2.endStr} tại ${p2.room})" style="font-size:0.7rem;"><i class="fas fa-exclamation-triangle mr-1"></i>Trùng</span>`;
                            if (headerRow1.find('.btn-remove-person').length > 0) {
                                $(badgeHtml1).insertBefore(headerRow1.find('.btn-remove-person'));
                            } else {
                                headerRow1.append(badgeHtml1);
                            }
                        }

                        p2.$row.addClass('overlap-warning');
                        if (p2.$row.find('.overlap-badge').length === 0) {
                            let headerRow2 = p2.$row.find('.d-flex.align-items-center.w-100').first();
                            let badgeHtml2 =
                                `<span class="badge badge-danger overlap-badge ml-1 cursor-pointer" title="Trùng lịch với ca khác (${p1.startStr}-${p1.endStr} tại ${p1.room})" style="font-size:0.7rem;"><i class="fas fa-exclamation-triangle mr-1"></i>Trùng</span>`;
                            if (headerRow2.find('.btn-remove-person').length > 0) {
                                $(badgeHtml2).insertBefore(headerRow2.find('.btn-remove-person'));
                            } else {
                                headerRow2.append(badgeHtml2);
                            }
                        }
                    }
                }
            }
        }

        return overlapExists;
    }

    function markRoomDirty(row) {
        row.find('.btn-save-room').addClass('is-dirty').removeClass('btn-primary');
        // Mọi thay đổi nhân sự / ô Hoạt động đều đi qua đây → tính lại cảnh báo Nhân sự - Sản phẩm
        scheduleProductAuthRefresh(row);
    }

    function markRoomSaved(row) {
        row.find('.btn-save-room').removeClass('is-dirty').addClass('btn-primary');
    }

    function timeToOffset(timeStr) {
        if (!timeStr) return null;
        const parts = timeStr.split(':');
        let h = parseInt(parts[0], 10);
        let m = parseInt(parts[1], 10);
        let t = h + m / 60.0;
        let offset = t - 6.0;
        if (offset < 0) offset += 24.0;
        return offset;
    }

    function offsetToTime(offset) {
        let t = (offset % 24.0) + 6.0;
        if (t >= 24.0) t -= 24.0;
        let h = Math.floor(t);
        let m = Math.round((t - h) * 60);
        if (m === 60) {
            h++;
            m = 0;
        }
        if (h === 24) h = 0;
        return (h < 10 ? '0' + h : h) + ':' + (m < 10 ? '0' + m : m);
    }

    function findLongestGap(row, currentItemRow = null) {
        let occupied = [];
        row.find('.assignment-item').each(function() {
            if (currentItemRow && $(this)[0] === currentItemRow[0]) return;
            const s = $(this).find('.start-time-input').val();
            const e = $(this).find('.end-time-input').val();
            if (s && e) {
                let startOff = timeToOffset(s);
                let endOff = timeToOffset(e);
                if (endOff <= startOff) endOff += 24;
                occupied.push({
                    s: startOff,
                    e: endOff
                });
            }
        });

        // Merge overlaps
        occupied.sort((a, b) => a.s - b.s);
        let merged = [];
        if (occupied.length > 0) {
            let curr = occupied[0];
            for (let i = 1; i < occupied.length; i++) {
                if (occupied[i].s < curr.e) {
                    curr.e = Math.max(curr.e, occupied[i].e);
                } else {
                    merged.push(curr);
                    curr = occupied[i];
                }
            }
            merged.push(curr);
        }

        // Find gaps in [0, 24]
        let gaps = [];
        let lastE = 0;
        merged.forEach(m => {
            if (m.s > lastE) gaps.push({
                s: lastE,
                e: m.s
            });
            lastE = Math.max(lastE, m.e);
        });
        if (lastE < 24) gaps.push({
            s: lastE,
            e: 24
        });

        // Longest gap
        let longest = {
            s: 7.25,
            e: 16,
            len: 0
        }; // Default to HC if nothing
        gaps.forEach(g => {
            let len = g.e - g.s;
            if (len > longest.len) {
                longest = {
                    s: g.s,
                    e: g.e,
                    len: len
                };
            }
        });

        // Truncate to 24 if wrapped
        if (longest.e > 24) longest.e = 24;

        return {
            start: offsetToTime(longest.s),
            end: offsetToTime(longest.e)
        };
    }

    function updateTimelines() {
        const bgColors = ['#0d6efd', '#198754', '#dc3545', '#ffc107', '#0dcaf0', '#6f42c1', '#fd7e14'];

        $('.room-row').each(function() {
            const row = $(this);
            const timelineBg = row.find('.timeline-bg');
            if (timelineBg.length === 0) return;

            timelineBg.find('.timeline-segment').remove();

            let colorIndex = 0;
            row.find('.assignment-item').each(function() {
                const itemRow = $(this);
                const startStr = itemRow.find('.start-time-input').val();
                const endStr = itemRow.find('.end-time-input').val();

                if (startStr && endStr) {
                    let startOff = timeToOffset(startStr);
                    let endOff = timeToOffset(endStr);

                    if (endOff === 0 || endOff <= startOff) {
                        endOff += 24.0;
                    }

                    const dur = Math.min(24.0, endOff) - startOff;
                    if (dur > 0 && startOff < 24.0) {
                        const leftPct = (startOff / 24.0 * 100);
                        const widthPct = (dur / 24.0 * 100);

                        const color = bgColors[colorIndex % bgColors.length];
                        itemRow.css('border-left', `4px solid ${color}`);

                        const $seg = $(`<div class="timeline-segment">
                            <div class="resize-handle handle-start" style="position:absolute; left:0; top:0; width:6px; height:100%; cursor:col-resize; z-index:10;"></div>
                            <div class="resize-handle handle-end" style="position:absolute; right:0; top:0; width:6px; height:100%; cursor:col-resize; z-index:10;"></div>
                        </div>`).css({
                            position: 'absolute',
                            top: 0,
                            left: leftPct + '%',
                            width: widthPct + '%',
                            height: '100%',
                            background: color,
                            opacity: 0.8,
                            borderRadius: '3px',
                            boxShadow: '0 1px 2px rgba(0,0,0,0.2)'
                        }).attr('title', startStr + ' - ' + endStr);

                        // Lưu tham chiếu đến hàng ca để kéo
                        $seg.data('target-row', itemRow);

                        timelineBg.append($seg);
                        colorIndex++;
                    } else {
                        itemRow.css('border-left', 'none');
                    }
                } else {
                    itemRow.css('border-left', 'none');
                }
            });
        });
    }

    let isResizing = false;
    let currentHandle = null;
    let currentSeg = null;
    let currentTargetRow = null;
    let startX, startLeft, startWidth, containerWidth;

    $(document).on('mousedown', '.resize-handle', function(e) {
        e.preventDefault();
        isResizing = true;
        currentHandle = $(this);
        currentSeg = currentHandle.closest('.timeline-segment');
        currentTargetRow = currentSeg.data('target-row');

        const container = currentSeg.parent();
        containerWidth = container.width();

        startX = e.pageX;
        startLeft = parseFloat(currentSeg[0].style.left);
        startWidth = parseFloat(currentSeg[0].style.width);

        $(document).on('mousemove.resizing', function(em) {
            if (!isResizing) return;

            let deltaPx = em.pageX - startX;
            let deltaPct = (deltaPx / containerWidth) * 100;

            if (currentHandle.hasClass('handle-start')) {
                let newLeft = startLeft + deltaPct;
                let newWidth = startWidth - deltaPct;
                if (newWidth > 1) { // Min width 1%
                    currentSeg.css({
                        left: newLeft + '%',
                        width: newWidth + '%'
                    });

                    // Cập nhật input
                    let startOffset = (newLeft / 100) * 24.0;
                    currentTargetRow.find('.start-time-input').val(offsetToTime(startOffset));
                }
            } else {
                let newWidth = startWidth + deltaPct;
                if (newWidth > 1) {
                    currentSeg.css({
                        width: newWidth + '%'
                    });

                    // Cập nhật input
                    let endOffset = ((startLeft + newWidth) / 100) * 24.0;
                    currentTargetRow.find('.end-time-input').val(offsetToTime(endOffset));
                }
            }
        });

        $(document).on('mouseup.resizing', function() {
            if (isResizing) {
                isResizing = false;
                $(document).off('.resizing');
                updateTimelines(); // Vẽ lại chuẩn
                if (currentTargetRow) {
                    markRoomDirty(currentTargetRow.closest('.room-row'));
                }
                updateSidebarPersonnelTimes();
            }
        });
    });

    $(document).ready(function() {
        const productionCode = "{{ $production_code }}";



        // Theo dõi thay đổi trong các input/select/div
        $(document).on('change input', '.room-row select, .room-row input, .room-row .job-desc', function() {
            markRoomDirty($(this).closest('.room-row'));
        });

        // Xử lý dán dữ liệu vào ô hoạt động để bỏ định dạng
        $(document).on('paste', '.job-desc', function(e) {
            e.preventDefault();
            var text = '';
            if (e.originalEvent && e.originalEvent.clipboardData) {
                text = e.originalEvent.clipboardData.getData('text/plain');
            } else if (window.clipboardData) {
                text = window.clipboardData.getData('Text');
            }
            document.execCommand('insertText', false, text);
        });

        $(document).on('change', '.person-select', function() {
            if (!isProgrammaticChange) {
                $(this).attr('data-op-type', 'thủ công');
            }
            markRoomDirty($(this).closest('.room-row'));
            validateProfRequirement($(this).closest('.assignment-item'));
            validateShiftDiscrepancy($(this).closest('.assignment-item'));
            updateSidebarPersonnelTimes();
        });

        $(document).on('focus', '.start-time-input, .end-time-input', function() {
            $(this).data('prev-val', $(this).val());
        });

        $(document).on('change', '.start-time-input, .end-time-input', function() {
            const $el = $(this);
            $el.data('prev-val', $el.val());
            updateTimelines();
            updateSidebarPersonnelTimes();
        });

        // Initial validation of professional requirements for all assignment items
        $('.assignment-item').each(function() {
            validateProfRequirement($(this));
        });
        updateSidebarPersonnelTimes();

        $(document).on('change', '.shift-select', function() {
            const shift = $(this).val();
            const row = $(this).closest('.assignment-item');
            const startInput = row.find('.start-time-input');
            const endInput = row.find('.end-time-input');

            switch (shift) {
                case '1':
                    startInput.val('06:00');
                    endInput.val('14:00');
                    break;
                case '2':
                    startInput.val('14:00');
                    endInput.val('22:00');
                    break;
                case '3':
                    startInput.val('22:00');
                    endInput.val('06:00');
                    break;
                case '6':
                    startInput.val('01:00');
                    endInput.val('21:00');
                    break;
                case '4':
                    startInput.val('07:15');
                    endInput.val('16:00');
                    break;
                case '5':
                    const roomRow = $(this).closest('.room-row');
                    const gap = findLongestGap(roomRow, row);
                    startInput.val(gap.start);
                    endInput.val(gap.end);
                    break;
            }

            // Sync personnel sliders with the newly selected shift default times
            resetPersonnelTimesToShift(row);

            updateTimelines();
            validateShiftDiscrepancy(row);
            updateSidebarPersonnelTimes();
        });

        let isProgrammaticChange = false;

        function updatePersonnelLabels(container) {
            container.find('.personnel-row').each(function(index) {
                let label = String.fromCharCode(65 + index);
                let labelDiv = $(this).find('.personnel-label');
                if (labelDiv.length === 0) {
                    $(this).prepend(`<div class="personnel-label">${label}</div>`);
                } else {
                    labelDiv.text(label);
                }
            });
        }

        function addPersonRow(container, personId = null, opType = 'thủ công') {
            // Kiểm tra xem personId đã tồn tại trong container chưa
            if (personId) {
                let exists = false;
                container.find('.person-select').each(function() {
                    if ($(this).val() == personId) {
                        exists = true;
                        return false;
                    }
                });
                if (exists) return null;

                // Tìm dòng đầu tiên chưa chọn người để điền vào (Vị trí A, B, ...)
                let emptySelect = null;
                container.find('.person-select').each(function() {
                    if (!$(this).val()) {
                        emptySelect = $(this);
                        return false;
                    }
                });

                if (emptySelect) {
                    emptySelect.attr('data-op-type', opType);
                    let icon = emptySelect.siblings('.op-icon');
                    if (icon.length) {
                        if ((opType || '').toLowerCase() === 'tự động') {
                            icon.removeClass('fa-hand-paper text-secondary fa-copy text-success').addClass(
                                'fa-robot text-info').attr('title', 'Sắp tự động');
                        } else if ((opType || '').toLowerCase() === 'nhân bản') {
                            icon.removeClass('fa-hand-paper text-secondary fa-robot text-info').addClass(
                                'fa-copy text-success').attr('title', 'Nhân bản');
                        } else {
                            icon.removeClass('fa-robot text-info fa-copy text-success').addClass(
                                'fa-hand-paper text-secondary').attr('title', 'Sắp thủ công');
                        }
                    }
                    emptySelect.val(personId).trigger('change');
                    return emptySelect.closest('.personnel-row');
                }
            }

            let roomId = container.closest('.room-row').attr('data-room-id');
            let isCustom = container.closest('.room-row').find('.room-select-custom').length > 0;
            if (!roomId) roomId = container.closest('.room-row').find('.room-select-custom').val();
            let optionsHtml = getPersonOptionsForRoom(roomId, isCustom);

            const newPersonRow = $(`
                <div class="personnel-row d-flex flex-column p-1 border-bottom">
                    <div class="d-flex align-items-center w-100">
                        <div class="personnel-label"></div>
                    <div style="flex: 1" class="d-flex align-items-center">
                        <select class="form-control form-control-sm person-select mr-1" style="width: 65%; font-size: 0.75rem" data-op-type="${opType}">
                            ${optionsHtml}
                        </select>
                        ${(opType || '').toLowerCase() === 'tự động' 
                            ? '<i class="fas fa-robot text-info mr-1 op-icon" title="Sắp tự động" style="font-size: 0.8rem;"></i>' 
                            : ((opType || '').toLowerCase() === 'nhân bản' 
                                ? '<i class="fas fa-copy text-success mr-1 op-icon" title="Nhân bản" style="font-size: 0.8rem;"></i>'
                                : '<i class="fas fa-hand-paper text-secondary mr-1 op-icon" title="Sắp thủ công" style="font-size: 0.8rem;"></i>')}
                        <input type="text" class="form-control form-control-sm person-notif ml-1" 
                               style="width: 25%; font-size: 0.7rem; height: 28px; padding: 2px 5px;"
                               placeholder="Lưu ý...">
                    </div>
                        <i class="fas fa-times text-danger ml-1 btn-remove-person cursor-pointer"></i>
                    </div>
                    <div class="d-flex align-items-center w-100 pl-4 pr-2 mt-1 mb-1 time-slider-container">
                        <div class="time-slider flex-grow-1"></div>
                        <div class="time-display ml-2 font-weight-bold" style="font-size: 0.7rem; width: 140px; text-align: right; line-height: 1.4; flex-shrink: 0;"></div>
                        <input type="hidden" class="p-start-input" value="">
                        <input type="hidden" class="p-end-input" value="">
                    </div>
                </div>
            `);
            container.append(newPersonRow);
            updatePersonnelLabels(container);
            initTimeSlider(newPersonRow);

            if (personId) {
                newPersonRow.find('.person-select').val(personId).trigger('change');
            }
            initPersonSelect2(newPersonRow.find('.person-select'));

            return newPersonRow;
        }

        // Click to select multiple personnel
        $(document).on('click', '.draggable-person', function(e) {
            if ($(e.target).closest('.custom-control, .btn-view-skills, .btn-toggle-has-assign')
                .length > 0) {
                return;
            }
            if ($(this).hasClass('person-on-leave')) return;

            $(this).toggleClass('selected-for-drag');
        });

        // Drag & Drop Handlers
        $(document).on('dragstart', '.draggable-person', function(e) {
            const $this = $(this);
            if ($this.hasClass('person-on-leave')) {
                e.preventDefault();
                return;
            }

            let $draggedItems = $('.draggable-person.selected-for-drag');
            // If dragging an item that isn't selected, just drag that one item
            if (!$this.hasClass('selected-for-drag')) {
                $draggedItems = $this;
            }

            const personsData = [];
            $draggedItems.each(function() {
                personsData.push({
                    code: $(this).data('code'),
                    name: $(this).data('name'),
                    shiftKey: $(this).data('shift-key')
                });
            });

            e.originalEvent.dataTransfer.setData('text/plain', JSON.stringify(personsData));
            e.originalEvent.dataTransfer.effectAllowed = 'copy';
        });

        $(document).on('dragover', '.personnel-container', function(e) {
            e.preventDefault();
            e.originalEvent.dataTransfer.dropEffect = 'copy';
            $(this).addClass('drag-over');
        });

        $(document).on('dragleave', '.personnel-container', function(e) {
            $(this).removeClass('drag-over');
        });

        function getOfficialShift(personCode) {
            if (!currentSidebarData || !currentSidebarDay) return null;
            const person = currentSidebarData.find(p => (p.employeeId || p.code) == personCode);
            if (!person) return null;
            const dayKey = 'day' + currentSidebarDay;
            const dayData = person.days && person.days[dayKey];
            return dayData ? (dayData?.shift ?? dayData).toString().toUpperCase() : 'HC';
        }

        function checkShiftMismatch(personId, targetShiftCode, callback) {
            // Tìm code từ id
            let personCode = null;
            for (let code in employeeCodeToId) {
                if (employeeCodeToId[code] == personId) {
                    personCode = code;
                    break;
                }
            }
            if (!personCode) {
                callback(true);
                return;
            }

            const officialShift = getOfficialShift(personCode);
            // Chuẩn hóa targetShiftCode (1, 2, 3, 4 -> C1, C2, C3, HC)
            const shiftMapping = {
                '1': 'C1',
                '2': 'C2',
                '3': 'C3',
                '4': 'HC'
            };
            const normalizedTarget = shiftMapping[targetShiftCode] || 'KHÁC';

            if (officialShift && officialShift !== normalizedTarget) {
                Swal.fire({
                    title: 'Cảnh báo lệch ca',
                    text: `Nhân viên này có lịch trực chính thức là ${officialShift}, nhưng bạn đang sắp vào ${normalizedTarget}. Bạn có muốn tiếp tục?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Đồng ý',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        callback(true);
                    } else {
                        callback(false);
                    }
                });
            } else {
                callback(true);
            }
        }

        function checkTimeOverlapForEmployee(personId, currentAssignmentItem) {
            if (!personId) return {
                overlap: false
            };

            const startStr = currentAssignmentItem.find('.start-time-input').val();
            const endStr = currentAssignmentItem.find('.end-time-input').val();
            if (!startStr || !endStr) return {
                overlap: false
            };

            const sOffset = timeToOffset(startStr);
            let eOffset = timeToOffset(endStr);
            if (eOffset <= sOffset) {
                eOffset += 24.0;
            }

            let hasOverlap = false;
            let overlapMsg = '';

            // 1. Scan DOM
            $('.room-row .assignment-item:not(.foreign-assignment)').each(function() {
                const $item = $(this);
                if ($item.is(currentAssignmentItem)) return; // Skip ourselves!

                let hasPerson = false;
                $item.find('.personnel-container .person-select').each(function() {
                    if ($(this).val() == personId.toString()) {
                        hasPerson = true;
                    }
                });

                if (hasPerson) {
                    const otherStart = $item.find('.start-time-input').val();
                    const otherEnd = $item.find('.end-time-input').val();
                    if (otherStart && otherEnd) {
                        const sOther = timeToOffset(otherStart);
                        let eOther = timeToOffset(otherEnd);
                        if (eOther <= sOther) {
                            eOther += 24.0;
                        }

                        if (sOffset < eOther && sOther < eOffset) {
                            hasOverlap = true;
                            const roomRow = $item.closest('.room-row');
                            let roomCode = 'Khác';
                            const customSelect = roomRow.find('.room-select-custom');
                            if (customSelect.length > 0) {
                                const selectedOption = customSelect.find('option:selected');
                                const selectedText = selectedOption.text().trim();
                                if (selectedText && !selectedText.startsWith('--')) {
                                    roomCode = selectedText.split('-')[0].trim();
                                }
                            } else {
                                roomCode = roomRow.find('.room-name-cell b').text().trim() || 'NA';
                            }
                            overlapMsg =
                                `Trùng lịch trên trang hiện tại: Nhân sự đã được phân công tại phòng ${roomCode} trong khoảng ${otherStart} - ${otherEnd}.`;
                            return false; // Break loop
                        }
                    }
                }
            });

            if (hasOverlap) {
                return {
                    overlap: true,
                    message: overlapMsg
                };
            }

            // 2. Scan DB assignments
            const dbList = dbAssignments[personId.toString()] || [];
            const currentFilterGroup = $('select[name="group_code"]').val() || '';

            for (const dbAss of dbList) {
                // Chỉ bật cảnh báo liên quan đến tổ đang chọn (bỏ qua nếu dbAss khác tổ)
                if (currentFilterGroup !== '' && dbAss.group_id && dbAss.group_id.toString() !==
                    currentFilterGroup.toString()) {
                    continue;
                }

                const existsInDom = dbAss.assignment_id && $(
                    `.assignment-item[data-id="${dbAss.assignment_id}"]`).length > 0;
                if (existsInDom) continue;

                const sOther = timeToOffset(dbAss.start);
                let eOther = timeToOffset(dbAss.end);
                if (eOther <= sOther) {
                    eOther += 24.0;
                }

                if (sOffset < eOther && sOther < eOffset) {
                    return {
                        overlap: true,
                        message: `Trùng lịch với tổ khác: Nhân sự đã được phân công tại ${dbAss.group_name} (${dbAss.room_name}) trong khoảng ${dbAss.start} - ${dbAss.end}.`
                    };
                }
            }

            return {
                overlap: false
            };
        }

        function checkRoomAuthorization(personId, roomId, $roomRow, callback) {
            // Bỏ qua kiểm tra định mức cho "Công tác khác"
            if ($roomRow && ($roomRow.find('.room-select-custom').length > 0 || ($roomRow.attr('data-sp-id') &&
                    $roomRow.attr('data-sp-id').startsWith('EXT_')))) {
                callback(true);
                return;
            }

            if (!roomId) {
                callback(true);
                return;
            }

            const skillData = personnelSkills[personId];
            if (!skillData) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Không được phép',
                    text: 'Nhân sự này chưa được định mức (phân quyền) làm việc tại bất kỳ phòng nào.'
                });
                callback(false);
                return;
            }

            const pairs = skillData.split('|');
            const allowedRoomIds = pairs.map(p => p.split(':')[0]);

            if (!allowedRoomIds.includes(roomId.toString())) {
                const roomName = roomNames[roomId] || 'phòng này';
                Swal.fire({
                    icon: 'warning',
                    title: 'Không được phép',
                    text: `Nhân sự này chưa được phép để làm việc tại: ${roomName}.`
                });
                callback(false);
            } else {
                callback(true);
            }
        }

        $(document).on('drop', '.personnel-container', async function(e) {
            e.preventDefault();
            $(this).removeClass('drag-over');

            const dataStr = e.originalEvent.dataTransfer.getData('text/plain');
            if (!dataStr) return;

            try {
                let persons = JSON.parse(dataStr);
                if (!Array.isArray(persons)) {
                    persons = [persons];
                }

                const $container = $(this);
                const $roomRow = $container.closest('.room-row');
                const roomId = $roomRow.attr('data-room-id');
                const targetShiftCode = $container.closest('.assignment-item').find('.shift-select')
                    .val();

                for (const person of persons) {
                    if (person.shiftKey === 'P') {
                        await Swal.fire({
                            icon: 'warning',
                            title: 'Không thể sắp lịch',
                            text: `Nhân sự ${person.name} đang nghỉ phép (P), không thể sắp vào ca sản xuất.`
                        });
                        continue;
                    }

                    const personId = employeeCodeToId[person.code];
                    if (personId) {
                        // 1. Kiểm tra định mức phòng (Authorization)
                        const isAuthorized = await new Promise(resolve => {
                            checkRoomAuthorization(personId, roomId, $roomRow, resolve);
                        });
                        if (!isAuthorized) continue;

                        // 2. Kiểm tra lệch ca (Shift Mismatch)
                        const canProceed = await new Promise(resolve => {
                            checkShiftMismatch(personId, targetShiftCode, resolve);
                        });

                        if (canProceed) {
                            isProgrammaticChange = true;
                            const newRow = addPersonRow($container, personId);
                            isProgrammaticChange = false;

                            if (newRow) {
                                markRoomDirty($container.closest('.room-row'));
                            }
                        }
                    } else {
                        await Swal.fire({
                            icon: 'warning',
                            title: 'Thông báo',
                            text: `Không tìm thấy nhân sự có mã ${person.code} trong hệ thống.`
                        });
                    }
                }

                updateSidebarHighlights();
                $('.draggable-person').removeClass('selected-for-drag');

            } catch (err) {
                console.error("Drop error:", err);
            }
        });

        $(document).on('click', '.btn-add-person', function() {
            const container = $(this).closest('td').find('.personnel-container');
            addPersonRow(container);
            markRoomDirty($(this).closest('.room-row'));
            updateSidebarHighlights();
        });

        $(document).on('click', '.btn-remove-person', function() {
            const container = $(this).closest('.personnel-container');
            const item = $(this).closest('.assignment-item');
            const row = $(this).closest('.room-row');

            $(this).closest('.personnel-row').remove();

            if (container.find('.personnel-row').length === 0) {
                const $target = item.find('.job-desc');
                $target.empty();

                const planItems = row.find('.theory-cell .plan-item');
                planItems.each(function() {
                    const planStart = $(this).data('start');
                    const planHtml = $(this).find('.plan-text').parent().prop('outerHTML');
                    if ($target.find(`.plan-item[data-start="${planStart}"]`).length === 0) {
                        $target.append(planHtml);
                    }
                });

                const items = $target.find('.plan-item').get();
                items.sort(function(a, b) {
                    const startA = $(a).data('start');
                    const startB = $(b).data('start');
                    return startA < startB ? -1 : (startA > startB ? 1 : 0);
                });

                $target.empty();
                $.each(items, function(i, itm) {
                    const $itm = $(itm).clone();
                    $itm.removeClass(
                        'hover-show-btn position-relative mb-1 pb-1 border-bottom');
                    $itm.css({
                        'margin-bottom': '2px',
                        'padding-bottom': '0',
                        'border-bottom': 'none'
                    });
                    $itm.find('.btn-copy-plan').remove();
                    $target.append($itm);
                });
                normalizeJobDesc($target);
            }

            updatePersonnelLabels(container);
            markRoomDirty(row);
            updateSidebarHighlights();
            validateProfRequirement(item);
            updateSidebarPersonnelTimes();
            toggleCloneShiftButton(item);
        });

        function toggleCloneShiftButton($assignmentItem) {
            let hasPerson = false;
            $assignmentItem.find('.person-select').each(function() {
                if ($(this).val() && $(this).val() !== '') {
                    hasPerson = true;
                }
            });
            if (hasPerson) {
                $assignmentItem.find('.btn-clone-shift').show();
            } else {
                $assignmentItem.find('.btn-clone-shift').hide();
            }
        }

        $(document).on('change', '.person-select, .person-notif, .off-stream-check', function() {
            const $el = $(this);
            const $roomRow = $el.closest('.room-row');
            markRoomDirty($roomRow);

            if ($el.hasClass('person-select')) {
                validateProfRequirement($el.closest('.assignment-item'));
                updateSidebarPersonnelTimes();
                const personId = $el.val();

                if (isProgrammaticChange) {
                    return;
                }

                if (personId) {
                    const roomId = $roomRow.attr('data-room-id');
                    const targetShiftCode = $el.closest('.assignment-item').find('.shift-select').val();

                    // 1. Kiểm tra định mức phòng
                    checkRoomAuthorization(personId, roomId, $roomRow, function(isAuthorized) {
                        if (!isAuthorized) {
                            isProgrammaticChange = true;
                            $el.val(null).trigger('change');
                            isProgrammaticChange = false;
                            return;
                        }
                        // 2. Kiểm tra lệch ca
                        checkShiftMismatch(personId, targetShiftCode, function(canProceed) {
                            if (!canProceed) {
                                isProgrammaticChange = true;
                                $el.val(null).trigger('change');
                                isProgrammaticChange = false;
                            }
                            if (canProceed) {
                                toggleCloneShiftButton($el.closest('.assignment-item'));
                            }
                            updateSidebarHighlights();
                        });
                    });
                } else {
                    toggleCloneShiftButton($el.closest('.assignment-item'));
                    updateSidebarHighlights();
                }
            }
        });

        $(document).on('click', '.btn-view-skills', function() {
            let personId = $(this).attr('data-id');
            if (!personId) {
                // Try to get from sidebar if clicked there
                const $parent = $(this).closest('.draggable-person');
                if ($parent.length) {
                    const code = $parent.data('code');
                    personId = employeeCodeToId[code];
                }
            }

            if (!personId) return;

            const info = personnelInfo[personId];
            const skillData = personnelSkills[personId];

            $('#skill-modal-name').text(info.name);
            $('#skill-modal-code').text('Mã NV: ' + info.code);

            let html = '';
            if (skillData) {
                const pairs = skillData.split('|');
                pairs.forEach(pair => {
                    const [roomId, level] = pair.split(':');
                    const rName = roomNames[roomId] || 'Phòng không xác định';
                    const lvlClass = 'lvl-' + level;

                    html += `
                        <tr>
                            <td class="align-middle">${rName}</td>
                            <td class="text-center align-middle">
                                <span class="badge ${lvlClass}" style="width: 40px; padding: 5px 0;">${level}</span>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html =
                    '<tr><td colspan="2" class="text-center py-4 text-muted">Chưa cập nhật bậc kỹ năng.</td></tr>';
            }

            $('#skill-modal-body').html(html);
            $('#modalSkillView').modal('show');
        });

        function updateSidebarHighlights() {
            const assignedCounts = {};
            const employeeShiftMap = {};

            // Lấy ca thực tế của nhân sự từ sidebar
            $('.draggable-person').each(function() {
                const code = $(this).data('code');
                const id = employeeCodeToId[code];
                const shiftKey = $(this).data('shift-key'); // C1, C2, C3, C4, HC, P
                if (id && shiftKey) {
                    employeeShiftMap[id.toString()] = shiftKey.toUpperCase();
                }
            });

            const mapAssignedShiftToKey = function(val) {
                if (val == '1') return 'C1';
                if (val == '2') return 'C2';
                if (val == '3') return 'C3';
                if (val == '6') return 'C4';
                if (val == '4') return 'HC';
                return 'Khác';
            };

            $('.person-select').each(function() {
                const val = $(this).val();
                const $personnelRow = $(this).closest('.personnel-row');

                if (val) {
                    const idStr = val.toString();
                    assignedCounts[idStr] = (assignedCounts[idStr] || 0) + 1;

                    // Logic kiểm tra lệch ca
                    const empShift = employeeShiftMap[idStr];
                    if (empShift) {
                        const $assignmentItem = $(this).closest('.assignment-item');
                        const shiftSelectVal = $assignmentItem.find('.shift-select').val();
                        const assignedShiftKey = mapAssignedShiftToKey(shiftSelectVal);

                        if (assignedShiftKey !== 'Khác' && empShift !== assignedShiftKey) {
                            $personnelRow.addClass('shift-mismatch');
                        } else {
                            $personnelRow.removeClass('shift-mismatch');
                        }
                    } else {
                        $personnelRow.removeClass('shift-mismatch');
                    }
                } else {
                    $personnelRow.removeClass('shift-mismatch');
                }
            });

            $('.draggable-person').each(function() {
                const code = $(this).data('code');
                const id = employeeCodeToId[code];
                const $item = $(this);
                const shiftKey = $item.data('shift-key') ? $item.data('shift-key').toLowerCase() : '';

                let $badge = $item.find('.assign-count-badge');
                const count = (id && assignedCounts[id.toString()]) ? assignedCounts[id.toString()] : 0;

                if (count > 0) {
                    if ($badge.length === 0) {
                        const $rightSpan = $item.find('.float-right');
                        $badge = $(
                            `<span class="badge badge-success badge-pill assign-count-badge mr-1" style="font-size: 0.7rem; padding: 2px 5px; background-color: #28a745; color: white;" title="Số lần phân công trong ngày">${count}</span>`
                        );
                        $rightSpan.prepend($badge);
                    } else {
                        $badge.text(count).show();
                    }
                    $item.addClass('person-assigned');
                    $item.addClass('person-assigned-' + shiftKey);
                } else {
                    if ($badge.length > 0) {
                        $badge.hide();
                    }
                    $item.removeClass('person-assigned');
                    $item.removeClass(
                        'person-assigned-c1 person-assigned-c2 person-assigned-c3 person-assigned-hc person-assigned-khác'
                    );
                }
            });
        }

        function autoFillTheoryForShift($roomRow, $targetItem, startHM, endHM) {
            const planItems = $roomRow.find('.theory-cell .plan-item');
            const $targetDesc = $targetItem.find('.job-desc');
            $targetDesc.empty();

            planItems.each(function() {
                const planStart = $(this).data('start');
                if (!planStart) return;

                let isMatch = false;
                if (startHM <= endHM) {
                    if (planStart >= startHM && planStart < endHM) {
                        isMatch = true;
                    }
                } else {
                    if (planStart >= startHM || planStart < endHM) {
                        isMatch = true;
                    }
                }

                if (isMatch) {
                    const planHtml = $(this).find('.plan-text').parent().prop('outerHTML');
                    if ($targetDesc.find('.plan-item[data-start="' + planStart + '"]').length === 0) {
                        $targetDesc.append(planHtml);
                    }
                }
            });

            const items = $targetDesc.find('.plan-item').get();
            items.sort(function(a, b) {
                const startA = $(a).data('start');
                const startB = $(b).data('start');
                return startA < startB ? -1 : (startA > startB ? 1 : 0);
            });

            $targetDesc.empty();
            $.each(items, function(i, itm) {
                const $itm = $(itm).clone();
                $itm.removeClass('hover-show-btn position-relative mb-1 pb-1 border-bottom');
                $itm.css({
                    'margin-bottom': '2px',
                    'padding-bottom': '0',
                    'border-bottom': 'none'
                });
                $itm.find('.btn-copy-plan').remove();
                $targetDesc.append($itm);
            });
            normalizeJobDesc($targetDesc);
        }

        function addShiftHtml(nextShift, startTime, endTime) {
            return `
                <tr class="assignment-item" data-theory-start="${startTime}" data-theory-end="${endTime}">
                    <td style="width: 14.3%">
                        <div class="d-flex flex-column align-items-center">
                            <select class="form-control form-control-sm shift-select mb-1">
                                <option value="1" ${nextShift == '1' ? 'selected' : ''}>1</option>
                                <option value="2" ${nextShift == '2' ? 'selected' : ''}>2</option>
                                <option value="3" ${nextShift == '3' ? 'selected' : ''}>3</option>
                                <option value="6" ${nextShift == '6' ? 'selected' : ''}>4</option>
                                <option value="4" ${nextShift == '4' ? 'selected' : ''}>HC</option>
                                <option value="5" ${nextShift == '5' ? 'selected' : ''}>Khác</option>
                            </select>
                            <input type="time" class="form-control form-control-sm start-time-input mb-1" value="${startTime}">
                            <input type="time" class="form-control form-control-sm end-time-input mb-1" value="${endTime}">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-users"></i></span>
                                </div>
                                <input type="number" class="form-control person-count-input" value="1" min="1" title="Số lượng nhân sự cần">
                            </div>
                            <div class="input-group input-group-sm mt-1" title="Nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="font-size:0.7rem;padding:2px 5px;"><i class="fas fa-star"></i></span>
                                </div>
                                <input type="number" class="form-control professional-count-input" value="1" min="0" style="font-size:0.75rem;" title="Số lượng nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có" placeholder="Cấp ≥3">
                            </div>
                        </div>
                    </td>
                    <td style="width: 36.1%" class="p-0">
                        <div class="personnel-container">
                        </div>
                        <div class="text-left p-1" style="border-top: 1px dashed #eee"><a href="javascript:void(0)" class="btn-add-person"><i class="fas fa-plus-square"></i></a></div>
                    </td>
                    <td style="width: 44.4%">
                        <div class="form-control form-control-sm job-desc" contenteditable="true" style="min-height: 80px; height: auto; white-space: pre-wrap;" placeholder="Nội dung..."></div>
                    </td>
                    <td style="width: 5.3%" class="text-center">
                        <i class="fas fa-times-circle btn-remove-shift cursor-pointer text-danger mb-2" style="font-size: 1.1rem" title="Xóa ca này"></i>
                        <br/>
                        <i class="fas fa-copy btn-clone-shift cursor-pointer text-info mt-1" style="font-size: 1.1rem; display: none;" title="Nhân bản ca này"></i>
                    </td>
                </tr>
            `;
        }

        $(document).on('click', '.btn-add-shift', function() {
            const container = $(this).closest('tr').find('.assignment-container');

            // Tìm các ca hiện có trong container này
            let existingShifts = [];
            container.find('.shift-select').each(function() {
                existingShifts.push($(this).val());
            });

            let nextShift = '5'; // Mặc định là Khác
            let startTime = '07:15';
            let endTime = '16:00';

            if (existingShifts.length === 0) {
                if (productionCode === 'PXV1') {
                    nextShift = '1';
                    startTime = '06:00';
                    endTime = '14:00';
                } else {
                    nextShift = '4';
                    startTime = '07:15';
                    endTime = '16:00';
                }
            } else {
                if (!existingShifts.includes('1')) {
                    nextShift = '1';
                    startTime = '06:00';
                    endTime = '14:00';
                } else if (!existingShifts.includes('2')) {
                    nextShift = '2';
                    startTime = '14:00';
                    endTime = '22:00';
                } else if (!existingShifts.includes('3')) {
                    nextShift = '3';
                    startTime = '22:00';
                    endTime = '06:00';
                } else if (!existingShifts.includes('6')) {
                    nextShift = '6';
                    startTime = '01:00';
                    endTime = '21:00';
                } else {
                    nextShift = '5';
                    const roomRow = $(this).closest('.room-row');
                    const gap = findLongestGap(roomRow);
                    startTime = gap.start;
                    endTime = gap.end;
                }
            }

            const personnel_options = "";

            const newRow = $(addShiftHtml(nextShift, startTime, endTime));
            container.append(newRow);

            if (newRow.find('.personnel-row').length === 0) {
                addPersonRow(newRow.find('.personnel-container'));
            }

            const roomRow = $(this).closest('.room-row');
            autoFillTheoryForShift(roomRow, newRow, startTime, endTime);

            newRow.find('.btn-clone-shift').show();

            // Tự động điền số lượng nhân sự định mức
            newRow.find('.shift-select').trigger('change');

            updateTimelines();
            markRoomDirty($(this).closest('.room-row'));
        });

        // Tự động gợi ý số lượng nhân sự khi đổi ca
        $(document).on('change', '.shift-select', function() {
            $(this).closest('.assignment-item').find('.person-count-input').val(1);
            // Reset professional count khi đổi ca
            $(this).closest('.assignment-item').find('.professional-count-input').val(1);
        });

        // Validation: professional-count không được vượt person-count
        $(document).on('input change', '.person-count-input', function() {
            const $item = $(this).closest('.assignment-item');
            const total = parseInt($(this).val()) || 0;
            const $prof = $item.find('.professional-count-input');
            const prof = parseInt($prof.val()) || 0;
            if (prof > total) {
                $prof.val(total);
                $prof.addClass('is-invalid');
                setTimeout(() => $prof.removeClass('is-invalid'), 1500);
            }
        });

        $(document).on('input change', '.professional-count-input', function() {
            const $item = $(this).closest('.assignment-item');
            const total = parseInt($item.find('.person-count-input').val()) || 0;
            const prof = parseInt($(this).val()) || 0;
            if (prof > total) {
                $(this).val(total);
                $(this).addClass('is-invalid');
                setTimeout(() => $(this).removeClass('is-invalid'), 1500);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'warning',
                    title: 'Số nhân sự chuyên nghiệp không thể vượt tổng nhân sự cần',
                    showConfirmButton: false,
                    timer: 2500
                });
            }
            if (prof < 0) $(this).val(0);
            validateProfRequirement($item);
        });

        $(document).on('click', '.btn-remove-shift', function() {
            const row = $(this).closest('.assignment-item');
            const assignmentId = row.data('id');
            if (assignmentId) {
                Swal.fire({
                    title: 'Xác nhận xóa?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Đồng ý',
                    cancelButtonText: 'Hủy'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('pages.assignment.production.destroy', ['id' => ':id']) }}"
                                .replace(':id', assignmentId),
                            method: "DELETE",
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                if (res.success) {
                                    const roomRow = row.closest('.room-row');
                                    const roomId = roomRow.attr('data-room-id');
                                    const isCustomTask = !roomId || roomId === '';

                                    row.remove();

                                    if (isCustomTask && roomRow.find(
                                            '.assignment-item').length === 0) {
                                        roomRow.remove();
                                    }

                                    updateTimelines();
                                    updateSidebarHighlights();
                                    updateSidebarPersonnelTimes();
                                }
                            }
                        });
                    }
                });
            } else {
                const roomRow = $(this).closest('.room-row');
                const roomId = roomRow.attr('data-room-id');
                const isCustomTask = !roomId || roomId === '';

                if (row.closest('.assignment-container').find('.assignment-item').length > 1) {
                    row.remove();
                    updateTimelines();
                    markRoomDirty(roomRow);
                    updateSidebarHighlights();
                    updateSidebarPersonnelTimes();
                } else if (isCustomTask) {
                    // Nếu là công tác khác và là ca cuối cùng, cho phép hủy cả dòng
                    Swal.fire({
                        title: 'Hủy công tác này?',
                        text: "Toàn bộ thông tin dòng này sẽ bị xóa!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Đồng ý hủy',
                        cancelButtonText: 'Quay lại'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            roomRow.fadeOut(300, function() {
                                $(this).remove();
                                updateTimelines();
                                updateSidebarHighlights();
                                updateSidebarPersonnelTimes();
                            });
                        }
                    });
                }
            }
        });

        function saveRoom(row, silent = false, force = false) {
            return new Promise((resolve, reject) => {
                const btn = row.find('.btn-save-room');

                // Chỉ gửi request nếu có thay đổi hoặc được force lưu
                if (!force && !btn.hasClass('is-dirty')) {
                    return resolve(false);
                }

                const assignments = [];
                let validationError = null;
                const isOffStream = row.find('.off-stream-check').is(':checked') ? 1 : 0;
                row.find('.assignment-item:not(.foreign-assignment)').each(function(idx) {
                    const p_list = [];
                    $(this).find('.personnel-row').each(function() {
                        const pid = $(this).find('.person-select').val();
                        let pStart = $(this).find('.p-start-input').val() || '';
                        let pEnd = $(this).find('.p-end-input').val() || '';
                        if (pid) p_list.push({
                            personnel_id: pid,
                            notification: $(this).find('.person-notif').val(),
                            operation_type: $(this).find('.person-select').attr(
                                'data-op-type') || 'thủ công',
                            start: pStart,
                            end: pEnd
                        });
                    });

                    const jobDesc = $(this).find('.job-desc').html().trim();
                    const shiftName = $(this).find('.shift-select option:selected').text();

                    if (!jobDesc || jobDesc === '<br>' || jobDesc === 'Nội dung...') {
                        validationError = `Ca ${shiftName}: Vui lòng nhập nội dung công việc.`;
                        return false;
                    }
                    if (p_list.length === 0) {
                        return true;
                    }

                    assignments.push({
                        shift: $(this).find('.shift-select').val(),
                        start_time: $(this).find('.start-time-input').val(),
                        end_time: $(this).find('.end-time-input').val(),
                        job_description: jobDesc,
                        number_of_employes: $(this).find('.person-count-input').val() ||
                            0,
                        num_of_per_level_3: $(this).find('.professional-count-input')
                            .val() || 0,
                        off_stream: isOffStream,
                        personnel_list: p_list
                    });
                });

                if (validationError) {
                    if (!silent) Swal.fire('Thiếu thông tin', validationError, 'warning');
                    return resolve(false);
                }

                // Nếu không có ca nào, vẫn cho phép gửi để xóa sạch ca cũ của phòng đó
                btn.prop('disabled', true);
                const roomId = row.attr('data-room-id');
                let spId = row.attr('data-sp-id');

                // Fallback nếu thiếu cả roomId và spId (có thể do trang chưa reload)
                if (!roomId && (!spId || spId === 'undefined')) {
                    spId = 'EXT_FALLBACK_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
                    row.attr('data-sp-id', spId);
                }

                $.ajax({
                    url: "{{ route('pages.assignment.production.store') }}",
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        sp_id: spId,
                        room_id: roomId,
                        reportedDate: "{{ $reportedDate }}",
                        production_code: "{{ $production_code }}",
                        stage_groups_code: $('select[name="group_code"]').val() || row.attr(
                            'data-group-code'),
                        assignments: assignments
                    },
                    success: function(res) {
                        if (res.success) {
                            if (!silent) Swal.fire('Thành công', res.message, 'success');
                            markRoomSaved(row);
                            resolve(true);
                        } else {
                            if (!silent) Swal.fire('Lỗi', res.message, 'error');
                            resolve(false);
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Lỗi kết nối server';
                        if (!silent) Swal.fire('Lỗi', 'Không thể lưu phòng ' + row.find(
                            '.room-name-cell b').text() + ': ' + msg, 'error');
                        resolve(false);
                    },
                    complete: function() {
                        btn.prop('disabled', false);
                    }
                });
            });
        }

        $(document).on('click', '.btn-save-room', async function() {
            let checkPol = checkOvertimePolicyBeforeSave();
            // Đã bỏ chặn lưu khi có lỗi chính sách theo yêu cầu, chỉ cảnh báo ở UI
            if (validateAllOverlaps()) {
                const result = await Swal.fire({
                    title: 'Cảnh báo',
                    text: 'Có nhân sự đang bị phân công trùng giờ làm việc. Bạn có chắc chắn muốn lưu lại các phân công trùng giờ này không?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Có, lưu lại',
                    cancelButtonText: 'Không lưu'
                });
                if (!result.isConfirmed) return;
            }
            saveRoom($(this).closest('.room-row'));
        });

        $(document).on('click', '#btn-save-all', async function() {
            let checkPol = checkOvertimePolicyBeforeSave();
            // Đã bỏ chặn lưu khi có lỗi chính sách theo yêu cầu, chỉ cảnh báo ở UI
            if (validateAllOverlaps()) {
                const result = await Swal.fire({
                    title: 'Cảnh báo',
                    text: 'Có nhân sự đang bị phân công trùng giờ làm việc. Bạn có chắc chắn muốn lưu toàn bộ lịch bao gồm cả các phân công trùng giờ này không?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Có, lưu toàn bộ',
                    cancelButtonText: 'Không lưu'
                });
                if (!result.isConfirmed) return;
            }

            const rows = $('.room-row');
            let successCount = 0;
            let totalProcessed = 0;

            Swal.fire({
                title: 'Đang lưu...',
                html: 'Vui lòng chờ trong giây lát',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const errors = [];
            for (let i = 0; i < rows.length; i++) {
                const $row = $(rows[i]);
                const roomName = $row.find('.room-name-cell b').text() || 'Công tác khác';
                const roomId = $row.attr('data-room-id');
                let spId = $row.attr('data-sp-id');

                // Fallback ID cho công việc ngoài lịch chưa có mã định danh
                if (!roomId && (!spId || spId === 'undefined')) {
                    spId = 'EXT_FB_ALL_' + Date.now() + '_' + i;
                    $row.attr('data-sp-id', spId);
                }

                if (!roomId && !spId) {
                    totalProcessed++;
                    continue;
                }

                // Kiểm tra hợp lệ giống saveRoom: bỏ qua ca trống (không có nhân sự),
                // chỉ báo lỗi khi ca CÓ nhân sự nhưng thiếu nội dung công việc.
                let validationError = null;
                $row.find('.assignment-item:not(.foreign-assignment)').each(function() {
                    let pCount = 0;
                    $(this).find('.person-select').each(function() {
                        if ($(this).val()) pCount++;
                    });
                    if (pCount === 0)
                        return true; // Ca trống -> bỏ qua, không chặn cả phòng

                    const jobDesc = $(this).find('.job-desc').html().trim();
                    if (!jobDesc || jobDesc === '<br>' || jobDesc === 'Nội dung...') {
                        const shiftName = $(this).find('.shift-select option:selected')
                            .text();
                        validationError = `Ca ${shiftName}: chưa nhập nội dung công việc`;
                        return false; // Break loop
                    }
                });

                if (validationError) {
                    errors.push(`${roomName}: ${validationError}`);
                    totalProcessed++;
                    continue; // Bỏ qua không lưu, có báo lỗi rõ ràng
                }

                const roomAssignments = getRoomAssignments($row);
                if (roomAssignments.length === 0) {
                    totalProcessed++;
                    continue; // Không có ca hợp lệ nào để lưu
                }

                try {
                    const res = await $.ajax({
                        url: "{{ route('pages.assignment.production.store') }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            sp_id: spId,
                            room_id: roomId,
                            reportedDate: "{{ $reportedDate }}",
                            production_code: "{{ $production_code }}",
                            stage_groups_code: $('select[name="group_code"]').val() || $row
                                .attr('data-group-code'),
                            assignments: roomAssignments
                        }
                    });

                    if (res.success) {
                        successCount++;
                        markRoomSaved($row);
                    } else {
                        errors.push(`${roomName}: ${res.message}`);
                    }
                } catch (xhr) {
                    const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Lỗi kết nối';
                    errors.push(`${roomName}: ${msg}`);
                }
                totalProcessed++;
            }

            if (errors.length > 0) {
                Swal.fire({
                    title: 'Hoàn tất có lỗi',
                    html: `Đã lưu thành công ${successCount}/${rows.length} phòng.<br/><br/><b>Lỗi:</b><br/>${errors.join('<br/>')}`,
                    icon: 'warning'
                });
            } else if (successCount === 0) {
                Swal.fire('Không có gì để lưu',
                    'Không có phòng nào hợp lệ để lưu. Vui lòng kiểm tra lại nội dung công việc và nhân sự được phân công.',
                    'info');
            } else {
                Swal.fire('Hoàn tất', `Đã lưu thành công ${successCount}/${rows.length} phòng.`,
                    'success');
            }
        });

        let isOvertimeApproved = {{ $isOvertimeApproved ? 'true' : 'false' }};
        // Mốc tăng ca đã được duyệt của ngày đang xem (0 nếu chưa duyệt lần nào)
        let approvedOvertimeHours = {{ (float) ($approvedOvertimeHours ?? 0) }};
        let approvedOvertimePersons = {{ (int) ($approvedOvertimePersons ?? 0) }};
        // false = bản ghi duyệt cũ chưa lưu mốc giờ → không bắt duyệt lại
        let hasOvertimeBaseline = {{ $hasOvertimeBaseline ?? false ? 'true' : 'false' }};
        let overtimeApprovedBy = @json($overtimeApprovedBy ?? '');
        let overtimeApprovedAt = @json($overtimeApprovedAt ?? '');

        // Sai số cho phép khi so sánh giờ (tránh chênh lệch do làm tròn)
        const OT_HOURS_EPSILON = 0.01;

        /**
         * Xác định lịch hiện tại có cần duyệt (hoặc duyệt lại) tăng ca hay không.
         * - Chưa duyệt lần nào mà có nhân sự tăng ca  → cần duyệt.
         * - Đã duyệt nhưng tổng giờ tăng ca hiện tại lớn hơn mốc đã duyệt → cần duyệt lại.
         */
        function getOvertimeApprovalState(otData) {
            otData = otData || calculateTotalOvertime();
            const curHours = parseFloat((otData.dept.hours || 0).toFixed(2));
            const curPersons = otData.dept.persons || 0;
            const hasOvertime = curPersons > 0;

            let needApproval = false;
            let reason = '';
            if (hasOvertime) {
                if (!isOvertimeApproved) {
                    needApproval = true;
                    reason = 'new';
                } else if (hasOvertimeBaseline && curHours > approvedOvertimeHours + OT_HOURS_EPSILON) {
                    needApproval = true;
                    reason = 'increased';
                }
            }

            return {
                otData,
                hasOvertime,
                curHours,
                curPersons,
                needApproval,
                reason
            };
        }

        // Nội dung cảnh báo khi chặn in / xuất Excel
        function buildOvertimeBlockHtml(state) {
            if (state.reason === 'increased') {
                return `Tổng giờ tăng ca hiện tại là <b>${state.curHours.toFixed(2)} giờ</b> (${state.curPersons} người), ` +
                    `lớn hơn mức đã duyệt là <b>${approvedOvertimeHours.toFixed(2)} giờ</b>` +
                    (overtimeApprovedAt ?
                        ` (duyệt lúc ${overtimeApprovedAt}${overtimeApprovedBy ? ' bởi ' + overtimeApprovedBy : ''})` :
                        '') +
                    `.<br>Vui lòng bấm <b>Duyệt lại Tăng ca</b> trước khi tiếp tục.`;
            }
            return 'Có nhân sự tăng ca (làm việc > 8h). Vui lòng bấm <b>Chấp Nhận Tăng ca</b> trước khi tiếp tục.';
        }

        // Ẩn/hiện và đổi nhãn nút duyệt theo trạng thái hiện tại của lịch
        function refreshOvertimeApprovalButton(otData) {
            const $btn = $('#btn-approve-overtime');
            if ($btn.length === 0) return; // không có quyền duyệt
            if ('{{ trim($production_code) }}' !== 'PXV1') return;

            const state = getOvertimeApprovalState(otData);
            if (!state.needApproval) {
                $btn.hide();
                return;
            }

            if (state.reason === 'increased') {
                $btn.removeClass('btn-warning').addClass('btn-danger')
                    .attr('title',
                        `Giờ tăng ca đã tăng từ ${approvedOvertimeHours.toFixed(2)}h lên ${state.curHours.toFixed(2)}h so với lần duyệt trước`
                    )
                    .find('.approve-ot-label').text('Duyệt lại Tăng ca');
            } else {
                $btn.removeClass('btn-danger').addClass('btn-warning')
                    .attr('title', 'Chấp Nhân Vượt Trần Chính Sách Tăng ca')
                    .find('.approve-ot-label').text('Chấp Nhân Tăng ca');
            }
            $btn.show();
        }

        // Các hàm trên nằm trong scope của document.ready này, export ra window
        // để phần code tính tăng ca (ngoài scope) gọi lại được sau mỗi lần chỉnh giờ.
        window.refreshOvertimeApprovalButton = refreshOvertimeApprovalButton;
        window.getOvertimeApprovalState = getOvertimeApprovalState;

        $(document).on('click', '#btn-approve-overtime', function() {
            const state = getOvertimeApprovalState();
            const isReapproval = isOvertimeApproved;

            let confirmHtml =
                `Tổng giờ tăng ca sẽ được duyệt: <b>${state.curHours.toFixed(2)} giờ</b> / <b>${state.curPersons} người</b>.`;
            if (isReapproval) {
                confirmHtml +=
                    `<br>Mức đã duyệt trước đó: <b>${approvedOvertimeHours.toFixed(2)} giờ</b> / <b>${approvedOvertimePersons} người</b>` +
                    (overtimeApprovedAt ? ` (${overtimeApprovedAt})` : '') + `.`;
            }
            confirmHtml +=
                `<br><br>Bạn có chắc chắn muốn phê duyệt cho ngày này? (Sẽ cho phép in lịch)`;

            Swal.fire({
                title: isReapproval ? 'Xác nhận Duyệt lại' : 'Xác nhận Phê duyệt',
                html: confirmHtml,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Có, phê duyệt!',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route('pages.assignment.production.approve_overtime') }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            reportedDate: '{{ $reportedDate }}',
                            production_code: '{{ $production_code }}',
                            group_code: '{{ $group_code ?? '' }}',
                            total_hours: state.curHours,
                            total_persons: state.curPersons,
                            groups_detail: JSON.stringify({
                                hours: state.otData.groups.hours,
                                persons: state.otData.groups.persons
                            })
                        },
                        success: function(res) {
                            if (res.success) {
                                isOvertimeApproved = true;
                                hasOvertimeBaseline = true;
                                approvedOvertimeHours = parseFloat(res
                                    .approved_hours) || state.curHours;
                                approvedOvertimePersons = parseInt(res
                                    .approved_persons) || state.curPersons;
                                overtimeApprovedBy = res.approved_by ||
                                    overtimeApprovedBy;
                                overtimeApprovedAt = res.approved_at ||
                                    overtimeApprovedAt;
                                Swal.fire('Thành công',
                                    `Đã phê duyệt tăng ca ở mức ${approvedOvertimeHours.toFixed(2)} giờ. Bạn đã có thể in lịch.`,
                                    'success');
                                refreshOvertimeApprovalButton();
                            } else {
                                Swal.fire('Lỗi', res.message ||
                                    'Không thể phê duyệt', 'error');
                            }
                        },
                        error: function() {
                            Swal.fire('Lỗi',
                                'Đã xảy ra lỗi khi kết nối với máy chủ', 'error'
                            );
                        }
                    });
                }
            });
        });

        // Lịch sử duyệt giờ tăng ca của các tổ
        // onlyThisDate = true: chỉ ngày đang xem; false: toàn bộ (200 lượt duyệt gần nhất)
        function showOvertimeApprovalHistory(onlyThisDate) {
            Swal.fire({
                title: 'Đang tải lịch sử...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '{{ route('pages.assignment.production.overtime_approval_history') }}',
                type: 'GET',
                data: {
                    production_code: '{{ $production_code }}',
                    reportedDate: onlyThisDate ? '{{ $reportedDate }}' : ''
                },
                success: function(res) {
                    if (!res.success) {
                        Swal.fire('Lỗi', res.message || 'Không tải được lịch sử', 'error');
                        return;
                    }

                    let html = '';
                    if (!res.data || res.data.length === 0) {
                        html =
                            `<div class="alert alert-secondary p-2 small mb-0"><i class="fas fa-info-circle"></i> Chưa có lần duyệt tăng ca nào ` +
                            (onlyThisDate ?
                                `cho ngày {{ \Carbon\Carbon::parse($reportedDate)->format('d/m/Y') }}.` :
                                `được ghi nhận.`) + `</div>`;
                    } else {
                        html = `<div style="max-height:60vh; overflow:auto;">
                            <table class="table table-sm table-bordered mb-0" style="font-size:0.85rem;">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Ngày lịch</th>
                                        <th>Tổ</th>
                                        <th>Giờ TC duyệt</th>
                                        <th>Số người</th>
                                        <th>Mức trước đó</th>
                                        <th>Người duyệt</th>
                                        <th>Thời điểm duyệt</th>
                                    </tr>
                                </thead>
                                <tbody>`;
                        res.data.forEach(function(r) {
                            const changeBadge = r.previous_hours > 0 ?
                                `<span class="badge badge-${r.approved_hours > r.previous_hours ? 'danger' : 'secondary'}">${r.previous_hours.toFixed(2)}h / ${r.previous_persons} người</span>` :
                                '<span class="text-muted">Duyệt lần đầu</span>';
                            html += `<tr>
                                    <td>${r.reported_date}</td>
                                    <td>${r.group_name}</td>
                                    <td><b>${r.approved_hours.toFixed(2)}</b> giờ</td>
                                    <td>${r.approved_persons}</td>
                                    <td>${changeBadge}</td>
                                    <td>${r.approved_by || ''}</td>
                                    <td>${r.approved_at}</td>
                                </tr>`;
                        });
                        html += `</tbody></table></div>`;
                    }

                    Swal.fire({
                        title: onlyThisDate ?
                            'Lịch sử duyệt tăng ca - ngày {{ \Carbon\Carbon::parse($reportedDate)->format('d/m/Y') }}' :
                            'Lịch sử duyệt tăng ca - tất cả các ngày',
                        html: html,
                        width: '900px',
                        showDenyButton: true,
                        denyButtonText: onlyThisDate ? 'Xem tất cả các ngày' :
                            'Chỉ ngày đang xem',
                        denyButtonColor: '#6c757d',
                        confirmButtonText: 'Đóng'
                    }).then((result) => {
                        if (result.isDenied) showOvertimeApprovalHistory(!onlyThisDate);
                    });
                },
                error: function() {
                    Swal.fire('Lỗi', 'Đã xảy ra lỗi khi kết nối với máy chủ', 'error');
                }
            });
        }

        $(document).on('click', '#btn-overtime-history', function() {
            showOvertimeApprovalHistory(true);
        });

        // Lịch sử chỉnh giờ công tác của nhân sự bằng thanh trượt
        // scope = {assignmentId, personnelId, personName}: 1 dòng nhân sự; scope = null: toàn bộ ngày đang xem
        function showPersonnelTimeHistory(scope) {
            Swal.fire({
                title: 'Đang tải lịch sử...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: '{{ route('pages.assignment.production.personnel_time_history') }}',
                type: 'GET',
                data: scope ? {
                    assignment_id: scope.assignmentId,
                    personnel_id: scope.personnelId
                } : {
                    reportedDate: '{{ $reportedDate }}',
                    production_code: '{{ $production_code }}',
                    group_code: $('select[name="group_code"]').val() || ''
                },
                success: function(res) {
                    if (!res.success) {
                        Swal.fire('Lỗi', res.message || 'Không tải được lịch sử', 'error');
                        return;
                    }

                    let html = '';
                    if (!res.data || res.data.length === 0) {
                        html =
                            `<div class="alert alert-secondary p-2 small mb-0"><i class="fas fa-info-circle"></i> ` +
                            (scope ?
                                `Nhân sự này chưa có lần chỉnh giờ công tác nào.` :
                                `Chưa có lần chỉnh giờ công tác nào trong ngày {{ \Carbon\Carbon::parse($reportedDate)->format('d/m/Y') }}.`
                            ) + `</div>`;
                    } else {
                        html = `<div style="max-height:60vh; overflow:auto;">
                            <table class="table table-sm table-bordered mb-0" style="font-size:0.85rem;">
                                <thead class="thead-light">
                                    <tr>
                                        ${scope ? '' : '<th>Nhân sự</th><th>Phòng / Thiết bị</th>'}
                                        <th>Giờ trước đó</th>
                                        <th>Giờ sau khi đổi</th>
                                        <th>Người chỉnh</th>
                                        <th>Thời điểm chỉnh</th>
                                    </tr>
                                </thead>
                                <tbody>`;
                        res.data.forEach(function(r) {
                            const oldHrs = r.old_hours !== null ?
                                ` <span class="text-muted">(${r.old_hours}h)</span>` : '';
                            const newHrs = r.new_hours !== null ?
                                ` <span class="text-muted">(${r.new_hours}h)</span>` : '';
                            const isUp = r.new_hours !== null && r.old_hours !== null && r
                                .new_hours > r.old_hours;
                            html += `<tr>
                                    ${scope ? '' : `<td>${r.personnel_name || ''}</td><td>${r.room_name || ''}</td>`}
                                    <td><span class="text-muted">${r.old_time}</span>${oldHrs}</td>
                                    <td><b class="${isUp ? 'text-danger' : 'text-primary'}">${r.new_time}</b>${newHrs}</td>
                                    <td>${r.changed_by || ''}</td>
                                    <td>${r.changed_at}</td>
                                </tr>`;
                        });
                        html += `</tbody></table></div>`;
                    }

                    Swal.fire({
                        title: scope ?
                            'Lịch sử chỉnh giờ - ' + (scope.personName || 'nhân sự') :
                            'Lịch sử chỉnh giờ công tác - ngày {{ \Carbon\Carbon::parse($reportedDate)->format('d/m/Y') }}',
                        html: html,
                        width: scope ? '750px' : '950px',
                        showDenyButton: !!scope,
                        denyButtonText: 'Xem tất cả trong ngày',
                        denyButtonColor: '#6c757d',
                        confirmButtonText: 'Đóng'
                    }).then((result) => {
                        if (result.isDenied) showPersonnelTimeHistory(null);
                    });
                },
                error: function() {
                    Swal.fire('Lỗi', 'Đã xảy ra lỗi khi kết nối với máy chủ', 'error');
                }
            });
        }

        $(document).on('click', '.btn-time-history', function() {
            const row = $(this).closest('.personnel-row');
            const assignmentId = row.closest('.assignment-item').attr('data-id');
            const personnelSelect = row.find('.person-select');
            const personnelId = personnelSelect.val();

            if (!assignmentId || !personnelId) {
                Swal.fire('Chưa có lịch sử',
                    'Dòng phân công này chưa được lưu nên chưa ghi nhận thay đổi giờ công tác.',
                    'info');
                return;
            }

            showPersonnelTimeHistory({
                assignmentId: assignmentId,
                personnelId: personnelId,
                personName: personnelSelect.find('option:selected').text().trim()
            });
        });

        $(document).on('click', '#btn-print-schedule', function(e) {
            e.preventDefault();
            if ('{{ trim($production_code) }}' === 'PXV1') {
                const state = getOvertimeApprovalState();
                if (state.needApproval) {
                    refreshOvertimeApprovalButton(state.otData);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Không thể In',
                        html: buildOvertimeBlockHtml(state)
                    });
                    return;
                }
            }

            const url = $(this).attr('data-url');

            // Hiện thông báo đang chuẩn bị trang in
            Swal.fire({
                title: 'Đang chuẩn bị trang in...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Xóa iframe cũ nếu có
            $('#print-iframe').remove();

            // Tạo iframe ẩn
            const iframe = document.createElement('iframe');
            iframe.id = 'print-iframe';
            iframe.style.position = 'absolute';
            iframe.style.width = '0px';
            iframe.style.height = '0px';
            iframe.style.border = 'none';
            // iframe.style.display = 'none'; // DO NOT hide iframe via display:none as it blocks printing in some browsers
            iframe.src = url;

            document.body.appendChild(iframe);

            // Iframe tải xong sẽ tự gọi window.print() từ bên trong do có mã xử lý phía publicView
            // Chúng ta chỉ cần đóng Swal sau vài giây
            setTimeout(() => {
                Swal.close();
            }, 2000);
        });

        function getRoomAssignments(row) {
            const assignments = [];
            const isOffStream = row.find('.off-stream-check').is(':checked') ? 1 : 0;
            row.find('.assignment-item:not(.foreign-assignment)').each(function() {
                const p_list = [];
                $(this).find('.personnel-row').each(function() {
                    const pid = $(this).find('.person-select').val();
                    let pStart = $(this).find('.p-start-input').val() || '';
                    let pEnd = $(this).find('.p-end-input').val() || '';
                    if (pid) p_list.push({
                        personnel_id: pid,
                        notification: $(this).find('.person-notif').val(),
                        operation_type: $(this).find('.person-select').attr(
                            'data-op-type') || 'thủ công',
                        start: pStart,
                        end: pEnd
                    });
                });

                if (p_list.length === 0) return true;

                assignments.push({
                    shift: $(this).find('.shift-select').val(),
                    start_time: $(this).find('.start-time-input').val(),
                    end_time: $(this).find('.end-time-input').val(),
                    job_description: $(this).find('.job-desc').html().trim(),
                    number_of_employes: $(this).find('.person-count-input').val() || 0,
                    num_of_per_level_3: $(this).find('.professional-count-input').val() || 0,
                    off_stream: isOffStream,
                    personnel_list: p_list
                });
            });
            return assignments;
        }

        $(document).on('click focus', '.job-desc', function() {
            const roomRow = $(this).closest('.room-row');
            roomRow.find('.job-desc').removeClass('active-target');
            $(this).addClass('active-target');
        });

        $(document).on('click', '.btn-copy-plan', function() {
            const planItem = $(this).closest('.plan-item');
            const planHtml = planItem.find('.plan-text').parent().prop('outerHTML'); // Get wrapping div
            const planStart = planItem.data('start');
            const roomRow = $(this).closest('.room-row');

            // Find active target, fallback to first if none
            let targets = roomRow.find('.job-desc.active-target');
            if (targets.length === 0) {
                targets = roomRow.find('.job-desc').first();
                targets.addClass('active-target');
            }

            targets.each(function() {
                const $target = $(this);

                // 1. Kiểm tra xem mục này đã tồn tại chưa (tránh trùng lặp)
                // Chúng ta có thể dùng data-start để nhận diện
                if ($target.find(`.plan-item[data-start="${planStart}"]`).length > 0) {
                    return; // Skip if already exists
                }

                // 2. Append mới
                $target.append(planHtml);

                // 3. Sắp xếp lại các plan-item bên trong ô job-desc theo data-start
                const items = $target.find('.plan-item').get();
                items.sort(function(a, b) {
                    const startA = $(a).data('start');
                    const startB = $(b).data('start');
                    return startA < startB ? -1 : (startA > startB ? 1 : 0);
                });

                // Xóa nội dung cũ và chèn lại các mục đã sắp xếp
                $target.empty();
                $.each(items, function(i, itm) {
                    // Loại bỏ style hover/button và các margin/padding dư thừa khi đã sang bên dán
                    const $itm = $(itm).clone();
                    $itm.removeClass(
                        'hover-show-btn position-relative mb-1 pb-1 border-bottom');
                    $itm.css({
                        'margin-bottom': '2px',
                        'padding-bottom': '0',
                        'border-bottom': 'none'
                    });
                    $itm.find('.btn-copy-plan').remove();
                    $target.append($itm);
                });
                normalizeJobDesc($target);
            });
            markRoomDirty(roomRow);
        });

        // Chép toàn bộ Lịch Lý Thuyết
        $(document).on('click', '.btn-copy-theory-all', function() {
            const roomRow = $(this).closest('.room-row');
            const planItems = roomRow.find('.theory-cell .plan-item');

            let targets = roomRow.find('.job-desc.active-target');
            if (targets.length === 0) {
                targets = roomRow.find('.job-desc').first();
                targets.addClass('active-target');
            }

            targets.each(function() {
                const $target = $(this);

                planItems.each(function() {
                    const planStart = $(this).data('start');
                    const planHtml = $(this).find('.plan-text').parent().prop(
                        'outerHTML');

                    if ($target.find(`.plan-item[data-start="${planStart}"]`).length ===
                        0) {
                        $target.append(planHtml);
                    }
                });

                // Sắp xếp lại
                const items = $target.find('.plan-item').get();
                items.sort(function(a, b) {
                    const startA = $(a).data('start');
                    const startB = $(b).data('start');
                    return startA < startB ? -1 : (startA > startB ? 1 : 0);
                });

                // Xóa và dán lại
                $target.empty();
                $.each(items, function(i, itm) {
                    const $itm = $(itm).clone();
                    $itm.removeClass(
                        'hover-show-btn position-relative mb-1 pb-1 border-bottom');
                    $itm.css({
                        'margin-bottom': '2px',
                        'padding-bottom': '0',
                        'border-bottom': 'none'
                    });
                    $itm.find('.btn-copy-plan').remove();
                    $target.append($itm);
                });
                normalizeJobDesc($target);
            });
            markRoomDirty(roomRow);
        });

        $(document).on('click', '#btn-add-custom-task', function() {
            const customSpId = 'EXT_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            const room_options =
                `@foreach ($allRooms as $r)<option value="{{ $r->name }}">{{ $r->code }} - {{ $r->name }}</option>@endforeach`;

            const newRoomRow = $(`
                <tr class="room-row" data-sp-id="${customSpId}" data-room-id="">
                    <td class="room-name-cell">
                        <div class="mb-1 text-primary font-weight-bold" style="font-size: 11px;">Công tác khác</div>
                        <input type="text" list="room-list-options-${customSpId}" class="form-control form-control-sm room-select-custom mb-2" placeholder="-- Vị trí công tác --">
                        <datalist id="room-list-options-${customSpId}">
                            ${room_options}
                        </datalist>
                        <div class="mt-2 text-center">
                            <button class="btn btn-outline-success btn-circle btn-add-shift mb-1" title="Thêm ca làm việc">
                                <i class="fas fa-plus"></i> Thêm Ca
                            </button>
                            <br>
                            <button class="btn btn-outline-info btn-circle btn-clone-row" title="Nhân bản toàn bộ ca">
                                <i class="fas fa-copy"></i> Nhân bản
                            </button>
                            <br>
                            <a href="javascript:void(0)" class="btn-sync-person-time mt-1 d-inline-block" title="Đồng bộ giờ nhân sự theo giờ ca (mọi ca của phòng)"><i class="fas fa-user-clock"></i></a>
                        </div>
                        <div class="custom-control custom-checkbox mt-2 text-center">
                            <input type="checkbox" class="custom-control-input off-stream-check" id="os_new_${Date.now()}">
                            <label class="custom-control-label" for="os_new_${Date.now()}" style="font-size: 11px; cursor: pointer;">Không chính qui</label>
                        </div>
                    </td>
                    <td class="theory-cell text-left theory-col">
                        <div class="theory-content"><span class="text-danger font-weight-bold">NA</span></div>
                        <button class="btn-copy-theory" title="Chép sang nội dung"> >> </button>
                    </td>
                    <td colspan="4" class="p-0">
                        <table class="assignment-inner-table">
                            <tbody class="assignment-container">
                                <tr class="assignment-item" data-theory-start="07:15" data-theory-end="16:00">
                                    <td style="width: 100px">
                                        <div class="d-flex flex-column align-items-center">
                                            <select class="form-control form-control-sm shift-select mb-1">
                                                <option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="6">4</option><option value="4" selected>HC</option><option value="5">Khác</option>
                                            </select>
                                            <input type="time" class="form-control form-control-sm start-time-input mb-1" value="07:15">
                                            <input type="time" class="form-control form-control-sm end-time-input mb-1" value="16:00">
                                            <div class="input-group input-group-sm">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text"><i class="fas fa-users"></i></span>
                                                </div>
                                                <input type="number" class="form-control person-count-input" value="1" min="1" title="Số lượng nhân sự cần">
                                            </div>
                                            <div class="input-group input-group-sm mt-1" title="Nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text" style="font-size:0.7rem;padding:2px 5px;"><i class="fas fa-star"></i></span>
                                                </div>
                                                <input type="number" class="form-control professional-count-input" value="1" min="0" style="font-size:0.75rem;" title="Số lượng nhân sự chuyên nghiệp (cấp ≥ 3) tối thiểu cần có" placeholder="Cấp ≥3">
                                            </div>
                                        </div>
                                    </td>
                                    <td style="width: 350px" class="p-0">
                                        <div class="personnel-container">
                                            <div class="personnel-row d-flex flex-column p-1 border-bottom">
                                                <div class="d-flex align-items-center w-100">
                                                    <div class="personnel-label">A</div>
                                                    <div style="flex: 1" class="d-flex align-items-center">
                                                        <select class="form-control form-control-sm person-select mr-1" style="width: 65%; font-size: 0.75rem" data-op-type="thủ công">
                                                            <option value="">-- Chọn NV --</option>
                                                            ${person_options}
                                                        </select>
                                                        <i class="fas fa-hand-paper text-secondary ml-1 op-icon" title="Sắp thủ công" style="font-size: 0.8rem;"></i>
                                                        <input type="text" class="form-control form-control-sm person-notif ml-1" 
                                                               style="width: 25%; font-size: 0.7rem; height: 28px; padding: 2px 5px;"
                                                               placeholder="Lưu ý...">
                                                    </div>
                                                    <i class="fas fa-times text-danger ml-1 btn-remove-person cursor-pointer"></i>
                                                </div>
                                                <div class="d-flex align-items-center w-100 pl-4 pr-2 mt-1 mb-1 time-slider-container">
                                                    <div class="time-slider flex-grow-1"></div>
                                                    <div class="time-display ml-2 font-weight-bold" style="font-size: 0.7rem; width: 140px; text-align: right; line-height: 1.4; flex-shrink: 0;"></div>
                                                    <input type="hidden" class="p-start-input" value="">
                                                    <input type="hidden" class="p-end-input" value="">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-left p-1" style="border-top: 1px dashed #eee">
                                            <a href="javascript:void(0)" class="btn-add-person"><i class="fas fa-plus-square"></i></a>
                                        </div>
                                    </td>
                                    <td style="width: 500px">
                                        <div class="form-control form-control-sm job-desc" contenteditable="true" style="min-height: 80px; height: auto; white-space: pre-wrap;" placeholder="Nội dung..."></div>
                                    </td>
                                    <td style="width: 60px" class="text-center">
                                        <i class="fas fa-times-circle btn-remove-shift cursor-pointer mb-2"></i><br/>
                                        <i class="fas fa-copy btn-clone-shift cursor-pointer text-info mt-1" style="font-size: 1.1rem" title="Nhân bản ca này"></i>
                                    </td>
                                </tr>
                            </tbody>
                                <tfoot class="timeline-tfoot">
                                    <tr>
                                        <td colspan="4" class="pt-2 pb-2 px-1 border-top-0">
                                            <div class="timeline-container position-relative" style="height: 6px; background: #e9ecef; border-radius: 3px; width: 100%; margin-top: 25px; margin-bottom: 5px;">
                                                <div style="position: absolute; left: 0%; top: -6px; width:1px; height:18px; border-left:1px solid #aaa;"></div>
                                                <div style="position: absolute; left: 0%; top: -18px; font-size: 10px; color:#000; font-weight: 600; transform:translateX(-50%);">06h</div>
                                                
                                                <div style="position: absolute; left: 25%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;"></div>
                                                <div style="position: absolute; left: 25%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">12h</div>
                                                
                                                <div style="position: absolute; left: 50%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;"></div>
                                                <div style="position: absolute; left: 50%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">18h</div>
                                                
                                                <div style="position: absolute; left: 75%; top: -4px; width:1px; height:14px; border-left:1px dashed #ccc;"></div>
                                                <div style="position: absolute; left: 75%; top: -16px; font-size: 9px; color:#000; transform:translateX(-50%);">00h</div>
                                                
                                                <div style="position: absolute; left: 100%; top: -6px; width:1px; height:18px; border-left:1px solid #aaa;"></div>
                                                <div style="position: absolute; left: 100%; top: -18px; font-size: 10px; color:#000; font-weight: 600; transform:translateX(-50%);">06h</div>

                                                <div class="timeline-bg" style="position: absolute; top:0; left:0; width: 100%; height: 100%; overflow: hidden; border-radius: 3px;"></div>
                                            </div>
                                        </td>
                                    </tr>
                                </tfoot>
                        </table>
                    </td>
                    <td class="text-center" style="vertical-align: middle !important; width: 60px;">
                        <button class="btn btn-xs btn-warning btn-save-room shadow-sm">
                            <i class="fas fa-save"></i>
                        </button>
                    </td>
                </tr>
            `);
            $('#main-assignment-tbody').append(newRoomRow);
            initPersonSelect2(newRoomRow.find('.person-select'));

            Swal.fire({
                icon: 'success',
                title: 'Đã thêm hàng mới',
                text: 'Vui lòng chọn phòng sản xuất và nhập nội dung.',
                timer: 2000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
            initTimeSlider(newRoomRow.find('.personnel-row'));
            // Tự động cuộn xuống dưới cùng
            const container = $('.table-container');
            container.animate({
                scrollTop: container[0].scrollHeight
            }, 500);
        });

        // Cập nhật data-room-id khi chọn phòng thủ công
        $(document).on('change', '.off-stream-check', function() {
            const row = $(this).closest('.room-row');
            if (this.checked) {
                row.addClass('off-stream-row');
            } else {
                row.removeClass('off-stream-row');
            }
            markRoomDirty(row);
        });

        $(document).on('change', '.room-select-custom', function() {
            $(this).closest('.room-row').attr('data-room-id', $(this).val());
            updateSidebarPersonnelTimes();
        });

        // Cập nhật thanh thời gian khi đổi giờ bắt đầu/kết thúc (chỉ cập nhật giao diện khi gõ)
        $(document).on('input', '.start-time-input, .end-time-input', function() {
            updateTimelines();
        });

        // Gọi update thanh thời gian ngay lúc load trang
        updateTimelines();

        // Ẩn/Hiện Lịch Lý Thuyết
        $(document).on('click', '#btn-toggle-theory', function() {
            $('.theory-col').toggle();
            const isVisible = $('.theory-col').is(':visible');
            if (isVisible) {
                $(this).find('i').removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                $(this).find('i').removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });

        // ------------------ TỰ ĐỘNG PHÂN CÔNG ------------------
        async function autoAssign() {
            try {
                const result = await Swal.fire({
                    title: 'Tự động phân công',
                    text: 'Hệ thống sẽ tự động phân công nhân sự vào các vị trí còn trống. Các phân công thủ công hiện tại sẽ được giữ lại. Bạn có chắc chắn?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Đồng ý',
                    cancelButtonText: 'Hủy'
                });
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Đang xử lý...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                // Tải dữ liệu lịch trực (sidebar) nếu chưa có
                if (!isSidebarLoaded) {
                    await fetchPersonnelShiftsPromise();
                }

                // Thu thập tất cả ID nhân sự đã được sắp thủ công trên màn hình để loại trừ khỏi pool
                const allManuallyAssignedIds = new Set();
                $('.room-row .assignment-item .personnel-container .person-select').each(function() {
                    const val = $(this).val();
                    if (val) {
                        allManuallyAssignedIds.add(val.toString());
                    }
                });

                // 1. Phân loại nhân sự theo ca (loại trừ các nhân sự đã sắp thủ công)
                const pools = {
                    'C1': [],
                    'C2': [],
                    'C3': [],
                    'C4': [],
                    'HC': [],
                    'Khác': []
                };

                currentSidebarData.forEach(person => {
                    const dayKey = 'day' + currentSidebarDay;
                    const shiftCode = (person.days && person.days[dayKey]) ? (person.days[dayKey]
                        ?.shift ?? person.days[dayKey]).toString().toUpperCase() : 'HC';
                    const personCode = person.employeeId || person.code || '';
                    const personId = employeeCodeToId[personCode];

                    if (!personId) return;
                    if (allowedPersonnelCodes.length > 0 && !allowedPersonnelCodes.includes(
                            personCode.toString())) return;
                    if (shiftCode === 'P') return; // Nghỉ phép
                    if (person.on_maternity_leave == 1) return; // Nghỉ thai sản
                    if (person.on_long_leave == 1) return; // Nghỉ phép dài hạn
                    if (person.hasAssignment == 0) return; // Chặn tự động sắp
                    if (allManuallyAssignedIds.has(personId.toString()))
                        return; // Loại trừ nếu đã được sắp thủ công

                    let targetShift = shiftCode;
                    if (!pools[targetShift]) targetShift = 'Khác';

                    pools[targetShift].push(personId);
                });

                // 2. Thu thập danh sách các công việc (tasks) từ UI
                const tasks = [];
                $('.room-row').each(function() {
                    const $roomRow = $(this);
                    const roomId = $roomRow.attr('data-room-id');
                    if (!roomId) return;

                    const roomNameText = $roomRow.find('.room-name-cell b').text() + ' - ' +
                        $roomRow.find('.room-name-cell div').eq(1).text();

                    $roomRow.find('.assignment-item').each(function() {
                        const $item = $(this);
                        const shiftVal = $item.find('.shift-select').val();
                        let shiftKey = 'Khác';
                        if (shiftVal === '1') shiftKey = 'C1';
                        else if (shiftVal === '2') shiftKey = 'C2';
                        else if (shiftVal === '3') shiftKey = 'C3';
                        else if (shiftVal === '6') shiftKey = 'C4';
                        else if (shiftVal === '4') shiftKey = 'HC';

                        const requiredCount = parseInt($item.find('.person-count-input')
                            .val()) || 0;
                        const requiredProfCount = parseInt($item.find(
                                '.professional-count-input')
                            .val()) || 0;
                        if (requiredCount > 0) {
                            // Thu thập nhân sự đã được sắp thủ công ở ca này
                            const manuallyAssigned = [];
                            $item.find('.personnel-container .person-select').each(
                                function() {
                                    const val = $(this).val();
                                    if (val) {
                                        manuallyAssigned.push(val.toString());
                                    }
                                });

                            tasks.push({
                                roomId: roomId.toString(),
                                roomName: roomNameText,
                                shiftKey: shiftKey,
                                required: requiredCount,
                                requiredProf: requiredProfCount, // SL nhân sự cấp >= 3 tối thiểu
                                assigned: manuallyAssigned, // Khởi tạo danh sách bằng các nhân sự đã sắp
                                $item: $item
                            });
                        }
                    });
                });

                // 3. Sắp xếp Round-robin theo ca
                // Hàm lấy level của person cho room (sử dụng personnelSkills)
                function getPersonLevel(pid, roomId) {
                    const skillsStr = personnelSkills[pid] || '';
                    if (!skillsStr) return 0;
                    const pairs = skillsStr.split('|');
                    for (const pair of pairs) {
                        const parts = pair.split(':');
                        if (parts[0] === roomId.toString()) return parseInt(parts[1] || 0);
                    }
                    return 0;
                }

                // Hàm lấy mức độ ưu tiên của person cho room
                function getPersonPriority(pid, roomId) {
                    const skillsStr = personnelSkills[pid] || '';
                    if (!skillsStr) return 1;
                    const pairs = skillsStr.split('|');
                    for (const pair of pairs) {
                        const parts = pair.split(':');
                        if (parts[0] === roomId.toString()) return parseInt(parts[2] || 1);
                    }
                    return 1;
                }

                const shiftKeys = Object.keys(pools);
                shiftKeys.forEach(shiftKey => {
                    const shiftTasks = tasks.filter(t => t.shiftKey === shiftKey);
                    if (shiftTasks.length === 0) return;

                    const pool = [...pools[shiftKey]];

                    // --- GIAI ĐOẠN 0: ƯU TIÊN GÁN NHÂN SỰ KHO (WH) (MỖI PHÒNG 1 NGƯỜI) ---
                    const activeGroupCode = $('select[name="group_code"]').val() ||
                        '{!! $group_code ?? '' !!}';
                    if (activeGroupCode == '1' && productionCode === 'PXV1') {
                        // Lọc các nhân sự kho (mã hoặc tên chứa WH)
                        const whPool = pool.filter(pid => {
                            const person = currentSidebarData.find(p => (employeeCodeToId[p
                                .employeeId || p.code] == pid));
                            const pName = person ? (person.employeeName || person
                                .fullName || '') : '';
                            return person && ((person.employeeId || person.code || '')
                                .includes('WH') || pName.includes('WH'));
                        });

                        const whPoolMutable = [...whPool];
                        let phase0Continue = true;

                        while (phase0Continue && whPoolMutable.length > 0) {
                            phase0Continue = false;
                            for (const task of shiftTasks) {
                                if (whPoolMutable.length === 0) break;
                                if (task.assigned.length >= task.required) continue;

                                // Đảm bảo mỗi phòng chỉ nhận 1 nhân sự WH
                                const hasWhAssigned = task.assigned.some(aPid => whPool.includes(
                                    parseInt(aPid)));
                                if (hasWhAssigned) continue;

                                let bestPid = null,
                                    bestLevel = -1,
                                    bestPriority = 9999,
                                    bestIdx = -1;
                                for (let i = 0; i < whPoolMutable.length; i++) {
                                    const pid = whPoolMutable[i];
                                    if (task.assigned.includes(pid.toString())) continue;

                                    const lv = getPersonLevel(pid, task.roomId);
                                    const prio = getPersonPriority(pid, task.roomId);
                                    if (lv > bestLevel || (lv === bestLevel && prio <
                                            bestPriority)) {
                                        bestLevel = lv;
                                        bestPriority = prio;
                                        bestPid = pid;
                                        bestIdx = i;
                                    }
                                }

                                if (bestPid !== null) {
                                    task.assigned.push(bestPid.toString());
                                    whPoolMutable.splice(bestIdx, 1);

                                    const globalIdx = pool.indexOf(bestPid);
                                    if (globalIdx >= 0) pool.splice(globalIdx, 1);

                                    phase0Continue = true;
                                }
                            }
                        }
                    }

                    // --- GIAI ĐOẠN 1: ƯU TIÊN XUẤT NHÂN SỰ CẤP >= 3 CHO CÁC PHÒNG CÓ YÊU CẦU ---
                    // Xây dựng danh sách tất cả nhân sự >= level 3 trong pool
                    const profPool = pool.filter(pid => {
                        return shiftTasks.some(t => getPersonLevel(pid, t.roomId) >= 3);
                    });

                    // Theo dõi số nhân sự cấp >= 3 đã gán cho mỗi task
                    shiftTasks.forEach(t => {
                        t.assignedProfCount = 0;
                    });

                    // Phase 1a: Round-robin nhân sự cấp >= 3 vào các phòng có requiredProf > 0, chia đều
                    let phase1Continue = true;
                    const profPoolMutable = [...profPool];
                    while (phase1Continue && profPoolMutable.length > 0) {
                        phase1Continue = false;
                        for (const task of shiftTasks) {
                            if (task.requiredProf <= 0) continue;
                            if (task.assignedProfCount >= task.requiredProf) continue;
                            if (task.assigned.length >= task.required) continue;

                            let bestPid = null,
                                bestLevel = -1,
                                bestPriority = 9999,
                                bestIdx = -1;
                            for (let i = 0; i < profPoolMutable.length; i++) {
                                const pid = profPoolMutable[i];
                                if (task.assigned.includes(pid.toString())) continue;
                                const lv = getPersonLevel(pid, task.roomId);
                                const prio = getPersonPriority(pid, task.roomId);
                                if (lv >= 3 && (lv > bestLevel || (lv === bestLevel && prio <
                                        bestPriority))) {
                                    bestLevel = lv;
                                    bestPriority = prio;
                                    bestPid = pid;
                                    bestIdx = i;
                                }
                            }
                            if (bestPid !== null) {
                                task.assigned.push(bestPid.toString());
                                task.assignedProfCount++;
                                // Xóa khỏi cả hai pool (global & prof)
                                profPoolMutable.splice(bestIdx, 1);
                                const globalIdx = pool.indexOf(bestPid);
                                if (globalIdx >= 0) pool.splice(globalIdx, 1);
                                phase1Continue = true;
                            }
                        }
                    }

                    // --- GIAI ĐOẠN 2: ROUND-ROBIN BÌNH THƯỜNG CHO CÁC VỊ TRÍ CÒN LẠI ---
                    let hasMoreNeeds = true;
                    while (hasMoreNeeds && pool.length > 0) {
                        hasMoreNeeds = false;
                        let progressMadeInThisRound = false;

                        for (const task of shiftTasks) {
                            if (task.assigned.length < task.required) {
                                hasMoreNeeds = true;

                                let bestPersonId = null;
                                let bestLevel = -1;
                                let bestPriority = 9999;
                                let bestIndex = -1;

                                for (let i = 0; i < pool.length; i++) {
                                    const pid = pool[i];
                                    const level = getPersonLevel(pid, task.roomId);
                                    const prio = getPersonPriority(pid, task.roomId);

                                    if (level > 0 && (level > bestLevel || (level === bestLevel &&
                                            prio < bestPriority))) {
                                        bestLevel = level;
                                        bestPriority = prio;
                                        bestPersonId = pid;
                                        bestIndex = i;
                                    }
                                }

                                if (bestPersonId) {
                                    task.assigned.push(bestPersonId);
                                    pool.splice(bestIndex, 1);
                                    progressMadeInThisRound = true;
                                }
                            }
                        }

                        if (!progressMadeInThisRound) {
                            break;
                        }
                    }
                });

                // 4. Cập nhật UI
                isProgrammaticChange = true;
                tasks.forEach(task => {
                    const $item = task.$item;
                    const $container = $item.find('.personnel-container');

                    // Lưu trữ ghi chú (notes) của các nhân sự đã sắp
                    const notesMap = {};
                    $container.find('.personnel-row').each(function() {
                        const val = $(this).find('.person-select').val();
                        const note = $(this).find('.person-notif').val();
                        if (val) {
                            notesMap[val.toString()] = note;
                        }
                    });

                    // Clear current 
                    $container.empty();

                    if (task.assigned.length === 0) {
                        addPersonRow($container);
                    } else {
                        task.assigned.forEach(pid => {
                            const newRow = addPersonRow($container, pid, 'tự động');
                            if (newRow) {
                                if (notesMap[pid]) {
                                    newRow.find('.person-notif').val(notesMap[pid]);
                                }
                            }
                        });
                    }
                    markRoomDirty($item.closest('.room-row'));
                    validateProfRequirement($item);
                });
                isProgrammaticChange = false;

                updateSidebarHighlights();
                updateSidebarPersonnelTimes();

                // 5. Hiển thị báo cáo
                showAssignmentReport();

            } catch (err) {
                console.error(err);
                Swal.fire('Lỗi', 'Đã xảy ra lỗi trong quá trình tự động phân công', 'error');
                isProgrammaticChange = false;
            }
        }

        async function fetchPersonnelShiftsPromise() {
            return new Promise((resolve, reject) => {
                const dateStr = '{{ $reportedDate }}';
                const date = new Date(dateStr);
                let month = date.getMonth() + 1;
                let year = date.getFullYear();
                const day = date.getDate();
                // Backend đã tự xử lý logic cho ngày 21-31
                const depMapping = {
                    'PXV1': 15,
                    'PXV2': 32,
                    'PXVH': 30,
                    'PXDN': 34,
                    'EN': 3,
                    'PXTN': 6
                };
                const department = depMapping['{{ $production_code }}'] || 15;

                $.ajax({
                    url: `{{ route('pages.assignment.production.shifts') }}`,
                    method: 'GET',
                    data: {
                        month,
                        year,
                        department
                    },
                    success: function(res) {
                        isSidebarLoaded = true;
                        currentSidebarData = res;
                        currentSidebarDay = day;
                        renderSidebarData(res, day);
                        resolve(res);
                    },
                    error: reject
                });
            });
        }

        async function showAssignmentReport() {
            try {
                if (!isSidebarLoaded) {
                    Swal.fire({
                        title: 'Đang tải dữ liệu...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    await fetchPersonnelShiftsPromise();
                    Swal.close();
                }

                const totalPools = {
                    'C1': [],
                    'C2': [],
                    'C3': [],
                    'C4': [],
                    'HC': [],
                    'Khác': []
                };
                currentSidebarData.forEach(person => {
                    const dayKey = 'day' + currentSidebarDay;
                    const shiftCode = (person.days && person.days[dayKey]) ? (person.days[dayKey]
                        ?.shift ?? person.days[dayKey]).toString().toUpperCase() : 'HC';
                    const personCode = person.employeeId || person.code || '';
                    const personId = employeeCodeToId[personCode];
                    if (!personId || shiftCode === 'P') return;
                    if (allowedPersonnelCodes.length > 0 && !allowedPersonnelCodes.includes(
                            personCode.toString())) return;

                    let targetShift = shiftCode;
                    if (!totalPools[targetShift]) targetShift = 'Khác';
                    totalPools[targetShift].push(personId);
                });

                let totalReq = 0;
                let totalAssigned = 0;
                const shiftStats = {
                    'C1': {
                        req: 0,
                        assig: 0
                    },
                    'C2': {
                        req: 0,
                        assig: 0
                    },
                    'C3': {
                        req: 0,
                        assig: 0
                    },
                    'C4': {
                        req: 0,
                        assig: 0
                    },
                    'HC': {
                        req: 0,
                        assig: 0
                    },
                    'Khác': {
                        req: 0,
                        assig: 0
                    }
                };
                const missingDetails = [];
                const assignedPersonnelIds = new Set();

                $('.room-row').each(function() {
                    const $roomRow = $(this);
                    const roomNameText = $roomRow.find('.room-name-cell b').text() + ' - ' +
                        $roomRow.find('.room-name-cell div').eq(1).text();

                    $roomRow.find('.assignment-item').each(function() {
                        const $item = $(this);
                        const shiftVal = $item.find('.shift-select').val();
                        let shiftKey = 'Khác';
                        if (shiftVal === '1') shiftKey = 'C1';
                        else if (shiftVal === '2') shiftKey = 'C2';
                        else if (shiftVal === '3') shiftKey = 'C3';
                        else if (shiftVal === '6') shiftKey = 'C4';
                        else if (shiftVal === '4') shiftKey = 'HC';

                        const req = parseInt($item.find('.person-count-input').val()) || 0;
                        let assigCount = 0;
                        $item.find('.person-select').each(function() {
                            const pid = $(this).val();
                            if (pid) {
                                assigCount++;
                                assignedPersonnelIds.add(pid);
                            }
                        });

                        totalReq += req;
                        totalAssigned += assigCount;
                        if (shiftStats[shiftKey]) {
                            shiftStats[shiftKey].req += req;
                            shiftStats[shiftKey].assig += assigCount;
                        }

                        if (assigCount < req) {
                            missingDetails.push({
                                roomName: roomNameText,
                                shiftKey: shiftKey,
                                missing: req - assigCount
                            });
                        }
                    });
                });

                const shiftKeys = Object.keys(totalPools);
                shiftKeys.forEach(k => {
                    const leftoverCount = totalPools[k].filter(pid => !assignedPersonnelIds.has(
                        pid)).length;
                    shiftStats[k].poolSize = leftoverCount;
                });

                const totalUnassigned = Object.values(shiftStats).reduce((sum, s) => sum + (s.poolSize ||
                    0), 0);

                const totalStaff = currentSidebarData.filter(p => employeeCodeToId[p.employeeId || p.code])
                    .length;

                let htmlReport = `
                <div class="container-fluid text-left">
                    <div class="row mb-3">
                        <div class="col-6 col-md-3 mb-2">
                            <div class="card bg-light">
                                <div class="card-body p-2 text-center">
                                    <small class="text-muted">Tổng yêu cầu</small>
                                    <h4 class="mb-0 text-dark">${totalReq}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="card bg-success text-white">
                                <div class="card-body p-2 text-center">
                                    <small>Đã sắp</small>
                                    <h4 class="mb-0">${totalAssigned}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="card ${totalReq > totalAssigned ? 'bg-danger text-white' : 'bg-info text-white'}">
                                <div class="card-body p-2 text-center">
                                    <small>${totalReq > totalAssigned ? 'Còn thiếu' : 'Tổng chưa sắp'}</small>
                                    <h4 class="mb-0">${totalReq > totalAssigned ? (totalReq - totalAssigned) : totalUnassigned}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <div class="card bg-info text-white">
                                <div class="card-body p-2 text-center">
                                    <small>Tỷ lệ</small>
                                    <h4 class="mb-0">${totalStaff > 0 ? Math.round((totalAssigned / totalStaff) * 100) : 0}%</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="font-weight-bold border-bottom pb-1">Chi tiết theo ca:</h6>
                    <table class="table table-sm table-bordered text-center" style="font-size: 0.85rem">
                        <thead class="bg-light">
                            <tr><th>Ca</th><th>Yêu cầu</th><th>Đã xếp</th><th>Nhân sự chưa sắp</th></tr>
                        </thead>
                        <tbody>
                `;

                shiftKeys.forEach(k => {
                    if (shiftStats[k].req > 0 || totalPools[k].length > 0) {
                        htmlReport += `
                            <tr>
                                <td><b>${k}</b></td>
                                <td>${shiftStats[k].req}</td>
                                <td class="${shiftStats[k].assig < shiftStats[k].req ? 'text-danger font-weight-bold' : 'text-success'}">${shiftStats[k].assig}</td>
                                <td>${shiftStats[k].poolSize}</td>
                            </tr>
                        `;
                    }
                });

                htmlReport += `</tbody></table>`;

                if (missingDetails.length > 0) {
                    htmlReport += `
                    <h6 class="font-weight-bold text-danger border-bottom pb-1 mt-3">Các phòng chưa xếp đủ người:</h6>
                    <ul class="text-danger small pl-3" style="max-height: 150px; overflow-y: auto;">
                    `;
                    missingDetails.forEach(m => {
                        htmlReport +=
                            `<li><b>${m.roomName}</b> (Ca ${m.shiftKey}): Thiếu ${m.missing} người</li>`;
                    });
                    htmlReport += `</ul>
                    <div class="alert alert-warning p-2 small mt-2">
                        <i class="fas fa-info-circle"></i> Nguyên nhân có thể do hết nhân sự trong ca, hoặc nhân sự rảnh rỗi chưa có định mức kỹ năng (level) tại phòng này.
                    </div>`;
                } else if (totalReq > 0) {
                    htmlReport +=
                        `<div class="alert alert-success p-2 small mt-3"><i class="fas fa-check-circle"></i> Tuyệt vời! Tất cả các phòng đã được xếp đủ số lượng yêu cầu.</div>`;
                } else {
                    htmlReport +=
                        `<div class="alert alert-secondary p-2 small mt-3"><i class="fas fa-info-circle"></i> Chưa có yêu cầu nhân sự nào được cấu hình cho các phòng (Vui lòng điền "Số lượng" > 0).</div>`;
                }

                htmlReport += `</div>`;

                Swal.fire({
                    title: 'Báo cáo Tình hình Phân công',
                    html: htmlReport,
                    width: '800px',
                    icon: 'info',
                    confirmButtonText: 'Đóng'
                });
            } catch (err) {
                console.error(err);
                Swal.fire('Lỗi', 'Không thể tạo báo cáo', 'error');
            }
        }

        $(document).on('click', '#btn-view-report', showAssignmentReport);

        $(document).on('click', '#btn-export-excel', function(e) {
            e.preventDefault();
            if ('{{ trim($production_code) }}' === 'PXV1') {
                const state = getOvertimeApprovalState();
                if (state.needApproval) {
                    refreshOvertimeApprovalButton(state.otData);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Không thể Xuất Excel',
                        html: buildOvertimeBlockHtml(state)
                    });
                    return;
                }
            }

            let groupName = '';
            if ($('select[name="group_code"]').length > 0) {
                const selectedText = $('select[name="group_code"] option:selected').text().trim();
                if (selectedText && selectedText !== '-- Tất cả --') {
                    groupName = selectedText;
                }
            } else if ($('a[href*="portal"]').length > 0) {
                const text = $('a[href*="portal"]').text().trim();
                if (text && text !== 'Chọn Tổ') {
                    groupName = text;
                }
            }

            let titleHtml = `
                <tr>
                    <th colspan="6" style="font-size: 16px; border: none; text-align: left;">Lịch Công Tác Phân Xưởng</th>
                </tr>
            `;
            let metaRows = 1;
            if (groupName) {
                titleHtml += `
                <tr>
                    <th colspan="6" style="border: none; text-align: left;">Tổ: ${groupName}</th>
                </tr>`;
                metaRows++;
            }
            titleHtml += `
                <tr>
                    <th colspan="6" style="border: none; text-align: left;">Ngày: ${$('#reportedDate').val() || $('input[name="reportedDate"]').val() || ''}</th>
                </tr>
            `;
            metaRows++;

            let tableHtml = `
                <div id="export-excel-container" style="display:none;">
                    <table>
                        <thead>
                            ${titleHtml}
                            <tr>
                                <th>Phòng / Vị trí</th>
                                <th>Ca</th>
                                <th>Giờ làm việc</th>
                                <th>Nhân sự</th>
                                <th>Chi tiết công việc</th>
                                <th>Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            const shiftSummary = {};

            $('.room-row').each(function() {
                const $row = $(this);
                if ($row.css('display') === 'none') return; // Skip hidden rows

                let roomName = '';
                if ($row.find('.room-select-custom').length > 0) {
                    roomName = $row.find('.room-select-custom').val() || 'Công tác khác';
                } else {
                    roomName = $row.find('.room-name-cell b').text() + ' - ' + $row.find(
                        '.room-name-cell div').eq(1).text();
                    const eqName = $row.find('.room-name-cell .text-muted').text().trim();
                    if (eqName) roomName += ' (' + eqName + ')';
                }

                $row.find('.assignment-item').each(function() {
                    const $item = $(this);

                    const shiftVal = $item.find('.shift-select').val();
                    let shiftName = 'Khác';
                    if (shiftVal === '1') shiftName = 'Ca 1';
                    else if (shiftVal === '2') shiftName = 'Ca 2';
                    else if (shiftVal === '3') shiftName = 'Ca 3';
                    else if (shiftVal === '6') shiftName = 'Ca 4';
                    else if (shiftVal === '4') shiftName = 'Hành chính';

                    const startTime = $item.find('.start-time-input').val() || '';
                    const endTime = $item.find('.end-time-input').val() || '';
                    const timeStr = (startTime && endTime) ?
                        `${startTime} - ${endTime}` : '';

                    const personnel = [];
                    $item.find('.personnel-container .person-select').each(function() {
                        const val = $(this).val();
                        if (val) {
                            const name = $(this).find('option:selected').text();
                            let pTimeStr = '';
                            const pRow = $(this).closest('.personnel-row');
                            if (pRow.length > 0) {
                                const pStart = pRow.find('.p-start-input').val();
                                const pEnd = pRow.find('.p-end-input').val();
                                if (pStart && pEnd) {
                                    pTimeStr = ` (${pStart}-${pEnd})`;
                                }
                            }
                            if (!pTimeStr && timeStr) {
                                pTimeStr = ` (${timeStr})`;
                            }
                            personnel.push(name + pTimeStr);
                        }
                    });
                    const personnelStr = personnel.join('<br>');
                    const assignedCount = personnel.length;

                    const workDetailElement = $item.find('.job-desc')[0];
                    const workDetail = workDetailElement ? workDetailElement.innerText
                        .trim().replace(/\n/g, '<br>') : '';

                    if (!shiftSummary[shiftName]) shiftSummary[shiftName] = 0;
                    shiftSummary[shiftName] += assignedCount;

                    tableHtml += `
                        <tr>
                            <td>${roomName || ' '}</td>
                            <td style="text-align:center">${shiftName || ' '}</td>
                            <td style="text-align:center">${timeStr || ' '}</td>
                            <td>${personnelStr || ' '}</td>
                            <td>${workDetail || ' '}</td>
                            <td> </td>
                        </tr>
                    `;
                });
            });

            tableHtml += `</tbody></table>`;

            tableHtml += `
                <br>
                <table>
                    <thead>
                        <tr><th colspan="2" style="background-color: #e2e3e5; font-size: 14px; text-align: left;">Tổng kết số người đã sắp theo ca</th></tr>
                        <tr><th>Ca</th><th>Số người đã sắp</th></tr>
                    </thead>
                    <tbody>
            `;
            let totalAssignedAllShifts = 0;
            for (const shift in shiftSummary) {
                tableHtml +=
                    `<tr><td style="text-align:center">${shift}</td><td style="text-align:center; font-weight:bold">${shiftSummary[shift]}</td></tr>`;
                totalAssignedAllShifts += shiftSummary[shift];
            }
            tableHtml +=
                `<tr><td style="text-align:center; font-weight:bold">Tổng cộng</td><td style="text-align:center; font-weight:bold; color: red;">${totalAssignedAllShifts}</td></tr>`;
            tableHtml += `</tbody></table></div>`;

            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = tableHtml;
            document.body.appendChild(tempDiv);

            try {
                const wb = XLSX.utils.table_to_book(tempDiv, {
                    sheet: "Lich_Cong_Tac"
                });

                const ws = wb.Sheets["Lich_Cong_Tac"];
                if (ws) {
                    ws['!cols'] = [{
                            wpx: 150
                        },
                        {
                            wpx: 80
                        },
                        {
                            wpx: 120
                        },
                        {
                            wpx: 200
                        },
                        {
                            wpx: 120
                        },
                        {
                            wpx: 300
                        }
                    ];

                    const range = XLSX.utils.decode_range(ws['!ref']);
                    // Ép range hiển thị đủ 6 cột (từ 0 đến 5) để các ô cuối luôn có viền
                    if (range.e.c < 5) range.e.c = 5;
                    ws['!ref'] = XLSX.utils.encode_range(range);

                    const mediumBorder = {
                        style: "medium",
                        color: {
                            auto: 1
                        }
                    };
                    const allBorders = {
                        top: mediumBorder,
                        bottom: mediumBorder,
                        left: mediumBorder,
                        right: mediumBorder
                    };

                    for (let R = range.s.r; R <= range.e.r; ++R) {
                        for (let C = 0; C <= 5; ++C) {
                            const cellAddress = XLSX.utils.encode_cell({
                                c: C,
                                r: R
                            });
                            if (!ws[cellAddress]) {
                                ws[cellAddress] = {
                                    t: 's',
                                    v: '\xA0'
                                };
                            } else if (!ws[cellAddress].v || ws[cellAddress].v.toString().trim() ===
                                '' || ws[cellAddress].v === '\u200B') {
                                ws[cellAddress].v = '\xA0';
                                ws[cellAddress].t = 's';
                            }
                            if (!ws[cellAddress].s) ws[cellAddress].s = {};

                            ws[cellAddress].s.border = allBorders;

                            if (R < metaRows) {
                                ws[cellAddress].s.font = {
                                    bold: true,
                                    sz: (R === 0 ? 14 : 12)
                                };
                            } else if (R === metaRows) {
                                ws[cellAddress].s.font = {
                                    bold: true
                                };
                                ws[cellAddress].s.alignment = {
                                    vertical: "center",
                                    horizontal: "center",
                                    wrapText: true
                                };
                            } else {
                                ws[cellAddress].s.alignment = {
                                    wrapText: true,
                                    vertical: "top"
                                };
                            }
                        }
                    }
                }
                const fileName = "Lich_Cong_Tac_" + ($('input[name="reportedDate"]').val() || $(
                    '#reportedDate').val() || "Export") + ".xlsx";
                XLSX.writeFile(wb, fileName);
            } catch (e) {
                console.error("Lỗi xuất Excel:", e);
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: 'Không thể xuất file Excel. Vui lòng tải lại trang và thử lại.'
                });
            } finally {
                document.body.removeChild(tempDiv);
            }
        });

        $(document).on('click', '#btn-auto-assign', autoAssign);
        // --------------------------------------------------------

        // --- Xử lý Sidebar Nhân Sự ---
        const $sidebar = $('#personnel-sidebar');
        const $toggleBtn = $('#toggle-sidebar-btn');
        const $closeBtn = $('#close-sidebar-btn');
        const $container = $('#sidebar-data-container');

        let isSidebarLoaded = false;

        function toggleSidebar() {
            $sidebar.toggleClass('collapsed');
            $toggleBtn.toggleClass('active');
            const icon = $toggleBtn.find('i');
            if ($sidebar.hasClass('collapsed')) {
                icon.removeClass('fa-chevron-right').addClass('fa-chevron-left');
            } else {
                icon.removeClass('fa-chevron-left').addClass('fa-chevron-right');
                if (!isSidebarLoaded) fetchPersonnelShifts();
            }
        }

        $('#sidebar-personnel-search').on('input', function() {
            const query = $(this).val();
            renderSidebarData(currentSidebarData, currentSidebarDay, query);
        });

        $(document).on('change', '#filter-under-8h, #filter-over-8h', function() {
            const query = $('#sidebar-personnel-search').val();
            renderSidebarData(currentSidebarData, currentSidebarDay, query);
        });

        $toggleBtn.on('click', toggleSidebar);
        $closeBtn.on('click', toggleSidebar);

        // Nút Đồng bộ: bỏ cache trên server rồi hỏi lại eO2 PMS.
        //
        // Cache nằm ở SERVER và dùng chung cho toàn hệ thống, nên một người bấm
        // là mọi người cùng thấy số liệu mới - không ai phải bấm lại. Đổi lại,
        // mỗi lượt là 3-6 request nặng tới máy chủ nguồn và có thể mất ~20s, nên
        // nút bị khoá trong lúc chạy; backend còn khoá thêm 60s cho mỗi tháng.
        $(document).on('click', '#refresh-shifts-btn', function() {
            const $btn = $(this);
            if ($btn.prop('disabled')) return;

            $btn.prop('disabled', true).find('i').addClass('fa-spin');

            fetchPersonnelShifts(true)
                .done(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Đã đồng bộ lịch trực',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                })
                .always(function() {
                    $btn.prop('disabled', false).find('i').removeClass('fa-spin');
                });
        });

        function fetchPersonnelShifts(refresh = false) {
            const dateStr = '{{ $reportedDate }}';
            const date = new Date(dateStr);
            let month = date.getMonth() + 1;
            let year = date.getFullYear();
            const day = date.getDate();
            // Backend đã tự xử lý logic cho ngày 21-31
            const depMapping = {
                'PXV1': 15,
                'PXV2': 32,
                'PXVH': 30,
                'PXDN': 34,
                'EN': 3,
                'PXTN': 6
            };
            const department = depMapping[productionCode] || 15;

            const params = {
                month,
                year,
                department
            };
            // refresh=1 báo backend bỏ cache nóng trước khi dựng lại.
            if (refresh) params.refresh = 1;

            $container.html(
                '<div class="text-center py-5"><div class="spinner-border text-primary"></div><div class="mt-2 text-muted">' +
                (refresh ? 'Đang lấy dữ liệu mới từ eO2 PMS...' : 'Đang tải dữ liệu...') +
                '</div></div>'
            );

            return $.ajax({
                url: `{{ route('pages.assignment.production.shifts') }}`,
                method: 'GET',
                data: params,
                success: function(res) {
                    isSidebarLoaded = true;
                    currentSidebarData = res;
                    currentSidebarDay = day;
                    renderSidebarData(res, day);
                    updateSidebarHighlights();
                },
                error: function(xhr) {
                    // Backend trả 429 kèm lời nhắn khi tháng này vừa được đồng bộ.
                    const msg = (xhr.responseJSON && xhr.responseJSON.error) ||
                        'Không thể tải dữ liệu từ máy chủ API.';
                    $container.html(
                        '<div class="alert alert-danger m-3">' + msg + '</div>'
                    );
                }
            });
        }

        const allowedPersonnelCodes = {!! json_encode($allowedPersonnelCodes ?? []) !!};
        const isGroupFiltered = {!! isset($group_code) && $group_code != '' && $group_code != 'HC' ? 'true' : 'false' !!};

        function renderSidebarData(data, currentDay, query = '') {
            if (!data || data.length === 0) {
                $container.html('<div class="p-3 text-center text-muted">Không có dữ liệu lịch trực.</div>');
                return;
            }

            const searchStr = query.toLowerCase().trim();

            // Nhóm nhân sự theo ca của ngày hiện tại
            const shifts = {
                'C1': [],
                'C2': [],
                'C3': [],
                'C4': [],
                'HC': [],
                'P': [],
                'Khác': []
            };

            data.forEach(person => {
                if (person.on_maternity_leave == 1)
                    return; // Ẩn nhân sự thai sản hoàn toàn khỏi sidebar

                const dayKey = 'day' + currentDay;
                let shiftCode = 'HC';
                if (person.days && person.days[dayKey]) {
                    const dayData = person.days[dayKey];
                    let rawShift = typeof dayData === 'object' ? dayData.shift : dayData;
                    shiftCode = (rawShift || 'HC').toString().toUpperCase();
                }

                const personName = person.employeeName || person.name || '';
                const personCode = person.employeeId || person.code || '';

                // Lọc theo tìm kiếm
                if (searchStr && !personName.toLowerCase().includes(searchStr) && !personCode
                    .toLowerCase().includes(searchStr)) {
                    return;
                }

                // Lọc theo Tổ đang chọn (nếu có)
                if (isGroupFiltered) {
                    if (!allowedPersonnelCodes.includes(personCode.toString())) {
                        return;
                    }
                }

                const dayData = person.days && person.days[dayKey];
                const overtime = (dayData && typeof dayData === 'object') ? (dayData.overtime || 0) : 0;
                const regularHours = (dayData && typeof dayData === 'object') ? (dayData
                    .regular_working_Hours ?? 8) : 8;

                const personInfo = {
                    name: personName,
                    code: personCode,
                    hasAssignment: person.hasAssignment !== undefined ? person.hasAssignment : 1,
                    overtime: overtime,
                    regularHours: regularHours,
                    on_maternity_leave: person.on_maternity_leave || 0,
                    on_long_leave: person.on_long_leave || 0
                };

                if (shifts.hasOwnProperty(shiftCode)) {
                    shifts[shiftCode].push(personInfo);
                } else if (shiftCode) {
                    shifts['Khác'].push(personInfo);
                }
            });

            // Kiểm tra xem có dữ liệu sau khi lọc không
            const hasVisibleData = Object.values(shifts).some(arr => arr.length > 0);
            if (!hasVisibleData && searchStr) {
                $container.html(
                    '<div class="p-3 text-center text-muted">Không tìm thấy nhân sự phù hợp.</div>');
                return;
            }

            let html = '<div class="list-group list-group-flush">';

            const shiftLabels = {
                'C1': 'Ca 1',
                'C2': 'Ca 2',
                'C3': 'Ca 3',
                'C4': 'Ca 4',
                'HC': 'Hành chính',
                'P': 'Nghỉ phép',
                'Khác': 'Khác'
            };

            Object.keys(shifts).forEach(key => {
                if (shifts[key].length > 0) {
                    const bgClass = 'shift-' + key.toLowerCase();
                    html += `
                        <div class="list-group-item bg-light py-2 font-weight-bold d-flex align-items-center shift-header-item" data-shift-key="${key}">
                            <div class="shift-badge ${bgClass} mr-2" style="width:25px; height:25px; font-size:0.7rem">${key}</div>
                            ${shiftLabels[key]} (<span class="shift-count-badge">${shifts[key].length}</span>)
                        </div>
                    `;
                    const isLeave = key === 'P';
                    shifts[key].forEach(p => {
                        const cantDrag = isLeave || p.on_maternity_leave == 1 || p
                            .on_long_leave == 1;
                        const otBadge = p.overtime > 0 ?
                            `<span class="badge badge-warning text-white ml-1" style="font-size:0.6rem; padding:1px 3px;" title="Làm thêm ${p.overtime}h">TC:${p.overtime}h</span>` :
                            '';
                        const lowHoursBadge = (p.regularHours > 0 && p.regularHours < 8) ?
                            `<span class="badge badge-secondary ml-1" style="font-size:0.6rem; padding:1px 3px;" title="${p.regularHours}h thường">${p.regularHours}h</span>` :
                            '';
                        const maternityBadge = p.on_maternity_leave ?
                            `<span class="badge badge-danger text-white ml-1" style="font-size:0.6rem; padding:1px 3px;" title="Nghỉ thai sản dài hạn"><i class="fas fa-baby"></i> Thai sản</span>` :
                            '';
                        const longLeaveBadge = p.on_long_leave ?
                            `<span class="badge text-white ml-1" style="font-size:0.6rem; padding:1px 3px; background-color:#6f42c1;" title="Nghỉ phép dài hạn"><i class="fas fa-calendar-times"></i> Phép dài hạn</span>` :
                            '';
                        html += `
                            <div class="list-group-item py-1 pl-5 small draggable-person ${cantDrag ? 'person-on-leave text-muted' : ''}" 
                                 draggable="${cantDrag ? 'false' : 'true'}" 
                                 data-code="${p.code}" 
                                 data-name="${p.name}"
                                 data-has-assign="${p.hasAssignment}"
                                 data-shift-key="${key}"
                                 ${cantDrag ? 'style="cursor: not-allowed; background-color: #f8f9fa;"' : ''}>
                                <div class="custom-control custom-checkbox d-inline-block mr-1" style="vertical-align: middle;">
                                    <input type="checkbox" class="custom-control-input btn-toggle-has-assign" id="ha_${p.code}" ${p.hasAssignment ? 'checked' : ''} data-code="${p.code}" ${p.on_maternity_leave || p.on_long_leave ? 'disabled' : ''}>
                                    <label class="custom-control-label" for="ha_${p.code}" title="Cho phép tự động sắp"></label>
                                </div>
                                <span class="${cantDrag ? 'text-decoration-line-through' : 'text-dark'} ${!p.hasAssignment ? 'text-muted' : ''}">${p.name}</span>${otBadge}${lowHoursBadge}${maternityBadge}${longLeaveBadge}
                                <span class="text-muted float-right">
                                    ${p.code}
                                    <i class="fas fa-eye text-info btn-view-skills ml-1 cursor-pointer" title="Xem bậc kỹ năng"></i>
                                </span>
                            </div>
                        `;
                    });
                }
            });

            html += '</div>';
            $container.html(html);

            updateSidebarPersonnelTimes();

            // Handler cho nút cho phép tự động sắp
            $('.btn-toggle-has-assign').on('change', function(e) {
                e.stopPropagation();
                const code = $(this).data('code');
                const isChecked = $(this).is(':checked');

                $.ajax({
                    url: "{{ route('pages.assignment.production.update_has_assignment') }}",
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        code: code,
                        hasAssignment: isChecked ? 1 : 0
                    },
                    success: function(res) {
                        if (res.success) {
                            // Cập nhật lại data trong currentSidebarData để đồng bộ
                            const pIndex = currentSidebarData.findIndex(p => (p
                                .employeeId || p
                                .code) == code);
                            if (pIndex !== -1) {
                                currentSidebarData[pIndex].hasAssignment = isChecked ? 1 :
                                    0;
                            }
                            // Thêm hiệu ứng gạch ngang hoặc mờ nếu cần
                            $(`.draggable-person[data-code="${code}"]`).find(
                                    'span.text-dark')
                                .toggleClass('text-muted', !isChecked);
                            $(`.draggable-person[data-code="${code}"]`).attr(
                                'data-has-assign',
                                isChecked ? 1 : 0);
                        } else {
                            Swal.fire('Lỗi', res.message, 'error');
                        }
                    }
                });
            });

            // Cập nhật số lượng ở chú thích ca bên dưới
            $('#sidebar-count-c1').text(shifts['C1'].length);
            $('#sidebar-count-c2').text(shifts['C2'].length);
            $('#sidebar-count-c3').text(shifts['C3'].length);
            $('#sidebar-count-c4').text(shifts['C4'].length);
            $('#sidebar-count-hc').text(shifts['HC'].length);
            $('#sidebar-count-p').text(shifts['P'].length);

            $('.room-row .assignment-item:not(.foreign-assignment)').each(function() {
                validateShiftDiscrepancy($(this));
            });
        }

        // Tự động mở và load dữ liệu sidebar khi vào trang
        if (!$sidebar.hasClass('collapsed')) {
            const icon = $toggleBtn.find('i');
            icon.removeClass('fa-chevron-left').addClass('fa-chevron-right');
            fetchPersonnelShifts();
        }

        // --- Logic cho chức năng Clone Công Tác Khác ---
        let currentCloneTarget = null;
        let cloneTargetDates = new Set();
        const reportedDateStr = "{{ $reportedDate }}";

        // Khởi tạo Flatpickr
        const fp = flatpickr("#clone-date-input", {
            inline: true,
            mode: "multiple",
            minDate: new Date(new Date(reportedDateStr).getTime() + 86400000), // > reportedDateStr
            dateFormat: "Y-m-d",
            onChange: function(selectedDates, dateStr, instance) {
                cloneTargetDates = new Set(dateStr.split(', ').filter(d => d));
                renderCloneDates();
            }
        });

        function setupCloneModalCheckbox(roomRow) {
            const isCustom = (!roomRow.attr('data-room-id') && roomRow.attr('data-sp-id')) || roomRow.find(
                '.room-select-custom').length > 0;
            const $chk = $('#clone-as-suggestion');
            if (!isCustom) {
                $chk.prop('checked', true);
                $chk.prop('disabled', true);
            } else {
                $chk.prop('checked', false);
                $chk.prop('disabled', false);
            }
        }

        $(document).on('click', '.btn-clone-shift', function() {
            currentCloneTarget = $(this).closest('.assignment-item');
            setupCloneModalCheckbox(currentCloneTarget.closest('.room-row'));
            cloneTargetDates.clear();
            fp.clear();
            renderCloneDates();
            $('#modalCloneCustomTask').modal('show');
        });

        $(document).on('click', '.btn-clone-row', function() {
            currentCloneTarget = $(this).closest('.room-row');
            setupCloneModalCheckbox(currentCloneTarget);
            cloneTargetDates.clear();
            fp.clear();
            renderCloneDates();
            $('#modalCloneCustomTask').modal('show');
        });

        $(document).on('click', '.btn-remove-clone-date', function() {
            const dateToRemove = $(this).data('date');
            cloneTargetDates.delete(dateToRemove);
            fp.setDate(Array.from(cloneTargetDates));
            renderCloneDates();
        });

        function renderCloneDates() {
            const container = $('#clone-dates-container');
            const emptyLabel = $('#clone-dates-empty');

            container.find('.badge').remove();

            if (cloneTargetDates.size === 0) {
                emptyLabel.show();
            } else {
                emptyLabel.hide();
                const sortedDates = Array.from(cloneTargetDates).sort();
                sortedDates.forEach(dateStr => {
                    if (!dateStr) return;
                    const parts = dateStr.split('-');
                    const displayDate = parts[2] + '/' + parts[1] + '/' + parts[0];
                    const badgeHtml = `
                        <span class="badge badge-info p-2 d-flex align-items-center" style="font-size: 14px;">
                            <i class="far fa-calendar-alt mr-2"></i> ${displayDate}
                            <i class="fas fa-times ml-2 text-white cursor-pointer btn-remove-clone-date" data-date="${dateStr}"></i>
                        </span>
                    `;
                    container.append(badgeHtml);
                });
            }
        }

        $('#btn-confirm-clone').on('click', function() {
            if (cloneTargetDates.size === 0) {
                Swal.fire('Lỗi', 'Vui lòng chọn ít nhất 1 ngày để nhân bản.', 'warning');
                return;
            }

            if (!currentCloneTarget) return;

            let assignments = [];
            let roomRow = null;

            if (currentCloneTarget.hasClass('assignment-item')) {
                roomRow = currentCloneTarget.closest('.room-row');

                // Lấy dữ liệu của 1 ca hiện tại
                const p_list = [];
                currentCloneTarget.find('.personnel-row').each(function() {
                    const pid = $(this).find('.person-select').val();
                    if (pid) {
                        let pStart = $(this).find('.p-start-input').val() || '';
                        let pEnd = $(this).find('.p-end-input').val() || '';
                        // Fallback: read from slider if hidden inputs are empty
                        if (!pStart || !pEnd) {
                            const sliderEl = $(this).find('.time-slider')[0];
                            if (sliderEl && sliderEl.noUiSlider) {
                                const vals = sliderEl.noUiSlider.get();
                                if (!pStart) pStart = vals[0];
                                if (!pEnd) pEnd = vals[1];
                            }
                        }
                        p_list.push({
                            personnel_id: pid,
                            notification: $(this).find('.person-notif').val(),
                            operation_type: 'nhân bản',
                            start: pStart,
                            end: pEnd
                        });
                    }
                });

                const jobDesc = currentCloneTarget.find('.job-desc').html().trim();
                const shiftName = currentCloneTarget.find('.shift-select option:selected').text();

                if (!jobDesc || jobDesc === '<br>' || jobDesc === 'Nội dung...') {
                    Swal.fire('Thiếu thông tin', `Ca ${shiftName}: Vui lòng nhập nội dung công việc.`,
                        'warning');
                    return;
                }
                if (p_list.length === 0) {
                    return;
                }

                const isOffStream = roomRow.find('.off-stream-check').is(':checked') ? 1 : 0;
                assignments.push({
                    shift: currentCloneTarget.find('.shift-select').val(),
                    start_time: currentCloneTarget.find('.start-time-input').val(),
                    end_time: currentCloneTarget.find('.end-time-input').val(),
                    job_description: jobDesc,
                    number_of_employes: currentCloneTarget.find('.person-count-input').val() ||
                        0,
                    num_of_per_level_3: currentCloneTarget.find('.professional-count-input')
                        .val() || 0,
                    off_stream: isOffStream,
                    personnel_list: p_list
                });
            } else if (currentCloneTarget.hasClass('room-row')) {
                roomRow = currentCloneTarget;

                let isValid = true;
                let validationError = '';
                const isOffStream = roomRow.find('.off-stream-check').is(':checked') ? 1 : 0;

                roomRow.find('.assignment-item:not(.foreign-assignment)').each(function() {
                    const jobDesc = $(this).find('.job-desc').html().trim();
                    const shiftName = $(this).find('.shift-select option:selected').text();

                    let pCount = 0;
                    const p_list = [];
                    $(this).find('.personnel-row').each(function() {
                        const pid = $(this).find('.person-select').val();
                        if (pid) {
                            pCount++;
                            let pStart = $(this).find('.p-start-input').val() || '';
                            let pEnd = $(this).find('.p-end-input').val() || '';
                            // Fallback: read from slider if hidden inputs are empty
                            if (!pStart || !pEnd) {
                                const sliderEl = $(this).find('.time-slider')[0];
                                if (sliderEl && sliderEl.noUiSlider) {
                                    const vals = sliderEl.noUiSlider.get();
                                    if (!pStart) pStart = vals[0];
                                    if (!pEnd) pEnd = vals[1];
                                }
                            }
                            p_list.push({
                                personnel_id: pid,
                                notification: $(this).find('.person-notif')
                                    .val(),
                                operation_type: 'nhân bản',
                                start: pStart,
                                end: pEnd
                            });
                        }
                    });

                    if (!jobDesc || jobDesc === '<br>' || jobDesc === 'Nội dung...') {
                        validationError = `Ca ${shiftName}: Vui lòng nhập nội dung công việc.`;
                        isValid = false;
                        return false;
                    }
                    if (pCount === 0) {
                        return true;
                    }

                    assignments.push({
                        shift: $(this).find('.shift-select').val(),
                        start_time: $(this).find('.start-time-input').val(),
                        end_time: $(this).find('.end-time-input').val(),
                        job_description: jobDesc,
                        number_of_employes: $(this).find('.person-count-input').val() ||
                            0,
                        num_of_per_level_3: $(this).find('.professional-count-input')
                            .val() || 0,
                        off_stream: isOffStream,
                        personnel_list: p_list
                    });
                });

                if (!isValid) {
                    Swal.fire('Thiếu thông tin', validationError, 'warning');
                    return;
                }

                if (assignments.length === 0) {
                    Swal.fire('Lỗi', 'Không có ca nào để nhân bản.', 'warning');
                    return;
                }
            }

            let spId = roomRow.attr('data-sp-id');
            const roomId = roomRow.attr('data-room-id');
            const groupCode = $('select[name="group_code"]').val() || roomRow.attr('data-group-code');

            if (!roomId && (!spId || spId === 'undefined')) {
                spId = 'EXT_FALLBACK_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            }

            const payload = {
                _token: "{{ csrf_token() }}",
                sp_id: spId,
                room_id: roomId,
                production_code: "{{ $production_code }}",
                stage_groups_code: groupCode,
                target_dates: Array.from(cloneTargetDates),
                assignments: assignments,
                is_suggestion: $('#clone-as-suggestion').is(':checked') ? 1 : 0
            };

            const btn = $(this);
            btn.prop('disabled', true).html(
                '<i class="fas fa-spinner fa-spin mr-1"></i> Đang xử lý...');

            // DEBUG: Log payload to check personnel start/end
            console.log('=== CLONE PAYLOAD DEBUG ===');
            console.log('Assignments count:', assignments.length);
            assignments.forEach((a, i) => {
                console.log(`Assignment[${i}]:`, a.start_time, '-', a.end_time);
                (a.personnel_list || []).forEach((p, j) => {
                    console.log(
                        `  Personnel[${j}]: id=${p.personnel_id}, start="${p.start}", end="${p.end}"`
                    );
                });
            });
            console.log('Full payload:', JSON.stringify(payload, null, 2));

            $.ajax({
                url: "{{ route('pages.assignment.production.clone_custom_task') }}",
                method: "POST",
                data: payload,
                success: function(res) {
                    btn.prop('disabled', false).html(
                        '<i class="fas fa-check mr-1"></i> Xác nhận Clone');
                    if (res.success) {
                        $('#modalCloneCustomTask').modal('hide');
                        Swal.fire('Thành công', res.message, 'success');
                    } else {
                        Swal.fire('Lỗi', res.message || 'Có lỗi xảy ra', 'error');
                    }
                },
                error: function(err) {
                    btn.prop('disabled', false).html(
                        '<i class="fas fa-check mr-1"></i> Xác nhận Clone');
                    const msg = err.responseJSON && err.responseJSON.message ? err
                        .responseJSON.message : 'Không thể kết nối đến máy chủ';
                    Swal.fire('Lỗi', msg, 'error');
                }
            });
        });

        function renderSuggestions() {
            if (!assignmentSuggestions || assignmentSuggestions.length === 0) return;

            let clearedRooms = new Set();

            assignmentSuggestions.forEach(sug => {
                let $roomRow = null;
                if (sug.room_id) {
                    $roomRow = $(`.room-row[data-room-id="${sug.room_id}"]`);
                } else if (sug.work_location) {
                    $('.room-row[data-room-id=""]').each(function() {
                        const val = $(this).find('.room-select-custom').val();
                        if (val === sug.work_location) {
                            $roomRow = $(this);
                        }
                    });
                }

                if ($roomRow && $roomRow.length > 0) {
                    if (!clearedRooms.has($roomRow[0])) {
                        $roomRow.find('.assignment-item').each(function() {
                            if (!$(this).attr('data-id') || $(this).attr('data-id') === '') {
                                $(this).remove();
                            }
                        });
                        clearedRooms.add($roomRow[0]);
                    }

                    const shift = sug.shift;
                    const start = sug.start_time;
                    const end = sug.end_time;
                    const pData = typeof sug.personnel_data === 'string' ? JSON.parse(sug
                        .personnel_data) : sug.personnel_data;

                    let $targetItem = null;
                    let isExistingSaved = false;

                    $roomRow.find('.assignment-item').each(function() {
                        if ($(this).find('.shift-select').val() == shift) {
                            $targetItem = $(this);
                            if ($targetItem.attr('data-id') && $targetItem.attr('data-id') !==
                                '') {
                                isExistingSaved = true;
                            }
                        }
                    });

                    // Only apply if the shift is not already officially saved
                    if (!isExistingSaved) {
                        if (!$targetItem) {
                            const $container = $roomRow.find('.assignment-container');
                            const startHM = start ? start.substring(0, 5) : '07:15';
                            const endHM = end ? end.substring(0, 5) : '16:00';
                            $container.append(addShiftHtml(shift, startHM, endHM));
                            $targetItem = $container.find('.assignment-item').last();
                            if ($targetItem.find('.personnel-row').length === 0) {
                                addPersonRow($targetItem.find('.personnel-container'));
                            }

                            autoFillTheoryForShift($roomRow, $targetItem, startHM, endHM);
                        }

                        if ($targetItem && pData && pData.length > 0) {
                            const $pContainer = $targetItem.find('.personnel-container');
                            $pContainer.empty();

                            isProgrammaticChange = true;
                            pData.forEach(p => {
                                const opType = p.operation_type || 'thủ công';
                                const newRow = addPersonRow($pContainer, p.personnel_id,
                                    opType);
                                if (newRow && p.notification) {
                                    newRow.find('.person-notif').val(p.notification);
                                }
                            });
                            isProgrammaticChange = false;

                            $targetItem.find('.person-count-input').val(pData.length);

                            // Mark as dirty so user can save it
                            markRoomDirty($roomRow);
                            validateProfRequirement($targetItem);
                            toggleCloneShiftButton($targetItem);
                            updateSidebarHighlights();
                            updateSidebarPersonnelTimes();
                        }
                    }
                }
            });
        }

        // Execute suggestion logic on load
        renderSuggestions();

        $('.assignment-item').each(function() {
            toggleCloneShiftButton($(this));
        });

    });


    // Ô giờ ca là <input type="time"> nên trình duyệt hiển thị theo định dạng giờ của Windows (12h/24h),
    // JS không đọc được định dạng đó → giờ nhân sự cũng hiển thị bằng <input type="time"> chỉ đọc để luôn khớp.
    // Giá trị ghi vào attribute value để giữ được khi code khác đọc/ghi lại .time-display bằng .html().
    function timeFieldHtml(hhmm) {
        return `<input type="time" class="time-display-field" value="${hhmm}" readonly tabindex="-1">`;
    }

    // Đưa giờ của mọi nhân sự trong 1 ca (.assignment-item) về đúng giờ của ca:
    // xoá giờ riêng rồi dựng lại slider (initTimeSlider lấy giờ ca khi p-start/p-end trống).
    function resetPersonnelTimesToShift(assignItem) {
        assignItem.find('.personnel-row').each(function() {
            const sliderEl = $(this).find('.time-slider')[0];
            if (sliderEl && sliderEl.noUiSlider) {
                sliderEl.noUiSlider.destroy();
                sliderEl.className = sliderEl.className.replace(/\bshift-\S+/g, '');
            }
            $(this).find('.p-start-input').val('');
            $(this).find('.p-end-input').val('');
            initTimeSlider($(this));
        });
    }

    // HH:MM của giờ nhân sự (p-start/p-end có thể là "Y-m-d H:i:s") để so với giờ ca
    function personTimeHHMM(v) {
        v = (v || '').toString();
        if (v.length > 10) v = v.substring(11, 16);
        return v.substring(0, 5);
    }

    // Nút nhỏ "Đồng bộ giờ nhân sự theo giờ ca" ở cột Phòng: 1 lần bấm áp cho mọi ca của phòng
    $(document).on('click', '.btn-sync-person-time', function() {
        if ($(this).hasClass('disabled')) return;
        const roomRow = $(this).closest('.room-row');
        let changed = 0;
        roomRow.find('.assignment-item:not(.foreign-assignment)').each(function() {
            const item = $(this);
            const shiftStart = item.find('.start-time-input').val() || '';
            const shiftEnd = item.find('.end-time-input').val() || '';
            let diff = 0;
            item.find('.personnel-row').each(function() {
                if (!$(this).find('.person-select').val()) return;
                const ps = personTimeHHMM($(this).find('.p-start-input').val());
                const pe = personTimeHHMM($(this).find('.p-end-input').val());
                if ((ps && ps !== shiftStart) || (pe && pe !== shiftEnd)) diff++;
            });
            if (diff > 0) {
                resetPersonnelTimesToShift(item);
                validateShiftDiscrepancy(item);
                changed += diff;
            }
        });

        if (changed === 0) {
            Swal.fire({
                toast: true, position: 'top-end', icon: 'info', timer: 2500, showConfirmButton: false,
                title: 'Giờ nhân sự đã khớp giờ ca'
            });
            return;
        }

        markRoomDirty(roomRow);
        updateTimelines();
        updateSidebarPersonnelTimes();
        if (typeof scheduleOvertimeOverviewRefresh === 'function') scheduleOvertimeOverviewRefresh();
        Swal.fire({
            toast: true, position: 'top-end', icon: 'success', timer: 3000, showConfirmButton: false,
            title: `Đã đặt lại giờ ${changed} nhân sự theo giờ ca — bấm Lưu để ghi`
        });
    });

    function initTimeSlider(row) {
        const sliderEl = row.find('.time-slider')[0];
        const displayEl = row.find('.time-display');

        if (!sliderEl || sliderEl.noUiSlider) return;

        let assignItem = row.closest('.assignment-item');
        if (assignItem.length === 0) assignItem = row.closest('tr');

        let assignStartStr = assignItem.find('.start-time-input').val() || assignItem.find('.assign-start').val() ||
            '06:00';
        let assignEndStr = assignItem.find('.end-time-input').val() || assignItem.find('.assign-end').val() || '14:00';

        let shiftVal = assignItem.find('.shift-select').val() || '1';
        sliderEl.classList.add('shift-' + shiftVal + '-slider');

        function timeToMinutes(t) {
            if (t === undefined || t === null || t === '') return 0;
            if (typeof t === 'number') return t;
            t = String(t);
            if (t.indexOf(':') === -1) return parseFloat(t) || 0;
            let parts = t.split(':');
            let h = parseInt(parts[0], 10) || 0;
            let m = parseInt(parts[1], 10) || 0;
            return h * 60 + m;
        }

        function minutesToTime(m) {
            if (m < 0) m += 24 * 60;
            let h = Math.floor(m / 60) % 24;
            let mins = Math.floor(m % 60);
            return String(h).padStart(2, '0') + ':' + String(mins).padStart(2, '0');
        }

        let pStart = row.find('.p-start-input').val();
        let pEnd = row.find('.p-end-input').val();

        if (pStart && pStart.length > 10) pStart = pStart.substring(11, 16);
        if (pEnd && pEnd.length > 10) pEnd = pEnd.substring(11, 16);

        let shiftStart = timeToMinutes(assignStartStr);
        let shiftEnd = timeToMinutes(assignEndStr);
        if (shiftEnd <= shiftStart) shiftEnd += 24 * 60;

        let valStart = pStart ? timeToMinutes(pStart) : shiftStart;
        let valEnd = pEnd ? timeToMinutes(pEnd) : shiftEnd;

        if (valStart < shiftStart - 240 && valStart < 12 * 60) valStart += 24 * 60;
        if (valEnd < valStart) valEnd += 24 * 60;

        let minRange = shiftStart - 60;
        let maxRange = shiftEnd + 60;
        if (minRange > valStart) minRange = valStart - 60;
        if (maxRange < valEnd) maxRange = valEnd + 60;

        // Đảm bảo minRange là bội số của 15 để step luôn nhảy đúng mốc 15 phút (00, 15, 30, 45)
        minRange = Math.floor(minRange / 15) * 15;

        noUiSlider.create(sliderEl, {
            start: [valStart, valEnd],
            connect: true,
            margin: 15,
            range: {
                'min': minRange,
                'max': maxRange
            },
            step: 15,
            format: {
                to: function(v) {
                    return minutesToTime(v);
                },
                from: function(v) {
                    return timeToMinutes(v);
                }
            }
        });

        sliderEl.noUiSlider.on('update', function(values) {
            // Tính số giờ từ start -> end
            let sMin = timeToMinutes(values[0]);
            let eMin = timeToMinutes(values[1]);
            if (eMin <= sMin) eMin += 24 * 60;
            let totalMins = eMin - sMin;

            let assignmentItem = row.closest('.assignment-item');
            let shiftVal = assignmentItem.find('.shift-select').val() || '1';
            let isNoLunchBreakShift = false;
            if (['1', '2', '3', '6'].includes(shiftVal.toString())) {
                isNoLunchBreakShift = true;
            }

            if (!isNoLunchBreakShift) {
                // Subtract lunch break (11:30 - 12:15)
                const lunchStart = 11 * 60 + 30; // 690
                const lunchEnd = 12 * 60 + 15; // 735

                const overlapStart = Math.max(sMin, lunchStart);
                const overlapEnd = Math.min(eMin, lunchEnd);

                if (overlapStart < overlapEnd) {
                    totalMins -= (overlapEnd - overlapStart);
                }
            }

            let totalHrs = (totalMins / 60).toFixed(1);
            let tc = parseFloat(Math.max(0, (totalMins / 60) - 8).toFixed(1));

            // Gộp tất cả trên 1 dòng
            displayEl.html(
                `<span class="time-display-range" style="color:#555;">${timeFieldHtml(values[0])}` +
                `<span class="time-display-sep">-</span>${timeFieldHtml(values[1])}</span> ` +
                `<span style="color:#007bff;font-weight:bold;">=${totalHrs}h</span>` +
                (tc > 0 ? ` <span style="color:#dc3545;font-weight:bold;">TC:${tc}h</span>` : '')
            );

            row.find('.p-start-input').val(values[0]);
            row.find('.p-end-input').val(values[1]);

            // Cập nhật badge cảnh báo tăng ca + trạng thái nút duyệt tăng ca realtime
            if (typeof refreshOvertimeOverview === 'function') {
                clearTimeout(window._overtimeBadgeTimer);
                window._overtimeBadgeTimer = setTimeout(refreshOvertimeOverview, 300);
            } else if (typeof renderOvertimeBadge === 'function') {
                clearTimeout(window._overtimeBadgeTimer);
                window._overtimeBadgeTimer = setTimeout(renderOvertimeBadge, 300);
            }
        });

        sliderEl.noUiSlider.on('set', function(values) {
            let assignmentItem = row.closest('.assignment-item');
            let assignmentId = assignmentItem.attr('data-id');
            let personnelId = row.find('.person-select').val();
            let reportedDate = $('#reportedDate').val() || '';

            if (assignmentId && personnelId && !assignmentItem.hasClass('foreign-assignment')) {
                $.ajax({
                    url: '{{ route('pages.assignment.production.update_personnel_time') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        assignment_id: assignmentId,
                        personnel_id: personnelId,
                        start: values[0],
                        end: values[1],
                        reportedDate: reportedDate
                    },
                    success: function(res) {
                        if (res.success) {
                            // Auto refresh sidebar to show new time
                            if (!$('.sidebar-right').hasClass('collapsed')) {
                                if (typeof fetchPersonnelShifts === 'function') {
                                    fetchPersonnelShifts();
                                } else {
                                    updateSidebarPersonnelTimes();
                                }
                            } else {
                                updateSidebarPersonnelTimes();
                            }
                        }
                    }
                });
            }
        });
    }

    $(document).ready(function() {
        setTimeout(() => {
            $('.personnel-row').each(function() {
                initTimeSlider($(this));
            });
        }, 500);

        // Fetch overtime policy
        fetch(`/assignemnt/overtime-policy?production_code={{ $production_code }}`)
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data.length > 0) {
                    currentOvertimePolicies = res.data;
                    renderOvertimeBadge();
                }
            });

        // Trạng thái nút duyệt tăng ca (hiện "Duyệt lại" khi giờ TC vượt mốc đã duyệt)
        setTimeout(refreshOvertimeOverview, 800);
    });

    // Tính lại giờ tăng ca + cập nhật badge và nút duyệt (debounce vì gắn vào nhiều sự kiện)
    let _otRefreshTimer = null;

    function refreshOvertimeOverview() {
        const otData = calculateTotalOvertime();
        if (typeof window.refreshOvertimeApprovalButton === 'function') {
            window.refreshOvertimeApprovalButton(otData);
        }
        if (currentOvertimePolicies.length > 0) renderOvertimeBadge();
    }

    function scheduleOvertimeOverviewRefresh() {
        clearTimeout(_otRefreshTimer);
        _otRefreshTimer = setTimeout(refreshOvertimeOverview, 400);
    }

    $(document).on('change',
        '.p-start-input, .p-end-input, .shift-select, .person-select, .start-time-input, .end-time-input',
        scheduleOvertimeOverviewRefresh);
    $(document).on('click', '.btn-remove-person, .btn-add-person', scheduleOvertimeOverviewRefresh);

    let currentOvertimePolicies = [];
    const currentGroupCode = '{{ $group_code ?? '' }}';

    // Chuyển chuỗi HH:MM thành số phút
    function timeStrToMins(t) {
        if (!t) return 0;
        t = t.toString().trim();
        if (t.includes(' ')) {
            t = t.split(' ')[1]; // Extract time part from datetime
        }
        const parts = t.split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function calculateTotalOvertime() {
        // Đọc trực tiếp từ bảng lịch phân công trong DOM
        let personData = {}; // pid → { totalMins, groupCodes: Set }

        $('.room-row').each(function() {
            const $roomRow = $(this);
            if ($roomRow.css('display') === 'none') return;
            const groupCode = ($roomRow.attr('data-group-code') || '').toString();

            $roomRow.find('.assignment-item:not(.foreign-assignment)').each(function() {
                const $item = $(this);
                const shiftVal = $item.find('.shift-select').val() || '1';

                // Tổ tính TC = tổ của chính phân công (stage_groups_code), không phải tổ của phòng.
                // Phòng của ĐGSC/ĐGTC đều lưu group_code = 7 nên nếu lấy theo phòng thì tổ 8 luôn = 0.
                // Dòng mới thêm trên giao diện chưa có data-stage-group → lấy theo tổ đang xem.
                let itemGroup = ($item.attr('data-stage-group') || '').toString();
                if (!itemGroup) itemGroup = (currentGroupCode || '').toString() || groupCode;

                $item.find('.personnel-row').each(function() {
                    const pid = $(this).find('.person-select').val();
                    if (!pid) return;

                    const pStartStr = $(this).find('.p-start-input').val();
                    const pEndStr = $(this).find('.p-end-input').val();

                    let basicIntervals = [];
                    // p-start/p-end luôn được slider cập nhật cùng lúc với .time-display
                    if (pStartStr && pEndStr) {
                        basicIntervals = extractBasicIntervals(pStartStr, pEndStr, shiftVal);
                    } else {
                        // fallback to item shift times
                        const itemStartStr = $item.find('.start-time-input').val();
                        const itemEndStr = $item.find('.end-time-input').val();
                        basicIntervals = extractBasicIntervals(itemStartStr, itemEndStr,
                            shiftVal);
                    }

                    const personName = $(this).find('.person-select option:selected').text()
                        .trim() || 'Unknown';
                    const roomName = $roomRow.find('.room-name-cell').text().trim().replace(
                        /\s+/g, ' ');

                    if (!personData[pid]) {
                        personData[pid] = {
                            name: personName,
                            intervals: [],
                            groupCodes: new Set(),
                            details: []
                        };
                    }

                    personData[pid].intervals.push(...basicIntervals);
                    personData[pid].details.push(`Phòng: ${roomName}, Ca: ${shiftVal}`);
                    if (itemGroup) personData[pid].groupCodes.add(itemGroup.toString());
                });
            });
        });

        // Tổng hợp tăng ca
        let totalHoursByGroup = {}; // group_code → giờ TC
        let totalPersonsByGroup = {}; // group_code → số người TC
        let totalHoursDept = 0;
        let totalPersonsDept = 0;

        for (let pid in personData) {
            const p = personData[pid];
            const totalHrs = getMergedDurationHours(p.intervals);
            if (totalHrs > 8.01) {
                console.log('Overtime detected for pid:', pid, 'Name:', p.name, 'totalMins:', p.totalMins, 'totalHrs:',
                    totalHrs);
                console.log('Details:', p.details.join(' | '));
                const otHrs = parseFloat((totalHrs - 8).toFixed(2));
                totalHoursDept += otHrs;
                totalPersonsDept++;

                p.groupCodes.forEach(gc => {
                    if (!totalHoursByGroup[gc]) totalHoursByGroup[gc] = 0;
                    if (!totalPersonsByGroup[gc]) totalPersonsByGroup[gc] = 0;
                    totalHoursByGroup[gc] += otHrs;
                    totalPersonsByGroup[gc]++;
                });
            }
        }

        return {
            dept: {
                hours: parseFloat(totalHoursDept.toFixed(2)),
                persons: totalPersonsDept
            },
            groups: {
                hours: totalHoursByGroup,
                persons: totalPersonsByGroup
            }
        };
    }

    function renderOvertimeBadge() {
        if (currentOvertimePolicies.length === 0) return;

        let otData = calculateTotalOvertime();
        let badgeHtml = '';

        currentOvertimePolicies.forEach(pol => {
            let maxP = pol.max_personnel_per_day;
            let maxH = pol.max_hours_per_day;
            if (maxP == 0 && maxH == 0) return;

            // Khi đã chọn tổ cụ thể: chỉ hiện badge toàn xưởng và badge của tổ đó
            if (currentGroupCode !== '') {
                if (pol.group_id !== null && pol.group_id !== undefined && pol.group_id !== '') {
                    if (pol.group_code_value !== null && pol.group_code_value !== undefined && pol
                        .group_code_value.toString() !== currentGroupCode.toString()) {
                        return; // bỏ qua badge của tổ khác
                    }
                }
            }

            let curP = 0;
            let curH = 0;
            let title = '';

            if (!pol.group_id) {
                curP = otData.dept.persons;
                curH = otData.dept.hours;
                title = 'Toàn phân xưởng';
            } else {
                // Dùng group_code_value (stage_groups.code) làm key — khớp với data-group-code trên room-row
                const gCode = pol.group_code_value !== null && pol.group_code_value !== undefined ?
                    pol.group_code_value.toString() : '';
                curP = otData.groups.persons[gCode] || 0;
                curH = parseFloat((otData.groups.hours[gCode] || 0).toFixed(1));

                let groupName = typeof stageGroupsMap !== 'undefined' && stageGroupsMap[gCode] ? stageGroupsMap[
                    gCode] : `Tổ ${gCode}`;
                if (gCode === '7') {
                    groupName =
                        'ĐGSC'; // stage_groups.name của tổ 7 là "ĐGSC-ĐGTC", hiển thị gọn cho khớp danh sách tổ
                }
                title = groupName;
            }

            let isExceeded = (maxP > 0 && curP > maxP) || (maxH > 0 && curH > maxH);
            let colorClass = isExceeded ? 'badge-danger' : 'badge-primary';

            badgeHtml += `<span class="badge ${colorClass} mr-2 shadow-sm" style="font-size:0.9rem; padding: 6px 10px;">
                    <i class="fas ${isExceeded ? 'fa-exclamation-triangle' : 'fa-check-circle'}"></i>  ${title}: 
                    ${maxP > 0 ? `<b>${curP}/${maxP}</b> người ` : ''} và 
                    ${maxH > 0 ? `<b>${curH.toFixed(1)}/${maxH}</b> giờ` : ''}
                </span>`;
        });

        if (badgeHtml) {
            $('#overtimePolicyBadgeContainer').css('display', 'flex').html(badgeHtml);
        } else {
            $('#overtimePolicyBadgeContainer').hide();
        }
    }

    function checkOvertimePolicyBeforeSave() {
        if (currentOvertimePolicies.length === 0) return {
            valid: true
        };

        // force update sidebar times just in case
        if (typeof updateSidebarPersonnelTimes === 'function') {
            updateSidebarPersonnelTimes();
        }

        let otData = calculateTotalOvertime();

        for (let i = 0; i < currentOvertimePolicies.length; i++) {
            let pol = currentOvertimePolicies[i];
            let maxP = pol.max_personnel_per_day;
            let maxH = pol.max_hours_per_day;

            // Khi đã chọn tổ cụ thể: chỉ kiểm tra policy toàn xưởng và policy của tổ đang chọn
            if (currentGroupCode !== '') {
                if (pol.group_id !== null && pol.group_id !== undefined && pol.group_id !== '') {
                    if (pol.group_code_value !== null && pol.group_code_value !== undefined && pol.group_code_value
                        .toString() !== currentGroupCode.toString()) {
                        continue; // bỏ qua policy của tổ khác
                    }
                }
            }

            let curP = 0;
            let curH = 0;
            let title = '';

            if (!pol.group_id) {
                curP = otData.dept.persons;
                curH = otData.dept.hours;
                title = 'Toàn phân xưởng';
            } else {
                // Dùng cùng key với renderOvertimeBadge (stage_groups.code) để 2 nơi luôn khớp số liệu
                const gCode = (pol.group_code_value !== null && pol.group_code_value !== undefined ?
                    pol.group_code_value : pol.group_id).toString();
                curP = otData.groups.persons[gCode] || 0;
                curH = otData.groups.hours[gCode] || 0;
                title =
                    `Tổ ${gCode === '7' ? 'ĐGSC' : (typeof stageGroupsMap !== 'undefined' && stageGroupsMap[gCode] ? stageGroupsMap[gCode] : gCode)}`;
            }

            if (maxP > 0 && curP > maxP) {
                return {
                    valid: false,
                    message: `Vượt mức trần tăng ca của <b>${title}</b>!<br>Tối đa <b>${maxP}</b> người, nhưng hiện tại là <b>${curP}</b> người.`
                };
            }
            if (maxH > 0 && curH > maxH) {
                return {
                    valid: false,
                    message: `Vượt mức trần tăng ca của <b>${title}</b>!<br>Tối đa <b>${maxH}</b> giờ, nhưng hiện tại là <b>${curH}</b> giờ.`
                };
            }
        }
        return {
            valid: true
        };
    }

    // Dynamic select update for custom task room changes
    $(document).on('change', '.room-select-custom', function() {
        let roomId = $(this).val();
        let container = $(this).closest('.room-row');
        let optionsHtml = getPersonOptionsForRoom(roomId, true);

        container.find('.person-select').each(function() {
            let currentVal = $(this).val();
            if ($(this).hasClass('select2-hidden-accessible')) {
                $(this).select2('destroy');
            }
            $(this).html(optionsHtml);
            $(this).val(currentVal);
            initPersonSelect2($(this));
        });
    });
</script>
