<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">

<!-- Modal -->
<div class="modal fade" id="update_modal" tabindex="-1" role="dialog" aria-labelledby="productNameModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl btp-modal" role="document">

        <form action="{{ route('pages.category.intermediate.update') }}" method="POST">
            @csrf

            <div class="modal-content">
                <div class="modal-header">
                    <a href="{{ route('pages.general.home') }}">
                        <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8; max-width:45px;">
                    </a>

                    <h4 class="modal-title w-100 text-center" id="productNameModalLabel" style="color: #CDC717">
                        Cập Nhật Danh Mục Bán Thành Phẩm
                    </h4>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="id" value="{{ old('id') }}">

                    <div class="btp-section">
                        <div class="btp-section-title"><i class="fas fa-info-circle mr-1"></i>Thông tin chung</div>
                        @include('pages.category.intermediate._info_fields', ['isCreate' => false])
                    </div>

                    <div class="btp-section">
                        @include('pages.category.intermediate._stage_fields', ['p' => 'update_', 'isCreate' => false])
                    </div>

                    {{-- Lý do thay đổi: bắt buộc, lưu kèm phiên bản mới để xem trong Lịch Sử --}}
                    <div class="btp-section mb-0">
                        <label class="btp-section-title d-block" for="update_change_reason">
                            <i class="fas fa-pen mr-1"></i>Lý Do Thay Đổi <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="update_change_reason" name="change_reason" rows="2"
                            maxlength="500" required placeholder="Nhập lý do điều chỉnh danh mục...">{{ old('change_reason') }}</textarea>
                        @error('change_reason', 'updateErrors')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">
                        Lưu
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Scripts -->
<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>

{{-- Tự động mở modal nếu có lỗi --}}
@if ($errors->updateErrors->any())
    <script>
        $(document).ready(function() {
            $('#update_modal').modal('show');
        });
    </script>
@endif

{{-- Gán mã chỉ tiêu tương ứng với chọn lựa --}}
<script>
    $(document).ready(function() {
        $("input[data-bootstrap-switch]").bootstrapSwitch({
            onText: 'Ngày',
            offText: 'Giờ',
            onColor: 'success',
            offColor: 'danger'
        });
        // Khi trang load
        $("input[data-bootstrap-switch]").each(function() {
            $(this).bootstrapSwitch('state', $(this).prop('checked'));
        });

        // Nếu muốn khi modal mở mới khởi tạo
        $('#update_modal').on('shown.bs.modal', function() {
            $("input[data-bootstrap-switch]").each(function() {
                $(this).bootstrapSwitch('state', $(this).prop('checked'));
            });
        });


        // Xử lý check
        // Mỗi dòng (kể cả dòng biệt trữ tổng PC -> ĐGSC) tự quản ô nhập của chính nó,
        // nên biệt trữ từng công đoạn và biệt trữ tổng hoàn toàn độc lập: nhập được cả hai.
        // Chỉ thao tác trong phạm vi #update_modal để không đụng các modal khác dùng trùng id.
        const $updateModal = $('#update_modal');

        function updateInputs() {
            $updateModal.find('.step-checkbox').each(function() {
                const cb = $(this);
                const row = cb.closest('.form-group.row');
                const input = row.find('.step-input');

                if (cb.is(':checked')) {
                    input.prop('readonly', false);
                    row.find('.step-ratio').show();
                } else {
                    input.val(0).prop('readonly', true);
                    row.find('.step-ratio').hide();
                }
            });

            // Cốm sửa hạt khô đi kèm Pha Chế; để trống = không có biệt trữ
            const dryInput = $updateModal.find('.dry-granule-input');
            if ($updateModal.find('#update_checkbox2').is(':checked')) {
                dryInput.prop('readonly', false);
            } else {
                dryInput.val('').prop('readonly', true);
            }
        }

        // Lắng nghe thay đổi của các checkbox trong chính modal này
        $updateModal.on('change', '.step-checkbox', updateInputs);

        // Nút sửa nạp dữ liệu trước khi modal hiện -> đồng bộ lại trạng thái ô nhập sau đó
        $updateModal.on('shown.bs.modal', updateInputs);

        // Chạy khi load trang
        updateInputs();


    });
</script>
