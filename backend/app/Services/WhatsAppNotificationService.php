<?php

namespace App\Services;

use App\Models\FeeAuditLog;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WhatsAppNotificationService
{
    /**
     * Normalize phone numbers to international standard digits-only format (e.g. 919876543210).
     */
    public static function normalizePhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '919876543210';
        }

        // Strip non-digits
        $digits = preg_replace('/\D+/', '', $phone);

        // Prepend default Indian country code '91' if 10-digit mobile number provided
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        return $digits;
    }

    /**
     * Resolve the strict tenant School model for a notification to ensure zero cross-tenant leakage.
     */
    public static function resolveSchool(?int $schoolId): ?School
    {
        if ($schoolId) {
            $school = School::find($schoolId);
            if ($school) {
                return $school;
            }
        }

        return TenantContext::getSchool();
    }

    /**
     * Queue and immediately transmit an official fee payment receipt on WhatsApp.
     * Fires immediately on offline bursar slip creation AND online gateway approvals.
     */
    public static function queueReceiptNotification(Receipt $receipt, string $template = 'fee_receipt_issued'): ?WhatsAppNotification
    {
        return TenantContext::runAsPlatform(function () use ($receipt, $template) {
            $pr = $receipt->pr ?: PaymentRecord::withoutGlobalScopes()->find($receipt->pr_id);
            if (!$pr) {
                return null;
            }

            $school = self::resolveSchool($receipt->school_id ?: $pr->school_id);
            $schoolName = $school ? $school->name : 'Lumora Institution';

            $student = $pr->student ?: \App\User::find($pr->student_id);
            $studentRecord = StudentRecord::withoutGlobalScopes()
                ->where('user_id', $pr->student_id)
                ->with(['my_parent', 'my_class'])
                ->first();

            // Target phone: Guardian phone first, then student phone
            $recipientPhone = $studentRecord?->my_parent?->phone 
                ?: ($student?->phone ?: '919876543210');

            $recipientName = $studentRecord?->my_parent?->name 
                ?: ($student?->name ?: 'Parent / Guardian');

            $receiptNo = $receipt->receipt_no ?: ('REC-' . $receipt->id);
            $amount = number_format($receipt->amt_paid, 2);
            $balance = number_format($pr->balance, 2);
            $studentName = $student?->name ?: 'Student';
            $className = $studentRecord?->my_class?->name ?: 'Class';
            $dateFormatted = Carbon::parse($receipt->created_at ?: now())->format('d M Y, h:i A');
            $reference = $receipt->canonical_reference ?: ($receipt->transaction_reference ?: 'N/A');
            $method = strtoupper($receipt->payment_method ?: 'OFFLINE CASH');

            // Formal Institutional Bill Template (Strictly no payment links/buttons; directs to Lumora Parent App)
            $body = "🏛️ *{$schoolName}*\n"
                  . "*OFFICIAL BURSARY RECEIPT & PAYMENT CONFIRMATION*\n"
                  . "──────────────────────────────\n"
                  . "Dear *{$recipientName}*,\n\n"
                  . "We formally confirm receipt of payment for your ward:\n\n"
                  . "• *Student:* {$studentName} ({$className})\n"
                  . "• *Receipt Number:* `{$receiptNo}`\n"
                  . "• *Date & Time:* {$dateFormatted}\n"
                  . "• *Amount Paid:* ₹{$amount}\n"
                  . "• *Payment Mode:* {$method}\n"
                  . "• *Transaction Reference:* `{$reference}`\n"
                  . "• *Remaining Balance:* ₹{$balance}\n\n"
                  . "*Audit & Security Status:*\n"
                  . "This transaction is permanently locked into the institutional ledger and verified against tampering.\n\n"
                  . "*Parent Notice:*\n"
                  . "To view your official digital stamp voucher or review historical fee records, please open your *Lumora Parent Application*.\n"
                  . "──────────────────────────────\n"
                  . "*Office of Finance & Accounts*\n"
                  . "*{$schoolName}*";

            $notification = WhatsAppNotification::create([
                'school_id' => $school?->id ?: $receipt->school_id,
                'receipt_id' => $receipt->id,
                'user_id' => $studentRecord?->my_parent_id ?: ($student?->id),
                'recipient_phone' => self::normalizePhoneNumber($recipientPhone),
                'recipient_name' => $recipientName,
                'template_name' => $template,
                'message_body' => $body,
                'status' => 'queued',
                'attempts' => 0,
            ]);

            // Auto-deliver immediately via Meta WhatsApp BYOK
            self::dispatch($notification);

            // Update receipt tracking status
            $receipt->update([
                'whatsapp_dispatched' => 1,
                'whatsapp_sent_at' => now(),
                'is_locked' => 1,
                'locked_reason' => $receipt->locked_reason ?: 'Digitally confirmed and official WhatsApp slip transmitted to guardian.',
            ]);

            return $notification;
        });
    }

    /**
     * Dispatch automated WhatsApp notification when Bursar publishes a term instalment.
     * Follows strict Father-First contact routing with Mother-fallback.
     * Formats official school notice with component breakdown, due date, and instructions to pay in parent portal.
     */
    public static function queueFeeInstalmentPublishedNotification(
        PaymentRecord $pr,
        \App\Models\FeeStructureInstalment $instalment,
        array $contactInfo,
        float $totalPayable
    ): ?WhatsAppNotification {
        return TenantContext::runAsPlatform(function () use ($pr, $instalment, $contactInfo, $totalPayable) {
            $school = self::resolveSchool($pr->school_id);
            $schoolName = $school ? $school->name : 'Lumora Institution';

            $student = $pr->student ?: \App\User::find($pr->student_id);
            $studentRecord = StudentRecord::withoutGlobalScopes()
                ->where('user_id', $pr->student_id)
                ->with(['my_parent', 'my_class'])
                ->first();

            $recipientPhone = $contactInfo['phone'] ?? ($studentRecord?->father_phone ?: ($studentRecord?->mother_phone ?: '919876543210'));
            $recipientName = $contactInfo['recipient_name'] ?? 'Parent / Guardian';

            $studentName = $student?->name ?: 'Student';
            $admNo = $studentRecord?->adm_no ?: 'N/A';
            $className = $studentRecord?->my_class?->name ?: 'Class';
            $termTitle = $instalment->title ?: 'Term Fee';
            $dueDateFormatted = $instalment->due_date ? Carbon::parse($instalment->due_date)->format('d M Y') : 'As Scheduled';
            $lateFeeDaily = number_format($instalment->late_fee_daily_amount ?: ($school->daily_late_fine ?? 100.00), 2);
            $recurringAmt = number_format($instalment->recurring_amount, 2);
            $annualAmt = number_format($instalment->annual_amount, 2);
            $payableFormatted = number_format($totalPayable, 2);

            $breakdown = "• Recurring Tuition & Levies: ₹{$recurringAmt}\n";
            if ((float) $instalment->annual_amount > 0) {
                $breakdown .= "• Annual Institutional & Facility Charges: ₹{$annualAmt}\n";
            }
            $breakdown .= "• Total Net Payable: ₹{$payableFormatted}\n";

            $body = "🏛️ *{$schoolName}*\n"
                  . "*OFFICIAL NOTICE — {$termTitle} FEE SCHEDULE PUBLISHED*\n"
                  . "──────────────────────────────\n"
                  . "Dear *{$recipientName}*,\n\n"
                  . "The school bursary has published the fee schedule for your ward:\n\n"
                  . "• *Student:* {$studentName} (Adm: {$admNo})\n"
                  . "• *Class:* {$className}\n"
                  . "• *Academic Term:* {$termTitle}\n"
                  . "• *Due Date:* {$dueDateFormatted}\n\n"
                  . "*Fee Breakdown:*\n"
                  . $breakdown . "\n"
                  . "*Payment Instructions:*\n"
                  . "To complete payment securely, please log in to your *Lumora Parent Application*. Payment status and digital receipt will update immediately upon approval.\n\n"
                  . "*Late Surcharge Notice:*\n"
                  . "An automated late surcharge of ₹{$lateFeeDaily} per day applies to delayed submissions after the scheduled grace period.\n"
                  . "──────────────────────────────\n"
                  . "*Office of the Bursar*\n"
                  . "*{$schoolName}*";

            $notification = WhatsAppNotification::create([
                'school_id' => $school?->id ?: $pr->school_id,
                'user_id' => $studentRecord?->my_parent_id ?: ($student?->id),
                'recipient_phone' => self::normalizePhoneNumber($recipientPhone),
                'recipient_name' => $recipientName,
                'template_name' => 'fee_instalment_published',
                'message_body' => $body,
                'status' => 'queued',
                'attempts' => 0,
            ]);

            self::dispatch($notification);

            return $notification;
        });
    }

    /**
     * Dispatch an automated 4-Stage Dunning fee reminder notification.
     * Stage 0: Day 0 (Due Date)
     * Stage 3: Day +3
     * Stage 7: Day +7
     * Stage 9: Day +9 (Final Notice)
     */
    public static function queueDunningNotification(PaymentRecord $pr, int $stage): ?WhatsAppNotification
    {
        $school = self::resolveSchool($pr->school_id);
        $schoolName = $school ? $school->name : 'Lumora Institution';

        $student = $pr->student;
        $studentRecord = StudentRecord::where('user_id', $pr->student_id)
            ->with(['my_parent', 'my_class'])
            ->first();

        $recipientPhone = $studentRecord?->my_parent?->phone 
            ?: ($student?->phone ?: '919876543210');

        $recipientName = $studentRecord?->my_parent?->name 
            ?: ($student?->name ?: 'Parent / Guardian');

        $studentName = $student?->name ?: 'Student';
        $className = $studentRecord?->my_class?->name ?: 'Class';
        $feeTitle = $pr->payment->title ?? 'Tuition Fee';
        $balance = number_format($pr->balance, 2);
        $dailyFine = number_format($school->daily_late_fine ?? 100.00, 2);
        $lateFee = number_format($pr->late_fee_amount, 2);
        $dueDate = $pr->due_date ? Carbon::parse($pr->due_date)->format('d M Y') : 'Immediate';

        $stageHeaders = [
            0 => "*FEE PAYMENT NOTICE — SCHEDULED DUE DATE*",
            3 => "*OVERDUE FEE NOTICE — FIRST OVERDUE ALERT (DAY +3)*",
            7 => "*SECOND NOTICE — CRITICAL OVERDUE FEE (DAY +7)*",
            9 => "*FINAL NOTICE — URGENT FEE SETTLEMENT & CLEARANCE (DAY +9)*",
        ];

        $header = $stageHeaders[$stage] ?? "*FEE PAYMENT NOTIFICATION*";

        $body = "🏛️ *{$schoolName}*\n"
              . "{$header}\n"
              . "──────────────────────────────\n"
              . "Dear *{$recipientName}*,\n\n"
              . "This is an official communication regarding the pending fee for your ward:\n\n"
              . "• *Student:* {$studentName} ({$className})\n"
              . "• *Fee Item:* {$feeTitle}\n"
              . "• *Scheduled Due Date:* {$dueDate}\n"
              . "• *Accrued Late Penalty:* ₹{$lateFee}\n"
              . "• *Total Outstanding Balance:* ₹{$balance}\n\n";

        if ($stage === 0) {
            $body .= "*Important Policy Notice:*\n"
                   . "Today is the final scheduled day for fee submission. Starting tomorrow, an automatic daily late fee of ₹{$dailyFine}/day will be added to this account.\n\n";
        } elseif ($stage === 3) {
            $body .= "*Late Penalty Notice:*\n"
                   . "The fee deadline passed 3 days ago. An automatic surcharge of ₹{$dailyFine}/day is actively accumulating.\n\n";
        } elseif ($stage === 7) {
            $body .= "*Administrative Warning:*\n"
                   . "This balance is now 7 days overdue. Continued delinquency may affect student academic standing and library privileges.\n\n";
        } elseif ($stage >= 9) {
            $body .= "*URGENT FINAL WARNING:*\n"
                   . "Fee payment is 9 days overdue. Accounts unpaid past Day 9 will face immediate withholding of examination admit cards and student portal suspension.\n\n";
        }

        $body .= "*Payment Instructions:*\n"
               . "Please open your *Lumora Parent Application* to complete this fee payment securely via Card, Net Banking, or UPI, or visit the campus Bursar Desk.\n"
               . "──────────────────────────────\n"
               . "*Office of Finance & Accounts*\n"
               . "*{$schoolName}*";

        $notification = WhatsAppNotification::create([
            'school_id' => $school?->id ?: $pr->school_id,
            'receipt_id' => null,
            'user_id' => $studentRecord?->my_parent_id ?: ($student?->id),
            'recipient_phone' => self::normalizePhoneNumber($recipientPhone),
            'recipient_name' => $recipientName,
            'template_name' => ($stage === 0) ? 'fee_due_reminder' : "fee_due_stage_{$stage}",
            'message_body' => $body,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        self::dispatch($notification);

        return $notification;
    }

    /**
     * Dispatch an official disciplinary fine clearance confirmation slip.
     */
    public static function queueDisciplinaryFineNotification(Receipt $receipt, $fine): ?WhatsAppNotification
    {
        $school = self::resolveSchool($receipt->school_id ?: ($fine->school_id ?? null));
        $schoolName = $school ? $school->name : 'Lumora Institution';

        $studentUser = $fine->student?->user ?? null;
        $parent = $fine->student?->my_parent ?? null;

        $recipientPhone = $parent?->phone ?: ($studentUser?->phone ?: '919876543210');
        $recipientName = $parent?->name ?: ($studentUser?->name ?: 'Parent / Guardian');
        $studentName = $studentUser?->name ?: 'Student';
        $className = $fine->student?->my_class?->name ?? 'Class';
        $amount = number_format($fine->fine_amount, 2);
        $receiptNo = $receipt->receipt_no ?: ('FINE-REC-' . $receipt->id);
        $offense = $fine->offense_title ?? 'Campus Disciplinary Sanction';
        $dateFormatted = Carbon::parse($receipt->created_at ?: now())->format('d M Y, h:i A');

        $body = "🏛️ *{$schoolName}*\n"
              . "*DISCIPLINARY SANCTION FINE CLEARANCE*\n"
              . "──────────────────────────────\n"
              . "Dear *{$recipientName}*,\n\n"
              . "Official confirmation of disciplinary sanction fine settlement for your ward:\n\n"
              . "• *Student:* {$studentName} ({$className})\n"
              . "• *Sanction / Offense:* {$offense}\n"
              . "• *Receipt Number:* `{$receiptNo}`\n"
              . "• *Fine Amount Paid:* ₹{$amount}\n"
              . "• *Payment Mode:* OFFLINE CASH / BURSARY\n"
              . "• *Cleared On:* {$dateFormatted}\n\n"
              . "*Disciplinary Status:*\n"
              . "The sanction hold has been cleared from institutional records and posted to the audit ledger.\n\n"
              . "*Notice:*\n"
              . "You may verify the updated student disciplinary standing inside the *Lumora Parent Application*.\n"
              . "──────────────────────────────\n"
              . "*Office of the Principal & Disciplinary Committee*\n"
              . "*{$schoolName}*";

        $notification = WhatsAppNotification::create([
            'school_id' => $school?->id ?: $receipt->school_id,
            'receipt_id' => $receipt->id,
            'user_id' => $parent?->id ?: ($studentUser?->id),
            'recipient_phone' => self::normalizePhoneNumber($recipientPhone),
            'recipient_name' => $recipientName,
            'template_name' => 'disciplinary_fine_cleared',
            'message_body' => $body,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        self::dispatch($notification);

        return $notification;
    }

    /**
     * Dispatch an unexcused morning absence alert.
     */
    public static function queueAbsenceNotification($attendance): ?WhatsAppNotification
    {
        $school = self::resolveSchool($attendance->school_id);
        $schoolName = $school ? $school->name : 'Lumora Institution';

        $student = $attendance->student;
        $studentRecord = $attendance->student_record ?? StudentRecord::where('user_id', $attendance->student_id)->first();
        $parent = $studentRecord?->my_parent;

        $recipientPhone = $parent?->phone ?: ($student?->phone ?: '919876543210');
        $recipientName = $parent?->name ?: ($student?->name ?: 'Parent / Guardian');
        $studentName = $student?->name ?: 'Student';
        $admNo = $studentRecord?->adm_no ?: 'ADM-N/A';
        $scanDate = Carbon::parse($attendance->attendance_date ?: now())->format('d M Y');

        $body = "🏛️ *{$schoolName}*\n"
              . "*DAILY ATTENDANCE ALERT — ABSENT RECORDED*\n"
              . "──────────────────────────────\n"
              . "Dear *{$recipientName}*,\n\n"
              . "This is an official notice that your ward *{$studentName}* ({$admNo}) was marked *ABSENT* during morning attendance roll call on *{$scanDate}*.\n\n"
              . "If this absence is unexpected or if you require an excused medical absence, please submit an absence note inside your *Lumora Parent Application* or contact the campus administration.\n"
              . "──────────────────────────────\n"
              . "*Campus Administration*\n"
              . "*{$schoolName}*";

        $notification = WhatsAppNotification::create([
            'school_id' => $school?->id ?: $attendance->school_id,
            'receipt_id' => null,
            'user_id' => $parent?->id ?: ($student?->id),
            'recipient_phone' => self::normalizePhoneNumber($recipientPhone),
            'recipient_name' => $recipientName,
            'template_name' => 'morning_absence_alert',
            'message_body' => $body,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        self::dispatch($notification);

        return $notification;
    }

    /**
     * Send a direct custom or test message via Meta WhatsApp Cloud API for a specific school.
     */
    public static function sendDirectMessage(School $school, string $phone, string $message, string $template = 'custom'): WhatsAppNotification
    {
        $notification = WhatsAppNotification::create([
            'school_id' => $school->id,
            'receipt_id' => null,
            'user_id' => null,
            'recipient_phone' => self::normalizePhoneNumber($phone),
            'recipient_name' => 'Test Recipient',
            'template_name' => $template,
            'message_body' => $message,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        self::dispatch($notification);

        return $notification;
    }

    /**
     * Dispatch a queued notification using tenant's Meta WhatsApp Cloud API credentials.
     */
    public static function dispatch(WhatsAppNotification $notification): WhatsAppNotification
    {
        $notification->attempts += 1;
        $school = School::find($notification->school_id);
        $cleanPhone = self::normalizePhoneNumber($notification->recipient_phone);

        try {
            // Case 1: School has valid Meta WhatsApp Cloud credentials configured
            if ($school && $school->isMetaWhatsAppConfigured()) {
                $endpoint = "https://graph.facebook.com/v21.0/{$school->whatsapp_phone_number_id}/messages";
                $token = $school->whatsapp_access_token;

                $payload = [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $cleanPhone,
                    'type' => 'text',
                    'text' => [
                        'preview_url' => false,
                        'body' => $notification->message_body,
                    ],
                ];

                $response = Http::withToken($token)
                    ->timeout(10)
                    ->post($endpoint, $payload);

                if ($response->successful()) {
                    $json = $response->json();
                    $messageId = $json['messages'][0]['id'] ?? ('wamid.' . Str::random(20));

                    $notification->update([
                        'status'              => 'sent',
                        'delivery_status'     => 'accepted',
                        'provider_message_id' => $messageId,
                        'sent_at'             => now(),
                        'accepted_at'         => now(),
                        'error_message'       => null,
                    ]);

                    Log::info("WhatsApp Meta Cloud API: Sent notification ID #{$notification->id} (Message ID: {$messageId}) to {$cleanPhone} via School [{$school->name}]");
                } else {
                    $errorBody = $response->body();
                    $notification->update([
                        'status'          => 'failed',
                        'delivery_status' => 'failed',
                        'failed_at'       => now(),
                        'error_message'   => "Meta API Error: " . substr($errorBody, 0, 500),
                    ]);

                    Log::warning("WhatsApp Meta Cloud API delivery failure for #{$notification->id}: {$errorBody}");
                }
            } else {
                // Case 2: Meta credentials not set or in test/staging simulation
                // When in testing environment or local development, mark sent for automated tests
                if (app()->environment('testing') || env('APP_ENV') === 'testing' || !empty(env('MOCK_WHATSAPP_DELIVERY'))) {
                    $notification->update([
                        'status'              => 'sent',
                        'delivery_status'     => 'accepted',
                        'provider_message_id' => 'wamid.simulated.' . Str::random(12),
                        'sent_at'             => now(),
                        'accepted_at'         => now(),
                        'error_message'       => null,
                    ]);
                    Log::info("WhatsApp simulated delivery in test mode to {$cleanPhone}");
                } else {
                    // School has not added Meta credentials yet
                    $schoolTitle = $school ? $school->name : 'Unknown Institution';
                    $notification->update([
                        'status'          => 'pending_credentials',
                        'delivery_status' => 'queued',
                        'error_message'   => "School [{$schoolTitle}] has not yet configured Meta WhatsApp Cloud API credentials in settings.",
                    ]);
                    Log::info("WhatsApp notification #{$notification->id} held: School [{$schoolTitle}] missing Meta WhatsApp BYOK credentials.");
                }
            }
        } catch (\Throwable $e) {
            $notification->update([
                'status'          => 'failed',
                'delivery_status' => 'failed',
                'failed_at'       => now(),
                'error_message'   => $e->getMessage(),
            ]);
            Log::error("WhatsApp dispatch exception: " . $e->getMessage());
        }

        return $notification;
    }

    /**
     * Handle Meta WhatsApp Webhook Delivery Status Updates (GAP 20).
     * Distinguishes: accepted by provider != delivered to device.
     */
    public static function handleWebhookStatusUpdate(array $statusData): ?WhatsAppNotification
    {
        return TenantContext::runAsPlatform(function () use ($statusData) {
            $messageId = $statusData['id'] ?? null;
            $status = $statusData['status'] ?? null; // 'sent', 'delivered', 'read', 'failed'
            if (!$messageId || !$status) {
                return null;
            }

            $notification = WhatsAppNotification::withoutGlobalScopes()->where('provider_message_id', $messageId)->first();
            if (!$notification) {
                return null;
            }

            $updates = ['delivery_status' => $status];
            if ($status === 'delivered') {
                $updates['delivered_at'] = now();
            } elseif ($status === 'read') {
                $updates['read_at'] = now();
            } elseif ($status === 'failed') {
                $updates['failed_at'] = now();
                $updates['error_message'] = $statusData['errors'][0]['message'] ?? 'Delivery failed at carrier level';
            }

            $notification->update($updates);
            return $notification;
        });
    }

    /**
     * Retry a failed notification without modifying receipts.
     */
    public static function retry($id): WhatsAppNotification
    {
        $notification = WhatsAppNotification::findOrFail($id);
        return self::dispatch($notification);
    }
}
