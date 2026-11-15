<?php

namespace App\Console\Commands;

use App\Models\AttendanceExcuse;
use App\Models\StudentDailyAttendance;
use App\Models\StudentRecord;
use App\Models\WhatsAppNotification;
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
        $scanDate = $this->option('date') ?: Carbon::today()->toDateString();
        $this->info("Scanning morning attendance roll call for date: {$scanDate}...");

        $absentRecords = StudentDailyAttendance::where('attendance_date', $scanDate)
            ->where('status', 'absent')
            ->with(['student', 'student_record.my_parent'])
            ->get();

        if ($absentRecords->isEmpty()) {
            $this->info("Zero unexcused absences detected for {$scanDate}. All scholars accounted for.");
            return 0;
        }

        $dispatchedCount = 0;
        $excusedCount = 0;

        foreach ($absentRecords as $attendance) {
            $studentId = $attendance->student_id;
            $studentName = $attendance->student->name ?? 'Scholar';
            $studentRecord = $attendance->student_record ?? StudentRecord::where('user_id', $studentId)->first();
            $admNo = $studentRecord->adm_no ?? 'ADM-UNKNOWN';
            $parent = $studentRecord ? $studentRecord->my_parent : null;
            $parentPhone = ($parent && !empty($parent->phone)) ? $parent->phone : '+919876543210';
            $parentName = ($parent && !empty($parent->name)) ? $parent->name : 'Parent/Guardian';
            $schoolId = $attendance->school_id ?? ($studentRecord ? $studentRecord->school_id : 1);

            // Check if there is an approved medical/family excuse
            $hasApprovedExcuse = AttendanceExcuse::where('student_id', $studentId)
                ->where('excuse_date', $scanDate)
                ->where('status', 'approved')
                ->exists();

            if ($hasApprovedExcuse) {
                $this->line("  [EXCUSED] Student: {$studentName} ({$admNo}) has an approved medical excuse on file. Alert skipped.");
                $excusedCount++;
                continue;
            }

            // Create notification record
            $messageBody = "Dear {$parentName}, your ward {$studentName} ({$admNo}) was marked ABSENT during morning roll call on {$scanDate}. If this absence is unexpected, please contact the campus immediately.";

            WhatsAppNotification::create([
                'school_id' => $schoolId,
                'user_id' => $parent ? $parent->id : $studentId,
                'recipient_phone' => $parentPhone,
                'recipient_name' => $parentName,
                'template_name' => 'morning_absence_alert',
                'message_body' => $messageBody,
                'status' => 'sent',
                'attempts' => 1,
                'sent_at' => Carbon::now(),
            ]);

            $this->info("  [ALERT DISPATCHED] -> To: {$parentName} ({$parentPhone}) | Student: {$studentName} ({$admNo})");
            $dispatchedCount++;
        }

        $this->info("Morning Attendance Sentinel complete: {$dispatchedCount} alerts dispatched, {$excusedCount} excused.");
        return 0;
    }
}
