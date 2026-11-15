<?php

namespace App\Console\Commands;

use App\Models\PaymentRecord;
use App\Models\School;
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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        return \App\Services\TenantContext::runAsPlatform(function () {
            $evalDateStr = $this->option('date');
            $evalDate = $evalDateStr ? Carbon::parse($evalDateStr)->startOfDay() : Carbon::today();
            $targetSchoolId = $this->option('school');

            $this->info("=== Processing Daily Late Penalties & Automated WhatsApp Dunning ===");
            $this->info("Evaluation Date: " . $evalDate->toDateString());

            $schoolsQuery = School::query();
            if ($targetSchoolId) {
                $schoolsQuery->where('id', $targetSchoolId);
            }
            $schools = $schoolsQuery->get();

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
                $this->line("Processing Institution: [ID {$school->id}] {$school->name}");

                $dailyFine = (float) ($school->daily_late_fine ?? 100.00);
                $fineEnabled = (bool) ($school->late_fine_enabled ?? true);
                $maxCap = (float) ($school->max_late_fine_cap ?? 0.00);

                // Fetch unpaid payment records with a valid due_date
                $records = PaymentRecord::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('paid', false)
                    ->whereNotNull('due_date')
                    ->with(['student.student_record.my_class', 'student.student_record.my_parent', 'payment'])
                    ->get();

                foreach ($records as $pr) {
                    $dueDate = Carbon::parse($pr->due_date)->startOfDay();
                    $diffDays = (int) $dueDate->diffInDays($evalDate, false); // Positive if evalDate > dueDate

                    // 1. Automated Daily Penalty Accrual
                    if ($fineEnabled && $diffDays > 0) {
                        $accruedFine = $diffDays * $dailyFine;
                        if ($maxCap > 0 && $accruedFine > $maxCap) {
                            $accruedFine = $maxCap;
                        }

                        if ((float)$pr->late_fee_amount !== (float)$accruedFine) {
                            $pr->late_fee_amount = $accruedFine;
                            $pr->recalculateBalance();
                            $pr->save();
                            $totalPenaltiesAccrued++;
                        }
                    }

                    // 2. 4-Stage Automated Dunning Schedule
                    // Stage 1: Day 0 (Due Date)
                    if ($diffDays === 0 && is_null($pr->reminder_stage_0_sent_at)) {
                        WhatsAppNotificationService::queueDunningNotification($pr, 0);
                        $pr->update(['reminder_stage_0_sent_at' => now()]);
                        $totalDunningDispatched['stage_0']++;
                        $this->info("  -> Stage 0 (Due Date) WhatsApp sent for PR #{$pr->id} (Ward: " . ($pr->student->name ?? 'Student') . ")");
                    }

                    // Stage 2: Day +3 (3 Days Overdue)
                    if ($diffDays >= 3 && is_null($pr->reminder_stage_3_sent_at)) {
                        WhatsAppNotificationService::queueDunningNotification($pr, 3);
                        $pr->update(['reminder_stage_3_sent_at' => now()]);
                        $totalDunningDispatched['stage_3']++;
                        $this->info("  -> Stage 3 (+3 Days Overdue) WhatsApp sent for PR #{$pr->id} (Fine: ₹{$pr->late_fee_amount})");
                    }

                    // Stage 3: Day +7 (7 Days Overdue)
                    if ($diffDays >= 7 && is_null($pr->reminder_stage_7_sent_at)) {
                        WhatsAppNotificationService::queueDunningNotification($pr, 7);
                        $pr->update(['reminder_stage_7_sent_at' => now()]);
                        $totalDunningDispatched['stage_7']++;
                        $this->info("  -> Stage 7 (+7 Days Overdue) WhatsApp sent for PR #{$pr->id} (Fine: ₹{$pr->late_fee_amount})");
                    }

                    // Stage 4: Day +9 (9 Days Overdue - Final Notice before Admit Card Hold)
                    if ($diffDays >= 9 && is_null($pr->reminder_stage_9_sent_at)) {
                        WhatsAppNotificationService::queueDunningNotification($pr, 9);
                        $pr->update(['reminder_stage_9_sent_at' => now()]);
                        $totalDunningDispatched['stage_9']++;
                        $this->info("  -> Stage 9 (+9 Days Final Warning) WhatsApp sent for PR #{$pr->id} (Fine: ₹{$pr->late_fee_amount})");
                    }
                }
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
