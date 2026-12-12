<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Encouragement;
use App\Models\ParentChild;
use App\Models\User;
use App\Services\ChildAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChildController extends Controller
{
    public function index()
    {
        $parent = Auth::user();

        $children = $parent->children()
            ->wherePivot('status', 'active')
            ->with('childProfile')
            ->get();

        $pending = $parent->children()
            ->wherePivot('status', 'pending')
            ->with('childProfile')
            ->get();

        return view('parent.children.index', compact('children', 'pending'));
    }

    public function store(Request $request)
    {
        $parent = Auth::user();

        // تأكيد الملكية: كلمة سر الطفل نفسها، فلا يربط أحد طفلاً لا يعرفه
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'child_password' => ['required', 'string'],
            'relationship' => ['nullable', 'string', 'in:father,mother,guardian,teacher'],
        ], [], [
            'email' => 'البريد الإلكتروني',
            'child_password' => 'كلمة سر الطفل',
            'relationship' => 'صلة القرابة',
        ]);

        $child = User::where('email', $data['email'])->first();

        // حدّ للمحاولات حسب بريد الطفل: لا تخمين لكلمة السر بلا نهاية
        $key = 'link-child:'.Str::lower($data['email']);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput()->with('error', 'محاولات كثيرة. حاول بعد ساعة.');
        }

        // رسالة واحدة للبريد المجهول وللرقم الخاطئ: لا نكشف حسابات الأطفال
        if (! $child || ! $child->hasRole('child') || ! Hash::check($data['child_password'], $child->password)) {
            RateLimiter::hit($key, 3600);

            return back()->withInput()->with('error', 'البريد أو كلمة السر غير صحيحة.');
        }

        RateLimiter::clear($key);

        if ($child->id === $parent->id) {
            return back()->withInput()->with('error', 'لا يمكن ربط حسابك بحسابك نفسه.');
        }

        $link = ParentChild::where('parent_id', $parent->id)
            ->where('child_id', $child->id)
            ->first();

        if ($link && $link->status === 'active') {
            return back()->with('error', 'هذا الحساب مرتبط بك بالفعل.');
        }

        $attributes = [
            'status' => 'active',
            'approved_at' => now(),
            'revoked_at' => null,
            'relationship' => $data['relationship'] ?? 'guardian',
        ];

        if ($link) {
            $link->update($attributes);
        } else {
            ParentChild::create($attributes + [
                'parent_id' => $parent->id,
                'child_id' => $child->id,
            ]);
        }

        return redirect()
            ->route('parent.children.index')
            ->with('success', 'تم ربط حساب '.($child->childProfile?->nickname ?? $child->name).' بحسابك.');
    }

    /**
     * Create a brand new child account and link it to the signed-in parent.
     */
    public function createChild(Request $request, ChildAccountService $childAccounts)
    {
        $data = $request->validate([
            'nickname' => ['required', 'string', 'max:50'],
            'birth_year' => ['required', 'integer', 'min:'.(now()->year - 15), 'max:'.(now()->year - 4)],
            'gender' => ['nullable', 'in:male,female'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [], [
            'nickname' => 'اسم الطفل',
            'birth_year' => 'سنة الميلاد',
            'gender' => 'جنس الطفل',
            'email' => 'بريد الدخول',
            'password' => 'كلمة المرور',
        ]);

        $child = $childAccounts->create(Auth::user(), [
            'nickname' => $data['nickname'],
            'birth_year' => (int) $data['birth_year'],
            'email' => $data['email'],
            'password' => $data['password'],
            'relationship' => 'parent',
            'gender' => $data['gender'] ?? null,
        ]);

        return redirect()
            ->route('parent.child.show', $child)
            ->with('success', 'تم إنشاء حساب '.$data['nickname'].' وربطه بحسابك. يمكنك الآن إعداد خطة حفظ له.');
    }

    public function encourage(Request $request, User $child)
    {
        $this->ensureLinked($child);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:300'],
        ]);

        $encouragement = Encouragement::create([
            'parent_id' => Auth::id(),
            'child_id' => $child->id,
            'message' => $data['message'] ?? 'أنا فخور بك، واصل تقدمك 🌱',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم إرسال التشجيع بنجاح',
                'id' => $encouragement->id,
            ]);
        }

        return back()->with('success', 'وصلت رسالة التشجيع إلى '.($child->childProfile?->nickname ?? $child->name).'.');
    }

    public function updateCredentials(Request $request, User $child)
    {
        $this->ensureLinked($child);
        abort_unless($child->isChild(), 403);

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($child->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [], [
            'email' => 'بريد الدخول',
            'password' => 'كلمة المرور',
        ]);

        $child->email = $data['email'];
        $child->email_verified_at = now();

        if (! empty($data['password'])) {
            $child->password = Hash::make($data['password']);
            $child->setRememberToken(Str::random(60));
        }

        $child->save();

        // تغيير كلمة السر ينهي جلسات الطفل المفتوحة
        if (! empty($data['password'])) {
            DB::table(config('session.table'))->where('user_id', $child->id)->delete();
        }

        return back()->with('success', 'تم تحديث بيانات دخول '.($child->childProfile?->nickname ?? $child->name).'.');
    }

    public function approve(User $child)
    {
        // الموافقة على طلب معلّق فقط: رابط ملغي لا يُنعش بلا كلمة سر
        $link = ParentChild::where('parent_id', Auth::id())
            ->where('child_id', $child->id)
            ->where('status', 'pending')
            ->first();

        abort_if($link === null, 403);

        $link->update(['status' => 'active', 'approved_at' => now(), 'revoked_at' => null]);

        return back()->with('success', 'تم قبول طلب الربط.');
    }

    public function revoke(User $child)
    {
        $this->updateStatus($child, 'revoked');

        return back()->with('success', 'تم إلغاء ربط الحساب.');
    }

    public function reject(User $child)
    {
        $this->updateStatus($child, 'revoked');

        return back()->with('success', 'تم رفض طلب الربط.');
    }

    private function ensureLinked(User $child): void
    {
        abort_unless(
            ParentChild::where('parent_id', Auth::id())
                ->where('child_id', $child->id)
                ->where('status', 'active')
                ->exists(),
            403
        );
    }

    private function updateStatus(User $child, string $status): void
    {
        $link = ParentChild::where('parent_id', Auth::id())
            ->where('child_id', $child->id)
            ->firstOrFail();

        $link->update([
            'status' => $status,
            'approved_at' => $status === 'active' ? now() : $link->approved_at,
            'revoked_at' => $status === 'revoked' ? now() : null,
        ]);
    }
}
