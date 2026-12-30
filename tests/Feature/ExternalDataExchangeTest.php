<?php

namespace Tests\Feature;

use App\Services\EmployeeRosterSync;
use App\Services\OffDaysSyncService;
use App\Services\ShiftApiService;
use App\Support\ApiMmsSync;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Kiểm tra tích hợp sẵn khi trao đổi dữ liệu với MMS / CAL / eO2 / hệ thống ngoài (EU GMP Annex 11 mục 5, OQ 19.3.1).
 * Chạy trên SQLite trong bộ nhớ, MMS và CAL cũng được thay bằng SQLite - không đụng CSDL thật, không gọi mạng.
 */
class ExternalDataExchangeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Test phải chạy trên SQLite :memory:');
        }
        foreach (['mms', 'cal1', 'cal2'] as $name) {
            config(["database.connections.$name" => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($name);
        }
        Http::preventStrayRequests();

        $this->table('user_management', ['last_activity', 'isActive']);
        DB::table('user_management')->insert(['id' => 1, 'isActive' => 1]);
        $this->table('user_role', ['user_id', 'role_id']);
        $this->table('roles', ['name', 'active']);
        DB::table('roles')->insert(['id' => 1, 'name' => 'Admin', 'active' => 1]);
        DB::table('user_role')->insert(['user_id' => 1, 'role_id' => 1]);
        $this->table('stage_plan', ['start', 'active', 'stage_code', 'deparment_code', 'finished', 'submit', 'resourceId', 'plan_master_id', 'product_caterogy_id']);
        $this->table('room', ['name', 'code', 'stage']);
        $this->table('plan_master', ['actual_batch', 'batch', 'expected_date', 'is_val', 'excess_pro_return_lot', 'product_caterogy_id',
            'plan_list_id', 'level', 'percent_parkaging', 'only_parkaging', 'number_parkaging', 'note', 'deparment_code', 'prepared_by'], ['active' => 1]);
        $this->table('plan_master_history', ['plan_master_id', 'batch', 'expected_date', 'is_val', 'product_caterogy_id', 'plan_list_id', 'level',
            'percent_parkaging', 'only_parkaging', 'number_parkaging', 'note', 'deparment_code', 'prepared_by', 'version', 'reason']);
        $this->table('plan_list', ['name', 'month', 'year', 'type', 'send', 'deparment_code', 'prepared_by'], ['active' => 1]);
        $this->table('quota_maintenance', ['inst_id', 'active', 'block', 'deparment_code', 'exe_time']);
        $this->table('quota_maintenance_rooms', ['quota_maintenance_id', 'room_id']);
        $this->table('finished_product_category', ['intermediate_code', 'finished_product_code', 'batch_qty', 'unit_batch_qty', 'product_name_id', 'market_id']);
        $this->table('intermediate_category', ['intermediate_code']);
        $this->table('product_name', ['name']);
        $this->table('market', ['name']);
        $this->table('employees', ['code', 'name', 'active', 'resign']);
        $this->table('employee_assignments', ['employees_id', 'production_code', 'is_main', 'group_id', 'room_id', 'active', 'created_by']);
        $this->table('off_days', ['off_date', 'reason']);
    }

    private function table(string $name, array $columns, array $defaults = [], ?string $connection = null): void
    {
        Schema::connection($connection)->create($name, function (Blueprint $t) use ($columns, $defaults) {
            $t->id();
            foreach ($columns as $c) {
                $t->string($c)->nullable();
            }
            foreach ($defaults as $c => $v) {
                $t->integer($c)->default($v);
            }
            $t->timestamps();
        });
    }

    private function login(): static
    {
        return $this->withSession(['user' => ['userId' => 1, 'userName' => 'admin', 'fullName' => 'User admin', 'userGroup' => 'Admin',
            'department' => 'PXV1', 'group_name' => 'NA', 'production_code' => 'PXV1', 'production_name' => 'PX']]);
    }

    // ---- PMS cung cấp dữ liệu ra ngoài ----

    public function test_list_api_requires_key_or_login(): void
    {
        config(['services.pm_excel.key' => 'khoa-dung', 'services.pm_excel.require_key' => true]);
        $url = '/exportExcel/Schedual/list_API';

        $this->get($url)->assertStatus(401)->assertJsonMissingPath('data');
        $this->get("$url?key=sai")->assertStatus(401);
        $this->get("$url?key[]=khoa-dung")->assertStatus(401);
        $this->get("$url?key=khoa-dung")->assertOk()->assertJsonPath('data', []);
        $this->get($url, ['X-API-Key' => 'khoa-dung'])->assertOk();
        $this->login()->get($url)->assertOk();
    }

    public function test_list_api_is_closed_when_key_is_not_configured(): void
    {
        config(['services.pm_excel.key' => null, 'services.pm_excel.require_key' => true]);

        $this->get('/exportExcel/Schedual/list_API')->assertStatus(401);
        $this->get('/exportExcel/Schedual/list_API?key=')->assertStatus(401);
    }

    public function test_product_category_export_requires_key(): void
    {
        config(['services.pm_excel.key' => 'khoa-dung', 'services.pm_excel.require_key' => true]);
        $url = '/exportExcel/FP/getJsonFPCategory';

        // Chỉ thử phía từ chối: câu truy vấn dùng GROUP_CONCAT ... SEPARATOR của MySQL, không chạy trên SQLite
        $this->get($url)->assertStatus(401)->assertJsonMissingPath('datas');
        $this->get("$url?key=sai")->assertStatus(401);
    }

    public function test_list_api_can_be_opened_temporarily(): void
    {
        config(['services.pm_excel.key' => 'khoa-dung', 'services.pm_excel.require_key' => false]);

        $this->get('/exportExcel/Schedual/list_API')->assertOk();
    }

    // ---- CAL ----

    private function calSource(string $conn, string $instId, int $type = 2): void
    {
        $this->table("Schedule_Master_$type", ['SCH_ID', 'Inst_ID', 'Sch_DueDate', 'Sch_Remark', 'Sch_Type', 'Sch_Result_Status'], [], $conn);
        Schema::connection($conn)->create('Inst_Master', fn (Blueprint $t) => [$t->string('Inst_id'), $t->string('Inst_sch_type')]);
        DB::connection($conn)->table("Schedule_Master_$type")->insert(['SCH_ID' => 'S1', 'Inst_ID' => $instId, 'Sch_DueDate' => '2027-01-15',
            'Sch_Type' => 'Yearly', 'Sch_Result_Status' => 'Pending']);

        $id = DB::table('quota_maintenance')->insertGetId(['inst_id' => $instId, 'active' => 1, 'block' => $conn === 'cal1' ? 'BT-B1' : 'BT-B2',
            'deparment_code' => $conn === 'cal1' ? 'PXV1' : 'PXV2', 'exe_time' => '01:00']);
        DB::table('quota_maintenance_rooms')->insert(['quota_maintenance_id' => $id, 'room_id' => 1]);
    }

    private function createPlan(array $departments)
    {
        return $this->login()->post(route('pages.plan.maintenance.auto_create_plan'), [
            'from_date' => '2027-01-01', 'to_date' => '2027-01-31', 'type' => 2, 'departments' => $departments,
        ]);
    }

    public function test_maintenance_plan_is_blocked_when_a_needed_cal_source_fails(): void
    {
        $this->calSource('cal1', 'TB-01'); // cal2 không có bảng = không đọc được

        $this->createPlan(['PXV1', 'PXV2'])->assertSessionHas('error', fn ($m) => str_contains($m, 'CAL2 – khối B2 (Bảo trì)') && ! str_contains($m, 'CAL1'));

        $this->assertSame(0, DB::table('plan_list')->count());
        $this->assertSame(0, DB::table('plan_master')->count());
    }

    public function test_maintenance_plan_does_not_depend_on_unused_cal_source(): void
    {
        $this->calSource('cal1', 'TB-01');

        $this->createPlan(['PXV1'])->assertSessionHas('success')->assertSessionMissing('error');

        $this->assertSame(1, DB::table('plan_master')->count());
    }

    public function test_maintenance_plan_reads_both_sources(): void
    {
        $this->calSource('cal1', 'TB-01');
        $this->calSource('cal2', 'TB-02');

        $this->createPlan(['PXV1', 'PXV2'])->assertSessionHas('success');

        $this->assertSame(['PXV1', 'PXV2'], DB::table('plan_list')->orderBy('id')->pluck('deparment_code')->all());
        $this->assertSame(2, DB::table('plan_master')->count());
    }

    private function maintenanceCategory(string $block): array
    {
        $request = \Illuminate\Http\Request::create('/category/maintenance', 'GET', ['block' => $block, 'type' => 2]);

        return app(\App\Http\Controllers\Pages\Category\MaintenanceCategoryController::class)->index($request)->getData();
    }

    public function test_maintenance_category_shows_saved_list_when_cal_fails(): void
    {
        foreach (['Inst_sch_type', 'Eqp_name', 'inst_name', 'parent_eqp_id', 'is_HVAC', 'created_by', 'created_time'] as $c) {
            Schema::table('quota_maintenance', fn (Blueprint $t) => $t->string($c)->nullable());
        }
        $this->table('quota_maintenance_history', ['category_id']);
        Schema::table('room', fn (Blueprint $t) => $t->string('deparment_code')->nullable());
        $this->table('Schedule_Master_2', ['Inst_ID', 'Sch_Type'], [], 'cal2');
        $this->table('Inst_Master_2', ['Inst_id', 'Inst_Name', 'Inst_Installed_Location', 'Inst_Type', 'Inst_Status', 'Created_By', 'Created_On', 'Parent_Equip_id'], [], 'cal2');
        $this->table('Eqp_mst_2', ['Eqp_ID', 'Eqp_name'], [], 'cal2');
        DB::table('quota_maintenance')->insert(['inst_id' => 'TB-01', 'active' => 1, 'block' => 'BT-B1', 'Inst_sch_type' => 'Yearly', 'exe_time' => '01:00']);

        $data = $this->maintenanceCategory('B1'); // cal1 không có bảng = không đọc được
        $this->assertSame(['CAL1 – khối B1 (Bảo Trì)'], $data['calFailed']);
        $this->assertSame(['TB-01'], $data['datas']->pluck('code')->all());
        $this->assertSame('Yearly', $data['datas'][0]->sch_type);
        $this->assertSame(1, DB::table('quota_maintenance')->count());

        $this->assertSame([], $this->maintenanceCategory('B2')['calFailed']);
    }

    // ---- eO2: nhân sự ----

    private function seedStaff(int $count): array
    {
        $roster = [];
        for ($i = 1; $i <= $count; $i++) {
            $code = (string) (30000 + $i);
            $id = DB::table('employees')->insertGetId(['code' => $code, 'name' => "NV $i", 'active' => 1, 'resign' => 0]);
            DB::table('employee_assignments')->insert(['employees_id' => $id, 'production_code' => 'PXDN', 'active' => 1]);
            $roster[$code] = "NV $i";
        }

        return $roster;
    }

    private function sync(?array $roster, bool $force = false): array
    {
        $api = $this->createStub(ShiftApiService::class);
        $api->method('roster')->willReturn($roster === null ? [] : [EmployeeRosterSync::DEPARTMENTS['PXDN'] => $roster]);

        return (new EmployeeRosterSync($api))->refresh('PXDN', null, false, $force);
    }

    private function activeStaff(): int
    {
        return DB::table('employee_assignments')->where('active', 1)->count();
    }

    public function test_roster_missing_many_people_is_rejected(): void
    {
        $roster = $this->seedStaff(20);

        foreach ([array_slice($roster, 0, 14, true), [], null] as $bad) {
            $result = $this->sync($bad);
            $this->assertFalse($result['synced']);
            $this->assertNotEmpty($result['reason']);
            $this->assertSame(20, $this->activeStaff());
        }
        $this->assertStringContainsString('thiếu 6/20 người', $this->sync(array_slice($roster, 0, 14, true))['reason']);
    }

    public function test_roster_normal_drop_and_forced_drop_are_applied(): void
    {
        $roster = $this->seedStaff(20);

        $this->assertTrue($this->sync(array_slice($roster, 0, 15, true))['synced']);
        $this->assertSame(15, $this->activeStaff());

        $this->assertTrue($this->sync(array_slice($roster, 0, 3, true), true)['synced']);
        $this->assertSame(3, $this->activeStaff());
    }

    // ---- eO2: ngày nghỉ ----

    public function test_off_days_are_kept_when_eo2_returns_bad_data(): void
    {
        DB::table('off_days')->insert(['off_date' => now()->addDays(3)->toDateString(), 'reason' => 'x']);

        foreach ([Http::response('<html>loi</html>', 200), Http::response([], 200), Http::response('', 500)] as $response) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => $response]);
            try {
                app(OffDaysSyncService::class)->sync();
                $this->fail('Phải báo lỗi');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('Không lấy được lịch nghỉ', $e->getMessage());
            }
            $this->assertSame(1, DB::table('off_days')->count());
        }
    }

    // ---- MMS ----

    private function prepareMmsSync(int $lock): void
    {
        foreach (\App\Support\ApiMaterial::TABLES as $t) {
            $this->table($t, ['mat_id', 'mat_name', 'mms_missing', 'prd_id', 'started_at', 'finished_at', 'triggered_by', 'success', 'summary', 'error']);
        }
        (new \ReflectionProperty(\App\Support\ApiMaterial::class, 'ready'))->setValue(null, null);
        DB::table('api_material')->insert(['mat_id' => 'RA001', 'mat_name' => 'A', 'mms_missing' => 0]);
        DB::table('api_bom')->insert(['prd_id' => 'IS001']);
        DB::connection()->getPdo()->sqliteCreateFunction('GET_LOCK', fn () => $lock);
        DB::connection()->getPdo()->sqliteCreateFunction('RELEASE_LOCK', fn () => 1);

        $this->table('mstmaterial', ['MatID', 'MatNM', 'MatUOM', 'MatSTS', 'MatAP', 'MatTY1'], [], 'mms');
        $this->table('MstBOM', ['PrdID', 'RevNo', 'Revno1', 'BOMAp', 'bomApon'], [], 'mms');
        $this->table('MstBOMItem', ['PrdID', 'RevNo', 'MatID', 'PrdStage', 'MatQty', 'uom'], [], 'mms');
        $this->table('MSTSUPMAT', ['MatID', 'mfgid', 'SupmatSTS', 'SupmatAP'], [], 'mms');
        $this->table('MSTSUP', ['SupID', 'SupNM'], [], 'mms');
    }

    public function test_empty_mms_does_not_wipe_api_catalogue(): void
    {
        $this->prepareMmsSync(1);

        try {
            ApiMmsSync::run('test');
            $this->fail('Phải báo lỗi');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('bất thường', $e->getMessage());
        }

        $this->assertEquals(0, DB::table('api_material')->where('mat_id', 'RA001')->value('mms_missing'));
        $this->assertSame(1, DB::table('api_bom')->count());
        $log = DB::table('api_sync_log')->first();
        $this->assertEquals(0, $log->success);
        $this->assertStringContainsString('bất thường', $log->error);
    }

    public function test_concurrent_mms_sync_is_skipped(): void
    {
        $this->prepareMmsSync(0);

        $this->assertSame(['busy' => true], ApiMmsSync::run('test'));
        $this->assertSame(0, DB::table('api_sync_log')->count());
    }
}
