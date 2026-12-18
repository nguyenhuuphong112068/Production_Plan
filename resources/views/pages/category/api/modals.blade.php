{{-- Danh Mục › API: modal Khai báo nhóm / BTP sử dụng / Lịch sử + script trang (17/12/2026) --}}
<style>
    .api-modal .modal-header { background: #f3f8fe; }
    .api-modal .pg-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: .74rem; font-weight: 600;
        line-height: 1.45; border: 1px solid transparent; margin: 1px 2px 1px 0; white-space: nowrap; }
    .api-modal .pg-badge .pg-no { opacity: .7; margin-right: 3px; }
    .api-modal .pg-1 { background: #fdecec; color: #a61b1b; border-color: #f6c7c7; }
    .api-modal .pg-2 { background: #eaf4ff; color: #1b5fae; border-color: #c4dcf6; }
    .api-modal .pg-3 { background: #fff4e5; color: #a3570c; border-color: #f6d6ab; }
    .api-modal .pg-4 { background: #ebf7ef; color: #1c7a3e; border-color: #c3e6cf; }
    .api-modal .pg-5 { background: #f3edfd; color: #6b35b8; border-color: #dccbf7; }
    .api-modal .pg-none { color: #b4bcc7; }
    .api-modal .pg-warn { color: #a3570c; font-size: .75rem; font-weight: 600; white-space: nowrap; }
    /* bootstrap.min.css của trang chưa có .modal-xl */
    .api-modal .modal-xl { max-width: min(1200px, 96vw); }
    .api-modal table { font-size: .84rem; }
    .api-modal table th { background: #f5f7fa; white-space: nowrap; }
    #api-modal-targets { max-height: 140px; overflow-y: auto; font-size: .85rem; background: #fafbfc; border: 1px solid #e3e6ea;
        border-radius: .35rem; padding: .4rem .6rem; }
    #api-siblings-list { max-height: 150px; overflow-y: auto; font-size: .82rem; margin: .3rem 0 0 1.6rem; }
</style>

{{-- Khai báo nhóm: 1 mã (nút Khai báo) hoặc nhiều mã (ô chọn + nút Khai báo nhóm) --}}
<div class="modal fade api-modal" id="api_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form method="POST" action="{{ route('pages.category.api.update') }}" id="api-form" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Khai báo nhóm API</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="api-modal-ids"></div>
                <input type="hidden" name="update_note" id="api-update-note" value="1">

                <label class="mb-1">Mã API</label>
                <div id="api-modal-targets" class="mb-3"></div>

                <div class="form-group">
                    <label>Nhóm <small class="text-muted">(chọn 1 nhóm, hoặc 2 nhóm N1 + N2 / N2 + N3; N4, N5 chỉ chọn một mình; để trống = Chưa phân loại)</small></label>
                    <select name="product_group[]" id="api-group-select" class="form-control" multiple data-placeholder="--- Chưa phân loại ---">
                        @foreach (\App\Support\ProductGroup::GROUPS as $id => $name)
                            <option value="{{ $id }}">Nhóm {{ $id }}: {{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" id="api-siblings-box" style="display:none">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="api-apply-siblings">
                        <label class="custom-control-label" for="api-apply-siblings">
                            Áp dụng cho cả <b id="api-siblings-count">0</b> mã khác cùng hoạt chất <b id="api-siblings-name"></b>
                        </label>
                    </div>
                    <div id="api-siblings-list"></div>
                </div>

                <div class="form-group" id="api-note-box">
                    <label>Ghi chú</label>
                    <input type="text" name="note" id="api-note" class="form-control" maxlength="500" placeholder="VD: PDE theo báo cáo ...">
                </div>

                <div class="form-group mb-0">
                    <label>Lý do thay đổi <small class="text-muted">(bắt buộc khi đổi nhóm của mã đã khai báo)</small></label>
                    <textarea name="change_reason" id="api-reason" class="form-control" rows="2" maxlength="500"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-success" id="api-save-btn"><i class="fas fa-save mr-1"></i> Lưu</button>
            </div>
        </form>
    </div>
</div>

{{-- BTP đang dùng một mã API --}}
<div class="modal fade api-modal" id="api_usage_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="api-usage-title">BTP sử dụng</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr>
                            <th>STT</th><th>Mã BTP</th><th>Tên Sản Phẩm</th><th>PX</th><th>Version</th><th>Công Đoạn</th>
                            <th class="text-right">Lượng</th><th>Phân Loại Sản Phẩm</th><th>Trạng Thái</th>
                        </tr>
                    </thead>
                    <tbody id="api-usage-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Lịch sử một mã API --}}
<div class="modal fade api-modal" id="api_history_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="api-history-title">Lịch sử</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Đóng"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                        <tr><th>Thời Gian</th><th>Người</th><th>Loại</th><th>Nhóm Cũ</th><th>Nhóm Mới</th><th>Ghi Chú / Chi Tiết</th><th>Lý Do</th></tr>
                    </thead>
                    <tbody id="api-history-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/vendor/jquery-1.12.4.min.js') }}"></script>
<script src="{{ asset('js/popper.min.js') }}"></script>
<script src="{{ asset('js/bootstrap.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('js/category-catalog.js') }}?v=20261210"></script>

@if (session('error'))
    <script>Swal.fire('Lỗi', @json(session('error')), 'error');</script>
@endif
@if (session('success'))
    <script>Swal.fire({ title: 'Thành công!', text: @json(session('success')), icon: 'success', timer: 2500, showConfirmButton: false });</script>
@endif
@if ($errors->any())
    <script>Swal.fire('Lỗi', @json(implode("\n", $errors->all())), 'error');</script>
@endif

<script>
    $(function() {
        document.body.style.overflowY = 'auto';

        const GROUPS = @json(\App\Support\ProductGroup::GROUPS);
        const USAGE = @json((object) $usage);
        const SIBLINGS = @json((object) $siblings);
        const HISTORY_URL = @json(route('pages.category.api.history'));
        const SYNC_URL = @json(route('pages.category.api.sync'));
        const CSRF = $('meta[name="csrf-token"]').attr('content');

        const esc = (v) => $('<div>').text(v == null ? '' : String(v)).html();
        const parseGroups = (v) => String(v ?? '').split(',').map(s => s.trim()).filter(Boolean);
        const badges = (ids) => ids.length
            ? ids.map(g => '<span class="pg-badge pg-' + g + '"><span class="pg-no">N' + g + '</span>' + esc(GROUPS[g]) + '</span>').join('')
            : '<span class="pg-none">Chưa phân loại</span>';

        const table = $('#api_table').DataTable({
            paging: true,
            pageLength: 25,
            lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'Tất cả']],
            ordering: true,
            order: [[$('#api-check-all').length ? 1 : 0, 'asc']],
            columnDefs: [{ orderable: false, targets: 'no-sort' }],
            autoWidth: false,
            language: {
                search: 'Tìm kiếm:',
                lengthMenu: 'Hiển thị _MENU_ dòng',
                info: 'Hiển thị _START_ đến _END_ của _TOTAL_ mã',
                infoEmpty: 'Không có mã nào',
                infoFiltered: '(lọc từ _MAX_ mã)',
                zeroRecords: 'Không có mã API phù hợp',
                paginate: { previous: 'Trước', next: 'Sau' }
            }
        });

        // ---- Chọn nhiều mã (mọi trang đang lọc) ----
        function refreshChecked() {
            const n = table.$('.api-check:checked').length;
            $('#api-checked-count').text(n);
            $('#api-bulk-btn').prop('disabled', n === 0);
        }
        $('#api_table').on('change', '.api-check', refreshChecked);
        $('#api-check-all').on('change', function() {
            $(table.rows({ search: 'applied' }).nodes()).find('.api-check').prop('checked', this.checked);
            refreshChecked();
        });

        // ---- Modal khai báo ----
        const $modal = $('#api_modal');
        const $select = $('#api-group-select');
        $select.select2({
            theme: 'bootstrap4', width: '100%', placeholder: $select.data('placeholder'),
            closeOnSelect: false, dropdownParent: $modal
        });

        // Nhóm xung đột (ProductGroup::CONFLICTS, 17/12/2026, server kiểm tra lại): N4 / N5 đứng một mình,
        // N3 không đi cùng N1 / N2. Chọn 1 nhóm -> tự bỏ các nhóm xung đột với nó.
        const CONFLICTS = @json(collect(\App\Support\ProductGroup::CONFLICTS)->map(fn ($ids) => array_map('strval', $ids)));
        $select.on('select2:select', function(e) {
            const picked = String(e.params.data.id);
            const val = ($select.val() || []).map(String);
            const clash = CONFLICTS[picked] || [];
            const next = val.filter(v => !clash.includes(v));
            if (next.length !== val.length) {
                $select.val(next).trigger('change');
            }
        });

        let current = []; // [{id, mat, name, groups}]
        let siblings = [];

        function openModal(items, presetGroups) {
            current = items;
            const single = items.length === 1;
            $('#api-modal-ids').empty();
            $('#api-modal-targets').html(items.map(it =>
                '<div><b>' + esc(it.mat) + '</b> ' + esc(it.name)
                + (it.mfg ? ' <small class="text-muted">· ' + esc(it.mfg) + '</small>' : '')
                + ' &nbsp;' + badges(it.groups) + '</div>').join(''));
            $select.val(presetGroups ?? (single ? items[0].groups : [])).trigger('change');
            $('#api-reason').val('');
            $('#api-update-note').val(single ? 1 : 0);
            $('#api-note').val(single ? (items[0].note || '') : '');
            $('#api-note-box').toggle(single);

            siblings = single ? (SIBLINGS[items[0].id] || []) : [];
            $('#api-siblings-box').toggle(siblings.length > 0);
            if (siblings.length) {
                $('#api-siblings-count').text(siblings.length);
                $('#api-siblings-name').text('"' + (items[0].apiName || '') + '"');
                $('#api-siblings-list').html(siblings.map(s =>
                    '<div>' + esc(s.mat_id) + ' ' + esc(s.label)
                    + (s.mfg ? ' <small class="text-muted">· ' + esc(s.mfg) + '</small>' : '') + ' ' + badges(s.groups)
                    + (s.used ? '' : ' <small class="text-muted">(không dùng trong BTP)</small>') + '</div>').join(''));
                // Chọn sẵn khi các mã cùng hoạt chất đều chưa phân loại (không ghi đè nhóm đã khai báo)
                $('#api-apply-siblings').prop('checked', siblings.every(s => !s.groups.length));
            }
            $modal.modal('show');
        }

        function rowItem($btn) {
            return {
                id: Number($btn.data('id')),
                mat: String($btn.attr('data-mat')),
                name: String($btn.attr('data-name') || ''),
                mfg: $btn.attr('data-mfg') || '',
                note: $btn.attr('data-note') || '',
                groups: parseGroups($btn.attr('data-groups')),
                apiName: $btn.attr('data-api') || ''
            };
        }

        $('#api_table').on('click', '.btn-edit', function() {
            openModal([rowItem($(this))]);
        });
        $('#api_table').on('click', '.api-apply-hint', function() {
            const $btn = $(this).closest('tr').find('.btn-edit');
            openModal([rowItem($btn)], parseGroups($(this).attr('data-groups')));
        });
        $('#api-bulk-btn').on('click', function() {
            const items = table.$('.api-check:checked').map(function() {
                return rowItem($(this).closest('tr').find('.btn-edit'));
            }).get();
            if (items.length) openModal(items);
        });

        $('#api-form').on('submit', function(e) {
            const ids = current.map(it => it.id);
            let targets = current.slice();
            if ($('#api-siblings-box').is(':visible') && $('#api-apply-siblings').is(':checked')) {
                siblings.forEach(s => { ids.push(s.id); targets.push({ groups: s.groups }); });
            }
            const chosen = ($select.val() || []).slice().sort().join(',');
            const needReason = targets.some(t => t.groups.length && t.groups.slice().sort().join(',') !== chosen);
            if (needReason && !$('#api-reason').val().trim()) {
                e.preventDefault();
                Swal.fire('Thiếu lý do', 'Có mã đã được khai báo nhóm trước đó: vui lòng nhập lý do thay đổi.', 'warning');
                return;
            }
            $('#api-modal-ids').html(ids.map(id => '<input type="hidden" name="ids[]" value="' + id + '">').join(''));
            $('#api-save-btn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang lưu...');
        });

        // ---- BTP sử dụng ----
        $('#api_table').on('click', '.btn-usage', function() {
            const mat = String($(this).attr('data-mat'));
            const rows = USAGE[mat] || [];
            $('#api-usage-title').text('BTP dùng mã ' + mat + ' (' + rows.length + ')');
            $('#api-usage-body').html(rows.map((r, i) => '<tr>'
                + '<td>' + (i + 1) + '</td>'
                + '<td><a href="' + @json(route('pages.category.api.list')) + '?btp=' + encodeURIComponent(r.code) + '">' + esc(r.code) + '</a></td>'
                + '<td>' + esc(r.name) + '</td><td>' + esc(r.dept) + '</td><td>' + esc(r.revision) + '</td>'
                + '<td>' + esc(r.stage) + '</td><td class="text-right">' + esc(r.qty) + '</td>'
                + '<td>' + (r.groups.length ? badges(r.groups.map(String)) : '')
                + (r.unclassified ? ' <span class="pg-warn">⚠ ' + r.unclassified + ' API chưa phân loại</span>' : '') + '</td>'
                + '<td>' + (r.active ? '<span class="text-success">Hiệu lực</span>' : '<span class="text-danger">Vô hiệu</span>') + '</td>'
                + '</tr>').join('') || '<tr><td colspan="9" class="text-center text-muted">Không có BTP</td></tr>');
            $('#api_usage_modal').modal('show');
        });

        // ---- Lịch sử ----
        $('#api_table').on('click', '.btn-history', function() {
            const mat = String($(this).attr('data-mat'));
            $('#api-history-title').text('Lịch sử mã ' + mat);
            $('#api-history-body').html('<tr><td colspan="7" class="text-center text-muted">Đang tải...</td></tr>');
            $('#api_history_modal').modal('show');
            $.getJSON(HISTORY_URL, { id: $(this).data('id') }).done(function(res) {
                const rows = res.history || [];
                $('#api-history-body').html(rows.map(h => '<tr>'
                    + '<td class="text-nowrap">' + esc(h.at) + '</td><td>' + esc(h.by) + '</td><td class="text-nowrap">' + esc(h.action) + '</td>'
                    + '<td>' + (h.group_changed ? esc(h.old.join(', ') || 'Chưa phân loại') : '') + '</td>'
                    + '<td>' + (h.group_changed ? '<b>' + esc(h.new.join(', ') || 'Chưa phân loại') + '</b>' : (h.action === 'Khai báo nhóm' ? esc(h.new.join(', ')) : '')) + '</td>'
                    + '<td>' + esc(h.detail || h.note || '') + '</td><td>' + esc(h.reason || '') + '</td>'
                    + '</tr>').join('') || '<tr><td colspan="7" class="text-center text-muted">Chưa có lịch sử</td></tr>');
            }).fail(function() {
                $('#api-history-body').html('<tr><td colspan="7" class="text-center text-danger">Không tải được lịch sử</td></tr>');
            });
        });

        // ---- Đồng bộ MMS ----
        $('#api-sync-btn').on('click', function() {
            Swal.fire({ title: 'Đang đồng bộ từ MMS...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.ajax({ url: SYNC_URL, method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF }, dataType: 'json' })
                .done(function(res) {
                    const s = res.summary || {};
                    const unc = Object.keys(s.unclassified_links || {});
                    const html = '<div class="text-left" style="font-size:.9rem">'
                        + '<div>Mã API trên MMS: <b>' + s.ra_total + '</b> (mới ' + s.ra_new + ', thay đổi ' + s.ra_changed + ', không còn ' + s.ra_missing + ')</div>'
                        + '<div>Công thức NL: <b>' + s.bom_total + '</b> (mới ' + s.bom_new + ', đổi ' + s.bom_changed + ', bỏ ' + s.bom_removed + ')</div>'
                        + ((s.bom_changed_list || []).length ? '<div class="mt-2"><b>Công thức đổi:</b><br>' + s.bom_changed_list.slice(0, 15).map(c =>
                            esc(c.prd_id) + ': Ver. ' + esc(c.from) + ' → ' + esc(c.to)
                            + (c.added.length ? ' · thêm ' + esc(c.added.join(', ')) : '')
                            + (c.removed.length ? ' · bỏ ' + esc(c.removed.join(', ')) : '')).join('<br>') + '</div>' : '')
                        + (unc.length ? '<div class="mt-2 text-warning"><b>API chưa phân loại vừa vào công thức BTP:</b> ' + esc(unc.join(', ')) + '</div>' : '')
                        + '</div>';
                    Swal.fire({ icon: 'success', title: 'Đã đồng bộ MMS', html: html }).then(() => location.reload());
                })
                .fail(function(xhr) {
                    Swal.fire('Không đồng bộ được', (xhr.responseJSON && xhr.responseJSON.message) || ('Lỗi ' + xhr.status), 'error');
                });
        });
    });
</script>
