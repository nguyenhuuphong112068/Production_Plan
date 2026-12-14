<?php
// use Illuminate\Routing\Route;

use App\Http\Controllers\Pages\Schedual\ClearningValidationController;
use App\Http\Controllers\Pages\Schedual\ReceivePackagingController;
use App\Http\Controllers\Pages\Schedual\SchedualAuditController;
use Illuminate\Http\Request;
use App\Http\Controllers\Pages\Schedual\SchedualController;
use App\Http\Controllers\Pages\Schedual\SchedualFinisedController;
use App\Http\Controllers\Pages\Schedual\ProductionExecutionController;
use App\Http\Controllers\Pages\Schedual\SchedualQuarantineRoomController;
use App\Http\Controllers\Pages\Schedual\SchedualReportController;
use App\Http\Controllers\Pages\Schedual\SchedualWarningController;
use App\Http\Controllers\Pages\Schedual\SchedualStepController;
use App\Http\Controllers\Pages\Schedual\SchedualViewController;
use App\Http\Controllers\Pages\MaintenanceSchedual\MaintenanceAssessmentController;
use App\Http\Controllers\Pages\MaintenanceSchedual\MaintenanceSchedualController;
use App\Http\Controllers\Pages\Schedual\ShedualYieldController;
use App\Http\Controllers\Pages\Schedual\YieldPolicyController;
use App\Http\Controllers\Pages\Schedual\WipCoverageController;
use App\Http\Controllers\Pages\Schedual\WeighingAssistController;
use App\Http\Controllers\Pages\Schedual\OfflineSecondaryController;
use App\Http\Middleware\AutoLockExecution;
use App\Http\Middleware\CheckLogin;
use App\Http\Middleware\RestrictWeighingScheduler;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pages\Schedual\AutoSchedualController;

Route::prefix('/Schedual')
        ->controller(SchedualController::class)
        ->name('pages.Schedual.')
        // Weighing Scheduler chỉ được sắp lịch công đoạn cân
        ->middleware([CheckLogin::class, RestrictWeighingScheduler::class])
        ->group(function () {

                Route::get('', 'index')->name('index');
                Route::post('view', 'view')->name('view');
                Route::put('finished', 'finished')->name('finished');
                // Sắp lịch thủ công (thêm / kéo thả / gỡ lịch): PXV1 tự bật Khóa TTSX nếu người sắp lịch quên (AutoLockExecution)
                Route::middleware(AutoLockExecution::class)->group(function () {
                        Route::put('deActive', 'deActive')->name('deActive');
                        Route::put('deActiveAll', 'deActiveAll')->name('deActiveAll');
                        Route::put('store', 'store')->name('store');
                        Route::put('store_maintenance', 'store_maintenance')->name('store_maintenance');
                        Route::put('update', 'update')->name('update');
                        Route::put('updateClearning', 'updateClearning')->name('updateClearning');
                });
                Route::put('multiStore', 'multiStore')->name('multiStore');
                Route::put('addEventContent/{id}', 'addEventContent')->name('addEventContent');
                Route::post('getSumaryData', 'getSumaryData')->name('getSumaryData');

                // Sắp Thứ Tự Trong Bảng KH CD
                Route::put('updateOrder', 'updateOrder')->name('updateOrder');
                // Tạo Mã Chiến Dịch
                Route::put('createManualCampain', 'createManualCampain')->name('createManualCampain');
                Route::put('createManualCampainStage', 'createManualCampainStage')->name('createManualCampainStage');
                Route::put('createAutoCampain', 'createAutoCampain')->name('createAutoCampain');
                Route::put('DeleteAutoCampain', 'DeleteAutoCampain')->name('DeleteAutoCampain');
                Route::put('createOrderPlan', 'createOrderPlan')->name('createOrderPlan');
                Route::put('DeActiveOrderPlan', 'DeActiveOrderPlan')->name('DeActiveOrderPlan');


                // Sắp Lịch Tư Động //
                Route::post('scheduleAll', 'scheduleAll')->name('scheduleAll');
                Route::post('scheduleAllPass2', 'scheduleAllPass2')->name('scheduleAllPass2');
                Route::put('getInforSoure', 'getInforSoure')->name('getInforSoure');
                Route::put('confirm_source', 'confirm_source')->name('confirm_source');
                Route::put('history', 'history')->name('history');
                Route::put('Sorted', 'Sorted')->name('Sorted');
                Route::put('submit', 'submit')->name('submit');
                Route::put('required_room', 'required_room')->name('required_room');
                Route::put('clearningValidation', 'clearningValidation')->name('clearningValidation');
                Route::put('groupGranulationAndBlending', 'groupGranulationAndBlending')->name('groupGranulationAndBlending');
                Route::put('cleaninglevelchange', 'cleaninglevelchange')->name('cleaninglevelchange');
                Route::put('toggleNotSchedule', 'toggleNotSchedule')->name('toggleNotSchedule');
                Route::post('checkQuotaRoom', 'checkQuotaRoom')->name('checkQuotaRoom');
                Route::post('checkMissingMoldQuotas', 'checkMissingMoldQuotas')->name('checkMissingMoldQuotas');
                Route::post('autoAllocateMold', 'autoAllocateMold')->name('autoAllocateMold');
                Route::put('updateBlisterMold', 'updateBlisterMold')->name('updateBlisterMold');
                Route::post('validate_submit', 'validateSubmit')->name('validate_submit');

                // Tịnh tuyến lịch lý thuyết theo xác nhận hoàn thành
                Route::post('rerouteLog', 'rerouteLog')->name('rerouteLog');
                // Khóa thực thi sản xuất thủ công (nút ở sidebar lịch chờ sắp): chặn Nhận / Trả phòng khi đang sắp lịch thủ công
                Route::get('executionLock', [ProductionExecutionController::class, 'executionLockStatus'])->name('executionLock');
                Route::put('executionLock', [ProductionExecutionController::class, 'executionLockToggle'])->name('executionLockToggle');
                Route::put('executionLock/auto', [ProductionExecutionController::class, 'executionLockAuto'])->name('executionLockAuto');
                Route::put('rerouteUndo', 'rerouteUndo')->name('rerouteUndo');


                //Route::put('updateOffdays','updateOffdays')->name('updateOffdays');

                Route::post('backup_schedualer', 'backup_schedualer')->name('backup_schedualer');
                Route::post('restore_schedualer', 'restore_schedualer')->name('restore_schedualer');
                Route::put('accpectQuarantine', 'accpectQuarantine')->name('accpectQuarantine');
                Route::put('change_sheet', 'change_sheet')->name('change_sheet');


                Route::get('test', 'test')->name('test');
        });

// Sắp lịch cân bán tự động trên Gantt: nút "Lô cần cân" (lọc) + "Gợi ý lịch cân"
Route::prefix('/Schedual/weighing')
        ->controller(WeighingAssistController::class)
        ->name('pages.Schedual.weighing.')
        ->middleware([CheckLogin::class, RestrictWeighingScheduler::class])
        ->group(function () {
                Route::post('status', 'status')->name('status');
                Route::post('suggest', 'suggest')->name('suggest');
                Route::put('apply', 'apply')->middleware(AutoLockExecution::class)->name('apply');
        });

// Sắp lịch ĐGTC Offline trên Gantt (14/12/2026): nút "📦 ĐGTC Offline" (danh sách / lọc) + "Gợi ý ĐGTC"
Route::prefix('/Schedual/offline-sp')
        ->controller(OfflineSecondaryController::class)
        ->name('pages.Schedual.offlineSp.')
        ->middleware([CheckLogin::class, RestrictWeighingScheduler::class])
        ->group(function () {
                Route::post('status', 'status')->name('status');
                Route::post('suggest', 'suggest')->name('suggest');
                Route::put('apply', 'apply')->middleware(AutoLockExecution::class)->name('apply');
        });

Route::prefix('/Schedual')
        ->controller(AutoSchedualController::class)
        ->name('pages.Schedual.Auto.')
        ->middleware([CheckLogin::class, RestrictWeighingScheduler::class])
        ->group(function () {
                Route::post('simulateScheduleAll', 'simulateScheduleAll')->name('simulateScheduleAll');
                Route::post('commitSimulatedSchedule', 'commitSimulatedSchedule')->name('commitSimulatedSchedule');
        });
Route::get('/assignment/{any?}', function () {
        session()->put(['title' => 'PHÂN CÔNG CÔNG VIỆC']);
        return view('app');
})->where('any', '.*')
        ->middleware(CheckLogin::class);

Route::get('/maintenance-calendar/{any?}', [MaintenanceSchedualController::class, 'index'])
        ->where('any', '.*')
        ->middleware(CheckLogin::class)
        ->name('pages.schedual.maintenance_calendar.index'); // tên route để nút "?" (Hướng Dẫn Sử Dụng) nhận ra màn hình

Route::prefix('/MaintenanceSchedual')
        ->controller(MaintenanceSchedualController::class)
        ->name('pages.schedual.maintenance.')
        ->middleware(CheckLogin::class)
        ->group(function () {
                Route::post('view', 'view')->name('view');
                Route::put('store', 'store')->name('store');
                Route::put('update', 'update')->name('update');
                Route::put('deActive', 'deActive')->name('deActive');
                Route::post('syncExternal', 'syncExternal')->name('syncExternal');
                Route::post('autoSchedual', 'autoSchedual')->name('autoSchedual');
                Route::post('cancelSchedule', 'cancelSchedule')->name('cancelSchedule');
                Route::put('confirmFinish', 'confirmFinish')->name('confirmFinish');
                Route::put('approveMaintenance', 'approveMaintenance')->name('approveMaintenance');
        });

Route::get('/maintenance-assessment/{any?}', [MaintenanceAssessmentController::class, 'index'])
        ->where('any', '.*')
        ->middleware(CheckLogin::class)
        ->name('pages.schedual.maintenance_assessment.index');

Route::prefix('/MaintenanceAssessment')
        ->controller(MaintenanceAssessmentController::class)
        ->name('pages.schedual.maintenance_assessment.')
        ->middleware(CheckLogin::class)
        ->group(function () {
                Route::get('employees', 'employees')->name('employees');
                Route::get('detail', 'detail')->name('detail');
                Route::put('store', 'store')->name('store');
                Route::put('updateEmployees', 'updateEmployees')->name('updateEmployees');
                Route::get('monthly', 'monthly')->name('monthly');
        });




Route::prefix('/Schedual')
        ->name('pages.Schedual.')
        ->middleware(CheckLogin::class)
        ->group(function () {

                Route::prefix('/list')
                        ->controller(SchedualViewController::class)
                        ->name('list.')
                        ->group(function () {
                                Route::get('', 'list')->name('list');
                        });

                Route::prefix('/step')
                        ->controller(SchedualStepController::class)
                        ->name('step.')
                        ->group(function () {
                                Route::get('', 'list')->name('list');
                        });


                Route::prefix('/report')
                        ->controller(SchedualReportController::class)
                        ->name('report.')
                        ->group(function () {
                                Route::get('', 'list')->name('list');
                                Route::get('test', 'test')->name('test');
                        });

                Route::prefix('/warning')
                        ->controller(SchedualWarningController::class)
                        ->name('warning.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                                Route::post('propose_date_change', 'proposeDateChange')->name('proposeDateChange');
                                Route::post('accept_date_change', 'acceptDateChange')->name('acceptDateChange');
                                Route::post('reject_date_change', 'rejectDateChange')->name('rejectDateChange');
                                Route::post('propose_material_date_change', 'proposeMaterialDateChange')->name('proposeMaterialDateChange');
                                Route::post('accept_material_date_change', 'acceptMaterialDateChange')->name('acceptMaterialDateChange');
                                Route::post('accept_bulk_material_date', 'acceptBulkMaterialDateChange')->name('acceptBulkMaterialDate');
                                Route::post('reject_material_date_change', 'rejectMaterialDateChange')->name('rejectMaterialDateChange');
                                Route::get('comments/{planMasterId}', 'getComments')->name('getComments');
                                Route::get('history/{planMasterId}', 'getProposalHistory')->name('getProposalHistory');
                                Route::post('comments', 'postComment')->name('postComment');
                        });

                Route::prefix('/yield')
                        ->controller(ShedualYieldController::class)
                        ->name('yield.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                        });

                Route::prefix('/yield_policy')
                        ->controller(YieldPolicyController::class)
                        ->name('yield_policy.')
                        ->group(function () {
                                Route::get('',        'index')->name('index');
                                Route::post('store',  'store')->name('store');
                                Route::post('daily',  'storeDaily')->name('daily');
                                Route::post('check',  'checkYieldPolicy')->name('check');
                                Route::post('wip_stock_limit', 'storeWipStockLimit')->name('wip_stock_limit');
                        });

                Route::prefix('/wip_coverage')
                        ->controller(WipCoverageController::class)
                        ->name('wip_coverage.')
                        ->group(function () {
                                Route::get('',        'index')->name('index');
                                Route::post('view',   'view')->name('view');
                                Route::post('detail', 'detail')->name('detail');
                                Route::post('day_detail', 'dayDetail')->name('day_detail');
                                Route::post('room_view', 'roomView')->name('room_view');
                        });

                Route::prefix('/audit')
                        ->controller(SchedualAuditController::class)
                        ->name('audit.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                                Route::get('daily', 'daily')->name('daily');
                                Route::get('open', 'open')->name('open');
                                Route::get('history', 'history')->name('history');
                                Route::get('compare', 'compare')->name('compare');
                                Route::get('compare_data', 'compare_data')->name('compare_data');
                        });

                Route::prefix('/finised')
                        ->controller(SchedualFinisedController::class)
                        ->name('finised.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                                Route::post('store', 'store')->name('store');
                                Route::post('check_overlap', 'checkOverlap')->name('check_overlap');
                        });

                // Thực thi sản xuất theo phòng: Nhận phòng / Trả phòng
                Route::prefix('/execution')
                        ->controller(ProductionExecutionController::class)
                        ->name('execution.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                                Route::get('plans', 'plans')->name('plans');
                                Route::get('history', 'history')->name('history');
                                Route::post('receive', 'receive')->name('receive');
                                Route::post('release', 'release')->name('release');
                                Route::post('receive_cleaning', 'receiveCleaning')->name('receive_cleaning');
                                Route::post('undo', 'undo')->name('undo');
                                Route::post('change_product', 'changeProduct')->name('change_product');
                                // Công tắc tịnh tuyến lịch: trang Xác nhận hoàn thành đang dùng
                                Route::post('reroute_switch', 'rerouteSwitch')->name('reroute_switch');
                                // Công tắc chung: khu ĐGTC Nhận / Trả phòng theo ĐGSC Online (chỉ Admin)
                                Route::post('packaging_follow', 'packagingFollow')->name('packaging_follow');
                        });

                // Ghi nhận sản xuất: chỉ phòng người đăng nhập đang được phân công (role Executor chỉ vào được trang này)
                Route::prefix('/record')
                        ->controller(ProductionExecutionController::class)
                        ->name('record.')
                        ->group(function () {
                                Route::get('', 'record')->name('index');
                                Route::get('plans', 'plans')->name('plans');
                                Route::get('history', 'history')->name('history');
                                Route::post('receive', 'receive')->name('receive');
                                Route::post('release', 'release')->name('release');
                                Route::post('receive_cleaning', 'receiveCleaning')->name('receive_cleaning');
                                Route::post('undo', 'undo')->name('undo');
                                Route::post('change_product', 'changeProduct')->name('change_product');
                        });

                Route::prefix('/quarantine_room')
                        ->controller(SchedualQuarantineRoomController::class)
                        ->name('quarantine_room.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                                Route::post('store', 'store')->name('store');
                        });

                Route::prefix('/clearning_validation')
                        ->controller(ClearningValidationController::class)
                        ->name('clearning_validation.')
                        ->group(function () {
                                Route::get('', 'index')->name('index');
                        });

                Route::prefix('/receive_packaging')
                        ->controller(ReceivePackagingController::class)
                        ->name('receive_packaging.')
                        ->group(function () {
                                Route::get('', 'list')->name('list');
                                Route::post('store', 'store')->name('store');
                                Route::post('updateInput', 'updateInput')->name('updateInput');
                                Route::post('received', 'received')->name('received');
                                Route::get('getHistory', 'getHistory')->name('getHistory');
                        });
        });



// Trang công khai (không cần đăng nhập, mở từ trang đăng nhập): trạng thái hiện tại các phòng sản xuất theo dữ liệu Thực Thi Sản Xuất
Route::get('/public-production-status', [ProductionExecutionController::class, 'publicView'])->name('pages.execution.public');
