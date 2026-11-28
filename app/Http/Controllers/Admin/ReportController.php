<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemorizationPlan;
use App\Models\ReviewQueue;
use App\Models\Session as MemorizationSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * تقارير المنصة: كم مستخدماً لدينا، من نشط ومن توقف، ونشاط الحفظ والمراجعة.
 */
class ReportController extends Controller
{
    public function index(): View
    {
        $activeUsers = User::where('is_active', true);

        $stats = [
            'total_users' => User::count(),
            'active_users' => $activeUsers->count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'new_last_week' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'new_last_month' => User::where('created_at', '>=', now()->subDays(30))->count(),
            'logged_in_week' => User::where('last_login_at', '>=', now()->subDays(7))->count(),
            'never_logged_in' => User::whereNull('last_login_at')->count(),
            'dormant' => User::where('is_active', true)
                ->where(fn ($query) => $query->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(30)))
                ->count(),
        ];

        $byType = User::selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $typeLabels = ['adult' => 'كبار', 'child' => 'أطفال', 'parent' => 'أولياء أمور', 'admin' => 'مديرون'];

        $plans = [
            'active' => MemorizationPlan::active()->count(),
            'completed' => MemorizationPlan::completed()->count(),
            'without_plan' => User::whereIn('type', ['adult', 'child'])
                ->whereNotIn('id', MemorizationPlan::query()->select('user_id')->distinct())
                ->count(),
        ];

        $sessions = [
            'completed' => MemorizationSession::completed()->count(),
            'last_week' => MemorizationSession::completed()->where('started_at', '>=', now()->subDays(7))->count(),
            'last_month' => MemorizationSession::completed()->where('started_at', '>=', now()->subDays(30))->count(),
            'ayahs_last_week' => (int) MemorizationSession::completed()->where('started_at', '>=', now()->subDays(7))->sum('ayahs_count'),
        ];

        $reviews = [
            'total' => ReviewQueue::count(),
            'due' => ReviewQueue::due()->count(),
            'overdue' => ReviewQueue::overdue()->count(),
            'done_last_week' => ReviewQueue::where('last_reviewed_at', '>=', now()->subDays(7))->count(),
        ];

        $registrations = $this->registrationsByMonth();
        $latestUsers = User::latest()->take(8)->get();
        $dormantUsers = User::where('is_active', true)
            ->where(fn ($query) => $query->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(30)))
            ->orderBy('last_login_at')
            ->take(5)
            ->get();

        return view('admin.reports.index', compact(
            'stats',
            'byType',
            'typeLabels',
            'plans',
            'sessions',
            'reviews',
            'registrations',
            'latestUsers',
            'dormantUsers',
        ));
    }

    /**
     * عدد التسجيلات في كل شهر من آخر 6 أشهر.
     */
    private function registrationsByMonth(): Collection
    {
        return collect(range(5, 0))->map(function (int $monthsAgo) {
            $start = now()->subMonths($monthsAgo)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            return [
                'label' => $start->format('m/Y'),
                'count' => User::whereBetween('created_at', [$start, $end])->count(),
            ];
        });
    }
}
