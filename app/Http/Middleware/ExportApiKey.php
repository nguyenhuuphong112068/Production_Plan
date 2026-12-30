<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * API PMS cung cấp dữ liệu cho hệ thống / file Excel bên ngoài: phải có khoá PM_EXCEL_API_KEY (?key= hoặc header
 * X-API-Key) hoặc đang đăng nhập PMS. Lượt bị từ chối được ghi log (không ghi khoá).
 */
class ExportApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('services.pm_excel.key', '');
        $given = $request->header('X-API-Key') ?? $request->query('key', '');

        if (! empty(session('user.fullName')) || ($key !== '' && is_string($given) && hash_equals($key, $given))) {
            return $next($request);
        }

        $enforced = (bool) config('services.pm_excel.require_key', true);
        Log::warning($enforced ? 'Tu choi goi API xuat du lieu: sai hoac thieu khoa' : 'Goi API xuat du lieu khong co khoa (dang tam cho qua)', [
            'path' => $request->path(),
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 200),
        ]);

        return $enforced ? response()->json(['message' => 'Sai hoặc thiếu API key'], 401) : $next($request);
    }
}
