<?php

namespace App\Http\Controllers\Pages\Schedual;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Http\Middleware\AutoLockExecution;
use App\Http\Middleware\RestrictExecutor;
use App\Services\ProductionExecutionException;
use App\Services\RealtimeRerouteSwitch;
use App\Services\RoomOccupancyService;
use App\Services\ScheduleRerouteService;
use App\Services\SchedulingLock;
use App\Support\ScopedScheduler;
use App\Support\MarketFlag;
use App\Support\PackagingFlow;
use App\Support\Stage;
use App\Support\WeighKind;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Trang "Thực Thi Sản Xuất" (bản tinh gọn): phòng Sẵn Sàng / Phòng Bận, 2 thao tác Nhận phòng (stage_plan.actual_start)
 * và Trả phòng (stage_plan.actual_end_clearning). Mốc thời gian = giờ hệ thống lúc bấm nút, không nhận giờ từ trình duyệt.
 * Bản cũ (room_execution_log / room_execution_batch, sản lượng, vệ sinh, kiểm tra...) đã bỏ 26/11/2026, xem lịch sử git.
 */
class ProductionExecutionController extends Controller
{
        private const PERMISSION_DENIED = [
                'execution_receive'          => '❌ Bạn không có quyền Nhận phòng (Thực Thi SX: Nhận Phòng)',
                'execution_receive_cleaning' => '❌ Bạn không có quyền Nhận phòng vệ sinh sau bảo trì',
                'execution_release'          => '❌ Bạn không có quyền Trả phòng (Thực Thi SX: Trả Phòng)',
        ];

        // Phòng ban bảo trì / hiệu chuẩn: chỉ xem trang Thực Thi, không Nhận / Trả phòng
        private const MAINTENANCE_DEPARTMENTS = ['EN', 'QA'];

        public function __construct(private RoomOccupancyService $service) {}

        public function index(Request $request)
        {
                $production = session('user')['production_code'];
                $rooms = $this->service->board($production);

                // Nhân viên phân xưởng khác / EN / QA: chỉ xem, card phòng không có nút thao tác
                $foreign = !$this->canOperate($production);

                $data = [
                        'stages'     => $rooms->groupBy('stage_group'),
                        'production' => $production,
                        'readonly'   => $foreign,
                ];

                // Tự làm mới định kỳ chỉ cần phần lưới phòng
                if ($request->boolean('partial')) {
                        return view('pages.Schedual.execution._board', $data);
                }

                session()->put(['title' => 'THỰC THI SẢN XUẤT']);

                return view('pages.Schedual.execution.index', $data + [
                        'packagingFollow'   => $this->packagingFollowState($production),
                        'foreignDepartment' => $foreign ? session('user')['department'] : null,
                        'maintenanceDepartment' => in_array(session('user')['department'] ?? null, self::MAINTENANCE_DEPARTMENTS, true),
                        'stateCounts'       => $rooms->countBy(fn($r) => $r->st->state),
                ]);
        }

        /**
         * Trang "Ghi Nhận Sản Xuất": chỉ các card phòng mà người đăng nhập đang được phân công lúc này (Lịch Công Tác →
         * Sản Xuất, MSNV = userName). Role Executor đăng nhập vào thẳng trang này và không vào được trang nào khác
         * (RestrictExecutor). Hết ca thì phòng tự biến mất ở lần làm mới kế tiếp.
         */
        public function record(Request $request)
        {
                // Role Executor luôn vào được (đây là trang duy nhất của họ); người khác cần quyền
                if (!RestrictExecutor::active() && !user_has_permission(session('user')['userId'], 'layout_production_record', 'boolean')) {
                        abort(403, 'Bạn không có quyền vào trang Nhận – Trả Phòng');
                }

                $production = session('user')['production_code'];
                $employee = DB::table('employees')->where('code', session('user')['userName'])->first(['id', 'code', 'name']);

                $assignments = $employee ? $this->service->assignmentsOf($employee->code, $production) : collect();
                // Phòng đang được phân công + phòng mình đã Nhận phòng mà chưa Trả phòng (dù đã hết ca)
                $rooms = $this->service->board($production, $assignments->pluck('room_id')
                        ->merge($this->service->heldRoomIdsOf(session('user')['userName'], $production))
                        ->unique()->values()->all());

                $data = [
                        'stages'      => $rooms->groupBy('stage_group'),
                        'production'  => $production,
                        'readonly'    => !$this->canOperate($production),
                        'employee'    => $employee,
                        'assignments' => $assignments,
                ];

                // Tự làm mới: lưới phòng + dải ca phân công (đổi ca thì cả hai cùng đổi)
                if ($request->boolean('partial')) {
                        return view('pages.Schedual.execution._record_body', $data);
                }

                return view('pages.Schedual.execution.record', $data + [
                        'executorOnly' => RestrictExecutor::active(),
                ]);
        }

        /**
         * Trang công khai "Trạng Thái Sản Xuất" (không cần đăng nhập, nút trên trang đăng nhập): xem trạng thái hiện tại
         * các phòng của 1 phân xưởng, chỉ đọc. Phân xưởng chọn qua ?production_code= (chỉ các phân xưởng có phòng sản xuất).
         */
        public function publicView(Request $request)
        {
                $departments = DB::table('deparments')
                        ->where('active', 1)
                        ->whereIn('shortName', DB::table('room')->where('active', 1)->whereIn('stage_code', RoomOccupancyService::ROOM_STAGES)->distinct()->pluck('deparment_code'))
                        ->orderBy('id')
                        ->pluck('name', 'shortName');
                $production = $departments->has($request->production_code) ? $request->production_code : ($departments->keys()->first() ?? 'PXV1');

                $rooms = $this->service->board($production);
                $data = [
                        'stages'     => $rooms->groupBy('stage_group'),
                        'production' => $production,
                        'readonly'   => true,
                        'publicView' => true, // không đăng nhập: không có nút Lịch sử
                ];

                if ($request->boolean('partial')) {
                        return view('pages.Schedual.execution._board', $data);
                }

                return view('pages.Schedual.execution.public', $data + [
                        'departments' => $departments,
                        'stateCounts' => $rooms->countBy(fn($r) => $r->st->state),
                ]);
        }

        /**
         * Lô / lịch bảo trì nhận phòng được (modal Nhận phòng), theo chế độ chọn trong modal (?mode=): "production" = lô sản
         * xuất, "maintenance" = lịch BT / TI / HC, "event" = Sự Kiện Khác (stage_code 9).
         */
        public function plans(Request $request)
        {
                $room = $this->ownRoom($request->room_id);
                if (!$room) {
                        return response()->json(['message' => $this->roomDeniedMessage()], 403);
                }
                // Đổi sản phẩm (?change=1) dùng chung danh sách lô với modal Nhận phòng, quyền Leader trở lên
                if ($request->boolean('change') ? !self::canChangeProduct() : !$this->can('execution_receive')) {
                        return response()->json(['message' => $request->boolean('change') ? self::CHANGE_DENIED : self::PERMISSION_DENIED['execution_receive']], 403);
                }
                if (!$this->canOperate($room->deparment_code)) {
                        return response()->json(['message' => $this->operateDeniedMessage($room->deparment_code)], 403);
                }
                if ($block = SchedulingLock::executionBlock($room->deparment_code, $room->stage_code)) {
                        return response()->json(['message' => $block], 423);
                }

                $fmt = fn($t) => $t ? Carbon::parse($t)->format('H:i d/m/Y') : null;

                // ?split=1: Đóng Gói nhận thêm lô chia thị trường (cùng main_parkaging_id với lô đang giữ phòng)
                $list = $request->boolean('split')
                        ? $this->service->splitCandidatePlans((int) $room->id)
                        : $this->service->candidatePlans($room, $request->input('mode'));
                // Lô ĐGTC có ĐGSC cùng lô chưa Nhận phòng: modal gắn nhãn và hỏi xác nhận trước khi nhận (không chặn)
                $primaryWaiting = $this->service->primaryNotReceived($list->where('stage_code', Stage::SECONDARY_PACKAGING)->pluck('id')->all());

                return response()->json($list->map(fn($p) => [
                        'id'          => $p->id,
                        // Lịch bảo trì: mỗi dòng 1 thiết bị → tên thiết bị; tiêu đề nhóm + ngày tới hạn ở dòng phụ
                        'product'     => $p->not_lot ? $p->label : ($p->product_name ?? $p->title),
                        'maintenance' => $p->maintenance,
                        'event'       => $p->event,
                        'cleaning'    => $p->event && $p->title_clearning, // sự kiện có vệ sinh sau
                        'type_label'  => $p->maintenance ? (RoomOccupancyService::MAINTENANCE_TYPE_LABELS[$p->maintenance_type] ?? $p->maintenance_type) : null,
                        'group'       => $p->maintenance ? $p->title . ($p->due ? ' · Tới hạn ' . $p->due : '')
                                : ($p->event && !in_array(trim((string) $p->plan_note), ['', 'NA'], true) ? $p->plan_note : null),
                        'market'      => Stage::isByProduct($p->stage_code) ? $p->market : null,
                        // Cờ quốc gia sau mã thị trường (public/img/flags)
                        'market_flags' => Stage::isByProduct($p->stage_code) ? MarketFlag::urls($p->market) : [],
                        // Qui cách đóng gói của mã TP (specification), hiện sau thị trường (ĐGSC, ĐGTC)
                        'specification' => Stage::isByProduct($p->stage_code) ? $p->specification : null,
                        'batch'       => $p->batch,
                        'codes'       => trim(($p->intermediate_code ?? '') . ' / ' . ($p->finished_product_code ?? ''), ' /'),
                        'btp'         => $p->intermediate_code,
                        // Gói đầu: tên trùng N ký tự đầu với lô đang giữ phòng cũng nhận chồng được (khác mã BTP)
                        'name_key'    => $p->not_lot ? null : RoomOccupancyService::overlapNameKey($p->product_name),
                        // Chọn theo nhau: Cân NL - lô cùng lịch lý thuyết + cùng BTP; bảo trì - thiết bị cùng nhóm lịch
                        'plan_key'    => !$p->start || $p->event ? null : ($p->maintenance
                                ? 'M|' . $p->start . '|' . $p->end . '|' . $p->title
                                : $p->start . '|' . $p->end . '|' . $p->intermediate_code),
                        'start'       => $fmt($p->start),
                        'end'         => $fmt($p->end),
                        'theory'      => round($p->theory, 2), // Đóng Gói chia thị trường: số của phần chia
                        'unit'        => $p->unit,
                        'is_val'      => (bool) $p->is_val,
                        'is_return'   => (bool) ($p->excess_pro_return_lot ?? false), // Lô thu hồi dư phẩm
                        // Phòng cân: loại NL (NL PC / Nang rỗng / NL BP...) hiện sau tên sản phẩm
                        'weigh_kind'  => WeighKind::of($p->stage_code, $p->nextcessor_code),
                        'primary_waiting' => $primaryWaiting[$p->id] ?? null,
                ])->values());
        }

        /** Lịch sử Nhận / Trả phòng của 1 phòng (modal Lịch sử trên card phòng, chỉ xem) */
        public function history(Request $request)
        {
                $room = $this->ownRoom($request->room_id);
                if (!$room) {
                        return response()->json(['message' => $this->roomDeniedMessage()], 403);
                }

                $fmt = fn($t) => $t ? Carbon::parse($t)->format('H:i d/m/Y') : null;

                return response()->json([
                        'room'  => $room->code . ' - ' . $room->name,
                        'since' => Carbon::parse(RoomOccupancyService::TRACK_FROM)->format('d/m/Y'),
                        'rows'  => $this->service->history($room->id)->map(fn($h) => [
                                'labels'         => $h->labels,
                                'maintenance'    => $h->maintenance,
                                'event'          => $h->event,
                                'received_at'    => $fmt($h->received_at),
                                'received_by'    => $h->received_by,
                                'maint_end_at'   => $fmt($h->maint_end_at),
                                'maint_end_by'   => $h->maint_end_by,
                                'clean_start_at' => $fmt($h->clean_start_at),
                                'clean_start_by' => $h->clean_start_by,
                                'released_at'    => $fmt($h->released_at),
                                'released_by'    => $h->released_by,
                                // Thời gian giữ phòng (đang giữ thì tới hiện tại), phút
                                'minutes'        => (int) Carbon::parse($h->received_at)->diffInMinutes($h->released_at ? Carbon::parse($h->released_at) : now()),
                        ]),
                ]);
        }

        /** Nhận phòng: actual_start = giờ hệ thống */
        public function receive(Request $request)
        {
                return $this->act($request, fn() => $this->service->receive(
                        (int) $request->room_id,
                        (array) $request->input('stage_plan_ids', []),
                        $request->input('mode')
                ), 'execution_receive');
        }

        /** Nhận phòng vệ sinh sau bảo trì: actual_start_clearning = giờ hệ thống */
        public function receiveCleaning(Request $request)
        {
                return $this->act($request, fn() => $this->service->receiveCleaning((int) $request->room_id), 'execution_receive_cleaning');
        }

        /** Trả phòng: actual_end_clearning (bảo trì: actual_end) = giờ hệ thống; công tắc phân xưởng bật thì tịnh tuyến lịch */
        public function release(Request $request)
        {
                return $this->act($request, fn() => $this->service->release((int) $request->room_id, $request->boolean('clean_after_hc'), $request->integer('stage_plan_id') ?: null), 'execution_release');
        }

        /** Đổi sản phẩm phòng đang Bận (nhận nhầm lô): giữ nguyên giờ nhận phòng, chỉ Leader trở lên */
        public function changeProduct(Request $request)
        {
                if (!self::canChangeProduct()) {
                        return response()->json(['message' => self::CHANGE_DENIED], 403);
                }

                return $this->act($request, fn() => $this->service->changeProduct(
                        (int) $request->room_id,
                        (array) $request->input('stage_plan_ids', [])
                ), null);
        }

        private const CHANGE_DENIED = '❌ Chỉ Leader trở lên (Leader, Schedualer, Admin) mới được đổi sản phẩm';

        /** Leader trở lên: có 1 trong các nhóm quyền Leader / Schedualer / Admin (role đang hoạt động) */
        public static function canChangeProduct(): bool
        {
                static $cache = null;

                return $cache ??= DB::table('user_role as ur')
                        ->join('roles as r', 'r.id', '=', 'ur.role_id')
                        ->where('ur.user_id', session('user')['userId'] ?? 0)
                        ->where('r.active', 1)
                        ->whereIn('r.name', ['Leader', 'Schedualer', 'Admin'])
                        ->exists();
        }

        /**
         * Hoàn tác thao tác mới nhất của phòng trong 2 phút (RoomOccupancyService::undo). Quyền = quyền của thao tác gốc
         * (Nhận phòng / Nhận phòng vệ sinh sau BT / Trả phòng).
         */
        public function undo(Request $request)
        {
                $room = $this->service->room((int) $request->room_id);
                $permission = $room->undo->permission ?? 'execution_receive';

                return $this->act($request, fn() => $this->service->undo((int) $request->room_id), $permission);
        }

        /**
         * Chạy 1 thao tác và trả về thông báo + HTML card phòng mới để trình duyệt thay tại chỗ.
         * Thao tác ghi vào stage_plan nên chờ nếu phân xưởng đang sắp lịch tự động.
         */
        private function act(Request $request, callable $fn, ?string $permission)
        {
                // Quyền thao tác (bảng permissions, nhóm Lịch Sản Xuất - Thực Thi); kiểm tra ở server, không chỉ ẩn nút
                if ($permission && !$this->can($permission)) {
                        return response()->json(['message' => self::PERMISSION_DENIED[$permission]], 403);
                }

                $room = $this->ownRoom($request->room_id);
                if (!$room) {
                        return response()->json(['message' => $this->roomDeniedMessage(), 'gone' => $this->recordMode()], 403);
                }

                if (!$this->canOperate($room->deparment_code)) {
                        return response()->json(['message' => $this->operateDeniedMessage($room->deparment_code)], 403);
                }

                // Phân xưởng đang sắp lịch tự động, hoặc người sắp lịch đang khóa thủ công (nút ở sidebar lịch chờ sắp trên Gantt)
                if ($block = SchedulingLock::executionBlock($room->deparment_code, $room->stage_code)) {
                        return response()->json(['message' => $block], 423);
                }

                try {
                        $result = $fn();
                } catch (ProductionExecutionException $e) {
                        return response()->json([
                                'message' => $e->getMessage(),
                                'html'    => $e->getCode() === 409 ? $this->cardHtml($room->id) : null,
                        ], $e->getCode() ?: 422);
                }

                // Card liên quan vẽ lại luôn: phòng ĐGSC Online → khu ĐGTC liên kết (có thể vừa Nhận / Trả phòng theo);
                // khu ĐGTC → phòng ĐGSC liên kết (nhắc "ĐGTC đã nhận phòng" hiện / mất theo thao tác vừa rồi)
                $related = match (true) {
                        (int) $room->stage_code === Stage::SECONDARY_PACKAGING => PackagingFlow::linkedPrimaryRooms((int) $room->id),
                        (int) $room->stage_code === Stage::PRIMARY_PACKAGING && PackagingFlow::isOnline($room->id) => PackagingFlow::linkedSecondaryRooms($room->id),
                        default => [],
                };

                // Thao tác trả về chuỗi thông báo, hoặc mảng có 'message' + dữ liệu thêm (Trả phòng: kết quả tịnh tuyến lịch)
                $payload = is_array($result) ? $result : ['message' => $result];

                return response()->json($payload + [
                        'html'  => $this->cardHtml($room->id),
                        'extra' => array_values(array_filter(array_map(fn($id) => $this->cardHtml((int) $id), $related))),
                ]);
        }

        /**
         * Trạng thái khóa thực thi sản xuất của phân xưởng (nút ở sidebar lịch chờ sắp trên Gantt).
         */
        public function executionLockStatus()
        {
                return response()->json($this->executionLockPayload(session('user')['production_code']));
        }

        /**
         * Người sắp lịch bật/tắt khóa thủ công: chặn Nhận / Trả phòng (trang Thực Thi / Ghi Nhận) của phân xưởng trong lúc
         * sắp lịch thủ công, tránh tịnh tuyến lịch lúc Trả phòng xung đột. Quyền như trên Gantt: Admin / Schedualer của
         * chính phân xưởng đang xem (khóa cả phân xưởng); Weighing Scheduler chỉ khóa các phòng cân (room.stage_code 1, 2).
         */
        public function executionLockToggle(Request $request)
        {
                $production = session('user')['production_code'];
                $department = DB::table('user_management')->where('userName', session('user')['userName'])->value('deparment');
                if (!\App\Support\UserRoles::isScheduler() || $department !== $production) {
                        return response()->json(['message' => '❌ Chỉ người sắp lịch của phân xưởng ' . $production . ' được khóa thực thi sản xuất'], 403);
                }

                $kind = ScopedScheduler::kind(); // Weighing Scheduler → phòng cân, Offline SP Scheduler → khu ĐGTC, cả 2 → both
                $weigh = $kind !== null;
                $part = match ($kind) { 'sp' => 'khu ĐGTC', 'both' => 'phòng cân + khu ĐGTC', default => 'phòng cân' };
                $scope = $weigh ? 'các ' . $part . ' của ' . $production : $production;
                foreach (SchedulingLock::manualKeysForUser($production) as $lockKey) {
                        SchedulingLock::setManual($lockKey, $request->boolean('locked'), session('user')['fullName']);
                }
                AuditTrialController::log($request->boolean('locked') ? 'Khóa thực thi sản xuất' : 'Mở khóa thực thi sản xuất',
                        'scheduling_locks', 0, 'NA', 'Phân xưởng ' . $production . ($weigh ? ' · chỉ ' . $part : ''));

                return response()->json($this->executionLockPayload($production) + [
                        'message' => $request->boolean('locked')
                                ? '🔒 Đã khóa Nhận / Trả phòng ' . $scope . ' (tự mở khi không sắp lịch thêm ' . SchedulingLock::MANUAL_IDLE_MINUTES . ' phút)'
                                : '🔓 Đã mở khóa Nhận / Trả phòng ' . $scope,
                ]);
        }

        /**
         * Gantt gọi khi vừa có thay đổi kéo thả chưa lưu: PXV1 tự bật khóa nếu người sắp lịch quên (AutoLockExecution).
         */
        public function executionLockAuto(Request $request)
        {
                $justLocked = AutoLockExecution::lockIfNeeded($request->input('source', 'kéo thả chưa lưu'));

                return response()->json($this->executionLockPayload(session('user')['production_code']) + ['just_locked' => $justLocked]);
        }

        private function executionLockPayload(string $production): array
        {
                // Weighing Scheduler thấy / bật khóa riêng của các phòng cân
                $manual = null;
                foreach (SchedulingLock::manualKeysForUser($production) as $lockKey) {
                        $manual ??= SchedulingLock::manual($lockKey);
                }
                $auto = SchedulingLock::active($production);

                return [
                        'scope'       => ScopedScheduler::kind() ?? 'all', // weigh | sp | all
                        'locked'      => (bool) $manual,
                        'locked_by'   => $manual->manual_by ?? null,
                        'locked_at'   => $manual ? Carbon::parse($manual->manual_at)->format('H:i d/m') : null,
                        'expires_at'  => $manual ? SchedulingLock::manualExpiresAt($manual)->format('H:i d/m') : null,
                        'auto_locked' => (bool) $auto,
                ];
        }

        /**
         * Bật/tắt công tắc tịnh tuyến lịch theo thời gian thực của phân xưởng (nút ở trang Xác nhận hoàn thành).
         */
        public function rerouteSwitch(Request $request)
        {
                if (!ScheduleRerouteService::canUse()) {
                        return response()->json(['message' => '❌ Bạn không có quyền bật/tắt tịnh tuyến lịch'], 403);
                }

                $production = session('user')['production_code'];
                RealtimeRerouteSwitch::set($production, $request->boolean('enabled'), session('user')['fullName']);
                $setting = RealtimeRerouteSwitch::get($production);

                return response()->json([
                        'enabled'     => (bool) $setting->realtime_reroute,
                        'last_change' => RealtimeRerouteSwitch::lastChange($setting),
                        'message'     => $setting->realtime_reroute
                                ? "✅ Đã BẬT tịnh tuyến lịch theo thời gian thực cho $production"
                                : "✅ Đã TẮT tịnh tuyến lịch theo thời gian thực cho $production",
                ]);
        }

        /**
         * Công tắc chung của phân xưởng (10/12/2026, chỉ Admin thấy / bấm): BẬT = lô sản xuất ở mọi khu ĐGTC (10) Nhận / Trả
         * phòng theo phòng ĐGSC Online liên kết (khu chưa có tablet); TẮT = các khu tự Nhận / Trả phòng. Ghi
         * room.receive_with_primary cho tất cả khu ĐGTC của phân xưởng (RoomOccupancyService::followsPrimary).
         * null = phân xưởng không có khu ĐGTC hoặc người xem không phải Admin (không hiện công tắc).
         */
        private function packagingFollowState(string $production): ?bool
        {
                if (!user_has_role('Admin')) {
                        return null;
                }
                $flags = DB::table('room')->where('deparment_code', $production)->where('stage_code', Stage::SECONDARY_PACKAGING)
                        ->pluck('receive_with_primary');

                return $flags->isEmpty() ? null : $flags->contains(1);
        }

        public function packagingFollow(Request $request)
        {
                if (!user_has_role('Admin')) {
                        return response()->json(['message' => '❌ Chỉ Admin được bật / tắt công tắc này'], 403);
                }

                $production = session('user')['production_code'];
                $follow = $request->boolean('follow') ? 1 : 0;
                $n = DB::table('room')->where('deparment_code', $production)->where('stage_code', Stage::SECONDARY_PACKAGING)
                        ->update(['receive_with_primary' => $follow, 'updated_at' => now()]);
                if (!$n && $this->packagingFollowState($production) === null) {
                        return response()->json(['message' => "❌ Phân xưởng $production không có khu ĐGTC"], 422);
                }

                return response()->json([
                        'follow'  => (bool) $follow,
                        'message' => $follow
                                ? "✅ $production: BẬT - lô sản xuất ở mọi khu ĐGTC Nhận / Trả phòng THEO phòng ĐGSC Online liên kết"
                                : "✅ $production: TẮT - các khu ĐGTC tự Nhận / Trả phòng riêng",
                ]);
        }

        /**
         * Nhân viên của 1 phân xưởng chỉ được thao tác trên phòng của phân xưởng mình (các phân xưởng khác chỉ xem).
         * EN / QA không Nhận / Trả phòng (12/10/2026: nhân viên phân xưởng nhận cả lịch BT / TI / HC), chỉ xem.
         * Phòng ban khác không phải phân xưởng (PL...) và nhóm quyền Admin không bị giới hạn này.
         */
        private function canOperate(string $production): bool
        {
                $department = session('user')['department'] ?? null;

                if (in_array($department, self::MAINTENANCE_DEPARTMENTS, true)) {
                        return false;
                }
                if ($department === $production || !DB::table('production')->where('code', $department)->exists()) {
                        return true;
                }

                return DB::table('user_role')->where('user_id', session('user')['userId'] ?? null)->where('role_id', 1)->exists();
        }

        private function operateDeniedMessage(string $production): string
        {
                $department = session('user')['department'] ?? null;

                return in_array($department, self::MAINTENANCE_DEPARTMENTS, true)
                        ? '❌ Nhận / Trả phòng (kể cả lịch BT / TI / HC) do nhân viên phân xưởng thực hiện, phòng ban ' . $department . ' chỉ xem'
                        : '❌ Bạn thuộc phân xưởng ' . $department . ', không được thao tác trên phòng của phân xưởng ' . $production;
        }

        private function ownRoom($roomId): ?object
        {
                // Chỉ phòng sản xuất (1-7, khu ĐGTC 10): phòng chỉ dùng cho bảo trì (only_maintenance) không Nhận / Trả phòng
                $room = DB::table('room')
                        ->where('id', (int) $roomId)
                        ->where('deparment_code', session('user')['production_code'])
                        ->where('active', 1)
                        ->whereIn('stage_code', RoomOccupancyService::ROOM_STAGES)
                        ->where('only_maintenance', 0)
                        ->first();

                // Trang Ghi Nhận / role Executor: chỉ phòng đang được phân công lúc bấm nút, hoặc phòng mình đã Nhận phòng
                // mà chưa Trả phòng (để trả được phòng khi đã hết ca) — không tin danh sách trên trình duyệt
                if ($room && $this->recordMode()) {
                        $assigned = $this->service->assignmentsOf(session('user')['userName'], $room->deparment_code)->pluck('room_id')
                                ->merge($this->service->heldRoomIdsOf(session('user')['userName'], $room->deparment_code));
                        if (!$assigned->contains($room->id)) {
                                return null;
                        }
                }

                return $room;
        }

        private function can(string $permission): bool
        {
                return user_has_permission(session('user')['userId'] ?? 0, $permission, 'boolean');
        }

        private function recordMode(): bool
        {
                return request()->routeIs('pages.Schedual.record.*') || RestrictExecutor::active();
        }

        private function roomDeniedMessage(): string
        {
                return $this->recordMode()
                        ? '❌ Bạn không được phân công tại phòng này vào lúc này (Lịch Công Tác → Sản Xuất)'
                        : '❌ Phòng không thuộc phân xưởng đang chọn';
        }

        private function cardHtml(int $roomId): string
        {
                $room = $this->service->room($roomId);

                return $room ? view('pages.Schedual.execution._room_card', ['room' => $room])->render() : '';
        }
}
