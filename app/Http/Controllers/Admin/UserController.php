<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles')->latest();

        if ($request->filled('role')) {
            $query->where('type', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('name', '!=', 'admin')->get();

        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'type' => ['required', 'in:adult,child,parent,admin'],
            'is_active' => ['boolean'],
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'type' => $request->type,
            'is_active' => $request->boolean('is_active', true),
            // الحساب الذي ينشئه الأدمن لا يحتاج رسالة تأكيد لا تصله من الاستضافة المجانية
            'email_verified_at' => $request->boolean('verify_email', true) ? now() : null,
        ]);

        if ($request->filled('roles')) {
            $user->syncRoles($request->input('roles'));
        } else {
            $user->assignRole($request->type);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'تم إنشاء المستخدم بنجاح');
    }

    public function edit(User $user)
    {
        $roles = Role::where('name', '!=', 'admin')->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'type' => ['required', 'in:adult,child,parent,admin'],
            'is_active' => ['boolean'],
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $isSelf = $user->id === auth()->id();
        $roles = $request->filled('roles') ? (array) $request->input('roles') : null;

        // حماية الأدمن من إزالة صلاحياته عن نفسه أو تعطيل حسابه
        if ($isSelf) {
            if ($request->type !== User::TYPE_ADMIN) {
                return back()->withInput()->with('error', 'لا يمكنك تغيير نوع حسابك بنفسك.');
            }

            if (! $request->boolean('is_active')) {
                return back()->withInput()->with('error', 'لا يمكنك تعطيل حسابك بنفسك.');
            }

            // الحقل لا يعرض دور الأدمن، لذا نعيد إضافته بدل رفض الطلب
            if (is_array($roles)) {
                $roles = array_values(array_unique(array_merge($roles, ['admin'])));
            }
        }

        // حماية آخر أدمن في النظام من التخفيض أو التعطيل
        $losesAdminRole = $user->hasRole('admin') && (
            $request->type !== User::TYPE_ADMIN
            || ! $request->boolean('is_active')
            || (is_array($roles) && ! in_array('admin', $roles, true))
        );

        if ($losesAdminRole && $this->adminCount() <= 1) {
            return back()->withInput()->with('error', 'لا يمكن تعديل حساب الأدمن الأخير.');
        }

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'type' => $request->type,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        // توثيق البريد أو إلغاؤه من لوحة الإدارة
        $verified = $request->boolean('verify_email');

        if ($verified && $user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        } elseif (! $verified && $user->email_verified_at !== null) {
            $user->forceFill(['email_verified_at' => null])->save();
        }

        if ($request->type === User::TYPE_ADMIN) {
            // حساب من نوع أدمن يجب أن يحمل دور الأدمن دائماً، وإلا فقد الوصول للوحة
            $roles = array_values(array_unique(array_merge($roles ?? $user->getRoleNames()->all(), ['admin'])));
            $user->syncRoles($roles);
        } elseif (is_array($roles)) {
            $user->syncRoles($roles);
        } elseif ($user->hasRole('admin')) {
            // تغيّر النوع من أدمن إلى غيره: لا يجوز أن يبقى دور الأدمن
            $user->removeRole('admin');
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'تم تحديث المستخدم بنجاح');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك حذف حسابك');
        }

        if ($user->hasRole('admin') && $this->adminCount() <= 1) {
            return back()->with('error', 'لا يمكن حذف آخر أدمن في النظام.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'تم حذف المستخدم بنجاح');
    }

    private function adminCount(): int
    {
        return User::role('admin')->count();
    }
}
