<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Các nhóm quyền (role) của người đang đăng nhập - user 17/12/2026: 1 user mang nhiều role thì có TOÀN BỘ quyền của các
 * role đó. Trước đây code so sánh cứng session('user.userGroup') (role CHÍNH = 1 role), nên role phụ bị bỏ qua
 * (vd. Leader + Offline SP Scheduler chỉ được quyền Leader).
 *
 * Nguồn: user_role (chỉ role đang active), đọc lại mỗi request (đổi role có hiệu lực ngay, không cần đăng nhập lại).
 * User chưa có dòng user_role (dữ liệu cũ) thì dùng userGroup.
 *
 * Mọi chỗ kiểm tra theo tên role dùng has() / hasAny(); không so sánh session('user.userGroup') nữa
 * (userGroup chỉ còn để hiển thị / thống kê).
 */
final class UserRoles
{
    /** Role sắp lịch đầy đủ trên Lịch Sản Xuất Chart */
    public const FULL_SCHEDULERS = ['Admin', 'Schedualer'];

    private static array $cache = [];

    /** Tên các role của user đang đăng nhập */
    public static function names(): array
    {
        $user = session('user') ?? [];
        $userId = (int) ($user['userId'] ?? 0);
        if ($userId <= 0) {
            return array_values(array_filter([$user['userGroup'] ?? null]));
        }

        return self::$cache[$userId] ??= self::load($userId, $user['userGroup'] ?? null);
    }

    /** Tên các role của 1 user bất kỳ */
    public static function namesOf(int $userId): array
    {
        return self::$cache[$userId] ??= self::load(
            $userId, DB::table('user_management')->where('id', $userId)->value('userGroup'));
    }

    private static function load(int $userId, ?string $userGroup): array
    {
        $hasRow = DB::table('user_role')->where('user_id', $userId)->exists();
        if (! $hasRow) {
            return array_values(array_filter([$userGroup]));
        }

        return DB::table('user_role')
            ->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('user_role.user_id', $userId)
            ->where('roles.active', 1)
            ->orderBy('roles.id')
            ->pluck('roles.name')
            ->unique()
            ->values()
            ->all();
    }

    public static function has(string $role): bool
    {
        return in_array($role, self::names(), true);
    }

    public static function hasAny(array $roles): bool
    {
        return (bool) array_intersect($roles, self::names());
    }

    /** User chỉ có đúng các role trong $roles (không có role nào khác) */
    public static function onlyAmong(array $roles): bool
    {
        $names = self::names();

        return $names !== [] && ! array_diff($names, $roles);
    }

    public static function isAdmin(): bool
    {
        return self::has('Admin');
    }

    /** Có quyền sửa Gantt (đầy đủ hoặc giới hạn phạm vi) */
    public static function isScheduler(): bool
    {
        return self::hasAny([...self::FULL_SCHEDULERS, ...ScopedScheduler::ROLES]);
    }

    /**
     * 1 tên role "mạnh nhất" để gửi cho giao diện vẫn so sánh 1 chuỗi (authorization của Gantt / Lịch HC-BT):
     * Admin > Schedualer > role giới hạn phạm vi > Leader > role chính.
     */
    public static function effective(): ?string
    {
        foreach (['Admin', 'Schedualer', ...ScopedScheduler::ROLES, 'Leader'] as $role) {
            if (self::has($role)) {
                return $role;
            }
        }

        return session('user')['userGroup'] ?? (self::names()[0] ?? null);
    }

    /**
     * Điều kiện truy vấn bảng user_management: user có 1 trong các role (theo user_role, role active; user chưa có
     * user_role thì theo userGroup). Dùng thay cho ->where('userGroup', ...) khi lọc người nhận thông báo...
     */
    public static function whereUserHasRole($query, array $roles, string $alias = 'user_management')
    {
        return $query->where(fn ($q) => $q
            ->whereExists(fn ($e) => $e->select(DB::raw(1))
                ->from('user_role as ur_r')
                ->join('roles as ur_n', 'ur_n.id', '=', 'ur_r.role_id')
                ->whereColumn('ur_r.user_id', "$alias.id")
                ->where('ur_n.active', 1)
                ->whereIn('ur_n.name', $roles))
            ->orWhere(fn ($o) => $o
                ->whereIn("$alias.userGroup", $roles)
                ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('user_role as ur_x')
                    ->whereColumn('ur_x.user_id', "$alias.id"))));
    }

    /** Xoá cache trong request (sau khi sửa role của user) */
    public static function forget(?int $userId = null): void
    {
        if ($userId === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$userId]);
        }
    }
}
