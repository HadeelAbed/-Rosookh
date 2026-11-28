<x-layouts.adult>
    <div class="max-w-2xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-heading text-rosookh-primary">إنشاء خطة حفظ جديدة</h1>
                <p class="text-rosookh-textMuted">اختر ما تريد حفظه وحدد أهدافك اليومية</p>
            </div>
            <a href="{{ route('adult.plan.index') }}" class="btn-outline">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                العودة
            </a>
        </div>

        <form method="POST" action="{{ route('adult.plan.store') }}" class="space-y-6" id="plan-form">
            @csrf

            <!-- Basic Info -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">معلومات الخطة</h2>
                <div class="space-y-4">
                    <div class="input-group">
                        <label for="name" class="label">اسم الخطة</label>
                        <input type="text" id="name" name="name" class="input" placeholder="مثال: حفظ سورة البقرة، جزء عم، الصفحات 1-20" required>
                    </div>
                    <div class="input-group">
                        <label for="description" class="label">الوصف (اختياري)</label>
                        <textarea id="description" name="description" class="input min-h-[80px]" placeholder="أهدافك، ملاحظات، دافعك..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Target Type -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">ماذا تريد أن تحفظ؟</h2>

                <div class="space-y-3" id="target-type-options">
                    @foreach (['surah' => ['سورة محددة', '📖', 'اختر سورة واحدة لحفظها كاملة'], 'juz' => ['جزء من القرآن', '📚', 'احفظ جزء كامل (جزء عم، جزء تبارك، إلخ)'], 'page_range' => ['نطاق صفحات', '📄', 'حدد صفحات متتالية (مثال: الصفحات 1-20)'], 'custom' => ['نطاق آيات مخصص', '🎯', 'حدد سورة وآية بداية ونهاية بدقة']] as $type => $info)
                        <button type="button" class="target-type-btn p-4 rounded-xl border-2 border-rosookh-border hover:border-rosookh-primary/50 transition-all text-right w-full relative group"
                                data-type="{{ $type }}">
                            <input type="radio" name="target_type" value="{{ $type }}" class="sr-only" {{ $loop->first ? 'checked' : '' }}>
                            <div class="flex items-center gap-4">
                                <span class="text-3xl">{{ $info[1] }}</span>
                                <div class="flex-1">
                                    <p class="font-medium text-rosookh-text">{{ $info[0] }}</p>
                                    <p class="text-sm text-rosookh-textMuted">{{ $info[2] }}</p>
                                </div>
                                <svg class="w-6 h-6 text-rosookh-textMuted group-hover:text-rosookh-primary transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                        </button>
                    @endforeach
                </div>

                <!-- Dynamic Target Fields -->
                <div id="target-fields" class="mt-6 space-y-4">
                    <!-- Surah Select -->
                    <div id="target-surah" class="target-field">
                        <label for="target_surah_id" class="label">اختر السورة</label>
                        <select id="target_surah_id" name="target_surah_id" class="input">
                            <option value="">-- اختر سورة --</option>
                            @foreach ($surahs as $surah)
                                <option value="{{ $surah->id }}">{{ $surah->number }} - {{ $surah->name_ar }} ({{ $surah->ayah_count }} آية)</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Juz Select -->
                    <div id="target-juz" class="target-field hidden">
                        <label for="target_juz" class="label">اختر الجزء</label>
                        <select id="target_juz" name="target_juz" class="input">
                            <option value="">-- اختر جزء --</option>
                            @for ($i = 1; $i <= 30; $i++)
                                <option value="{{ $i }}">الجزء {{ $i }}</option>
                            @endfor
                        </select>
                    </div>

                    <!-- Page Range -->
                    <div id="target-page_range" class="target-field hidden">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="input-group">
                                <label for="start_page" class="label">صفحة البداية</label>
                                <input type="number" id="start_page" name="start_page" class="input" min="1" max="604" placeholder="1">
                            </div>
                            <div class="input-group">
                                <label for="end_page" class="label">صفحة النهاية</label>
                                <input type="number" id="end_page" name="end_page" class="input" min="1" max="604" placeholder="20">
                            </div>
                        </div>
                    </div>

                    <!-- Custom Range -->
                    <div id="target-custom" class="target-field hidden">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="input-group">
                                <label for="start_surah" class="label">سورة البداية</label>
                                <select id="start_surah" name="start_surah_id" class="input">
                                    <option value="">-- اختر --</option>
                                    @foreach ($surahs as $surah)
                                        <option value="{{ $surah->id }}">{{ $surah->number }} - {{ $surah->name_ar }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="start_ayah" class="label">آية البداية</label>
                                <input type="number" id="start_ayah" name="start_ayah" class="input" min="1" placeholder="1">
                            </div>
                            <div class="input-group">
                                <label for="end_surah" class="label">سورة النهاية</label>
                                <select id="end_surah" name="end_surah_id" class="input">
                                    <option value="">-- اختر --</option>
                                    @foreach ($surahs as $surah)
                                        <option value="{{ $surah->id }}">{{ $surah->number }} - {{ $surah->name_ar }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="end_ayah" class="label">آية النهاية</label>
                                <input type="number" id="end_ayah" name="end_ayah" class="input" min="1" placeholder="7">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Goals -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">أهدافك اليومية والأسبوعية</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="input-group">
                        <label for="daily_target_ayahs" class="label">آيات يومياً</label>
                        <input type="number" id="daily_target_ayahs" name="daily_target_ayahs" class="input" value="3" min="1" max="50">
                        <p class="helper-text">كم آية تريد حفظها كل يوم؟ (3-5 آيات مناسب للمبتدئين)</p>
                    </div>
                    <div class="input-group">
                        <label for="weekly_target_sessions" class="label">جلسات أسبوعياً</label>
                        <input type="number" id="weekly_target_sessions" name="weekly_target_sessions" class="input" value="5" min="1" max="7">
                        <p class="helper-text">كم يوم في الأسبوع ستحفظ؟</p>
                    </div>
                </div>
            </div>

            <!-- Start Date -->
            <div class="card p-6">
                <h2 class="font-heading text-lg text-rosookh-text mb-4">موعد البدء</h2>
                <div class="input-group">
                    <label for="start_date" class="label">تاريخ البدء</label>
                    <input type="date" id="start_date" name="start_date" class="input" value="{{ now()->format('Y-m-d') }}" required>
                </div>
            </div>

            <!-- Submit -->
            <div class="flex justify-end gap-3 pt-4">
                <a href="{{ route('adult.plan.index') }}" class="btn-secondary">إلغاء</a>
                <button type="submit" class="btn-primary btn-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    إنشاء الخطة
                </button>
            </div>
        </form>
    </div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeButtons = document.querySelectorAll('.target-type-btn');
    const targetFields = document.querySelectorAll('.target-field');

    typeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            // Update radio
            btn.querySelector('input[type="radio"]').checked = true;

            // Update UI
            typeButtons.forEach(b => {
                b.classList.remove('border-rosookh-primary', 'bg-rosookh-primary/5');
                b.classList.add('border-rosookh-border');
            });
            btn.classList.remove('border-rosookh-border');
            btn.classList.add('border-rosookh-primary', 'bg-rosookh-primary/5');

            // Show/hide fields
            const type = btn.dataset.type;
            targetFields.forEach(field => {
                field.classList.add('hidden');
            });
            document.getElementById(`target-${type}`)?.classList.remove('hidden');
        });
    });
});
</script>
@endpush

</x-layouts.adult>
