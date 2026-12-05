<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Surah;
use App\Models\TasmeeProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * يحفظ تقدّم التسميع والاستماع في السورة على الحساب نفسه،
 * حتى يظهر نفس الحفظ في أي متصفح يفتح به المستخدم حسابه.
 */
class TasmeeProgressController extends Controller
{
    public function show(Surah $surah): JsonResponse
    {
        $progress = TasmeeProgress::where('user_id', auth()->id())
            ->where('surah_id', $surah->id)
            ->first();

        return response()->json(['payload' => $progress?->payload ?? new \stdClass]);
    }

    public function store(Request $request, Surah $surah): JsonResponse
    {
        $data = $request->validate([
            'payload' => ['required', 'array'],
        ]);

        // نقبل أجزاءً فقط (progress / inline / listening / recite) ونمرّغها فوق المحفوظ
        $incoming = $data['payload'];

        $encoded = json_encode($incoming, JSON_UNESCAPED_UNICODE);

        // حد أعلى لحجم المحفوظ حتى لا يتحول صف واحد إلى مخزن ضخم
        if ($encoded === false || strlen($encoded) > 64 * 1024) {
            return response()->json(['error' => 'Progress payload is too large'], 413);
        }

        $progress = TasmeeProgress::firstOrNew([
            'user_id' => auth()->id(),
            'surah_id' => $surah->id,
        ]);

        $payload = is_array($progress->payload) ? $progress->payload : [];

        foreach (['progress', 'inline', 'listening', 'recite'] as $key) {
            if (array_key_exists($key, $incoming)) {
                $payload[$key] = $incoming[$key];
            }
        }

        $progress->payload = $payload;
        $progress->save();

        return response()->json(['ok' => true]);
    }
}
