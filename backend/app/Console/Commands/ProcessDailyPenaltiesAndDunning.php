<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Models\School;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessDailyPenaltiesAndDunning extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:process-daily-penalties-and-dunning
                            {--date= : Reference evaluation date (YYYY-MM-DD)}
                            {--school= : Optional specific School ID to filter}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Accrue automated daily late penalties (default ₹100/day) and dispatch 4-stage WhatsApp dunning notices (Day 0, Day 3, Day 7, Day 9)';

    private const DUNNING_STAGES = [
        0 => ['column' => 'reminder_stage_0_sent_at', 'key' => 'stage_0', 'label' => 'Stage 0 (Due Date)'],
        3 => ['column' => 'reminder_stage_3_sent_at', 'key' => 'stage_3', 'label' => 'Stage 3 (+3 Days Overdue)'],
        7 => ['column' => 'reminder_stage_7_sent_at', 'key' => 'stage_7', 'label' => 'Stage 7 (+7 Days Overdue)'],
        9 => ['column' => 'reminder_stage_9_sent_at', 'key' => 'stage_9', 'label' => 'Stage 9 (+9 Days Final Warning)'],
    ];

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        return TenantContext::runAsPlatform(function () {
            $evalDateStr = $this->option('date');
            $evalDate = $evalDateStr ? Carbon::parse($evalDateStr)->startOfDay() : Carbon::today();
            $targetSchoolId = $this->option('school');

            $this->info("=== Processing Daily Late Penalties & Automated WhatsApp Dunning ===");
            $this->info("Evaluation Date: " . $evalDate->toDateString());

            $schools = School::when($targetSchoolId, fn ($q) => $q->where('id', $targetSchoolId))->get();

            if ($schools->isEmpty()) {
                $this->warn("No active institutions found for processing.");
                return 0;
            }

            $totalPenaltiesAccrued = 0;
            $totalDunningDispatched = [
                'stage_0' => 0,
                'stage_3' => 0,
                'stage_7' => 0,
                'stage_9' => 0,
            ];

            foreach ($schools as $school) {
                TenantContext::syncSchoolTimezone($school);
                $schoolEvalDate = $evalDateStr ? Carbon::parse($evalDateStr)->startOfDay() : Carbon::today();
                $this->line("Processing Institution: [ID {$school->id}] {$school->name} ({$schoolEvalDate->toDateString()})");

                $dailyFine = (float) ($school->daily_late_fine ?? 100.00);
                $fineEnabled = (bool) ($school->late_fine_enabled ?? true);
                $maxCap = (float) ($school->max_late_fine_cap ?? 0.00);

                // Fetch unpaid payment records with a valid due_date in memory-safe 200-row chunks
                PaymentRecord::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('paid', false)
                    ->whereNotNull('due_date')
                    ->whereHas('student.student_record', function ($q) {
                        $q->withoutGlobalScopes()
                            ->where('grad', 0)
                            ->where(function ($sub) {
                                $sub->whereNull('student_status')->orWhereNotIn('student_status', ['transferred', 'withdrawn']);
                            });
                    })
                    ->with(['student.student_record.my_class', 'student.student_record.my_parent', 'payment', 'fee_structure_instalment'])
                    ->chunkById(200, function ($records) use ($schoolEvalDate, $dailyFine, $fineEnabled, $maxCap, &$totalPenaltiesAccrued, &$totalDunningDispatched) {
                        foreach ($records as $pr) {
                            $instalment = $pr->fee_structure_instalment;
                            $graceDays = max(0, (int) ($instalment?->grace_period_days ?? 0));
                            $effDailyFine = ($instalment && (float) ($instalment->late_fee_daily_amount ?? 0) > 0)
                                ? (float) $instalment->late_fee_daily_amount
                                : $dailyFine;

                            $dueDate = Carbon::parse($pr->due_date)->startOfDay();
                            $diffDays = (int) $dueDate->diffInDays($schoolEvalDate, false);
                            $chargeableDays = max(0, $diffDays - $graceDays);

                            // 1. Automated Daily Penalty Accrual (never retroactively decrease existing accrued fine or ignore grace days)
                            if ($fineEnabled && $chargeableDays > 0 && $effDailyFine > 0) {
                                $accruedFine = $chargeableDays * $effDailyFine;
                                if ($maxCap > 0 && $accruedFine > $maxCap) {
                                    $accruedFine = $maxCap;
                                }

                                if ($accruedFine > (float) $pr->late_fee_amount) {
                                    $pr->late_fee_amount = $accruedFine;
                                    $pr->recalculateBalance();
                                    $pr->save();
                                    $totalPenaltiesAccrued++;
                                }
                            }

                            // 2. 4-Stage Automated Dunning Schedule (resilient if a cron day was missed, stamps only on queued result)
                            foreach (self::DUNNING_STAGES as $stageDays => $stage) {
                                $column = $stage['column'];
                                if ($diffDays >= $stageDays && is_null($pr->$column) && WhatsAppNotificationService::queueDunningNotification($pr, $stageDays)) {
                                    $pr->update([$column => now()]);
                                    $totalDunningDispatched[$stage['key']]++;
                                    $detail = $stageDays === 0
                                        ? 'Ward: ' . ($pr->student->name ?? 'Student')
                                        : "Fine: ₹{$pr->late_fee_amount}";
                                    $this->info("  -> {$stage['label']} WhatsApp sent for PR #{$pr->id} ({$detail})");
                                }
                            }
                        }
                    });
            }

            $this->info("Summary:");
            $this->info(" - Total accounts updated with late penalties: {$totalPenaltiesAccrued}");
            $this->info(" - Stage 0 (Due Date) Notices Dispatched: " . $totalDunningDispatched['stage_0']);
            $this->info(" - Stage 3 (+3 Days) Notices Dispatched: " . $totalDunningDispatched['stage_3']);
            $this->info(" - Stage 7 (+7 Days) Notices Dispatched: " . $totalDunningDispatched['stage_7']);
            $this->info(" - Stage 9 (+9 Days) Final Notices Dispatched: " . $totalDunningDispatched['stage_9']);

            return 0;
        });
    }
}
