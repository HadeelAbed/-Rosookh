<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemorizationPlan;
use App\Models\ReviewQueue;
use App\Models\Session as MemorizationSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * تقارير المنصة: من سجّل، من نشط، من توقف، ونشاط الحفظ والمراجعة.
 * كل المؤشرات الزمنية تتبع فلتر الفترة (7 / 30 / 90 / 365 يوماً).
 */
class ReportController extends Controller
{
    private const PERIODS = [
        7 => 'آخر 7 أيام',
        30 => 'آخر 30 يوماً',
        90 => 'آخر 90 يوماً',
        365 => 'آخر سنة',
    ];

    private const TYPE_LABELS = [
        'adult' => 'كبار',
        'child' => 'أطفال',
        'parent' => 'أولياء أمور',
        'admin' => 'مديرون',
    ];

    public function index(Request $request): View
    {
        $period = $this->period($request);
        $since = now()->subDays($period);

        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'never_logged_in' => User::whereNull('last_login_at')->count(),
            'dormant' => $this->dormantQuery()->count(),
            'new_users' => User::where('created_at', '>=', $since)->count(),
            'logged_in' => User::where('last_login_at', '>=', $since)->count(),
        ];

        $byType = User::selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $plans = [
            'active' => MemorizationPlan::active()->count(),
            'completed' => MemorizationPlan::completed()->count(),
            'without_plan' => User::whereIn('type', ['adult', 'child'])
                ->whereNotIn('id', MemorizationPlan::query()->select('user_id')->distinct())
                ->count(),
        ];

        $sessions = [
            'completed' => MemorizationSession::completed()->count(),
            'in_period' => MemorizationSession::completed()->where('started_at', '>=', $since)->count(),
            'ayahs_in_period' => (int) MemorizationSession::completed()->where('started_at', '>=', $since)->sum('ayahs_count'),
        ];

        $reviews = [
            'total' => ReviewQueue::count(),
            'due' => ReviewQueue::due()->count(),
            'overdue' => ReviewQueue::overdue()->count(),
            'done_in_period' => ReviewQueue::where('last_reviewed_at', '>=', $since)->count(),
        ];

        $activity = $this->activitySeries($period);

        return view('admin.reports.index', [
            'period' => $period,
            'periods' => self::PERIODS,
            'typeLabels' => self::TYPE_LABELS,
            'stats' => $stats,
            'byType' => $byType,
            'plans' => $plans,
            'sessions' => $sessions,
            'reviews' => $reviews,
            'activity' => $activity,
            'registrations' => $this->registrationsByMonth(),
            'latestUsers' => User::latest()->take(8)->get(),
            'dormantUsers' => $this->dormantQuery()->orderBy('last_login_at')->take(5)->get(),
        ]);
    }

    /**
     * تقدّم كل طالب/طفل: الخطط، نسبة الإنجاز، الجلسات، والمراجعات المستحقة.
     */
    public function students(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $students = User::query()
            ->whereIn('type', ['adult', 'child'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            ))
            ->orderByDesc('last_login_at')
            ->paginate(25)
            ->withQueryString();

        $ids = $students->pluck('id')->all();

        $planStats = DB::table('memorization_plans')
            ->whereIn('user_id', $ids)
            ->selectRaw('user_id, count(*) as total, sum(case when status = ? then 1 else 0 end) as active', ['active'])
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $itemStats = DB::table('plan_items')
            ->join('memorization_plans', 'memorization_plans.id', '=', 'plan_items.plan_id')
            ->whereIn('memorization_plans.user_id', $ids)
            ->selectRaw('memorization_plans.user_id, count(*) as total, sum(case when plan_items.status = ? then 1 else 0 end) as done', ['done'])
            ->groupBy('memorization_plans.user_id')
            ->get()
            ->keyBy('user_id');

        $sessionStats = DB::table('sessions')
            ->whereIn('user_id', $ids)
            ->selectRaw('user_id, count(*) as total, sum(case when status = ? then 1 else 0 end) as completed, max(started_at) as last_at', ['completed'])
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $reviewStats = DB::table('review_queue')
            ->whereIn('user_id', $ids)
            ->selectRaw(
                'user_id, sum(case when status = ? then 1 else 0 end) as due, sum(case when status = ? and due_date < ? then 1 else 0 end) as overdue',
                ['due', 'due', today()->toDateString()]
            )
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        return view('admin.reports.students', [
            'students' => $students,
            'search' => $search,
            'typeLabels' => self::TYPE_LABELS,
            'planStats' => $planStats,
            'itemStats' => $itemStats,
            'sessionStats' => $sessionStats,
            'reviewStats' => $reviewStats,
        ]);
    }

    /**
     * تصدير ملخص الفترة + النشاط اليومي كملف CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $period = $this->period($request);
        $since = now()->subDays($period);
        $activity = $this->activitySeries($period);

        $summary = [
            ['المؤشر', 'القيمة'],
            ['الفترة', self::PERIODS[$period]],
            ['إجمالي المستخدمين', User::count()],
            ['حسابات نشطة', User::where('is_active', true)->count()],
            ['بريد موثّق', User::whereNotNull('email_verified_at')->count()],
            ['جدد في الفترة', User::where('created_at', '>=', $since)->count()],
            ['دخلوا في الفترة', User::where('last_login_at', '>=', $since)->count()],
            ['لم يدخلوا منذ 30 يوماً', $this->dormantQuery()->count()],
            ['خطط نشطة', MemorizationPlan::active()->count()],
            ['خطط مكتملة', MemorizationPlan::completed()->count()],
            ['جلسات مكتملة (كل الوقت)', MemorizationSession::completed()->count()],
            ['جلسات مكتملة في الفترة', MemorizationSession::completed()->where('started_at', '>=', $since)->count()],
            ['آيات محفوظة في الفترة', (int) MemorizationSession::completed()->where('started_at', '>=', $since)->sum('ayahs_count')],
            ['مراجعات مستحقة', ReviewQueue::due()->count()],
            ['مراجعات متأخرة', ReviewQueue::overdue()->count()],
            ['مراجعات أُنجزت في الفترة', ReviewQueue::where('last_reviewed_at', '>=', $since)->count()],
        ];

        return response()->streamDownload(function () use ($summary, $activity) {
            $out = fopen('php://output', 'w');

            // BOM حتى تُقرأ العربية صحيحة في Excel
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($summary as $row) {
                fputcsv($out, $row);
            }

            fputcsv($out, []);
            fputcsv($out, ['التاريخ', 'جلسات مكتملة']);

            foreach ($activity as $bucket) {
                fputcsv($out, [$bucket['label'], $bucket['count']]);
            }

            fclose($out);
        }, 'rosookh-report-'.$period.'d-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function period(Request $request): int
    {
        $period = (int) $request->query('period', 30);

        return array_key_exists($period, self::PERIODS) ? $period : 30;
    }

    private function dormantQuery()
    {
        return User::where('is_active', true)
            ->where(fn ($query) => $query->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(30)));
    }

    /**
     * سلسلة النشاط: يومية للفترات القصيرة، أسبوعية لـ90 يوماً، شهرية للسنة.
     */
    private function activitySeries(int $period): Collection
    {
        $sessions = MemorizationSession::completed()
            ->where('started_at', '>=', now()->subDays($period - 1)->startOfDay())
            ->get(['started_at']);

        if ($period === 365) {
            return collect(range(11, 0))->map(function (int $monthsAgo) use ($sessions) {
                $month = now()->subMonths($monthsAgo)->startOfMonth();
                $end = $month->copy()->endOfMonth();

                return [
                    'label' => $month->format('m/Y'),
                    'count' => $sessions->filter(fn ($session) => $session->started_at >= $month && $session->started_at <= $end)->count(),
                ];
            });
        }

        if ($period <= 30) {
            return collect(range($period - 1, 0))->map(function (int $daysAgo) use ($sessions) {
                $day = now()->subDays($daysAgo)->startOfDay();

                return [
                    'label' => $day->format('d/m'),
                    'count' => $sessions->filter(fn ($session) => $session->started_at->isSameDay($day))->count(),
                ];
            });
        }

        $weeks = intdiv($period, 7);

        return collect(range($weeks - 1, 0))->map(function (int $weeksAgo) use ($sessions) {
            $start = now()->subWeeks($weeksAgo)->startOfWeek();
            $end = $start->copy()->endOfWeek();

            return [
                'label' => $start->format('d/m'),
                'count' => $sessions->filter(fn ($session) => $session->started_at >= $start && $session->started_at <= $end)->count(),
            ];
        });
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
