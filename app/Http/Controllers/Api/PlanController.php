<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MemorizationPlan;
use App\Services\MemorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        $plans = MemorizationPlan::where('user_id', Auth::id())
            ->with('items')
            ->latest()
            ->get()
            ->map(function ($plan) {
                return [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'type' => $plan->type,
                    'status' => $plan->status,
                    'progress' => $plan->getProgressPercent(),
                    'completed_ayahs' => $plan->getCompletedAyahsCount(),
                    'total_ayahs' => $plan->getTotalAyahsCount(),
                    'daily_target' => $plan->daily_target_ayahs,
                    'start_date' => $plan->start_date,
                    'target_end_date' => $plan->target_end_date,
                    'next_item' => $plan->getNextItem()?->only(['id', 'surah_id', 'ayah_start', 'ayah_end', 'status']),
                ];
            });

        return response()->json($plans);
    }

    public function store(Request $request, MemorizationService $service): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:surah,juz,page_range,custom',
            'target_surah_id' => 'required_if:type,surah|exists:surahs,id',
            'target_juz' => 'required_if:type,juz|integer|min:1|max:30',
            'start_page' => 'required_if:type,page_range|integer|min:1|max:604',
            'end_page' => 'required_if:type,page_range|integer|min:1|max:604',
            'start_ayah_id' => 'required_if:type,custom|exists:ayahs,id',
            'end_ayah_id' => 'required_if:type,custom|exists:ayahs,id',
            'daily_target_ayahs' => 'integer|min:1|max:50',
            'weekly_target_sessions' => 'integer|min:1|max:7',
            'start_date' => 'required|date',
        ]);

        // نفس منطق الواجهة: التوليد في MemorizationService لتفادي تكرار الكود
        $plan = $service->createPlan($request->user(), [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'target_surah_id' => $data['target_surah_id'] ?? null,
            'target_juz' => $data['target_juz'] ?? null,
            'start_page' => $data['start_page'] ?? null,
            'end_page' => $data['end_page'] ?? null,
            'start_ayah_id' => $data['start_ayah_id'] ?? null,
            'end_ayah_id' => $data['end_ayah_id'] ?? null,
            'daily_target_ayahs' => $data['daily_target_ayahs'] ?? 3,
            'weekly_target_sessions' => $data['weekly_target_sessions'] ?? 5,
            'start_date' => $data['start_date'],
            'status' => 'active',
        ]);

        return response()->json($plan->load('items'), 201);
    }

    public function show(MemorizationPlan $plan): JsonResponse
    {
        if ($plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($plan->load('items.surah'));
    }

    public function update(Request $request, MemorizationPlan $plan): JsonResponse
    {
        if ($plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'daily_target_ayahs' => 'sometimes|integer|min:1|max:50',
            'weekly_target_sessions' => 'sometimes|integer|min:1|max:7',
            'status' => 'sometimes|in:active,paused,completed,abandoned',
        ]);

        $plan->update($request->only(['name', 'description', 'daily_target_ayahs', 'weekly_target_sessions', 'status']));

        return response()->json($plan->fresh());
    }

    public function destroy(MemorizationPlan $plan): JsonResponse
    {
        if ($plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $plan->delete();

        return response()->json(['message' => 'Plan deleted']);
    }

    public function resume(MemorizationPlan $plan): JsonResponse
    {
        if ($plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $plan->update(['status' => 'active']);

        return response()->json($plan->fresh());
    }

    public function pause(MemorizationPlan $plan): JsonResponse
    {
        if ($plan->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $plan->update(['status' => 'paused']);

        return response()->json($plan->fresh());
    }
}
