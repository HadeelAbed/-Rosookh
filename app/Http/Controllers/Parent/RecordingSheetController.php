<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Surah;
use App\Models\SurahStory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class RecordingSheetController extends Controller
{
    /**
     * ورقة تسجيل أصوات الحكايات: نص كل مشهد واسم الملف المطلوب.
     */
    public function index(Request $request)
    {
        // الرفع للإدارة فقط؛ ولي الأمر يرى الورقة ليقرأ أو يسمع، بلا استبدال
        $isAdmin = (bool) $request->user()?->hasRole('admin');
        $items = Surah::whereHas('story')
            ->with('story')
            ->orderBy('number')
            ->get()
            ->map(function (Surah $surah) {
                $surah->story->setRelation('surah', $surah);

                $scenes = collect($surah->story->scenes())->map(fn (array $scene, int $index) => [
                    'text' => $scene['text'],
                    'audio' => $scene['audio'],
                    'filename' => $surah->number.'-'.($index + 1),
                    'recorded' => $scene['recorded'],
                    'automated' => $scene['audio'] && ! $scene['recorded'],
                ]);

                return [
                    'surah' => $surah,
                    'tagline' => $surah->story->tagline,
                    'scenes' => $scenes,
                    'recorded' => $scenes->where('recorded', true)->count(),
                    'total' => $scenes->count(),
                ];
            });

        return view('parent.recording-sheet', [
            'items' => $items,
            'totalScenes' => $items->sum('total'),
            'totalRecorded' => $items->sum('recorded'),
            'canUpload' => $isAdmin,
            'layout' => $isAdmin ? 'layouts.admin' : 'layouts.parent',
        ]);
    }

    /**
     * رفع تسجيل مشهد واحد (من الموبايل مباشرة).
     */
    public function upload(Request $request, Surah $surah, int $scene)
    {
        // حماية مزدوجة: المسار محصور بالإدارة، ونفحص هنا أيضاً
        abort_unless($request->user()?->hasRole('admin'), 403);

        $story = SurahStory::where('surah_id', $surah->id)->firstOrFail();
        $count = count($story->scenes());

        if ($scene < 1 || $scene > $count) {
            abort(404);
        }

        $validated = $request->validate([
            'audio' => ['required', 'file', 'mimetypes:audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/wave,audio/mp4,audio/x-m4a,audio/ogg,audio/webm,audio/aac,video/webm', 'max:20480'],
        ]);

        $extension = strtolower($validated['audio']->getClientOriginalExtension() ?: 'mp3');
        if (! in_array($extension, ['mp3', 'wav', 'm4a', 'ogg', 'webm', 'aac'], true)) {
            throw ValidationException::withMessages(['audio' => 'صيغة غير مدعومة. استخدمي mp3 أو wav أو m4a.']);
        }

        $directory = public_path('audio/stories');
        File::ensureDirectoryExists($directory);

        $base = $surah->number.'-'.$scene;

        // التسجيل الجديد يستبدل المشهد كله: نحذف كل النسخ السابقة بكل الصيغ،
        // وإلا بقي ملف قديم (آلي أو بصيغة مختلفة) وأخذه المشغّل بدل التسجيل الجديد.
        foreach (['wav', 'm4a', 'mp3', 'ogg', 'webm', 'aac', 'mp4'] as $oldExtension) {
            $oldPath = $directory.'/'.$base.'.'.$oldExtension;

            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $validated['audio']->move($directory, $base.'.'.$extension);

        // لم يعد هذا المشهد بصوت آلي: صار تسجيلاً بشرياً
        SurahStory::markHumanNarration($surah->number, $scene);

        return back()->with('success', 'تم حفظ تسجيل المشهد '.$scene.' من سورة '.$surah->name_ar.' ✓');
    }
}
