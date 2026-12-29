
<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">

<!-- Modal -->
<div class="modal fade" id="updateModal" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
   
    <form 
      action="{{route('pages.materData.room.update')}}" 
      method="POST">
      @csrf

      <div class="modal-content">
        <div class="modal-header">

           
          <a href="{{ route ('pages.general.home') }}">
              <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8 ; max-width:45px;">
          </a>

          <h4 class="modal-title w-100 text-center" id="pModalLabel" style="color: #CDC717">
              {{'Cập Nhật Phòng Sản Xuất' }}
          </h4>

          <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          {{-- CODE --}}
            <div class="form-group">
              <label for="code">Mã Phòng</label>
              <input type="text" class="form-control" name="code"  readonly
                value="{{ old('code') }}">
            </div>
            @error('code', 'updateErrors')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            {{-- NAME --}}
            <div class="form-group">
              <label for="name">Tên Phòng</label>
              <input type="text" class="form-control" name="name"  disabled
                value="{{ old('name') }}">
            </div>
            @error('name', 'updateErrors')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            {{-- Equiment --}}
            <div class="form-group">
              <label for="main_equiment_name">Tên Thiết Bị Chính</label>
              <input type="text" class="form-control" name="main_equiment_name" 
                value="{{ old('main_equiment_name') }}">
            </div>
            @error('main_equiment_name', 'updateErrors')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            {{-- Capacity --}}
            <div class="form-group">
              <label for="capacity">Công Suất (ĐV/giờ)</label>
              <input type="text" class="form-control" name="capacity" 
                value="{{ old('capacity') }}">
            </div>
            @error('capacity', 'updateErrors')
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror

            {{-- Stage --}}
            <div class="form-group">
                <label for="belongGroup_id">Công Đoạn</label>
                <select class="form-control" name="stage_code" disabled>
                    <option value="">-- Chọn Công Đoạn --</option>
                    @foreach ($stages as $stage)
                        <option value="{{ $stage->code }}" 
                            {{ old('code') == $stage->code ? 'selected' : '' }}>
                            {{ $stage->name }}
                        </option>
                    @endforeach

                </select>
                @error('stage_code', 'updateErrors')
                    <div class="alert alert-danger mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Blister Type --}}
            <div class="form-group" id="update_blister_type_container" style="display: none;">
                <label for="blister_type_code" id="update_blister_type_label">Loại Máy Ép Vỉ</label>
                <select class="form-control" name="blister_type_code" id="update_blister_type_code">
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
                <small class="text-muted d-none" id="update_blister_type_hint">Phòng Định Hình có Loại Máy thì được kiểm soát trùng khuôn Định Hình; để trống = không kiểm soát khuôn.</small>
                @error('blister_type_code', 'updateErrors')
                    <div class="alert alert-danger mt-1">{{ $message }}</div>
                @enderror
            </div>

            {{-- Phòng in BB (28/12/2026): chỉ phòng ĐGSC; JS roomMachineTypeToggle ẩn / hiện --}}
                    <div class="form-group" id="update_print_packaging_container" style="display: none;">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" name="print_packaging" value="1" id="update_print_packaging">
                            <label class="custom-control-label" for="update_print_packaging">Phòng in BB</label>
                        </div>
                        <small class="text-muted">Phòng in bao bì trước khi đóng gói sơ cấp. Chỉ phòng gắn cờ này mới khai được định mức In Bao Bì.</small>
                        @error('print_packaging', 'updateErrors')
                            <div class="alert alert-danger mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Phòng gói đầu: 1 / 2 / không giới hạn (RoomOccupancyService::PARALLEL_OPTIONS) --}}
            <div class="form-group">
                <label for="max_parallel">Số lô giữ phòng cùng lúc (gói đầu)</label>
                <select class="form-control" name="max_parallel">
                    @foreach (\App\Services\RoomOccupancyService::PARALLEL_OPTIONS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Trang Thực Thi Sản Xuất: phòng đang Bận vẫn được Nhận lô gói đầu (cùng mã BTP hoặc tên sản phẩm trùng
                    {{ \App\Services\RoomOccupancyService::OVERLAP_NAME_PREFIX }} ký tự đầu), mỗi lượt nhận Trả phòng riêng.</small>
            </div>

            {{-- Stage_groups --}}
            <div class="form-group">
                <label for="belongGroup_id">Tổ Quản Lý</label>
                <select class="form-control" name="production_group" disabled>
                    <option value="">-- Chọn nhóm --</option>

                    @foreach ($stage_groups as $stage_group)
                        <option value="{{ $stage_group->name }}" 
                            {{ old('production_group') == $stage_group->name ? 'selected' : '' }}>
                            {{ $stage_group->name }}
                        </option>
                    @endforeach

                </select>
                @error('production_group', 'updateErrors')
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
@if ($errors->updateErrors->any())
<script>
    $(document).ready(function () {
        $('#updateModal').modal('show');
        @if ($errors->updateErrors->has('print_packaging'))
            $('#update_print_packaging_container').show();
            $('#update_print_packaging').prop('checked', true);
        @endif
    });
</script>
@endif
