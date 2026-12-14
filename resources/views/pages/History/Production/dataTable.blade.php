<style>
    /* Nhãn mốc thời gian: cùng màu / biểu tượng với trang Xác Nhận Hoàn Thành, ở đây chỉ hiển thị */
    .col-time {
        min-width: 330px;
    }

    .tf {
        display: flex;
        align-items: stretch;
        border: 1px solid #dee2e6;
        border-left: 4px solid var(--tf-color);
        border-radius: 4px;
        background: #fff;
        overflow: hidden;
    }

    .tf+.tf {
        margin-top: 5px;
    }

    .tf-label {
        flex: 0 0 140px;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 0 8px;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.2;
        color: var(--tf-color);
        background: var(--tf-bg);
        white-space: nowrap;
        cursor: help;
    }

    .tf-label i {
        width: 16px;
        text-align: center;
    }

    .tf-value {
        flex: 1 1 auto;
        padding: 3px 8px;
        font-size: 17px;
        white-space: nowrap;
    }

    .tf-value.empty {
        color: #adb5bd;
        font-style: italic;
        font-size: 14px;
        align-self: center;
    }

    .tf-receive {
        --tf-color: #0062cc;
        --tf-bg: #e7f1ff;
    }

    .tf-yield {
        --tf-color: #1e7e34;
        --tf-bg: #e6f4ea;
    }

    .tf-end {
        --tf-color: #c94f0a;
        --tf-bg: #fdefe3;
    }

    .tf-clean {
        --tf-color: #117a8b;
        --tf-bg: #e3f4f7;
    }

    .tf-release {
        --tf-color: #5a32a3;
        --tf-bg: #efe9f9;
    }

    .col-yield {
        min-width: 210px;
    }

    /* Tên sản phẩm đủ rộng để không bị bẻ thành nhiều dòng ngắn */
    .col-product {
        min-width: 280px;
    }

    .yield-rows {
        font-size: 14px;
        line-height: 1.5;
        color: #495057;
        white-space: nowrap;
    }

    .yield-total {
        margin-top: 4px;
        padding-top: 3px;
        border-top: 1px dashed #ced4da;
        font-weight: 600;
    }
</style>

<div class="content-wrapper">
    <div class="card">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-12">
                    <ul class="nav nav-tabs" id="historyTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ route('pages.History.production.list') }}"
                                style="font-size: 18px; font-weight: bold;">
                                <i class="fas fa-industry mr-2"></i>Lịch Sử Sản Xuất
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <form id="filterForm" method="GET" action="{{ route('pages.History.production.list') }}"
                class="d-flex flex-wrap gap-0">
                <input type="hidden" name="main_type" value="production">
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
                            <label class="mr-2 mb-0" style="white-space: nowrap">Công đoạn:</label>
                            <select class="form-control" name="stage_code" style="text-align-last: center;"
                                onchange="document.getElementById('filterForm').submit();">
                                <option {{ $stageCode == 1 ? 'selected' : '' }} value=1>Cân NL</option>
                                <option {{ $stageCode == 2 ? 'selected' : '' }} value=2>{{ session('user')['production_code'] == 'PXTN' ? 'Xử lý Bao Bì' : 'Cân NL Khác' }}</option>
                                <option {{ $stageCode == 3 ? 'selected' : '' }} value=3>Pha Chế</option>
                                <option {{ $stageCode == 4 ? 'selected' : '' }} value=4>Trộn Hoàn Tất</option>
                                <option {{ $stageCode == 5 ? 'selected' : '' }} value=5>Định Hình</option>
                                <option {{ $stageCode == 6 ? 'selected' : '' }} value=6>Bao Phim</option>
                                <option {{ $stageCode == 7 ? 'selected' : '' }} value=7>Đóng Gói Sơ Cấp</option>
                                <option {{ $stageCode == 10 ? 'selected' : '' }} value=10>Đóng Gói Thứ Cấp</option>
                            </select>
                        </div>
                    </div>
                </div>
            </form>

            <table id="data_table_hisory" class="table table-bordered table-striped " style="font-size: 20px">
                <thead style="position: sticky; background-color: white; z-index: 1020">
                    <tr>
                        <th>STT</th>
                        <th>Mã Sản Phẩm</th>
                        <th class="col-product">Sản Phẩm</th>
                        <th>Số Lô</th>
                        <th>Cỡ lô</th>
                        <th>Lô Thẩm Định / Thu Hồi</th>
                        <th>Phòng Sản Xuất</th>
                        <th class="col-time">Thời Gian Sản Xuất</th>
                        <th class="col-time">Thời Gian Vệ Sinh</th>
                        <th class="col-yield">Sản Lượng TT {{ $stageCode <= 4 ? '(Kg)' : '(ĐV)' }}</th>
                        <th>Phòng BT</th>
                        <th>Ghi Chú</th>
                        <th>Người Tạo/ Ngày Tạo</th>
                        @if (user_has_permission(session('user')['userId'], 'return_event', 'boolean'))
                            <th>Return</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @php
                        $fmtTime = fn($t) => $t ? \Carbon\Carbon::parse($t)->format('d/m/Y H:i') : null;
                        $fmtShort = fn($t) => \Carbon\Carbon::parse($t)->format('H:i d/m');
                        $fmtQty = fn($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
                        $timeBox = fn($cls, $icon, $label, $tip, $t) =>
                            '<div class="tf ' . $cls . '"><span class="tf-label" title="' . e($tip) . '"><i class="fas ' . $icon . '"></i>' . e($label) . '</span>' .
                            ($fmtTime($t) ? '<span class="tf-value">' . $fmtTime($t) . '</span>' : '<span class="tf-value empty">Chưa ghi nhận</span>') .
                            '</div>';
                    @endphp
                    @foreach ($datas as $data)
                        <tr>
                            <td>{{ $loop->iteration }}
                                @if (session('user')['userGroup'] == 'Admin')
                                    <div> {{ $data->id }} </div>
                                @endif
                            </td>
                            <td>
                                <div> {{ $data->intermediate_code }} </div>
                                <div> {{ $data->finished_product_code }} </div>
                            </td>
                            <td class="col-product">{{ $data->name }}{{ $data->market ? ' - ' . $data->market : '' }}</td>
                            {{-- Số lô: ưu tiên số lô thực tế (actual_batch, tô xanh như trang Xác Nhận Hoàn Thành) --}}
                            <td class="text-center" style="white-space: nowrap; {{ $data->actual_batch ? 'color: blue;' : '' }}">{{ $data->batch }}</td>
                            <td>{{ $data->batch_qty . ' ' . $data->unit_batch_qty }}</td>
                            <td class="text-center align-middle">
                                <x-lot-flags :val="$data->is_val" :ret="$data->excess_pro_return_lot" />
                            </td>
                            <td> {{ $data->room_name . ' - ' . $data->room_code }} </td>
                            <td class="col-time" data-order="{{ $data->actual_start }}">
                                {!! $timeBox('tf-receive', 'fa-door-open', 'Nhận phòng', 'Thời điểm nhận phòng sản xuất', $data->actual_start) !!}
                                {!! $timeBox('tf-yield', 'fa-play-circle', 'BĐCM', 'BĐCM: thời điểm bắt đầu tạo ra sản lượng (lần xác nhận sản lượng đầu tiên)', $data->yield_start) !!}
                                {!! $timeBox('tf-end', 'fa-flag-checkered', 'Kết thúc lô', 'Kết thúc sản xuất (kết lô)', $data->actual_end) !!}
                            </td>

                            <td class="col-time" data-order="{{ $data->actual_start_clearning }}">
                                {!! $timeBox('tf-clean', 'fa-broom', 'BĐVS', 'BĐVS: thời điểm bắt đầu vệ sinh phòng', $data->actual_start_clearning) !!}
                                {!! $timeBox('tf-release', 'fa-sign-out-alt', 'Trả phòng', 'Thời điểm trả phòng (kết thúc vệ sinh)', $data->actual_end_clearning) !!}
                            </td>

                            <td class="col-yield" data-order="{{ (float) str_replace(',', '', $data->sum_actual_yeild) }}">
                                @if ($data->yield_rows->count() > 0)
                                    <div class="yield-rows">
                                        @foreach ($data->yield_rows as $yr)
                                            <div>({{ $loop->iteration }}) {{ $fmtShort($yr->start) }} - {{ $fmtShort($yr->end) }} = <b>{{ $fmtQty($yr->yield) }}</b></div>
                                        @endforeach
                                    </div>
                                    <div class="yield-total">Tổng: {{ $data->sum_actual_yeild }} {{ $stageCode <= 4 ? 'Kg' : 'ĐV' }}</div>
                                @else
                                    {{ $data->sum_actual_yeild }} {{ $stageCode <= 4 ? 'Kg' : 'ĐV' }}
                                @endif
                            </td>
                            <td> {{ $data->quarantine_room_code }} </td>
                            <td> {{ $data->note }} </td>

                            <td>
                                <div> {{ $data->finished_by }} </div>
                                <div>{{ \Carbon\Carbon::parse($data->finished_date)->format('d/m/Y') }} </div>
                            </td>
                            @if (user_has_permission(session('user')['userId'], 'return_event', 'boolean'))
                                <td class="text-center align-middle">
                                    <div style="display: flex; gap: 8px; justify-content: center; align-items: center;">
                                        <button type="button" class="btn btn-return btn-danger"
                                            data-id="{{ $data->id }}" title="Trả về">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                        
                                        <div style="position: relative; display: inline-block;">
                                            <button type="button" class="btn btn-info btn-history"
                                                data-id="{{ $data->id }}" title="Lịch sử thay đổi">
                                                <i class="fas fa-history"></i>
                                            </button>
                                            @if ($data->return_count > 0)
                                                <span class="badge badge-danger"
                                                    style="position: absolute; top: -5px; right: -5px; border-radius: 50%; font-size: 10px; padding: 3px 6px; box-shadow: 0 0 3px rgba(0,0,0,0.5);">
                                                    {{ $data->return_count }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Lịch Sử Trả Về -->
<div class="modal fade" id="returnsHistoryModal" tabindex="-1" role="dialog"
    aria-labelledby="returnsHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="returnsHistoryModalLabel">Lịch Sử Trả Về (Return)</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="returnsHistoryTable">
                        <thead class="bg-light">
                            <tr>
                                <th>STT</th>
                                <th>Người Trả Về</th>
                                <th>Thời Gian Trả Về</th>
                                <th>Sản Lượng (Cũ)</th>
                                <th>TG Sản Xuất (Cũ)</th>
                                <th>TG Vệ Sinh (Cũ)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Dữ liệu được render bằng JS -->
                        </tbody>
                    </table>
                </div>
            </div>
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
            url: "{{ route('pages.History.production.returnStage') }}",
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

    $(document).on('click', '.btn-history', function() {
        const stage_plan_id = $(this).data('id');
        const tbody = $('#returnsHistoryTable tbody');
        tbody.html('<tr><td colspan="6" class="text-center">Đang tải...</td></tr>');
        $('#returnsHistoryModal').modal('show');

        $.ajax({
            url: "/History/production/returns/" + stage_plan_id,
            type: 'GET',
            success: function(res) {
                if (res.success && res.data.length > 0) {
                    tbody.empty();
                    res.data.forEach((item, index) => {
                        let actualProd = item.previous_actual_start ?
                            `${formatDate(item.previous_actual_start)} - ${formatDate(item.previous_actual_end)}` :
                            '-';
                        let actualClean = item.previous_actual_start_clearning ?
                            `${formatDate(item.previous_actual_start_clearning)} - ${formatDate(item.previous_actual_end_clearning)}` :
                            '-';
                        let row = `<tr>
                            <td class="text-center">${index + 1}</td>
                            <td>${item.returned_by || '-'}</td>
                            <td>${formatDate(item.returned_at)}</td>
                            <td class="text-center">${item.previous_yields !== null ? parseFloat(item.previous_yields) : '-'}</td>
                            <td style="font-size: 14px;">${actualProd}</td>
                            <td style="font-size: 14px;">${actualClean}</td>
                        </tr>`;
                        tbody.append(row);
                    });
                } else {
                    tbody.html(
                        '<tr><td colspan="6" class="text-center">Chưa có lịch sử trả về nào.</td></tr>'
                    );
                }
            },
            error: function() {
                tbody.html(
                    '<tr><td colspan="6" class="text-center text-danger">Có lỗi xảy ra khi lấy dữ liệu!</td></tr>'
                );
            }
        });
    });

    function formatDate(dateStr) {
        if (!dateStr) return '';
        let d = new Date(dateStr);
        let day = String(d.getDate()).padStart(2, '0');
        let month = String(d.getMonth() + 1).padStart(2, '0');
        let year = d.getFullYear();
        let hr = String(d.getHours()).padStart(2, '0');
        let min = String(d.getMinutes()).padStart(2, '0');
        return `${day}/${month}/${year} ${hr}:${min}`;
    }
</script>
