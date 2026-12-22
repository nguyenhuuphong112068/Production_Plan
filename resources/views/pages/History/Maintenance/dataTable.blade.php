@include('pages.History._time_style')

@php
    $typeLabel = ['HC' => 'Hiệu Chuẩn', 'TB' => 'Bảo Trì', 'TI' => 'Tiện Ích'][$maintenanceType] ?? 'Bảo Trì';
    $typeShort = ['HC' => 'HC', 'TB' => 'BT', 'TI' => 'TI'][$maintenanceType] ?? 'BT';
@endphp

<div class="content-wrapper">
    <div class="card">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12">
                    <ul class="nav nav-tabs" id="historyTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ route('pages.History.maintenance.list') }}"
                                style="font-size: 18px; font-weight: bold;">
                                <i class="fas fa-tools mr-2"></i>Lịch Sử HC-BT
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <form id="filterForm" method="GET" action="{{ route('pages.History.maintenance.list') }}"
                class="d-flex flex-wrap gap-0">
                <input type="hidden" name="main_type" value="maintenance">
                <div class="row w-100 align-items-center">
                    <!-- Filter From/To -->
                    <div class="col-md-6 d-flex gap-2">
                        @php
                            use Carbon\Carbon;
                            $defaultFrom = Carbon::now()->subMonth(1)->toDateString();
                            $defaultTo = Carbon::now()->addDays(1)->toDateString();
                        @endphp
                        <div class="form-group d-flex align-items-center">
                            <label for="from_date" class="mr-2 mb-0">From:</label>
                            <input type="date" id="from_date" name="from_date"
                                value="{{ request('from_date') ?? $defaultFrom }}" class="form-control" />
                        </div>
                        <div class="form-group d-flex align-items-center">
                            <label for="to_date" class="mr-2 mb-0">To:</label>
                            <input type="date" id="to_date" name="to_date"
                                value="{{ request('to_date') ?? $defaultTo }}" class="form-control" />
                        </div>
                    </div>

                    <!-- Type Selector -->
                    <div class="col-md-6 d-flex justify-content-end">
                        <div class="form-group d-flex align-items-center" style="width: 300px">
                            <label class="mr-2 mb-0" style="white-space: nowrap">Loại:</label>
                            <select class="form-control" name="maintenance_type" style="text-align-last: center;"
                                onchange="document.getElementById('filterForm').submit();">
                                <option {{ $maintenanceType == 'HC' ? 'selected' : '' }} value="HC">Hiệu Chuẩn
                                </option>
                                <option {{ $maintenanceType == 'TB' ? 'selected' : '' }} value="TB">Bảo Trì
                                </option>
                                <option {{ $maintenanceType == 'TI' ? 'selected' : '' }} value="TI">Tiện Ích
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            </form>

            <table id="data_table_hisory" class="table table-bordered table-striped " style="font-size: 20px">
                <thead style="position: sticky; background-color: white; z-index: 1020">
                    <tr>
                        <th>STT</th>
                        <th>Mã TB Lớn</th>
                        <th style="width: 15%;">Tên TB Lớn</th>
                        <th>Mã TB Con</th>
                        <th style="width: 15%;">Tên TB Con</th>
                        <th>Phòng</th>
                        <th class="col-time">Thời Gian {{ $typeLabel }}</th>
                        <th class="col-time">Thời Gian Vệ Sinh</th>
                        <th class="text-center" style="width: 160px;">Người Thực Hiện/ Ngày</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $fmtTime = fn($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y H:i') : null;
                        $timeBox = fn($cls, $icon, $label, $tip, $t) =>
                            '<div class="tf ' . $cls . '"><span class="tf-label" title="' . e($tip) . '"><i class="fas ' . $icon . '"></i>' . e($label) . '</span>' .
                            ($fmtTime($t) ? '<span class="tf-value">' . $fmtTime($t) . '</span>' : '<span class="tf-value empty">Chưa ghi nhận</span>') .
                            '</div>';
                    @endphp
                    @foreach ($datas as $data)
                        @php
                            // Có vệ sinh sau BT: lịch có VS (title_clearning) hoặc đã nhận phòng VS
                            $hasCleaning = trim((string) $data->title_clearning) !== '' || $data->actual_start_clearning;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}
                                @if (user_has_role('Admin'))
                                    <div> {{ $data->id }} </div>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">{{ $data->parent_instrument_code }}</td>
                            <td>{{ $data->parent_instrument_name }}</td>
                            <td style="white-space: nowrap;">{{ $data->instrument_code }}</td>
                            <td>{{ $data->name }}</td>
                            <td> {{ $data->room_name . ' - ' . $data->room_code }} </td>

                            {{-- Giờ Nhận / Trả phòng ghi ở trang Thực Thi Sản Xuất (không lấy từ CAL) --}}
                            <td class="col-time" data-order="{{ $data->actual_start }}">
                                {!! $timeBox('tf-receive', 'fa-door-open', 'Nhận phòng', 'Thời điểm nhận phòng ' . $typeLabel, $data->actual_start) !!}
                                {!! $timeBox('tf-end', 'fa-flag-checkered', 'Trả phòng ' . $typeShort, 'Thời điểm trả phòng kết thúc ' . $typeLabel, $data->actual_end) !!}
                            </td>

                            <td class="col-time" data-order="{{ $data->actual_start_clearning }}">
                                @if ($hasCleaning)
                                    {!! $timeBox('tf-clean', 'fa-broom', 'Nhận phòng VS', 'Thời điểm nhận phòng vệ sinh sau ' . $typeLabel . ($data->title_clearning ? ' (' . $data->title_clearning . ')' : ''), $data->actual_start_clearning) !!}
                                    {!! $timeBox('tf-release', 'fa-sign-out-alt', 'Trả phòng VS', 'Thời điểm trả phòng (kết thúc vệ sinh)', $data->actual_end_clearning) !!}
                                @else
                                    <span class="tf-none">Không vệ sinh sau {{ $typeShort }}</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <div> {{ $data->finished_by }} </div>
                                @if ($data->finished_date)
                                    <div>{{ \Carbon\Carbon::parse($data->finished_date)->format('d/m/Y') }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>

<script>
    $(document).ready(function() {
        document.body.style.overflowY = "auto";
        $('#data_table_hisory').DataTable({
            paging: true,
            lengthChange: true,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            pageLength: 10,
            language: {
                search: "Tìm kiếm:",
                lengthMenu: "Hiển thị _MENU_ dòng",
                info: "Hiển thị _START_ đến _END_ của _TOTAL_ dòng",
                paginate: {
                    previous: "Trước",
                    next: "Sau"
                }
            },
        });
    });

    $(document).on('click', '.btn-return', function() {
        const button = $(this);
        const stage_plan_id = button.data('id');
        $.ajax({
            url: "{{ route('pages.History.maintenance.returnStage') }}",
            type: 'POST',
            data: {
                stage_plan_id: stage_plan_id,
                _token: "{{ csrf_token() }}"
            },
            success: function(res) {
                if (res.success) {
                    Swal.fire({
                        icon: "success",
                        title: res.message || "Thành công",
                        timer: 2000,
                        showConfirmButton: false
                    });
                    button.closest('tr').fadeOut(400, function() {
                        $(this).remove();
                    });
                }
            }
        });
    });

    const form = document.getElementById('filterForm');
    const fromInput = document.getElementById('from_date');
    const toInput = document.getElementById('to_date');
    [fromInput, toInput].forEach(input => {
        input.addEventListener('input', function() {
            form.submit();
        });
    });
</script>
