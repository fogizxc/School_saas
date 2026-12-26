<?php

namespace App\Console\Commands;

use App\Models\AttendanceExcuse;
use App\Models\School;
use App\Models\StudentDailyAttendance;
use App\Services\TenantContext;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendMorningAbsenceAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:morning-absence-alerts {--date= : Specific date to scan (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan morning roll call for unexcused student absences and dispatch automated alerts to guardians';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $explicitDate = $this->option('date');
        $dispatchedCount = 0;
        $excusedCount = 0;

        TenantContext::runAsPlatform(function () use ($explicitDate, &$dispatchedCount, &$excusedCount) {
            $schools = School::all();
            if ($schools->isEmpty()) {
                $schools = collect([null]);
            }

            foreach ($schools as $school) {
                $tz = $school?->timezone ?: config('app.timezone', 'Asia/Kolkata');
                $scanDate = $explicitDate ?: Carbon::today($tz)->toDateString();
                $this->info("Scanning morning attendance roll call for date: {$scanDate} (School #" . ($school?->id ?? 'ALL') . ")...");

                StudentDailyAttendance::withoutGlobalScopes()
                    ->when($school, fn($q) => $q->where('school_id', $school->id))
                    ->where('attendance_date', $scanDate)
                    ->where('status', 'absent')
                    ->with(['student', 'student_record.my_parent'])
                    ->chunkById(200, function ($absentRecords) use ($scanDate, &$dispatchedCount, &$excusedCount) {
                        $studentIds = $absentRecords->pluck('student_id')->filter()->unique()->values();
                        $excusedStudentIds = $studentIds->isNotEmpty()
                            ? AttendanceExcuse::withoutGlobalScopes()
                                ->whereIn('student_id', $studentIds)
                                ->where('excuse_date', $scanDate)
                                ->where('status', 'approved')
                                ->pluck('student_id')
                                ->flip()
                            : collect();

                        foreach ($absentRecords as $attendance) {
                            $studentId = $attendance->student_id;
                            $studentName = $attendance->student->name ?? 'Scholar';
                            $studentRecord = $attendance->student_record;

                            if ($studentRecord && ($studentRecord->grad || in_array($studentRecord->student_status, ['transferred', 'withdrawn'], true))) {
                                continue;
                            }

                            $admNo = $studentRecord->adm_no ?? 'ADM-UNKNOWN';
                            $parent = $studentRecord ? $studentRecord->my_parent : null;

                            if ($parent && ($parent->whatsapp_opt_out || $parent->whatsapp_unreachable)) {
                                continue;
                            }

                            $parentPhone = $studentRecord?->father_phone
                                ?: ($studentRecord?->mother_phone
                                ?: ($parent?->phone ?: null));
                            $parentName = $studentRecord?->father_name
                                ?: ($parent?->name ?: 'Parent/Guardian');

                            if ($excusedStudentIds->has($studentId)) {
                                $this->line("  [EXCUSED] Student: {$studentName} ({$admNo}) has an approved medical excuse on file. Alert skipped.");
                                $excusedCount++;
                                continue;
                            }

                            if (empty($parentPhone)) {
                                $this->warn("  [SKIPPED] Student: {$studentName} ({$admNo}) has no guardian phone on record.");
                                continue;
                            }

                            WhatsAppNotificationService::queueAbsenceNotification($attendance);

                            $this->info("  [ALERT DISPATCHED] -> To: {$parentName} ({$parentPhone}) | Student: {$studentName} ({$admNo})");
                            $dispatchedCount++;
                        }
                    });
            }
        });

        $this->info("Morning Attendance Sentinel complete: {$dispatchedCount} alerts dispatched, {$excusedCount} excused.");
        return 0;
    }
}
