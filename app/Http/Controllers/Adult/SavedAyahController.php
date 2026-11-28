<?php

namespace App\Http\Controllers\Adult;

use App\Http\Controllers\Controller;
use App\Models\SavedAyah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SavedAyahController extends Controller
{
    public function index(): View
    {
        $saved = Auth::user()->savedAyahs()
            ->with('ayah.surah')
            ->latest()
            ->get()
            ->sortBy(fn (SavedAyah $row) => $row->ayah?->number_in_quran ?? 0)
            ->values();

        return view('adult.library.saved', ['saved' => $saved]);
    }

    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'ayah_id' => ['required', 'integer', 'exists:ayahs,id'],
        ], [], ['ayah_id' => 'الآية']);

        $userId = (int) Auth::id();

        $existing = SavedAyah::where('user_id', $userId)
            ->where('ayah_id', $data['ayah_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            SavedAyah::create(['user_id' => $userId, 'ayah_id' => $data['ayah_id']]);
            $saved = true;
        }

        if (! $request->expectsJson()) {
            return back()->with('success', $saved
                ? 'حُفظت الآية في محفوظاتك.'
                : 'أُزيلت الآية من محفوظاتك.');
        }

        return response()->json([
            'saved' => $saved,
            'count' => SavedAyah::where('user_id', $userId)->count(),
        ]);
    }
}
