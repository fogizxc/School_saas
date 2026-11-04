<?php

namespace App\Http\Controllers\School;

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
        $query = WhatsAppNotification::with(['receipt.pr.student', 'school'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('template')) {
            $query->where('template_name', $request->template);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('message_body', 'like', "%{$search}%");
            });
        }

        $data['notifications'] = $query->paginate(20);
        $data['sent_count'] = WhatsAppNotification::where('status', 'sent')->count();
        $data['queued_count'] = WhatsAppNotification::where('status', 'queued')->count();
        $data['failed_count'] = WhatsAppNotification::where('status', 'failed')->count();

        return view('pages.school.notifications.index', $data);
    }

    public function retry($id)
    {
        $notification = WhatsAppNotificationService::retry($id);

        if ($notification->status === 'sent') {
            return back()->with('flash_success', 'WhatsApp notification dispatched successfully to ' . $notification->recipient_phone);
        }

        return back()->with('flash_danger', 'Notification dispatch failed: ' . $notification->error_message);
    }
}
