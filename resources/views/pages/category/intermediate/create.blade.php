<!-- Modal -->
<div class="modal fade" id="create_modal" tabindex="-1" role="dialog" aria-labelledby="productNameModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl btp-modal" role="document">

        <form action="{{ route('pages.category.intermediate.store') }}" method="POST">
            @csrf

            <div class="modal-content">
                <div class="modal-header">
                    <a href="{{ route('pages.general.home') }}">
                        <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8; max-width:45px;">
                    </a>

                    <h4 class="modal-title w-100 text-center" id="productNameModalLabel" style="color: #CDC717">
                        {{ 'Tạo Mới Danh Mục Bán Thành Phẩm' }}
                    </h4>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="btp-section">
                        <div class="btp-section-title"><i class="fas fa-info-circle mr-1"></i>Thông tin chung</div>
                        @include('pages.category.intermediate._info_fields', ['isCreate' => true])
                    </div>

                    <div class="btp-section mb-0">
                        @include('pages.category.intermediate._stage_fields', ['p' => '', 'isCreate' => true])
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


{{-- Tự động mở modal nếu có lỗi --}}
@if ($errors->createErrors->any())
    <script>
        $(document).ready(function() {
            $('#create_modal').modal('show');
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
        $('#createModal').on('shown.bs.modal', function() {
            $("input[data-bootstrap-switch]").each(function() {
                $(this).bootstrapSwitch('state', $(this).prop('checked'));
            });
        });


        // Xử lý check
        // Biệt trữ từng công đoạn và biệt trữ tổng (PC -> ĐGSC) là độc lập: được phép nhập cả hai.
        function updateInputs() {
            // Từng công đoạn: chỉ mở/khoá theo đúng checkbox của chính công đoạn đó
            for (let i = 1; i <= 5; i++) {
                const cb = $("#checkbox" + i);
                const row = cb.closest(".form-group.row");
                const input = row.find(".step-input");

                if (cb.is(":checked")) {
                    input.prop("readonly", false);
                    row.find(".step-ratio").show();
                } else {
                    input.val(0).prop("readonly", true);
                    row.find(".step-ratio").hide();
                }
            }

            // Cốm sửa hạt khô đi kèm Pha Chế (checkbox2); để trống = không có biệt trữ
            const dryInput = $("#create_modal .dry-granule-input");
            if ($("#create_modal #checkbox2").is(":checked")) {
                dryInput.prop("readonly", false);
            } else {
                dryInput.val("").prop("readonly", true);
            }

            // Biệt trữ tổng: chỉ phụ thuộc checkbox6, không khoá các công đoạn khác
            const totalRow = $("#checkbox6").closest(".form-group.row");
            if ($("#checkbox6").is(":checked")) {
                totalRow.find(".step-input").prop("readonly", false);
            } else {
                totalRow.find(".step-input").val(0).prop("readonly", true);
            }
        }

        // Lắng nghe thay đổi của tất cả checkbox
        $(".step-checkbox, #checkbox6").on("change", function() {
            updateInputs();
        });

        // Chạy khi load trang
        updateInputs();




    });
</script>
