<!-- Modal -->
<div class="modal fade" id="create_modal" tabindex="-1" role="dialog" aria-labelledby="productNameModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">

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

                    {{-- NAME --}}
                    <div class="form-group">
                        <label for="name">Tên Sản Phẩm</label>
                        <select class="form-control" name="product_name_id">
                            <option value=""> --- Chọn Sản Phẩm --- </option>
                            @foreach ($productNames as $productName)
                                <option value="{{ $productName->id }}"
                                    {{ old('product_name_id') == $productName->id ? 'selected' : '' }}>
                                    {{ $productName->name }}
                                </option>
                            @endforeach
                        </select>
                        @error(' product_name_id', 'createErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Mã TBP và Dạng Bào Chế --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="intermediate_code">Mã Bán Thành Phẩm</label>
                                <input type="text" class="form-control" name="intermediate_code"
                                    value="{{ old('intermediate_code') }}">
                                @error('intermediate_code', 'createErrors')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="unit">Dạng Bào Chế</label>
                                <select class="form-control" name="dosage_id">
                                    <option value=""> --- Chọn Dạng Bào Chế --- </option>
                                    @foreach ($dosages as $dosage)
                                        <option value="{{ $dosage->id }}"
                                            {{ old('dosage_id') == $dosage->id ? 'selected' : '' }}>
                                            {{ $dosage->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('dosage_id', 'createErrors')
                                    <div class="alert alert-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>


                    {{-- Dược Sĩ Phụ Trách --}}
                    @include('pages.category.pharmacist_select', ['selected' => old('pharmacist_id')])

                    {{-- Cở lô --}}
                    <div class="row">
                        <div class="col-md-6">

                            <div class="form-group">
                                <div class="row">
                                    <div class="col-md-8">
                                        <label for="batch_size">Cỡ Lô Theo Khối Lượng</label>
                                        <input type="number" min = "0" step="0.001" class="form-control"
                                            name="batch_size" value="{{ old('batch_size') }}">
                                        @error('batch_size', 'createErrors')
                                            <div class="alert alert-danger">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-4">
                                        <label for="unit_batch_size">Đơn Vị</label>
                                        {{-- <input type="text" class="form-control" name="unit_batch_size" value="Kg" readonly> --}}
                                        <select class="form-control" name="unit_batch_size">
                                            <option value="Kg"
                                                {{ old('unit_batch_size') == 'Kg' ? 'selected' : '' }}>Kg</option>
                                            <option value="Lít"
                                                {{ old('unit_batch_size') == 'Lít' ? 'selected' : '' }}>Lít</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-md-8">
                                        <label for="batch_qty">Cỡ Lô Theo Đơn Vị Liều </label>
                                        <input type="number" min = "0" class="form-control" name="batch_qty"
                                            value="{{ old('batch_qty') }}">
                                        @error('batch_qty', 'createErrors')
                                            <div class="alert alert-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="unit_batch_qty">Đơn Vị</label>
                                        <select class="form-control" name="unit_batch_qty">
                                            <option value=""> - Chọn ĐV - </option>
                                            @foreach ($units as $unit)
                                                <option value="{{ $unit->code }}"
                                                    {{ old('unit_batch_qty') == $unit->code ? 'selected' : '' }}>
                                                    {{ $unit->code }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('unit_batch_qty', 'createErrors')
                                            <div class="alert alert-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @include('pages.category.intermediate._stage_fields', ['p' => '', 'isCreate' => true])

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
