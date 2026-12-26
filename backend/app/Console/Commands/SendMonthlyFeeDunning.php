<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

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
        $this->info("Scanning overdue fee records with balance >= ₹{$minBalance}...");

        $dispatched = 0;
        $totalOverdueSum = 0;

        TenantContext::runAsPlatform(function () use ($minBalance, &$dispatched, &$totalOverdueSum) {
            $monthKey = now()->format('Y-m');
            PaymentRecord::withoutGlobalScopes()
                ->where('paid', false)
                ->where('balance', '>=', $minBalance)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->whereHas('student.student_record', function ($q) {
                    $q->withoutGlobalScopes()
                        ->where('grad', 0)
                        ->where(function ($sub) {
                            $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
                        });
                })
                ->with(['student', 'payment'])
                ->chunkById(200, function ($overdueRecords) use ($monthKey, &$dispatched, &$totalOverdueSum) {
                    $studentIds = $overdueRecords->pluck('student_id')->filter()->unique()->values();
                    $recordsByUserId = $studentIds->isNotEmpty()
                        ? StudentRecord::withoutGlobalScopes()
                            ->whereIn('user_id', $studentIds)
                            ->with('my_parent')
                            ->get()
                            ->keyBy('user_id')
                        : collect();

                    foreach ($overdueRecords as $pr) {
                        $studentRecord = $recordsByUserId->get($pr->student_id);
                        if ($studentRecord && ($studentRecord->grad || in_array($studentRecord->student_status, ['transferred', 'withdrawn'], true))) {
                            continue;
                        }

                        if (!Cache::add("monthly_dunning:{$monthKey}:pr:{$pr->id}", true, 86400 * 28)) {
                            continue;
                        }

                        $student = $pr->student;
                        $studentName = $student ? $student->name : 'Scholar';
                        $admNo = $studentRecord ? $studentRecord->adm_no : 'ADM-UNKNOWN';
                        $parent = $studentRecord ? $studentRecord->my_parent : null;
                        $parentName = ($parent && !empty($parent->name)) ? $parent->name : 'Parent/Guardian';
                        $balance = number_format($pr->balance, 2);

                        $totalOverdueSum += (float) $pr->balance;

                        if (WhatsAppNotificationService::queueDunningNotification($pr, 0)) {
                            $this->info("  [FEE REMINDER SENT] -> Parent: {$parentName} | Ward: {$studentName} ({$admNo}) | Due: ₹{$balance}");
                            $dispatched++;
                        }
                    }
                });
        });

        $formattedTotal = number_format($totalOverdueSum, 2);
        $this->info("Monthly Fee Dunning Worker complete: {$dispatched} notices dispatched. Total overdue tracked: ₹{$formattedTotal}.");
        return 0;
    }
}
