{{-- Card 1 phòng sản xuất. Dùng chung cho render trang và render lại sau mỗi thao tác (AJAX).
     $readonly: trang công khai Trạng Thái Sản Xuất / nhân viên phân xưởng khác (không nút thao tác). --}}
@php
    $ROS = \App\Services\RoomOccupancyService::class;
    $readonly = $readonly ?? false;
    $st = $room->st;
    $plans = $st->plans;
    $plan = $plans->first();
    $busy = $st->state === $ROS::BUSY;
    $cleanWait = $st->state === $ROS::CLEAN_WAIT; // bảo trì xong, chờ nhận phòng vệ sinh
    $cleaning = $st->state === $ROS::CLEANING;    // đang vệ sinh sau bảo trì
    $maint = $plan && $plan->maintenance;
    $event = $plan && $plan->event;       // Sự Kiện Khác (stage_code 9): giữ phòng như bảo trì, vệ sinh sau nếu có chọn
    $notLot = $maint || $event;
    // Khu ĐGTC chưa có tablet (room.receive_with_primary): lô sản xuất Nhận / Trả phòng theo phòng ĐGSC liên kết
    $follow = $ROS::followsPrimary($room);
    $followLot = $follow && $plan && !$notLot;
    $afterWhat = $event ? 'sự kiện' : 'bảo trì';
    // Phòng đôi gói đầu đang giữ nhiều lô sản xuất (room.max_parallel), khác phòng cân nhận chung nhiều lô
    $multiLot = $busy && !$notLot && $plans->count() > 1 && !in_array((int) $room->stage_code, $ROS::GROUP_STAGES, true);
    // Đóng Gói (ĐGSC, ĐGTC) giữ nhiều lô chia thị trường (cùng plan_master.main_parkaging_id): Trả phòng chung 1 lần cho mọi lô
    $splitLots = $multiLot && in_array((int) $room->stage_code, $ROS::SPLIT_STAGES, true)
        && $plans->pluck('pack_group')->filter()->unique()->count() === 1 && $plans->every(fn($p) => $p->pack_group);
    // Phòng gói đầu (room.max_parallel > 1, kể cả phòng cân như LT2) giữ lô nhận ở nhiều lượt: Trả phòng chọn từng lượt
    // (lô cân chung cùng lượt trả chung)
    $turns = !$splitLots && $ROS::parallelTurns($room, $st->state, $plans);
    $parallelMax = (int) ($room->max_parallel ?? 1);
    $parallelUnlimited = $parallelMax >= $ROS::PARALLEL_UNLIMITED;
    [$stateClass, $stateIcon] = $ROS::STATE_META[$st->state];

    $fmt = fn($t) => $t ? \Carbon\Carbon::parse($t)->format('H:i d/m') : '—';
    $iso = fn($t) => $t ? \Carbon\Carbon::parse($t)->format('Y-m-d\TH:i:s') : '';
    $num = fn($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');

    // Đồng hồ: dưới 1 ngày HH:MM:SS, từ 1 ngày trở lên "N ngày HH:MM" (JS dùng cùng định dạng)
    $clock = function (int $sec) {
        $sec = max(0, $sec);
        $d = intdiv($sec, 86400);
        return $d
            ? sprintf('%d ngày %02d:%02d', $d, intdiv($sec % 86400, 3600), intdiv($sec % 3600, 60))
            : sprintf('%02d:%02d:%02d', intdiv($sec, 3600), intdiv($sec % 3600, 60), $sec % 60);
    };
    $dur = function (int $sec) {
        $m = intdiv(max(0, $sec), 60);
        $d = intdiv($m, 1440);
        $h = intdiv($m % 1440, 60);
        return $d ? "$d ngày $h giờ" : ($h ? "$h giờ " . ($m % 60) . ' phút' : ($m % 60) . ' phút');
    };
    $sinceSec = $st->since ? max(0, (int) $st->since->diffInSeconds(now(), false)) : 0;

    if ($plan) {
        $markets = \App\Support\Stage::isByProduct($plan->stage_code) ? $plans->pluck('market')->filter()->unique()->implode(', ') : '';
        $title = $notLot ? $plan->title : ($plan->product_name ?? $plan->title) . ($markets !== '' ? ' - ' . $markets : '');
    }
    if ($busy || $cleaning) {
        // Thời lượng theo lịch: lô sản xuất BĐ → hết vệ sinh (không có vệ sinh thì tới KT); bảo trì BĐ → KT bảo trì;
        // vệ sinh sau bảo trì BĐ → KT vệ sinh theo lịch
        $planStart = $cleaning ? $plans->min(fn($p) => $p->start_clearning ?? $p->end) : $plan->start;
        $planEnd = $cleaning ? $plans->max('end_clearning') : ($notLot ? $plans->max('end') : $plans->max(fn($p) => $p->end_clearning ?? $p->end));
        $planned = $planStart && $planEnd ? max(0, (int) \Carbon\Carbon::parse($planStart)->diffInSeconds(\Carbon\Carbon::parse($planEnd), false)) : 0;
        $pct = $planned ? min(100, round($sinceSec / $planned * 100)) : 0;
    }

    // Dữ liệu cho JS khi bấm nút
    $ctx = [
        'room_id'  => $room->id,
        'room'     => $room->code . ' - ' . $room->name,
        'state'    => $st->state,
        'weighing' => in_array((int) $room->stage_code, $ROS::GROUP_STAGES, true),
        // Đóng Gói: thêm thị trường để phân biệt các lô chia thị trường (thường cùng số lô)
        'plans'    => $plans->map(fn($p) => $p->label . (\App\Support\Stage::isByProduct($p->stage_code) && $p->market && !$p->not_lot ? ' - ' . $p->market : ''))->values(),
        'since'    => $st->since ? $fmt($st->since) : null,
        // Trạng thái sau khi Trả phòng (hộp xác nhận): bảo trì có vệ sinh → Chờ VS Sau BT
        'after'    => $busy && $notLot && $plans->every(fn($p) => $p->title_clearning)
            ? ($event ? $ROS::EVENT_STATE_LABELS : $ROS::STATE_LABELS)[$ROS::CLEAN_WAIT] : $ROS::STATE_LABELS[$ROS::READY],
        'event'    => (bool) $event,
        // Chỉ giữ lịch HC (không có vệ sinh): hộp Trả phòng hỏi có vệ sinh phòng sau HC không
        'hc_only'  => $busy && $plans->isNotEmpty() && $plans->every(fn($p) => $p->maintenance && $p->maintenance_type === 'HC' && !$p->title_clearning),
        // Phòng gói đầu: còn chỗ nhận thêm lô cùng BTP; đang giữ lô nhận ở nhiều lượt thì Trả phòng chọn từng lượt
        'overlap'  => (bool) ($st->overlap ?? false),
        // Số lô gói đầu còn nhận thêm được (null = không giới hạn)
        'overlap_left' => $parallelUnlimited ? null : max(0, $parallelMax - $plans->count()),
        'btp'      => $plan->intermediate_code ?? null,
        // Gói đầu: khoá N ký tự đầu tên sản phẩm của các lô đang giữ (lô nhận thêm cùng BTP hoặc trùng khoá tên với mọi lô)
        'held_btp' => $plans->pluck('intermediate_code')->values(),
        'held_name_key' => $plans->map(fn($p) => $ROS::overlapNameKey($p->product_name ?? null))->values(),
        'name_prefix' => $ROS::OVERLAP_NAME_PREFIX,
        'name_label' => $plan->product_name ?? null,
        // Đóng Gói: số lô chia thị trường còn nhận thêm được; đang giữ nhiều lô chia thì Trả phòng ghi chung cho mọi lô
        'split'    => (int) ($st->split ?? 0),
        'split_lots' => $splitLots,
        'lots'     => $turns ? $plans->groupBy('actual_start')->map(fn($g) => [
            'id'    => $g->first()->id,
            'label' => $g->pluck('label')->implode(', ') . ($g->count() > 1 ? ' (' . $g->count() . ' lô cân chung)' : ''),
            'since' => $fmt($g->first()->actual_start),
        ])->values() : [],
    ];

    // Nhân sự đang được phân công (Lịch Công Tác): nhãn A, B, C... theo đúng thứ tự hiển thị bên Lịch Công Tác → Sản Xuất
    $staff = $room->staff ?? collect();

    $search = mb_strtolower($room->code . ' ' . $room->name . ' ' . $plans->pluck('label')->implode(' ') . ' ' . ($plan->intermediate_code ?? '') . ' ' . ($plan->finished_product_code ?? '')
        . ' ' . $staff->flatMap(fn($s) => $s->people->pluck('name'))->implode(' '));
@endphp

<div class="col-xl-4 col-md-6 mb-3 exec-room-col" id="exec-room-{{ $room->id }}" data-state="{{ $st->state }}"
    data-search="{{ $search }}" @unless ($readonly) data-ctx="{{ json_encode($ctx, JSON_UNESCAPED_UNICODE) }}" @endunless>
    <div class="exec-room st-{{ $stateClass }} {{ $busy || $cleaning ? 'is-active' : '' }}">

        <div class="exec-room-head">
            <div class="exec-room-title">
                <span class="exec-room-code">{{ $room->code }}</span>
                <div class="exec-room-name" title="{{ $room->name }}">{{ $room->name }}</div>
                @if ($room->main_equiment_name)
                    <div class="exec-room-equip" title="{{ $room->main_equiment_name }}">{{ $room->main_equiment_name }}</div>
                @endif
            </div>
            <div class="exec-room-tools">
                <span class="exec-chip"><i class="fas {{ $stateIcon }}"></i> {{ $st->label }}</span>
                @unless ($publicView ?? false)
                    <button type="button" class="exec-hist-btn js-history" data-room-id="{{ $room->id }}"
                        data-room="{{ $room->code }} - {{ $room->name }}" title="Lịch sử nhận trả phòng">
                        <i class="fas fa-history"></i>
                    </button>
                @endunless
            </div>
        </div>

        <div class="exec-room-body">
            {{-- ĐGTC cùng lô đã Nhận phòng mà phòng ĐGSC này chưa nhận: nhắc người ở phòng bấm Trả phòng / Nhận phòng --}}
            @if (!$readonly && ($room->secondary_ahead ?? collect())->isNotEmpty())
                @php
                    $ahead = $room->secondary_ahead;
                    // Lô được nhắc cùng nhóm chia thị trường với lô đang giữ phòng: nhận thêm, không cần Trả phòng
                    $aheadSplit = ($st->split ?? 0) && $ahead->every(fn($a) => $a->pack_group && $plans->contains('pack_group', $a->pack_group));
                @endphp
                <div class="exec-ahead">
                    @foreach ($ahead as $a)
                        <div><i class="fas fa-exclamation-triangle"></i> ĐGTC <b>{{ $a->label }}{{ $a->market ? ' - ' . $a->market : '' }}</b>
                            đã nhận phòng{{ $a->area ? ' tại ' . $a->area : '' }} từ <b>{{ $fmt($a->since) }}</b>, {{ $room->code }} chưa Nhận phòng lô này.</div>
                    @endforeach
                    <div class="exec-ahead-todo">
                        @if ($aheadSplit)
                            Nếu đã chạy lô này: bấm <b>Nhận lô chia TT</b>.
                        @elseif ($busy || $cleaning)
                            Nếu đã xong {{ $plans->pluck('label')->unique()->implode(', ') }}: bấm <b>Trả phòng</b>, rồi <b>Nhận phòng</b> lô trên.
                        @elseif ($cleanWait)
                            Vệ sinh sau {{ $afterWhat }} xong thì <b>Nhận phòng</b> lô trên.
                        @else
                            Nếu đã chạy lô này: bấm <b>Nhận phòng</b>.
                        @endif
                    </div>
                </div>
            @endif
            @if ($busy || $cleaning || $cleanWait)
                {{-- ===== Phòng bận / sau bảo trì: lô / lịch bảo trì đang giữ phòng, đồng hồ chạy theo giây ===== --}}
                <div class="exec-live">
                    @if (!$busy)
                        <div class="exec-live-label">
                            <i class="fas fa-broom"></i> Vệ sinh sau {{ $afterWhat }}{{ $plan->title_clearning ? ' (' . $plan->title_clearning . ')' : '' }}
                        </div>
                    @endif
                    <div class="exec-live-product">
                        @if ($maint)
                            <i class="fas fa-tools"></i>
                        @elseif ($event)
                            <i class="fas fa-thumbtack"></i>
                        @endif
                        {{ $title }}
                        @if ($plan->is_val)
                            <span class="exec-live-tag" title="Lô thẩm định">Thẩm định</span>
                        @endif
                        @if (!empty($plan->excess_pro_return_lot))
                            <span class="exec-live-tag" title="Lô thu hồi dư phẩm">Thu hồi dư phẩm</span>
                        @endif
                    </div>
                    @if ($maint)
                        {{-- Lịch bảo trì: mỗi dòng 1 thiết bị --}}
                        <div class="exec-live-batch"><b>{{ $plans->count() }} thiết bị</b>{{ $plan->due ? ' · tới hạn ' . $plan->due : '' }}</div>
                        <div class="exec-group">
                            @foreach ($plans as $b)
                                <div class="exec-group-row">
                                    {{-- Phòng có thể giữ cùng lúc lịch bảo trì và lô sản xuất: lô sản xuất không có equipment_label --}}
                                    <span class="exec-group-batch"><i class="fas fa-wrench"></i> {{ $b->equipment_label ?? $b->label }}</span>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($event)
                        <div class="exec-live-batch">Sự kiện khác · {{ $plan->title_clearning ? 'có vệ sinh sau sự kiện' : 'không vệ sinh' }}</div>
                    @elseif ($plans->count() > 1)
                        <div class="exec-live-batch"><b>{{ $plans->count() }} lô</b> {{ $splitLots ? 'chia thị trường' : ($multiLot || $turns ? 'gói đầu' : 'cân chung') }} · {{ $plan->intermediate_code }}</div>
                        <div class="exec-group">
                            @foreach ($plans as $b)
                                <div class="exec-group-row">
                                    <span class="exec-group-batch"><i class="fas fa-circle-notch"></i> {{ $b->batch }}{{ $splitLots && $b->market ? ' · ' . $b->market : '' }}</span>
                                    <span class="exec-group-qty">LT {{ $num($b->theory) }} {{ $b->unit }}</span>
                                    <span class="exec-group-state">từ {{ $fmt($b->actual_start) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="exec-live-batch">
                            Lô <b>{{ $plan->batch }}</b> · {{ $plan->intermediate_code }}{{ $plan->finished_product_code ? ' / ' . $plan->finished_product_code : '' }}
                        </div>
                    @endif

                    @if ($cleanWait)
                        <div class="exec-live-foot">
                            <span>Kết thúc {{ $afterWhat }} <b>{{ $fmt($st->since) }}</b> · chờ <b class="js-since" data-since="{{ $iso($st->since) }}"></b></span>
                        </div>
                    @else
                    <div class="exec-live-stats">
                        <div class="exec-live-stat">
                            <div class="exec-live-label" title="Tính từ lúc nhận phòng">{{ $cleaning ? 'Thời gian vệ sinh' : ($notLot ? 'Thời gian ' . $afterWhat : 'Thời gian sử dụng phòng') }}</div>
                            <div class="exec-live-big {{ $sinceSec >= 86400 ? 'long' : '' }} js-clock"
                                data-since="{{ $iso($st->since) }}" data-base="0" data-planned="{{ $planned }}">{{ $clock($sinceSec) }}</div>
                            {{-- So với thời lượng giữ phòng theo lịch; cùng quy tắc với JS clocks() --}}
                            <div class="exec-live-small js-time-left" title="Theo lịch: {{ $planned ? $dur($planned) : 'không có' }}">
                                @if (!$planned)
                                    không có lịch
                                @elseif ($sinceSec > $planned)
                                    vượt {{ $dur($sinceSec - $planned) }}
                                @elseif ($planned - $sinceSec < 60)
                                    đúng lịch
                                @else
                                    còn {{ $dur($planned - $sinceSec) }}
                                @endif
                            </div>
                        </div>
                    </div>
                    @if ($planned)
                        <div class="exec-progress" title="So với thời lượng theo lịch {{ $dur($planned) }}"><div style="width: {{ $pct }}%"></div></div>
                    @endif

                    <div class="exec-live-foot">
                        <span>{{ $cleaning ? 'Nhận phòng vệ sinh' : 'Nhận phòng' }} <b>{{ $fmt($st->since) }}</b></span>
                        <span>Lịch <b>{{ $fmt($planStart) }} → {{ $fmt($planEnd) }}</b></span>
                    </div>
                    @endif
                </div>
            @endif

            {{-- ===== Nhân sự đang được phân công lúc này (Lịch Công Tác → Sản Xuất) ===== --}}
            @if ($staff->isNotEmpty())
                <div class="exec-staff">
                    @foreach ($staff as $shift)
                        <div class="exec-staff-shift" title="Phân công trên Lịch Công Tác → Sản Xuất">
                            @foreach ($shift->people as $person)
                                <span class="exec-staff-person"
                                    title="{{ $person->code }} · {{ $person->name }} · {{ \Carbon\Carbon::parse($person->start)->format('H:i') }}–{{ \Carbon\Carbon::parse($person->end)->format('H:i') }}{{ $person->note ? ' · ' . $person->note : '' }}">
                                    <i>{{ $person->label }}</i>{{ $person->name }}
                                    <small>({{ \Carbon\Carbon::parse($person->start)->format('H:i') }} - {{ \Carbon\Carbon::parse($person->end)->format('H:i') }})</small>
                                </span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @elseif ($st->state !== $ROS::READY)
                <div class="exec-staff empty" title="Không có ai được phân công tại phòng này vào lúc này trên Lịch Công Tác → Sản Xuất">
                    <i class="fas fa-user-slash"></i> Chưa phân công nhân sự lúc này
                </div>
            @endif
        </div>

        @if ($follow)
            <div class="exec-staff empty" title="Khai ở Dữ Liệu Gốc → Phòng Sản Xuất (cột Nhận Hàng Từ của khu ĐGTC)">
                <i class="fas fa-link"></i> Lô sản xuất Nhận / Trả phòng theo ĐGSC
            </div>
        @endif

        {{-- Nút theo quyền (bảng permissions): Nhận phòng / Nhận phòng vệ sinh sau BT / Trả phòng; không có quyền thì không hiện nút --}}
        @unless ($readonly)
            @php
                $uid = session('user')['userId'] ?? 0;
                $canRelease = !$followLot && user_has_permission($uid, 'execution_release', 'boolean');
                $canReceiveCleaning = user_has_permission($uid, 'execution_receive_cleaning', 'boolean');
                $canReceive = user_has_permission($uid, 'execution_receive', 'boolean');
                // Hoàn tác thao tác vừa rồi của chính mình trong 2 phút (quyền = quyền của thao tác gốc)
                $undo = $room->undo ?? null;
                $undoLeft = $undo ? (int) now()->diffInSeconds($undo->until, false) : 0;
                $canUndo = $undoLeft > 0 && user_has_permission($uid, $undo->permission, 'boolean');
                // Đổi sản phẩm: phòng Bận với lô sản xuất (không phải bảo trì), chỉ Leader trở lên
                $canChange = !$follow && $busy && !$notLot && !$multiLot && !$turns && $plans->every(fn($p) => !$p->actual_end) && \App\Http\Controllers\Pages\Schedual\ProductionExecutionController::canChangeProduct();
            @endphp
            @php $canReceiveMore = $canReceive && !$follow; @endphp
            @if ($canChange || ((($st->overlap ?? false) || ($st->split ?? 0)) && $canReceiveMore) || (($busy || $cleaning) && $canRelease) || ($cleanWait && $canReceiveCleaning) || (!$busy && !$cleaning && !$cleanWait && $canReceive) || $canUndo)
                <div class="exec-room-actions">
                    @if ($busy || $cleaning)
                        @if ($canRelease)
                            <button type="button" class="btn btn-exec btn-exec-stop js-act" data-act="release">
                                <i class="fas fa-sign-out-alt"></i> Trả phòng
                            </button>
                        @endif
                        @if ($canChange)
                            <button type="button" class="btn btn-exec btn-exec-change js-act" data-act="change"
                                title="Nhận nhầm lô: đổi sang lô khác, giữ nguyên giờ nhận phòng (Leader trở lên)">
                                <i class="fas fa-exchange-alt"></i> Đổi sản phẩm
                            </button>
                        @endif
                    @elseif ($cleanWait)
                        @if ($canReceiveCleaning)
                            <button type="button" class="btn btn-exec btn-exec-clean js-act" data-act="receive_cleaning">
                                <i class="fas fa-broom"></i> Nhận phòng vệ sinh sau {{ $event ? 'sự kiện' : 'BT' }}
                            </button>
                        @endif
                    @elseif ($canReceive)
                        <button type="button" class="btn btn-exec btn-exec-go js-act" data-act="receive">
                            <i class="fas fa-door-open"></i> Nhận phòng
                        </button>
                    @endif
                    @if (($st->overlap ?? false) && $canReceiveMore)
                        <button type="button" class="btn btn-exec btn-exec-go js-act" data-act="overlap"
                            title="Gói đầu: nhận thêm lô cùng mã BTP {{ $plan->intermediate_code }} hoặc tên sản phẩm trùng {{ $ROS::OVERLAP_NAME_PREFIX }} ký tự đầu khi lô đang chạy chưa trả phòng ({{ $parallelUnlimited ? 'không giới hạn số lô' : 'tối đa ' . $parallelMax . ' lô' }})">
                            <i class="fas fa-layer-group"></i> Nhận lô gói đầu
                        </button>
                    @endif
                    @if (($st->split ?? 0) && $canReceiveMore)
                        <button type="button" class="btn btn-exec btn-exec-split js-act" data-act="split"
                            title="Lô chia thị trường: nhận thêm {{ $st->split }} lô cùng nhóm chia khi chưa trả phòng; Trả phòng ghi chung cho mọi lô">
                            <i class="fas fa-globe-asia"></i> Nhận lô chia TT ({{ $st->split }})
                        </button>
                    @endif
                    @if ($canUndo)
                        <button type="button" class="btn btn-exec btn-exec-undo js-act js-undo" data-act="undo"
                            data-label="{{ mb_strtolower($undo->action) }}" data-until="{{ $undo->until->format('Y-m-d\TH:i:s') }}"
                            title="Hoàn tác {{ mb_strtolower($undo->action) }} vừa rồi, chỉ trong 2 phút">
                            <i class="fas fa-undo-alt"></i> Hoàn tác
                            (<span class="js-undo-left">{{ sprintf('%d:%02d', intdiv($undoLeft, 60), $undoLeft % 60) }}</span>)
                        </button>
                    @endif
                </div>
            @endif
        @endunless
    </div>
</div>
