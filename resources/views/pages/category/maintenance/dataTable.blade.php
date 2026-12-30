<style>
    .history-modal-dialog {
        max-width: 90% !important;
        width: 90% !important;
        margin: 1.75rem auto;
    }

    #historyModal .modal-content {
        background-color: #ffffff;
        border-radius: 10px;
        overflow: hidden;
    }

    #historyModal .modal-header {
        background-color: #ffffff;
        border-bottom: 2px solid #CDC717;
        padding: 14px 20px;
    }

    #historyModal .modal-title {
        color: #003A4F;
        font-size: 22px;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    #historyModal .modal-body {
        padding: 0;
        max-height: 75vh;
        overflow-y: auto;
        overflow-x: auto;
        background: #ffffff;
    }

    #historyModal .modal-footer {
        background-color: #f8f9fa;
        border-top: 1px solid #dee2e6;
    }

    #data_table_history {
        font-size: 14px;
        margin-bottom: 0;
    }

    #data_table_history thead th {
        background-color: #f4f6f9 !important;
        color: #003A4F !important;
        font-weight: 700;
        white-space: nowrap;
        padding: 10px;
        position: sticky;
        top: 0;
        z-index: 10;
        text-align: center;
        border-bottom: 2px solid #dee2e6;
    }

    #data_table_history tbody td {
        padding: 8px 10px;
        vertical-align: middle;
        text-align: center;
    }
</style>
<style>
    .step-checkbox {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: #007bff;
    }

    .step-checkbox:checked {
        box-shadow: 0 0 5px #007bff;
    }

    .time {
        width: 100%;
        border: none;
        outline: none;
        background: transparent;
        text-align: center;
        height: 100%;
        padding: 2px 4px;
        box-sizing: border-box;
    }

    .time:focus {
        border: 1px solid #007bff;
        border-radius: 2px;
        background-color: #fff;
    }

    td input.time {
        display: block;
        margin: auto;
    }

    /* Select2 customization */
    .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da;
        border-radius: .25rem;
        min-height: 38px;
    }

    .select2-container {
        width: 100% !important;
    }

    /* Premium Select2 Styling for AdminLTE */
    .select2-container--bootstrap4 .select2-selection--multiple {
        border: 1px solid #ced4da !important;
        border-radius: 4px !important;
        padding: 1px 5px !important;
        background-color: #fdfdfd !important;
        height: auto !important;
        min-height: 38px !important;
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
    }

    .select2-container--bootstrap4.select2-container--focus .select2-selection--multiple {
        border-color: #80bdff !important;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, .25) !important;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice {
        background-color: #e9ecef !important;
        border: 1px solid #dee2e6 !important;
        color: #495057 !important;
        border-radius: 3px !important;
        padding: 0 8px !important;
        margin-top: 2px !important;
        margin-bottom: 2px !important;
        font-size: 0.85rem !important;
        font-weight: 500 !important;
        transition: all 0.2s ease;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice:hover {
        background-color: #dee2e6 !important;
        color: #212529 !important;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove {
        color: #dc3545 !important;
        margin-right: 5px !important;
        font-weight: bold !important;
    }

    .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #bd2130 !important;
    }

    .select2-container .select2-search--inline .select2-search__field {
        margin-top: 0 !important;
        height: 26px !important;
    }

    /* Constrain Room selection column width */
    .room-select-cell {
        min-width: 200px !important;
        max-width: 450px !important;
        width: 350px !important;
    }

    .select-room-wrapper .select2-container {
        width: 100% !important;
        max-width: 100% !important;
    }

    .select2-selection--multiple {
        max-height: 150px;
        overflow-y: auto !important;
    }
</style>
<link href="{{ asset('assets/vendor/select2/select2.min.css') }}" rel="stylesheet" />
<link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2-bootstrap4.min.css') }}">

<div class="content-wrapper">
    <!-- Main content -->
    <div class="card">

        <div class="card-header mt-4"></div>

        <!-- /.card-Body -->
        <div class="card-body">

            @php
                $auth_update = user_has_permission(
                    session('user')['userId'],
                    'category_maintenance_update',
                    'disabled',
                );

            @endphp

            @if ($calFailed)
                <div class="alert alert-warning py-2 small" id="cal_failed_notice">
                    <i class="fas fa-plug"></i> Không đọc được <b>{{ implode(', ', $calFailed) }}</b>: đang hiện danh sách
                    đã lưu trên PMS, có thể thiếu thiết bị mới; cột <b>Vị Trí Lắp Đặt</b> để trống. Vui lòng tải lại sau
                    hoặc báo IT kiểm tra kết nối.
                </div>
            @endif

            <table id="data_table_instrument" class="table table-bordered table-striped">

                <thead style = "position: sticky; top: 60px; background-color: white; z-index: 1020">
                    <tr>
                        <th>STT</th>
                        <th>Mã Thiết Bị Lớn</th>
                        <th style="width: 15%;">Tên Thiết Bị Lớn</th>
                        <th>Mã Thiết Bị Con</th>
                        <th style="width: 15%;">Tên Thiết Bị Con</th>
                        <th>Tần Suất BT-HC</th>
                        <th>Vị Trí Lắp Đặt</th>
                        <th style="width: 10%;">Phân Xưởng</th>
                        <th class="room-select-cell">Phòng SX Liên Quan</th>
                        <th style="display: none;">Room Search Hidden</th>
                        <th>Thời gian Thực Hiện</th>
                        <th>Người Tạo/Ngày Tạo</th>
                        <th>Vô Hiệu</th>
                        <th>Lịch Sử</th>
                    </tr>
                </thead>
                <tbody></tbody>

            </table>

        </div>
    </div>
</div>

<div class="modal fade" id="historyModal" tabindex="-1" role="dialog" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog history-modal-dialog" role="document" style="max-width: 90% !important; width: 90% !important;">
        <div class="modal-content">
            <div class="modal-header">
                <a href="{{ route('pages.general.home') }}" class="mr-3">
                    <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.85; max-width: 42px;">
                </a>

                <h5 class="modal-title w-100 text-center" id="historyModalLabel">
                    Lịch Sử Thay Đổi: Cài Đặt Bảo Trì
                </h5>

                <button type="button" class="close ml-auto" data-dismiss="modal" aria-label="Đóng">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table id="data_table_history" class="table table-bordered table-striped w-100">
                    <thead id="data_table_history_head">
                        <tr>
                            <th class="text-center align-middle">Ngày Sửa</th>
                            <th class="text-center align-middle">Người Sửa</th>
                            <th class="text-center align-middle">Mã TB Lớn</th>
                            <th class="text-center align-middle">Tên TB Lớn</th>
                            <th class="text-center align-middle">Mã TB Con</th>
                            <th class="text-center align-middle">Tên TB Con</th>
                            <th class="text-center align-middle">Tần Suất BT-HC</th>
                            <th class="text-center align-middle">Vị Trí Lắp Đặt</th>
                            <th class="text-center align-middle">Phân Xưởng</th>
                            <th class="text-center align-middle">Phòng SX Liên Quan</th>
                            <th class="text-center align-middle">Thời Gian TH</th>
                        </tr>
                    </thead>
                    <tbody id="data_table_history_body">
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/vendor/select2/select2.min.js') }}"></script>

@if (session('success'))
    <script>
        Swal.fire({
            title: 'Thành công!',
            text: '{{ session('success') }}',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
    </script>
@endif

<script>
    $(document).ready(function() {
        document.body.style.overflowY = "auto";

        var globalDisabled = '{{ $auth_update }}' === 'disabled';
        var userDept = '{{ session('user')['department'] }}';
        var userGroup = @json(user_has_role('Admin') ? 'Admin' : (session('user')['userGroup'] ?? '')); // nhiều role: có Admin là Admin

        function getDisabledAttr(row) {
            if (globalDisabled) return 'disabled';

            var block = row.internal_block || '';
            if (block.startsWith('HC-')) {
                return (userDept === 'QA' || userGroup === 'Admin') ? '' : 'disabled';
            }
            if (block.startsWith('BT-') || block.startsWith('TI-')) {
                return (userDept === 'EN' || userGroup === 'Admin') ? '' : 'disabled';
            }
            return '';
        }

        // Danh sách phòng cho select option - Cache as array for performance
        var roomsData = @json(
            $rooms->map(function ($r) {
                return ['id' => (int)$r->id, 'text' => $r->code . ' - ' . $r->name, 'dept' => $r->deparment_code];
            }));
            
        // 🔹 Thêm tuỳ chọn Toàn Phân xưởng (PX)
        roomsData.unshift({ id: 0, text: '--- TẤT CẢ PHÒNG TRONG PHÂN XƯỞNG (PX) ---' });

        // Danh sách phân xưởng theo Block
        var deptOptionsMap = {
            'B1': ['PXV1', 'PXTN'],
            'B2': ['PXV2', 'PXVH', 'PXDN']
        };

        function getDepartmentOptions(block, selectedValue) {
            var options = '<option value="">-- Chọn PX --</option>';
            // Hỗ trợ cả block cũ (B1, B2) và block mới (HC-B1, BT-B1...)
            var blockSuffix = block.includes('-') ? block.split('-')[1] : block;
            var depts = deptOptionsMap[blockSuffix] || ['PXV1', 'PXV2', 'PXVH', 'PXDN', 'PXTN'];

            depts.forEach(function(dept) {
                var selected = (dept === selectedValue) ? ' selected' : '';
                options += '<option value="' + dept + '"' + selected + '>' + dept + '</option>';
            });
            return options;
        }

        // Hàm tạo options cho Phòng dựa trên Phân xưởng
        function generateRoomOptions(dept, selectedIds) {
            if (!dept) return ''; // Nếu chưa chọn PX, không trả về option nào
            
            // Lọc các phòng thuộc PX được chọn (hoặc option "Tất cả phòng" id=0)
            var filteredRooms = roomsData.filter(function(room) {
                return room.id === 0 || room.dept === dept;
            });

            return filteredRooms.map(function(room) {
                var isSelected = (selectedIds && selectedIds.indexOf(parseInt(room.id)) !== -1) ? 'selected' : '';
                var style = room.id === 0 ? 'font-weight: bold; color: blue;' : '';
                return '<option value="' + room.id + '" ' + isSelected + ' style="'+style+'">' + room.text + '</option>';
            }).join('');
        }

        // Dữ liệu JSON từ server
        var tableData = @json($datas);

        var table = $('#data_table_instrument').DataTable({
            data: tableData,
            deferRender: true,
            paging: true,
            lengthChange: true,
            searching: true,
            ordering: true,
            info: true,
            autoWidth: false,
            pageLength: 25,
            lengthMenu: [
                [10, 25, 50, 100, 500],
                [10, 25, 50, 100, 500]
            ],
            language: {
                search: "Tìm kiếm:",
                lengthMenu: "Hiển thị _MENU_ dòng",
                info: "Hiển thị _START_ đến _END_ của _TOTAL_ dòng",
                paginate: {
                    previous: "Trước",
                    next: "Sau"
                }
            },
            columns: [{
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return '<div>' + (meta.row + 1) +
                            '</div><small class="text-secondary">' + (data || '') + '</small>';
                    }
                },

                {
                    data: 'parent_code',
                    defaultContent: ''
                },
                {
                    data: 'Eqp_name',
                    defaultContent: ''
                },
                {
                    data: 'code',
                    render: function(data, type, row) {
                        return '<span class="text-success">' + (data || '') + '</span>';
                    }
                },
                {
                    data: 'Inst_Name',
                    defaultContent: ''
                },
                {
                    data: 'sch_type',
                    defaultContent: ''
                },
                {
                    data: 'room_code',
                    defaultContent: ''
                },
                {
                    data: 'deparment_code',
                    render: function(data, type, row) {
                        if (type === 'display') {
                            var rowDisabled = getDisabledAttr(row);
                            var opts = getDepartmentOptions(row.block, data);
                            return '<select ' + rowDisabled +
                                ' class="form-control select-department" name="deparment_code" data-id="' +
                                row.id + '">' + opts + '</select>';
                        }
                        return data || '';
                    }
                },
                {
                    data: 'room_ids',
                    className: 'room-select-cell',
                    searchable: false,
                    render: function(data, type, row) {
                        var rawIds = data;
                        if (typeof rawIds === 'string' && rawIds.startsWith('[')) {
                            try {
                                rawIds = JSON.parse(rawIds);
                            } catch (e) {
                                rawIds = [];
                            }
                        }
                        var selectedIds = (Array.isArray(rawIds) ? rawIds : (rawIds ? [rawIds] :
                            [])).map(id => parseInt(id));

                        var options = generateRoomOptions(row.deparment_code, selectedIds);

                        var rowDisabled = getDisabledAttr(row);
                        return '<div class="select-room-wrapper"><select ' + rowDisabled +
                            ' class="form-control select-room" multiple="multiple" data-id="' +
                            row.id + '">' + options + '</select></div>';
                    }
                },
                {
                    data: null, // Sử dụng null để không bị trùng lặp với data của cột khác
                    visible: false,
                    searchable: true,
                    render: function(data, type, row) {
                        var rawIds = row.room_ids; // Lấy room_ids từ object row
                        if (typeof rawIds === 'string' && rawIds.startsWith('[')) {
                            try {
                                rawIds = JSON.parse(rawIds);
                            } catch (e) {
                                rawIds = [];
                            }
                        }
                        var selectedIds = (Array.isArray(rawIds) ? rawIds : (rawIds ? [rawIds] :
                            [])).map(id => parseInt(id));

                        return roomsData.filter(function(room) {
                            return selectedIds.indexOf(parseInt(room.id)) !== -1;
                        }).map(function(room) {
                            return room.id === 0 ? 'PX' : room.text;
                        }).join(' ');
                    }
                },

                {
                    data: 'quota',
                    render: function(data, type, row) {
                        var rowDisabled = getDisabledAttr(row);
                        return '<input type="text" class="time" name="quota" value="' + (data ||
                            '') + '" data-id="' + row.id + '" ' + rowDisabled + '>';
                    }
                },

                {
                    data: null,
                    render: function(data, type, row) {
                        var date = '';
                        if (row.created_at) {
                            try {
                                var d = new Date(row.created_at);
                                date = ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d
                                    .getMonth() + 1)).slice(-2) + '/' + d.getFullYear();
                            } catch (e) {
                                date = row.created_at;
                            }
                        }
                        return '<div>' + (row.created_by || '') + '</div><div>' + date +
                            '</div>';
                    }
                },
                {
                    data: null,
                    className: 'text-center align-middle',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        var rowDisabled = getDisabledAttr(row);
                        return '<button ' + rowDisabled +
                            ' type="button" class="btn btn-danger btn-sm btn-deActive" data-id="' +
                            row.id + '" data-name="' + (row.Inst_Name || '') + '">' +
                            '<i class="fas fa-trash"></i></button>';
                    }
                },

                {
                    data: null,
                    className: 'text-center align-middle',
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row) {
                        var badge = '';
                        if (row.history_count && row.history_count > 0) {
                            badge = '<span class="badge badge-danger" style="position: absolute; top: -5px; right: -5px; font-size: 10px; border-radius: 50%; padding: 3px 6px; box-shadow: 0 0 3px rgba(0,0,0,0.3);">' + row.history_count + '</span>';
                        }
                        return '<div style="position: relative; display: inline-block;"><button type="button" class="btn btn-info btn-sm btn-history" data-id="' + row.id + '"><i class="fas fa-history"></i></button>' + badge + '</div>';
                    }
                }

            ],
            infoCallback: function(settings, start, end, max, total, pre) {
                return pre + ' (Tổng: ' + total + ' thiết bị)';
            },
            drawCallback: function() {
                var selects = $('.select-room:not(.select2-hidden-accessible)');
                if (selects.length === 0) return;

                // Nếu số lượng ít, init luôn
                if (selects.length <= 50) {
                    selects.select2({
                        placeholder: "-- Chọn phòng --",
                        allowClear: true,
                        theme: 'bootstrap4'
                    });
                } else {
                    // Nếu quá nhiều (vd: 500 dòng), init từng đợt để tránh treo UI
                    var index = 0;
                    var chunkSize = 30;

                    function initNextChunk() {
                        var chunk = selects.slice(index, index + chunkSize);
                        if (chunk.length > 0) {
                            chunk.select2({
                                placeholder: "-- Chọn phòng --",
                                allowClear: true,
                                theme: 'bootstrap4'
                            });
                            index += chunkSize;
                            setTimeout(initNextChunk, 10); // Nghỉ 10ms để browser kịp vẽ
                        }
                    }
                    initNextChunk();
                }
            }
        });

        // AJAX Vô hiệu hóa
        $(document).on('click', '.btn-deActive', function() {
            let btn = $(this);
            let id = btn.data('id');
            let name = btn.data('name');

            Swal.fire({
                title: 'Vô hiệu hóa thiết bị?',
                text: 'Thiết bị: ' + name,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('pages.category.maintenance.deActive') }}",
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id: id
                        },
                        success: function(res) {
                            if (res.success) {
                                table.row(btn.closest('tr')).remove().draw(false);
                                Swal.mixin({
                                    toast: true,
                                    position: 'top-end',
                                    showConfirmButton: false,
                                    timer: 2000
                                }).fire({
                                    icon: 'success',
                                    title: 'Đã vô hiệu hóa thành công'
                                });
                            }
                        }
                    });
                }
            });
        });

        // AJAX Cập nhật Thời gian
        $(document).on('focus', '.time', function() {
            $(this).data('old-value', $(this).val());
        });

        $(document).on('blur', '.time', function() {
            let id = $(this).data('id');
            let name = $(this).attr('name');
            let time = $(this).val();
            let oldValue = $(this).data('old-value');
            if (time === oldValue) return;

            if (name != "note") {
                const pattern = /^\d{1,2}:[0-5]\d$/;
                if (time && !pattern.test(time)) {
                    Swal.fire({
                        title: 'Lỗi định dạng!',
                        text: 'Thời gian phải có dạng hh:mm (ví dụ 01:30, giờ từ 0-99, phút từ 0-59)',
                        icon: 'error',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    $(this).focus();
                    $(this).css('border', '1px solid red');
                    return;
                } else {
                    $(this).css('border', '');
                }
            }

            $.ajax({
                url: "{{ route('pages.category.maintenance.updateTime') }}",
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    name: name,
                    time: time
                },
                success: function(res) {
                    if (res.success) {
                        Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).fire({
                            icon: 'success',
                            title: 'Cập nhật thời gian thành công'
                        });
                    }
                }
            });
        });

        // AJAX Cập nhật HVAC
        $(document).on('change', '.step-checkbox', function() {
            let id = $(this).data('id');
            let checked = $(this).is(':checked');

            $.ajax({
                url: "{{ route('pages.category.maintenance.is_HVAC') }}",
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    checked: checked
                },
                success: function(res) {
                    if (res.success) {
                        Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).fire({
                            icon: 'success',
                            title: 'Cập nhật HVAC thành công'
                        });
                    }
                }
            });
        });

        $(document).on('change', '.select-room', function() {
            let select = $(this);
            let id = select.data('id');
            let room_ids = select.val(); // Đây sẽ là mảng các ID được chọn

            $.ajax({
                url: "{{ route('pages.category.maintenance.updateRoom') }}",
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    room_ids: room_ids
                },
                success: function(res) {
                    if (res.success) {
                        // Cập nhật dữ liệu trong DataTable để search được ngay lập tức
                        var row = table.row(select.closest('tr'));
                        var rowData = row.data();
                        rowData.room_ids = room_ids;
                        row.data(rowData).invalidate().draw(false);

                        Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).fire({
                            icon: 'success',
                            title: 'Cập nhật phòng thực hiện thành công'
                        });
                    }
                }
            });
        });

        $(document).on('change', '.select-department', function() {
            let select = $(this);
            let id = select.data('id');
            let department_code = select.val();
            
            // Tìm ô chọn phòng tương ứng trong cùng một dòng
            let row = select.closest('tr');
            let roomSelect = row.find('.select-room');

            // Cập nhật lại options cho phòng dựa trên PX mới (selectedIds = [] vì PX đổi thì phòng cũ ko còn giá trị)
            let newOptions = generateRoomOptions(department_code, []);
            roomSelect.html(newOptions);
            
            // Xoá trắng giá trị đã chọn cũ và trigger change để lưu vào DB (thông qua ajax .select-room)
            roomSelect.val([]).trigger('change');
            
            if (!department_code) return;

            $.ajax({
                url: "{{ route('pages.category.maintenance.updateDepartment') }}",
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    deparment_code: department_code
                },
                success: function(res) {
                    if (res.success) {
                        // Cập nhật dữ liệu trong DataTable để search được ngay
                        var dtRow = table.row(row);
                        var rowData = dtRow.data();
                        rowData.deparment_code = department_code;
                        rowData.room_ids = []; // Reset room_ids trong data object luôn
                        dtRow.data(rowData).invalidate().draw(false);

                        Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).fire({
                            icon: 'success',
                            title: 'Cập nhật phân xưởng thành công'
                        });
                    }
                }
            });
        });

    });
</script>


<script>
    $(document).ready(function() {
        $(document).on('click', '.btn-history', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('pages.category.maintenance.history') }}",
                type: "GET",
                data: { id: id },
                success: function(res) {
                    var tbody = $('#data_table_history_body');
                    tbody.empty();
                    var current = res.current;
                    if (current) {
                        var modifier = current.created_by || current.prepareBy || current.prepared_by || '';
                        var html = '<tr style="background-color: #e8f4f8; font-weight: bold;">';
                        html += '<td class="text-center align-middle">Hiện Hành</td>';
                        html += '<td class="text-center align-middle">' + modifier + '</td>';
                        html += '<td class="text-center align-middle">' + (current.parent_eqp_id || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.Eqp_name || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.inst_id || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.inst_name || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.Inst_sch_type || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.block || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.deparment_code || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.room_names || '') + '</td>';
                        html += '<td class="text-center align-middle">' + (current.exe_time || '') + '</td>';
                        html += '</tr>';
                        tbody.append(html);
                    }

                    if(res.history.length === 0) {
                        tbody.append('<tr><td colspan="100%" class="text-center align-middle">Chưa có lịch sử thay đổi</td></tr>');
                    } else {
                        res.history.forEach(function(item) {
                            var modifier = item.created_by || item.prepareBy || item.prepared_by || '';
                            var html = '<tr>';
                            html += '<td class="text-center align-middle">' + (item.updated_at ? item.updated_at : item.created_at) + '</td>';
                            html += '<td class="text-center align-middle">' + modifier + '</td>';
                            html += '<td class="text-center align-middle">' + (item.parent_eqp_id || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.Eqp_name || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.inst_id || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.inst_name || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.Inst_sch_type || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.block || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.deparment_code || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.room_names || '') + '</td>';
                            html += '<td class="text-center align-middle">' + (item.exe_time || '') + '</td>';
                            html += '</tr>';
                            tbody.append(html);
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
