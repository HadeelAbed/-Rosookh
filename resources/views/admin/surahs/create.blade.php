<x-layouts.admin>
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">إضافة سورة</h1>
            <p class="text-rosookh-textMuted">بيانات السورة وموقعها في المصحف</p>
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

        <form method="POST" action="{{ route('admin.surahs.store') }}" class="card p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="number" class="label">رقم السورة</label>
                    <input type="number" id="number" name="number" class="input" value="{{ old('number') }}" min="1" max="114" required>
                </div>
                <div class="input-group">
                    <label for="ayah_count" class="label">عدد الآيات</label>
                    <input type="number" id="ayah_count" name="ayah_count" class="input" value="{{ old('ayah_count') }}" min="1" required>
                </div>
                <div class="input-group">
                    <label for="name_ar" class="label">الاسم بالعربية</label>
                    <input type="text" id="name_ar" name="name_ar" class="input" value="{{ old('name_ar') }}" required>
                </div>
                <div class="input-group">
                    <label for="name_en" class="label">الاسم بالإنجليزية</label>
                    <input type="text" id="name_en" name="name_en" class="input" value="{{ old('name_en') }}" required>
                </div>
                <div class="input-group">
                    <label for="name_transliteration" class="label">النقل الصوتي</label>
                    <input type="text" id="name_transliteration" name="name_transliteration" class="input" value="{{ old('name_transliteration') }}" required>
                </div>
                <div class="input-group">
                    <label for="revelation_type" class="label">النزول</label>
                    <select id="revelation_type" name="revelation_type" class="input">
                        <option value="meccan" {{ old('revelation_type') === 'meccan' ? 'selected' : '' }}>مكية</option>
                        <option value="medinan" {{ old('revelation_type') === 'medinan' ? 'selected' : '' }}>مدنية</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="input-group">
                    <label for="page_start" class="label">صفحة البداية</label>
                    <input type="number" id="page_start" name="page_start" class="input" value="{{ old('page_start') }}" min="1" max="604" required>
                </div>
                <div class="input-group">
                    <label for="page_end" class="label">صفحة النهاية</label>
                    <input type="number" id="page_end" name="page_end" class="input" value="{{ old('page_end') }}" min="1" max="604" required>
                </div>
                <div class="input-group">
                    <label for="juz_start" class="label">جزء البداية</label>
                    <input type="number" id="juz_start" name="juz_start" class="input" value="{{ old('juz_start') }}" min="1" max="30" required>
                </div>
                <div class="input-group">
                    <label for="juz_end" class="label">جزء النهاية</label>
                    <input type="number" id="juz_end" name="juz_end" class="input" value="{{ old('juz_end') }}" min="1" max="30" required>
                </div>
                <div class="input-group">
                    <label for="hizb_start" class="label">حزب البداية</label>
                    <input type="number" id="hizb_start" name="hizb_start" class="input" value="{{ old('hizb_start') }}" min="1" max="60" required>
                </div>
                <div class="input-group">
                    <label for="hizb_end" class="label">حزب النهاية</label>
                    <input type="number" id="hizb_end" name="hizb_end" class="input" value="{{ old('hizb_end') }}" min="1" max="60" required>
                </div>
                <div class="input-group">
                    <label for="rub_el_hizb_start" class="label">ربع البداية</label>
                    <input type="number" id="rub_el_hizb_start" name="rub_el_hizb_start" class="input" value="{{ old('rub_el_hizb_start') }}" min="1" max="240" required>
                </div>
                <div class="input-group">
                    <label for="rub_el_hizb_end" class="label">ربع النهاية</label>
                    <input type="number" id="rub_el_hizb_end" name="rub_el_hizb_end" class="input" value="{{ old('rub_el_hizb_end') }}" min="1" max="240" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div class="input-group">
                    <label for="ruku_count" class="label">عدد الركوعات</label>
                    <input type="number" id="ruku_count" name="ruku_count" class="input" value="{{ old('ruku_count', 0) }}" min="0" required>
                </div>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="bismillah_pre" value="1" class="w-4 h-4" {{ old('bismillah_pre', true) ? 'checked' : '' }}>
                    <span class="text-sm text-rosookh-text">تبدأ بالبسملة</span>
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary">حفظ</button>
                <a href="{{ route('admin.surahs.index') }}" class="btn-outline">إلغاء</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
