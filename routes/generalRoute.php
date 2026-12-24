<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\General\HomeController;
use App\Http\Controllers\General\SwitchProductionController;
use App\Http\Controllers\HomeController as ControllersHomeController;
use App\Http\Middleware\CheckLogin;
use Illuminate\Support\Facades\Route;


Route::get('/', [LoginController::class, 'showLogin']);

Route::post('/', [LoginController::class, 'login'])->name('login');

Route::post('/changePassword', [LoginController::class, 'changePassword'])->name('changePassword');

// Nhập lại mật khẩu trước thao tác quan trọng (Gantt)
Route::post('/confirmPassword', [LoginController::class, 'confirmPassword'])->middleware(\App\Http\Middleware\CheckLogin::class)->name('confirmPassword');

Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/home', [HomeController::class, 'showHomeForm'])->name('pages.general.home')->middleware(CheckLogin::class);

Route::get('/switch', [SwitchProductionController::class, 'switchProduction'])->name('switch')->middleware(CheckLogin::class);







?>