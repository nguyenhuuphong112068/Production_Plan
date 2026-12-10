<?php

namespace App\Support;

use App\Http\Controllers\General\NotificationController;
use Illuminate\Support\Facades\DB;

/**
 * Chấp nhận danh mục BTP (user 10/12/2026).
 *
 * Tạo mới / Cập nhật danh mục BTP thì intermediate_category.approved = 0 và người có quyền
 * category_intermediate_approve CÙNG PHÂN XƯỞNG (user_management.deparment = deparment_code) nhận thông báo.
 * Họ vào Danh Mục Bán Thành Phẩm bấm [Chấp nhận] thì BTP mới được sử dụng. Người tạo / sửa không tự chấp nhận
 * (prepared_by_id). BTP chưa chấp nhận bị chặn ở "cửa vào": tạo mã TP, thêm lô vào kế hoạch, Gửi kế hoạch.
 * Lô đã gửi / đang sắp lịch vẫn chạy và đọc giá trị mới ngay (user chọn, không giữ bản cũ).
 * SQL: database/sql/2026_12_10_intermediate_category_approval.sql
 */
class IntermediateApproval
{
    public const PERMISSION = 'category_intermediate_approve';

    /** Người dùng hiện tại có được bấm [Chấp nhận] cho dòng BTP này không */
    public static function canApprove(object $row): bool
    {
        $user = session('user');
        if (! $user || (int) ($row->approved ?? 1) === 1) {
            return false;
        }
        if ($row->deparment_code !== ($user['production_code'] ?? null)) {
            return false;
        }
        if ($row->prepared_by_id && (int) $row->prepared_by_id === (int) $user['userId']) {
            return false;
        }
        return user_has_permission($user['userId'], self::PERMISSION, 'boolean');
    }

    /** id người dùng đang hoạt động của phân xưởng có quyền Chấp nhận (theo nhóm quyền + quyền riêng) */
    public static function approverIds(string $department, $excludeUserId = null): array
    {
        $permissionId = DB::table('permissions')->where('name', self::PERMISSION)->value('id');
        if (! $permissionId) {
            return [];
        }

        $fromRole = DB::table('user_role')
            ->join('role_permission', 'role_permission.role_id', '=', 'user_role.role_id')
            ->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('roles.active', 1)
            ->where('role_permission.permission_id', $permissionId)
            ->pluck('user_role.user_id');

        $overrides = DB::table('user_permission')
            ->where('permission_id', $permissionId)
            ->pluck('is_denied', 'user_id');

        $ids = $fromRole->flip()->map(fn () => true)->all();
        foreach ($overrides as $userId => $isDenied) {
            if ($isDenied) {
                unset($ids[$userId]);
            } else {
                $ids[$userId] = true;
            }
        }

        return DB::table('user_management')
            ->whereIn('id', array_keys($ids))
            ->where('isActive', 1)
            ->where('deparment', $department)
            ->when($excludeUserId, fn ($q) => $q->where('id', '<>', $excludeUserId))
            ->pluck('id')
            ->all();
    }

    /** Thông báo cho Scheduler phân xưởng: có BTP mới tạo / vừa sửa chờ Chấp nhận */
    public static function notifyPending(string $intermediateCode, string $action): void
    {
        $row = DB::table('intermediate_category as ic')
            ->leftJoin('product_name as pn', 'ic.product_name_id', '=', 'pn.id')
            ->where('ic.intermediate_code', $intermediateCode)
            ->select('ic.id', 'ic.intermediate_code', 'ic.deparment_code', 'ic.change_reason', 'pn.name as product_name')
            ->first();
        if (! $row) {
            return;
        }

        $user = session('user');
        $recipients = self::approverIds($row->deparment_code, $user['userId'] ?? null);
        if (empty($recipients)) {
            return;
        }

        $message = ($user['fullName'] ?? 'Hệ thống') . " đã {$action} danh mục BTP {$row->intermediate_code} - {$row->product_name}"
            . " (PX {$row->deparment_code}). Vui lòng kiểm tra và bấm [Chấp nhận] để danh mục được sử dụng.";

        $html = null;
        if ($action === 'cập nhật' && $row->change_reason) {
            $html = '<div><b>Lý do thay đổi:</b> ' . e($row->change_reason) . '</div>';
        }

        NotificationController::sendNotification(
            $message,
            'Chấp nhận danh mục BTP',
            $row->id,
            $recipients,
            [],
            route('pages.category.intermediate.list'),
            $html
        );
    }

    /** Mã BTP chưa chấp nhận trong danh sách mã cho trước */
    public static function pendingCodes(iterable $intermediateCodes): array
    {
        $codes = collect($intermediateCodes)->filter()->unique()->values();
        if ($codes->isEmpty()) {
            return [];
        }
        return DB::table('intermediate_category')
            ->whereIn('intermediate_code', $codes)
            ->where('approved', 0)
            ->pluck('intermediate_code')
            ->all();
    }
}
