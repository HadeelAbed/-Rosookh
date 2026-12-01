<x-layouts.adult title="أطفالي">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <span class="eyebrow">العائلة</span>
                <h1 class="page-title mt-2">أطفالي</h1>
                                    <p class="lede text-sm mt-2">
                        من بطاقة كل طفل اختر السورة والآيات اليومية أو مدة الخطة (أسبوع/شهر)، أو ابدأ له خطة جاهزة بضغطة. حين يفتح اسمه من نفس الجوال يبدأ التسميع ويعود إليك بضغطة واحدة.
                    </p>
            </div>
            <a href="{{ route('adult.dashboard') }}" class="btn btn-secondary">الرئيسية</a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl border border-rosookh-blush/30 bg-rosookh-blush/10 text-sm text-rosookh-blush" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card p-6">
            <h2 class="font-heading text-lg text-rosookh-text mb-1">إضافة طفل</h2>
            <p class="text-sm text-rosookh-textMuted mb-4">اسم الطفل وسنة ميلاده فقط — لا حاجة لبريد أو كلمة مرور.</p>

            <form method="POST" action="{{ route('adult.family.store') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto_auto] gap-3 items-end">
                @csrf
                <div>
                    <label for="nickname" class="label">اسم الطفل</label>
                    <input id="nickname" name="nickname" type="text" value="{{ old('nickname') }}" class="input" placeholder="مثال: عبد الرحمن" maxlength="50" required>
                </div>
                <div>
                    <label for="birth_year" class="label">سنة الميلاد (اختياري)</label>
                    <input id="birth_year" name="birth_year" type="number" value="{{ old('birth_year') }}" class="input" min="{{ now()->year - 18 }}" max="{{ now()->year }}" placeholder="{{ now()->year - 9 }}">
                </div>
                <div>
                    <label for="gender" class="label">الجنس</label>
                    <select id="gender" name="gender" class="input">
                        <option value="female" @selected(old('gender') === 'female')>بنت</option>
                        <option value="male" @selected(old('gender') === 'male')>ولد</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">إضافة الطفل</button>
            </form>
        </div>

        <div class="space-y-3">
            <h2 class="font-heading text-lg text-rosookh-text">الأطفال في هذه العائلة ({{ $children->count() }})</h2>

            @forelse ($children as $child)
                <div class="card p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <span class="w-12 h-12 rounded-full bg-rosookh-surface2 border border-rosookh-border flex items-center justify-center text-xl">
                                {{ $child->childProfile?->avatar_id === 'avatar_1' || ! $child->childProfile?->avatar_id ? mb_substr($child->childProfile?->nickname ?? $child->name, 0, 1) : $child->childProfile?->avatar_id }}
                            </span>
                            <div>
                                <p class="font-medium text-rosookh-text">{{ $child->childProfile?->nickname ?? $child->name }}</p>
                                <p class="text-sm text-rosookh-textMuted">
                                    {{ $child->childProfile?->birth_year ? $child->childProfile->getAge() . ' سنوات • ' : '' }}{{ $child->childProfile?->getLevelName() ?? 'بذرة 🌱' }}
                                    • {{ $child->childProfile?->total_stars ?? 0 }} ⭐
                                </p>
                                {{-- جنس الطفل يحدّد صيغة المخاطبة وصوت الترحيب --}}
                                <form method="POST" action="{{ route('adult.family.gender', $child) }}" class="mt-1 flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="gender-{{ $child->id }}" class="text-xs text-rosookh-textMuted">الجنس</label>
                                    <select id="gender-{{ $child->id }}" name="gender" class="rounded-lg border border-rosookh-border bg-white px-2 py-1 text-xs" onchange="this.form.submit()">
                                        <option value="female" @selected(($child->profile?->gender ?? 'female') === 'female')>بنت</option>
                                        <option value="male" @selected($child->profile?->gender === 'male')>ولد</option>
                                    </select>
                                </form>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('adult.family.switch', $child) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-primary">ابدأ باسمه</button>
                            </form>
                            <form method="POST" action="{{ route('adult.family.destroy', $child) }}" onsubmit="return confirm('إزالة هذا الطفل من العائلة؟ سيبقى حسابه وتقدمه محفوظين.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-ghost text-rosookh-blush">إزالة</button>
                            </form>
                        </div>
                    </div>

                    {{-- تعديل الاسم أو سنة الميلاد بعد إضافة الطفل --}}
                    <details class="mt-3 rounded-xl border border-rosookh-border bg-rosookh-surface2/40 px-4 py-2">
                        <summary class="cursor-pointer text-sm text-rosookh-textMuted">تعديل الاسم أو العمر</summary>
                        <form method="POST" action="{{ route('adult.family.update', $child) }}" class="mt-3 grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-3 items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="edit-nickname-{{ $child->id }}" class="label">اسم الطفل</label>
                                <input id="edit-nickname-{{ $child->id }}" name="nickname" type="text" class="input" maxlength="50" required value="{{ $child->childProfile?->nickname ?? $child->name }}">
                            </div>
                            <div>
                                <label for="edit-birth-{{ $child->id }}" class="label">سنة الميلاد</label>
                                <input id="edit-birth-{{ $child->id }}" name="birth_year" type="number" class="input" min="{{ now()->year - 18 }}" max="{{ now()->year }}" value="{{ $child->childProfile?->birth_year }}">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary">حفظ التعديل</button>
                        </form>
                    </details>

                    @php($childPlan = $child->memorizationPlans->first())
                    @php($nextTask = $childPlan?->getNextItem())
                    <div class="mt-4 pt-4 border-t border-rosookh-border space-y-3">
                        @if ($childPlan)
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm text-rosookh-text font-medium">{{ $childPlan->name }}</p>
                                    <p class="text-xs text-rosookh-textMuted mt-0.5">
                                        @if ($nextTask)
                                            المهمة القادمة: {{ $nextTask->surah?->name_ar }} — الآيات {{ $nextTask->ayah_start }}–{{ $nextTask->ayah_end }}
                                        @else
                                            أُنجزت كل مهام هذه الخطة
                                        @endif
                                    </p>
                                </div>
                                <span class="chip">{{ round($childPlan->getProgressPercent()) }}٪</span>
                            </div>
                        @else
                            <p class="text-sm text-rosookh-textMuted">لا مهام بعد — اختر سورة فلا تظهر له «لا مهام اليوم».</p>
                        @endif

                        <form method="POST" action="{{ route('adult.family.plan.store', $child) }}" class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto_auto] gap-3 items-end">
                            @csrf
                            <div>
                                <label for="surah-{{ $child->id }}" class="label">سورة المهام</label>
                                <select id="surah-{{ $child->id }}" name="target_surah_id" class="input" required>
                                    @foreach ($surahs as $surah)
                                        <option value="{{ $surah->id }}">{{ $surah->number }}. {{ $surah->name_ar }} ({{ $surah->ayah_count }} آية)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="ayahs-{{ $child->id }}" class="label">آيات يومياً</label>
                                <input id="ayahs-{{ $child->id }}" type="number" name="daily_target_ayahs" class="input" min="1" max="60" value="3">
                            </div>
                            <div>
                                <label for="duration-{{ $child->id }}" class="label">المدة</label>
                                <select id="duration-{{ $child->id }}" name="duration_days" class="input">
                                    <option value="">حسب الآيات اليومية</option>
                                    <option value="7">أنجزها في أسبوع</option>
                                    <option value="14">في أسبوعين</option>
                                    <option value="30">في شهر</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-secondary">{{ $childPlan ? 'خطة جديدة' : 'أضف مهامه' }}</button>
                        </form>

                        @if ($readyPlans->isNotEmpty())
                            <form method="POST" action="{{ route('adult.family.plan.ready', $child) }}" class="rounded-xl border border-rosookh-primary/25 bg-rosookh-primary/5 p-4 space-y-3">
                                @csrf
                                <p class="text-sm font-medium text-rosookh-text">أو اختر خطة جاهزة مناسبة للأطفال</p>
                                <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-3 items-end">
                                    <div>
                                        <label for="ready-{{ $child->id }}" class="label">الخطط الجاهزة</label>
                                        <select id="ready-{{ $child->id }}" name="ready_plan" class="input" required>
                                            @foreach ($readyPlans as $ready)
                                                <option value="{{ $ready['key'] }}">{{ $ready['emoji'] }} {{ $ready['name'] }} — {{ $ready['ayahs'] }} آية في {{ $ready['days'] }} يوم</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary">ابدأ هذه الخطة</button>
                                </div>
                                <p class="text-xs text-rosookh-textMuted">خطط مرتبة من الأسهل إلى الأصعب — تُولّد المهام اليومية تلقائياً وتظهر للطفل فوراً.</p>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card p-10 text-center">
                    <h3 class="font-heading text-lg text-rosookh-text">لا أطفال بعد</h3>
                    <p class="lede text-sm mt-2">أضف أول طفل من النموذج أعلاه، ثم اضغط «ابدأ باسمه» عندما يجيء ليسمّع.</p>
                </div>
            @endforelse
        </div>

        @if ($children->isNotEmpty())
            <p class="text-xs text-rosookh-textMuted">
                عند الدخول باسم طفل يظهر في أعلى صفحته زر «رجوع إلى حسابي» ليعود الجوال إليك.
            </p>
        @endif
    </div>
</x-layouts.adult>
