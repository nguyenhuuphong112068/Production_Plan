{{--
    Bảng "Công Đoạn Bao Gồm" dùng chung cho modal Tạo mới (create) và Cập nhật (update) Danh mục BTP.
    $p        : tiền tố id ('' cho create, 'update_' cho update) – JS của từng modal dựa vào id checkbox1..6
    $isCreate : true = modal Tạo mới (mặc định tick 5 công đoạn, giữ old() khi lỗi validate)
    Giao diện (gạch xám dòng bỏ chọn, đơn vị ngày/giờ, giải nghĩa tỷ lệ) do refreshStageUi() trong dataTable.blade.php.
--}}
@php
    // 'split': công đoạn tách được 2 phần, mỗi phần định mức riêng (App\Support\WeighSplit::STAGES)
    // 'mode' : PC, THT có ô Song song / Nối tiếp (cột <cột>_parallel, 10/12/2026); 'par' / 'seq' = giải thích theo chế độ
    $stages = [
        ['n' => 1, 'chk' => 'weight_1_chk', 'ratio' => 'weight_1', 'q' => 'quarantine_weight', 'label' => 'Cân Nguyên Liệu',
            'split' => ['label' => 'Cân 2 lần', 'unit' => 'lần cân', 'names' => 'weight_1_names', 'prefix' => 'Cân NL PC',
                'examples' => 'Cân API|Cân Tá dược',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Cân NL; khác phòng cân thì song song, cùng phòng cân thì cân liên tục; Pha Chế chờ cân xong tất cả các lần']],
        ['n' => 2, 'chk' => 'prepering_chk', 'ratio' => 'prepering', 'q' => 'quarantine_preparing', 'label' => 'Pha Chế',
            'split' => ['label' => 'PC 2 lần', 'unit' => 'lần PC', 'names' => 'prepering_names', 'prefix' => 'PC',
                'examples' => 'PC hạt|PC ngoài hạt',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Pha Chế', 'mode' => 'prepering_parallel',
                'par' => 'các lần PC chạy song song, Trộn Hoàn Tất chờ xong tất cả các lần',
                'seq' => 'PC2 chạy sau PC1, Trộn Hoàn Tất chờ PC cuối']],
        ['n' => 3, 'chk' => 'blending_chk', 'ratio' => 'blending', 'q' => 'quarantine_blending', 'label' => 'Trộn Hoàn Tất',
            'split' => ['label' => 'THT 2 lần', 'unit' => 'lần THT', 'names' => 'blending_names', 'prefix' => 'THT',
                'examples' => 'Trộn khô|Trộn tá dược trơn',
                'note' => 'mỗi lần khai báo định mức riêng ở Định Mức › Trộn Hoàn Tất', 'mode' => 'blending_parallel',
                'par' => 'các lần THT chạy song song, Định Hình chờ xong tất cả các lần',
                'seq' => 'THT2 chạy sau THT1, Định Hình chờ THT cuối']],
        ['n' => 4, 'chk' => 'forming_chk', 'ratio' => 'forming', 'q' => 'quarantine_forming', 'label' => 'Định Hình'],
        ['n' => 5, 'chk' => 'coating_chk', 'ratio' => 'coating', 'q' => 'quarantine_coating', 'label' => 'Bao Phim'],
    ];
    $oldVal = fn($name) => $isCreate ? old($name) : null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="btp-section-title mb-0"><i class="fas fa-stream mr-1"></i>Công Đoạn Bao Gồm
        <span class="font-weight-normal text-muted">– tick công đoạn sản phẩm có</span></div>
    <div class="d-flex align-items-center">
        <span class="small text-muted mr-2">Đơn vị biệt trữ:</span>
        <input type="checkbox" name="quarantine_time_unit" checked data-bootstrap-switch>
    </div>
</div>

<div class="stage-box">
    <div class="row stage-head d-none d-md-flex">
        <div class="col-md-3">Công đoạn</div>
        <div class="col-md-4">Chia nhiều lần</div>
        <div class="col-md-2 text-center">Số mẻ / Tỷ lệ
            <i class="fas fa-info-circle text-info" data-toggle="tooltip" data-html="true"
                title="<b>1</b> = không chia mẻ<br><b>2</b> = chia 2 mẻ bằng nhau<br><b>3:1</b> = chia 2 mẻ theo tỷ lệ khối lượng 3:1<br>Cân NL, Pha Chế, Trộn Hoàn Tất: tick <b>2 lần</b> rồi nhập tỷ lệ khối lượng 2 lần (1:1, 3:1)"></i>
        </div>
        <div class="col-md-3">Biệt trữ sau công đoạn (<span class="bt-unit">ngày</span>)</div>
    </div>

    @foreach ($stages as $s)
        @php($sp = $s['split'] ?? null)
        <div class="form-group row align-items-center stage-row" data-stage="{{ $s['n'] }}"
            @if ($sp) data-split="{{ $s['ratio'] }}" data-names-field="{{ $sp['names'] }}" data-prefix="{{ $sp['prefix'] }}"
                data-split-label="{{ $sp['label'] }}" data-examples="{{ $sp['examples'] }}" data-note="{{ $sp['note'] }}"
                @if (!empty($sp['mode'])) data-mode-field="{{ $sp['mode'] }}" data-note-par="{{ $sp['par'] }}" data-note-seq="{{ $sp['seq'] }}" @endif @endif>
            <div class="col-md-3 stage-name">
                <div class="icheck-primary mb-0">
                    <input type="checkbox" class="step-checkbox" id="{{ $p }}checkbox{{ $s['n'] }}"
                        name="{{ $s['chk'] }}" {{ $isCreate ? 'checked' : '' }}>
                    <label for="{{ $p }}checkbox{{ $s['n'] }}">{{ $s['label'] }}</label>
                </div>
            </div>
            <div class="col-md-4 stage-opt">
                @if ($sp)
                    {{-- "<CĐ> 2 lần": tick thì ô tỷ lệ bên cạnh bắt buộc dạng a:b (khối lượng từng lần), không tick thì cố định 1 --}}
                    <div class="icheck-info mb-0 weigh-split-opt">
                        <input type="checkbox" class="split-chk" id="{{ $p }}{{ $s['ratio'] }}_split" name="{{ $s['ratio'] }}_split" value="1"
                            {{ $isCreate && old($s['ratio'] . '_split') ? 'checked' : '' }}>
                        <label for="{{ $p }}{{ $s['ratio'] }}_split">{{ $sp['label'] }}</label>
                    </div>
                    @if (!empty($sp['mode']))
                        {{-- PC, THT 2 lần: các lần chạy song song (mặc định) hay nối tiếp – hiện khi tick "2 lần" (refreshStageUi) --}}
                        @php($modeVal = $isCreate ? (string) old($sp['mode'], '1') : '1')
                        <div class="split-mode">
                            <div class="icheck-info d-inline mr-2">
                                <input type="radio" id="{{ $p }}{{ $sp['mode'] }}_1" name="{{ $sp['mode'] }}" value="1" {{ $modeVal !== '0' ? 'checked' : '' }}>
                                <label for="{{ $p }}{{ $sp['mode'] }}_1" class="font-weight-normal">Song song</label>
                            </div>
                            <div class="icheck-info d-inline">
                                <input type="radio" id="{{ $p }}{{ $sp['mode'] }}_0" name="{{ $sp['mode'] }}" value="0" {{ $modeVal === '0' ? 'checked' : '' }}>
                                <label for="{{ $p }}{{ $sp['mode'] }}_0" class="font-weight-normal">Nối tiếp</label>
                            </div>
                        </div>
                    @endif
                @else
                    <span class="stage-opt-none">—</span>
                @endif
            </div>
            <div class="col-md-2 text-center">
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
            <div class="col-md-3">
                <div class="input-group input-group-sm">
                    <input type="number" min="0" class="form-control step-input" name="{{ $s['q'] }}"
                        placeholder="Nhập số" value="{{ $oldVal($s['q']) }}">
                    <div class="input-group-append"><span class="input-group-text bt-unit">ngày</span></div>
                </div>
            </div>
            @if ($sp)
                {{-- "<CĐ> 2 lần" (tỷ lệ 1:1, 3:1...): mỗi lần một tên + định mức riêng (renderSplitNames) --}}
                <div class="col-md-9 offset-md-3 weigh-names-box"
                    data-names="{{ $isCreate && is_array(old($sp['names'])) ? implode('|', old($sp['names'])) : '' }}">
                </div>
            @endif
        </div>

        @if ($s['n'] == 1 && session('user')['production_code'] == 'PXTN')
            <!-- Xử lý bao bì -->
            <div class="form-group row align-items-center stage-row stage-sub">
                <div class="col-md-3">
                    <span class="stage-sub-label">&#8627; Bao bì</span>
                </div>
                <div class="col-md-9">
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
                <div class="col-md-3">
                    <span class="stage-sub-label">&#8627; Cốm sửa hạt khô</span>
                </div>
                <div class="col-md-6">
                    <span class="small text-muted font-italic">Đi kèm Pha Chế – để trống ô biệt trữ = không có</span>
                </div>
                <div class="col-md-3">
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
        <div class="col-md-9">
            <div class="icheck-danger mb-0">
                <input type="checkbox" class="step-checkbox" id="{{ $p }}checkbox6" name="quarantine_total_checked">
                <label for="{{ $p }}checkbox6">Biệt trữ tổng: từ Pha Chế đến trước ĐGSC</label>
            </div>
            <div class="small text-muted stage-total-note">Không bắt buộc, tính riêng với biệt trữ từng công đoạn ở trên.</div>
        </div>
        <div class="col-md-3">
            <div class="input-group input-group-sm">
                <input type="number" min="0" class="form-control step-input" placeholder="Nhập số"
                    name="quarantine_total">
                <div class="input-group-append"><span class="input-group-text bt-unit">ngày</span></div>
            </div>
        </div>
    </div>
</div>
