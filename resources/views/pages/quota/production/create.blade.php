<style>
    .custom-modal-size {
        max-width: 60% !important;
        width: 60% !important;
    }
</style>

<!-- Modal -->
<div class="modal fade" id="create_modal" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true">
    <div class="modal-dialog custom-modal-size" role="document">

        <form id="createQuotaForm" action="{{ route('pages.quota.production.store') }}" method="POST">
            @csrf

            <div class="modal-content">
                <div class="modal-header">


                    <a href="{{ route('pages.general.home') }}">
                        <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8 ; max-width:45px;">
                    </a>

                    <h4 class="modal-title w-100 text-center" id="pModalLabel" style="color: #CDC717">
                        {{ 'Tao Mới Định Mức Sản Xuất' }}
                    </h4>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="stage_code" id="stage_code" value="{{ old('stage_code') }}">
                    <input type="hidden" name="quotaView" id="stage_code" value="1">
                    {{-- Cân NL nhiều lần: định mức của lần cân thứ mấy --}}
                    <input type="hidden" name="weigh_index" id="weigh_index" value="{{ old('weigh_index', 1) }}">
                    {{-- San Phẩm --}}
                    <div class="row">
                        <div class="col-md-9">
                            <div class="form-group">
                                <label>Tên Sản Phẩm</label>
                                <input type="text" class="form-control" name="product_name" readonly
                                    value="{{ old('product_name') }}" />
                                @error('product_name', 'create_Errors')
                                    <div class="alert alert-danger mt-1">{{ $message }}</div>
                                @enderror

                            </div>
                        </div>
                        <div class="col-md-3">

                            <label for="code">Mã Sản Phẩm</label>
                            <input type="text" class="form-control" name="intermediate_code" id ="intermediate_code"
                                readonly value="{{ old('intermediate_code') }}" />
                            <input type="text" class="form-control" name="finished_product_code"
                                id ="finished_product_code" readonly value="{{ old('finished_product_code') }}" />
                        </div>
                    </div>

                    {{-- PHòng Sản Xuất --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label>Phòng Sản Xuất</label>
                                <select class="select2" multiple="multiple" data-placeholder="Select a State"
                                    id ="room_id" style="width: 100%; height: 50mm" name="room_id[]">
                                    @foreach ($room as $item)
                                        {{-- Phòng của công đoạn khác (PC ⇄ THT): chỉ mở cho dòng lần tách (btn-plus data-split, dataTable.blade.php) --}}
                                        @php($cross = $stage_code != 2 && $stage_code != \App\Support\Stage::PRINT_PACKAGING && (int) $item->stage_code !== (int) $stage_code)
                                        <option value="{{ $item->id }}" @if ($cross) data-cross="1" @endif
                                            {{ collect(old('room_id', []))->contains($item->id) || (session('user')['production_code'] == 'PXTN' && $stage_code == 2 && $item->code == 'LT2') ? 'selected' : '' }}>
                                            {{ $item->code . ' - ' . $item->name }}{{ $cross ? ' (phòng ' . ((int) $item->stage_code === 3 ? 'Pha Chế' : 'Trộn Hoàn Tất') . ' – chỉ cho lần tách)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_id', 'create_Errors')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror
                                <div id="check_result" class="mt-2"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Thời Gian --}}
                    <div class="row">
                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label for="p_time">Thời Gian Chuẩn Bi</label>
                                <input type="text" class="form-control" name="p_time" value="{{ old('p_time') }}"
                                    placeholder="HH:mm" pattern="^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$"
                                    title="Nhập giờ hợp lệ">
                            </div>
                            @error('p_time', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label for="m_time">Thời Gian Sản Xuất</label>
                                <input type="text" class="form-control" name="m_time" value="{{ old('m_time') }}"
                                    placeholder="HH:mm" pattern="^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$"
                                    title="Nhập giờ hợp lệ">
                            </div>
                            @error('m_time', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label for="C1_time">Vệ Sịnh Cấp I</label>
                                <input type="text" class="form-control" name="C1_time" value="{{ old('C1_time') }}"
                                    placeholder="HH:mm" pattern="^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$"
                                    title="Nhập giờ hợp lệ">
                            </div>
                            @error('C1_time', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label for="C2_time">Vệ Sịnh Cấp II</label>
                                <input type="text" class="form-control" name="C2_time"
                                    value="{{ old('C2_time') }}" placeholder="HH:mm"
                                    pattern="^(?:\d{1,2}|1\d{2}|200):(00|15|30|45)$" title="Nhập giờ hợp lệ">
                            </div>
                            @error('C2_time', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Biệt Trữ --}}
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="code">Số lô chiến dịch tối đa</label>
                                <input type="number" class="form-control" name="maxofbatch_campaign"
                                    value="{{ old('maxofbatch_campaign') }}" min="1" step="1"
                                    placeholder="Nhập số nguyên dương">
                            </div>
                            @error('maxofbatch_campaign', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($stage_code <= 2)
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="campaign_index">Hệ Số chiến Dịch </label>
                                    <input type="number" class="form-control" name="campaign_index"
                                        value="{{ old('campaign_index') }}" min="1" step="0.1"
                                        placeholder="Số Thập Phân 1 Số lẻ">
                                </div>
                                @error('campaign_index', 'create_Errors')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="note">Ghi Chú</label>
                                <input type="text" class="form-control" name="note"
                                    value="{{ old('note') }}" placeholder="Ghi chú nếu có">
                            </div>
                            @error('note', 'create_Errors')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>


                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary" id ="btnSave">
                        Lưu
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>



{{-- //Show modal nếu có lỗi validation --}}
@if ($errors->create_Errors->any())
    <script>
        $(document).ready(function() {
            $('#create_modal').modal('show');
        });
    </script>
@endif


<script>
    $(document).ready(function() {
        preventDoubleSubmit("#create_modal", "#btnSave");

        $('#room_id').on('change', function() {
            let intermediate_code = $("#intermediate_code").val();
            let finished_product_code = $("#finished_product_code").val();

            let stage_code = $("#stage_code").val();
            let roomId = $(this).val()?.slice(-1)[0]; // lấy room_id cuối cùng vừa chọn
            let $select = $(this);
            let html = "";

            if (!intermediate_code) {
                // reset select về rỗng để tránh chọn nhầm
                html =
                    '<div class="text-danger"> Vui Lòng Nhập Mã Thiết Bị Trước Khi Chọn Vị Trí Lắp Đặt!</div>';
                $('#room_id').val([]);
                $('#check_result').html(html);
                return;
            }

            if (roomId && intermediate_code) {
                $.ajax({
                    url: "{{ route('pages.quota.production.check_code_room_id') }}",
                    type: "POST",
                    data: {
                        stage_code: stage_code,
                        weigh_index: $("#weigh_index").val() || 1,
                        intermediate_code: intermediate_code,
                        finished_product_code: finished_product_code ?? "NA",
                        room_id: roomId,
                        _token: "{{ csrf_token() }}"
                    },
                    success: function(response) {
                        // let html = "";

                        if (response.exists) {
                            html = '<div class="text-danger"> Dữ liệu đã tồn tại!</div>';
                            let selected = $select.val() || [];
                            selected = selected.filter(id => id !== roomId);
                            $select.val(selected).trigger('change');
                        }
                        $('#check_result').html(html);
                    }
                });
            } else {
                $('#check_result').html('');
            }
        });


    });
</script>
