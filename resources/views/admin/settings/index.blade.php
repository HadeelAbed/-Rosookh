<x-layouts.admin>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-heading text-rosookh-text">إعدادات المنصة</h1>
            <p class="text-rosookh-textMuted">معلومات عامة عن تشغيل رُسوخ</p>
        </div>

        <div class="card p-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm text-rosookh-textMuted">اسم التطبيق</dt>
                    <dd class="font-medium text-rosookh-text">{{ config('app.name') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">البيئة</dt>
                    <dd class="font-medium text-rosookh-text">{{ app()->environment() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">اللغة</dt>
                    <dd class="font-medium text-rosookh-text">{{ config('app.locale') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">المنطقة الزمنية</dt>
                    <dd class="font-medium text-rosookh-text">{{ config('app.timezone') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">محرك الكاش</dt>
                    <dd class="font-medium text-rosookh-text">{{ config('cache.default') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-rosookh-textMuted">محرك الجلسات</dt>
                    <dd class="font-medium text-rosookh-text">{{ config('session.driver') }}</dd>
                </div>
            </dl>
        </div>
    </div>
</x-layouts.admin>
