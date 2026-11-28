@props(['child' => false])

@auth
<div data-feedback-root>
    <button type="button" data-feedback-open
            class="fixed {{ $child ? 'bottom-24 md:bottom-6' : 'bottom-6' }} left-4 z-40 inline-flex items-center gap-2 rounded-full bg-rosookh-primary text-rosookh-ink px-4 py-3 shadow-lg hover:bg-rosookh-primary/90 transition-colors"
            aria-haspopup="dialog" aria-controls="feedback-modal">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-1.5 6.5L21 21l-1.4-4.2A8 8 0 104.5 19.6z"/></svg>
        <span class="text-sm font-bold">{{ $child ? 'قل لنا رأيك' : 'رأيك يهمنا' }}</span>
    </button>

    <div id="feedback-modal" data-feedback-modal
         class="hidden fixed inset-0 z-[70] bg-black/60 backdrop-blur-sm items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="feedback-title">
        <div class="card w-full max-w-lg p-6 relative max-h-[90vh] overflow-y-auto">
            <button type="button" data-feedback-close
                    class="absolute top-3 left-3 w-8 h-8 rounded-full bg-rosookh-secondary/60 text-rosookh-textMuted hover:text-rosookh-text flex items-center justify-center"
                    aria-label="إغلاق">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>

            <h2 id="feedback-title" class="font-heading text-xl text-rosookh-text mb-1">شاركنا رأيك</h2>
            <p class="text-sm text-rosookh-textMuted mb-5">
                {{ $child ? 'رأيك يساعدنا نجعل رُسوخ أحلى 🌟' : 'اقتراح أو ملاحظة أو مشكلة واجهتك — كل رسالة نقرأها بعناية.' }}
            </p>

            <form method="POST" action="{{ route('feedback.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="page_url" value="{{ url()->current() }}">

                <fieldset>
                    <legend class="text-sm font-medium text-rosookh-text mb-2">نوع الرسالة</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Models\Feedback::TYPES as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $value }}" class="peer sr-only" @checked(old('type', 'suggestion') === $value)>
                                <span class="inline-flex px-3 py-1.5 rounded-full border border-rosookh-border text-sm text-rosookh-textMuted peer-checked:bg-rosookh-primary/15 peer-checked:text-rosookh-primary peer-checked:border-rosookh-primary/40 peer-focus-visible:ring-2 peer-focus-visible:ring-rosookh-primary/40">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('type')
                        <p class="text-xs text-rosookh-blush mt-1">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="feedback-message" class="block text-sm font-medium text-rosookh-text mb-1">رسالتك</label>
                    <textarea id="feedback-message" name="message" rows="4" required minlength="5" maxlength="2000"
                              class="input w-full"
                              placeholder="{{ $child ? 'مثلاً: أحببت صفحة الشجرة…' : 'اكتب ملاحظتك بالتفصيل…' }}">{{ old('message') }}</textarea>
                    @error('message')
                        <p class="text-xs text-rosookh-blush mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="feedback-email" class="block text-sm font-medium text-rosookh-text mb-1">بريدك للتواصل (اختياري)</label>
                    <input id="feedback-email" type="email" name="email" dir="ltr"
                           value="{{ old('email', auth()->user()->email) }}" class="input w-full">
                    @error('email')
                        <p class="text-xs text-rosookh-blush mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">إرسال الملاحظة</button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-feedback-modal]');
    if (!modal) return;

    const openButtons = document.querySelectorAll('[data-feedback-open]');
    const closeButtons = modal.querySelectorAll('[data-feedback-close]');
    const message = modal.querySelector('#feedback-message');

    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        message?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    openButtons.forEach(btn => btn.addEventListener('click', openModal));
    closeButtons.forEach(btn => btn.addEventListener('click', closeModal));

    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    // إعادة فتح النافذة عند وجود خطأ في إرسال الملاحظة
    @if ($errors->has('type') || $errors->has('message') || $errors->has('email'))
        openModal();
    @endif
});
</script>
@endpush
@endauth
