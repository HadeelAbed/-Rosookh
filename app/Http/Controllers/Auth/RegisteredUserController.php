<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdultProfile;
use App\Models\ParentProfile;
use App\Models\Profile;
use App\Models\User;
use App\Services\ChildAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request, ChildAccountService $childAccounts)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'type' => ['required', 'in:adult,parent'], // Children created by parents
            // Child details are optional at signup; a parent can add children later.
            'child_nickname' => ['nullable', 'required_with:child_birth_year', 'string', 'max:50'],
            'child_birth_year' => ['nullable', 'required_with:child_nickname', 'integer', 'min:'.(now()->year - 15), 'max:'.(now()->year - 4)],
            'child_avatar' => ['nullable', 'string'],
            'terms' => ['required', 'accepted'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'type' => $request->type,
            'is_active' => true,
        ]);

        // Create base profile
        Profile::create(['user_id' => $user->id]);

        // Create type-specific profile
        if ($request->type === 'adult') {
            $user->assignRole('adult');
            AdultProfile::create([
                'user_id' => $user->id,
                'daily_target_ayahs' => 3,
                'weekly_target_sessions' => 5,
            ]);
        } elseif ($request->type === 'parent') {
            $user->assignRole('parent');
            ParentProfile::create(['user_id' => $user->id]);

            // Child details are optional: create and link the child only if provided.
            if ($request->filled('child_nickname')) {
                $childAccounts->create($user, [
                    'nickname' => $request->child_nickname,
                    'birth_year' => (int) $request->child_birth_year,
                    'avatar_id' => $request->child_avatar,
                    'relationship' => 'parent',
                ]);
            }
        }

        Auth::login($user);

        // رابط التأكيد يُرسل بعد إرجاع الصفحة حتى لا ينتظر المستخدم اتصال SMTP
        // رسالة الترحيب تُرسل بعد تأكيد البريد في VerifyEmailController — مرة واحدة لكل حساب
        defer(function () use ($user) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return redirect($user->getDashboardRoute());
    }
}
