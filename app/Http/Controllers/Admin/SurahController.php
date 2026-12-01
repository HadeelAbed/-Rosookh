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

    public function ayahs(Surah $surah)
    {
        $ayahs = $surah->ayahs()->orderBy('number_in_surah')->paginate(50);

        return view('admin.surahs.ayahs', compact('surah', 'ayahs'));
    }
}
