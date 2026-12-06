<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * رؤوس أمان تُضاف لكل استجابة: منع التأطير، منع تخمين نوع المحتوى،
 * سياسة محتوى تمنع تحميل سكربتات من نطاقات خارجية وسرقة البيانات، ومنع كشف إصدار PHP.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // الميكروفون مسموح لنطاقنا فقط لأن شاشة تسميع الطفل تعتمد على التعرّف على الصوت
        $headers->set('Permissions-Policy', 'geolocation=(), microphone=(self), camera=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        // PHP يضيف الترويسة على مستوى الخادم، فإزالتها من الرؤوس وحدها لا تكفي
        $headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        // صفحات الحساب ما تبقى مخزنة على الجوال بعد تحديث الموقع (كانت تسبب تجربة نسخة قديمة)
        if ($request->user() && str_contains((string) $headers->get('Content-Type'), 'text/html')) {
            $headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $headers->set('Pragma', 'no-cache');
        }

        // HSTS يعمل فقط على HTTPS، وإلا يمنع الوصول عبر http أثناء التطوير
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        // محرك التسميع (Tilawa) يعمل بـWebAssembly، وهذا يحتاج 'wasm-unsafe-eval'.
        // وإذا كانت ملفات المحرك تُحمَّل من tilawa.dev (بدون نسخة محلية) نسمح لها بالتحميل أيضاً.
        $remoteTilawa = str_starts_with((string) config('services.tilawa.asset_base'), 'http');

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "img-src 'self' data: https://verses.quran.com",
            "media-src 'self' https://verses.quran.com https://*.quran.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            // blob: لازم لأن محرك الصوت يحمّل AudioWorklet من blob (بالإضافة لـwasm-unsafe-eval)
            "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' blob:".($remoteTilawa ? ' https://tilawa.dev' : ''),
            "worker-src 'self' blob:",
            "connect-src 'self' https://verses.quran.com https://api.quran.com".($remoteTilawa ? ' https://tilawa.dev' : ''),
        ]);
    }
}
