<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Notifications\NewFeedbackReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class FeedbackController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:suggestion,problem,praise,other'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'page_url' => ['nullable', 'string', 'max:255'],
        ], [], [
            'type' => 'النوع',
            'message' => 'الرسالة',
            'email' => 'البريد',
        ]);

        $feedback = Feedback::create([
            'user_id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $data['email'] ?? $request->user()->email,
            'type' => $data['type'],
            'message' => $data['message'],
            'page_url' => $data['page_url'] ?? null,
            'status' => 'new',
        ]);

        // نُبلغ صاحب الموقع بالبريد فوراً — لا نُفشل إرسال الملاحظة لو تعذّر البريد
        $notifyTo = config('feedback.notify_email');

        if ($notifyTo) {
            // بعد إرجاع الصفحة حتى لا تنتظر الملاحظة اتصال البريد
            defer(function () use ($notifyTo, $feedback) {
                try {
                    Notification::route('mail', $notifyTo)->notify(new NewFeedbackReceived($feedback));
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        return back()->with('success', 'وصلتنا ملاحظتك، شكراً لك 💚');
    }
}
