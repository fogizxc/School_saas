<?php

namespace App\Http\Controllers\School;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\WhatsAppNotification;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('teamAccount');
    }

    public function index(Request $request)
    {
        $query = WhatsAppNotification::with(['receipt.pr.student', 'school'])
            ->where('template_name', '!=', 'password_reset_otp')
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('template')) {
            $query->where('template_name', $request->template);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('recipient_phone', $like, "%{$search}%")
                    ->orWhere('recipient_name', $like, "%{$search}%")
                    ->orWhere('message_body', $like, "%{$search}%");
            });
        }

        $statusCounts = WhatsAppNotification::whereIn('status', ['sent', 'queued', 'failed'])
            ->where('template_name', '!=', 'password_reset_otp')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $data['notifications'] = $query->paginate(20);
        $data['sent_count'] = (int) ($statusCounts['sent'] ?? 0);
        $data['queued_count'] = (int) ($statusCounts['queued'] ?? 0);
        $data['failed_count'] = (int) ($statusCounts['failed'] ?? 0);

        return view('pages.school.notifications.index', $data);
    }

    public function retry($id)
    {
        $existing = WhatsAppNotification::findOrFail($id);
        if ($existing->template_name === 'password_reset_otp') {
            abort(403, 'Sensitive OTP dispatches cannot be replayed from notification logs.');
        }

        $notification = WhatsAppNotificationService::retry($id);

        if ($notification->status === 'sent') {
            return back()->with('flash_success', 'WhatsApp notification dispatched successfully to ' . $notification->recipient_phone);
        }

        return back()->with('flash_danger', 'Notification dispatch failed: ' . $notification->error_message);
    }
}
