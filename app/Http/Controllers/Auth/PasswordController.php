<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * تغيير كلمة المرور للمستخدم المسجّل بعد التحقق من كلمته الحالية.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'current_password.required' => 'أدخل كلمة المرور الحالية.',
            'password.required' => 'أدخل كلمة المرور الجديدة.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min' => 'كلمة المرور يجب أن تكون ٨ أحرف على الأقل.',
        ], [
            'current_password' => 'كلمة المرور الحالية',
            'password' => 'كلمة المرور الجديدة',
        ]);

        $user = $request->user();

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        // إبطال "تذكرني" على الأجهزة الأخرى
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        // إنهاء جلسات الأجهزة الأخرى (عند استخدام جلسات قاعدة البيانات في الإنتاج).
        // تحذير: جدول المشروع باسم «sessions» هو جدول جلسات الحفظ والتسميع،
        // لا جدول جلسات الدخول. لا نحذف منه أبداً، وإلا مسحنا سجل التقدم كله.
        $sessionTable = (string) config('session.table', 'sessions');

        if (config('session.driver') === 'database' && $sessionTable !== 'sessions') {
            DB::table($sessionTable)
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $request->session()->regenerate();

        return back()->with('success', 'تم تحديث كلمة المرور بنجاح.');
    }
}
