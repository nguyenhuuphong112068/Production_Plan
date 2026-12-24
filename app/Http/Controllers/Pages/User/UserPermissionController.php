<?php

namespace App\Http\Controllers\Pages\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pages\AuditTrail\AuditTrialController;
use App\Support\PermissionGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserPermissionController extends Controller
{
    public function index(string|int $userId)
    {
        $user = DB::table('user_management')->where('id', $userId)->first();

        if (!$user) {
            return response()->json(['error' => 'Không tìm thấy người dùng'], 404);
        }

        // Quyền user đang có thông qua nhóm quyền
        $fromRole = DB::table('role_permission')
            ->join('user_role', 'role_permission.role_id', '=', 'user_role.role_id')
            ->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('user_role.user_id', $userId)
            ->where('roles.active', 1)
            ->pluck('role_permission.permission_id')
            ->all();
        $fromRole = array_flip($fromRole);

        // Quyền đã cấp riêng cho user
        $overrides = DB::table('user_permission')
            ->where('user_id', $userId)
            ->pluck('is_denied', 'permission_id')
            ->all();

        $datas = DB::table('permissions')
            ->orderBy('permission_group', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($permission) use ($fromRole, $overrides) {
                if (array_key_exists($permission->id, $overrides)) {
                    $state = $overrides[$permission->id] ? 'deny' : 'allow';
                } else {
                    $state = 'inherit';
                }

                return [
                    'id' => $permission->id,
                    'name' => $permission->display_name ?: $permission->name,
                    'code' => $permission->name,
                    'description' => $permission->description,
                    'permission_group' => $permission->permission_group,
                    'group_name' => PermissionGroups::label($permission->permission_group),
                    'from_role' => isset($fromRole[$permission->id]),
                    'state' => $state,
                ];
            })
            ->values();

        return response()->json([
            'user' => ['id' => $user->id, 'fullName' => $user->fullName],
            'datas' => $datas,
        ]);
    }

    public function store_or_update(Request $request)
    {
        // Radio bị khoá trên giao diện không chặn được gửi tay, kiểm tra lại ở server
        $currentUserId = session('user')['userId'] ?? null;
        if (!$currentUserId || !user_has_permission($currentUserId, 'layout_User', 'boolean')) {
            return response()->json(['error' => 'Bạn không có quyền cấp quyền riêng cho người dùng'], 403);
        }

        try {
            $userId = $request->input('user_id');
            $permissionId = $request->input('permission_id');
            $state = $request->input('state'); // inherit | allow | deny

            if (!$userId || !$permissionId) {
                return response()->json(['error' => 'Thiếu dữ liệu user hoặc permission'], 400);
            }

            if (!in_array($state, ['inherit', 'allow', 'deny'])) {
                return response()->json(['error' => 'Trạng thái quyền không hợp lệ'], 400);
            }

            // Không cho chặn quyền của tài khoản thuộc nhóm quyền Admin
            if ($state == 'deny') {
                $isAdmin = DB::table('user_role')
                    ->where('user_id', $userId)
                    ->where('role_id', 1)
                    ->exists();

                if ($isAdmin) {
                    return response()->json(['error' => 'Không thể chặn quyền của tài khoản Admin'], 400);
                }
            }

            DB::transaction(function () use ($userId, $permissionId, $state) {
                $row = ['user_id' => $userId, 'permission_id' => $permissionId];
                $denied = DB::table('user_permission')->where($row)->value('is_denied');
                $old = $denied === null ? 'inherit' : ($denied ? 'deny' : 'allow');
                if ($old === $state) {
                    return;
                }

                $state == 'inherit'
                    ? DB::table('user_permission')->where($row)->delete()
                    : DB::table('user_permission')->updateOrInsert($row, ['is_denied' => $state == 'deny']);

                $names = ['inherit' => 'Theo nhóm quyền', 'allow' => 'Cho phép', 'deny' => 'Chặn'];
                $label = 'User ' . DB::table('user_management')->where('id', $userId)->value('userName')
                    . ' · Quyền ' . DB::table('permissions')->where('id', $permissionId)->value('name') . ': ';
                AuditTrialController::log('Đổi quyền riêng của người dùng', 'user_permission', $userId,
                    $label . $names[$old], $label . $names[$state]);
            });

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
