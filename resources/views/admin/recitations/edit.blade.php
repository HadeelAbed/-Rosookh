<x-layouts.admin>
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">تعديل القارئ: {{ $recitation->name_ar }}</h1>
            <p class="text-rosookh-textMuted">{{ $recitation->slug }}</p>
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

        <form method="POST" action="{{ route('admin.recitations.update', $recitation) }}" class="card p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="input-group">
                    <label for="slug" class="label">المعرّف (slug)</label>
                    <input type="text" id="slug" name="slug" class="input" value="{{ old('slug', $recitation->slug) }}" required>
                </div>
                <div class="input-group">
                    <label for="name" class="label">الاسم بالإنجليزية</label>
                    <input type="text" id="name" name="name" class="input" value="{{ old('name', $recitation->name) }}" required>
                </div>
                <div class="input-group">
                    <label for="name_ar" class="label">الاسم بالعربية</label>
                    <input type="text" id="name_ar" name="name_ar" class="input" value="{{ old('name_ar', $recitation->name_ar) }}" required>
                </div>
                <div class="input-group">
                    <label for="style" class="label">الأسلوب</label>
                    <select id="style" name="style" class="input">
                        @foreach (['murattal' => 'مرتل', 'mujawwad' => 'مجوّد', 'teaching' => 'تعليمي'] as $value => $label)
                            <option value="{{ $value }}" {{ old('style', $recitation->style) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="input-group">
                    <label for="quality" class="label">الجودة</label>
                    <input type="text" id="quality" name="quality" class="input" value="{{ old('quality', $recitation->quality) }}" required>
                </div>
                <div class="input-group">
                    <label for="sort_order" class="label">الترتيب</label>
                    <input type="number" id="sort_order" name="sort_order" class="input" value="{{ old('sort_order', $recitation->sort_order) }}" min="0">
                </div>
            </div>

            <div class="input-group">
                <label for="source_url" class="label">رابط المصدر (اختياري)</label>
                <input type="url" id="source_url" name="source_url" class="input" value="{{ old('source_url', $recitation->source_url) }}">
            </div>

            <div class="input-group">
                <label for="license_info" class="label">معلومات الترخيص (اختياري)</label>
                <textarea id="license_info" name="license_info" class="input" rows="2">{{ old('license_info', $recitation->license_info) }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-6">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" value="1" class="w-4 h-4" {{ old('is_active', $recitation->is_active) ? 'checked' : '' }}>
                    <span class="text-sm text-rosookh-text">نشط</span>
                </label>
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="is_default" value="1" class="w-4 h-4" {{ old('is_default', $recitation->is_default) ? 'checked' : '' }}>
                    <span class="text-sm text-rosookh-text">القارئ الافتراضي</span>
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="btn-primary">حفظ التغييرات</button>
                <a href="{{ route('admin.recitations.index') }}" class="btn-outline">إلغاء</a>
            </div>
        </form>
    </div>
</x-layouts.admin>
