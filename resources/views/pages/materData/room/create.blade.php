<!-- Modal -->
<div class="modal fade" id="createModal" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">

        <form action="{{ route('pages.materData.room.store') }}" method="POST">
            @csrf

            <div class="modal-content">
                <div class="modal-header">


                    <a href="{{ route('pages.general.home') }}">
                        <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8 ; max-width:45px;">
                    </a>

                    <h4 class="modal-title w-100 text-center" id="pModalLabel" style="color: #CDC717">
                        {{ 'Tạo Mới Phòng Sản Xuất' }}
                    </h4>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    {{-- CODE --}}
                    <div class="form-group">
                        <label for="code">Mã Phòng</label>
                        <input type="text" class="form-control" name="code" value="{{ old('code') }}">
                    </div>
                    @error('code', 'createErrors')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror

                    {{-- NAME --}}
                    <div class="form-group">
                        <label for="name">Tên Phòng</label>
                        <input type="text" class="form-control" name="name" value="{{ old('name') }}">
                    </div>
                    @error('name', 'createErrors')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror

                    {{-- NAME main_equiment_name --}}
                    <div class="form-group">
                        <label for="main_equiment_name">Tên Thiết Bị Chính</label>
                        <input type="text" class="form-control" name="main_equiment_name"
                            value="{{ old('main_equiment_name') }}">
                    </div>
                    @error('main_equiment_name', 'createErrors')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror

                    {{-- NAME capacity --}}
                    <div class="form-group">
                        <label for="capacity">Công Suất Máy</label>
                        <input type="text" class="form-control" name="capacity" value="{{ old('capacity') }}">
                    </div>
                    @error('capacity', 'createErrors')
                        <div class="alert alert-danger">{{ $message }}</div>
                    @enderror


                    {{-- Stage --}}
                    <div class="form-group">
                        <label for="belongGroup_id">Công Đoạn</label>
                        <select class="form-control" name="stage_code" id="create_stage_code">
                            <option value="">-- Chọn Công Đoạn --</option>
                            @foreach ($stages as $stage)
                                <option value="{{ $stage->code }}"
                                    {{ old('code') == $stage->code ? 'selected' : '' }}>
                                    {{ $stage->name }}
                                </option>
                            @endforeach

                        </select>
                        @error('stage_code', 'createErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Blister Type --}}
                    <div class="form-group" id="create_blister_type_container" style="display: none;">
                        <label for="blister_type_code" id="create_blister_type_label">Loại Máy Ép Vỉ</label>
                        <select class="form-control" name="blister_type_code" id="create_blister_type_code">
                            <option value="">-- Chọn Loại Máy (Không bắt buộc) --</option>
                            @if(isset($blister_types))
                                @foreach ($blister_types as $blister_type)
                                    <option value="{{ $blister_type->code }}" data-stage="{{ $blister_type->stage_code ?? 7 }}"
                                        {{ old('blister_type_code') == $blister_type->code ? 'selected' : '' }}>
                                        {{ $blister_type->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <small class="text-muted d-none" id="create_blister_type_hint">Phòng Định Hình có Loại Máy thì được kiểm soát trùng khuôn Định Hình; để trống = không kiểm soát khuôn.</small>
                        @error('blister_type_code', 'createErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Phòng in BB (28/12/2026): chỉ phòng ĐGSC; JS roomMachineTypeToggle ẩn / hiện --}}
                    <div class="form-group" id="create_print_packaging_container" style="display: none;">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" name="print_packaging" value="1" id="create_print_packaging" {{ old('print_packaging') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="create_print_packaging">Phòng in BB</label>
                        </div>
                        <small class="text-muted">Phòng in bao bì trước khi đóng gói sơ cấp. Chỉ phòng gắn cờ này mới khai được định mức In Bao Bì.</small>
                        @error('print_packaging', 'createErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Stage_groups --}}
                    <div class="form-group">
                        <label for="belongGroup_id">Tổ Quản Lý</label>
                        <select class="form-control" name="production_group">
                            <option value="">-- Chọn nhóm --</option>

                            @foreach ($stage_groups as $stage_group)
                                <option value="{{ $stage_group->name }}"
                                    {{ old('production_group') == $stage_group->name ? 'selected' : '' }}>
                                    {{ $stage_group->name }}
                                </option>
                            @endforeach

                        </select>
                        @error('production_group', 'createErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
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


{{-- //Show modal nếu có lỗi validation --}}
@if ($errors->createErrors->any())
    <script>
        $(document).ready(function() {
            $('#createModal').modal('show');
        });
    </script>
@endif

<script>
    function roomMachineTypeToggle(prefix, stage) {
        stage = String(stage || '');
        const container = $('#' + prefix + '_blister_type_container');
        const select = $('#' + prefix + '_blister_type_code');
        // Phòng in BB: chỉ phòng ĐGSC (7)
        $('#' + prefix + '_print_packaging_container').toggle(stage === '7');
        if (stage !== '7') $('#' + prefix + '_print_packaging').prop('checked', false);
        if (stage !== '5' && stage !== '7') {
            container.hide();
            select.val('');
            return;
        }
        container.show();
        $('#' + prefix + '_blister_type_label').text(stage === '5' ? 'Loại Máy Định Hình' : 'Loại Máy Ép Vỉ');
        $('#' + prefix + '_blister_type_hint').toggleClass('d-none', stage !== '5');
        select.find('option[data-stage]').each(function() {
            const match = String($(this).data('stage')) === stage;
            $(this).prop('disabled', !match).toggle(match);
        });
        if (select.find('option:selected').is(':disabled')) {
            select.val('');
        }
    }

    $(document).ready(function() {
        // Loại máy chỉ khai cho phòng Định Hình (5) và Đóng Gói (7); chỉ hiện loại máy cùng công đoạn
        function toggleBlisterType() {
            roomMachineTypeToggle('create', $('#create_stage_code').val());
        }
        
        $('#create_stage_code').on('change', toggleBlisterType);
        
        // Initial check on load (for validation error re-render)
        toggleBlisterType();
    });
</script>
