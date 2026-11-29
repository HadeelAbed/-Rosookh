<x-layouts.child>
    <div class="max-w-2xl mx-auto space-y-6">
        {{-- شجرتي الآن --}}
        <div class="card rounded-3xl p-6 text-center border-2 border-rosookh-primary/25 bg-gradient-to-b from-rosookh-secondary to-transparent">
            <span class="text-7xl block mb-2" id="tree-stage-emoji">{{ $currentStage['emoji'] ?? '🌱' }}</span>
            <p class="text-xs text-child-sky">شجرتك الآن</p>
            <h1 class="text-2xl font-heading text-rosookh-primary mt-1">{{ $currentStage['title'] ?? $levelName }}</h1>
            <p class="text-sm text-rosookh-textMuted mt-1 leading-relaxed">{{ $currentStage['note'] ?? '' }}</p>

            <div class="mt-4 max-w-xs mx-auto">
                <div class="progress"><div class="progress-bar" style="width: {{ $levelProgress }}%"></div></div>
                <div class="flex items-center justify-between text-xs text-rosookh-textMuted mt-1.5">
                    <span>{{ $totalPoints }} نقطة</span>
                    @if ($nextStage)
                        <span>باقي {{ $nextStage['remaining'] }} نقطة إلى {{ $nextStage['title'] }}</span>
                    @else
                        <span>وصلت لأعلى مرحلة 🎉</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap justify-center gap-2 mt-4 text-xs">
                <span class="chip">⭐ {{ $totalStars }} نجمة</span>
                <span class="chip">🌙 {{ $profile?->current_streak ?? 0 }} يوم متتالٍ</span>
            </div>
        </div>

        {{-- كيف تكبر الشجرة --}}
        <div class="card rounded-2xl p-5">
            <h2 class="font-heading text-lg text-rosookh-primary mb-2">كيف تكبر شجرتك؟</h2>
            <p class="text-sm text-rosookh-textMuted leading-relaxed">
                كل مهمة تنجزها وكل تسميع تُتمّه يمنحك نقاطاً، وكلما جمعت نقاطاً أكثر كبرت شجرتك وانتقلت للمرحلة التالية.
                استمع، اقرأ، وسمّع كل يوم — وشجرتك تكبر أمامك 🌳
            </p>
        </div>

        {{-- المراحل --}}
        <div class="card rounded-2xl p-5">
            <h2 class="font-heading text-lg text-rosookh-primary mb-4">مراحل نمو الشجرة</h2>

            <div class="space-y-3">
                @foreach ($stages as $stage)
                    <div class="relative flex items-center gap-3 p-3 rounded-2xl border-2 transition-colors
                        {{ $stage['current']
                            ? 'border-rosookh-primary bg-rosookh-secondary'
                            : ($stage['unlocked']
                                ? 'border-rosookh-leaf/40 bg-rosookh-leaf/5'
                                : 'border-rosookh-border bg-rosookh-bgDeep/40 opacity-70') }}"
                         data-stage="{{ $stage['level'] }}">
                        <span class="text-3xl w-12 text-center">{{ $stage['emoji'] }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="font-semibold text-rosookh-text">{{ $stage['title'] }}</p>
                                <span class="text-[11px] text-rosookh-textMuted">المرحلة {{ $stage['level'] }}</span>
                                @if ($stage['current'])
                                    <span class="chip text-[11px]">أنت هنا</span>
                                @elseif ($stage['unlocked'])
                                    <span class="text-xs text-rosookh-leaf font-bold">✓ وصلتها</span>
                                @else
                                    <span class="text-xs text-rosookh-textMuted">🔒 {{ $stage['min_points'] }} نقطة</span>
                                @endif
                            </div>
                            <p class="text-xs text-rosookh-textMuted mt-1 leading-relaxed">{{ $stage['note'] }}</p>
                            @if (! $stage['unlocked'])
                                <p class="text-[11px] text-child-sky mt-1">تحتاج {{ $stage['remaining'] }} نقطة للوصول</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2">
            <a href="{{ route('child.dashboard') }}" class="btn-kid-primary flex-1 text-center">هيا نكبر الشجرة 🌱</a>
            <a href="{{ route('child.progress.index') }}" class="btn-kid-secondary flex-1 text-center">تقدّمي</a>
        </div>
    </div>
</x-layouts.child>
