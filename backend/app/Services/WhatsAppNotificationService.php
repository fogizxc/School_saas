<?php

namespace App\Services;

use App\Models\FeeAuditLog;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService
{
    /**
     * Queue a WhatsApp notification upon official receipt issuance.
     */
    public static function queueReceiptNotification(Receipt $receipt)
    {
        $pr = $receipt->pr;
        if (!$pr) return null;

        $student = $pr->student;
        $studentRecord = StudentRecord::where('user_id', $pr->student_id)->with(['my_parent', 'my_class'])->first();

        // Target phone: Guardian phone first, then student phone
        $recipientPhone = $studentRecord?->my_parent?->phone 
            ?: ($student?->phone ?: '919876543210');

        $recipientName = $studentRecord?->my_parent?->name 
            ?: ($student?->name ?: 'Parent/Guardian');

        $receiptNo = $receipt->receipt_no ?: ('REC-' . $receipt->id);
        $amount = number_format($receipt->amt_paid, 2);
        $balance = number_format($pr->balance, 2);
        $schoolName = TenantContext::getSchool()?->name ?: config('app.name');
        $studentName = $student?->name ?: 'Student';
        $className = $studentRecord?->my_class?->name ?: 'Class';

        $receiptUrl = route('payments.receipts', $pr->id);

        $body = "🏛️ *{$schoolName}* — Official Fee Receipt\n\n"
              . "Dear *{$recipientName}*,\n"
              . "Payment of *₹{$amount}* for *{$studentName}* ({$className}) has been successfully confirmed and recorded.\n\n"
              . "• *Receipt No:* `{$receiptNo}`\n"
              . "• *Payment Mode:* " . strtoupper($receipt->payment_method) . "\n"
              . "• *Reference:* `{$receipt->transaction_reference}`\n"
              . "• *Remaining Balance:* ₹{$balance}\n\n"
              . "📄 View & Download Official Receipt:\n{$receiptUrl}\n\n"
              . "Thank you,\nFinance & Accounts Desk";

        $notification = WhatsAppNotification::create([
            'school_id' => $receipt->school_id,
            'receipt_id' => $receipt->id,
            'user_id' => $student?->id,
            'recipient_phone' => $recipientPhone,
            'recipient_name' => $recipientName,
            'template_name' => 'fee_receipt_issued',
            'message_body' => $body,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        // Auto-deliver (simulated/gateway delivery)
        self::dispatch($notification);

        return $notification;
    }

    /**
     * Dispatch / Send a queued notification.
     */
    public static function dispatch(WhatsAppNotification $notification)
    {
        $notification->attempts += 1;

        try {
            // Simulated WhatsApp Business API delivery
            // In live production, this connects to WhatsApp Cloud API / Twilio / Gupshup
            $success = true;

            if ($success) {
                $notification->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'error_message' => null,
                ]);

                Log::info("WhatsApp notification sent to {$notification->recipient_phone} for receipt #{$notification->receipt_id}");
            } else {
                $notification->update([
                    'status' => 'failed',
                    'error_message' => 'Provider gateway returned delivery timeout',
                ]);
            }
        } catch (\Throwable $e) {
            $notification->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $notification;
    }

    /**
     * Retry a failed notification without modifying receipts.
     */
    public static function retry($id)
    {
        $notification = WhatsAppNotification::findOrFail($id);
        return self::dispatch($notification);
    }
}
