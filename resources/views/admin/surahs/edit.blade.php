<x-layouts.admin>
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">تعديل السورة: {{ $surah->name_ar }}</h1>
            <p class="text-rosookh-textMuted">السورة رقم {{ $surah->number }}</p>
        </div>

        @if ($errors->any())
            <div class="p-4 bg-rosookh-blush/10 border border-rosookh-blush/35 text-rosookh-blush rounded-lg" role="alert">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.surahs.update', $surah) }}" class="card p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="number" class="label">رقم السورة</label>
                    <input type="number" id="number" name="number" class="input" value="{{ old('number', $surah->number) }}" min="1" max="114" required>
                </div>
                <div class="input-group">
                    <label for="ayah_count" class="label">عدد الآيات</label>
                    <input type="number" id="ayah_count" name="ayah_count" class="input" value="{{ old('ayah_count', $surah->ayah_count) }}" min="1" required>
                </div>
                <div class="input-group">
                    <label for="name_ar" class="label">الاسم بالعربية</label>
                    <input type="text" id="name_ar" name="name_ar" class="input" value="{{ old('name_ar', $surah->name_ar) }}" required>
                </div>
                <div class="input-group">
                    <label for="name_en" class="label">الاسم بالإنجليزية</label>
                    <input type="text" id="name_en" name="name_en" class="input" value="{{ old('name_en', $surah->name_en) }}" required>
                </div>
                <div class="input-group">
                    <label for="name_transliteration" class="label">النقل الصوتي</label>
                    <input type="text" id="name_transliteration" name="name_transliteration" class="input" value="{{ old('name_transliteration', $surah->name_transliteration) }}" required>
                </div>
                <div class="input-group">
                    <label for="revelation_type" class="label">النزول</label>
                    <select id="revelation_type" name="revelation_type" class="input">
                        <option value="meccan" {{ old('revelation_type', $surah->revelation_type) === 'meccan' ? 'selected' : '' }}>مكية</option>
                        <option value="medinan" {{ old('revelation_type', $surah->revelation_type) === 'medinan' ? 'selected' : '' }}>مدنية</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach (['page_start' => 'صفحة البداية', 'page_end' => 'صفحة النهاية', 'juz_start' => 'جزء البداية', 'juz_end' => 'جزء النهاية', 'hizb_start' => 'حزب البداية', 'hizb_end' => 'حزب النهاية', 'rub_el_hizb_start' => 'ربع البداية', 'rub_el_hizb_end' => 'ربع النهاية'] as $field => $label)
                    <div class="input-group">
                        <label for="{{ $field }}" class="label">{{ $label }}</label>
                        <input type="number" id="{{ $field }}" name="{{ $field }}" class="input" value="{{ old($field, $surah->{$field}) }}" min="1" required>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div class="input-group">
                    <label for="ruku_count" class="label">عدد الركوعات</label>
                    <input type="number" id="ruku_count" name="ruku_count" class="input" value="{{ old('ruku_count', $surah->ruku_count) }}" min="0" required>
                </div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="bismillah_pre" value="1" class="w-4 h-4" {{ old('bismillah_pre', $surah->bismillah_pre) ? 'checked' : '' }}>
                    <span class="text-sm text-rosookh-text">تبدأ بالبسملة</span>
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary">حفظ التغييرات</button>
                <a href="{{ route('admin.surahs.index') }}" class="btn-outline">إلغاء</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
