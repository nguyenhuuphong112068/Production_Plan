@php
    $currentProduction = session('user')['production_code'] ?? null;
    $weekday = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
@endphp

<style>
    .ode-table th, .ode-table td { vertical-align: middle !important; }
    .ode-table th.ode-current { background: #fff3cd; }
    .ode-table td.ode-current { background: #fffbea; }
    .ode-table tr.ode-past td { color: #999; }
    .ode-table td.ode-working { background: #d4edda !important; }
    .ode-cell { min-width: 110px; }
    .ode-note { display: block; font-size: 11px; color: #555; line-height: 1.2; margin-top: 2px; }
    .ode-cell input[type=checkbox] { width: 18px; height: 18px; cursor: pointer; }
</style>

<div class="content-wrapper">
    <div class="card">
        <div class="card-header mt-4">
            <h3 class="card-title text-uppercase text-bold mb-0">Ngày Làm Việc Ngoại Lệ Theo Phân Xưởng</h3>
        </div>

        <div class="card-body">
            @unless ($hasTable)
                <div class="alert alert-danger">
                    Chưa có bảng <b>off_days_exception</b>. Chạy file <code>database/sql/2026_12_15_off_days_exception.sql</code> trên CSDL rồi tải lại trang.
                </div>
            @endunless

            <div class="alert alert-info py-2 mb-3" style="font-size: 14px;">
                Danh sách là các <b>ngày nghỉ công ty</b> (đồng bộ tự động từ eO2). Tick ô của phân xưởng nào thì
                phân xưởng đó <b>đi làm</b> ngày hôm đó: Lịch Sản Xuất của phân xưởng không tô nền ngày nghỉ,
                Sắp Lịch Tự Động / kéo thả / tịnh tuyến / gợi ý lịch được xếp lô vào ngày này.
                Ngày nhận hàng kho, hồ sơ KCS, báo cáo vẫn theo lịch nghỉ công ty.
                Thay đổi có tác dụng khi mở lại (F5) Lịch Sản Xuất.
            </div>

            <form method="GET" class="form-inline mb-2" id="ode-filter">
                <div class="custom-control custom-checkbox mr-4">
                    <input type="checkbox" class="custom-control-input" id="ode-past" name="past" value="1" {{ $showPast ? 'checked' : '' }}
                        onchange="this.form.submit()">
                    <label class="custom-control-label" for="ode-past">Hiện ngày đã qua</label>
                </div>
                <input type="hidden" name="hide_sunday" value="0">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="ode-sunday" name="hide_sunday" value="1" {{ $hideSunday ? 'checked' : '' }}
                        onchange="this.form.submit()">
                    <label class="custom-control-label" for="ode-sunday">Ẩn Chủ nhật (trừ ngày đã có phân xưởng đi làm)</label>
                </div>
            </form>

            <table class="table table-bordered table-sm text-center ode-table">
                <thead style="position: sticky; top: 60px; background-color: white; z-index: 1020">
                    <tr>
                        <th style="width: 50px">STT</th>
                        <th style="width: 140px">Ngày nghỉ</th>
                        <th>Lý do (eO2)</th>
                        @foreach ($productions as $code => $label)
                            <th class="{{ $code === $currentProduction ? 'ode-current' : '' }}">
                                {{ $label }} đi làm
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        @php $d = \Carbon\Carbon::parse($row->date); @endphp
                        <tr class="{{ $row->past ? 'ode-past' : '' }}">
                            <td>{{ $i + 1 }}</td>
                            <td class="text-left">
                                <b>{{ $weekday[$d->dayOfWeek] }}</b> {{ $d->format('d/m/Y') }}
                            </td>
                            <td class="text-left">{{ $row->reason }}</td>
                            @foreach ($productions as $code => $label)
                                @php $ex = $row->cells[$code]; @endphp
                                <td class="ode-cell {{ $code === $currentProduction ? 'ode-current' : '' }} {{ $ex ? 'ode-working' : '' }}"
                                    title="{{ $ex ? 'Cập nhật: ' . $ex->created_by . ' ' . \Carbon\Carbon::parse($ex->updated_at ?? $ex->created_at)->format('d/m/Y H:i') : '' }}">
                                    @if ($canEdit)
                                        <input type="checkbox" class="ode-toggle" data-date="{{ $row->date }}"
                                            data-date-text="{{ $d->format('d/m/Y') }}" data-production="{{ $code }}"
                                            data-label="{{ $label }}" {{ $ex ? 'checked' : '' }}>
                                    @elseif ($ex)
                                        <i class="fas fa-check text-success"></i>
                                    @endif
                                    <span class="ode-note">{{ $ex->note ?? '' }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + count($productions) }}" class="text-muted">Không có ngày nghỉ công ty trong khoảng đang xem.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script>
    (function() {
        document.body.style.overflowY = 'auto';
        const url = @json(route('pages.materData.offDaysException.toggle'));
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        async function save(box, working, note) {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ off_date: box.dataset.date, deparment_code: box.dataset.production, working: working ? 1 : 0, note: note }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || ('Lỗi ' + res.status));
            }
            return data;
        }

        document.querySelectorAll('.ode-toggle').forEach(box => {
            box.addEventListener('change', async () => {
                const cell = box.closest('td');
                const noteEl = cell.querySelector('.ode-note');
                const working = box.checked;
                let note = null;

                if (working) {
                    const r = await Swal.fire({
                        title: box.dataset.label + ' đi làm ngày ' + box.dataset.dateText + '?',
                        input: 'text',
                        inputLabel: 'Lý do (không bắt buộc)',
                        inputPlaceholder: 'VD: Làm bù, tăng ca...',
                        showCancelButton: true,
                        confirmButtonText: 'Lưu',
                        cancelButtonText: 'Hủy',
                    });
                    if (!r.isConfirmed) {
                        box.checked = false;
                        return;
                    }
                    note = (r.value || '').trim() || null;
                }

                box.disabled = true;
                try {
                    const data = await save(box, working, note);
                    cell.classList.toggle('ode-working', data.working);
                    noteEl.textContent = data.working ? (data.note || '') : '';
                    cell.title = data.working ? ('Cập nhật: ' + data.created_by + ' ' + data.updated_at) : '';
                } catch (e) {
                    box.checked = !working;
                    Swal.fire({ icon: 'error', title: 'Không lưu được', text: e.message });
                } finally {
                    box.disabled = false;
                }
            });
        });
    })();
</script>
