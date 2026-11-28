<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemorizationPlan;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // User stats
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $adultsCount = User::where('type', User::TYPE_ADULT)->count();
        $childrenCount = User::where('type', User::TYPE_CHILD)->count();
        $parentsCount = User::where('type', User::TYPE_PARENT)->count();
        $adminsCount = User::where('type', User::TYPE_ADMIN)->count();

        // Recent registrations
        $recentUsers = User::latest()->limit(10)->get();

        // Session stats
        $totalSessions = Session::count();
        $completedSessions = Session::completed()->count();
        $thisWeekSessions = Session::where('started_at', '>=', now()->startOfWeek())->count();

        // Plan stats
        $activePlans = MemorizationPlan::where('status', 'active')->count();
        $completedPlans = MemorizationPlan::where('status', 'completed')->count();

        // Quran content
        $surahsCount = Surah::count();
        // $ayahsCount = Ayah::count(); // Heavy query

        // Users by type (for chart)
        $usersByType = User::selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type');

        return view('admin.dashboard', compact(
            'totalUsers',
            'activeUsers',
            'adultsCount',
            'childrenCount',
            'parentsCount',
            'adminsCount',
            'recentUsers',
            'totalSessions',
            'completedSessions',
            'thisWeekSessions',
            'activePlans',
            'completedPlans',
            'surahsCount',
            'usersByType'
        ));
    }
}
