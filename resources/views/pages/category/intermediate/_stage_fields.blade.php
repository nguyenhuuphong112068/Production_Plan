{{--
    Bảng "Công Đoạn Bao Gồm" dùng chung cho modal Tạo mới (create) và Cập nhật (update) Danh mục BTP.
    $p        : tiền tố id ('' cho create, 'update_' cho update) – JS của từng modal dựa vào id checkbox1..6
    $isCreate : true = modal Tạo mới (mặc định tick 5 công đoạn, giữ old() khi lỗi validate)
    Giao diện (gạch xám dòng bỏ chọn, đơn vị ngày/giờ, giải nghĩa tỷ lệ) do refreshStageUi() trong dataTable.blade.php.
--}}
@php
    // 'split': công đoạn tách được 2 phần, mỗi phần định mức riêng (App\Support\WeighSplit::STAGES)
    $stages = [
        ['n' => 1, 'chk' => 'weight_1_chk', 'ratio' => 'weight_1', 'q' => 'quarantine_weight', 'label' => 'Cân Nguyên Liệu',
            'split' => ['label' => 'Cân 2 lần', 'unit' => 'lần cân', 'names' => 'weight_1_names', 'prefix' => 'Cân NL PC',
                'examples' => 'Cân API|Cân Tá dược',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Cân NL; Pha Chế chờ cân xong tất cả các lần']],
        ['n' => 2, 'chk' => 'prepering_chk', 'ratio' => 'prepering', 'q' => 'quarantine_preparing', 'label' => 'Pha Chế',
            'split' => ['label' => 'PC 2 lần', 'unit' => 'lần PC', 'names' => 'prepering_names', 'prefix' => 'PC',
                'examples' => 'PC hạt|PC ngoài hạt',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Pha Chế; các lần PC chạy song song, Trộn Hoàn Tất chờ xong tất cả các lần']],
        ['n' => 3, 'chk' => 'blending_chk', 'ratio' => 'blending', 'q' => 'quarantine_blending', 'label' => 'Trộn Hoàn Tất',
            'split' => ['label' => 'THT 2 lần', 'unit' => 'lần THT', 'names' => 'blending_names', 'prefix' => 'THT',
                'examples' => 'Trộn khô|Trộn tá dược trơn',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Trộn Hoàn Tất; THT2 chạy sau THT1, Định Hình chờ THT cuối']],
        ['n' => 4, 'chk' => 'forming_chk', 'ratio' => 'forming', 'q' => 'quarantine_forming', 'label' => 'Định Hình'],
        ['n' => 5, 'chk' => 'coating_chk', 'ratio' => 'coating', 'q' => 'quarantine_coating', 'label' => 'Bao Phim'],
    ];
    $oldVal = fn($name) => $isCreate ? old($name) : null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-1">
    <label class="mb-0">Công Đoạn Bao Gồm</label>
    <div class="d-flex align-items-center">
        <span class="small text-muted mr-2">Đơn vị thời gian biệt trữ:</span>
        <input type="checkbox" name="quarantine_time_unit" checked data-bootstrap-switch>
    </div>
</div>

<div class="stage-box mb-3">
    <div class="row stage-head d-none d-md-flex">
        <div class="col-md-5">Công đoạn <span class="font-weight-normal">(tick nếu sản phẩm có công đoạn)</span></div>
        <div class="col-md-3 text-center">Số mẻ / Tỷ lệ chia
            <i class="fas fa-info-circle text-info" data-toggle="tooltip" data-html="true"
                title="<b>1</b> = không chia mẻ<br><b>2</b> = chia 2 mẻ bằng nhau<br><b>3:1</b> = chia 2 mẻ theo tỷ lệ khối lượng 3:1<br>Cân NL, Pha Chế, Trộn Hoàn Tất: tick <b>2 lần</b> rồi nhập tỷ lệ khối lượng 2 lần (1:1, 3:1)"></i>
        </div>
        <div class="col-md-4 text-center">Biệt trữ sau công đoạn (<span class="bt-unit">ngày</span>)</div>
    </div>

    @foreach ($stages as $s)
        @php($sp = $s['split'] ?? null)
        <div class="form-group row align-items-center stage-row" data-stage="{{ $s['n'] }}"
            @if ($sp) data-split="{{ $s['ratio'] }}" data-names-field="{{ $sp['names'] }}" data-prefix="{{ $sp['prefix'] }}"
                data-split-label="{{ $sp['label'] }}" data-examples="{{ $sp['examples'] }}" data-note="{{ $sp['note'] }}" @endif>
            <div class="col-md-5 stage-name">
                <div class="icheck-primary mb-0">
                    <input type="checkbox" class="step-checkbox" id="{{ $p }}checkbox{{ $s['n'] }}"
                        name="{{ $s['chk'] }}" {{ $isCreate ? 'checked' : '' }}>
                    <label for="{{ $p }}checkbox{{ $s['n'] }}">{{ $s['label'] }}</label>
                </div>
                @if ($sp)
                    {{-- "<CĐ> 2 lần": tick thì ô tỷ lệ bên cạnh bắt buộc dạng a:b (khối lượng từng lần), không tick thì cố định 1 --}}
                    <div class="icheck-info mb-0 mt-1 weigh-split-opt">
                        <input type="checkbox" class="split-chk" id="{{ $p }}{{ $s['ratio'] }}_split" name="{{ $s['ratio'] }}_split" value="1"
                            {{ $isCreate && old($s['ratio'] . '_split') ? 'checked' : '' }}>
                        <label for="{{ $p }}{{ $s['ratio'] }}_split">{{ $sp['label'] }} <span class="text-muted">(nhập tỷ lệ khối lượng)</span></label>
                    </div>
                @endif
            </div>
            <div class="col-md-3 text-center">
                <input type="text" class="form-control form-control-sm text-center step-ratio"
                    name="{{ $s['ratio'] }}" value="{{ $isCreate ? old($s['ratio'], '1') : '1' }}"
                    placeholder="{{ $sp ? 'VD: 1:1, 3:1' : 'VD: 1, 2, 3:1' }}"
                    title="{{ $sp ? 'Tỷ lệ khối lượng lần 1 : lần 2 (VD 1:1 hoặc 3:1)' : 'Số mẻ hoặc tỷ lệ khối lượng các mẻ (VD 2 hoặc 3:1)' }}"
                    data-unit="{{ $sp ? $sp['unit'] : 'mẻ' }}"
                    oninput="this.value = this.value.replace(/[^0-9:]/g, '')" pattern="^[1-9][0-9]*(:[1-9][0-9]*)*$">
                <div class="ratio-hint"></div>
                <span class="stage-na">Không có công đoạn</span>
                @if ($sp)
                    @error($s['ratio'], $isCreate ? 'createErrors' : 'updateErrors')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                @endif
            </div>
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <input type="number" min="0" class="form-control step-input" name="{{ $s['q'] }}"
                        placeholder="Nhập số" value="{{ $oldVal($s['q']) }}">
                    <div class="input-group-append"><span class="input-group-text bt-unit">ngày</span></div>
                </div>
            </div>
            @if ($sp)
                {{-- "<CĐ> 2 lần" (tỷ lệ 1:1, 3:1...): mỗi lần một tên + định mức riêng --}}
                <div class="col-md-12 weigh-names-box"
                    data-names="{{ $isCreate && is_array(old($sp['names'])) ? implode('|', old($sp['names'])) : '' }}">
                </div>
            @endif
        </div>

        @if ($s['n'] == 1 && session('user')['production_code'] == 'PXTN')
            <!-- Xử lý bao bì -->
            <div class="form-group row align-items-center stage-row stage-sub">
                <div class="col-md-12">
                    <div class="icheck-primary mb-0">
                        <input type="checkbox" id="{{ $p }}has_packaging_process" name="has_packaging_process" value="1">
                        <label for="{{ $p }}has_packaging_process" class="font-weight-normal">Có xử lý bao bì</label>
                    </div>
                </div>
            </div>
        @endif

        @if ($s['n'] == 2)
            <!-- Cốm sửa hạt khô: đi kèm Pha Chế -->
            <div class="form-group row align-items-center stage-row stage-sub dry-granule-row">
                <div class="col-md-5">
                    <span class="stage-sub-label">&#8627; Cốm sửa hạt khô</span>
                </div>
                <div class="col-md-3 text-center">
                    <span class="small text-muted font-italic">theo Pha Chế</span>
                </div>
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <input type="number" min="0" step="any" class="form-control dry-granule-input"
                            placeholder="Trống = không có" name="quarantine_dry_granule"
                            value="{{ $oldVal('quarantine_dry_granule') }}">
                        <div class="input-group-append"><span class="input-group-text bt-unit">ngày</span></div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    <!-- Biệt trữ tổng: độc lập với biệt trữ từng công đoạn -->
    <div class="form-group row align-items-center stage-row stage-total" data-stage="6">
        <div class="col-md-8">
            <div class="icheck-danger mb-0">
                <input type="checkbox" class="step-checkbox" id="{{ $p }}checkbox6" name="quarantine_total_checked">
                <label for="{{ $p }}checkbox6">Biệt trữ tổng: từ Pha Chế đến trước ĐGSC</label>
            </div>
            <div class="small text-muted pl-4">Không bắt buộc, tính riêng với biệt trữ từng công đoạn ở trên.</div>
        </div>
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <input type="number" min="0" class="form-control step-input" placeholder="Nhập số"
                    name="quarantine_total">
                <div class="input-group-append"><span class="input-group-text bt-unit">ngày</span></div>
            </div>
        </div>
    </div>
</div>
