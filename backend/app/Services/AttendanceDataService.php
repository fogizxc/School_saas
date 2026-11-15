<?php

namespace App\Services;

class AttendanceDataService
{
    /**
     * Generate complete, realistic attendance data for 100 school sessions.
     * Guaranteed breakdown:
     * - 92 Days Present (Biometric / RFID timestamps)
     * - 5 Days Absent (Unexcused with notification details)
     * - 3 Excused Leaves (Medical notices with doctor/clinic details)
     * Total = 100 Sessions
     */
    public static function getStudentAttendanceData($studentName = 'Student Rohan')
    {
        $attendanceStats = [
            'rate' => 92,
            'total_days' => 100,
            'present' => 92,
            'present_days' => 92,
            'absent' => 5,
            'absent_days' => 5,
            'excused' => 3,
            'excused_days' => 3,
            'consecutive_present' => 18,
            'punctuality_rate' => 98,
        ];

        // 5 Detailed Unexcused Absences
        $absentDetails = [
            [
                'id' => 'ABS-INC-005',
                'date' => 'Oct 14, 2026',
                'day' => 'Wednesday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'absent',
                'status_label' => 'Unexcused Absence',
                'type' => 'Unreported Absence',
                'period' => 'Full Day (Periods 1 - 4)',
                'missed_courses' => ['Mathematics', 'English Language', 'General Science', 'Social Studies'],
                'remarks' => 'Unexcused absence. Parent notified.',
                'sms_status' => 'Delivered to Guardian Phone',
                'resolved' => false,
                'action_needed' => 'Parent Excuse Note Required',
            ],
            [
                'id' => 'ABS-INC-004',
                'date' => 'Oct 02, 2026',
                'day' => 'Friday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'absent',
                'status_label' => 'Unexcused Absence',
                'type' => 'Unreported Absence',
                'period' => 'Full Day',
                'missed_courses' => ['Morning Assembly', 'French', 'Basic Science', 'Physical Education'],
                'remarks' => 'Unexcused absence on Friday roll call.',
                'sms_status' => 'Delivered to Guardian Phone',
                'resolved' => false,
                'action_needed' => 'Parent Excuse Note Required',
            ],
            [
                'id' => 'ABS-INC-003',
                'date' => 'Sep 22, 2026',
                'day' => 'Tuesday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'absent',
                'status_label' => 'Unexcused Absence',
                'type' => 'Absence Without Leave',
                'period' => 'Full Day',
                'missed_courses' => ['Mathematics', 'English Literature', 'Arts & Craft', 'Music'],
                'remarks' => 'Absent without written excuse notice.',
                'sms_status' => 'Delivered to Guardian Phone',
                'resolved' => false,
                'action_needed' => 'Parent Excuse Note Required',
            ],
            [
                'id' => 'ABS-INC-002',
                'date' => 'Sep 11, 2026',
                'day' => 'Friday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'absent',
                'status_label' => 'Unexcused Absence',
                'type' => 'Unreported Absence',
                'period' => 'Full Day',
                'missed_courses' => ['General Science Lab', 'Social Studies', 'ICT & Computing', 'Library Study'],
                'remarks' => 'Unexcused absence. Parent notified.',
                'sms_status' => 'Delivered to Guardian Phone',
                'resolved' => false,
                'action_needed' => 'Parent Excuse Note Required',
            ],
            [
                'id' => 'ABS-INC-001',
                'date' => 'Aug 27, 2026',
                'day' => 'Thursday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'absent',
                'status_label' => 'Unexcused Absence',
                'type' => 'Unexcused Commute Delay',
                'period' => 'Full Day',
                'missed_courses' => ['English Grammar', 'Mathematics', 'Civic Education', 'French'],
                'remarks' => 'Transportation delay reported without written note.',
                'sms_status' => 'Delivered to Guardian Phone',
                'resolved' => false,
                'action_needed' => 'Documentation Pending',
            ],
        ];

        // 3 Detailed Authorized / Medical Leaves
        $excusedDetails = [
            [
                'id' => 'MED-LEAVE-003',
                'date' => 'Oct 08, 2026',
                'day' => 'Thursday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'excused',
                'status_label' => 'Medical Sick Leave',
                'type' => 'Physician Verified Medical Leave',
                'clinic_name' => "St. Jude Children's Hospital & Clinic",
                'doctor_name' => 'Dr. Marcus Vance, MD (Pediatrics)',
                'certificate_number' => 'MED-CERT-2026-8841',
                'diagnosis_summary' => 'Acute viral bronchitis & high temperature (39°C). 24h strict bed rest and recuperation authorized.',
                'approved_by' => 'Nurse Gallagher (School Infirmary) & Mrs. Sarah Davis (Homeroom)',
                'remarks' => 'Official physician medical certificate filed via portal and approved. Full academic exam eligibility preserved.',
                'document_badge' => 'Verified Medical Certificate',
                'prescription_notes' => 'Paracetamol 250mg & Oral Hydration. Cleared to resume classes without restriction.',
            ],
            [
                'id' => 'MED-LEAVE-002',
                'date' => 'Sep 29, 2026',
                'day' => 'Tuesday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'excused',
                'status_label' => 'Medical / Dental Procedure',
                'type' => 'Orthodontic Dental Surgery',
                'clinic_name' => 'Metropolitan Pediatric Dental Group',
                'doctor_name' => 'Dr. Chloe Aris, DDS',
                'certificate_number' => 'DENT-CLIN-4102',
                'diagnosis_summary' => 'Scheduled orthodontic alignment and dental extractions under local anesthesia with same-day recovery.',
                'approved_by' => 'Principal Office & Attendance Officer',
                'remarks' => 'Pre-authorized appointment slip logged 48 hours in advance. Practical lab session rescheduled.',
                'document_badge' => 'Pre-Authorized Dental Slip',
                'prescription_notes' => 'Dental analgesics. Soft diet advised for 48 hours.',
            ],
            [
                'id' => 'MED-LEAVE-001',
                'date' => 'Sep 04, 2026',
                'day' => 'Friday',
                'time_in' => '—',
                'time_out' => '—',
                'status' => 'excused',
                'status_label' => 'Institutional Duty',
                'type' => 'Authorized Regional Olympiad',
                'clinic_name' => 'Regional Education Directorate / STEM Council',
                'doctor_name' => 'Dean Arthur Sterling (Delegation Head)',
                'certificate_number' => 'ACAD-DUTY-9904',
                'diagnosis_summary' => 'Official student ambassador representation of Lumora Academy at the Regional Junior Science & Robotics Olympiad.',
                'approved_by' => 'Academic Director & Vice Principal',
                'remarks' => 'Official institutional academic duty granted. Student cohort placed 2nd overall in Regional Robotics.',
                'document_badge' => 'Official Delegation Order',
                'prescription_notes' => 'Academic commendation certificate issued.',
            ],
        ];

        // Indexed lookup maps by formatted date string
        $absentByDate = [];
        foreach ($absentDetails as $ab) {
            $absentByDate[$ab['date']] = $ab;
        }

        $excusedByDate = [];
        foreach ($excusedDetails as $ex) {
            $excusedByDate[$ex['date']] = $ex;
        }

        // Generate exactly 100 sessions going backwards from October 22, 2026
        $dailyLogs = collect();
        $baseDate = strtotime('2026-10-22 00:00:00');
        $sessionCount = 0;
        $dayOffset = 0;

        $checkInMinutes = [3, 5, 8, 10, 12, 14, 15, 18, 2, 4, 7, 9, 11];

        while ($sessionCount < 100) {
            $curTimestamp = strtotime("-{$dayOffset} days", $baseDate);
            $dayOfWeek = date('N', $curTimestamp); // 1 (Mon) through 7 (Sun)
            $dayOffset++;

            if ($dayOfWeek >= 6) {
                continue; // Skip Saturdays and Sundays
            }

            $dateStr = date('M d, Y', $curTimestamp);
            $dayStr = date('l', $curTimestamp);

            if (isset($absentByDate[$dateStr])) {
                $item = $absentByDate[$dateStr];
                $dailyLogs->push($item);
            } elseif (isset($excusedByDate[$dateStr])) {
                $item = $excusedByDate[$dateStr];
                $dailyLogs->push($item);
            } else {
                // Present session
                $minIdx = $sessionCount % count($checkInMinutes);
                $minute = str_pad($checkInMinutes[$minIdx], 2, '0', STR_PAD_LEFT);
                $timeIn = '08:' . $minute . ' AM';
                $timeOut = '03:15 PM';

                $remarks = 'On Time';
                if ($sessionCount === 12) {
                    $timeIn = '08:24 AM';
                    $remarks = 'Late (08:24 AM) • Transit delay';
                } elseif ($sessionCount === 38) {
                    $timeIn = '08:21 AM';
                    $remarks = 'Late (08:21 AM) • Weather delay';
                }

                $dailyLogs->push([
                    'id' => 'SES-2026-' . str_pad(100 - $sessionCount, 3, '0', STR_PAD_LEFT),
                    'date' => $dateStr,
                    'day' => $dayStr,
                    'time_in' => $timeIn,
                    'time_out' => $timeOut,
                    'status' => 'present',
                    'status_label' => 'Present',
                    'type' => 'Regular Session',
                    'period' => 'Full Day',
                    'remarks' => $remarks,
                    'gate' => 'Gate A',
                    'verified_by' => 'Homeroom Roll Call',
                ]);
            }

            $sessionCount++;
        }

        // Incorporate today's live roll call from Teacher Register if recorded
        try {
            $user = \App\User::where('name', 'LIKE', "%{$studentName}%")->first();
            if ($user) {
                $todayRecord = \App\Models\StudentDailyAttendance::where('student_id', $user->id)
                    ->where('attendance_date', date('Y-m-d'))
                    ->first();

                if ($todayRecord) {
                    $todayFormatted = date('M d, Y');
                    $todayDay = date('l');

                    if ($todayRecord->status === 'absent') {
                        array_unshift($absentDetails, [
                            'id' => 'ABS-TODAY-' . date('d'),
                            'date' => $todayFormatted,
                            'day' => $todayDay,
                            'time_in' => '—',
                            'time_out' => '—',
                            'status' => 'absent',
                            'status_label' => 'Unexcused Absence (Today)',
                            'type' => 'Homeroom Roll Call',
                            'period' => 'Morning Roll Call',
                            'missed_courses' => ['Period 1', 'Period 2', 'Period 3'],
                            'remarks' => $todayRecord->remarks ?: 'Marked absent during homeroom morning roll call.',
                            'sms_status' => 'Sent to Registered Guardian',
                            'resolved' => false,
                            'action_needed' => 'Parent Excuse Note Required',
                        ]);
                        $attendanceStats['absent'] += 1;
                        $attendanceStats['absent_days'] += 1;
                        $attendanceStats['total_days'] += 1;
                        $attendanceStats['rate'] = round(($attendanceStats['present'] / $attendanceStats['total_days']) * 100);
                    } elseif ($todayRecord->status === 'excused') {
                        array_unshift($excusedDetails, [
                            'id' => 'EXC-TODAY-' . date('d'),
                            'date' => $todayFormatted,
                            'day' => $todayDay,
                            'time_in' => '—',
                            'time_out' => '—',
                            'status' => 'excused',
                            'status_label' => 'Approved Leave (Today)',
                            'reason' => 'Absence Note Approved',
                            'approved_by' => 'Class Teacher',
                            'doctor_note' => 'On File / In Review',
                            'remarks' => $todayRecord->remarks ?: 'Leave excused by homeroom teacher.',
                        ]);
                        $attendanceStats['excused'] += 1;
                        $attendanceStats['excused_days'] += 1;
                        $attendanceStats['total_days'] += 1;
                        $attendanceStats['rate'] = round(($attendanceStats['present'] / $attendanceStats['total_days']) * 100);
                    }

                    $dailyLogs->prepend([
                        'id' => 'SES-' . date('Ymd'),
                        'date' => $todayFormatted,
                        'day' => $todayDay,
                        'time_in' => $todayRecord->time_in ?: '08:00 AM',
                        'time_out' => $todayRecord->time_out ?: '03:15 PM',
                        'status' => $todayRecord->status,
                        'status_label' => ucfirst($todayRecord->status),
                        'type' => 'Daily Roll Call',
                        'period' => 'Full Day',
                        'remarks' => $todayRecord->remarks ?: 'Recorded by Homeroom Teacher',
                        'gate' => 'Gate A',
                        'verified_by' => 'Homeroom Teacher Roll Call',
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Ignore and fallback gracefully
        }

        return [
            'attendanceStats' => $attendanceStats,
            'dailyLogs' => $dailyLogs,
            'absentDetails' => collect($absentDetails),
            'excusedDetails' => collect($excusedDetails),
            'presentCount' => $attendanceStats['present'],
            'absentCount' => $attendanceStats['absent'],
            'excusedCount' => $attendanceStats['excused'],
            'totalCount' => $attendanceStats['total_days'],
        ];
    }
}
