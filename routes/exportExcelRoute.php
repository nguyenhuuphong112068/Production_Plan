<?php

use App\Http\Controllers\Pages\Category\ProductCategoryController;
use App\Http\Controllers\Pages\Plan\ProductionPlanController;
use App\Http\Controllers\Pages\Schedual\SchedualViewController;
use App\Http\Middleware\ExportApiKey;
use Illuminate\Support\Facades\Route;

///exportExcel/Schedual/list_API
Route::prefix('/exportExcel')
->name('pages.exportExcel.')
->group(function(){

    Route::prefix('/FP')
    ->name('FP.')
    ->controller(ProductCategoryController::class)
    ->group(function(){
            Route::get('getJsonFPCategory','getJsonFPCategory')->middleware(ExportApiKey::class)->name('getJsonFPCategory'); 
    });

     Route::prefix('/Plan_feekback')
    ->name('Plan_feekback.')
    ->controller(ProductionPlanController::class)
    ->group(function(){
            Route::get('open_feedback_API','open_feedback_API')->name('open_feedback_API'); 
            //Route::get('open_plan_master_API','open_plan_master_API')->name('open_plan_master_API'); 
    });

    Route::prefix('/Schedual')
        ->name('Schedual.')
        ->controller(SchedualViewController::class)
        ->group(function(){
        // Dữ liệu cho hệ thống / file Excel bên ngoài: cần ?key= (PM_EXCEL_API_KEY) hoặc đã đăng nhập PMS
        Route::get('list_API','list_API')->middleware(ExportApiKey::class)->name('list_API'); 
    });


 

});
   

?>