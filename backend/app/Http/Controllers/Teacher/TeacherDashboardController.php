<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Helpers\Qs;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\StudentRecord;
use App\Models\Notice;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ParentTeacherMessage;
use App\Models\AttendanceExcuse;
use App\Models\HomeroomThought;
use App\Services\AcademicCollaborationService;
use App\User;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeacherDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'teacher']);
    }

    /**
     * Get or initialize default teacher profile data
     */
    protected function getTeacherData()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool() ?: [
            'name' => \App\Helpers\Qs::getSetting('system_name') ?: 'Lumora Demonstration Academy',
            'address' => 'Knowledge Boulevard, New Delhi, India',
            'phone' => '+91 98765 43210',
            'email' => 'contact@lumoracluster.com',
            'code' => 'LUM-001',
        ];

        // Default active class
        $activeClass = 'Grade 5-B';
        $activeSubject = 'General Science & English';

        return [$user, $school, $activeClass, $activeSubject];
    }

    /**
     * Teacher Dashboard matching the official Lumora design and layout in user screenshot.
     */
    public function index(Request $request)
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        // 1. Today's Schedule (matching the image)
        $todaySchedule = [
            [
                'time' => '8:30 AM',
                'class' => 'Grade 5-B',
                'subject' => 'English Language',
                'status' => 'Completed',
                'badge' => 'completed',
                'room' => 'Room 102 • Humanities Block',
            ],
            [
                'time' => '10:00 AM',
                'class' => 'Grade 5-B',
                'subject' => 'General Science & Practical Lab',
                'status' => 'Ongoing/Active',
                'badge' => 'ongoing',
                'room' => 'Lab B • Science Wing',
            ],
            [
                'time' => '1:00 PM',
                'class' => 'Grade 4-A',
                'subject' => 'Science & Discovery',
                'status' => 'Upcoming',
                'badge' => 'upcoming',
                'room' => 'Lab A • Technology Complex',
            ],
            [
                'time' => '2:30 PM',
                'class' => 'Grade 5-B',
                'subject' => 'Tutorial Clinic & Reading',
                'status' => 'Upcoming',
                'badge' => 'upcoming',
                'room' => 'Room 102 • Mrs. Davis Desk',
            ],
        ];

        // 2. Classroom Attendance Today (matching image: 94%, 24 Present, 1 Absent, 1 Excused)
        $attendanceToday = session('teacher_attendance_today', [
            'class' => 'Grade 5-B',
            'rate' => 94,
            'present' => 24,
            'absent' => 1,
            'excused' => 1,
            'total' => 26,
            'date' => date('l, F j, Y'),
        ]);

        // 3. Pending Tasks & Grading (matching image action required)
        $studentSubmissions = session('student_assignment_submissions', []);
        $submittedCount = 18 + count($studentSubmissions);

        $pendingTasks = [
            [
                'id' => 1,
                'title' => 'Grade Science Lab 3',
                'meta' => $submittedCount . '/25 submitted',
                'subtext' => 'Lab report submissions awaiting evaluation & scoring',
                'action_label' => 'Grade Now',
                'action_route' => route('teacher.assignments'),
                'highlight' => true,
            ],
            [
                'id' => 2,
                'title' => "Review Leo Jenkins' Excuse Note",
                'meta' => 'Submitted today by Sarah Jenkins',
                'subtext' => 'Medical dental procedure absence authorization request',
                'action_label' => 'Review Note',
                'action_route' => route('teacher.attendance'),
                'highlight' => false,
            ],
            [
                'id' => 3,
                'title' => 'Prepare English Lesson Plan',
                'meta' => 'Upcoming Unit 4 Syllabus',
                'subtext' => 'Creative writing and persuasive speech structure',
                'action_label' => 'Open Planner',
                'action_route' => route('teacher.planner'),
                'highlight' => false,
            ],
        ];

        // 4. Quick Gradebook Overview (matching image)
        $quickGradebook = [
            [
                'assignment' => 'Math Quiz 4',
                'average' => 'B+',
                'average_score' => '84%',
                'action' => 'Class ranking',
                'btn_class' => 'btn-outline-dark',
            ],
            [
                'assignment' => 'Science Lab 3',
                'average' => 'Ongoing',
                'average_score' => $submittedCount . ' Turned In',
                'action' => 'Quick-grade',
                'btn_class' => 'btn-navy-teacher',
            ],
            [
                'assignment' => 'English Essay',
                'average' => 'A-',
                'average_score' => '89%',
                'action' => 'Quick-grade',
                'btn_class' => 'btn-navy-teacher',
            ],
            [
                'assignment' => 'Social Studies Project',
                'average' => 'A',
                'average_score' => '92%',
                'action' => 'Class ranking',
                'btn_class' => 'btn-outline-dark',
            ],
        ];

        // 5. Parent-Teacher Messages (matching image)
        $parentMessages = $this->getCombinedMessages();

        // Notices
        $notices = Notice::where('is_active', true)
            ->whereIn('audience', ['all', 'teachers'])
            ->latest()
            ->take(3)
            ->get();

        $isClassTeacher = Qs::teacherIsClassTeacher();
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?? 'Grade 5-B';

        // Cross-wiring: Timetable Cover Duty assigned by Principal today
        $assignedSubstitutions = \App\Models\TimetableSubstitution::with(['absentTeacher', 'myClass', 'subject'])
            ->where('substitute_teacher_id', $user->id)
            ->whereDate('substitution_date', today())
            ->get();

        // Cross-wiring: Teacher's daily roll call status recorded by Principal
        $facultyAttendanceToday = \App\Models\TeacherAttendance::where('teacher_id', $user->id)
            ->whereDate('attendance_date', today())
            ->first();

        return view('pages.teacher.dashboard', compact(
            'user',
            'school',
            'activeClass',
            'activeSubject',
            'todaySchedule',
            'attendanceToday',
            'pendingTasks',
            'quickGradebook',
            'parentMessages',
            'notices',
            'submittedCount',
            'isClassTeacher',
            'classTeacherClass',
            'assignedSubstitutions',
            'facultyAttendanceToday'
        ));
    }

    /**
     * Helper to get synchronized parent messages
     */
    protected function getCombinedMessages()
    {
        AcademicCollaborationService::ensureBaselineMessages();
        $messages = [];

        $parentProfiles = [
            0 => ['name' => 'Sarah Jenkins', 'relation' => "Leo's Mother • Grade 5-B", 'avatar' => asset('assets/images/parent-sarah.jpg')],
            1 => ['name' => 'Dr. David Kaba', 'relation' => "Rohan's Father • Grade 5-B", 'avatar' => asset('assets/images/student-leo.jpg')],
            2 => ['name' => 'Elena Rostova', 'relation' => "Marcus's Mother • Grade 5-B", 'avatar' => asset('assets/images/student-emma.jpg')],
            3 => ['name' => 'Michael Chang', 'relation' => "Chloe's Father • Grade 5-B", 'avatar' => asset('assets/images/teacher-davis.jpg')],
            4 => ['name' => 'Amina Bello', 'relation' => "Tariq's Mother • Grade 5-B", 'avatar' => asset('assets/images/parent-sarah.jpg')],
        ];

        try {
            $dbMsgs = ParentTeacherMessage::with(['parent', 'student'])->orderBy('id', 'desc')->get();
            foreach ($dbMsgs as $idx => $dm) {
                $prof = $parentProfiles[$idx % count($parentProfiles)];

                $rawName = $dm->parent ? $dm->parent->name : null;
                $parentName = (!empty($rawName) && !in_array($rawName, ['Parent Kaba', 'Parent', 'Parent 1', 'Parent 2', 'Parent 3', 'Guardian']))
                    ? $rawName 
                    : $prof['name'];

                $timeFormatted = $dm->created_at 
                    ? ($dm->created_at->isToday() ? $dm->created_at->format('g:i A') : $dm->created_at->format('M d'))
                    : '11:31 PM';

                $messages[] = [
                    'id' => (string) $dm->id,
                    'parent_name' => $parentName,
                    'relation' => $prof['relation'],
                    'avatar' => $prof['avatar'],
                    'subject' => $dm->subject,
                    'snippet' => $dm->message,
                    'body' => $dm->message,
                    'reply' => $dm->reply,
                    'time' => $timeFormatted,
                    'status' => $dm->status === 'replied' ? 'Answered' : 'Pending Reply',
                    'unread' => $dm->status !== 'replied',
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        return $messages;
    }

    /**
     * Get comprehensive Class Performance Data for the Homeroom / Class Teacher
     */
    public function getClassPerformanceData()
    {
        $subjects = [
            ['name' => 'Mathematics', 'code' => 'MTH', 'teacher' => 'Mr. Alan Turing', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
            ['name' => 'English Language', 'code' => 'ENG', 'teacher' => 'Mrs. Sarah Davis', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
            ['name' => 'General Science', 'code' => 'SCI', 'teacher' => 'Mrs. Sarah Davis', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
            ['name' => 'Social Studies', 'code' => 'SST', 'teacher' => 'Mr. Marcus Garvey', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
            ['name' => 'ICT & Computing', 'code' => 'ICT', 'teacher' => 'Ms. Ada Lovelace', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
            ['name' => 'French Language', 'code' => 'FRE', 'teacher' => 'Mme. Marie Curie', 'max_ca1' => 20, 'max_ca2' => 20, 'max_exam' => 60],
        ];

        $students = [
            [
                'id' => 18,
                'name' => 'Student Rohan',
                'adm_no' => 'LUM-2018-001',
                'gender' => 'Male',
                'dob' => '2015-04-12',
                'class' => 'Grade 5-B',
                'avatar' => asset('assets/images/student-leo.jpg'),
                'attendance_days' => '58 / 60 Days (96.7%)',
                'conduct' => 'Exemplary',
                'teacher_remarks' => 'An exceptional and disciplined scholar with tremendous leadership potential and academic rigor.',
                'principal_remarks' => 'First Class Academic Honor. Highly commendable achievement across all disciplines.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A+', 'remarks' => 'Strong analytical problem solving'],
                    'English Language' => ['ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remarks' => 'Exceptional literary analysis & expression'],
                    'General Science' => ['ca1' => 19, 'ca2' => 20, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remarks' => 'Brilliant practical lab technique'],
                    'Social Studies' => ['ca1' => 18, 'ca2' => 18, 'exam' => 53, 'total' => 89, 'grade' => 'A', 'remarks' => 'Deep grasp of governance & historical events'],
                    'ICT & Computing' => ['ca1' => 19, 'ca2' => 19, 'exam' => 58, 'total' => 96, 'grade' => 'A+', 'remarks' => 'Advanced algorithmic and logical skills'],
                    'French Language' => ['ca1' => 18, 'ca2' => 19, 'exam' => 59, 'total' => 96, 'grade' => 'A+', 'remarks' => 'Fluent pronunciation & comprehension'],
                ],
                'grand_total' => 563,
                'max_total' => 600,
                'average' => 93.8,
                'gpa' => '3.96',
                'overall_grade' => 'A+',
                'standing' => 'Honors • 1st Decile',
            ],
            [
                'id' => 19,
                'name' => 'Emma Taylor',
                'adm_no' => 'LUM-2018-002',
                'gender' => 'Female',
                'dob' => '2015-06-20',
                'class' => 'Grade 5-B',
                'avatar' => asset('assets/images/student-emma.jpg'),
                'attendance_days' => '59 / 60 Days (98.3%)',
                'conduct' => 'Outstanding',
                'teacher_remarks' => 'Brilliant creative thinker; excels consistently in writing and collaborative laboratory inquiries.',
                'principal_remarks' => 'Superb academic standard and model classroom citizenship.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remarks' => 'Exceptional conceptual accuracy'],
                    'English Language' => ['ca1' => 19, 'ca2' => 20, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'remarks' => 'Masterful vocabulary and prose'],
                    'General Science' => ['ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A+', 'remarks' => 'Insightful scientific hypotheses'],
                    'Social Studies' => ['ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A+', 'remarks' => 'Insightful commentary on global issues'],
                    'ICT & Computing' => ['ca1' => 18, 'ca2' => 18, 'exam' => 53, 'total' => 89, 'grade' => 'A', 'remarks' => 'Consistent precision in practical tasks'],
                    'French Language' => ['ca1' => 19, 'ca2' => 19, 'exam' => 57, 'total' => 95, 'grade' => 'A+', 'remarks' => 'Outstanding bilingual proficiency'],
                ],
                'grand_total' => 558,
                'max_total' => 600,
                'average' => 93.0,
                'gpa' => '3.92',
                'overall_grade' => 'A+',
                'standing' => 'Honors • 1st Decile',
            ],
            [
                'id' => 21,
                'name' => 'Sophia Bell',
                'adm_no' => 'LUM-2018-004',
                'gender' => 'Female',
                'dob' => '2015-02-14',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'attendance_days' => '58 / 60 Days (96.7%)',
                'conduct' => 'Very Good',
                'teacher_remarks' => 'Very thorough worker who produces neat, well-researched project assignments.',
                'principal_remarks' => 'Good academic results. Keep up the high standard.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 17, 'ca2' => 18, 'exam' => 51, 'total' => 86, 'grade' => 'A', 'remarks' => 'Consistent effort and solid problem solving'],
                    'English Language' => ['ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A+', 'remarks' => 'Clear syntax and thoughtful reading response'],
                    'General Science' => ['ca1' => 17, 'ca2' => 18, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'remarks' => 'Good laboratory notebook documentation'],
                    'Social Studies' => ['ca1' => 18, 'ca2' => 18, 'exam' => 53, 'total' => 89, 'grade' => 'A', 'remarks' => 'Active participant in historical debates'],
                    'ICT & Computing' => ['ca1' => 18, 'ca2' => 19, 'exam' => 54, 'total' => 91, 'grade' => 'A+', 'remarks' => 'Thorough grasp of spreadsheet modeling'],
                    'French Language' => ['ca1' => 18, 'ca2' => 18, 'exam' => 55, 'total' => 91, 'grade' => 'A+', 'remarks' => 'Impressive grammatical accuracy'],
                ],
                'grand_total' => 536,
                'max_total' => 600,
                'average' => 89.3,
                'gpa' => '3.84',
                'overall_grade' => 'A',
                'standing' => 'Distinction',
            ],
            [
                'id' => 23,
                'name' => 'Chloe Bennett',
                'adm_no' => 'LUM-2018-006',
                'gender' => 'Female',
                'dob' => '2015-09-08',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'attendance_days' => '57 / 60 Days (95.0%)',
                'conduct' => 'Good',
                'teacher_remarks' => 'Steady progress across all subjects with particular enthusiasm in STEM modules.',
                'principal_remarks' => 'Very satisfactory progress shown throughout the term.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 16, 'ca2' => 17, 'exam' => 50, 'total' => 83, 'grade' => 'A', 'remarks' => 'Good calculation speed'],
                    'English Language' => ['ca1' => 17, 'ca2' => 18, 'exam' => 53, 'total' => 88, 'grade' => 'A', 'remarks' => 'Fluent speaking and expressive writing'],
                    'General Science' => ['ca1' => 17, 'ca2' => 17, 'exam' => 51, 'total' => 85, 'grade' => 'A', 'remarks' => 'Good experimental engagement'],
                    'Social Studies' => ['ca1' => 17, 'ca2' => 18, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'remarks' => 'Sound understanding of civil rights units'],
                    'ICT & Computing' => ['ca1' => 17, 'ca2' => 18, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'remarks' => 'Competent presentation skills'],
                    'French Language' => ['ca1' => 17, 'ca2' => 17, 'exam' => 54, 'total' => 88, 'grade' => 'A', 'remarks' => 'Good conversational vocabulary'],
                ],
                'grand_total' => 518,
                'max_total' => 600,
                'average' => 86.3,
                'gpa' => '3.75',
                'overall_grade' => 'A',
                'standing' => 'Distinction',
            ],
            [
                'id' => 22,
                'name' => 'Lucas Miller',
                'adm_no' => 'LUM-2018-005',
                'gender' => 'Male',
                'dob' => '2015-11-03',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'attendance_days' => '54 / 60 Days (90.0%)',
                'conduct' => 'Fair',
                'teacher_remarks' => 'Capable student who can attain top decile scores with tighter attendance consistency.',
                'principal_remarks' => 'Commendable results. Focus on punctuality and daily presence.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 16, 'ca2' => 16, 'exam' => 48, 'total' => 80, 'grade' => 'A', 'remarks' => 'Solid algebra foundation'],
                    'English Language' => ['ca1' => 16, 'ca2' => 17, 'exam' => 50, 'total' => 83, 'grade' => 'A', 'remarks' => 'Creative story structure'],
                    'General Science' => ['ca1' => 16, 'ca2' => 16, 'exam' => 49, 'total' => 81, 'grade' => 'A', 'remarks' => 'Good lab curiosity'],
                    'Social Studies' => ['ca1' => 15, 'ca2' => 16, 'exam' => 49, 'total' => 80, 'grade' => 'A', 'remarks' => 'Good map reading and geography skills'],
                    'ICT & Computing' => ['ca1' => 17, 'ca2' => 17, 'exam' => 51, 'total' => 85, 'grade' => 'A', 'remarks' => 'Quick learner in digital media projects'],
                    'French Language' => ['ca1' => 16, 'ca2' => 16, 'exam' => 51, 'total' => 83, 'grade' => 'A', 'remarks' => 'Good translation exercises'],
                ],
                'grand_total' => 492,
                'max_total' => 600,
                'average' => 82.0,
                'gpa' => '3.52',
                'overall_grade' => 'A-',
                'standing' => 'Merit',
            ],
            [
                'id' => 20,
                'name' => 'David Vance',
                'adm_no' => 'LUM-2018-003',
                'gender' => 'Male',
                'dob' => '2015-07-28',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'attendance_days' => '55 / 60 Days (91.7%)',
                'conduct' => 'Good',
                'teacher_remarks' => 'Shows keen curiosity during practical science demonstrations; encouraged to revise math formulas.',
                'principal_remarks' => 'Satisfactory performance. Continue working diligently.',
                'subjects' => [
                    'Mathematics' => ['ca1' => 15, 'ca2' => 14, 'exam' => 45, 'total' => 74, 'grade' => 'B', 'remarks' => 'Needs extra drill on word problems'],
                    'English Language' => ['ca1' => 16, 'ca2' => 16, 'exam' => 48, 'total' => 80, 'grade' => 'A', 'remarks' => 'Good reading pace and handwriting'],
                    'General Science' => ['ca1' => 16, 'ca2' => 15, 'exam' => 45, 'total' => 76, 'grade' => 'B', 'remarks' => 'Good mechanical reasoning'],
                    'Social Studies' => ['ca1' => 15, 'ca2' => 16, 'exam' => 47, 'total' => 78, 'grade' => 'B+', 'remarks' => 'Good historical curiosity'],
                    'ICT & Computing' => ['ca1' => 16, 'ca2' => 17, 'exam' => 49, 'total' => 82, 'grade' => 'A', 'remarks' => 'Enthusiastic keyboarding & logic'],
                    'French Language' => ['ca1' => 15, 'ca2' => 15, 'exam' => 48, 'total' => 78, 'grade' => 'B+', 'remarks' => 'Steady vocabulary acquisition'],
                ],
                'grand_total' => 468,
                'max_total' => 600,
                'average' => 78.0,
                'gpa' => '3.38',
                'overall_grade' => 'B+',
                'standing' => 'Satisfactory',
            ],
        ];

        // Assign rankings based on grand total
        usort($students, function($a, $b) {
            return $b['grand_total'] <=> $a['grand_total'];
        });

        foreach ($students as $index => &$st) {
            $st['rank'] = $index + 1;
        }
        unset($st);

        return [
            'is_class_teacher' => true,
            'class_teacher_class' => 'Grade 5-B',
            'subjects' => $subjects,
            'students' => $students,
            'class_size' => count($students),
            'term' => 'First Term 2026/2027',
            'session' => '2026-2027',
        ];
    }

    /**
     * My Classes & Teaching Schedule
     */
    public function classes()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        // 1. All Daily Teaching Periods (with attendance status & direct mark action)
        $sessionAttendance = session('class_attendance_records', []);

        $todayClasses = [
            [
                'id' => 'CLS-01',
                'period' => 'Period 1',
                'time' => '8:30 AM - 9:45 AM',
                'class_name' => 'Grade 5-B',
                'subject' => 'English Language & Literature',
                'code' => 'ENG-5B',
                'room' => 'Room 102 • Humanities Block',
                'students_count' => 26,
                'color' => '#2563EB',
                'status' => 'Completed',
                'teacher' => 'Mrs. Sarah Davis (You)',
                'is_assigned_to_me' => true,
                'attendance_status' => $sessionAttendance['CLS-01']['status'] ?? 'Marked',
                'attendance_rate' => $sessionAttendance['CLS-01']['rate'] ?? 96,
                'present_count' => $sessionAttendance['CLS-01']['present'] ?? 25,
                'absent_count' => $sessionAttendance['CLS-01']['absent'] ?? 1,
            ],
            [
                'id' => 'CLS-02',
                'period' => 'Period 2',
                'time' => '10:00 AM - 11:15 AM',
                'class_name' => 'Grade 5-B',
                'subject' => 'General Science & Practical Lab',
                'code' => 'SCI-5B',
                'room' => 'Lab B • Science Complex',
                'students_count' => 26,
                'color' => '#10B981',
                'status' => 'Ongoing/Active',
                'teacher' => 'Mrs. Sarah Davis (You)',
                'is_assigned_to_me' => true,
                'attendance_status' => $sessionAttendance['CLS-02']['status'] ?? 'Marked',
                'attendance_rate' => $sessionAttendance['CLS-02']['rate'] ?? 92,
                'present_count' => $sessionAttendance['CLS-02']['present'] ?? 24,
                'absent_count' => $sessionAttendance['CLS-02']['absent'] ?? 2,
            ],
            [
                'id' => 'CLS-03',
                'period' => 'Period 3',
                'time' => '1:00 PM - 2:15 PM',
                'class_name' => 'Grade 4-A',
                'subject' => 'Science & Discovery',
                'code' => 'SCI-4A',
                'room' => 'Lab A • Technology Complex',
                'students_count' => 24,
                'color' => '#7C3AED',
                'status' => 'Upcoming',
                'teacher' => 'Mrs. Sarah Davis (You)',
                'is_assigned_to_me' => true,
                'attendance_status' => $sessionAttendance['CLS-03']['status'] ?? 'Pending',
                'attendance_rate' => $sessionAttendance['CLS-03']['rate'] ?? null,
                'present_count' => $sessionAttendance['CLS-03']['present'] ?? null,
                'absent_count' => $sessionAttendance['CLS-03']['absent'] ?? null,
            ],
            [
                'id' => 'CLS-04',
                'period' => 'Period 4',
                'time' => '2:30 PM - 3:30 PM',
                'class_name' => 'Grade 5-B',
                'subject' => 'Tutorial Clinic & Reading Homeroom',
                'code' => 'ADV-5B',
                'room' => 'Room 102 • Mrs. Davis Desk',
                'students_count' => 26,
                'color' => '#D5AF62',
                'status' => 'Upcoming',
                'teacher' => 'Mrs. Sarah Davis (You)',
                'is_assigned_to_me' => true,
                'attendance_status' => $sessionAttendance['CLS-04']['status'] ?? 'Pending',
                'attendance_rate' => $sessionAttendance['CLS-04']['rate'] ?? null,
                'present_count' => $sessionAttendance['CLS-04']['present'] ?? null,
                'absent_count' => $sessionAttendance['CLS-04']['absent'] ?? null,
            ],
            [
                'id' => 'CLS-05',
                'period' => 'Period 5',
                'time' => '11:30 AM - 12:45 PM',
                'class_name' => 'Grade 5-B',
                'subject' => 'Mathematics & Problem Solving',
                'code' => 'MTH-5B',
                'room' => 'Room 102 • Mathematics Wing',
                'students_count' => 26,
                'color' => '#E11D48',
                'status' => 'Completed',
                'teacher' => 'Mr. Alan Turing (Subject Teacher)',
                'is_assigned_to_me' => false,
                'attendance_status' => 'Marked',
                'attendance_rate' => 96,
                'present_count' => 25,
                'absent_count' => 1,
            ],
            [
                'id' => 'CLS-06',
                'period' => 'Period 6',
                'time' => '3:30 PM - 4:30 PM',
                'class_name' => 'Grade 5-B',
                'subject' => 'Social Studies & Civics',
                'code' => 'SST-5B',
                'room' => 'Room 102 • Social Sciences',
                'students_count' => 26,
                'color' => '#0D9488',
                'status' => 'Upcoming',
                'teacher' => 'Mr. Marcus Garvey (Subject Teacher)',
                'is_assigned_to_me' => false,
                'attendance_status' => 'Pending',
                'attendance_rate' => null,
                'present_count' => null,
                'absent_count' => null,
            ],
        ];

        // 2. Taught Courses Overview
        $classesList = [
            [
                'id' => 1,
                'class_name' => 'Grade 5-B',
                'subject' => 'General Science & Lab',
                'code' => 'SCI-5B',
                'students_count' => 26,
                'schedule' => 'Mon, Wed, Fri • 10:00 AM - 11:15 AM',
                'room' => 'Lab B • Science Complex',
                'syllabus_covered' => 74,
                'average_score' => '86%',
                'color' => '#10B981',
            ],
            [
                'id' => 2,
                'class_name' => 'Grade 5-B',
                'subject' => 'English Language & Literature',
                'code' => 'ENG-5B',
                'students_count' => 26,
                'schedule' => 'Tue, Thu • 8:30 AM - 9:45 AM',
                'room' => 'Room 102 • Humanities Block',
                'syllabus_covered' => 82,
                'average_score' => '88%',
                'color' => '#2563EB',
            ],
            [
                'id' => 3,
                'class_name' => 'Grade 4-A',
                'subject' => 'Science & Discovery',
                'code' => 'SCI-4A',
                'students_count' => 24,
                'schedule' => 'Mon, Thu • 1:00 PM - 2:15 PM',
                'room' => 'Lab A • Technology Complex',
                'syllabus_covered' => 68,
                'average_score' => '83%',
                'color' => '#7C3AED',
            ],
            [
                'id' => 4,
                'class_name' => 'Grade 5-B',
                'subject' => 'Homeroom & Pastoral Advisory',
                'code' => 'ADV-5B',
                'students_count' => 26,
                'schedule' => 'Daily • 8:00 AM - 8:30 AM',
                'room' => 'Room 102 • Main Desk',
                'syllabus_covered' => 90,
                'average_score' => '94% Attendance',
                'color' => '#D5AF62',
            ],
        ];

        // 3. Class Teacher Academic Performance Data (All Subjects Performance for Grade 5-B)
        $performanceData = $this->getClassPerformanceData();
        $classStudents = $performanceData['students'];
        $subjectsList = $performanceData['subjects'];
        $isClassTeacher = Qs::teacherIsClassTeacher();
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?? 'Grade 5-B';

        // Sample rosters for Attendance modals
        $grade5BRoster = [
            ['id' => 18, 'name' => 'Student Rohan', 'adm_no' => 'LUM-2018-001', 'avatar' => asset('assets/images/student-leo.jpg')],
            ['id' => 19, 'name' => 'Emma Taylor', 'adm_no' => 'LUM-2018-002', 'avatar' => asset('assets/images/student-emma.jpg')],
            ['id' => 21, 'name' => 'Sophia Bell', 'adm_no' => 'LUM-2018-004', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 23, 'name' => 'Chloe Bennett', 'adm_no' => 'LUM-2018-006', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 22, 'name' => 'Lucas Miller', 'adm_no' => 'LUM-2018-005', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 20, 'name' => 'David Vance', 'adm_no' => 'LUM-2018-003', 'avatar' => asset('global_assets/images/user.png')],
        ];

        $grade4ARoster = [
            ['id' => 41, 'name' => 'Alexander Reed', 'adm_no' => 'LUM-2019-011', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 42, 'name' => 'Maya Patel', 'adm_no' => 'LUM-2019-012', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 43, 'name' => 'Benjamin Cooper', 'adm_no' => 'LUM-2019-013', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 44, 'name' => 'Isabella Rossi', 'adm_no' => 'LUM-2019-014', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 45, 'name' => 'Ethan Walker', 'adm_no' => 'LUM-2019-015', 'avatar' => asset('global_assets/images/user.png')],
            ['id' => 46, 'name' => 'Grace Kim', 'adm_no' => 'LUM-2019-016', 'avatar' => asset('global_assets/images/user.png')],
        ];

        return view('pages.teacher.classes', compact(
            'user',
            'school',
            'activeClass',
            'todayClasses',
            'classesList',
            'classStudents',
            'subjectsList',
            'isClassTeacher',
            'classTeacherClass',
            'grade5BRoster',
            'grade4ARoster'
        ));
    }

    /**
     * Mark Attendance for a specific class period
     */
    public function markClassAttendance(Request $request)
    {
        $classId = $request->input('class_id', 'CLS-01');
        $className = $request->input('class_name', 'Grade 5-B');
        $subject = $request->input('subject', 'English Language');

        // Strictly enforce permission: Class Teacher cannot edit attendance for other teachers' classes/subjects
        $assignedPeriodIds = ['CLS-01', 'CLS-02', 'CLS-03', 'CLS-04'];
        if (!in_array($classId, $assignedPeriodIds)) {
            return back()->with('flash_error', "Access Denied: As Class Teacher, you have complete visibility over student progress, but institutional policy strictly prohibits editing or overwriting attendance records for periods assigned to other subject teachers ({$subject}).");
        }

        $statuses = $request->input('status', []);

        $presentCount = 0;
        $absentCount = 0;
        $totalCount = count($statuses);

        foreach ($statuses as $st) {
            if ($st == 'present' || $st == 'late') {
                $presentCount++;
            } elseif ($st == 'absent') {
                $absentCount++;
            }
        }

        $rate = $totalCount > 0 ? round(($presentCount / $totalCount) * 100) : 100;
        $today = date('Y-m-d');
        $teacherId = Auth::id() ?: 1;
        $schoolId = Auth::user()->school_id ?? 1;

        foreach ($statuses as $sid => $st) {
            $statusVal = ($st == 'late') ? 'present' : $st;
            try {
                $sr = \App\Models\StudentRecord::where('user_id', $sid)->orWhere('id', $sid)->first();
                \App\Models\StudentDailyAttendance::updateOrCreate(
                    [
                        'student_id' => $sid,
                        'attendance_date' => $today,
                    ],
                    [
                        'school_id' => $schoolId,
                        'student_record_id' => $sr ? $sr->id : null,
                        'status' => $statusVal,
                        'time_in' => in_array($statusVal, ['present', 'late']) ? '08:00 AM' : null,
                        'time_out' => in_array($statusVal, ['present', 'late']) ? '03:15 PM' : null,
                        'marked_by' => $teacherId,
                        'remarks' => $className . ' • ' . $subject . ' period attendance',
                    ]
                );
            } catch (\Exception $e) {}
        }

        $sessionAttendance = session('class_attendance_records', []);
        $sessionAttendance[$classId] = [
            'status' => 'Marked',
            'rate' => $rate,
            'present' => $presentCount,
            'absent' => $absentCount,
            'total' => $totalCount,
            'marked_at' => now()->format('h:i A'),
        ];
        session(['class_attendance_records' => $sessionAttendance]);

        return back()->with('flash_success', "Attendance successfully recorded for {$className} • {$subject}! ({$presentCount}/{$totalCount} Present - {$rate}%)");
    }

    /**
     * Bulk Marksheets Single Consolidated PDF
     * Page 1: Student 1, Page 2: Student 2, ... Page N: Student N
     */
    public function bulkMarksheetsPdf()
    {
        if (!Qs::teacherIsClassTeacher()) {
            abort(403, 'Unauthorized. Consolidated bulk marksheets generation is exclusively restricted to designated Class Teachers.');
        }

        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $perf = $this->getClassPerformanceData();
        $students = $perf['students'];
        $subjectsList = $perf['subjects'];
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?? $perf['class_teacher_class'];
        $term = $perf['term'];
        $sessionYear = $perf['session'];

        $pdf = \PDF::loadView('pages.teacher.bulk_marksheets_pdf', compact(
            'user',
            'school',
            'activeClass',
            'students',
            'subjectsList',
            'classTeacherClass',
            'term',
            'sessionYear'
        ));

        $pdf->setPaper('a4', 'portrait');
        return $pdf->download("Consolidated_Class_Marksheets_{$classTeacherClass}.pdf");
    }

    /**
     * Bulk Marksheets Printable multi-page document
     */
    public function bulkMarksheetsPrint()
    {
        if (!Qs::teacherIsClassTeacher()) {
            abort(403, 'Unauthorized. Consolidated bulk marksheets generation is exclusively restricted to designated Class Teachers.');
        }

        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $perf = $this->getClassPerformanceData();
        $students = $perf['students'];
        $subjectsList = $perf['subjects'];
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?? $perf['class_teacher_class'];
        $term = $perf['term'];
        $sessionYear = $perf['session'];

        return view('pages.teacher.bulk_marksheets_print', compact(
            'user',
            'school',
            'activeClass',
            'students',
            'subjectsList',
            'classTeacherClass',
            'term',
            'sessionYear'
        ));
    }

    /**
     * Student Directory for Teacher's Classes
     */
    public function students()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $students = [
            [
                'id' => 18,
                'name' => 'Student Rohan',
                'adm_no' => 'LUM-2018-001',
                'class' => 'Grade 5-B',
                'avatar' => asset('assets/images/student-leo.jpg'),
                'parent_name' => 'Sarah Jenkins',
                'parent_phone' => '+1 (555) 382-9102',
                'parent_email' => 'sarah.j@lumora.edu',
                'attendance_rate' => 94,
                'gpa' => '3.86 (Grade A)',
                'academic_status' => 'Good Standing • Honor Roll',
                'has_honor' => true,
                'has_disciplinary' => false,
                'badge' => 'success',
            ],
            [
                'id' => 19,
                'name' => 'Emma Taylor',
                'adm_no' => 'LUM-2018-002',
                'class' => 'Grade 5-B',
                'avatar' => asset('assets/images/student-emma.jpg'),
                'parent_name' => 'Robert Taylor',
                'parent_phone' => '+1 (555) 441-2091',
                'parent_email' => 'robert.taylor@lumora.edu',
                'attendance_rate' => 98,
                'gpa' => '3.92 (Grade A+)',
                'academic_status' => 'Top Decile • Dean\'s List',
                'has_honor' => false,
                'has_disciplinary' => false,
                'badge' => 'success',
            ],
            [
                'id' => 20,
                'name' => 'David Vance',
                'adm_no' => 'LUM-2018-003',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'parent_name' => 'Marcus Vance',
                'parent_phone' => '+1 (555) 203-8841',
                'parent_email' => 'marcus.v@lumora.edu',
                'attendance_rate' => 91,
                'gpa' => '3.45 (Grade B+)',
                'academic_status' => 'Satisfactory Progress',
                'has_honor' => false,
                'has_disciplinary' => true,
                'badge' => 'info',
            ],
            [
                'id' => 21,
                'name' => 'Sophia Bell',
                'adm_no' => 'LUM-2018-004',
                'class' => 'Grade 5-B',
                'avatar' => asset('global_assets/images/user.png'),
                'parent_name' => 'Helena Bell',
                'parent_phone' => '+1 (555) 774-1290',
                'parent_email' => 'helena.bell@lumora.edu',
                'attendance_rate' => 96,
                'gpa' => '3.80 (Grade A)',
                'academic_status' => 'Good Standing • Honor Roll',
                'has_honor' => false,
                'has_disciplinary' => false,
                'badge' => 'success',
            ],
        ];

        // Enrich with real database StudentRecord data when available
        try {
            $dbRecords = StudentRecord::with(['user', 'my_class', 'section'])->get();
            if ($dbRecords->isNotEmpty()) {
                $honors = \App\Models\PrincipalHonor::get()->groupBy('student_id');
                $discs = \App\Models\StudentDisciplinaryRecord::get()->groupBy('student_id');

                $dbStudents = [];
                foreach ($dbRecords as $sr) {
                    $hasH = $honors->has($sr->user_id) || $honors->has($sr->id);
                    $hasD = $discs->has($sr->id);

                    $dbStudents[] = [
                        'id' => $sr->id,
                        'name' => $sr->user->name ?? 'Scholar',
                        'adm_no' => $sr->adm_no,
                        'class' => ($sr->my_class->name ?? 'Class') . ($sr->section ? ('-' . $sr->section->name) : ''),
                        'avatar' => asset('assets/images/student-leo.jpg'),
                        'parent_name' => 'Sarah Jenkins',
                        'parent_phone' => '+1 (555) 382-9102',
                        'parent_email' => 'sarah.j@lumora.edu',
                        'attendance_rate' => 95,
                        'gpa' => '3.85 (Grade A)',
                        'academic_status' => $hasH ? 'Principal Golden Distinction' : ($hasD ? 'Conduct Notice Active' : 'Good Standing'),
                        'has_honor' => $hasH,
                        'has_disciplinary' => $hasD,
                        'badge' => $hasH ? 'warning' : ($hasD ? 'danger' : 'success'),
                    ];
                }
                if (!empty($dbStudents)) {
                    $students = $dbStudents;
                }
            }
        } catch (\Exception $e) {}

        return view('pages.teacher.students', compact('user', 'school', 'activeClass', 'students'));
    }

    /**
     * Attendance Tracker & Daily Roll Call
     */
    public function attendance()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $today = date('Y-m-d');
        $todayRecords = \App\Models\StudentDailyAttendance::where('attendance_date', $today)->get()->keyBy('student_id');

        $students = \App\Models\StudentRecord::with(['user', 'my_class'])->take(15)->get();
        $roster = [];
        if ($students->isNotEmpty()) {
            foreach ($students as $st) {
                if (!$st->user) continue;
                $uid = $st->user_id;
                $dailyAtt = $todayRecords->get($uid);
                $roster[] = [
                    'id' => $uid,
                    'name' => $st->user->name,
                    'adm_no' => $st->adm_no ?: ('LUM-2026-' . str_pad($st->id, 3, '0', STR_PAD_LEFT)),
                    'status' => $dailyAtt ? $dailyAtt->status : 'present',
                    'note' => $dailyAtt ? ($dailyAtt->remarks ?: 'On-time') : 'On-time',
                ];
            }
        }
        if (empty($roster)) {
            $roster = [
                ['id' => 18, 'name' => 'Student Rohan', 'adm_no' => 'LUM-2018-001', 'status' => 'present', 'note' => 'On-time'],
                ['id' => 19, 'name' => 'Emma Taylor', 'adm_no' => 'LUM-2018-002', 'status' => 'present', 'note' => 'On-time'],
                ['id' => 20, 'name' => 'David Vance', 'adm_no' => 'LUM-2018-003', 'status' => 'excused', 'note' => 'Dental appointment note verified'],
                ['id' => 21, 'name' => 'Sophia Bell', 'adm_no' => 'LUM-2018-004', 'status' => 'present', 'note' => 'On-time'],
                ['id' => 22, 'name' => 'Lucas Miller', 'adm_no' => 'LUM-2018-005', 'status' => 'absent', 'note' => 'Unexcused • Parent contacted'],
                ['id' => 23, 'name' => 'Chloe Bennett', 'adm_no' => 'LUM-2018-006', 'status' => 'present', 'note' => 'On-time'],
            ];
            foreach ($roster as &$student) {
                if (isset($todayRecords[$student['id']])) {
                    $student['status'] = $todayRecords[$student['id']]->status;
                }
            }
            unset($student);
        }

        // Synchronized student/parent leave requests from Database
        AcademicCollaborationService::ensureBaselineExcuses();
        $excuses = [];
        try {
            $dbExcuses = AttendanceExcuse::with(['student', 'submitter'])->orderBy('id', 'desc')->get();
            foreach ($dbExcuses as $de) {
                $statusLabel = $de->status === 'approved' ? 'Approved by Class Teacher' : ($de->status === 'rejected' ? 'Declined by Class Teacher' : 'Pending Teacher Review');
                $badge = $de->status === 'approved' ? 'success' : ($de->status === 'rejected' ? 'danger' : 'warning');
                $excuses[] = [
                    'id' => (string) $de->id,
                    'student_name' => $de->student->name ?? 'Student Scholar',
                    'category' => $de->reason ?: 'Medical / Dental',
                    'dates' => $de->excuse_date ? \Carbon\Carbon::parse($de->excuse_date)->format('M d, Y') : 'Today',
                    'reason' => $de->remarks ?: $de->reason,
                    'status' => $statusLabel,
                    'badge' => $badge,
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        return view('pages.teacher.attendance', compact('user', 'school', 'activeClass', 'roster', 'excuses'));
    }

    /**
     * Mark Attendance Action
     */
    public function markAttendance(Request $request)
    {
        $statuses = $request->input('status', []);
        $today = date('Y-m-d');
        $teacherId = Auth::id() ?: 1;
        $schoolId = Auth::user()->school_id ?? 1;

        $presentCount = 0;
        $absentCount = 0;
        $excusedCount = 0;

        foreach ($statuses as $sid => $status) {
            if ($status === 'present') $presentCount++;
            elseif ($status === 'absent') $absentCount++;
            elseif ($status === 'excused') $excusedCount++;

            try {
                $sr = \App\Models\StudentRecord::where('user_id', $sid)->orWhere('id', $sid)->first();
                \App\Models\StudentDailyAttendance::updateOrCreate(
                    [
                        'student_id' => $sid,
                        'attendance_date' => $today,
                    ],
                    [
                        'school_id' => $schoolId,
                        'student_record_id' => $sr ? $sr->id : null,
                        'status' => $status,
                        'time_in' => $status === 'present' ? '08:00 AM' : null,
                        'time_out' => $status === 'present' ? '03:15 PM' : null,
                        'marked_by' => $teacherId,
                        'remarks' => 'Homeroom roll call',
                    ]
                );
            } catch (\Exception $e) {}
        }

        $total = max(1, count($statuses));
        $rate = round(($presentCount / $total) * 100);
        session(['teacher_attendance_today' => [
            'class' => 'Grade 5-B',
            'rate' => $rate,
            'present' => $presentCount,
            'absent' => $absentCount,
            'excused' => $excusedCount,
            'total' => $total,
            'date' => date('l, F j, Y'),
        ]]);

        return back()->with('flash_success', "Daily attendance submitted and saved! ({$presentCount}/{$total} Present - {$rate}%)");
    }

    /**
     * Handle student/parent excuse note action
     */
    public function handleExcuse(Request $request, $id)
    {
        $action = $request->input('action', 'approve');

        try {
            $dbExcuse = AttendanceExcuse::find($id);
            if ($dbExcuse) {
                $dbExcuse->status = ($action === 'approve' ? 'approved' : 'rejected');
                $dbExcuse->reviewed_by = Auth::id() ?: 1;
                $dbExcuse->reviewed_at = now();
                $dbExcuse->save();

                if ($action === 'approve') {
                    \App\Models\StudentDailyAttendance::updateOrCreate(
                        [
                            'student_id' => $dbExcuse->student_id,
                            'attendance_date' => $dbExcuse->excuse_date,
                        ],
                        [
                            'school_id' => $dbExcuse->school_id ?: 1,
                            'status' => 'excused',
                            'remarks' => 'Approved Excuse: ' . $dbExcuse->reason,
                            'marked_by' => Auth::id() ?: 1,
                        ]
                    );
                }
            }
        } catch (\Exception $e) {
            // DB fallback
        }

        return back()->with('flash_success', 'Absence request #' . $id . ' has been ' . ($action == 'approve' ? 'approved' : 'declined') . '. Student and parent registers have been updated.');
    }

    /**
     * Gradebook & Continuous Assessment (CA)
     */
    public function gradebook()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $defaultMarks = [
            [
                'id' => 18,
                'name' => 'Student Rohan',
                'adm_no' => 'LUM-2018-001',
                'ca1' => 19,
                'ca2' => 19,
                'exam' => 56,
                'total' => 94,
                'grade' => 'A+',
                'remarks' => 'Exceptional laboratory insight and conceptual mastery.',
            ],
            [
                'id' => 19,
                'name' => 'Emma Taylor',
                'adm_no' => 'LUM-2018-002',
                'ca1' => 18,
                'ca2' => 19,
                'exam' => 55,
                'total' => 92,
                'grade' => 'A',
                'remarks' => 'Consistent high performance and active class participation.',
            ],
            [
                'id' => 20,
                'name' => 'David Vance',
                'adm_no' => 'LUM-2018-003',
                'ca1' => 16,
                'ca2' => 15,
                'exam' => 45,
                'total' => 76,
                'grade' => 'B',
                'remarks' => 'Good effort; needs more revision on atomic theory problems.',
            ],
            [
                'id' => 21,
                'name' => 'Sophia Bell',
                'adm_no' => 'LUM-2018-004',
                'ca1' => 17,
                'ca2' => 18,
                'exam' => 52,
                'total' => 87,
                'grade' => 'A',
                'remarks' => 'Very thorough lab reports and structured answers.',
            ],
        ];

        $marks = session('teacher_gradebook_marks', $defaultMarks);

        // Check database marks to reflect latest persisted marks
        $currentYear = \App\Helpers\Qs::getCurrentSession();
        foreach ($marks as &$gm) {
            $sid = $gm['id'];
            $sr = \App\Models\StudentRecord::where('user_id', $sid)->orWhere('id', $sid)->first();
            $srid = $sr ? $sr->id : $sid;
            $dbMark = \App\Models\Mark::where('student_id', $srid)->where('year', $currentYear)->first();
            if ($dbMark) {
                $gm['ca1'] = $dbMark->t1 ?? $gm['ca1'];
                $gm['ca2'] = $dbMark->t2 ?? $gm['ca2'];
                $gm['exam'] = $dbMark->exm ?? $gm['exam'];
                $gm['total'] = $dbMark->tex1 ?? ($gm['ca1'] + $gm['ca2'] + $gm['exam']);
                if ($gm['total'] >= 90) $gm['grade'] = 'A+';
                elseif ($gm['total'] >= 80) $gm['grade'] = 'A';
                elseif ($gm['total'] >= 70) $gm['grade'] = 'B';
                elseif ($gm['total'] >= 60) $gm['grade'] = 'C';
                elseif ($gm['total'] >= 50) $gm['grade'] = 'D';
                else $gm['grade'] = 'F';
            }
        }
        unset($gm);

        return view('pages.teacher.gradebook', compact('user', 'school', 'activeClass', 'marks'));
    }

    /**
     * Save Gradebook Marks
     */
    public function saveGradebook(Request $request)
    {
        $currentYear = \App\Helpers\Qs::getCurrentSession();

        // Anti-Fraud Academic Lock: If exam is locked by leadership, gradebook is frozen
        if (\App\Helpers\Mk::examIsLocked() && !\App\Helpers\Qs::userIsTeamSA()) {
            return back()->with('flash_danger', 'EXAMINATION SECURITY LOCK: Official examination marks for this term have been finalized and locked by the Principal. Post-publication grade alterations are strictly prohibited without formal Board re-authorization.');
        }

        $submittedMarks = $request->input('marks', []);
        $gradebook = session('teacher_gradebook_marks', [
            ['id' => 18, 'name' => 'Student Rohan', 'adm_no' => 'LUM-2018-001', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remarks' => 'Exceptional laboratory insight and conceptual mastery.'],
            ['id' => 19, 'name' => 'Emma Taylor', 'adm_no' => 'LUM-2018-002', 'ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'remarks' => 'Consistent high performance and active class participation.'],
            ['id' => 20, 'name' => 'David Vance', 'adm_no' => 'LUM-2018-003', 'ca1' => 16, 'ca2' => 15, 'exam' => 45, 'total' => 76, 'grade' => 'B', 'remarks' => 'Good effort; needs more revision on atomic theory problems.'],
            ['id' => 21, 'name' => 'Sophia Bell', 'adm_no' => 'LUM-2018-004', 'ca1' => 17, 'ca2' => 18, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'remarks' => 'Very thorough lab reports and structured answers.'],
        ]);

        $user = Auth::user();
        $schoolId = $user->school_id ?? 1;

        $exam = \App\Models\Exam::firstOrCreate(
            ['year' => $currentYear, 'term' => 1],
            ['name' => 'First Term Examination', 'school_id' => $schoolId]
        );

        foreach ($gradebook as &$gm) {
            $sid = $gm['id'];
            if (isset($submittedMarks[$sid])) {
                $ca1 = floatval($submittedMarks[$sid]['ca1'] ?? $gm['ca1']);
                $ca2 = floatval($submittedMarks[$sid]['ca2'] ?? $gm['ca2']);
                $examScore = floatval($submittedMarks[$sid]['exam'] ?? $gm['exam']);
                $total = $ca1 + $ca2 + $examScore;

                $gm['ca1'] = $ca1;
                $gm['ca2'] = $ca2;
                $gm['exam'] = $examScore;
                $gm['total'] = $total;

                if ($total >= 90) $gm['grade'] = 'A+';
                elseif ($total >= 80) $gm['grade'] = 'A';
                elseif ($total >= 70) $gm['grade'] = 'B';
                elseif ($total >= 60) $gm['grade'] = 'C';
                elseif ($total >= 50) $gm['grade'] = 'D';
                else $gm['grade'] = 'F';

                if (isset($submittedMarks[$sid]['remarks'])) {
                    $gm['remarks'] = $submittedMarks[$sid]['remarks'];
                }
            }
        }
        unset($gm);

        // Sync directly to DB marks table for all submitted student marks
        foreach ($submittedMarks as $sid => $mValues) {
            $ca1 = floatval($mValues['ca1'] ?? 0);
            $ca2 = floatval($mValues['ca2'] ?? 0);
            $examScore = floatval($mValues['exam'] ?? 0);
            $total = $ca1 + $ca2 + $examScore;

            try {
                $sr = \App\Models\StudentRecord::where('user_id', $sid)->orWhere('id', $sid)->first();
                $studentRecordId = $sr ? $sr->id : $sid;
                $classId = $sr ? $sr->my_class_id : 1;
                $sectionId = $sr ? $sr->section_id : 1;
                $subject = \App\Models\Subject::where('my_class_id', $classId)->first() ?: \App\Models\Subject::first();
                if (!$subject) {
                    $subject = \App\Models\Subject::create([
                        'name' => 'General Science',
                        'slug' => 'gen-sci',
                        'my_class_id' => $classId,
                        'teacher_id' => $user->id ?? 1,
                        'school_id' => $schoolId,
                    ]);
                }
                $subjectId = $subject ? $subject->id : 1;

                \App\Models\Mark::updateOrCreate(
                    [
                        'student_id' => $studentRecordId,
                        'my_class_id' => $classId,
                        'subject_id' => $subjectId,
                        'exam_id' => $exam->id,
                        'year' => $currentYear,
                    ],
                    [
                        'section_id' => $sectionId,
                        'school_id' => $schoolId,
                        't1' => $ca1,
                        't2' => $ca2,
                        'tca' => ($ca1 + $ca2),
                        'exm' => $examScore,
                        'tex1' => $total,
                        'tex2' => 0,
                        'tex3' => 0,
                        'cum' => $total,
                        'cum_ave' => $total,
                    ]
                );
            } catch (\Exception $e) {
                // Continue even if DB mark creation encounters constraint
            }
        }

        session(['teacher_gradebook_marks' => $gradebook]);

        return back()->with('flash_success', 'Continuous Assessment (CA) scores saved successfully! Grades synchronized directly to institutional database and Principal Outlier Radar.');
    }

    /**
     * Assignments Manager & Student Submissions
     */
    public function assignments()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        AcademicCollaborationService::ensureBaselineAssignments();

        $teacherAssignments = [];
        try {
            $dbAssignments = Assignment::withCount('submissions')->orderBy('id', 'desc')->get();
            foreach ($dbAssignments as $da) {
                $teacherAssignments[$da->id] = [
                    'id' => $da->id,
                    'title' => $da->title,
                    'class' => $da->class_name ?: 'Grade 5-B',
                    'subject' => $da->subject_name ?: 'General Science',
                    'due' => $da->due_date ? \Carbon\Carbon::parse($da->due_date)->format('M d, Y') : 'Oct 26, 2026',
                    'total_marks' => $da->points ?: 100,
                    'submissions_count' => $da->submissions_count ?: 0,
                    'status' => $da->status === 'active' ? 'Active • Submissions Open' : 'Closed',
                    'desc' => $da->instructions,
                ];
            }
        } catch (\Exception $e) {
            // fallback below
        }

        if (empty($teacherAssignments)) {
            $teacherAssignments = [
                101 => [
                    'id' => 101,
                    'title' => 'Science Lab 3: Photosynthesis & Light Spectrum',
                    'class' => 'Grade 5-B',
                    'subject' => 'General Science',
                    'due' => 'Oct 26, 2026',
                    'total_marks' => 100,
                    'submissions_count' => 19,
                    'status' => 'Active • Submissions Open',
                ],
            ];
        }

        // 2. Student Submissions Queue from Database
        $submissionsList = [];
        try {
            $dbSubmissions = AssignmentSubmission::with(['assignment', 'student'])->orderBy('id', 'desc')->get();
            foreach ($dbSubmissions as $sub) {
                $submissionsList[] = [
                    'id' => $sub->id,
                    'student_name' => $sub->student->name ?? 'Student Scholar',
                    'assignment_title' => $sub->assignment->title ?? ('Assignment #' . $sub->assignment_id),
                    'submitted_at' => $sub->submitted_at ? \Carbon\Carbon::parse($sub->submitted_at)->format('M d, Y \a\t g:i A') : ($sub->created_at ? $sub->created_at->format('M d, Y \a\t g:i A') : 'Recently'),
                    'file_name' => $sub->file_path ?: 'Student_Work.pdf',
                    'notes' => $sub->notes ?: 'Student work uploaded.',
                    'status' => $sub->status === 'graded' ? 'Graded' : 'Pending Grading',
                    'score' => $sub->grade ? $sub->grade : ($sub->score !== null ? ($sub->score . ' / 100') : 'Not Graded Yet'),
                    'feedback' => $sub->feedback ?: 'Awaiting feedback',
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        return view('pages.teacher.assignments', compact('user', 'school', 'activeClass', 'teacherAssignments', 'submissionsList'));
    }

    /**
     * Create New Assignment (Wires into Student Panel!)
     */
    public function createAssignment(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'subject' => 'required|string',
            'class' => 'required|string',
            'due_date' => 'required|date',
            'total_marks' => 'required|numeric|min:1',
            'desc' => 'required|string',
        ]);

        $newAssignment = Assignment::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'teacher_id' => Auth::id() ?: 1,
            'class_name' => $request->class,
            'subject_name' => $request->subject,
            'title' => $request->title,
            'instructions' => $request->desc,
            'due_date' => $request->due_date,
            'points' => $request->total_marks,
            'category' => $request->input('category', 'Homework'),
            'status' => 'active',
        ]);

        return back()->with('flash_success', 'Assignment "' . $request->title . '" created and published to all students in ' . $request->class . '!');
    }

    /**
     * Grade Student Homework Submission (Wires back to Student Panel!)
     */
    public function gradeSubmission(Request $request, $id)
    {
        $request->validate([
            'score' => 'required|numeric|min:0|max:100',
            'feedback' => 'required|string|max:500',
        ]);

        $score = $request->score;
        $gradeLetter = 'A';
        if ($score >= 90) $gradeLetter = 'A+';
        elseif ($score >= 80) $gradeLetter = 'A';
        elseif ($score >= 70) $gradeLetter = 'B';
        elseif ($score >= 60) $gradeLetter = 'C';
        else $gradeLetter = 'D';

        $dbSub = AssignmentSubmission::findOrFail($id);
        $dbSub->score = $score;
        $dbSub->grade = $gradeLetter . ' (' . $score . '/100)';
        $dbSub->feedback = $request->feedback;
        $dbSub->status = 'graded';
        $dbSub->graded_by = Auth::id() ?: 1;
        $dbSub->graded_at = now();
        $dbSub->save();

        return back()->with('flash_success', 'Submission #' . $id . ' graded successfully! Marks (' . $gradeLetter . ' - ' . $score . '/100) and feedback have been published to the student portal.');
    }

    /**
     * Lesson Planner & Curriculum Syllabus
     */
    public function planner()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        \App\Services\PrincipalCollaborationService::ensureBaselinePrincipalData();
        \App\Services\PrincipalCollaborationService::getCurriculumSyllabusData();

        $plans = \App\Models\TeacherLessonPlan::where(function ($q) use ($user) {
            if ($user) $q->where('teacher_id', $user->id);
        })->orWhereNull('teacher_id')->orWhere('id', '>', 0)->get();

        if ($plans->isEmpty()) {
            \App\Models\TeacherLessonPlan::create([
                'teacher_id' => $user->id ?? 1,
                'week' => 'Week 6 (Oct 19 - Oct 23)',
                'unit' => 'Unit 3: Energy Transformations & Plant Biology',
                'subject' => 'General Science',
                'objectives' => 'Understand light spectrum absorption, chlorophyll function, and chemical equation of photosynthesis.',
                'activities' => 'Lab Experiment 3: Measuring oxygen bubble output under varying light intensities.',
                'materials' => 'Elodea water plants, test tubes, graduated lamps, sodium bicarbonate solution.',
                'status' => 'Completed',
                'badge' => 'success',
            ]);
            \App\Models\TeacherLessonPlan::create([
                'teacher_id' => $user->id ?? 1,
                'week' => 'Week 7 (Oct 26 - Oct 30)',
                'unit' => 'Unit 4: Cellular Respiration & Ecosystem Cycles',
                'subject' => 'General Science',
                'objectives' => 'Compare aerobic vs anaerobic respiration; map carbon-oxygen balance across ecosystems.',
                'activities' => 'Group presentation: Ecosystem carbon sinks and greenhouse effect mitigation.',
                'materials' => 'Chart sheets, microscope slides, digital projection in Lab B.',
                'status' => 'In Progress',
                'badge' => 'warning',
            ]);
            \App\Models\TeacherLessonPlan::create([
                'teacher_id' => $user->id ?? 1,
                'week' => 'Week 8 (Nov 02 - Nov 06)',
                'unit' => 'Unit 5: Mid-Term Examination Revision & Review',
                'subject' => 'General Science',
                'objectives' => 'Comprehensive review of Units 1 through 4; practice multiple-choice and diagram questions.',
                'activities' => 'Kahoot live quiz tournament and mock exam problem worksheet.',
                'materials' => 'Mock exam printed booklets, answer keys.',
                'status' => 'Planned',
                'badge' => 'info',
            ]);
            $plans = \App\Models\TeacherLessonPlan::all();
        }

        $syllabusTrackers = \App\Models\SyllabusTracker::with(['myClass', 'subject'])
            ->where(function ($q) use ($user) {
                if ($user) $q->where('teacher_id', $user->id);
            })
            ->orWhere('id', '>', 0)
            ->take(4)
            ->get();

        return view('pages.teacher.planner', compact('user', 'school', 'activeClass', 'plans', 'syllabusTrackers'));
    }

    /**
     * Add Lesson Plan
     */
    public function addLessonPlan(Request $request)
    {
        $request->validate([
            'week' => 'required|string',
            'unit' => 'required|string',
            'subject' => 'required|string',
            'objectives' => 'required|string',
        ]);

        \App\Models\TeacherLessonPlan::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'teacher_id' => Auth::id() ?: 1,
            'week' => $request->week,
            'unit' => $request->unit,
            'subject' => $request->subject,
            'objectives' => $request->objectives,
            'activities' => $request->input('activities', 'Classroom discussion and practice workbook exercises.'),
            'materials' => $request->input('materials', 'Standard textbooks and curriculum lab supplies.'),
            'status' => 'Planned',
            'badge' => 'info',
        ]);

        return back()->with('flash_success', 'Lesson plan for "' . $request->unit . '" added to curriculum planner!');
    }

    /**
     * Update Curriculum Syllabus Progress & Unit Completion
     */
    public function updateSyllabusProgress(Request $request)
    {
        $request->validate([
            'tracker_id' => 'required|exists:syllabus_trackers,id',
            'completed_units' => 'required|integer|min:0|max:10',
        ]);

        $tracker = \App\Models\SyllabusTracker::findOrFail($request->tracker_id);
        $total = max(1, $tracker->total_units ?: 10);
        $completed = min($total, (int) $request->completed_units);
        $pct = round(($completed / $total) * 100);
        $status = ($pct < 50) ? 'behind_schedule' : (($pct >= 100) ? 'completed' : 'on_track');

        $tracker->update([
            'completed_units' => $completed,
            'completion_percent' => $pct,
            'status' => $status,
        ]);

        return back()->with('flash_success', "Curriculum pacing updated to {$completed}/{$total} units ({$pct}%). Synchronized with Principal's Academics Cockpit.");
    }

    /**
     * Staff Noticeboard & Circulars
     */
    public function noticeboard()
    {
        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();

        $notices = Notice::where('is_active', true)
            ->latest()
            ->get();

        return view('pages.teacher.noticeboard', compact('user', 'school', 'activeClass', 'notices'));
    }

    /**
     * Daily Homeroom Thoughts for Class Teacher
     * (Exclusively accessible by Class Teachers)
     */
    public function thoughts(Request $request)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted: Daily Class Thoughts is an exclusive pastoral leadership module reserved solely for designated Class Teachers.');
        }

        [$user, $school, $activeClass, $activeSubject] = $this->getTeacherData();
        $isClassTeacher = true;
        $classTeacherClass = Qs::getTeacherHomeroomClass() ?? 'Grade 5-B';
        $thoughts = Qs::getDailyHomeroomThoughts();
        $activeThought = Qs::getActiveDailyHomeroomThought();

        return view('pages.teacher.thoughts', compact(
            'user',
            'school',
            'activeClass',
            'isClassTeacher',
            'classTeacherClass',
            'thoughts',
            'activeThought'
        ));
    }

    /**
     * Store new Daily Homeroom Thought
     */
    public function storeThought(Request $request)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted: Daily Class Thoughts is an exclusive module for Class Teachers.');
        }

        $request->validate([
            'quote' => 'required|string|max:1000',
            'reflection' => 'required|string|max:2000',
            'quote_author' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:200',
            'category' => 'required|string',
        ]);

        $user = Auth::user();

        $categoryColors = [
            'Growth Mindset & Resilience' => ['color' => '#10B981', 'icon' => 'icon-stars'],
            'Intellectual Curiosity' => ['color' => '#3B82F6', 'icon' => 'icon-brain'],
            'Character & Empathy' => ['color' => '#D5AF62', 'icon' => 'icon-heart5'],
            'Academic Rigor & Excellence' => ['color' => '#8B5CF6', 'icon' => 'icon-graduation'],
            'Gratitude & Wellness' => ['color' => '#EC4899', 'icon' => 'icon-smile'],
        ];

        $catMeta = $categoryColors[$request->category] ?? ['color' => '#10B981', 'icon' => 'icon-stars'];

        HomeroomThought::where('is_active', true)->update(['is_active' => false]);
        HomeroomThought::create([
            'school_id' => $user->school_id ?? 1,
            'teacher_id' => $user->id ?? 1,
            'class_name' => Qs::getTeacherHomeroomClass() ?? 'Grade 5-B',
            'title' => $request->title ?: 'Morning Pastoral Reflection',
            'quote' => $request->quote,
            'reflection' => $request->reflection,
            'category' => $request->category,
            'category_color' => $catMeta['color'],
            'category_icon' => $catMeta['icon'],
            'author' => $request->quote_author ?: ($user->name ?? 'Mrs. Sarah Davis'),
            'date_for' => now()->toDateString(),
            'is_active' => true,
        ]);

        return back()->with('flash_success', 'New Daily Thought published successfully! It is now live on the Student and Parent dashboards for ' . (Qs::getTeacherHomeroomClass() ?? 'Grade 5-B') . '.');
    }

    /**
     * Set a thought as the active thought for students/parents
     */
    public function activateThought($id)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted.');
        }

        HomeroomThought::where('is_active', true)->update(['is_active' => false]);
        HomeroomThought::where('id', $id)->update(['is_active' => true]);

        return back()->with('flash_success', 'Daily thought broadcast status updated! The selected thought is now actively displayed on Student and Parent portals.');
    }

    /**
     * Delete a thought from the archive
     */
    public function deleteThought($id)
    {
        if (!Qs::teacherIsClassTeacher()) {
            return redirect()->route('teacher.classes')->with('flash_error', 'Access Restricted.');
        }

        HomeroomThought::where('id', $id)->delete();

        if (!HomeroomThought::where('is_active', true)->exists()) {
            $first = HomeroomThought::latest()->first();
            if ($first) {
                $first->update(['is_active' => true]);
            }
        }

        return back()->with('flash_success', 'Thought removed from archive.');
    }

    /**
     * Toggle View Mode (Class Teacher vs Subject Teacher Only)
     * For comprehensive testing and demonstration of permissions
     */
    public function toggleRoleView(Request $request)
    {
        $role = $request->query('role', 'class_teacher');
        if ($role === 'subject_teacher') {
            session(['teacher_is_class_teacher' => false]);
            return back()->with('flash_success', 'View switched to "Subject Teacher Only" mode. Class Teacher tabs, buttons, and bulk marksheet options are now strictly hidden.');
        } else {
            session(['teacher_is_class_teacher' => true]);
            return back()->with('flash_success', 'View switched to "Class Teacher (Grade 5-B)" mode. Class Teacher Desk, Bulk Marksheets, and Daily Class Thoughts are visible.');
        }
    }

    /**
     * Submit Faculty Leave Request directly to the Principal's Approvals Queue
     */
    public function submitStaffLeaveRequest(Request $request)
    {
        $this->validate($request, [
            'leave_type' => 'required|in:medical,casual,maternity,study,emergency,academic_conference',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'substitute_teacher_id' => 'nullable',
        ]);

        $user = Auth::user();
        $subName = null;
        if ($request->filled('substitute_teacher_id')) {
            $sub = User::find($request->substitute_teacher_id);
            if ($sub) $subName = $sub->name;
        }

        \App\Models\StaffLeaveRequest::create([
            'school_id' => $user->school_id ?? 1,
            'teacher_id' => $user->id,
            'teacher_name' => $user->name,
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reason' => $request->reason,
            'substitute_teacher_id' => $request->substitute_teacher_id ?: null,
            'substitute_teacher_name' => $subName,
            'status' => 'pending',
        ]);

        return back()->with('flash_success', 'Leave request submitted! It has been routed to the Principal’s Approvals Queue for authorization.');
    }
}
