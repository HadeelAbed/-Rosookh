<?php

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| تركيب لمرة واحدة (خارج مجموعة web)
|--------------------------------------------------------------------------
|
| خارج الجلسات عمداً: قبل تنفيذ الهجرات قد لا يوجد جدول جلسات، فلا نريد
| أن يفشل التركيب بسبب SESSION_DRIVER=database.
|
*/

Route::middleware('throttle:10,1')->group(function () {
    Route::get('install', [InstallController::class, 'show'])->name('install.show');
    Route::post('install', [InstallController::class, 'run'])->name('install.run');
});
