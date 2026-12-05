<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * يخدم ملفات storage/app/public على الاستضافات التي تمنع symlink (Byet وغيرها).
 *
 * عادةً يُنشئ `php artisan storage:link` اختصاراً public/storage، فتُقدَّم الملفات
 * مباشرة من الويب. بعض الاستضافات المجانية تمنع إنشاء الاختصار، فتبقى الملفات
 * محفوظة لكن بلا رابط. هذا المسار يعطي نفس النتيجة عبر Laravel:
 *
 *   /storage/tafsirs/kids/1.jpg  →  storage/app/public/tafsirs/kids/1.jpg
 *
 * لا يعمل إلا لامتدادات معروفة، ويمنع الخروج خارج المجلد.
 */
class StorageFileController extends Controller
{
    /**
     * امتدادات مسموحة فقط. لا نسمح بـ php/html/svg لأنها قد تُنفَّذ في المتصفح.
     */
    private const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp',
        'mp3', 'wav', 'm4a', 'ogg', 'oga', 'webm', 'mp4', 'aac',
        'pdf',
    ];

    public function __invoke(string $path): StreamedResponse
    {
        $path = ltrim(rawurldecode($path), '/');

        abort_if($path === '' || str_contains($path, '..') || str_contains($path, "\0"), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            // الملفات لا تتغيّر بأسمائها، والتحديث يغيّر الاسم أو يضيف بصمة زمنية
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
