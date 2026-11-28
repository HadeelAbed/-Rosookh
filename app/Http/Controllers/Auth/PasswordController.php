<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        $request->session()->regenerate();

        return back()->with('success', 'تم تحديث كلمة المرور بنجاح.');
    }
}
