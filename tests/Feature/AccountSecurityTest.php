<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Mật khẩu không nằm trong session + audit trail của trang Người dùng / Nhóm quyền.
 * Chạy trên SQLite trong bộ nhớ (phpunit.xml), chỉ dựng các bảng cần dùng - không đụng CSDL MySQL.
 */
class AccountSecurityTest extends TestCase
{
    private const PASSWORD = 'Abc@1234';

    protected function setUp(): void
    {
        parent::setUp();

        // Chốt chặn: không bao giờ tạo bảng / ghi thử vào CSDL thật
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Test phải chạy trên SQLite :memory:');
        }

        Schema::create('user_management', function (Blueprint $t) {
            $t->id();
            foreach (['userName', 'userGroup', 'passWord', 'fullName', 'deparment', 'groupName', 'prepareBy'] as $c) {
                $t->string($c);
            }
            foreach (['mail', 'hisPW_1', 'hisPW_2', 'hisPW_3'] as $c) {
                $t->string($c)->nullable();
            }
            $t->boolean('isLocked')->default(0);
            $t->integer('failed_attempts')->default(0);
            $t->timestamp('locked_at')->nullable();
            $t->boolean('must_change_password')->default(0);
            $t->boolean('isActive')->default(1);
            $t->date('changePWdate');
            $t->timestamp('last_activity')->nullable();
            $t->timestamps();
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('display_name')->nullable();
            $t->string('description')->nullable();
            $t->boolean('active')->default(1);
            $t->timestamps();
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->integer('permission_group')->default(1);
            $t->string('name');
            $t->string('display_name')->nullable();
            $t->string('description')->nullable();
        });
        Schema::create('user_role', fn (Blueprint $t) => [$t->integer('user_id'), $t->integer('role_id')]);
        Schema::create('role_permission', fn (Blueprint $t) => [$t->integer('role_id'), $t->integer('permission_id')]);
        Schema::create('user_permission', fn (Blueprint $t) => [$t->integer('user_id'), $t->integer('permission_id'), $t->boolean('is_denied')]);
        Schema::create('production', fn (Blueprint $t) => [$t->string('code'), $t->string('name')]);
        Schema::create('audittriallog', function (Blueprint $t) {
            $t->id();
            $t->string('userName');
            $t->string('action');
            $t->string('table_Audit');
            $t->integer('record_Id_AuditTrial');
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
            $t->string('ip_address')->nullable();
            $t->timestamps();
        });

        Schema::create('login_histories', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id')->nullable();
            foreach (['userName', 'ip_address', 'user_agent', 'browser', 'platform', 'status', 'session_id', 'reason', 'logout_type', 'note'] as $c) {
                $t->string($c)->nullable();
            }
            foreach (['login_at', 'last_seen_at', 'logout_at'] as $c) {
                $t->timestamp($c)->nullable();
            }
        });

        DB::table('roles')->insert([['id' => 1, 'name' => 'Admin'], ['id' => 2, 'name' => 'Viewer']]);
        DB::table('permissions')->insert([['id' => 1, 'name' => 'layout_User'], ['id' => 2, 'name' => 'other']]);
        DB::table('role_permission')->insert(['role_id' => 1, 'permission_id' => 1]);
        DB::table('user_role')->insert([['user_id' => 1, 'role_id' => 1], ['user_id' => 2, 'role_id' => 2]]);
        foreach ([[1, 'admin', 'Admin'], [2, 'viewer', 'Viewer']] as [$id, $name, $role]) {
            DB::table('user_management')->insert([
                'id' => $id, 'userName' => $name, 'userGroup' => $role, 'passWord' => Hash::make(self::PASSWORD),
                'fullName' => "User $name", 'deparment' => 'PXV1', 'groupName' => 'NA', 'mail' => 'NA',
                'prepareBy' => 'test', 'changePWdate' => today()->addDays(30),
            ]);
        }
    }

    private function asAdmin(array $extra = []): static
    {
        return $this->withSession(['user' => $extra + [
            'userId' => 1, 'userName' => 'admin', 'fullName' => 'User admin', 'userGroup' => 'Admin',
            'department' => 'PXV1', 'group_name' => 'NA', 'production_code' => 'PXV1', 'production_name' => 'PX',
        ]]);
    }

    private function lastAudit(): object
    {
        return DB::table('audittriallog')->orderByDesc('id')->first();
    }

    private function userForm(array $extra = []): array
    {
        return $extra + ['fullName' => 'Nguoi Moi', 'userGroup' => [2], 'deparment' => 'PXV1', 'mail' => 'NA', 'groupName' => 'NA'];
    }

    public function test_login_does_not_keep_password_in_session(): void
    {
        $this->post('/', ['username' => 'admin', 'passWord' => self::PASSWORD])->assertRedirect(route('pages.general.home'));

        $this->assertSame(1, session('user.userId'));
        $this->assertStringNotContainsString(self::PASSWORD, serialize(session()->all()));
    }

    public function test_change_password_does_not_keep_password_in_session(): void
    {
        $this->post('/changePassword', [
            'username' => 'admin', 'oldPassword' => self::PASSWORD, 'newPassword' => 'Xyz@9876', 'confirmPassword' => 'Xyz@9876',
        ])->assertRedirect(route('pages.general.home'));

        $this->assertSame(1, session('user.userId'));
        $this->assertStringNotContainsString('Xyz@9876', serialize(session()->all()));
    }

    public function test_old_session_is_cleaned(): void
    {
        $this->asAdmin(['passWord' => self::PASSWORD])->postJson('/confirmPassword', ['password' => self::PASSWORD])->assertOk();

        $this->assertNull(session('user.passWord'));
        $this->assertSame(1, session('user.userId'));
    }

    public function test_confirm_password(): void
    {
        $this->post('/confirmPassword', ['password' => self::PASSWORD])->assertRedirect(route('login'));

        $this->asAdmin();
        $this->postJson('/confirmPassword', ['password' => self::PASSWORD])->assertOk()->assertExactJson(['ok' => true]);
        $this->postJson('/confirmPassword')->assertStatus(422);
        for ($i = 1; $i < config('security.max_login_attempts'); $i++) {
            $this->postJson('/confirmPassword', ['password' => 'sai'])->assertStatus(422);
        }
        // Quá số lần: mật khẩu đúng cũng phải chờ
        $this->postJson('/confirmPassword', ['password' => self::PASSWORD])->assertStatus(429);
    }

    public function test_account_locks_after_configured_attempts(): void
    {
        config(['security.max_login_attempts' => 2]);

        $this->post('/', ['username' => 'viewer', 'passWord' => 'sai']);
        $this->assertEquals(0, DB::table('user_management')->where('id', 2)->value('isLocked'));
        $this->post('/', ['username' => 'viewer', 'passWord' => 'sai']);
        $this->assertEquals(1, DB::table('user_management')->where('id', 2)->value('isLocked'));

        // Đang khoá thì mật khẩu đúng cũng không vào được
        $this->post('/', ['username' => 'viewer', 'passWord' => self::PASSWORD])->assertRedirect(route('login'));
        $this->assertNull(session('user'));
    }

    public function test_import_pages_are_removed(): void
    {
        $this->get('/upload')->assertNotFound();
        $this->post('/import')->assertNotFound();
        $this->post('/import_permission')->assertNotFound();
    }

    public function test_user_changes_are_audited_without_password(): void
    {
        $this->asAdmin();

        $this->post(route('pages.User.user.store'), $this->userForm(['userName' => 'moi01', 'passWord' => 'New@1234']));
        $id = DB::table('user_management')->where('userName', 'moi01')->value('id');
        $log = $this->lastAudit();
        $this->assertSame(['admin', 'Tạo người dùng', $id], [$log->userName, $log->action, $log->record_Id_AuditTrial]);
        $this->assertStringContainsString('Các role: Viewer', $log->new_values);

        $this->post(route('pages.User.user.update'), $this->userForm(['id' => $id, 'fullName' => 'Ten Khac', 'userGroup' => [1, 2], 'passWord' => 'New@5678']));
        $log = $this->lastAudit();
        $this->assertSame('Sửa người dùng', $log->action);
        $this->assertStringContainsString('Nguoi Moi', $log->old_values);
        $this->assertStringContainsString('Ten Khac', $log->new_values);
        $this->assertStringContainsString('Các role: Admin, Viewer', $log->new_values);
        $this->assertStringContainsString('Đặt lại mật khẩu', $log->new_values);

        $this->post(route('pages.User.user.deActive', $id));
        $this->assertSame('Vô hiệu hoá người dùng', $this->lastAudit()->action);
        $this->assertEquals(0, DB::table('user_management')->where('id', $id)->value('isActive'));
        $this->post(route('pages.User.user.active', $id));
        $this->assertSame('Kích hoạt người dùng', $this->lastAudit()->action);

        $all = DB::table('audittriallog')->get()->toJson();
        foreach (['New@1234', 'New@5678', '$2y$'] as $secret) {
            $this->assertStringNotContainsString($secret, $all);
        }
    }

    public function test_failed_user_form_does_not_flash_password(): void
    {
        $this->asAdmin()->post(route('pages.User.user.store'), $this->userForm(['userName' => 'x', 'passWord' => 'New@1234']));

        $this->assertSame('x', session()->getOldInput('userName'));
        $this->assertNull(session()->getOldInput('passWord'));
    }

    public function test_role_and_permission_changes_are_audited(): void
    {
        $this->asAdmin();

        $this->post(route('pages.User.role.store_or_update'), ['role_id' => 2, 'permission_id' => 2, 'checked' => 'true'])->assertOk();
        $log = $this->lastAudit();
        $this->assertSame(['Nhóm Viewer · Quyền other: Không', 'Nhóm Viewer · Quyền other: Có'], [$log->old_values, $log->new_values]);

        // Không đổi gì thì không ghi thêm
        $this->post(route('pages.User.role.store_or_update'), ['role_id' => 2, 'permission_id' => 2, 'checked' => 'true'])->assertOk();
        $this->assertSame($log->id, $this->lastAudit()->id);

        $this->post(route('pages.User.role.store_or_update'), ['role_id' => 2, 'permission_id' => 2, 'checked' => 'false'])->assertOk();
        $this->assertSame('Nhóm Viewer · Quyền other: Không', $this->lastAudit()->new_values);
        $this->assertFalse(DB::table('role_permission')->where('role_id', 2)->exists());

        foreach ([['deny', 'Chặn'], ['allow', 'Cho phép'], ['inherit', 'Theo nhóm quyền']] as [$state, $label]) {
            $this->post(route('pages.User.user_permission.store_or_update'), ['user_id' => 2, 'permission_id' => 2, 'state' => $state])->assertOk();
            $this->assertSame("User viewer · Quyền other: $label", $this->lastAudit()->new_values);
        }
        $this->assertSame(0, DB::table('user_permission')->count());

        $this->post(route('pages.User.role.saveRole'), ['name' => 'Moi', 'description' => 'a']);
        $this->assertSame('Tạo nhóm quyền', $this->lastAudit()->action);
        $id = $this->lastAudit()->record_Id_AuditTrial;
        $this->post(route('pages.User.role.saveRole'), ['id' => $id, 'name' => 'Moi 2', 'description' => 'b']);
        $this->assertSame(['Tên: Moi · Diễn giải: a', 'Tên: Moi 2 · Diễn giải: b'], [$this->lastAudit()->old_values, $this->lastAudit()->new_values]);
        $this->post(route('pages.User.role.deActive', $id));
        $this->assertSame('Vô hiệu hoá nhóm quyền', $this->lastAudit()->action);
    }
}
