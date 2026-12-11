<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * تفريغ صوتي بديل للتسميع.
 *
 * بعض الأجهزة تفتح خدمة التعرّف داخل كروم المايك ولا ترجع كلمة واحدة
 * (لا onaudiostart ولا onresult). عندها تسجّل الصفحة مقطعاً قصيراً وترسله هنا،
 * فيُفرَّغ عبر مزوّد خارجي بالمفتاح المحفوظ في .env وحده — لا يصل المفتاح للمتصفح.
 */
class TasmeeSttController extends Controller
{
    public function transcribe(Request $request): JsonResponse
    {
        $key = config('services.groq.key');

        if (blank($key)) {
            return response()->json([
                'error' => 'خدمة التعرّف البديلة غير مُفعّلة على السيرفر.',
                'code' => 'not_configured',
            ], 503);
        }

        $contentType = strtolower((string) $request->header('Content-Type', ''));

        if (str_starts_with($contentType, 'audio/')) {
            // المسار السريع: الصوت يصل ثنائياً كما سجّله المتصفح بلا base64
            $binary = (string) $request->getContent();
            $mime = (string) ($request->header('X-Audio-Type') ?: $contentType);
        } else {
            // مسار قديم (base64 داخل JSON) يبقى مدعوماً
            $data = $request->validate([
                'audio' => ['required', 'string'],
                'mime' => ['nullable', 'string', 'max:80'],
            ]);

            $base64 = $data['audio'];

            if (str_starts_with($base64, 'data:')) {
                $comma = strpos($base64, ',');
                $base64 = $comma === false ? '' : substr($base64, $comma + 1);
            }

            $binary = base64_decode($base64, true);
            $mime = $data['mime'] ?: 'audio/webm';
        }

        if ($binary === false || strlen($binary) < 600) {
            return response()->json(['error' => 'المقطع الصوتي قصير جداً.', 'code' => 'too_small'], 422);
        }

        if (strlen($binary) > 6 * 1024 * 1024) {
            return response()->json(['error' => 'المقطع الصوتي كبير جداً.', 'code' => 'too_large'], 413);
        }

        // سقف يومي لكل حساب: الحصة المجانية مشتركة، فلا يستهلكها مستخدم واحد
        $dailyLimit = (int) config('services.groq.daily_limit', 150);
        $usageKey = 'stt-daily:'.($request->user()?->id ?? $request->ip()).':'.now()->toDateString();
        $usedToday = (int) Cache::get($usageKey, 0);

        if ($dailyLimit > 0 && $usedToday >= $dailyLimit) {
            return response()->json([
                'error' => 'وصلت إلى حد التسميع الصوتي لهذا اليوم. جرّب غداً.',
                'code' => 'daily_limit',
            ], 429);
        }

        Cache::put($usageKey, $usedToday + 1, now()->endOfDay());

        $extension = match (true) {
            str_contains($mime, 'mp4'), str_contains($mime, 'm4a') => 'm4a',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'wav') => 'wav',
            str_contains($mime, 'mpeg') => 'mp3',
            default => 'webm',
        };

        try {
            $response = Http::withToken($key)
                ->timeout(40)
                ->attach('file', $binary, 'chunk.'.$extension, ['Content-Type' => $mime])
                ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                    'model' => config('services.groq.model', 'whisper-large-v3-turbo'),
                    'language' => 'ar',
                    'response_format' => 'json',
                    'temperature' => 0,
                    'prompt' => 'تلاوة قرآنية بالعربية: بسم الله الرحمن الرحيم.',
                ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'error' => 'تعذّر الوصول إلى خدمة التفريغ الصوتي.',
                'code' => 'upstream_unreachable',
            ], 502);
        }

        if ($response->status() === 429) {
            return response()->json([
                'error' => 'تجاوزنا الحد المجاني للخدمة البديلة.',
                'code' => 'rate_limited',
            ], 429);
        }

        if (! $response->successful()) {
            report(new \RuntimeException('STT provider failed with status '.$response->status()));

            return response()->json([
                'error' => 'الخدمة البديلة لم تُرجع نصاً.',
                'code' => 'upstream_failed',
            ], 502);
        }

        return response()->json([
            'text' => (string) ($response->json('text') ?? ''),
        ]);
    }
}
