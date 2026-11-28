<?php

namespace App\Http\Controllers\Child;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TreeController extends Controller
{
    /**
     * صفحة «شجرتي»: مراحل نمو الشجرة وموقع الطفل الحالي بينها.
     */
    public function index(): View
    {
        $profile = Auth::user()->childProfile;
        $points = $profile?->total_points ?? 0;
        $currentLevel = $profile?->current_level ?? 1;

        $levels = config('gamification.child_levels', []);
        $names = config('gamification.child_tree_stages', []);

        $stages = collect($levels)->map(function ($minPoints, $level) use ($names, $points, $currentLevel) {
            $meta = $names[$level] ?? ['emoji' => '🌱', 'title' => 'مرحلة', 'note' => ''];

            return [
                'level' => $level,
                'min_points' => $minPoints,
                'emoji' => $meta['emoji'],
                'title' => $meta['title'],
                'note' => $meta['note'],
                'unlocked' => $points >= $minPoints,
                'current' => $level === $currentLevel,
                'remaining' => max(0, $minPoints - $points),
            ];
        })->values();

        $current = $stages->firstWhere('current', true) ?? $stages->first();
        $next = $stages->first(fn ($stage) => $stage['level'] === $currentLevel + 1);

        return view('child.tree.index', [
            'profile' => $profile,
            'levelName' => $profile?->getLevelName() ?? 'بذرة 🌱',
            'totalPoints' => $points,
            'totalStars' => $profile?->total_stars ?? 0,
            'levelProgress' => round($profile?->getNextLevelProgress() ?? 0),
            'stages' => $stages,
            'currentStage' => $current,
            'nextStage' => $next,
        ]);
    }
}
