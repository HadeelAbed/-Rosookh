<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $status = $request->query('status');

        $feedback = Feedback::query()
            ->when($type && array_key_exists($type, Feedback::TYPES), fn ($q) => $q->where('type', $type))
            ->when($status === 'new' || $status === 'read', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.feedback.index', [
            'feedback' => $feedback,
            'unreadCount' => Feedback::unread()->count(),
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function update(Request $request, Feedback $feedback): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,read'],
        ]);

        $feedback->update(['status' => $data['status']]);

        return back()->with('success', 'تم تحديث حالة الملاحظة');
    }
}
