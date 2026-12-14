<?php

namespace App\Http\Controllers\Pages\Schedual;

use App\Services\OfflineSecondaryService;
use App\Support\ScopedScheduler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sắp lịch ĐGTC Offline trên Gantt Lịch Sản Xuất (nút "📦 ĐGTC Offline" / "Gợi ý ĐGTC", 14/12/2026).
 * Kế thừa SchedualController chỉ để trả lại events / KHSX chờ sắp / sản lượng giống thao tác thả lịch (store).
 * Nghiệp vụ: App\Services\OfflineSecondaryService.
 */
class OfflineSecondaryController extends SchedualController
{
    /** Danh sách ĐGTC Offline chưa hoàn thành của phân xưởng đang xem */
    public function status(OfflineSecondaryService $service)
    {
        return response()->json(['lots' => $service->status(session('user.production_code'))]);
    }

    /** Gợi ý khối ĐGTC cho các lô đang chọn (id ĐGTC hoặc ĐGSC), không ghi DB */
    public function suggest(Request $request, OfflineSecondaryService $service)
    {
        $request->validate([
            'ids' => 'required|array|max:500',
            'ids.*' => 'integer',
            'reserved' => 'nullable|array',
        ]);

        return response()->json($service->suggest(
            session('user.production_code'),
            $request->input('ids'),
            $request->input('reserved', [])
        ));
    }

    /** Ghi các khối ĐGTC đã duyệt, trả lại lịch như store() */
    public function apply(Request $request, OfflineSecondaryService $service)
    {
        if (! $this->canEdit()) {
            return response()->json(['message' => 'Bạn không có quyền sắp lịch của phân xưởng này.'], 403);
        }

        $request->validate([
            'blocks' => 'required|array|max:200',
            'blocks.*.room_id' => 'required|integer',
            'blocks.*.ids' => 'required|array',
            'blocks.*.start' => 'required|date',
            'blocks.*.end' => 'required|date',
            'blocks.*.start_clearning' => 'nullable|date',
            'blocks.*.end_clearning' => 'required|date',
        ]);

        $production = session('user.production_code');

        try {
            $result = $service->apply($production, $request->input('blocks'));
        } catch (\Throwable $e) {
            Log::error('Gợi ý ĐGTC Offline - lỗi ghi', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 500);
        }

        $this->theory = (int) ($request->theory ?? 0);
        $result['plan'] = $this->getPlanWaiting($production);

        if ($request->startDate && $request->endDate) {
            $result['events'] = $this->getEvents($production, $request->startDate, $request->endDate, true, $this->theory);
            $result['sumBatchByStage'] = $this->yield($request->startDate, $request->endDate, 'stage_code');
        }

        return response()->json($result);
    }

    /** Cùng điều kiện với nút sửa lịch trên Gantt (authorization trong FullCalender.jsx) */
    private function canEdit(): bool
    {
        $user = session('user') ?? [];
        $department = DB::table('user_management')->where('userName', $user['userName'] ?? null)->value('deparment');

        return $department === 'BOD'
            || (in_array($user['userGroup'] ?? null, ['Admin', 'Schedualer', ...ScopedScheduler::ROLES], true)
                && $department === ($user['production_code'] ?? null));
    }
}
