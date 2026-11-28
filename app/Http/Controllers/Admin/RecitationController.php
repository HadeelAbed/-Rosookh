<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Recitation;
use Illuminate\Http\Request;

class RecitationController extends Controller
{
    public function index(Request $request)
    {
        $query = Recitation::orderBy('sort_order');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name_ar', 'like', "%{$request->search}%")
                    ->orWhere('name', 'like', "%{$request->search}%");
            });
        }

        $recitations = $query->paginate(20)->withQueryString();

        return view('admin.recitations.index', compact('recitations'));
    }

    public function create()
    {
        return view('admin.recitations.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:100', 'unique:recitations'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'style' => ['required', 'in:murattal,mujawwad,teaching'],
            'quality' => ['required', 'string', 'max:50'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'license_info' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        // Ensure only one default
        if ($request->boolean('is_default')) {
            Recitation::where('is_default', true)->update(['is_default' => false]);
        }

        Recitation::create($validated);

        return redirect()->route('admin.recitations.index')
            ->with('success', 'تم إضافة القارئ بنجاح');
    }

    public function edit(Recitation $recitation)
    {
        return view('admin.recitations.edit', compact('recitation'));
    }

    public function update(Request $request, Recitation $recitation)
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:100', 'unique:recitations,slug,'.$recitation->id],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'style' => ['required', 'in:murattal,mujawwad,teaching'],
            'quality' => ['required', 'string', 'max:50'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'license_info' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        // Ensure only one default
        if ($request->boolean('is_default')) {
            Recitation::where('is_default', true)->where('id', '!=', $recitation->id)->update(['is_default' => false]);
        }

        $recitation->update($validated);

        return redirect()->route('admin.recitations.index')
            ->with('success', 'تم تحديث القارئ بنجاح');
    }

    public function destroy(Recitation $recitation)
    {
        if ($recitation->is_default) {
            return back()->with('error', 'لا يمكن حذف القارئ الافتراضي');
        }

        $recitation->delete();

        return redirect()->route('admin.recitations.index')
            ->with('success', 'تم حذف القارئ بنجاح');
    }
}
