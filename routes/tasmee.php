<?php

use App\Http\Controllers\Api\TasmeeSttController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| تفريغ صوتي بديل للتسميع
|--------------------------------------------------------------------------
|
| ملف منفصل كي لا يتعارض مع تعديلات routes/web.php الجارية. يعمل داخل جلسة
| المستخدم، وللحد من استهلاك الحصة المجانية: 40 مقطعاً في الدقيقة للمستخدم.
|
*/

Route::middleware(['web', 'auth', 'throttle:40,1'])
    ->prefix('api')
    ->name('api.')
    ->group(function () {
        Route::post('tasmee-stt', [TasmeeSttController::class, 'transcribe'])->name('tasmee.stt');
    });
