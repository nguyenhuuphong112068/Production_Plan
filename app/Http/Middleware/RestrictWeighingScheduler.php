<?php

namespace App\Http\Middleware;

use App\Support\ScopedScheduler;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gắn vào các nhóm route sắp lịch trên Lịch Sản Xuất Chart (/Schedual, /Schedual/weighing, /Schedual/offline-sp,
 * sắp lịch tự động, plugin Kiểm soát tồn BTP). Nhóm quyền chính bị giới hạn phạm vi (ScopedScheduler):
 *  - Weighing Scheduler   : chỉ route đọc (GET) + ALLOWED + WEIGH_ALLOWED;
 *  - Offline SP Scheduler : chỉ route đọc (GET) + ALLOWED + SP_ALLOWED (14/12/2026).
 * Mỗi route ghi được phép tự kiểm tra lại chỉ đụng tới lịch trong phạm vi. Các nhóm quyền khác đi qua bình thường.
 */
class RestrictWeighingScheduler
{
    const ALLOWED = [
        // Đọc (POST / PUT nhưng không ghi)
        'pages.Schedual.view',
        'pages.Schedual.getSumaryData',
        'pages.Schedual.getInforSoure',
        'pages.Schedual.history',
        'pages.Schedual.checkQuotaRoom',
        'pages.Schedual.checkMissingMoldQuotas',
        'pages.Schedual.validate_submit',
        'pages.Schedual.executionLockAuto', // Gantt gọi khi có kéo thả chưa lưu; chỉ khóa phòng trong phạm vi
        'pages.Schedual.executionLockToggle', // nút Khóa TTSX: chỉ khóa phòng trong phạm vi (SchedulingLock::manualKeyForUser)
        // Ghi - hàm tự chặn id ngoài phạm vi
        'pages.Schedual.store',
        'pages.Schedual.update',
        'pages.Schedual.updateClearning',
        'pages.Schedual.deActive',
        'pages.Schedual.submit',
        'pages.Schedual.createOrderPlan',   // tạo "9. Sự Kiện Khác" trong phân xưởng của mình
        'pages.Schedual.DeActiveOrderPlan', // chỉ xoá Sự Kiện Khác chưa xếp lịch do chính mình tạo
    ];

    const WEIGH_ALLOWED = [
        'pages.Schedual.weighing.status',
        'pages.Schedual.weighing.suggest',
        'pages.Schedual.weighing.apply',
    ];

    const SP_ALLOWED = [
        'pages.Schedual.offlineSp.status',
        'pages.Schedual.offlineSp.suggest',
        'pages.Schedual.offlineSp.apply',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! ScopedScheduler::active() || $request->isMethod('GET') || $request->routeIs(...self::ALLOWED)
            || (ScopedScheduler::hasKind('sp') && $request->routeIs(...self::SP_ALLOWED))
            || (ScopedScheduler::hasKind('weigh') && $request->routeIs(...self::WEIGH_ALLOWED))) {
            return $next($request);
        }

        return ScopedScheduler::deny();
    }
}
