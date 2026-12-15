<?php

namespace App\Http\Controllers\Pages\MaterData;

use App\Http\Controllers\Controller;
use App\Support\OffDays;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dữ Liệu Gốc › Ngày Làm Việc Ngoại Lệ (15/12/2026).
 *
 * off_days là lịch nghỉ chung của công ty (đồng bộ eO2, không nhập tay). Màn hình này đánh dấu
 * những ngày nghỉ đó mà một phân xưởng vẫn đi làm (bảng off_days_exception); sắp lịch của phân
 * xưởng đó coi ngày ngoại lệ là ngày làm việc (xem OffDays::query()).
 */
class OffDaysExceptionController extends Controller
{
    private const PERMISSION = 'materData_offDaysException';

    public function index(Request $request)
    {
        session()->put(['title' => 'DỮ LIỆU GỐC - NGÀY LÀM VIỆC NGOẠI LỆ']);

        $hasTable = OffDays::hasExceptionTable();

        // Mặc định từ đầu tháng này; "Hiện ngày đã qua" thì từ đầu năm trước
        $showPast = $request->boolean('past');
        $from = $showPast ? Carbon::today()->subYear()->startOfYear() : Carbon::today()->startOfMonth();
        $hideSunday = $request->boolean('hide_sunday', true);

        $offDays = DB::table('off_days')
            ->where('off_date', '>=', $from->toDateString())
            ->orderBy('off_date')
            ->get(['off_date', 'reason']);

        $exceptions = collect();
        if ($hasTable) {
            $exceptions = DB::table(OffDays::EXCEPTION_TABLE)
                ->where('off_date', '>=', $from->toDateString())
                ->get()
                ->keyBy(fn($e) => substr((string) $e->off_date, 0, 10) . '|' . $e->deparment_code);
        }

        $rows = $offDays->map(function ($d) use ($exceptions) {
            $date = Carbon::parse($d->off_date);
            $key = $date->toDateString();

            return (object) [
                'date' => $key,
                'reason' => $d->reason,
                'sunday' => $date->isSunday(),
                'past' => $date->lt(Carbon::today()),
                'cells' => collect(OffDays::PRODUCTIONS)->mapWithKeys(
                    fn($label, $code) => [$code => $exceptions->get($key . '|' . $code)]
                )->all(),
            ];
        })->filter(function ($r) use ($hideSunday) {
            // Ẩn Chủ nhật trừ khi đã có phân xưởng đi làm ngày đó
            return ! $hideSunday || ! $r->sunday || collect($r->cells)->filter()->isNotEmpty();
        })->values();

        return view('pages.materData.offDaysException.list', [
            'rows' => $rows,
            'productions' => OffDays::PRODUCTIONS,
            'hasTable' => $hasTable,
            'showPast' => $showPast,
            'hideSunday' => $hideSunday,
            'canEdit' => $hasTable && user_has_permission(session('user')['userId'], self::PERMISSION, 'boolean'),
        ]);
    }

    /** Bật / tắt "phân xưởng đi làm" cho một ngày nghỉ công ty */
    public function toggle(Request $request)
    {
        if (! OffDays::hasExceptionTable()) {
            return response()->json(['message' => 'Chưa có bảng off_days_exception: chạy database/sql/2026_12_15_off_days_exception.sql'], 422);
        }
        if (! user_has_permission(session('user')['userId'], self::PERMISSION, 'boolean')) {
            return response()->json(['message' => 'Bạn không có quyền cập nhật Ngày Làm Việc Ngoại Lệ'], 403);
        }

        $data = $request->validate([
            'off_date' => 'required|date',
            'deparment_code' => 'required|string|in:' . implode(',', array_keys(OffDays::PRODUCTIONS)),
            'working' => 'required|boolean',
            'note' => 'nullable|string|max:255',
        ]);

        $date = Carbon::parse($data['off_date'])->toDateString();
        $where = ['off_date' => $date, 'deparment_code' => $data['deparment_code']];

        if (! $data['working']) {
            DB::table(OffDays::EXCEPTION_TABLE)->where($where)->delete();

            return response()->json(['working' => false]);
        }

        if (! DB::table('off_days')->where('off_date', $date)->exists()) {
            return response()->json(['message' => 'Ngày ' . Carbon::parse($date)->format('d/m/Y') . ' không phải ngày nghỉ công ty'], 422);
        }

        $user = session('user')['fullName'] ?? 'Admin';
        $existing = DB::table(OffDays::EXCEPTION_TABLE)->where($where)->first();
        if ($existing) {
            DB::table(OffDays::EXCEPTION_TABLE)->where('id', $existing->id)->update([
                'note' => $data['note'] ?? null,
                'created_by' => $user,
                'updated_at' => now(),
            ]);
        } else {
            DB::table(OffDays::EXCEPTION_TABLE)->insert($where + [
                'note' => $data['note'] ?? null,
                'created_by' => $user,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'working' => true,
            'note' => $data['note'] ?? null,
            'created_by' => $user,
            'updated_at' => now()->format('d/m/Y H:i'),
        ]);
    }
}
