<link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('css/category-catalog.css') }}?v=20261210" rel="stylesheet">
<style>
    .highlight-row {
        background-color: #fff3cd !important;
        /* vàng nhạt */
    }

    .col-quarantine-time {
        min-width: 160px;
        white-space: nowrap;
    }

    /* Ấn bản hiện hành của công thức, gắn ở góc trên bên phải nút Công Thức */
    .btn-recipe {
        position: relative;
        overflow: visible;
    }

    .recipe-badge {
        position: absolute;
        top: -7px;
        right: -7px;
        z-index: 2;
        padding: 3px 6px;
        border-radius: 10px;
        font-size: 10px;
        line-height: 1;
    }

    /* Ấn bản hiện hành của công thức, dạng badge dưới mã BTP */
    .recipe-revision {
        display: inline-block;
        margin-top: 3px;
        padding: 2px 7px;
        border: 1px solid #a3cfbb;
        border-radius: 10px;
        background-color: #d4edda;
        color: #155724;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.4;
        white-space: nowrap;
    }

    .recipe-revision-hypothesis {
        border-color: #e0a800;
        background-color: #fff3cd;
        color: #856404;
    }

    /* Mã đã vô hiệu: badge ấn bản đỏ theo màu của mã, đặt sau .recipe-revision-hypothesis để ghi đè */
    .recipe-revision-inactive {
        border-color: #f5c6cb;
        background-color: #f8d7da;
        color: #721c24;
    }
</style>
<div class="content-wrapper catalog-page">
    <div class="card catalog-card">
        @php
                $auth_update = user_has_permission(
                    session('user')['userId'],
                    'category_intermediate_update',
                    'disabled',
                );
                $auth_deActive = user_has_permission(
                    session('user')['userId'],
                    'category_intermediate_deActive',
                    'disabled',
                );
                $category_intermediate_create = user_has_permission(
                    session('user')['userId'],
                    'category_intermediate_create',
                    'boolean',
                );
        @endphp

        <div class="catalog-toolbar">
            <div>
                <h3>Danh sách bán thành phẩm</h3>
                {{-- Bảng chỉ có mã của phân xưởng đang chọn nên không cần cột Phân Xưởng --}}
                <div class="catalog-sub"><span class="dept-tag">{{ session('user')['production_code'] }}</span>
                    {{ $datas->count() }} mã · {{ $datas->where('active', 1)->count() }} đang hiệu lực
                    · {{ $datas->where('approved', 0)->count() }} chờ chấp nhận</div>
            </div>
            @if ($category_intermediate_create)
                <button class="btn btn-success btn-create" data-toggle="modal" data-target="#create_modal">
                    <i class="fas fa-plus mr-1"></i> Thêm Danh Mục
                </button>
            @endif
        </div>

        <!-- /.card-Body -->
        <div class="card-body">

            <table id="data_table_intermediate_category" class="table table-striped catalog-table">

                <thead style = "position: sticky; top: 60px; background-color: white; z-index: 1020">

                    <tr>
                        <th rowspan="2">STT</th>
                        <th rowspan="2">Mã BTP</th>
                        <th rowspan="2" class="col-name">Tên Sản Phẩm</th>
                        <th rowspan="2">Cỡ Lô</th>
                        <th rowspan="2" class="col-dosage">Dạng Bào Chế</th>
                        <th rowspan="2" class="col-person">Dược Sĩ Phụ Trách</th>
                        <th rowspan="2" class="col-group">Phân Loại Sản Phẩm</th>

                        <!-- Gom nhóm 6 cột công đoạn -->
                        <th colspan="6" class="text-center">Công Đoạn</th>
                        <!-- Cột thời gian biệt trữ gộp chung (không chia nhỏ) -->
                        <th rowspan="2" class="text-center col-quarantine-time">Thời Gian Biệt Trữ</th>

                        <th rowspan="2" class="col-person">Người Tạo / Ngày Tạo</th>
                        <th rowspan="2" class="text-center col-approve">Chấp Nhận</th>
                        @if (!$auth_update)
                            <th rowspan="2" class="col-act no-sort">Cập Nhật</th>
                        @endif
                        <th rowspan="2" class="col-act no-sort">Vô Hiệu</th>
                        <th rowspan="2" class="col-act no-sort">Công Thức</th>
                        <th rowspan="2" class="col-act no-sort text-center">Lịch Sử</th>
                    </tr>
                    <tr>
                        <th class="no-sort text-center">Cân NL</th>
                        @if (session('user')['production_code'] == 'PXTN')
                            <th class="no-sort text-center">Xử lý Bao Bì</th>
                        @else
                            <th class="no-sort text-center">Cân NL Khác</th>
                        @endif
                        <th class="no-sort text-center">PC</th>
                        <th class="no-sort text-center">THT</th>
                        <th class="no-sort text-center">ĐH</th>
                        <th class="no-sort text-center">BP</th>
                    </tr>
                </thead>


                <tbody>

                    @foreach ($datas as $data)
                        @php
                            $data->quarantine_time_unit == 1
                                ? ($quarantine_time_unit = 'ngày')
                                : ($quarantine_time_unit = 'giờ');

                            // Thời gian biệt trữ = 0 hoặc NULL thì hiển thị 'NA' thay vì '0 ngày/giờ'
                            $quarantineText = fn($val) => is_null($val) || $val == 0
                                ? 'NA'
                                : $val . ' ' . $quarantine_time_unit;

                            $mmsRevision = $mmsRevisions[trim($data->intermediate_code)] ?? null;
                            $hasMmsRecipe = $mmsRevision !== null;
                            $hypothesisBomCount = $hypothesisBomCounts[$data->id] ?? 0;
                            // MMS đã có công thức chính thức thì công thức giả định bị ẩn hoàn toàn:
                            // chỉ mã chưa có trên MMS mới đọc và tạo công thức từ bom_item.
                            $useHypothesisRecipe = !$hasMmsRecipe;
                        @endphp

                        <tr class = "{{ $data->IsHypothesis ? 'highlight-row' : '' }}">
                            <td class="cell-stt" data-order="{{ $loop->iteration }}">{{ $loop->iteration }}
                                @if (session('user')['userGroup'] == 'Admin')
                                    <div class="cell-id" title="id">#{{ $data->id }}</div>
                                @endif
                            </td>
                            <td class="cell-code {{ $data->active ? 'text-success' : 'text-danger' }}">
                                <div class="code-main">{{ $data->intermediate_code }}</div>
                                {{-- Ấn bản hiện hành của công thức (lấy từ MMS), hiển thị ngay dưới mã BTP --}}
                                @if ($hasMmsRecipe)
                                    <span class="recipe-revision {{ $data->active ? '' : 'recipe-revision-inactive' }}"
                                        title="Công thức MMS - ấn bản hiện hành">
                                        Ver. {{ $mmsRevision }}
                                    </span>
                                @elseif ($hypothesisBomCount > 0)
                                    <span
                                        class="recipe-revision {{ $data->active ? 'recipe-revision-hypothesis' : 'recipe-revision-inactive' }}"
                                        title="Công thức giả định">
                                        Ver. GĐ
                                    </span>
                                @endif
                            </td>

                            <td class="cell-name"><div class="name-main">{{ $data->product_name }}</div></td>
                            <td class="cell-batch">
                                <div class="batch-main">{{ $data->batch_size . ' ' . $data->unit_batch_size }}</div>
                                <div class="batch-sub">{{ $data->batch_qty . ' ' . $data->unit_batch_qty }}</div>
                            </td>
                            <td>{{ $data->dosage_name }}</td>
                            <td>{{ $data->pharmacist_name }}</td>
                            @php($groupIds = \App\Support\ProductGroup::parse($data->product_group))
                            <td data-order="{{ $groupIds ? implode('', $groupIds) : 9 }}">
                                @forelse ($groupIds as $groupId)
                                    <span class="pg-badge pg-{{ $groupId }}"><span class="pg-no">N{{ $groupId }}</span>{{ \App\Support\ProductGroup::GROUPS[$groupId] }}</span>
                                @empty
                                    <span class="pg-none" title="Chưa phân loại">—</span>
                                @endforelse
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->weight_1 && $data->weight_1 != '0')
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                        @if ($data->weight_1 != '1')
                                            <span class="badge badge-info mt-1">{{ $data->weight_1 }}</span>
                                        @endif
                                        @if ($data->weight_1_names)
                                            @foreach (explode('|', $data->weight_1_names) as $weighName)
                                                <small class="text-muted text-nowrap">{{ $loop->iteration }}. {{ $weighName }}</small>
                                            @endforeach
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->weight_2)
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                    @endif
                                </div>
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->prepering && $data->prepering != '0')
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                        @if ($data->prepering != '1')
                                            {{-- Nối tiếp lưu số lần ("3"), song song lưu tỷ lệ ("1:1") --}}
                                            <span class="badge badge-info mt-1">{{ ctype_digit((string) $data->prepering) && $data->prepering_names ? $data->prepering . ' lần' : $data->prepering }}</span>
                                        @endif
                                        @if ($data->prepering_names)
                                            @foreach (explode('|', $data->prepering_names) as $splitName)
                                                <small class="text-muted text-nowrap">{{ $loop->iteration }}. {{ $splitName }}</small>
                                            @endforeach
                                            <small class="badge badge-light border">{{ \App\Support\WeighSplit::isParallel($data, 3) ? 'song song' : 'nối tiếp' }}</small>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->blending && $data->blending != '0')
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                        @if ($data->blending != '1')
                                            {{-- Nối tiếp lưu số lần ("3"), song song lưu tỷ lệ ("1:1") --}}
                                            <span class="badge badge-info mt-1">{{ ctype_digit((string) $data->blending) && $data->blending_names ? $data->blending . ' lần' : $data->blending }}</span>
                                        @endif
                                        @if ($data->blending_names)
                                            @foreach (explode('|', $data->blending_names) as $splitName)
                                                <small class="text-muted text-nowrap">{{ $loop->iteration }}. {{ $splitName }}</small>
                                            @endforeach
                                            <small class="badge badge-light border">{{ \App\Support\WeighSplit::isParallel($data, 4) ? 'song song' : 'nối tiếp' }}</small>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->forming && $data->forming != '0')
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                        @if ($data->forming != '1')
                                            <span class="badge badge-info mt-1">{{ $data->forming }}</span>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center">
                                    @if ($data->coating && $data->coating != '0')
                                        <i class="fas fa-check-circle text-primary fs-4"></i>
                                        @if ($data->coating != '1')
                                            <span class="badge badge-info mt-1">{{ $data->coating }}</span>
                                        @endif
                                    @endif
                                </div>
                            </td>

                            <!-- Thời Gian Biệt Trữ (gộp chung 1 cột, ghi tên công đoạn phía trước) -->
                            <td class="text-left align-middle col-quarantine-time">
                                <div class="d-flex flex-column align-items-start">
                                    {{-- Biệt trữ từng công đoạn và biệt trữ tổng có thể cùng tồn tại --}}
                                    @if ($data->weight_1 && $data->weight_1 != '0')
                                        <span><span class="qt-label">Cân NL:</span> {{ $quarantineText($data->quarantine_weight) }}</span>
                                    @endif
                                    @if ($data->weight_2)
                                        <span>
                                            @if (session('user')['production_code'] == 'PXTN')
                                                <span class="qt-label">Xử lý Bao Bì:</span> 20 ngày
                                            @else
                                                <span class="qt-label">Cân NL Khác:</span> 45 ngày
                                            @endif
                                        </span>
                                    @endif
                                    @if ($data->prepering && $data->prepering != '0')
                                        <span><span class="qt-label">PC:</span> {{ $quarantineText($data->quarantine_preparing) }}</span>
                                        @if ($data->quarantine_dry_granule !== null)
                                            <span><span class="qt-label">Cốm SHK:</span> {{ $quarantineText($data->quarantine_dry_granule) }}</span>
                                        @endif
                                    @endif
                                    @if ($data->blending && $data->blending != '0')
                                        <span><span class="qt-label">THT:</span> {{ $quarantineText($data->quarantine_blending) }}</span>
                                    @endif
                                    @if ($data->forming && $data->forming != '0')
                                        <span><span class="qt-label">ĐH:</span> {{ $quarantineText($data->quarantine_forming) }}</span>
                                    @endif
                                    @if ($data->coating && $data->coating != '0')
                                        <span><span class="qt-label">BP:</span> {{ $quarantineText($data->quarantine_coating) }}</span>
                                    @endif
                                    @if ($data->quarantine_total > 0)
                                        <span class="qt-total">
                                            Tổng (PC&rarr;ĐGSC):
                                            {{ $data->quarantine_total . ' ' . $quarantine_time_unit }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="cell-meta">
                                <div>{{ $data->prepared_by }}</div>
                                <div class="meta-sub">
                                    @if ($data->updated_at)
                                        {{ \Carbon\Carbon::parse($data->updated_at)->format('d/m/Y') }}
                                    @else
                                        {{ $data->created_at ? \Carbon\Carbon::parse($data->created_at)->format('d/m/Y') : '' }}
                                    @endif
                                </div>
                            </td>

                            {{-- Chấp nhận danh mục (IntermediateApproval): tạo mới / sửa xong chờ Scheduler phân xưởng Chấp nhận --}}
                            <td class="text-center align-middle">
                                @if ((int) ($data->approved ?? 1) === 1)
                                    <span class="badge badge-success"><i class="fas fa-check"></i> Đã chấp nhận</span>
                                    @if ($data->approved_by)
                                        <div class="small text-muted mt-1">{{ $data->approved_by }}</div>
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($data->approved_at)->format('d/m/Y H:i') }}</div>
                                    @endif
                                @else
                                    <span class="badge badge-warning d-block mb-1">Chờ chấp nhận</span>
                                    @if (\App\Support\IntermediateApproval::canApprove($data))
                                        <form class="form-approve" action="{{ route('pages.category.intermediate.approve') }}" method="post">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $data->id }}">
                                            <button type="submit" class="btn btn-sm btn-primary"
                                                data-name="{{ $data->intermediate_code . ' - ' . $data->product_name }}">
                                                <i class="fas fa-check-double"></i> Chấp nhận
                                            </button>
                                        </form>
                                    @elseif ($data->prepared_by_id && (int) $data->prepared_by_id === (int) session('user')['userId'])
                                        <div class="small text-muted">Chờ Scheduler khác của phân xưởng</div>
                                    @endif
                                @endif
                            </td>

                            @if (!$auth_update)
                                <td class="text-center align-middle">
                                    <button type="button" class="btn btn-warning btn-edit"
                                        data-id="{{ $data->id }}"
                                        data-intermediate_code="{{ $data->intermediate_code }}"
                                        data-product_name_id="{{ $data->product_name_id }}"
                                        data-batch_size="{{ $data->batch_size }}"
                                        data-unit_batch_size="{{ $data->unit_batch_size }}"
                                        data-batch_qty="{{ $data->batch_qty }}"
                                        data-unit_batch_qty="{{ $data->unit_batch_qty }}"
                                        data-dosage_id="{{ $data->dosage_id }}"
                                        data-pharmacist_id="{{ $data->pharmacist_id }}"
                                        data-product_group="{{ $data->product_group }}"
                                        data-weight_1="{{ $data->weight_1 }}"
                                        data-weight_1_names="{{ $data->weight_1_names }}"
                                        data-prepering_names="{{ $data->prepering_names }}"
                                        data-blending_names="{{ $data->blending_names }}"
                                        data-prepering_parallel="{{ \App\Support\WeighSplit::isParallel($data, 3) ? 1 : 0 }}"
                                        data-blending_parallel="{{ \App\Support\WeighSplit::isParallel($data, 4) ? 1 : 0 }}"
                                        data-weight_2="{{ $data->weight_2 }}" data-prepering="{{ $data->prepering }}"
                                        data-blending="{{ $data->blending }}" data-forming="{{ $data->forming }}"
                                        data-coating="{{ $data->coating }}"
                                        data-quarantine_total="{{ $data->quarantine_total }}"
                                        data-quarantine_weight="{{ $data->quarantine_weight }}"
                                        data-quarantine_preparing="{{ $data->quarantine_preparing }}"
                                        data-quarantine_dry_granule="{{ $data->quarantine_dry_granule }}"
                                        data-quarantine_blending="{{ $data->quarantine_blending }}"
                                        data-quarantine_forming="{{ $data->quarantine_forming }}"
                                        data-quarantine_coating="{{ $data->quarantine_coating }}"
                                        data-quarantine_time_unit="{{ $data->quarantine_time_unit }}"
                                        data-toggle="modal" data-target="#update_modal" {{ $auth_update }}>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
                            @endif



                            <td class="text-center align-middle">
                                <form class="form-deActive"
                                    action="{{ route('pages.category.intermediate.deActive') }}" method="post">
                                    @csrf
                                    <input type="hidden" name="id" value = "{{ $data->id }}">
                                    <input type="hidden" name="active" value="{{ $data->active }}">
                                    <input type="hidden" name="IsHypothesis" value="{{ $data->IsHypothesis }}">
                                    <input type="hidden" name="deactive_reason" value="">

                                    @if ($data->active)
                                        <button type="submit" class="btn btn-danger"
                                            data-type="{{ $data->active }}"
                                            data-name="{{ $data->intermediate_code . ' - ' . $data->product_name }}"
                                            {{ $data->IsHypothesis == 0 ? $auth_update : '' }}>
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    @else
                                        <button type="submit" class="btn btn-success"
                                            data-type="{{ $data->active }}"
                                            data-name="{{ $data->intermediate_code . ' - ' . $data->product_name }}"
                                            {{ $auth_deActive }}>
                                            <i class="fas fa-unlock"></i>
                                        </button>
                                    @endif


                                </form>

                            </td>

                            <td class="text-center align-middle cell-actions">
                                <button type="button"
                                    class="btn btn-recipe mt-1 position-relative {{ $hasMmsRecipe ? 'btn-success' : 'btn-danger' }}"
                                    title="{{ $hasMmsRecipe ? 'Công thức MMS - ấn bản hiện hành: ' . $mmsRevision : 'Chưa có công thức trên MMS' }}"
                                    data-intermediate_code="{{ $data->intermediate_code }}"
                                    data-product_name="{{ $data->product_name }} - {{ $data->batch_size }} {{ $data->unit_batch_size }}"
                                    data-id="{{ $data->id }}"
                                    data-is_hypothesis="{{ $useHypothesisRecipe ? 1 : 0 }}" data-toggle="modal"
                                    data-target="#intermediateRecipeModal">
                                    <i class="fas fa-list-alt"></i>
                                    @if ($hasMmsRecipe)
                                        <span
                                            class="badge badge-light border border-secondary recipe-badge">{{ $mmsRevision }}</span>
                                    @elseif ($hypothesisBomCount > 0)
                                        <span class="badge badge-warning recipe-badge">GĐ</span>
                                    @endif
                                </button>

                                @if ($useHypothesisRecipe)
                                    <button type="button" class="btn btn-create-bom btn-success mt-1 "
                                        data-id="{{ $data->id }}"
                                        data-product_name="{{ $data->product_name }} - {{ $data->batch_size }} {{ $data->unit_batch_size }}"
                                        title="{{ $hypothesisBomCount > 0 ? 'Sửa công thức giả định' : 'Tạo công thức giả định' }}"
                                        data-toggle="modal" data-target="#createBOMModal">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                @endif

                            </td>
                            <td class="text-center align-middle">
                                <button class="btn btn-info btn-history mb-1 position-relative"
                                    data-id="{{ $data->id }}" title="Lịch sử thay đổi">
                                    <i class="fas fa-history"></i>
                                    @if (isset($historyCounts) && isset($historyCounts[$data->id]))
                                        <span class="badge badge-danger"
                                            style="position: absolute; top: -5px; right: -5px; padding: 4px 6px; border-radius: 50%; font-size: 10px;">{{ $historyCounts[$data->id]->total }}</span>
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @endforeach

                </tbody>
            </table>

        </div>
        <!-- /.card-body -->
    </div>
</div>


<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('js/category-catalog.js') }}?v=20261210"></script>

@if (session('error'))
    <script>
        Swal.fire('Lỗi', @json(session('error')), 'error');
    </script>
@endif

@if (session('success'))
    <script>
        Swal.fire({
            title: 'Thành công!',
            text: '{{ session('success') }}',
            icon: 'success',
            timer: 2000, // tự đóng sau 2 giây
            showConfirmButton: false
        });
    </script>
@endif

<style>
    /* Modal Tạo mới / Cập nhật BTP (create/update.blade.php): rộng hơn, nền xám nhạt, chia khối trắng */
    /* bootstrap.min.css của dự án là 4.1.3 (chưa có .modal-xl) nên tự đặt chiều rộng */
    @media (min-width: 992px) { .modal-dialog.btp-modal { max-width: 960px; } }
    @media (min-width: 1200px) { .modal-dialog.btp-modal { max-width: 1180px; } }
    .btp-modal .modal-body { background: #f4f6f9; padding: 1rem 1.25rem; }
    .btp-modal .btp-section { background: #fff; border: 1px solid #e3e6ea; border-radius: .4rem;
        padding: .85rem 1rem; margin-bottom: .85rem; box-shadow: 0 1px 2px rgba(0,0,0,.03); }
    .btp-modal .btp-section-title { font-size: .95rem; font-weight: 700; color: #1f4e79; margin-bottom: .65rem; }
    .btp-modal .btp-section-title > i { color: #4a90d9; }
    .btp-modal .form-group > label, .btp-modal .form-group label:not([for]) { font-size: .85rem; font-weight: 600;
        color: #495057; margin-bottom: .25rem; }
    .btp-modal .btp-qty-unit { display: flex; }
    .btp-modal .btp-qty-unit > input { flex: 1 1 auto; min-width: 0; border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .btp-modal .btp-qty-unit > .btp-unit { flex: 0 0 96px; margin-left: -1px; }
    .btp-modal .btp-qty-unit .select2-selection { border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;
        background: #f8f9fa; }

    /* Bảng "Công Đoạn Bao Gồm" (_stage_fields.blade.php) */
    .stage-box { border: 1px solid #dee2e6; border-radius: .35rem; overflow: hidden; }
    .stage-box .stage-head { margin: 0; padding: .5rem .25rem; background: #eef2f7; border-bottom: 1px solid #dee2e6;
        font-size: .78rem; font-weight: 700; color: #495057; text-transform: uppercase; letter-spacing: .02em; }
    .stage-box .stage-row { margin: 0; padding: .55rem .25rem; border-bottom: 1px solid #eef0f2; transition: background .15s;
        border-left: 3px solid transparent; }
    .stage-box .stage-row:last-child { border-bottom: 0; }
    .stage-box .stage-row:not(.stage-off):not(.stage-sub):not(.stage-total) { border-left-color: #007bff; }
    .stage-box .stage-row:not(.stage-off):not(.stage-total):hover { background: #f8fbff; }
    .stage-box .stage-name label { font-weight: 600; }
    .stage-box .stage-opt { display: flex; flex-wrap: wrap; align-items: center; min-height: 31px; }
    .stage-box .stage-opt .weigh-split-opt { margin-right: 1rem; }
    .stage-box .stage-opt .weigh-split-opt label { font-weight: 600; font-size: .85rem; color: #117a8b; }
    .stage-box .stage-opt-none { color: #ced4da; }
    .stage-box .split-mode { display: flex; align-items: center; font-size: .85rem; padding: .1rem .5rem;
        background: #f1f9fb; border: 1px solid #d1ecf1; border-radius: 1rem; }
    .stage-box .split-mode .icheck-info > label { min-height: 18px; line-height: 18px; }
    .stage-box .stage-off { background: #fafafa; }
    .stage-box .stage-off .stage-name label,
    .stage-box .stage-off .stage-sub-label { color: #adb5bd; font-weight: 400; }
    .stage-box .stage-off .input-group { opacity: .45; }
    .stage-box .stage-off .ratio-hint, .stage-box .stage-off .stage-opt-none { display: none; }
    .stage-box .stage-na { display: none; font-size: .78rem; font-style: italic; color: #adb5bd; }
    .stage-box .stage-off .stage-na { display: inline; }
    .stage-box .ratio-hint { font-size: .72rem; color: #6c757d; line-height: 1.2; margin-top: 2px; }
    .stage-box .stage-sub { background: #fbfcfd; padding-top: .35rem; padding-bottom: .35rem; }
    .stage-box .stage-sub-label { padding-left: 1.75rem; font-style: italic; color: #495057; }
    .stage-box .stage-total { background: #fff7f7; border-top: 2px dashed #f1b0b7; }
    .stage-box .stage-total label { font-weight: 600; }
    .stage-box .stage-total-note { padding-left: 1.75rem; }
    .stage-box .weigh-names-panel { margin-top: .5rem; padding: .5rem .65rem; background: #f3f8fe; border: 1px solid #cfe2f7;
        border-radius: .35rem; }
    .stage-box .weigh-names-title { font-size: .8rem; font-weight: 700; color: #0c5aa6; margin-bottom: .4rem; }
    .stage-box .weigh-names-grid { display: flex; flex-wrap: wrap; margin: 0 -.25rem; }
    .stage-box .weigh-names-grid > .input-group { flex: 1 1 240px; margin: 0 .25rem .35rem; width: auto; }
    .stage-box .weigh-names-note { font-size: .75rem; color: #6c757d; line-height: 1.35; }
    .stage-box .stage-off .weigh-names-box { display: none; }
</style>

<script>
    // Công đoạn tách nhiều lần (Cân NL, Pha Chế, Trộn Hoàn Tất – dòng .stage-row[data-split]): tick "<CĐ> nhiều lần"
    // rồi nhập tỷ lệ khối lượng a:b(:c) (song song) hoặc số lần 2 – 5 (nối tiếp, PC / THT – mỗi lần 100% cỡ lô,
    // 11/12/2026); mỗi lần một tên. Khi Gửi kế hoạch, mỗi lần thành 1 dòng lịch riêng, có định mức riêng
    // (Định mức > Cân NL / Pha Chế / Trộn Hoàn Tất).
    function weighCount(val) {
        val = String(val || '').trim();
        if (val === '' || val === '0') return 0;
        if (val.indexOf(':') !== -1) return val.split(':').filter(x => x !== '').length;
        return parseInt(val, 10) || 0;
    }

    function renderSplitNames(row) {
        const box = row.find('.weigh-names-box');
        if (!box.length) return;
        const field = row.data('names-field');
        const prefix = row.data('prefix');
        // giữ tên đang gõ dở, chưa có thì lấy tên đã lưu
        let names = box.find('input.split-name').map(function() { return $(this).val(); }).get();
        if (!names.length) names = String(box.attr('data-names') || '').split('|').filter(x => x !== '');
        // Hiện ô tên ngay khi tick "<CĐ> nhiều lần" (chưa cần nhập tỷ lệ / số lần). Ô bỏ trống thì khi lưu lấy tên mặc định
        // (Cân NL PC1, PC1, THT1...) – xem IntermediateCategoryController::splitNames().
        const isSplit = row.find('.step-checkbox').is(':checked') && row.find('.split-chk').is(':checked');
        const ratioVal = String(row.find('.step-ratio').val() || '').trim();
        const n = isSplit ? Math.max(2, weighCount(ratioVal)) : 0;
        if (n < 2) { box.empty(); return; }
        // % khối lượng từng lần theo tỷ lệ đang nhập (3:1 -> 75% / 25%); nối tiếp: mỗi lần cả lô (100%)
        let pct = [];
        if (isSequentialSplit(row)) {
            pct = new Array(n).fill('100%');
        } else if (/^[1-9][0-9]*(:[1-9][0-9]*)+$/.test(ratioVal)) {
            const parts = ratioVal.split(':').map(Number);
            const sum = parts.reduce((a, b) => a + b, 0);
            pct = parts.map(x => Math.round(x * 100 / sum) + '%');
        }
        const examples = String(row.data('examples') || '').split('|');
        const esc = (t) => $('<div>').text(t).html().replace(/"/g, '&quot;');
        let html = '<div class="weigh-names-panel"><div class="weigh-names-title"><i class="fas fa-tag mr-1"></i>' +
            'Tên từng lần ' + esc(row.data('split-label')).replace(/ nhiều lần$/, '') + '</div><div class="weigh-names-grid">';
        for (let i = 0; i < n; i++) {
            const v = (names[i] !== undefined) ? names[i] : '';
            const ex = examples[i] ? 'VD: ' + examples[i] : '';
            html += '<div class="input-group input-group-sm">' +
                '<div class="input-group-prepend"><span class="input-group-text">Lần ' + (i + 1) + '</span></div>' +
                '<input type="text" class="form-control split-name" maxlength="100" name="' + field + '[]" value="' +
                esc(v) + '" placeholder="' + esc(prefix + (i + 1) + (ex ? ' (' + ex + ')' : '')) + '">' +
                (pct[i] ? '<div class="input-group-append"><span class="input-group-text">' + pct[i] + '</span></div>' : '') +
                '</div>';
        }
        html += '</div><div class="weigh-names-note"><i class="fas fa-info-circle mr-1"></i>Tên hiện trên lịch sản xuất ' +
            'và trang định mức; để trống = tên mặc định; ' + esc(splitNote(row)) + '.</div>';
        box.html(html + '</div>');
    }

    // Giải thích dưới ô tên: ghi chú chung + cách chạy theo ô Song song / Nối tiếp (PC, THT)
    function splitNote(row) {
        const field = row.data('mode-field');
        if (!field) return String(row.data('note') || '');
        return row.data('note') + '; ' + (isSequentialSplit(row) ? row.data('note-seq') : row.data('note-par'));
    }

    // PC / THT chọn "Nối tiếp": ô bên cạnh là SỐ LẦN (2 – 5), không phải tỷ lệ khối lượng
    function isSequentialSplit(row) {
        const field = row.data('mode-field');
        return !!field && row.find('input[name="' + field + '"]:checked').val() === '0';
    }

    function renderWeighNames(modal) {
        modal.find('.stage-row[data-split]').each(function() { renderSplitNames($(this)); });
    }

    // Bảng "Công Đoạn Bao Gồm" (_stage_fields.blade.php): gạch xám dòng không tick, giải nghĩa ô tỷ lệ
    // (vd "3:1" -> "2 mẻ: 75% / 25%"), báo đỏ khi sai định dạng, và hiện đơn vị ngày/giờ cạnh ô biệt trữ.
    const RATIO_RE = /^[1-9][0-9]*(:[1-9][0-9]*)*$/;
    // Có tick "<CĐ> nhiều lần" (WeighSplit::MAX_PARTS = 5):
    //  - Song song / Cân NL: bắt buộc tỷ lệ khối lượng 2 – 5 phần (1:1, 3:1, 1:1:1...), không nhận "1" hay "2"
    //  - Nối tiếp (PC / THT): bắt buộc số lần 2 – 5, mỗi lần 100% cỡ lô
    const SPLIT_WEIGH_RE = /^[1-9][0-9]*(:[1-9][0-9]*){1,4}$/;
    const SPLIT_COUNT_RE = /^[2-5]$/;

    function ratioHint(val, unit) {
        val = String(val || '').trim();
        if (!RATIO_RE.test(val)) return { ok: false, text: 'Sai: nhập 1, 2 hoặc 3:1' };
        const parts = val.indexOf(':') !== -1 ? val.split(':').map(Number) : new Array(parseInt(val, 10)).fill(1);
        if (parts.length > 20) return { ok: false, text: 'Quá nhiều ' + unit + ' (' + parts.length + ')' };
        if (parts.length === 1) return { ok: true, text: unit === 'mẻ' ? 'Không chia mẻ' : '1 ' + unit };
        const sum = parts.reduce((a, b) => a + b, 0);
        return { ok: true, text: parts.length + ' ' + unit + ': ' + parts.map(x => Math.round(x * 100 / sum) + '%').join(' / ') };
    }

    function refreshStageUi(modal) {
        modal.find('.stage-row[data-stage]').each(function() {
            const row = $(this);
            const on = row.find('.step-checkbox').is(':checked');
            row.toggleClass('stage-off', !on);
            const ratio = row.find('.step-ratio');
            if (!ratio.length) return;
            let h;
            const splitChk = row.find('.split-chk');
            if (splitChk.length) {
                // Không tick "<CĐ> nhiều lần" thì cố định 1 lần; tick thì bắt buộc tỷ lệ a:b(:c) / số lần (nối tiếp)
                if (!on) splitChk.prop('checked', false);
                row.find('.weigh-split-opt').toggle(on);
                const isSplit = on && splitChk.is(':checked');
                row.find('.split-mode').toggle(isSplit);
                const unit = ratio.data('unit');
                const seq = isSplit && isSequentialSplit(row);
                const val = String(ratio.val()).trim();
                if (!isSplit && ratio.val() !== '1') ratio.val('1');
                ratio.prop('readonly', !isSplit).prop('required', isSplit)
                    .attr('pattern', !isSplit ? RATIO_RE.source : (seq ? SPLIT_COUNT_RE.source : SPLIT_WEIGH_RE.source))
                    .attr('placeholder', seq ? 'Số lần: 2 – 5' : 'VD: 1:1, 3:1, 1:1:1');
                h = !isSplit ? { ok: true, text: '1 ' + unit } :
                    seq ? (SPLIT_COUNT_RE.test(val) ? { ok: true, text: val + ' ' + unit + ' nối tiếp, mỗi lần 100% cỡ lô' } :
                        { ok: false, text: 'Bắt buộc nhập số ' + unit + ' (2 – 5)' }) :
                    SPLIT_WEIGH_RE.test(val) ? ratioHint(val, unit) :
                    { ok: false, text: 'Bắt buộc nhập tỷ lệ khối lượng 2 – 5 ' + unit + ', VD 1:1, 3:1 hoặc 1:1:1' };
            } else {
                h = ratioHint(ratio.val(), ratio.data('unit'));
            }
            ratio.toggleClass('is-invalid', on && !h.ok);
            row.find('.ratio-hint').text(h.text).toggleClass('text-danger', !h.ok);
        });
        modal.find('.dry-granule-row').toggleClass('stage-off', !modal.find('input[name="prepering_chk"]').is(':checked'));
        modal.find('.bt-unit').text(modal.find('input[name="quarantine_time_unit"]').is(':checked') ? 'ngày' : 'giờ');
    }

    $(document).ready(function() {
        // Đăng ký trong ready: trang nạp jQuery nhiều lần (update.blade + layout.js), sự kiện tuỳ biến
        // (shown.bs.modal, switchChange.bootstrapSwitch) chỉ tới handler của bản jQuery cuối cùng.
        $(document).on('input change', '.stage-row[data-split] .step-ratio, .stage-row[data-split] .step-checkbox, .stage-row[data-split] .split-mode input', function() {
            renderSplitNames($(this).closest('.stage-row'));
        });
        $(document).on('shown.bs.modal', '#create_modal', function() {
            renderWeighNames($(this));
        });
        // Đổi Song song ⇄ Nối tiếp: đổi ô bên cạnh giữa tỷ lệ và số lần, giữ nguyên số lần (1:1:1 ⇄ 3)
        $(document).on('change', '.stage-row[data-split] .split-mode input', function() {
            const row = $(this).closest('.stage-row');
            const ratio = row.find('.step-ratio');
            const n = weighCount(ratio.val());
            if (n >= 2) ratio.val(isSequentialSplit(row) ? String(n) : new Array(n).fill('1').join(':'));
            refreshStageUi($(this).closest('.modal'));
            renderSplitNames(row);
        });
        $(document).on('change', '.split-chk', function() {
            const row = $(this).closest('.stage-row');
            const ratio = row.find('.step-ratio');
            // tick: xoá "1" để người dùng buộc phải tự nhập tỷ lệ; bỏ tick: về 1 lần
            ratio.val(this.checked ? '' : '1');
            refreshStageUi($(this).closest('.modal'));
            renderSplitNames(row);
            if (this.checked) ratio.trigger('focus');
        });
        $(document).on('input change', '.stage-box input', function() {
            refreshStageUi($(this).closest('.modal'));
        });
        $(document).on('switchChange.bootstrapSwitch', 'input[name="quarantine_time_unit"]', function() {
            refreshStageUi($(this).closest('.modal'));
        });
        $(document).on('shown.bs.modal', '#create_modal, #update_modal', function() {
            refreshStageUi($(this));
        });
        $('#create_modal, #update_modal').each(function() { refreshStageUi($(this)); });
        $('.stage-box [data-toggle="tooltip"]').tooltip();
    });

    $(document).ready(function() {

        document.body.style.overflowY = "auto";

        // Các ô chọn trong modal Tạo mới / Cập nhật: gõ vài ký tự để lọc, không phân biệt dấu/hoa thường,
        // nhiều từ thì từng từ chỉ cần có mặt (vd "nguyen phong" khớp "Nguyễn Hữu Phong")
        const searchNormalize = (text) => (text || '').toString().toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd');
        const $modalSelects = $('#create_modal select, #update_modal select');

        $modalSelects.each(function() {
            const $select = $(this);
            const $placeholder = $select.find('option[value=""]').first();
            $select.select2({
                theme: 'bootstrap4',
                width: '100%',
                // Ô chọn nhiều (Phân loại sản phẩm) lấy chữ gợi ý từ data-placeholder
                placeholder: $placeholder.length ? $placeholder.text().trim() : ($select.data('placeholder') || undefined),
                allowClear: $placeholder.length > 0,
                closeOnSelect: !$select.prop('multiple'),
                // Ít lựa chọn (vd Kg/Lít) thì không cần ô tìm kiếm
                minimumResultsForSearch: 5,
                dropdownParent: $select.closest('.modal'),
                matcher: function(params, data) {
                    const terms = searchNormalize(params.term).split(/\s+/).filter(Boolean);
                    if (!terms.length) return data;
                    if (!data.id) return null;
                    const text = searchNormalize(data.text);
                    return terms.every(t => text.includes(t)) ? data : null;
                }
            });
        });

        // Mở dropdown là con trỏ nằm sẵn ở ô tìm kiếm, gõ được ngay
        $modalSelects.on('select2:open', function() {
            const search = document.querySelector('.select2-container--open .select2-search__field');
            if (search) search.focus();
        });

        $('.btn-edit').click(function() {
            const button = $(this);
            const modal = $('#update_modal');

            // Gán dữ liệu vào input
            modal.find('input[name="id"]').val(button.data('id'));
            // Mỗi lần sửa là một lý do mới, không mang lý do của lần trước sang
            modal.find('textarea[name="change_reason"]').val('');
            modal.find('input[name="intermediate_code"]').val(button.data('intermediate_code'));
            modal.find('select[name="product_name_id"]').val(button.data('product_name_id')).trigger('change.select2');
            modal.find('input[name="batch_size"]').val(button.data('batch_size'));
            // Đơn vị cỡ lô: Kg / Lít; giá trị cũ khác (Lt, viên...) thì thêm tạm vào danh sách để không bị đổi ngầm về Kg
            const $unitSize = modal.find('select[name="unit_batch_size"]');
            const unitSize = String(button.data('unit_batch_size') || 'Kg');
            $unitSize.find('option[data-legacy]').remove();
            if (!$unitSize.find('option').filter(function () { return this.value === unitSize; }).length) {
                $unitSize.append($('<option data-legacy>').val(unitSize).text(unitSize));
            }
            $unitSize.val(unitSize);
            modal.find('input[name="batch_qty"]').val(button.data('batch_qty'));
            modal.find('select[name="unit_batch_qty"]').val(button.data('unit_batch_qty')).trigger('change.select2');
            modal.find('input[name="excution_time"]').val(button.data('excution-time'));
            modal.find('select[name="dosage_id"]').val(button.data('dosage_id')).trigger('change.select2');
            modal.find('select[name="pharmacist_id"]').val(button.data('pharmacist_id') || '').trigger('change.select2');
            // Nhiều nhóm lưu dạng '2,5'; jQuery .data() đọc '3' thành số nên ép về chuỗi trước khi tách
            const groups = String(button.data('product_group') ?? '').split(',').filter(Boolean);
            modal.find('select[name="product_group[]"]').val(groups).trigger('change.select2');


            const isChecked = (val) => val && val != '0';
            const setCheckboxAndRatio = (name, dataVal) => {
                const chk = modal.find('input[name="' + name + '_chk"]');
                const valInput = modal.find('input[name="' + name + '"]');
                if (isChecked(dataVal)) {
                    chk.prop('checked', true);
                    valInput.val(dataVal).show();
                } else {
                    chk.prop('checked', false);
                    valInput.val('1').hide();
                }
            };

            setCheckboxAndRatio('weight_1', button.data('weight_1'));
            modal.find('input[name="has_packaging_process"]').prop('checked', button.data('weight_2') ==
                2);
            setCheckboxAndRatio('prepering', button.data('prepering'));
            setCheckboxAndRatio('blending', button.data('blending'));
            // Công đoạn tách nhiều lần: tick ô "<CĐ> nhiều lần" theo số lần đã lưu, nạp tên từng lần rồi vẽ lại ô tên
            ['weight_1', 'prepering', 'blending'].forEach(function(col) {
                const row = modal.find('.stage-row[data-split="' + col + '"]');
                row.find('.split-chk').prop('checked', weighCount(button.data(col)) >= 2);
                // PC, THT: ô Song song / Nối tiếp theo danh mục (thiếu dữ liệu = song song)
                const modeField = row.data('mode-field');
                if (modeField) {
                    const par = String(button.attr('data-' + modeField) ?? '1') !== '0';
                    row.find('input[name="' + modeField + '"][value="' + (par ? '1' : '0') + '"]').prop('checked', true);
                }
                row.find('.weigh-names-box').empty().attr('data-names', button.attr('data-' + col + '_names') || '');
                renderSplitNames(row);
            });
            setCheckboxAndRatio('forming', button.data('forming'));
            setCheckboxAndRatio('coating', button.data('coating'));




            modal.find('input[name="quarantine_time_unit"]')
                .prop('checked', button.data('quarantine_time_unit')) // set trạng thái checkbox gốc
                .bootstrapSwitch('state', button.data('quarantine_time_unit'));


            // Biệt trữ từng công đoạn và biệt trữ tổng độc lập nhau: nạp đủ giá trị cả hai.
            // Việc mở/khoá từng ô do updateInputs() của #update_modal đảm nhiệm (chạy ở shown.bs.modal).
            modal.find('input[name="quarantine_weight"]').val(button.data('quarantine_weight'));
            modal.find('input[name="quarantine_preparing"]').val(button.data('quarantine_preparing'));
            modal.find('input[name="quarantine_dry_granule"]').val(button.data('quarantine_dry_granule'));
            modal.find('input[name="quarantine_blending"]').val(button.data('quarantine_blending'));
            modal.find('input[name="quarantine_forming"]').val(button.data('quarantine_forming'));
            modal.find('input[name="quarantine_coating"]').val(button.data('quarantine_coating'));

            modal.find('input[name="quarantine_total"]').val(button.data('quarantine_total') || 0);
            modal.find('input[name="quarantine_total_checked"]')
                .prop('checked', button.data('quarantine_total') > 0);

        });


        // [Chấp nhận] danh mục BTP (gắn qua document để chạy cả ở các trang sau của DataTable)
        $(document).on('submit', '.form-approve', function(e) {
            e.preventDefault();
            const form = this;
            const name = $(form).find('button[type="submit"]').data('name');
            Swal.fire({
                title: 'Chấp nhận danh mục BTP?',
                html: 'Đã kiểm tra danh mục <b>' + $('<div>').text(name).html() +
                    '</b>.<br>Sau khi Chấp nhận, danh mục được dùng để tạo mã TP, thêm lô và Gửi kế hoạch.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Chấp nhận',
                cancelButtonText: 'Huỷ'
            }).then(function(result) {
                if (result.isConfirmed) form.submit();
            });
        });

        $('.form-deActive').on('submit', function(e) {
            e.preventDefault(); // chặn submit mặc định
            const form = this;
            const productName = $(form).find('button[type="submit"]').data('name');
            const active = $(form).find('button[type="submit"]').data('type');

            let title = 'Bạn chắc chắn muốn vô hiệu hóa danh mục?'
            if (!active) {
                title = 'Bạn chắc chắn muốn phục hồi danh mục?'
            }

            // Vô hiệu hóa bắt buộc nhập lý do (lưu vào change_reason, xem ở Lịch Sử); phục hồi thì không cần
            const reasonOptions = active ? {
                input: 'textarea',
                inputLabel: 'Lý do vô hiệu hóa *',
                inputPlaceholder: 'Nhập lý do vô hiệu hóa danh mục...',
                inputAttributes: { maxlength: 480 },
                inputValidator: (value) => !value || !value.trim() ? 'Vui lòng nhập lý do vô hiệu hóa.' : undefined
            } : {};

            Swal.fire({
                title: title,
                text: ` ${productName}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Hủy',
                ...reasonOptions
            }).then((result) => {
                if (result.isConfirmed) {
                    $(form).find('input[name="deactive_reason"]').val(active ? result.value.trim() : '');
                    form.submit(); // chỉ submit sau khi xác nhận
                }
            });
        });

        $('#data_table_intermediate_category').DataTable({
            paging: true,
            lengthChange: true,
            searching: true,
            ordering: true,
            // Cột công đoạn / nút thao tác không sắp xếp (bớt mũi tên, bảng gọn hơn)
            columnDefs: [{ orderable: false, targets: 'no-sort' }],
            info: true,
            autoWidth: false,
            pageLength: 10,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "Tất cả"]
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
            infoCallback: function(settings, start, end, max, total, pre) {
                // Đếm số bản ghi active = 1 và active = 0
                let activeCount = 0;
                let inactiveCount = 0;

                // lấy toàn bộ data trong DataTable
                settings.aoData.forEach(function(row) {
                    // row._aData là dữ liệu thô của từng <tr>
                    // bạn có thể dựa vào class text-success / text-danger hoặc thêm 1 cột hidden active
                    const td = $(row.anCells[1]); // cột thứ 2 là intermediate_code
                    if (td.hasClass('text-success')) {
                        activeCount++;
                    } else if (td.hasClass('text-danger')) {
                        inactiveCount++;
                    }
                });

                return pre + ` (Đang hiệu lực: ${activeCount}, Vô hiệu: ${inactiveCount})`;
            }
        });

        // Bind uỷ quyền qua document: DataTables chỉ giữ các dòng của trang hiện tại trong DOM,
        // bind trực tiếp $('.btn-create-bom') sau khi khởi tạo bảng sẽ bỏ sót nút ở trang 2 trở đi
        // và product_caterogy_id không được gán -> lưu vào bom_item bị NULL.
        $(document).on('click', '.btn-create-bom', function() {
            const button = $(this);
            const modal = $('#createBOMModal');
            const product_caterogy_id = $(this).data('id')
            // Gán dữ liệu vào input
            modal.find('#product_caterogy_id').val(button.data('id'));
            modal.find('#recipe_i_title').val(button.data('product_name'));

            const history_modal = modal.find('#data_table_create_recipe_body')


            // const create_recip_modal = $('#data_table_create_recipe_body')
            // // Xóa dữ liệu cũ
            history_modal.empty();

            // Gọi Ajax lấy dữ liệu history
            $.ajax({
                url: "{{ route('pages.category.intermediate.recipe') }}",
                type: 'post',
                data: {
                    IsHypothesis: 1,
                    product_caterogy_id: product_caterogy_id,
                    mat_par_type: 0,
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {

                    // Chưa có công thức giả định thì để bảng trống cho người dùng nhập mới,
                    // không chèn dòng thông báo vì lúc lưu nó cũng bị gom vào danh sách nguyên liệu.
                    if (res.length > 0) {

                        res.forEach((item, index) => {
                            let code = item.MatID ?? '';
                            let name = item.MaterialName ?? '';
                            let qty = item.MatQty ?? '';
                            let uom = item.uom ?? '';

                            history_modal.append(`
                                <tr>
                                    <td>${index + 1}</td>

                                    <td>
                                        <input type="text" 
                                            class="form-control code" 
                                            value="${code}">
                                    </td>

                                    <td>
                                        <input type="text" 
                                            class="form-control name" 
                                            value="${name}">
                                    </td>

                                    <td>
                                        <input type="number" 
                                            step="0.001"
                                            class="form-control qty" 
                                            value="${qty}">
                                    </td>

                                    <td>
                                        <input type="text" 
                                            class="form-control uom" 
                                            value="${uom}">
                                    </td>

                                    <td>
                                        <button type="button" 
                                                class="btn btn-danger btn-sm btn_remove">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            `);

                        });

                    }
                },
                error: function() {
                    history_modal.append(
                        `<tr><td colspan="6" class="text-center text-danger">Lỗi tải dữ liệu</td></tr>`
                    );
                }
            });


        });

    });

    $(document).on('click', '.btn-recipe', function() {

        const history_modal = $('#data_table_recipe_body');
        const intermediate_code = $(this).data('intermediate_code');
        const product_name = $(this).data('product_name');
        const IsHypothesis = $(this).data('is_hypothesis');
        const product_caterogy_id = $(this).data('id');

        $('#recipe_intermediate_code').text(`${intermediate_code} - ${product_name}`);

        history_modal.empty();

        $.ajax({
            url: "{{ route('pages.category.intermediate.recipe') }}",
            type: 'post',
            data: {
                IsHypothesis: IsHypothesis,
                product_caterogy_id: product_caterogy_id,
                intermediate_code: intermediate_code,
                mat_par_type: 0,
                _token: "{{ csrf_token() }}"
            },
            success: function(res) {
                console.log(res);

                if (res.length === 0) {
                    history_modal.append(
                        `<tr><td colspan="5" class="text-center">Không có công thức</td></tr>`
                    );
                } else {

                    res.forEach((item, index) => {
                        history_modal.append(`
                            <tr>
                                <td>${index + 1}</td>
                                <td>${item.MatID ?? ''}</td>
                                <td>${item.MaterialName ?? ''}</td>
                                <td style="text-align:center">
                                    ${
                                        item.MatQty != null
                                        ? Number(item.MatQty).toLocaleString(undefined, {
                                            minimumFractionDigits: 0,
                                            maximumFractionDigits: 3
                                        })
                                        : ''
                                    }
                                </td>
                                <td style="text-align:center">${item.uom ?? ''}</td>
                                <td>${Math.round(item.Revno1 ?? 0)}</td>
                            </tr>
                        `);
                    });

                }
            }
        });

    });
</script>





<script>
    $(document).ready(function() {
        // Nhãn Phân loại sản phẩm (App\Support\ProductGroup::label) cho bảng Lịch sử
        const PRODUCT_GROUP_LABELS = @json(collect(\App\Support\ProductGroup::GROUPS)->mapWithKeys(fn ($n, $g) => [$g => \App\Support\ProductGroup::label($g)]));

        function esc(v) {
            return $('<div>').text(v === null || v === undefined ? '' : v).html();
        }

        // Số từ DB có thể về dạng "20.0" -> bỏ số 0 thừa; null/rỗng -> ''
        function num(v) {
            if (v === null || v === undefined || v === '') return '';
            var n = Number(v);
            return isNaN(n) ? esc(v) : String(n);
        }

        // Ô công đoạn: tỷ lệ ở trên, thời gian biệt trữ ở dưới. Công đoạn không có (0) thì để "—".
        function stepCell(ratio, quarantine, unit, extra) {
            if (ratio === null || ratio === undefined || ratio === '' || String(ratio) === '0') {
                return '<td class="text-center align-middle text-muted">—</td>';
            }
            var html = '<div>' + esc(ratio) + '</div>';
            if (num(quarantine) !== '') {
                html += '<small class="text-primary">BT: ' + num(quarantine) + ' ' + unit + '</small>';
            }
            if (extra) {
                html += extra;
            }
            return '<td class="text-center align-middle">' + html + '</td>';
        }

        function buildRow(item, activeText, rowStyle) {
            var unit = item.quarantine_time_unit == 1 ? 'ngày' : 'giờ';
            var dryGranule = num(item.quarantine_dry_granule) !== '' ?
                '<br><small class="text-primary">Cốm SHK: ' + num(item.quarantine_dry_granule) + ' ' + unit + '</small>' :
                '';
            var total = Number(item.quarantine_total) > 0 ? num(item.quarantine_total) + ' ' + unit : '';

            var html = '<tr' + (rowStyle ? ' style="' + rowStyle + '"' : '') + '>';
            html += '<td class="text-center align-middle">' + esc(item.updated_at || item.created_at) + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.created_by || item.prepareBy || item.prepared_by) + '</td>';
            html += '<td class="text-center align-middle">' + activeText + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.product_name) + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.intermediate_code) + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.dosage_name) + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.pharmacist_name) + '</td>';
            html += '<td class="text-center align-middle">' + String(item.product_group || '').split(',').filter(Boolean)
                .map(g => esc(PRODUCT_GROUP_LABELS[g] || '')).join('<br>') + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.batch_size) + ' ' + esc(item.unit_batch_size) + '</td>';
            html += '<td class="text-center align-middle">' + esc(item.batch_qty) + ' ' + esc(item.unit_batch_qty) + '</td>';
            html += '<td class="text-center align-middle">' + (item.quarantine_time_unit == 1 ? 'Ngày' : 'Giờ') + '</td>';
            html += stepCell(item.weight_1, item.quarantine_weight, unit);
            html += stepCell(item.prepering, item.quarantine_preparing, unit, dryGranule);
            html += stepCell(item.blending, item.quarantine_blending, unit);
            html += stepCell(item.forming, item.quarantine_forming, unit);
            html += stepCell(item.coating, item.quarantine_coating, unit);
            html += '<td class="text-center align-middle">' + total + '</td>';
            html += '<td class="text-left align-middle" style="min-width: 220px; white-space: normal;">' + esc(item.change_reason) + '</td>';
            // Chấp nhận danh mục (IntermediateApproval): dòng cũ trước 10/12/2026 không có người chấp nhận
            var approval = item.approved == 0 ? '<span class="badge badge-warning">Chờ chấp nhận</span>' :
                (item.approved_by ? esc(item.approved_by) + '<br><small class="text-muted">' + esc(item.approved_at) + '</small>' : '');
            html += '<td class="text-center align-middle">' + approval + '</td>';
            html += '</tr>';
            return html;
        }

        $(document).on('click', '.btn-history', function() {
            var id = $(this).data('id');
            $.ajax({
                url: "{{ route('pages.category.intermediate.history') }}",
                type: "GET",
                data: {
                    category_id: id
                },
                success: function(res) {
                    var tbody = $('#data_table_history_body');
                    tbody.empty();
                    var current = res.current;
                    if (current) {
                        var activeText = '';
                        if (current.active !== null && current.active !== undefined) {
                            activeText = (current.active == 1 || current.active === true ||
                                current.active === '1') ? 'Hiện hành' : 'Hết hiệu lực';
                        }
                        tbody.append(buildRow(current, activeText,
                            'background-color: #e8f4f8; font-weight: bold;'));
                    }

                    if (res.history.length === 0) {
                        tbody.append(
                            '<tr><td colspan="100%" class="text-center align-middle">Chưa có lịch sử thay đổi</td></tr>'
                        );
                    } else {
                        res.history.forEach(function(item) {
                            tbody.append(buildRow(item, 'Hết hiệu lực'));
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
