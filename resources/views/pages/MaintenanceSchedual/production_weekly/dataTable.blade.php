@php
    use Carbon\Carbon;
    $defaultFrom = $selectedDate ? Carbon::parse($selectedDate)->format('Y-m-d') : Carbon::now()->format('Y-m-d');

    // Group rooms by stage_name for the table display
    $groupedByStage = $groupedByRoom->groupBy(function ($rooms) {
        return $rooms->first()->stage_name ?? 'Không xác định';
    })->sortBy(function ($roomsInStage) {
        return $roomsInStage->first()->first()->room_stage_code ?? 999;
    });
@endphp

<div class="content-wrapper">
    <div class="card">
        <div class="card-header mt-4"></div>
        <div class="card-body">
            <!-- Filter & Title -->
            <div class="row mx-2">
                <div class="col-md-3">
                    <form id="filterForm" method="GET"
                        action="{{ route('pages.report.weekly_production_schedule.index') }}">
                        @csrf
                        <div class="form-group d-flex align-items-center">
                            <label for="reportedDate" class="mr-2 mb-0">Chọn Tuần:</label>
                            <input type="week" id="reportedDate" name="reportedDate" value="{{ $selectedDate }}"
                                class="form-control" />
                        </div>
                    </form>
                </div>
                <div class="col-md-4 text-center" style="font-size: 20px; color: #CDC717">
                    <div class="font-weight-bold">
                        {{ $displayWeek }}
                    </div>
                    <div class="weekly-legend mt-1">
                        <span><i class="legend-box" style="background:#fbfcfd;border-left-color:#ced4da"></i>Lý thuyết</span>
                        <span><i class="legend-box" style="background:#fff7e0;border-left-color:#d97706"></i>Đang SX (đã Nhận phòng)</span>
                        <span><i class="legend-box" style="background:#f3efff;border-left-color:#7c3aed"></i>Đã trả phòng · Chờ XN</span>
                        <span><i class="legend-box" style="background:#f4f8f5;border-left-color:#a9c7b2"></i>Đã xác nhận</span>
                    </div>
                </div>
                <div class="col-md-5 text-right">
                    <button type="button" class="btn btn-info mr-2" onclick="$('.theory-time').toggle()">
                        <i class="fas fa-eye"></i> Hiện/Ẩn Lý Thuyết
                    </button>
                    <button class="btn btn-success mr-2" onclick="exportTableToExcel('excel_export_table', 'Ke_Hoach_Tuan_{{ $selectedDate }}')">
                        <i class="fas fa-file-excel"></i> Xuất Excel
                    </button>
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> In Kế Hoạch
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="card card-primary mb-4 mt-3">
                <div class="card-header border-transparent" style="background-color: #CDC717;">
                    <h3 class="card-title">Chi Tiết Kế Hoạch Sản Xuất Tuần</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 75vh; overflow-y: auto;">
                        <table id="production_weekly_table" class="table table-bordered" style="font-size: 13px;">
                            <thead class="bg-light" style="position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                <tr style="color:#003A4F; font-size: 16px; font-weight: bold;">
                                    <th class="text-center align-middle" width="40" rowspan="2">#</th>
                                    <th class="text-center align-middle" style="min-width: 150px;" rowspan="2">Phòng
                                        SX / Khu Vực</th>
                                    <th class="text-center align-middle" colspan="7">Kế Hoạch Sản Xuất</th>
                                </tr>
                                <tr style="color:#003A4F; font-size: 15px;">
                                    @foreach ($weekDays as $day)
                                        <th class="text-center" width="13%">
                                            {{ $day['label'] }}<br>
                                            <small class="text-muted">{{ $day['display'] }}</small>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $roomIndex = 1;
                                    $stageCount = 0;
                                @endphp
                                @forelse($groupedByStage as $stageName => $roomsInStage)
                                    @php
                                        $stageId = 'stage_' . (++$stageCount);
                                    @endphp
                                    <!-- Stage Header Row -->
                                    <tr class="stage-header"
                                        style="cursor: pointer; background-color: #CDC717; color: #003a4f; border-top: 2px solid #CDC717;"
                                        data-target=".{{ $stageId }}">
                                        <td colspan="9" class="py-2 px-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-minus-square mr-2 toggle-icon"
                                                    style="color: #003a4f;"></i>
                                                <span class="font-weight-bold" style="font-size: 15px;">
                                                    Công đoạn: {{ $stageName }}
                                                </span>
                                                <span class="badge ml-2"
                                                    style="background-color: rgba(0, 58, 79, 0.1); color: #003a4f; border: 1px solid #003a4f;">{{ count($roomsInStage) }}
                                                    Phòng</span>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Room Rows for this Stage -->
                                    @foreach ($roomsInStage as $roomId => $events)
                                        @php
                                            $firstEvent = $events->first();
                                            $validEventsFlat = $events->whereNotNull('sp_id');
                                        @endphp
                                        <tr class="{{ $stageId }}">
                                            <td class="text-center align-middle bg-light font-weight-bold">
                                                {{ $roomIndex++ }}</td>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div class="font-weight-bold text-primary" style="font-size: 14px;">
                                                        {{ $firstEvent->room_code }} - {{ $firstEvent->room_name }}
                                                    </div>
                                                </div>
                                            </td>

                                            @foreach ($weekDays as $day)
                                                <td class="align-top p-2"
                                                    style="min-height: 80px; background-color: {{ Carbon::now()->format('Y-m-d') == $day['date'] ? '#e3f2fd' : 'transparent' }};">
                                                    @php
                                                        $dayEvents = $validEventsFlat->where('day_key', $day['date'])->sortBy('slot_start');
                                                    @endphp

                                                    @if ($dayEvents->count())
                                                        @php $eventIdx = 1; @endphp
                                                        @foreach ($dayEvents as $e)
                                                            @php
                                                                $start = \Carbon\Carbon::parse(
                                                                    $e->slot_start ?? $e->planned_start,
                                                                );
                                                                $end = \Carbon\Carbon::parse(
                                                                    $e->slot_end ?? $e->planned_end,
                                                                );

                                                                $totalMins = $start->diffInMinutes($end);
                                                                $hours = (int) ($totalMins / 60);
                                                                $mins = $totalMins % 60;

                                                                $batchDisplay = $e->actual_batch ?? $e->batch;

                                                                // Thẻ của từng lịch: đổi nền theo trạng thái
                                                                // Nhận / Trả phòng (trang Thực Thi Sản Xuất)
                                                                $occ = $e->occupancy ?? null;
                                                                $cardClass = 'event-card';
                                                                if ($occ === 'running') {
                                                                    $cardClass .= ' event-card-running';
                                                                } elseif ($occ === 'released') {
                                                                    $cardClass .= ' event-card-released';
                                                                } elseif (isset($e->is_actual) && $e->is_actual) {
                                                                    $cardClass .= ' event-card-actual';
                                                                }
                                                                // Lô đang chạy: phần sau thời điểm hiện tại là dự kiến
                                                                $isProjected = $occ === 'running' && $end->gt(\Carbon\Carbon::now());
                                                            @endphp
                                                            <div class="{{ $cardClass }}">
                                                                <div style="font-size: 13px; color: #333;">
                                                                    <b>{{ $eventIdx++ }}.</b>
                                                                    <span
                                                                        class="{{ isset($e->is_cleaning) && $e->is_cleaning ? 'text-success' : 'text-dark' }} font-weight-bold">
                                                                        {{ $e->display_title }}
                                                                        @if (!empty($e->weigh_kind) && empty($e->is_cleaning))
                                                                            {{-- Loại nguyên liệu đang cân, cùng nhãn trên Gantt --}}
                                                                            <span class="badge ml-1 weigh-kind weigh-kind-{{ $e->weigh_kind['key'] }}">{{ $e->weigh_kind['label'] }}</span>
                                                                        @endif
                                                                        @if ($occ === 'running')
                                                                            <span class="badge ml-1 badge-occ-running">▶ Đang SX</span>
                                                                        @elseif ($occ === 'released')
                                                                            <span class="badge ml-1 badge-occ-released">⏳ Đã trả phòng · Chờ XN</span>
                                                                        @elseif (!(isset($e->is_actual) && $e->is_actual))
                                                                            <span class="badge badge-success ml-1"
                                                                                style="font-weight: normal">Lý
                                                                                Thuyết</span>
                                                                        @endif
                                                                    </span>
                                                                    -
                                                                    <span
                                                                        class="text-danger font-weight-bold">{{ $batchDisplay }}</span>
                                                                    @if (($e->lot_count ?? 1) > 1)
                                                                        {{-- Lô cân chung gộp 1 thẻ --}}
                                                                        <span class="badge badge-light border ml-1">{{ $e->lot_count }} lô cân chung</span>
                                                                    @endif

                                                                    @if (isset($e->is_actual) && $e->is_actual && empty($e->is_cleaning))
                                                                        @if ($e->finished)
                                                                            <span class="badge badge-primary ml-1">Hoàn
                                                                                thành</span>
                                                                        @endif
                                                                        @if ($e->yields !== null && $e->stage_code >= 3)
                                                                            <span class="badge badge-warning ml-1"
                                                                                style="color: #000;">SL:
                                                                                {{ (float) $e->yields }}
                                                                                {{ $e->stage_code <= 4 ? 'Kg' : 'ĐV' }}
                                                                                {{ $e->yields_batch_qty > 0 ? '(' . $e->yields_batch_qty . ')' : '' }}</span>
                                                                        @endif
                                                                    @endif
                                                                </div>
                                                                <div class="{{ $occ === 'running' ? 'text-occ-running' : ($occ === 'released' ? 'text-occ-released' : (isset($e->is_actual) && $e->is_actual ? 'text-success' : 'text-primary')) }} font-weight-bold mt-1"
                                                                    style="font-size: 12px;">
                                                                    {{ $start->format('H:i') }} ->
                                                                    {{ $end->format('H:i') }}
                                                                    @if ($isProjected)
                                                                        <i class="font-weight-normal">(dự kiến)</i>
                                                                    @endif
                                                                    <span class="text-dark"> =
                                                                        {{ $hours }}h{{ $mins }}p</span>
                                                                </div>
                                                                @if ($occ)
                                                                    {{-- Mốc Nhận / Trả phòng thật (khối có thể vắt qua nhiều ngày) --}}
                                                                    <div class="mt-1" style="font-size: 11px; color: #555;">
                                                                        <i class="fas fa-sign-in-alt"></i> Nhận phòng
                                                                        {{ \Carbon\Carbon::parse($e->received_at)->format('d/m H:i') }}
                                                                        @if ($occ === 'released')
                                                                            · <i class="fas fa-sign-out-alt"></i> Trả phòng
                                                                            {{ \Carbon\Carbon::parse($e->released_at)->format('d/m H:i') }}
                                                                        @elseif ($e->expected_release)
                                                                            · dự kiến trả
                                                                            {{ \Carbon\Carbon::parse($e->expected_release)->format('d/m H:i') }}
                                                                            @if (\Carbon\Carbon::parse($e->expected_release)->lt(\Carbon\Carbon::now()))
                                                                                <span class="text-danger font-weight-bold">(quá giờ)</span>
                                                                            @endif
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                                @if ($occ && $e->planned_start_val && $e->planned_end_val)
                                                                    @php
                                                                        $thStart = \Carbon\Carbon::parse($e->planned_start_val);
                                                                        $thEnd = \Carbon\Carbon::parse($e->planned_end_val);
                                                                        $thTotalMins = $thStart->diffInMinutes($thEnd);
                                                                    @endphp
                                                                    <div class="theory-time mt-1 text-secondary"
                                                                        style="display: none; font-size: 11px; font-style: italic;">
                                                                        LT (gồm VS): {{ $thStart->format('d/m H:i') }} ->
                                                                        {{ $thEnd->format('d/m H:i') }} =
                                                                        {{ (int) ($thTotalMins / 60) }}h{{ $thTotalMins % 60 }}p
                                                                    </div>
                                                                @endif
                                                                @if (!$occ && isset($e->is_actual) && $e->is_actual && empty($e->is_cleaning) && $e->finished)
                                                                    @php
                                                                        $thStart = \Carbon\Carbon::parse(
                                                                            $e->planned_start_val,
                                                                        );
                                                                        $thEnd = \Carbon\Carbon::parse(
                                                                            $e->planned_end_val,
                                                                        );
                                                                        $thTotalMins = $thStart->diffInMinutes($thEnd);
                                                                        $thHours = (int) ($thTotalMins / 60);
                                                                        $thMins = $thTotalMins % 60;
                                                                    @endphp
                                                                    <div class="theory-time mt-1 text-secondary"
                                                                        style="display: none; font-size: 11px; font-style: italic;">
                                                                        LT: {{ $thStart->format('d/m H:i') }} ->
                                                                        {{ $thEnd->format('d/m H:i') }} =
                                                                        {{ $thHours }}h{{ $thMins }}p
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">Dữ liệu không tồn tại.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <table id="excel_export_table" style="display: none;">
        <thead>
            <tr>
                <th rowspan="2">#</th>
                <th rowspan="2">Phòng SX / Khu Vực</th>
                @foreach ($weekDays as $day)
                    <th colspan="4">{{ $day['label'] }} ({{ $day['display'] }})</th>
                @endforeach
            </tr>
            <tr>
                @foreach ($weekDays as $day)
                    <th>Tên Sản Phẩm</th>
                    <th>Số Lô</th>
                    <th>Tình trạng</th>
                    <th>Thời gian</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @php
                $roomIndexExport = 1;
                $stageCountExport = 0;
            @endphp
            @forelse($groupedByStage as $stageName => $roomsInStage)
                <tr>
                    <td colspan="30" style="font-weight: bold; background-color: #CDC717;">
                        Công đoạn: {{ $stageName }}
                    </td>
                </tr>
                @foreach ($roomsInStage as $roomId => $events)
                    @php
                        $firstEvent = $events->first();
                        $validEventsFlat = $events->whereNotNull('sp_id');
                        
                        $dayEventsMap = [];
                        $maxEvents = 1;
                        foreach ($weekDays as $day) {
                            $dayEvents = $validEventsFlat->where('day_key', $day['date'])->sortBy('slot_start')->values();
                            $dayEventsMap[$day['date']] = $dayEvents;
                            if ($dayEvents->count() > $maxEvents) {
                                $maxEvents = $dayEvents->count();
                            }
                        }
                    @endphp
                    @for ($i = 0; $i < $maxEvents; $i++)
                        <tr>
                            @if ($i == 0)
                                <td rowspan="{{ $maxEvents }}">{{ $roomIndexExport++ }}</td>
                                <td rowspan="{{ $maxEvents }}">{{ $firstEvent->room_code }} - {{ $firstEvent->room_name }}</td>
                            @endif
                            @foreach ($weekDays as $day)
                                @php
                                    $e = $dayEventsMap[$day['date']][$i] ?? null;
                                @endphp
                                @if ($e)
                                    @php
                                        $start = \Carbon\Carbon::parse($e->slot_start ?? $e->planned_start);
                                        $end = \Carbon\Carbon::parse($e->slot_end ?? $e->planned_end);
                                        
                                        $timeStr = $start->format('H:i') . ' -> ' . $end->format('H:i');
                                        
                                        $batchDisplay = $e->actual_batch ?? $e->batch;
                                        
                                        $bgColor = '';
                                        $occ = $e->occupancy ?? null;
                                        if ($occ === 'running') {
                                            $status = 'Đang sản xuất (Nhận phòng ' . \Carbon\Carbon::parse($e->received_at)->format('d/m H:i') . ')';
                                            $bgColor = '#fef3c7'; // Cam nhạt
                                        } elseif ($occ === 'released') {
                                            $status = 'Đã trả phòng ' . \Carbon\Carbon::parse($e->released_at)->format('d/m H:i') . ' - Chờ XN';
                                            $bgColor = '#ede9fe'; // Tím nhạt
                                        } elseif (!(isset($e->is_actual) && $e->is_actual)) {
                                            $status = 'Lý Thuyết';
                                            $bgColor = '#d4edda'; // Xanh lá nhạt
                                        } elseif (isset($e->is_cleaning) && $e->is_cleaning) {
                                            $status = 'Vệ sinh';
                                            $bgColor = '#fff3cd'; // Vàng nhạt
                                        } else {
                                            $status = $e->finished ? 'Hoàn thành' : 'Thực tế';
                                            $bgColor = $e->finished ? '#e3f2fd' : '#f0fdf4';
                                        }

                                    @endphp
                                    <td style="background-color: {{ $bgColor }};">{{ $e->display_title }}{{ !empty($e->weigh_kind) && empty($e->is_cleaning) ? ' [' . trim(preg_replace('/^\S+\s/u', '', $e->weigh_kind['label'])) . ']' : '' }}</td>
                                    <td style="background-color: {{ $bgColor }}; mso-number-format:'\@';">{{ $batchDisplay }}</td>
                                    <td style="background-color: {{ $bgColor }};">{{ $status }}</td>
                                    <td style="background-color: {{ $bgColor }};">{{ $timeStr }}</td>
                                @else
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                @endif
                            @endforeach
                        </tr>
                    @endfor
                @endforeach
            @empty
                <tr>
                    <td colspan="30" class="text-center">Dữ liệu không tồn tại.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

<style>
    /* Professional Sticky Header */
    #production_weekly_table thead th {
        background-color: #ffffff !important;
        z-index: 1050 !important;
        border-bottom: 2px solid #dee2e6 !important;
        color: #003a4f !important;
        box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.1);
        position: sticky;
    }

    #production_weekly_table thead tr:nth-child(1) th {
        top: 0;
    }

    #production_weekly_table thead tr:nth-child(2) th {
        top: 45px;
        /* Adjust based on the exact height of the first row */
    }

    /* ---- Thẻ của từng lịch: bo góc, đổi nền theo trạng thái ---- */
    .event-card {
        margin-bottom: 6px;
        padding: 5px 7px;
        line-height: 1.3;
        border: 1px solid #e3e6e8;
        border-left: 3px solid #ced4da;
        border-radius: 6px;
        background-color: #fbfcfd;
        transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }

    .event-card:last-child {
        margin-bottom: 0;
    }

    /* Lịch đã chạy thực tế */
    .event-card-actual {
        background-color: #f4f8f5;
        border-left-color: #a9c7b2;
    }

    /* Đã Nhận phòng, chưa Trả phòng (trang Thực Thi Sản Xuất) — cùng màu thanh "▶" của Gantt */
    .event-card-running {
        background-color: #fff7e0;
        border-left-color: #d97706;
    }

    /* Đã Trả phòng, chờ xác nhận hoàn thành — cùng màu thanh "⏳ Chờ XN" của Gantt */
    .event-card-released {
        background-color: #f3efff;
        border-left-color: #7c3aed;
    }

    .badge-occ-running {
        background-color: #fde68a;
        color: #78350f;
        font-weight: normal;
    }

    .badge-occ-released {
        background-color: #ddd6fe;
        color: #4c1d95;
        font-weight: normal;
    }

    /* Loại nguyên liệu đang cân — cùng màu nhãn trên Gantt (calendar.css .fc-weigh-kind-*) */
    .weigh-kind {
        color: #ffffff;
        font-weight: 600;
    }

    .weigh-kind-pc,
    .weigh-kind-tht {
        background-color: #1d4ed8;
    }

    .weigh-kind-nang {
        background-color: #7e22ce;
    }

    .weigh-kind-bp {
        background-color: #be185d;
    }

    .weigh-kind-dg {
        background-color: #475569;
    }

    .weigh-kind-in {
        background-color: #6d28d9;
    }

    .text-occ-running {
        color: #b45309;
    }

    .text-occ-released {
        color: #6d28d9;
    }

    .weekly-legend {
        font-size: 12px;
        font-weight: normal;
        color: #003a4f;
    }

    .weekly-legend span {
        margin: 0 6px;
        white-space: nowrap;
    }

    .weekly-legend .legend-box {
        display: inline-block;
        width: 14px;
        height: 12px;
        margin-right: 4px;
        vertical-align: middle;
        border: 1px solid #e3e6e8;
        border-left-width: 3px;
        border-left-style: solid;
        border-radius: 3px;
    }

    #production_weekly_table th,
    #production_weekly_table td {
        border: 1px solid #dee2e6 !important;
    }

    #production_weekly_table td {
        padding: 4px !important;
        vertical-align: top !important;
    }

    .bg-gray-light:hover {
        background-color: #e9ecef !important;
    }

    .toggle-icon {
        transition: transform 0.2s;
    }

    .stage-collapsed .toggle-icon {
        transform: rotate(-90deg);
    }

    @media print {
        @page {
            size: landscape;
            margin: 5mm;
        }

        .card-header mt-4,
        .card-tools,
        #filterForm,
        .btn-primary,
        .btn-secondary,
        .toggle-icon {
            display: none !important;
        }

        .content-wrapper {
            margin: 0 !important;
            padding: 0 !important;
        }

        #production_weekly_table {
            width: 100% !important;
            font-size: 10px !important;
        }

        .stage-header {
            background-color: #d1b400 !important;
            color: #003a4f !important;
            -webkit-print-color-adjust: exact;
        }

        /* Giữ màu nền thẻ lịch khi in */
        .event-card {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            break-inside: avoid;
        }
    }
</style>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script>
    $(document).ready(function() {
        document.body.style.overflowY = "auto";

        // Handle stage collapse/expand
        $('.stage-header').on('click', function(e) {
            var target = $(this).data('target');
            $(target).toggle();
            $(this).toggleClass('stage-collapsed');

            // Update icon
            var icon = $(this).find('.toggle-icon');
            if ($(target).is(':visible')) {
                icon.removeClass('fa-plus-square').addClass('fa-minus-square');
            } else {
                icon.removeClass('fa-minus-square').addClass('fa-plus-square');
            }
        });
    });

    function toggleAllStages() {
        var isHiding = $('.stage-header').first().find('.toggle-icon').hasClass('fa-minus-square');

        $('.stage-header').each(function() {
            var target = $(this).data('target');
            var icon = $(this).find('.toggle-icon');

            if (isHiding) {
                $(target).hide();
                $(this).addClass('stage-collapsed');
                icon.removeClass('fa-minus-square').addClass('fa-plus-square');
            } else {
                $(target).show();
                $(this).removeClass('stage-collapsed');
                icon.removeClass('fa-plus-square').addClass('fa-minus-square');
            }
        });
    }

    $(function() {
        $('#reportedDate').on('change', function() {
            $('#filterForm').submit();
        });
    });


    function exportTableToExcel(tableID, filename = ''){
        var downloadLink;
        var dataType = 'application/vnd.ms-excel';
        var tableSelect = document.getElementById(tableID);
        var tableHTML = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8" /><style>table { border-collapse: collapse; } th, td { border: 1px solid black; white-space: nowrap; }</style></head><body>' + tableSelect.outerHTML + '</body></html>';
        
        filename = filename ? filename + '.xls' : 'KeHoachTuan.xls';
        
        var blob = new Blob(['\ufeff' + tableHTML], {
            type: dataType
        });
        
        if (navigator.msSaveOrOpenBlob) {
            navigator.msSaveOrOpenBlob(blob, filename);
        } else {
            downloadLink = document.createElement("a");
            document.body.appendChild(downloadLink);
            downloadLink.href = URL.createObjectURL(blob);
            downloadLink.download = filename;
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    }
</script>
