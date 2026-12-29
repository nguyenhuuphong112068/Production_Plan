{{-- JS thao tác trên card phòng: Nhận phòng (modal _receive_modal) / Trả phòng. Include trong callback DOMContentLoaded,
     sau _live_js. Trang include phải định nghĩa: R (plans, receive, release, receiveCleaning, history), afterRender(), refreshBoard(force). --}}
            let ctx = null; // card phòng đang thao tác
            let busy = false;

            function replaceCard(html) {
                if (!html) return;
                const $new = $($.parseHTML(html.trim())).filter('.exec-room-col');
                $('#' + $new.attr('id')).replaceWith($new);
                afterRender();
            }

            /* ---------- Gửi thao tác ---------- */
            // Hộp chờ trong lúc server xử lý (Trả phòng có thể chạy tịnh tuyến lịch, mất vài giây); phản hồi về thì Swal mới thay thế
            const LOADING_TEXT = {
                [R.receive]: ['Đang nhận phòng...', 'Đang ghi giờ nhận phòng'],
                [R.release]: ['Đang xử lý dời lịch...', 'Đang trả phòng và tịnh tuyến lại lịch lý thuyết (nếu đang bật), vui lòng chờ'],
                [R.receiveCleaning]: ['Đang nhận phòng vệ sinh...', 'Đang ghi giờ bắt đầu vệ sinh'],
                [R.changeProduct]: ['Đang đổi sản phẩm...', 'Đang chuyển giờ nhận phòng sang lô mới'],
                [R.undo]: ['Đang hoàn tác...', 'Đang khôi phục trạng thái phòng và lịch đã dời (nếu có), vui lòng chờ'],
            };

            function send(url, data, $modal) {
                if (busy) return;
                busy = true;
                const $btn = $modal ? $modal.find('.js-submit').prop('disabled', true) : $();
                const [loadingTitle, loadingText] = LOADING_TEXT[url] || ['Đang xử lý...', ''];
                Swal.fire({
                    title: loadingTitle,
                    text: loadingText,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                        url,
                        type: 'POST',
                        data: Object.assign({
                            room_id: ctx.room_id
                        }, data)
                    })
                    .done(res => {
                        replaceCard(res.html);
                        (res.extra || []).forEach(replaceCard); // khu ĐGTC Nhận / Trả phòng theo ĐGSC
                        if ($modal) $modal.modal('hide');
                        if (res.reroute) return showReroute(res);
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            titleText: res.message,
                            timer: 3000,
                            showConfirmButton: false
                        });
                    })
                    .fail(xhr => {
                        const res = xhr.responseJSON || {};
                        // 409: phòng vừa bị người khác đổi trạng thái → thay card mới, đóng modal
                        if (res.html) {
                            replaceCard(res.html);
                            if ($modal) $modal.modal('hide');
                        }
                        // Trang Ghi Nhận: hết giờ phân công tại phòng → đóng modal, tải lại danh sách phòng
                        if (res.gone) {
                            if ($modal) $modal.modal('hide');
                            setTimeout(() => refreshBoard(true), 300);
                        }
                        let msg = res.message || 'Có lỗi xảy ra, vui lòng thử lại';
                        if (xhr.status === 419) msg = 'Phiên làm việc đã hết hạn, vui lòng tải lại trang (F5).';
                        Swal.fire({
                            icon: xhr.status === 409 ? 'info' : 'warning',
                            title: 'Không thể thực hiện',
                            text: msg
                        });
                    })
                    .always(() => {
                        busy = false;
                        $btn.prop('disabled', false);
                    });
            }

            // Công tắc tịnh tuyến của phân xưởng đang bật: kết quả dịch lịch lý thuyết
            // - Trả phòng: dịch 2 chiều theo giờ trả phòng
            // - Nhận phòng: lô bắt đầu trễ từ 30 phút → chỉ đẩy trễ theo giờ kết thúc dự kiến (server chỉ gửi khi có dịch / lỗi)
            function showReroute(res) {
                const r = res.reroute;
                const receive = r.trigger === 'receive';
                const done = receive ? 'Đã nhận phòng' : 'Đã trả phòng';
                if (r.error) {
                    return Swal.fire({
                        icon: 'warning',
                        title: done,
                        text: res.message + '. Tịnh tuyến lịch bị lỗi (đã ghi log), lịch lý thuyết chưa được dịch.'
                    });
                }
                if (!r.count && !r.cleaning_moved) {
                    return Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        titleText: res.message + ' · Lịch không cần dịch',
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
                const what = r.maintenance ? (receive ?
                        `Đã đẩy <b>${r.count}</b> lô ra sau giờ dự kiến trả phòng ${r.event ? 'sự kiện' : 'bảo trì'} (thời lượng lý thuyết); khi Trả phòng lịch được chỉnh lại theo giờ thực tế.<br>` :
                        `${r.event ? 'Sự kiện' : 'Bảo trì'} trả phòng ${r.delta < 0 ? 'sớm' : 'trễ'} <b>${Math.abs(r.delta)} phút</b> so với lịch lý thuyết.<br>Đã tịnh tuyến <b>${r.count}</b> lô liên quan.<br>`) :
                    receive && !r.delta ?
                    `Đã đẩy <b>${r.count}</b> lô đang đè lên giờ giữ phòng ra sau giờ dự kiến trả phòng (thời lượng lý thuyết); khi Trả phòng lịch được chỉnh lại theo giờ thực tế.<br>` :
                    receive ?
                    `Lô bắt đầu trễ <b>${Math.abs(r.delta)} phút</b> so với lịch lý thuyết.<br>Đã đẩy lịch <b>${r.count}</b> lô liên quan theo giờ kết thúc dự kiến (thời lượng lý thuyết); khi Trả phòng lịch được chỉnh lại theo giờ thực tế.<br>` :
                    `Lô hoàn thành ${r.delta < 0 ? 'sớm' : 'trễ'} <b>${Math.abs(r.delta)} phút</b> so với lịch lý thuyết.<br>Đã tịnh tuyến <b>${r.count}</b> lô liên quan.<br>`;
                Swal.fire({
                    icon: receive ? 'info' : 'success',
                    title: done,
                    html: `${esc(res.message)}<br>${what}` +
                        '<small>Xem chi tiết: chuột phải lên lô trên Lịch Sản Xuất → "Lịch sử tịnh tuyến".</small>',
                    confirmButtonText: 'Đóng',
                });
            }

            /* ---------- Nhận phòng ---------- */
            // Phòng cân chọn được nhiều lô cùng BTP (selected = danh sách id), phòng khác 1 lô / 1 lịch bảo trì
            let plans = [],
                selected = [],
                receiveMode = 'production', // 'production' = lô sản xuất, 'maintenance' = lịch BT / TI / HC, 'event' = sự kiện khác
                changing = false, // modal đang dùng cho Đổi sản phẩm (Leader trở lên)
                overlapping = false, // Nhận lô gói đầu (room.max_parallel > 1): lô sản xuất cùng BTP với lô đang giữ phòng (phòng cân chọn nhiều)
                splitting = false; // Đóng Gói: nhận thêm lô chia thị trường (cùng nhóm chia lô), chọn được nhiều lô

            const RECEIVE_TITLE = $('#execReceiveModal .modal-title').html();

            function openReceive(change = false, overlap = false, split = false) {
                changing = change;
                overlapping = overlap;
                splitting = split;
                const $m = $('#execReceiveModal');
                $m.find('.modal-title').html(change ?
                    '<i class="fas fa-exchange-alt"></i> Đổi sản phẩm <span class="js-room"></span>' : overlap ?
                    '<i class="fas fa-layer-group"></i> Nhận lô gói đầu <span class="js-room"></span>' : split ?
                    '<i class="fas fa-globe-asia"></i> Nhận lô chia thị trường <span class="js-room"></span>' : RECEIVE_TITLE);
                $m.find('.js-room').text(ctx.room);
                $('#execReceiveMode').toggle(!change && !overlap && !split);
                $m.find('.exec-now').html(change ?
                    '<i class="far fa-clock"></i> Lô mới giữ nguyên giờ nhận phòng cũ <b>' + esc(ctx.since || '') + '</b> · đang giữ: <b>' + ctx.plans.map(esc).join(', ') + '</b>' :
                    split ?
                    '<i class="fas fa-globe-asia"></i> Đang giữ: <b>' + ctx.plans.map(esc).join(', ') + '</b> · chỉ nhận lô cùng nhóm chia thị trường, không cần Trả phòng' +
                    '<br><i class="far fa-clock"></i> Giờ nhận phòng ghi theo giờ hệ thống lúc bấm nút · bây giờ <b class="js-now"></b>' +
                    '<br><i class="fas fa-sign-out-alt"></i> Trả phòng sẽ ghi chung giờ trả phòng cho mọi lô đang giữ' :
                    overlap ?
                    '<i class="fas fa-layer-group"></i> Đang giữ: <b>' + ctx.plans.map(esc).join(', ') + '</b> · chỉ nhận lô ' + overlapRule() +
                    '<br><i class="far fa-clock"></i> Giờ nhận phòng ghi theo giờ hệ thống lúc bấm nút · bây giờ <b class="js-now"></b>' :
                    '<i class="far fa-clock"></i> Thời gian nhận phòng ghi theo giờ hệ thống lúc bấm nút · bây giờ <b class="js-now"></b>');
                setReceiveMode('production');
                $m.modal('show');
            }

            function setReceiveMode(mode) {
                receiveMode = mode;
                $('#execReceiveMode [data-mode]').each(function() {
                    const on = $(this).attr('data-mode') === mode;
                    $(this).toggleClass('active', on).attr('aria-pressed', on);
                });
                $('#execReceiveSubmit').html(changing ? '<i class="fas fa-exchange-alt"></i> Đổi sản phẩm' :
                    splitting ? '<i class="fas fa-globe-asia"></i> Nhận lô chia thị trường' : overlapping ? '<i class="fas fa-layer-group"></i> Nhận lô gói đầu' : mode === 'maintenance' ?
                    '<i class="fas fa-tools"></i> Nhận phòng BT' : mode === 'event' ?
                    '<i class="fas fa-thumbtack"></i> Nhận phòng sự kiện' : '<i class="fas fa-door-open"></i> Nhận phòng sản xuất');
                $('#execPlanSearch').val('');
                $('#execPlanHint').text('');
                plans = [];
                selected = [];
                loadPlans();
            }

            $('#execReceiveMode').on('click', '[data-mode]', function() {
                const mode = $(this).attr('data-mode');
                if (mode !== receiveMode) setReceiveMode(mode);
            });

            // Tên loại dòng trong danh sách theo chế độ nhận phòng
            const MODE_NOUN = {production: 'lô', maintenance: 'lịch BT / TI / HC', event: 'sự kiện khác'};

            function loadPlans() {
                const mode = receiveMode;
                $('#execPlanList').html(
                    `<div class="exec-plan-empty"><i class="fas fa-spinner fa-spin"></i> Đang tải danh sách ${MODE_NOUN[mode]}...</div>`);
                $.get(R.plans, {
                    room_id: ctx.room_id,
                    mode: mode,
                    change: changing ? 1 : 0,
                    split: splitting ? 1 : 0
                }).done(list => {
                    if (mode !== receiveMode) return; // đã đổi chế độ trong lúc tải
                    plans = list;
                    renderPlans();
                }).fail(xhr => {
                    $('#execPlanList').html(
                        `<div class="exec-plan-empty text-danger">${esc((xhr.responseJSON || {}).message || 'Không tải được danh sách lô')}</div>`
                    );
                });
            }

            // Gói đầu (phòng đôi): lô nhận thêm phải hợp với MỌI lô đang giữ - cùng mã BTP, hoặc tên sản phẩm trùng
            // ctx.name_prefix ký tự đầu (khoá tính ở server: RoomOccupancyService::overlapNameKey), vd Optifen® 400 / 600
            const overlapOk = p => (ctx.held_btp || []).every((btp, i) => (btp && p.btp === btp) ||
                (p.name_key && p.name_key === (ctx.held_name_key || [])[i]));
            const overlapRule = () => 'cùng mã BTP <b>' + esc(ctx.btp || '') + '</b>' + (ctx.name_label ?
                ' hoặc tên trùng ' + (ctx.name_prefix || 7) + ' ký tự đầu với <b>' + esc(ctx.name_label) + '</b>' : '');

            // Mã BTP của các lô đang chọn (phòng cân chỉ nhận chung các lô cùng BTP)
            const selectedBtp = () => {
                const first = plans.find(x => x.id === selected[0]);
                return first ? first.btp : null;
            };
            // Chọn nhiều: phòng cân (lô cùng BTP) hoặc danh sách lịch bảo trì / hiệu chuẩn (Nhận phòng BT: mỗi dòng 1 thiết bị)
            const maintList = () => plans.length > 0 && plans.every(p => p.maintenance);
            // Sự kiện khác: mỗi lần 1 sự kiện, kể cả phòng cân
            const multi = () => receiveMode !== 'event' && (ctx.weighing || splitting || maintList());
            const selectedMaint = () => plans.some(p => selected.includes(p.id) && p.maintenance);

            function renderPlans() {
                const q = $('#execPlanSearch').val().toLowerCase().trim();
                const rows = plans.filter(p => !q || `${p.product} ${p.batch || ''} ${p.codes} ${p.group || ''} ${p.market || ''} ${p.specification || ''}`.toLowerCase().includes(q));
                if (!rows.length) {
                    const noun = MODE_NOUN[receiveMode];
                    $('#execPlanHint').text(plans.length ? '' : `Phòng chưa có ${noun} nào được sắp lịch.`);
                    $('#execPlanList').html(`<div class="exec-plan-empty">Không có ${noun} phù hợp.</div>`);
                    return;
                }
                const scrollTop = $('#execPlanList').scrollTop();
                const btp = selectedBtp();
                // Số lô cùng lịch lý thuyết + cùng BTP (được chọn theo nhau)
                const sameCount = key => key ? plans.filter(x => x.plan_key === key).length : 0;
                $('#execPlanHint').html(receiveMode === 'event' ? 'Chọn <b>1</b> sự kiện khác đã sắp lịch vào phòng.' : splitting ?
                    (selected.length > 1 ? `Đã chọn <b>${selected.length}</b> lô chia thị trường` :
                        'Chia thị trường: chọn được 1 hay nhiều lô cùng nhóm chia lô với lô đang giữ phòng.') : overlapping ?
                    (multi() ? `Gói đầu: chọn được ${ctx.overlap_left == null ? 'nhiều' : `tối đa <b>${ctx.overlap_left}</b>`} lô cùng mã BTP với nhau, ${overlapRule()} với lô đang giữ phòng.` :
                        `Gói đầu: chỉ chọn được <b>1</b> lô ${overlapRule()} với lô đang giữ phòng.`) : maintList() ?
                    (selected.length > 1 ? `Đã chọn <b>${selected.length}</b> thiết bị` :
                        'Chọn được nhiều thiết bị; thiết bị cùng nhóm lịch được chọn theo nhau (bỏ chọn được).') :
                    ctx.weighing ?
                    (selected.length > 1 ? `Đã chọn <b>${selected.length}</b> lô cùng mã BTP <b>${esc(btp)}</b>` :
                        'Phòng cân: chọn được nhiều lô cùng mã BTP; lô cùng lịch và cùng BTP được chọn theo nhau (bỏ chọn được).') : '');
                $('#execPlanList').html(rows.map(p => {
                    const on = selected.includes(p.id);
                    // Không chọn chung lịch bảo trì với lô sản xuất; phòng cân không chọn chung lô khác BTP
                    // Gói đầu ở phòng cân (LT2): chọn nhiều lô cùng BTP với nhau, không quá số lô còn nhận được (ctx.overlap_left)
                    const off = overlapping ? (p.maintenance || !overlapOk(p) || (multi() && !on && selected.length &&
                        (p.btp !== btp || (ctx.overlap_left != null && selected.length >= ctx.overlap_left)))) : multi() && selected.length && !on &&
                        (selectedMaint() ? !p.maintenance : (p.maintenance || p.btp !== btp));
                    const same = multi() && sameCount(p.plan_key) > 1 ? (p.maintenance ?
                        `<span class="exec-plan-same" title="Cùng nhóm lịch bảo trì">${sameCount(p.plan_key)} thiết bị cùng lịch</span>` :
                        `<span class="exec-plan-same" title="Cùng lịch lý thuyết và cùng BTP">${sameCount(p.plan_key)} lô cùng lịch</span>`) : '';
                    // Cỡ lô (sản lượng lý thuyết) bên phải, số lô nổi bật ngay dưới tên sản phẩm
                    const side = p.maintenance ? `<span class="badge badge-info">${esc(p.type_label)}</span>` : p.event ?
                        `<span class="badge badge-${p.cleaning ? 'warning' : 'light'}">${p.cleaning ? 'Có vệ sinh sau' : 'Không vệ sinh'}</span>` :
                        `<div class="exec-plan-size-label">Cỡ lô</div><div class="exec-plan-size">${num(p.theory)} <small>${esc(p.unit)}</small></div>`;
                    // Phòng cân: loại NL ngay sau tên sản phẩm (cùng nhãn / màu với Gantt, App\Support\WeighKind)
                    const kind = p.weigh_kind ? `<span class="exec-plan-kind" style="background:${p.weigh_kind.color}"
                        title="${p.weigh_kind.key === 'in' ? 'Lô in bao bì trước ĐGSC' : 'Loại nguyên liệu cân'}">${p.weigh_kind.icon} ${esc(p.weigh_kind.label)}</span>` : '';
                    const meta = p.maintenance || p.event ? (p.group ? `<div class="exec-plan-meta">${esc(p.group)}</div>` : '') :
                        `<div class="exec-plan-batch">Lô <b>${esc(p.batch)}</b></div><div class="exec-plan-meta">${esc(p.codes)}</div>`;
                    return `<label class="exec-plan ${on ? 'selected' : ''} ${off ? 'disabled' : ''}">
                        <input type="${multi() ? 'checkbox' : 'radio'}" name="execPlan" value="${p.id}" ${on ? 'checked' : ''} ${off ? 'disabled' : ''}>
                        <div class="exec-plan-main">
                            <div class="exec-plan-name">${p.maintenance ? '<i class="fas fa-tools"></i> ' : p.event ? '<i class="fas fa-thumbtack"></i> ' : ''}${esc(p.product)}${p.market ? ' - ' + esc(p.market) + (p.market_flags || []).map(u => `<img src="${esc(u)}" alt="" class="exec-plan-flag" title="Thị trường ${esc(p.market)}">`).join('') : ''}${p.specification ? `<span class="exec-plan-spec" title="Qui cách đóng gói">${esc(p.specification)}</span>` : ''}${kind}
                                ${on && p.primary_waiting ? ` <span class="badge badge-warning" title="Phòng ĐGSC chưa Nhận phòng lô này"><i class="fas fa-exclamation-triangle"></i> ĐGSC${p.primary_waiting.room ? ' ' + esc(p.primary_waiting.room) : ''} chưa nhận phòng</span>` : ''}${p.is_val ? ' <span class="badge badge-primary" title="Lô thẩm định">Thẩm định</span>' : ''}${p.is_return ? ' <span class="badge badge-danger" title="Lô thu hồi dư phẩm">Thu hồi dư phẩm</span>' : ''}${same}</div>
                            ${meta}
                            <div class="exec-plan-meta"><i class="far fa-calendar-alt"></i> Lịch: ${esc(p.start)} → ${esc(p.end)}</div>
                        </div>
                        <div class="exec-plan-side">${side}</div>
                    </label>`;
                }).join('')).scrollTop(scrollTop); // chọn lô không nhảy danh sách về đầu
            }

            $('#execPlanSearch').on('input', renderPlans);

            $(document).on('change', 'input[name="execPlan"]', function() {
                const id = +this.value;
                const p = plans.find(x => x.id === id);
                if (!multi()) {
                    selected = [id];
                } else if (this.checked) {
                    // Dòng đầu tiên: các lô cùng lịch + cùng BTP / thiết bị cùng nhóm lịch bảo trì được chọn theo (bỏ chọn được)
                    const auto = !splitting && !selected.length && p.plan_key ?
                        plans.filter(x => x.plan_key === p.plan_key && x.maintenance === p.maintenance).map(x => x.id) : [];
                    selected = [...new Set([...selected, id, ...auto])];
                    if (overlapping && ctx.overlap_left != null) selected = selected.slice(0, ctx.overlap_left);
                } else {
                    selected = selected.filter(x => x !== id);
                }
                renderPlans();
            });

            $('#execReceiveSubmit').on('click', function() {
                if (!selected.length) return Swal.fire({
                    icon: 'warning',
                    title: changing ? 'Chọn lô sản phẩm mới' : 'Chọn lô / lịch cần nhận phòng'
                });
                const submit = () => changing ? send(R.changeProduct, {
                    stage_plan_ids: selected
                }, $('#execReceiveModal')) : send(R.receive, {
                    stage_plan_ids: selected,
                    mode: receiveMode
                }, $('#execReceiveModal'));
                const waiting = plans.filter(p => selected.includes(p.id) && p.primary_waiting);
                if (!waiting.length) return submit();
                confirmPrimaryWaiting(waiting).then(r => {
                    if (r.isConfirmed) submit();
                });
            });

            // Nhận ĐGTC khi ĐGSC cùng lô chưa Nhận phòng: lịch sẽ báo Sai trình tự (khối đen) → cảnh báo, vẫn cho nhận tiếp
            function confirmPrimaryWaiting(waiting) {
                const lots = waiting.map(p => {
                    const w = p.primary_waiting;
                    const room = w.room ? `Phòng ĐGSC <b>${esc(w.room)}</b>` : 'ĐGSC (chưa xếp phòng)';
                    return `<div class="p-2 mb-2 border rounded"><b>${esc(p.product)} - ${esc(p.batch)}</b><br>${room} chưa Nhận phòng lô này.` +
                        (w.holding.length ? `<br>${esc(w.room)} đang giữ: <b>${w.holding.map(esc).join(', ')}</b> · từ ${esc(w.since)}` : '') + '</div>';
                }).join('');
                const held = waiting.some(p => p.primary_waiting.holding.length);
                const offline = waiting.some(p => p.primary_waiting.room && !p.primary_waiting.online);
                return Swal.fire({
                    icon: 'warning',
                    title: 'ĐGSC chưa Nhận phòng',
                    html: `<div class="text-left" style="font-size:15px">${lots}` +
                        '<div><b>Nên làm trước:</b> ' + (held ? 'nếu phòng ĐGSC đã chạy xong lô đang giữ thì bấm <b>Trả phòng</b>, rồi ' : '') +
                        '<b>Nhận phòng</b> ĐGSC cho lô này' + (offline ? ' (ĐGSC Offline: chạy xong ĐGSC mới nhận ĐGTC)' : '') + '.</div>' +
                        '<div class="mt-2"><small>Nếu vẫn nhận ĐGTC bây giờ, Lịch Sản Xuất có thể báo <b>Sai trình tự</b> (khối đen).</small></div></div>',
                    showCancelButton: true,
                    focusCancel: true,
                    confirmButtonText: changing ? 'Vẫn đổi sản phẩm' : 'Vẫn nhận phòng ĐGTC',
                    cancelButtonText: 'Quay lại',
                    confirmButtonColor: '#d97706',
                });
            }

            /* ---------- Trả phòng ---------- */
            function confirmRelease() {
                Swal.fire({
                    icon: 'question',
                    title: 'Trả phòng ' + ctx.room + '?',
                    html: ctx.lots.length ?
                        // Phòng gói đầu: chọn lô (lượt nhận) trả phòng, mặc định lượt nhận sớm nhất; phòng vẫn Bận với lô còn lại
                        '<div class="text-left" style="font-size:14px"><div class="mb-1"><b>Chọn lô trả phòng:</b></div>' +
                        ctx.lots.map((l, i) => '<label class="d-block mb-1 p-2 border rounded" style="cursor:pointer">' +
                            `<input type="radio" name="execReleaseLot" value="${l.id}" ${i === 0 ? 'checked' : ''}> <b>${esc(l.label)}</b>` +
                            ` <small class="text-muted">· nhận phòng ${esc(l.since)}</small></label>`).join('') +
                        '</div><small>Thời gian trả phòng ghi theo giờ hệ thống lúc bấm nút. Phòng vẫn <b>Phòng Bận</b> với lô còn lại.</small>' :
                        (ctx.plans.length ? (ctx.split_lots ? `Trả phòng chung cho <b>${ctx.plans.length}</b> lô chia thị trường:<br><b>` + ctx.plans.map(esc).join('<br>') + '</b><br>' :
                            'Đang giữ phòng: <b>' + ctx.plans.map(esc).join(', ') + '</b><br>') : '') +
                        (ctx.since ? 'Nhận phòng lúc <b>' + esc(ctx.since) + '</b><br>' : '') +
                        (ctx.hc_only ?
                            '<small>Thời gian trả phòng ghi theo giờ hệ thống lúc bấm nút.</small>' +
                            '<div class="mt-3 p-2 border rounded text-left" style="font-size:14px">' +
                            '<div class="mb-1"><b>Có vệ sinh phòng sau Hiệu chuẩn không?</b></div>' +
                            '<label class="d-block mb-1" style="cursor:pointer"><input type="radio" name="execCleanAfterHc" value="0" checked> Không · phòng chuyển sang <b>Sẵn Sàng</b></label>' +
                            '<label class="d-block mb-0" style="cursor:pointer"><input type="radio" name="execCleanAfterHc" value="1"> Có · phòng chuyển sang <b>Chờ VS Sau BT</b></label>' +
                            '</div>' :
                            '<small>Thời gian trả phòng ghi theo giờ hệ thống lúc bấm nút. Phòng chuyển sang <b>' + esc(ctx.after) + '</b>.</small>'),
                    showCancelButton: true,
                    confirmButtonText: 'Trả phòng',
                    cancelButtonText: 'Không',
                    confirmButtonColor: '#dc2626',
                    preConfirm: () => ctx.lots.length ? +$('input[name="execReleaseLot"]:checked').val() :
                        ctx.hc_only && $('input[name="execCleanAfterHc"]:checked').val() === '1' ? 1 : 0,
                }).then(r => {
                    if (r.isConfirmed) send(R.release, Object.assign({clean_after_hc: ctx.hc_only ? r.value : 0},
                        ctx.lots.length ? {stage_plan_id: r.value} : {}), null);
                });
            }

            /* ---------- Nhận phòng vệ sinh sau bảo trì ---------- */
            function confirmReceiveCleaning() {
                Swal.fire({
                    icon: 'question',
                    title: 'Nhận phòng ' + ctx.room + ' vệ sinh sau ' + (ctx.event ? 'sự kiện' : 'BT') + '?',
                    html: (ctx.plans.length ? (ctx.event ? 'Sự kiện' : 'Bảo trì') + ': <b>' + ctx.plans.map(esc).join(', ') + '</b><br>' : '') +
                        (ctx.since ? 'Kết thúc ' + (ctx.event ? 'sự kiện' : 'bảo trì') + ' lúc <b>' + esc(ctx.since) + '</b><br>' : '') +
                        '<small>Thời gian bắt đầu vệ sinh ghi theo giờ hệ thống lúc bấm nút. Vệ sinh xong bấm <b>Trả phòng</b>.</small>',
                    showCancelButton: true,
                    confirmButtonText: 'Nhận phòng vệ sinh',
                    cancelButtonText: 'Không',
                    confirmButtonColor: '#d97706',
                }).then(r => {
                    if (r.isConfirmed) send(R.receiveCleaning, {}, null);
                });
            }

            /* ---------- Hoàn tác thao tác vừa rồi (trong 2 phút, đếm ngược ở _live_js) ---------- */
            function confirmUndo(label) {
                Swal.fire({
                    icon: 'question',
                    title: 'Hoàn tác ' + label + '?',
                    html: 'Phòng <b>' + esc(ctx.room) + '</b> sẽ trở về trạng thái trước đó (giờ đã ghi bị xóa).<br>' +
                        '<small>Nếu đã Trả phòng và có tịnh tuyến lịch thì lịch cũng được khôi phục.</small>',
                    showCancelButton: true,
                    confirmButtonText: 'Hoàn tác',
                    cancelButtonText: 'Không',
                    confirmButtonColor: '#dc2626',
                }).then(r => {
                    if (r.isConfirmed) send(R.undo, {}, null);
                });
            }

            /* ---------- Lịch sử nhận trả phòng (chỉ xem) ---------- */
            function openHistory(roomId, roomName) {
                const $m = $('#execHistoryModal');
                $m.find('.js-room').text(roomName);
                $('#execHistoryHint').text('');
                $('#execHistoryBody').html('<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Đang tải...</td></tr>');
                $m.modal('show');
                $.get(R.history, {
                    room_id: roomId
                }).done(res => {
                    $('#execHistoryHint').text(`Ghi nhận từ ${res.since} · ${res.rows.length} lượt · mới nhất ở trên`);
                    if (!res.rows.length) {
                        $('#execHistoryBody').html('<tr><td colspan="6" class="text-center text-muted py-4">Phòng chưa có lượt nhận phòng nào.</td></tr>');
                        return;
                    }
                    const cell = (t, by) => t ? `<span class="h-time">${esc(t)}</span>${by ? `<span class="h-by"><i class="fas fa-user"></i> ${esc(by)}</span>` : ''}` : '';
                    $('#execHistoryBody').html(res.rows.map((h, i) => {
                        const open = !h.released_at;
                        const mid = h.maint_end_at ? `<div>${cell(h.maint_end_at, h.maint_end_by)}</div>` +
                            (h.clean_start_at ? `<div class="mt-1"><small class="text-muted">Nhận VS</small> ${cell(h.clean_start_at, h.clean_start_by)}</div>` : '') : '';
                        return `<tr class="${open ? 'is-open' : ''}">
                            <td>${res.rows.length - i}</td>
                            <td>${h.maintenance ? '<i class="fas fa-tools text-muted"></i> ' : h.event ? '<i class="fas fa-thumbtack text-muted"></i> ' : ''}${h.labels.map(esc).join('<br>')}</td>
                            <td>${cell(h.received_at, h.received_by)}</td>
                            <td>${mid}</td>
                            <td>${open ? '<span class="h-open"><i class="fas fa-circle-notch fa-spin"></i> Đang giữ phòng</span>' : cell(h.released_at, h.released_by)}</td>
                            <td>${dur(h.minutes * 60000)}</td>
                        </tr>`;
                    }).join(''));
                }).fail(xhr => {
                    $('#execHistoryBody').html(`<tr><td colspan="6" class="text-center text-danger py-4">${esc((xhr.responseJSON || {}).message || 'Không tải được lịch sử')}</td></tr>`);
                });
            }

            $(document).on('click', '.js-history', function() {
                openHistory($(this).data('room-id'), $(this).data('room'));
            });

            /* ---------- Nút trên card phòng ---------- */
            $(document).on('click', '.js-act', function() {
                ctx = JSON.parse($(this).closest('.exec-room-col').attr('data-ctx'));
                switch ($(this).data('act')) {
                    case 'receive':
                        return openReceive();
                    case 'release':
                        return confirmRelease();
                    case 'change':
                        return openReceive(true);
                    case 'overlap':
                        return openReceive(false, true);
                    case 'split':
                        return openReceive(false, false, true);
                    case 'receive_cleaning':
                        return confirmReceiveCleaning();
                    case 'undo':
                        return confirmUndo($(this).data('label'));
                }
            });
