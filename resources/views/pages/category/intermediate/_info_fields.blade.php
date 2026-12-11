{{--
    Khối "Thông tin chung" dùng chung cho modal Tạo mới (create) và Cập nhật (update) Danh mục BTP.
    $isCreate : true = Tạo mới (mã BTP nhập được, giữ old('pharmacist_id')); false = Cập nhật (mã BTP chỉ đọc,
                dữ liệu do nút Sửa trong dataTable.blade.php nạp bằng JS)
--}}
@php($bag = $isCreate ? 'createErrors' : 'updateErrors')

<div class="row">
    <div class="col-md-6 form-group">
        <label>Tên Sản Phẩm</label>
        <select class="form-control" name="product_name_id">
            <option value=""> --- Chọn Sản Phẩm --- </option>
            @foreach ($productNames as $productName)
                <option value="{{ $productName->id }}"
                    {{ old('product_name_id') == $productName->id ? 'selected' : '' }}>
                    {{ $productName->name }}
                </option>
            @endforeach
        </select>
        @error('product_name_id', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3 form-group">
        <label>Mã Bán Thành Phẩm</label>
        <input type="text" class="form-control" name="intermediate_code" value="{{ old('intermediate_code') }}"
            {{ $isCreate ? '' : 'readonly' }}>
        @error('intermediate_code', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3 form-group">
        <label>Dạng Bào Chế</label>
        <select class="form-control" name="dosage_id">
            <option value=""> --- Chọn Dạng Bào Chế --- </option>
            @foreach ($dosages as $dosage)
                <option value="{{ $dosage->id }}" {{ old('dosage_id') == $dosage->id ? 'selected' : '' }}>
                    {{ $dosage->name }}
                </option>
            @endforeach
        </select>
        @error('dosage_id', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row">
    {{-- Dược Sĩ Phụ Trách (partial tự có .form-group) --}}
    <div class="col-md-3">
        @include('pages.category.pharmacist_select', ['selected' => $isCreate ? old('pharmacist_id') : null])
    </div>

    {{-- Phân loại sản phẩm (10/12/2026), chọn được nhiều nhóm - danh sách ở App\Support\ProductGroup.
         Form cập nhật do nút Sửa trong dataTable.blade.php gán bằng JS. --}}
    @php($oldGroups = $isCreate ? \App\Support\ProductGroup::parse(implode(',', (array) old('product_group', []))) : [])
    <div class="col-md-3 form-group mb-md-0">
        <label>Phân Loại Sản Phẩm <small class="text-muted">(chọn 1 hoặc nhiều)</small></label>
        <select class="form-control" name="product_group[]" multiple data-placeholder="--- Chưa phân loại ---">
            @foreach (\App\Support\ProductGroup::GROUPS as $groupId => $groupName)
                <option value="{{ $groupId }}" {{ in_array($groupId, $oldGroups, true) ? 'selected' : '' }}>
                    Nhóm {{ $groupId }}: {{ $groupName }}
                </option>
            @endforeach
        </select>
        @error('product_group', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
        @error('product_group.*', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    {{-- Cỡ lô: ô số + ô đơn vị liền nhau --}}
    <div class="col-md-3 form-group mb-md-0">
        <label>Cỡ Lô Theo Khối Lượng</label>
        <div class="btp-qty-unit">
            <input type="number" min="0" step="{{ $isCreate ? '0.001' : 'any' }}" class="form-control"
                name="batch_size" value="{{ old('batch_size') }}">
            <div class="btp-unit">
                <select class="form-control" name="unit_batch_size" title="Đơn vị">
                    <option value="Kg" {{ old('unit_batch_size', 'Kg') == 'Kg' ? 'selected' : '' }}>Kg</option>
                    <option value="Lít" {{ old('unit_batch_size') == 'Lít' ? 'selected' : '' }}>Lít</option>
                    @if (old('unit_batch_size') && !in_array(old('unit_batch_size'), ['Kg', 'Lít']))
                        <option value="{{ old('unit_batch_size') }}" data-legacy selected>{{ old('unit_batch_size') }}</option>
                    @endif
                </select>
            </div>
        </div>
        @error('batch_size', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3 form-group mb-md-0">
        <label>Cỡ Lô Theo Đơn Vị Liều</label>
        <div class="btp-qty-unit">
            <input type="number" min="0" class="form-control" name="batch_qty" value="{{ old('batch_qty') }}">
            <div class="btp-unit">
                <select class="form-control" name="unit_batch_qty" title="Đơn vị">
                    <option value=""> - ĐV - </option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->code }}" {{ old('unit_batch_qty') == $unit->code ? 'selected' : '' }}>
                            {{ $unit->code }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('batch_qty', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
        @error('unit_batch_qty', $bag)
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>
