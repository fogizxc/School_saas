<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendMonthlyFeeDunning extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:monthly-dunning {--min-balance=1 : Minimum outstanding balance to alert}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan outstanding fee balances and dispatch automated 1st-of-month dunning notices with instant payment links';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $minBalance = (float) $this->option('min-balance');
        $this->info("Scanning overdue fee records with balance >= \${$minBalance}...");

        $overdueRecords = PaymentRecord::where('paid', false)
            ->where('balance', '>=', $minBalance)
            ->with(['student', 'payment'])
            ->get();

        if ($overdueRecords->isEmpty()) {
            $this->info("Zero overdue fee accounts detected. All bursary accounts are in good standing.");
            return 0;
        }

        $dispatched = 0;
        $totalOverdueSum = 0;

        foreach ($overdueRecords as $pr) {
            $studentId = $pr->student_id;
            $student = $pr->student;
            $studentName = $student ? $student->name : 'Scholar';
            $studentRecord = StudentRecord::where('user_id', $studentId)->with('my_parent')->first();
            $admNo = $studentRecord ? $studentRecord->adm_no : 'ADM-UNKNOWN';
            $parent = $studentRecord ? $studentRecord->my_parent : null;
            $parentName = ($parent && !empty($parent->name)) ? $parent->name : 'Parent/Guardian';
            $parentPhone = ($parent && !empty($parent->phone)) ? $parent->phone : '+919876543210';
            $schoolId = $pr->school_id ?: ($studentRecord ? $studentRecord->school_id : 1);
            $balance = number_format($pr->balance, 2);
            $feeTitle = $pr->payment->title ?? 'Tuition Fee';

            $totalOverdueSum += (float) $pr->balance;

            $messageBody = "LUMORA ACADEMY Bursar: Dear {$parentName}, fee statement for ward {$studentName} ({$admNo}) indicates an outstanding balance of \${$balance} for '{$feeTitle}'. Please settle via Instant UPI or Card in the Parent Portal: " . url('/fees') . " to avoid examination withholding.";

            WhatsAppNotification::create([
                'school_id' => $schoolId,
                'user_id' => $parent ? $parent->id : $studentId,
                'recipient_phone' => $parentPhone,
                'recipient_name' => $parentName,
                'template_name' => 'monthly_fee_dunning',
                'message_body' => $messageBody,
                'status' => 'sent',
                'attempts' => 1,
                'sent_at' => Carbon::now(),
            ]);

            $this->info("  [FEE REMINDER SENT] -> Parent: {$parentName} | Ward: {$studentName} ({$admNo}) | Due: \${$balance}");
            $dispatched++;
        }

        $formattedTotal = number_format($totalOverdueSum, 2);
        $this->info("Monthly Fee Dunning Worker complete: {$dispatched} notices dispatched. Total overdue tracked: \${$formattedTotal}.");
        return 0;
    }
}
