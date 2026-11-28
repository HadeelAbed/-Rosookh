<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AchievementController extends Controller
{
    public function summary(): JsonResponse
    {
        $user = Auth::user();
        $achievements = $user->achievements()->latest('earned_at')->get();

        $byType = $achievements->groupBy('type')->map->count()->toArray();
        $totalPoints = $achievements->sum('points_awarded');
        $recentCount = $achievements->where('earned_at', '>=', now()->subDays(30))->count();

        return response()->json([
            'total' => $achievements->count(),
            'total_points' => $totalPoints,
            'recent_30_days' => $recentCount,
            'by_type' => $byType,
            'latest' => $achievements->take(5)->map(fn ($a) => [
                'title' => $a->title,
                'icon' => $a->icon,
                'points' => $a->points_awarded,
                'earned_at' => $a->earned_at->diffForHumans(),
            ]),
        ]);
    }

    public function badges(): JsonResponse
    {
        $user = Auth::user();
        $earnedKeys = $user->achievements()->pluck('badge_key')->toArray();

        $allBadges = array_merge(
            config('gamification.badges', []),
            config('gamification.child_badges', [])
        );

        $result = [];
        foreach ($allBadges as $key => $config) {
            $result[] = [
                'key' => $key,
                'name' => $config['name'],
                'description' => $config['description'],
                'icon' => $config['icon'],
                'category' => $config['category'] ?? 'general',
                'points' => $config['points'] ?? 0,
                'earned' => in_array($key, $earnedKeys),
                'sticker' => $config['sticker'] ?? null,
            ];
        }

        return response()->json($result);
    }
}
