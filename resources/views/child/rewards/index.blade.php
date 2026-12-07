<x-layouts.child>
    <div class="max-w-2xl mx-auto space-y-6">
        <!-- Header -->
        <div class="card rounded-2xl p-6 text-center">
            <h1 class="text-2xl font-heading text-rosookh-primary mb-2">مكافآتي 🏆</h1>
            <p class="text-child-sky">اجمع الملصقات والنجوم برحلتك في الحفظ</p>
        </div>

        <!-- Level & Stars -->
        <div class="card rounded-2xl p-6">
            <div class="grid grid-cols-3 gap-2 sm:gap-4 mb-6">
                <div class="text-center min-w-0">
                    <p class="text-child-sky text-xs sm:text-sm">مستواك</p>
                    <p class="text-xl sm:text-3xl font-bold text-rosookh-primary truncate">{{ $levelName }}</p>
                </div>
                <div class="text-center min-w-0">
                    <p class="text-child-sky text-xs sm:text-sm">النجوم</p>
                    <p class="text-xl sm:text-3xl font-bold text-rosookh-primary">{{ $totalStars }} ⭐</p>
                </div>
                <div class="text-center min-w-0">
                    <p class="text-child-sky text-xs sm:text-sm">النقاط</p>
                    <p class="text-xl sm:text-3xl font-bold text-rosookh-primary">{{ $childProfile->total_points ?? 0 }}</p>
                </div>
            </div>

            <!-- Level Progress -->
            <div class="mb-4">
                <div class="flex justify-between text-sm text-child-sky mb-2">
                    <span>تقدم المستوى</span>
                    <span>{{ round($levelProgress) }}%</span>
                </div>
                <div class="w-full h-4 bg-rosookh-primary/20 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-rosookh-primary to-rosookh-leaf rounded-full transition-all duration-700" style="width: {{ $levelProgress }}%"></div>
                </div>
            </div>

            <!-- Next Reward Preview -->
            <div class="p-4 bg-gradient-to-r from-rosookh-secondary to-rosookh-bgDeep rounded-xl">
                <p class="text-child-sky text-sm mb-2">المكافأة التالية:</p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4 text-center">
                    @php
                        $nextLevel = ($childProfile->current_level ?? 1) + 1;
                        $nextName = config("gamification.child_level_names.{$nextLevel}") ?? "مستوى {$nextLevel}";
                    @endphp
                    <span class="px-4 py-2 card shadow-sm text-rosookh-primary font-medium">{{ $nextName }}</span>
                    <span class="text-child-sky text-sm">عند {{ config("gamification.child_levels.{$nextLevel}") ?? '---' }} نقطة</span>
                </div>
            </div>
        </div>

        <!-- My Tree -->
        <a href="{{ route('child.tree.index') }}" class="card rounded-2xl p-5 flex items-center gap-4 hover:border-rosookh-primary/40 transition-colors">
            <span class="text-4xl">{{ config('gamification.child_tree_stages.' . ($childProfile->current_level ?? 1) . '.emoji', '🌱') }}</span>
            <div class="flex-1 min-w-0">
                <p class="font-heading text-rosookh-primary">شجرتي</p>
                <p class="text-xs text-rosookh-textMuted mt-0.5">شاهد مراحل نمو شجرتك وكيف تكبر مع كل مهمة</p>
            </div>
            <span class="text-child-sky">‹</span>
        </a>

        <!-- Stickers Collection -->
        <div class="card rounded-2xl p-6">
            <h2 class="text-xl font-heading text-rosookh-primary mb-4 flex items-center gap-2">
                <span class="text-2xl">📔</span>
                دفتر الملصقات
            </h2>

            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3" id="stickers-grid">
                @foreach (config('gamification.child_badges') as $key => $badge)
                    <div class="sticker {{ $earnedBadges->contains('badge_key', $key) ? 'sticker-earned' : 'sticker-locked' }}"
                         data-badge="{{ $key }}"
                         title="{{ $badge['name'] }}: {{ $badge['description'] }}">
                        <span class="text-3xl block mb-1">{{ $badge['icon'] }}</span>
                        <span class="text-xs font-medium text-rosookh-primary">{{ $badge['name'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Achievements Timeline -->
        <div class="card rounded-2xl p-6">
            <h2 class="text-xl font-heading text-rosookh-primary mb-4 flex items-center gap-2">
                <span class="text-2xl">📜</span>
                إنجازاتك
            </h2>

            @if ($recentBadges->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($recentBadges as $badge)
                        <div class="flex items-center gap-4 p-4 bg-gradient-to-r from-rosookh-secondary to-rosookh-bgDeep rounded-xl border border-rosookh-primary/20">
                            <span class="text-3xl">{{ $badge->icon }}</span>
                            <div class="flex-1">
                                <p class="font-medium text-rosookh-primary">{{ $badge->title }}</p>
                                <p class="text-sm text-child-sky">{{ $badge->description }}</p>
                            </div>
                            <span class="px-3 py-1 bg-rosookh-primary text-white text-sm font-bold rounded-full">+{{ $badge->points_awarded }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-child-sky">
                    <span class="text-4xl block mb-2">🌱</span>
                    <p>ابدأ مهامك لتحصل على أول إنجاز!</p>
                </div>
            @endif
        </div>

        <!-- Companion Message -->
        <div class="bg-gradient-to-r from-child-sky/20 to-rosookh-secondary rounded-2xl p-6 text-center border border-child-sky/30">
            <span class="text-4xl block mb-2">🌱</span>
            <p class="text-rosookh-primary font-medium text-lg">"كل نجمة تجمعها تقربك من هدفك!"</p>
            <p class="text-child-sky text-sm mt-1">أنا فخور بك جداً 💚</p>
        </div>
    </div>
</x-layouts.child>
