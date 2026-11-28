<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Surah;
use Illuminate\Http\Request;

class SurahController extends Controller
{
    public function index(Request $request)
    {
        $query = Surah::orderBy('number');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name_ar', 'like', "%{$request->search}%")
                    ->orWhere('name_en', 'like', "%{$request->search}%");
            });
        }

        $surahs = $query->paginate(20)->withQueryString();

        return view('admin.surahs.index', compact('surahs'));
    }

    public function create()
    {
        return view('admin.surahs.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:114', 'unique:surahs'],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'name_transliteration' => ['required', 'string', 'max:255'],
            'revelation_type' => ['required', 'in:meccan,medinan'],
            'ayah_count' => ['required', 'integer', 'min:1'],
            'page_start' => ['required', 'integer', 'min:1', 'max:604'],
            'page_end' => ['required', 'integer', 'min:1', 'max:604'],
            'juz_start' => ['required', 'integer', 'min:1', 'max:30'],
            'juz_end' => ['required', 'integer', 'min:1', 'max:30'],
            'hizb_start' => ['required', 'integer', 'min:1', 'max:60'],
            'hizb_end' => ['required', 'integer', 'min:1', 'max:60'],
            'rub_el_hizb_start' => ['required', 'integer', 'min:1', 'max:240'],
            'rub_el_hizb_end' => ['required', 'integer', 'min:1', 'max:240'],
            'bismillah_pre' => ['boolean'],
            'ruku_count' => ['required', 'integer', 'min:0'],
        ]);

        Surah::create($validated);

        return redirect()->route('admin.surahs.index')
            ->with('success', 'تم إضافة السورة بنجاح');
    }

    public function edit(Surah $surah)
    {
        return view('admin.surahs.edit', compact('surah'));
    }

    public function update(Request $request, Surah $surah)
    {
        $validated = $request->validate([
            'number' => ['required', 'integer', 'min:1', 'max:114', 'unique:surahs,number,'.$surah->id],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'name_transliteration' => ['required', 'string', 'max:255'],
            'revelation_type' => ['required', 'in:meccan,medinan'],
            'ayah_count' => ['required', 'integer', 'min:1'],
            'page_start' => ['required', 'integer', 'min:1', 'max:604'],
            'page_end' => ['required', 'integer', 'min:1', 'max:604'],
            'juz_start' => ['required', 'integer', 'min:1', 'max:30'],
            'juz_end' => ['required', 'integer', 'min:1', 'max:30'],
            'hizb_start' => ['required', 'integer', 'min:1', 'max:60'],
            'hizb_end' => ['required', 'integer', 'min:1', 'max:60'],
            'rub_el_hizb_start' => ['required', 'integer', 'min:1', 'max:240'],
            'rub_el_hizb_end' => ['required', 'integer', 'min:1', 'max:240'],
            'bismillah_pre' => ['boolean'],
            'ruku_count' => ['required', 'integer', 'min:0'],
        ]);

        $surah->update($validated);

        return redirect()->route('admin.surahs.index')
            ->with('success', 'تم تحديث السورة بنجاح');
    }

    public function destroy(Surah $surah)
    {
        $surah->delete();

        return redirect()->route('admin.surahs.index')
            ->with('success', 'تم حذف السورة بنجاح');
    }

    public function ayahs(Surah $surah)
    {
        $ayahs = $surah->ayahs()->orderBy('number_in_surah')->paginate(50);

        return view('admin.surahs.ayahs', compact('surah', 'ayahs'));
    }
}
