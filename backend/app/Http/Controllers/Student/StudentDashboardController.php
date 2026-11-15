<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TimeTableRecord;
use App\Models\Notice;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceExcuse;
use App\Services\AcademicCollaborationService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected $cachedStudentRecord = null;

    /**
     * Get the active student record with relationships.
     */
    protected function getStudentRecord()
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($this->cachedStudentRecord !== null && $this->cachedStudentRecord->user_id === $user->id) {
            return $this->cachedStudentRecord;
        }

        return $this->cachedStudentRecord = StudentRecord::where('user_id', $user->id)
            ->with(['my_class', 'section', 'dorm', 'user'])
            ->first();
    }

    /**
     * Helper to get structured assignments with active submission state.
     */
    protected function getAssignments()
    {
        AcademicCollaborationService::ensureBaselineAssignments();

        $user = Auth::user();
        $submitted = session('student_assignment_submissions', []);
        $list = [];

        try {
            AcademicCollaborationService::ensureBaselineAssignments();
            $dbAssignments = Assignment::orderBy('id', 'desc')->get();
            $mySubmissions = AssignmentSubmission::where('student_id', $user ? $user->id : 1)->get()->keyBy('assignment_id');

            foreach ($dbAssignments as $da) {
                $sub = $mySubmissions->get($da->id);
                $isDone = $sub !== null || isset($submitted[$da->id]);
                
                $submissionData = null;
                if ($sub) {
                    $submissionData = [
                        'submitted_at' => $sub->submitted_at ? \Carbon\Carbon::parse($sub->submitted_at)->format('M d, Y \a\t g:i A') : ($sub->created_at ? $sub->created_at->format('M d, Y \a\t g:i A') : 'Recently'),
                        'notes' => $sub->notes ?: 'Direct submission by student',
                        'grade' => $sub->grade ?: ($sub->score !== null ? ($sub->score . '/100') : 'Under Evaluation'),
                        'teacher_feedback' => $sub->feedback ?: 'Awaiting teacher evaluation & comments',
                        'file_name' => $sub->file_path ?: 'Submission.pdf',
                        'status' => $sub->status === 'graded' ? 'Graded' : 'Submitted • Awaiting Teacher Grading',
                    ];
                } elseif (isset($submitted[$da->id])) {
                    $submissionData = $submitted[$da->id];
                }

                $list[$da->id] = [
                    'id' => $da->id,
                    'title' => $da->title,
                    'subject' => $da->subject_name ?: 'General Science',
                    'due' => $da->due_date ? \Carbon\Carbon::parse($da->due_date)->format('M d, Y') : 'Upcoming',
                    'priority' => $da->category === 'Lab Report' ? 'High Priority' : 'Important',
                    'done' => $isDone,
                    'desc' => $da->instructions ?: 'Please complete all questions thoroughly according to standard rubric.',
                    'rubric' => 'Content Accuracy, Technical Clarity, and Timely Submission.',
                    'submission' => $submissionData,
                ];
            }
        } catch (\Exception $e) {
            // DB fallback below
        }

        if (empty($list)) {
            $list = [
                1 => [
                    'id' => 1,
                    'title' => 'Science Project: Space Exploration',
                    'subject' => 'General Science',
                    'due' => 'Tomorrow, 11:59 PM',
                    'priority' => 'High Priority',
                    'done' => isset($submitted[1]),
                    'desc' => 'Prepare a 3-slide summary of Mars exploration missions and atmospheric composition.',
                    'rubric' => 'Content Accuracy (40%), Visual Clarity (30%), Critical Analysis (30%)',
                    'submission' => $submitted[1] ?? null,
                ],
                2 => [
                    'id' => 2,
                    'title' => 'Math Quiz 5 Prep & Problem Set',
                    'subject' => 'Mathematics',
                    'due' => 'Friday, 3:00 PM',
                    'priority' => 'Important',
                    'done' => isset($submitted[2]),
                    'desc' => 'Practice algebraic factorization exercises 4A through 4D on page 84.',
                    'rubric' => 'Step-by-step working required for all 12 problems.',
                    'submission' => $submitted[2] ?? null,
                ],
                3 => [
                    'id' => 3,
                    'title' => 'English Reading: Chapter 8 Literary Analysis',
                    'subject' => 'English Language',
                    'due' => 'Oct 20, 2026',
                    'priority' => 'Evaluated',
                    'done' => true,
                    'desc' => 'Read Chapter 8 of To Kill a Mockingbird and answer questions 1-5 regarding narrative tone.',
                    'rubric' => 'Vocabulary usage, textual citations, structured conclusion.',
                    'submission' => $submitted[3] ?? [
                        'submitted_at' => 'Oct 19, 2026 at 4:15 PM',
                        'notes' => 'Completed all questions with textual citations from pages 92-108.',
                        'grade' => 'A (94/100)',
                        'teacher_feedback' => 'Exceptional literary analysis and thoughtful citations. Well done!',
                        'file_name' => 'English_Ch8_Analysis_Rohan.pdf',
                        'status' => 'Graded',
                    ],
                ],
                4 => [
                    'id' => 4,
                    'title' => 'History Essay: Industrial Revolution',
                    'subject' => 'Social Studies',
                    'due' => 'Next Monday, 9:00 AM',
                    'priority' => 'Normal',
                    'done' => isset($submitted[4]),
                    'desc' => '500-word essay on steam power developments and economic shifts in the 18th century.',
                    'rubric' => 'Historical accuracy, chronological structure, bibliography.',
                    'submission' => $submitted[4] ?? null,
                ],
            ];
        }

        // Merge any newly created assignments from the Teacher Panel
        $teacherAssignments = session('teacher_created_assignments', []);
        foreach ($teacherAssignments as $taId => $ta) {
            if (!isset($list[$taId])) {
                $list[$taId] = [
                    'id' => $taId,
                    'title' => $ta['title'],
                    'subject' => $ta['subject'],
                    'due' => $ta['due'],
                    'priority' => $ta['priority'] ?? 'Important',
                    'done' => isset($submitted[$taId]),
                    'desc' => $ta['desc'] ?? '',
                    'rubric' => $ta['rubric'] ?? 'Complete all questions thoroughly and review references.',
                    'submission' => $submitted[$taId] ?? null,
                ];
            }
        }

        return $list;
    }

    /**
     * Display the Student Portal Dashboard matching the official Lumora design.
     */
    public function index()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        // Subjects & teachers
        $subjects = collect();
        $recentMarks = collect();
        $timetableRecords = collect();
        $classTeacher = 'Teacher Chike';

        if ($studentRecord) {
            $subjects = Subject::where('my_class_id', $studentRecord->my_class_id)
                ->with('teacher')
                ->get();

            $recentMarks = Mark::where('student_id', $user->id)
                ->with(['subject', 'exam'])
                ->latest()
                ->take(5)
                ->get();

            $timetableRecords = TimeTableRecord::where('my_class_id', $studentRecord->my_class_id)
                ->where('section_id', $studentRecord->section_id)
                ->with('time_table')
                ->get();

            $teacherUser = User::where('user_type', 'teacher')
                ->where('school_id', $school->id ?? 1)
                ->first();
            if ($teacherUser) {
                $classTeacher = $teacherUser->name;
            }
        }

        // Active Notices / School News
        $notices = Notice::where('is_active', true)
            ->whereIn('audience', ['all', 'students'])
            ->latest()
            ->take(4)
            ->get();

        // Academic subject progress
        $progressSubjects = [
            ['name' => 'Mathematics', 'percentage' => 94, 'grade' => 'A+', 'color' => '#10B981'],
            ['name' => 'General Science', 'percentage' => 86, 'grade' => 'A', 'color' => '#06B6D4'],
            ['name' => 'English Language', 'percentage' => 82, 'grade' => 'B+', 'color' => '#F59E0B'],
            ['name' => 'Social Studies', 'percentage' => 88, 'grade' => 'A', 'color' => '#8B5CF6'],
        ];

        // Today's schedule items
        $todaySchedule = [
            ['time' => '8:30 AM', 'subject' => 'Mathematics', 'status' => 'Completed', 'badge' => 'completed', 'room' => 'Room 204 • Teacher Chike'],
            ['time' => '10:00 AM', 'subject' => 'General Science', 'status' => 'Ongoing', 'badge' => 'ongoing', 'room' => 'Lab B • Dr. Vance'],
            ['time' => '1:00 PM', 'subject' => 'Social Studies', 'status' => 'Upcoming', 'badge' => 'upcoming', 'room' => 'Room 105 • Mr. Henderson'],
            ['time' => '2:30 PM', 'subject' => 'Library & Reading', 'status' => 'Upcoming', 'badge' => 'upcoming', 'room' => 'Building C • Librarian Fox'],
        ];

        // Active assignments from helper
        $assignments = array_values($this->getAssignments());

        // Cross-wiring: Disciplinary infractions and official conduct notices from Principal
        $disciplinaryRecords = \App\Models\StudentDisciplinaryRecord::where('student_id', $studentRecord ? $studentRecord->id : 0)
            ->latest()
            ->get();

        // Cross-wiring: Principal Golden Honor Roll / Distinction
        $studentHonor = \App\Models\PrincipalHonor::where('student_id', $user->id)
            ->orWhere('student_id', $studentRecord ? $studentRecord->id : 0)
            ->latest()
            ->first();

        // Cross-wiring: Official Transfer or Character Certificate issued by Principal
        $issuedCertificate = \App\Models\StudentTransferCertificate::where(function($q) use ($studentRecord, $user) {
            if ($studentRecord) {
                $q->where('student_id', $studentRecord->id);
            }
            if ($user) {
                $q->orWhere('student_id', $user->id);
            }
        })->latest()->first();

        return view('pages.student.dashboard', compact(
            'user',
            'school',
            'studentRecord',
            'subjects',
            'recentMarks',
            'timetableRecords',
            'notices',
            'classTeacher',
            'progressSubjects',
            'todaySchedule',
            'assignments',
            'disciplinaryRecords',
            'studentHonor',
            'issuedCertificate'
        ));
    }

    /**
     * Official Reports & Records Tab for Student Portal
     */
    public function reports()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $studentId = $studentRecord ? $studentRecord->id : 0;

        \App\Services\PrincipalCollaborationService::ensureBaselinePrincipalData();

        $principalDirectives = \App\Helpers\Qs::getPrincipalActiveDirectives('students');

        $studentHonors = \App\Models\PrincipalHonor::where('student_id', $user->id)
            ->orWhere('student_id', $studentId)
            ->latest()
            ->get();
        if ($studentHonors->isEmpty()) {
            $studentHonors = \App\Models\PrincipalHonor::latest()->take(3)->get();
        }

        $studentDisciplinaryRecords = \App\Models\StudentDisciplinaryRecord::where('student_id', $studentId)
            ->orWhere('student_id', $user->id)
            ->latest()
            ->get();
        if ($studentDisciplinaryRecords->isEmpty()) {
            $studentDisciplinaryRecords = \App\Models\StudentDisciplinaryRecord::latest()->take(3)->get();
        }

        $studentCertificates = \App\Models\StudentTransferCertificate::where('student_id', $studentId)
            ->orWhere('student_id', $user->id)
            ->latest()
            ->get();
        if ($studentCertificates->isEmpty()) {
            $studentCertificates = \App\Models\StudentTransferCertificate::latest()->take(3)->get();
        }

        return view('pages.student.reports', compact(
            'user',
            'school',
            'studentRecord',
            'principalDirectives',
            'studentHonors',
            'studentCertificates',
            'studentDisciplinaryRecords'
        ));
    }

    /**
     * My Classes & Curriculum view
     */
    public function classes()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $subjects = collect();
        if ($studentRecord) {
            $subjects = Subject::where('my_class_id', $studentRecord->my_class_id)
                ->with('teacher')
                ->get();
        }

        return view('pages.student.classes', compact('user', 'school', 'studentRecord', 'subjects'));
    }

    /**
     * Assignments & Homework view
     */
    public function assignments()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $assignments = array_values($this->getAssignments());

        return view('pages.student.assignments', compact('user', 'school', 'studentRecord', 'assignments'));
    }

    /**
     * Submit assignment with notes and optional attachment
     */
    public function submitAssignment(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
            'file' => 'nullable|file|mimes:pdf,docx,doc,jpg,png,zip|max:10240',
        ]);

        $user = Auth::user();
        $studentId = $user ? $user->id : 1;
        $schoolId = $user ? ($user->school_id ?? 1) : 1;

        $fileName = 'Student_Submission_' . now()->format('Ymd_His') . '.pdf';
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $fileName = 'submission_' . $studentId . '_' . $id . '_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;
            $file->storeAs('public/student_submissions', $fileName);
        }

        try {
            AssignmentSubmission::updateOrCreate(
                [
                    'assignment_id' => $id,
                    'student_id' => $studentId,
                ],
                [
                    'school_id' => $schoolId,
                    'notes' => $request->input('notes', 'Direct submission by student'),
                    'file_path' => $fileName,
                    'submitted_at' => now(),
                    'status' => 'submitted',
                ]
            );
        } catch (\Exception $e) {
            // DB fallback
        }

        return back()->with('flash_success', 'Assignment #' . $id . ' submitted successfully! Your submission timestamp and work have been logged directly into the institutional gradebook.');
    }

    /**
     * Grades & Academic Standing view
     */
    public function grades()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $marks = collect();
        if ($studentRecord) {
            $marks = Mark::where('student_id', $user->id)
                ->with(['subject', 'exam'])
                ->latest()
                ->get();
        }

        $progressSubjects = [
            ['name' => 'Mathematics', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'score' => '94/100', 'percentage' => 94, 'grade' => 'A+', 'gpa' => '4.00', 'color' => '#10B981', 'remarks' => 'Exceptional algebra and problem-solving skills.', 'instructor' => 'Teacher Chike'],
            ['name' => 'General Science', 'ca1' => 17, 'ca2' => 18, 'exam' => 51, 'score' => '86/100', 'percentage' => 86, 'grade' => 'A', 'gpa' => '3.80', 'color' => '#06B6D4', 'remarks' => 'High engagement in lab experiments and hypothesis testing.', 'instructor' => 'Dr. Vance'],
            ['name' => 'English Language', 'ca1' => 16, 'ca2' => 17, 'exam' => 49, 'score' => '82/100', 'percentage' => 82, 'grade' => 'B+', 'gpa' => '3.50', 'color' => '#F59E0B', 'remarks' => 'Strong literary comprehension and creative essay structure.', 'instructor' => 'Mrs. Davis'],
            ['name' => 'Social Studies', 'ca1' => 18, 'ca2' => 17, 'exam' => 53, 'score' => '88/100', 'percentage' => 88, 'grade' => 'A', 'gpa' => '3.85', 'color' => '#8B5CF6', 'remarks' => 'Active classroom debates and well-researched history projects.', 'instructor' => 'Mr. Henderson'],
        ];

        $studentName = $user ? $user->name : 'Student';
        $isLillian = str_contains(strtolower($studentName), 'lillian');

        if ($isLillian) {
            // Lillian Crooks (Nursery 2 Silver)
            $term1_subjects = collect([
                ['name' => 'Numeracy & Mathematical Foundations', 'code' => 'NUM-002', 'teacher' => 'Mrs. Abigail Vance', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Exceptional pattern recognition and mental math.'],
                ['name' => 'Phonics, Reading & Early Literacy', 'code' => 'LIT-002', 'teacher' => 'Ms. Claire Stanfield', 'ca1' => 19, 'ca2' => 18, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Fluent phonetic decoding and expressive storytelling.'],
                ['name' => 'Environmental Discovery & Science', 'code' => 'SCI-002', 'teacher' => 'Mrs. Davis Okon', 'ca1' => 19, 'ca2' => 19, 'exam' => 57, 'total' => 95, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'High curiosity in sensory biology and nature studies.'],
                ['name' => 'Creative Expression & Fine Arts', 'code' => 'ART-002', 'teacher' => 'Mr. Julian Thorne', 'ca1' => 18, 'ca2' => 19, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Wonderful sense of color, texture, and illustration.'],
                ['name' => 'Music, Rhythm & Choral Rhymes', 'code' => 'MUS-002', 'teacher' => 'Mrs. Rebecca Song', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Outstanding pitch accuracy and joyful participation.'],
                ['name' => 'Gross & Fine Motor Development', 'code' => 'PHE-002', 'teacher' => 'Coach Marcus Miller', 'ca1' => 19, 'ca2' => 18, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'High balance, agility, and teamwork during play.'],
                ['name' => 'Social Habits & Personal Civics', 'code' => 'SOC-002', 'teacher' => 'Mr. Gallagher Thorne', 'ca1' => 18, 'ca2' => 18, 'exam' => 52, 'total' => 88, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Courteous, empathetic, and shares readily with peers.'],
                ['name' => 'French for Beginners', 'code' => 'FRN-002', 'teacher' => 'Mme. Celine Dupont', 'ca1' => 17, 'ca2' => 18, 'exam' => 50, 'total' => 85, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Gaining rapid fluency in greeting dialogues.'],
            ]);

            $term2_subjects = collect([
                ['name' => 'Numeracy & Mathematical Foundations', 'code' => 'NUM-002', 'teacher' => 'Mrs. Abigail Vance', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Flawless mental arithmetic and geometric sorting.'],
                ['name' => 'Phonics, Reading & Early Literacy', 'code' => 'LIT-002', 'teacher' => 'Ms. Claire Stanfield', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Reads short sentences independently with good expression.'],
                ['name' => 'Environmental Discovery & Science', 'code' => 'SCI-002', 'teacher' => 'Mrs. Davis Okon', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Superb understanding of weather, plants, and habitats.'],
                ['name' => 'Creative Expression & Fine Arts', 'code' => 'ART-002', 'teacher' => 'Mr. Julian Thorne', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Excellent pencil grip and inventive papier-mâché design.'],
                ['name' => 'Music, Rhythm & Choral Rhymes', 'code' => 'MUS-002', 'teacher' => 'Mrs. Rebecca Song', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Led the Spring Concert chorus with great poise.'],
                ['name' => 'Gross & Fine Motor Development', 'code' => 'PHE-002', 'teacher' => 'Coach Marcus Miller', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Strong stamina, jumping balance, and spatial awareness.'],
                ['name' => 'Social Habits & Personal Civics', 'code' => 'SOC-002', 'teacher' => 'Mr. Gallagher Thorne', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Exemplary classroom discipline and leadership.'],
                ['name' => 'French for Beginners', 'code' => 'FRN-002', 'teacher' => 'Mme. Celine Dupont', 'ca1' => 18, 'ca2' => 19, 'exam' => 52, 'total' => 89, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Pronounces French alphabet and colors accurately.'],
            ]);

            $term3_subjects = collect([
                ['name' => 'Numeracy & Mathematical Foundations', 'code' => 'NUM-002', 'teacher' => 'Mrs. Abigail Vance', 'ca1' => 20, 'ca2' => 20, 'exam' => 60, 'total' => 100, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Perfect score. Outstanding early mathematical intuition.'],
                ['name' => 'Phonics, Reading & Early Literacy', 'code' => 'LIT-002', 'teacher' => 'Ms. Claire Stanfield', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Exceptional vocabulary and expressive reading mastery.'],
                ['name' => 'Environmental Discovery & Science', 'code' => 'SCI-002', 'teacher' => 'Mrs. Davis Okon', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Top performing science experiment investigator.'],
                ['name' => 'Creative Expression & Fine Arts', 'code' => 'ART-002', 'teacher' => 'Mr. Julian Thorne', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Awarded Best Early Years Artist distinction.'],
                ['name' => 'Music, Rhythm & Choral Rhymes', 'code' => 'MUS-002', 'teacher' => 'Mrs. Rebecca Song', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Remarkable vocal confidence and rhythmic memory.'],
                ['name' => 'Gross & Fine Motor Development', 'code' => 'PHE-002', 'teacher' => 'Coach Marcus Miller', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Superb athletic coordination, agility, and fair play.'],
                ['name' => 'Social Habits & Personal Civics', 'code' => 'SOC-002', 'teacher' => 'Mr. Gallagher Thorne', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Kindhearted role model who always assists younger classmates.'],
                ['name' => 'French for Beginners', 'code' => 'FRN-002', 'teacher' => 'Mme. Celine Dupont', 'ca1' => 19, 'ca2' => 19, 'exam' => 54, 'total' => 92, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Excellent conversational greetings and song recitations.'],
            ]);

            $term1_summary = [
                'term' => 'First Term 2026-2027',
                'term_label' => 'Term 1 (Autumn)',
                'gpa' => '4.00 / 4.0',
                'overall_grade' => 'A+',
                'class_rank' => '1st of 24',
                'attendance_rate' => '96%',
                'days_present' => '62 / 65 Days',
                'teacher_comment' => 'Lillian has made a radiant start to the academic year. Her attentiveness and enthusiasm are truly delightful.',
                'principal_comment' => 'Commended for outstanding academic leadership in the Early Years division.',
            ];

            $term2_summary = [
                'term' => 'Second Term 2026-2027',
                'term_label' => 'Term 2 (Spring)',
                'gpa' => '4.00 / 4.0',
                'overall_grade' => 'A+',
                'class_rank' => '1st of 24',
                'attendance_rate' => '98%',
                'days_present' => '64 / 65 Days',
                'teacher_comment' => 'Lillian demonstrates peerless diligence in reading and mathematics. Always eager to assist her classmates.',
                'principal_comment' => 'Maintains an unblemished academic standard. Exceptional scholar.',
            ];

            $term3_summary = [
                'term' => 'Third Term 2026-2027',
                'term_label' => 'Term 3 (Summer - Final)',
                'gpa' => '4.00 / 4.0',
                'overall_grade' => 'A+',
                'class_rank' => '1st of 24',
                'attendance_rate' => '99%',
                'days_present' => '64 / 65 Days',
                'teacher_comment' => 'A magnificent final term! Lillian has fully mastered all Nursery 2 competencies and is primed for Primary 1.',
                'principal_comment' => 'Highest Aggregate Award winner. Officially cleared for promotion to Primary 1 with Gold Academic Honors.',
            ];

            $annual_summary = [
                'session' => '2026-2027',
                'overall_grade' => 'A+',
                'gpa' => '4.00 / 4.0',
                'overall_average' => '95.4%',
                'class_rank' => '1st of 24',
                'attendance_rate' => '97.7%',
                'total_attendance' => '190 / 195 Days',
                'promotion_status' => 'Promoted to Primary 1 with Highest Gold Distinction',
                'annual_teacher_comment' => 'Lillian is an extraordinarily gifted, polite, and motivated pupil. She has maintained the top ranking across all terms with grace and warmth.',
                'annual_principal_comment' => 'Awarded the Lumora Early Years Valedictory Ribbon for Academic Excellence and Character.',
            ];
        } else {
            // Student Rohan (Nursery 1 Gold) and default
            $term1_subjects = collect([
                ['name' => 'Mathematics', 'code' => 'MTH-101', 'teacher' => 'Mr. Harrison', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Outstanding logical problem solving.'],
                ['name' => 'English Language & Literature', 'code' => 'ENG-101', 'teacher' => 'Ms. Claire', 'ca1' => 18, 'ca2' => 17, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Strong creative composition and reading.'],
                ['name' => 'Basic Science & Technology', 'code' => 'SCI-101', 'teacher' => 'Mrs. Davis', 'ca1' => 18, 'ca2' => 18, 'exam' => 55, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Active laboratory participation.'],
                ['name' => 'Social Studies & Civics', 'code' => 'SOC-101', 'teacher' => 'Mr. Gallagher', 'ca1' => 16, 'ca2' => 18, 'exam' => 50, 'total' => 84, 'grade' => 'B+', 'gpa' => 3.5, 'remark' => 'Good understanding of community concepts.'],
                ['name' => 'Computer Studies & Coding', 'code' => 'ICT-101', 'teacher' => 'Mrs. Vance', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Exceptional computational aptitude.'],
                ['name' => 'French / Modern Languages', 'code' => 'FRN-101', 'teacher' => 'Mme. Dupont', 'ca1' => 15, 'ca2' => 17, 'exam' => 48, 'total' => 80, 'grade' => 'B+', 'gpa' => 3.5, 'remark' => 'Good vocabulary retention and speaking.'],
                ['name' => 'Visual Arts & Craft', 'code' => 'ART-101', 'teacher' => 'Mr. Thorne', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Very imaginative color application.'],
                ['name' => 'Physical & Health Education', 'code' => 'PHE-101', 'teacher' => 'Coach Miller', 'ca1' => 19, 'ca2' => 19, 'exam' => 53, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'High sportsmanship and fitness.'],
            ]);

            $term2_subjects = collect([
                ['name' => 'Mathematics', 'code' => 'MTH-101', 'teacher' => 'Mr. Harrison', 'ca1' => 19, 'ca2' => 20, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Rapid mental arithmetic and geometric shape sorting.'],
                ['name' => 'English Language & Literature', 'code' => 'ENG-101', 'teacher' => 'Ms. Claire', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Great leap in phonetic blends and sentence formation.'],
                ['name' => 'Basic Science & Technology', 'code' => 'SCI-101', 'teacher' => 'Mrs. Davis', 'ca1' => 19, 'ca2' => 19, 'exam' => 55, 'total' => 93, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Inquisitive mind, understands basic plant and animal life.'],
                ['name' => 'Social Studies & Civics', 'code' => 'SOC-101', 'teacher' => 'Mr. Gallagher', 'ca1' => 17, 'ca2' => 18, 'exam' => 53, 'total' => 88, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Excellent classroom etiquette and peer collaboration.'],
                ['name' => 'Computer Studies & Coding', 'code' => 'ICT-101', 'teacher' => 'Mrs. Vance', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Superb interactive logic and touch typing accuracy.'],
                ['name' => 'French / Modern Languages', 'code' => 'FRN-101', 'teacher' => 'Mme. Dupont', 'ca1' => 17, 'ca2' => 17, 'exam' => 51, 'total' => 85, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Confident spoken dialogues and French nursery rhyme recitation.'],
                ['name' => 'Visual Arts & Craft', 'code' => 'ART-101', 'teacher' => 'Mr. Thorne', 'ca1' => 19, 'ca2' => 19, 'exam' => 55, 'total' => 93, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Creative perspective and fine painting craftsmanship.'],
                ['name' => 'Physical & Health Education', 'code' => 'PHE-101', 'teacher' => 'Coach Miller', 'ca1' => 20, 'ca2' => 19, 'exam' => 55, 'total' => 94, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Outstanding stamina and cheerful athletic attitude.'],
            ]);

            $term3_subjects = collect([
                ['name' => 'Mathematics', 'code' => 'MTH-101', 'teacher' => 'Mr. Harrison', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Mastery level performance in elementary numerical logic.'],
                ['name' => 'English Language & Literature', 'code' => 'ENG-101', 'teacher' => 'Ms. Claire', 'ca1' => 19, 'ca2' => 19, 'exam' => 57, 'total' => 95, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Fluent reading aloud, rich vocabulary, and neat penmanship.'],
                ['name' => 'Basic Science & Technology', 'code' => 'SCI-101', 'teacher' => 'Mrs. Davis', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Exceptional demonstration of sensory science projects.'],
                ['name' => 'Social Studies & Civics', 'code' => 'SOC-101', 'teacher' => 'Mr. Gallagher', 'ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Demonstrated mature leadership and active civic kindness.'],
                ['name' => 'Computer Studies & Coding', 'code' => 'ICT-101', 'teacher' => 'Mrs. Vance', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Outstanding project on algorithmic pattern matching.'],
                ['name' => 'French / Modern Languages', 'code' => 'FRN-101', 'teacher' => 'Mme. Dupont', 'ca1' => 18, 'ca2' => 19, 'exam' => 53, 'total' => 90, 'grade' => 'A', 'gpa' => 4.0, 'remark' => 'Enthusiastic and accurate pronunciation of French phrases.'],
                ['name' => 'Visual Arts & Craft', 'code' => 'ART-101', 'teacher' => 'Mr. Thorne', 'ca1' => 20, 'ca2' => 19, 'exam' => 56, 'total' => 95, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Selected for Annual Art Exhibition showcase.'],
                ['name' => 'Physical & Health Education', 'code' => 'PHE-101', 'teacher' => 'Coach Miller', 'ca1' => 20, 'ca2' => 20, 'exam' => 56, 'total' => 96, 'grade' => 'A+', 'gpa' => 4.0, 'remark' => 'Exemplary speed, sports ethics, and coordination.'],
            ]);

            $term1_summary = [
                'term' => 'First Term 2026-2027',
                'term_label' => 'Term 1 (Autumn)',
                'gpa' => '3.88 / 4.0',
                'overall_grade' => 'A',
                'class_rank' => '2nd of 28',
                'attendance_rate' => '94%',
                'days_present' => '61 / 65 Days',
                'teacher_comment' => 'A polite, diligent student who consistently contributes positively in class activities.',
                'principal_comment' => 'Very impressive performance in foundational academics and behavioral conduct.',
            ];

            $term2_summary = [
                'term' => 'Second Term 2026-2027',
                'term_label' => 'Term 2 (Spring)',
                'gpa' => '3.94 / 4.0',
                'overall_grade' => 'A+',
                'class_rank' => '2nd of 28',
                'attendance_rate' => '96%',
                'days_present' => '62 / 65 Days',
                'teacher_comment' => 'Tremendous academic progression in mathematics and science. High enthusiasm in group projects.',
                'principal_comment' => 'Commended for steady academic ascent and exemplary classroom deportment.',
            ];

            $term3_summary = [
                'term' => 'Third Term 2026-2027',
                'term_label' => 'Term 3 (Summer - Final)',
                'gpa' => '3.98 / 4.0',
                'overall_grade' => 'A+',
                'class_rank' => '1st of 28',
                'attendance_rate' => '98%',
                'days_present' => '64 / 65 Days',
                'teacher_comment' => 'A stellar end-of-year performance. Student Rohan has attained top honors across all subjects.',
                'principal_comment' => 'Cleared for promotion to Nursery 2 Gold with Academic Distinction.',
            ];

            $annual_summary = [
                'session' => '2026-2027',
                'overall_grade' => 'A+',
                'gpa' => '3.93 / 4.0',
                'overall_average' => '92.9%',
                'class_rank' => '1st of 28',
                'attendance_rate' => '96.0%',
                'total_attendance' => '187 / 195 Days',
                'promotion_status' => 'Promoted to Nursery 2 Gold with Academic Distinction',
                'annual_teacher_comment' => 'Student Rohan has demonstrated remarkable growth, intellectual acuity, and admirable perseverance across the entire school year.',
                'annual_principal_comment' => 'A true pride of Lumora Academy. Awarded Principal’s Golden Distinction for Scholastic Excellence.',
            ];
        }

        // Compute Annual Subject Ledger by combining all 3 terms
        $annual_subjects = $term1_subjects->map(function($sub, $idx) use ($term2_subjects, $term3_subjects) {
            $t1_total = $sub['total'];
            $t2_total = $term2_subjects[$idx]['total'] ?? $t1_total;
            $t3_total = $term3_subjects[$idx]['total'] ?? $t2_total;
            $annual_total = $t1_total + $t2_total + $t3_total;
            $annual_avg = round($annual_total / 3, 1);

            $grade = 'A+';
            $gpa = 4.0;
            if ($annual_avg < 60) { $grade = 'C'; $gpa = 2.0; }
            elseif ($annual_avg < 70) { $grade = 'B'; $gpa = 3.0; }
            elseif ($annual_avg < 80) { $grade = 'B+'; $gpa = 3.5; }
            elseif ($annual_avg < 90) { $grade = 'A'; $gpa = 4.0; }

            return [
                'name' => $sub['name'],
                'code' => $sub['code'],
                'teacher' => $sub['teacher'],
                't1' => $t1_total,
                't2' => $t2_total,
                't3' => $t3_total,
                'annual_total' => $annual_total,
                'annual_avg' => $annual_avg,
                'grade' => $grade,
                'gpa' => $gpa,
                'annual_remark' => 'Consistent high honors and commendable mastery throughout the session.',
            ];
        });

        // Group terms dictionary for easy tab/carousel rendering
        $terms = [
            '1' => ['label' => 'First Term', 'badge' => 'Term 1', 'subjects' => $term1_subjects, 'summary' => $term1_summary],
            '2' => ['label' => 'Second Term', 'badge' => 'Term 2', 'subjects' => $term2_subjects, 'summary' => $term2_summary],
            '3' => ['label' => 'Third Term (Final)', 'badge' => 'Term 3', 'subjects' => $term3_subjects, 'summary' => $term3_summary],
        ];

        $subjects = $term1_subjects;
        $summary = $term1_summary;

        // Cross-wiring: Master Result Publication Gate by Principal
        $session = \App\Helpers\Qs::getCurrentSession();
        $normalizedSession = str_replace('-', '/', $session);
        $dashSession = str_replace('/', '-', $session);
        $termResultRelease = \App\Models\TermResultRelease::where(function($q) use ($session, $normalizedSession, $dashSession) {
            $q->where('session', $session)
              ->orWhere('session', $normalizedSession)
              ->orWhere('session', $dashSession);
        })->latest()->first();

        if (!$termResultRelease) {
            $termResultRelease = \App\Models\TermResultRelease::withoutGlobalScopes()
                ->where(function($q) use ($session, $normalizedSession, $dashSession) {
                    $q->where('session', $session)
                      ->orWhere('session', $normalizedSession)
                      ->orWhere('session', $dashSession);
                })->latest()->first()
                ?: \App\Models\TermResultRelease::withoutGlobalScopes()->latest()->first();
        }
        $isResultReleased = $termResultRelease ? (bool)$termResultRelease->is_released : true;

        // Cross-wiring: Principal Golden Honor Roll / Distinction
        $studentHonor = \App\Models\PrincipalHonor::where('student_id', $user->id)
            ->orWhere('student_id', $studentRecord ? $studentRecord->id : 0)
            ->latest()
            ->first();

        return view('pages.student.grades', compact(
            'user', 'school', 'studentRecord', 'marks', 'progressSubjects',
            'isResultReleased', 'termResultRelease', 'studentHonor',
            'annual_summary', 'annual_subjects', 'terms', 'subjects', 'summary'
        ));
    }

    /**
     * Dedicated Printable Marksheet View for Student Portal
     */
    public function marksheetPrint(Request $request)
    {
        $d = $this->compileMarksheetDocumentData($request);
        $d['pdfDownloadUrl'] = route('student.grades.pdf', ['term' => $request->query('term', 'annual')]);
        return view('pages.common.official_marksheet_document', $d);
    }

    /**
     * Dedicated Binary PDF Download for Student Marksheet
     */
    public function marksheetPdf(Request $request)
    {
        $d = $this->compileMarksheetDocumentData($request);
        $d['pdfDownloadUrl'] = route('student.grades.pdf', ['term' => $request->query('term', 'annual')]);
        $pdf = \PDF::loadView('pages.common.official_marksheet_document', $d)->setPaper('a4', 'portrait');
        $cleanName = preg_replace('/[^A-Za-z0-9_]/', '_', $d['studentName']);
        $cleanTerm = preg_replace('/[^A-Za-z0-9_]/', '_', $d['termTitle']);
        return $pdf->download("Official_Marksheet_{$cleanName}_{$cleanTerm}.pdf");
    }

    protected function compileMarksheetDocumentData(Request $request)
    {
        $user = Auth::user();
        $studentRecord = $this->getStudentRecord();
        $studentName = $user ? $user->name : 'Student';
        $admNo = $studentRecord ? ($studentRecord->adm_no ?? 'LUM-REG-001') : 'LUM-REG-001';
        $className = ($studentRecord && $studentRecord->my_class) ? ($studentRecord->my_class->name . ($studentRecord->section ? ' - ' . $studentRecord->section->name : '')) : 'Nursery 1 Gold';

        $term = $request->query('term', 'annual');
        $isLillian = str_contains(strtolower($studentName), 'lillian');

        if ($isLillian) {
            $termSubjects = [
                '1' => collect([
                    ['name' => 'Numeracy & Mathematical Foundations', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'remark' => 'Exceptional pattern recognition.'],
                    ['name' => 'Phonics, Reading & Early Literacy', 'ca1' => 19, 'ca2' => 18, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'remark' => 'Fluent phonetic decoding.'],
                    ['name' => 'Environmental Discovery & Science', 'ca1' => 19, 'ca2' => 19, 'exam' => 57, 'total' => 95, 'grade' => 'A+', 'remark' => 'High curiosity in sensory biology.'],
                    ['name' => 'Creative Expression & Fine Arts', 'ca1' => 18, 'ca2' => 19, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'remark' => 'Wonderful sense of color.'],
                    ['name' => 'Music, Rhythm & Choral Rhymes', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'remark' => 'Outstanding pitch accuracy.'],
                    ['name' => 'Gross & Fine Motor Development', 'ca1' => 19, 'ca2' => 18, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'remark' => 'High balance and agility.'],
                    ['name' => 'Social Habits & Personal Civics', 'ca1' => 18, 'ca2' => 18, 'exam' => 52, 'total' => 88, 'grade' => 'A', 'remark' => 'Courteous and empathetic.'],
                    ['name' => 'French for Beginners', 'ca1' => 17, 'ca2' => 18, 'exam' => 50, 'total' => 85, 'grade' => 'A', 'remark' => 'Gaining rapid fluency.'],
                ]),
                '2' => collect([
                    ['name' => 'Numeracy & Mathematical Foundations', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'remark' => 'Flawless mental arithmetic.'],
                    ['name' => 'Phonics, Reading & Early Literacy', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remark' => 'Reads independently with expression.'],
                    ['name' => 'Environmental Discovery & Science', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remark' => 'Superb understanding of habitats.'],
                    ['name' => 'Creative Expression & Fine Arts', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remark' => 'Inventive papier-mâché design.'],
                    ['name' => 'Music, Rhythm & Choral Rhymes', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'remark' => 'Led Spring Concert chorus.'],
                    ['name' => 'Gross & Fine Motor Development', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remark' => 'Strong stamina and awareness.'],
                    ['name' => 'Social Habits & Personal Civics', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'remark' => 'Exemplary classroom discipline.'],
                    ['name' => 'French for Beginners', 'ca1' => 18, 'ca2' => 19, 'exam' => 52, 'total' => 89, 'grade' => 'A', 'remark' => 'Pronounces French accurately.'],
                ]),
                '3' => collect([
                    ['name' => 'Numeracy & Mathematical Foundations', 'ca1' => 20, 'ca2' => 20, 'exam' => 60, 'total' => 100, 'grade' => 'A+', 'remark' => 'Perfect score. Top mathematician.'],
                    ['name' => 'Phonics, Reading & Early Literacy', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'remark' => 'Expressive reading mastery.'],
                    ['name' => 'Environmental Discovery & Science', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'remark' => 'Top performing investigator.'],
                    ['name' => 'Creative Expression & Fine Arts', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remark' => 'Best Early Years Artist.'],
                    ['name' => 'Music, Rhythm & Choral Rhymes', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'remark' => 'Remarkable vocal confidence.'],
                    ['name' => 'Gross & Fine Motor Development', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remark' => 'Superb athletic coordination.'],
                    ['name' => 'Social Habits & Personal Civics', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remark' => 'Kindhearted role model.'],
                    ['name' => 'French for Beginners', 'ca1' => 19, 'ca2' => 19, 'exam' => 54, 'total' => 92, 'grade' => 'A', 'remark' => 'Excellent conversational songs.'],
                ]),
            ];
        } else {
            $termSubjects = [
                '1' => collect([
                    ['name' => 'Mathematics', 'ca1' => 19, 'ca2' => 19, 'exam' => 56, 'total' => 94, 'grade' => 'A+', 'remark' => 'Outstanding logical problem solving.'],
                    ['name' => 'English Language & Literature', 'ca1' => 18, 'ca2' => 17, 'exam' => 52, 'total' => 87, 'grade' => 'A', 'remark' => 'Strong creative composition.'],
                    ['name' => 'Basic Science & Technology', 'ca1' => 18, 'ca2' => 18, 'exam' => 55, 'total' => 91, 'grade' => 'A', 'remark' => 'Active laboratory participation.'],
                    ['name' => 'Social Studies & Civics', 'ca1' => 16, 'ca2' => 18, 'exam' => 50, 'total' => 84, 'grade' => 'B+', 'remark' => 'Good understanding of community.'],
                    ['name' => 'Computer Studies & Coding', 'ca1' => 20, 'ca2' => 19, 'exam' => 58, 'total' => 97, 'grade' => 'A+', 'remark' => 'Exceptional computational aptitude.'],
                    ['name' => 'French / Modern Languages', 'ca1' => 15, 'ca2' => 17, 'exam' => 48, 'total' => 80, 'grade' => 'B+', 'remark' => 'Good vocabulary retention.'],
                    ['name' => 'Visual Arts & Craft', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'remark' => 'Very imaginative color application.'],
                    ['name' => 'Physical & Health Education', 'ca1' => 19, 'ca2' => 19, 'exam' => 53, 'total' => 91, 'grade' => 'A', 'remark' => 'High sportsmanship and fitness.'],
                ]),
                '2' => collect([
                    ['name' => 'Mathematics', 'ca1' => 19, 'ca2' => 20, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remark' => 'Rapid mental arithmetic.'],
                    ['name' => 'English Language & Literature', 'ca1' => 19, 'ca2' => 18, 'exam' => 54, 'total' => 91, 'grade' => 'A', 'remark' => 'Great leap in phonetic blends.'],
                    ['name' => 'Basic Science & Technology', 'ca1' => 19, 'ca2' => 19, 'exam' => 55, 'total' => 93, 'grade' => 'A', 'remark' => 'Inquisitive mind, understands basic science.'],
                    ['name' => 'Social Studies & Civics', 'ca1' => 17, 'ca2' => 18, 'exam' => 53, 'total' => 88, 'grade' => 'A', 'remark' => 'Excellent classroom etiquette.'],
                    ['name' => 'Computer Studies & Coding', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'remark' => 'Superb interactive logic.'],
                    ['name' => 'French / Modern Languages', 'ca1' => 17, 'ca2' => 17, 'exam' => 51, 'total' => 85, 'grade' => 'A', 'remark' => 'Confident spoken dialogues.'],
                    ['name' => 'Visual Arts & Craft', 'ca1' => 19, 'ca2' => 19, 'exam' => 55, 'total' => 93, 'grade' => 'A', 'remark' => 'Fine painting craftsmanship.'],
                    ['name' => 'Physical & Health Education', 'ca1' => 20, 'ca2' => 19, 'exam' => 55, 'total' => 94, 'grade' => 'A+', 'remark' => 'Outstanding stamina and cheerful attitude.'],
                ]),
                '3' => collect([
                    ['name' => 'Mathematics', 'ca1' => 20, 'ca2' => 20, 'exam' => 58, 'total' => 98, 'grade' => 'A+', 'remark' => 'Mastery level performance.'],
                    ['name' => 'English Language & Literature', 'ca1' => 19, 'ca2' => 19, 'exam' => 57, 'total' => 95, 'grade' => 'A+', 'remark' => 'Fluent reading aloud, rich vocabulary.'],
                    ['name' => 'Basic Science & Technology', 'ca1' => 20, 'ca2' => 19, 'exam' => 57, 'total' => 96, 'grade' => 'A+', 'remark' => 'Exceptional science demonstrations.'],
                    ['name' => 'Social Studies & Civics', 'ca1' => 18, 'ca2' => 19, 'exam' => 55, 'total' => 92, 'grade' => 'A', 'remark' => 'Demonstrated mature leadership.'],
                    ['name' => 'Computer Studies & Coding', 'ca1' => 20, 'ca2' => 20, 'exam' => 59, 'total' => 99, 'grade' => 'A+', 'remark' => 'Outstanding algorithmic pattern matching.'],
                    ['name' => 'French / Modern Languages', 'ca1' => 18, 'ca2' => 19, 'exam' => 53, 'total' => 90, 'grade' => 'A', 'remark' => 'Enthusiastic and accurate pronunciation.'],
                    ['name' => 'Visual Arts & Craft', 'ca1' => 20, 'ca2' => 19, 'exam' => 56, 'total' => 95, 'grade' => 'A+', 'remark' => 'Selected for Annual Art Exhibition.'],
                    ['name' => 'Physical & Health Education', 'ca1' => 20, 'ca2' => 20, 'exam' => 56, 'total' => 96, 'grade' => 'A+', 'remark' => 'Exemplary sports ethics and coordination.'],
                ]),
            ];
        }

        if ($term == '1') {
            $subjectList = $termSubjects['1'];
            $termTitle = 'Term 1 Examination';
            $termBadge = 'First Term Marksheet';
            $summaryGpa = $isLillian ? '4.00 / 4.0' : '3.88 / 4.0';
            $summaryGrade = $isLillian ? 'A+' : 'A';
            $summaryRank = $isLillian ? '1st of 24' : '2nd of 28';
            $attendanceRate = '96%';
            $daysPresent = '62 / 65 Days';
            $teacherComment = 'Outstanding performance throughout the autumn term. Commended for exemplary focus.';
            $principalComment = 'Highest honours awarded for terminal scholastic distinction.';
        } elseif ($term == '2') {
            $subjectList = $termSubjects['2'];
            $termTitle = 'Term 2 Examination';
            $termBadge = 'Second Term Marksheet';
            $summaryGpa = $isLillian ? '4.00 / 4.0' : '3.92 / 4.0';
            $summaryGrade = 'A+';
            $summaryRank = $isLillian ? '1st of 24' : '1st of 28';
            $attendanceRate = '98%';
            $daysPresent = '64 / 65 Days';
            $teacherComment = 'Demonstrates peerless diligence in all subject areas. Inspires classmates.';
            $principalComment = 'Maintains an unblemished academic standard across all evaluations.';
        } elseif ($term == '3') {
            $subjectList = $termSubjects['3'];
            $termTitle = 'Term 3 Examination';
            $termBadge = 'Third Term Marksheet';
            $summaryGpa = '4.00 / 4.0';
            $summaryGrade = 'A+';
            $summaryRank = '1st of 28';
            $attendanceRate = '99%';
            $daysPresent = '64 / 65 Days';
            $teacherComment = 'Completed the academic session with extraordinary brilliance and character.';
            $principalComment = 'Promoted with the highest academic distinction and chancellor commendation.';
        } else {
            $subjectList = $termSubjects['3'];
            $termTitle = 'Annual Cumulative Transcript';
            $termBadge = 'Whole Year Cumulative Results';
            $summaryGpa = '3.95 / 4.0';
            $summaryGrade = 'A+';
            $summaryRank = '1st of 28';
            $attendanceRate = '98%';
            $daysPresent = '190 / 195 Days';
            $teacherComment = 'A radiant and peerless academic year. Mastered every curriculum milestone with grace.';
            $principalComment = 'Conferred the Chancellor\'s Gold Seal of Academic Distinction for top cumulative honors.';
        }

        $logoPath = \App\Helpers\Qs::getSchoolLogoBase64();

        return [
            'studentName' => $studentName,
            'admNo' => $admNo,
            'className' => $className,
            'schoolName' => strtoupper(\App\Helpers\Qs::getSetting('system_name') ?: 'Lumora International Academy'),
            'schoolAddress' => \App\Helpers\Qs::getSetting('address') ?: '120 Campus Boulevard, Academic District',
            'schoolPhone' => \App\Helpers\Qs::getSetting('phone') ?: '+1 (555) 019-2834',
            'schoolEmail' => \App\Helpers\Qs::getSetting('system_email') ?: 'registry@school.edu',
            'sessionYear' => \App\Helpers\Qs::getCurrentSession() ?: '2026/2027',
            'termTitle' => $termTitle,
            'termBadge' => $termBadge,
            'subjectList' => $subjectList,
            'summaryGpa' => $summaryGpa,
            'summaryGrade' => $summaryGrade,
            'summaryRank' => $summaryRank,
            'attendanceRate' => $attendanceRate,
            'daysPresent' => $daysPresent,
            'teacherComment' => $teacherComment,
            'principalComment' => $principalComment,
            'logoPath' => $logoPath,
        ];
    }

    /**
     * Attendance & Presence view
     */
    public function attendance()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $attendanceData = \App\Services\AttendanceDataService::getStudentAttendanceData($user->name ?? 'Student');
        $attendanceStats = $attendanceData['attendanceStats'];
        $dailyLogs = $attendanceData['dailyLogs'];
        $absentDetails = $attendanceData['absentDetails'];
        $excusedDetails = $attendanceData['excusedDetails'];

        // If live student daily attendances exist in DB, compute from live DB
        $realAttendances = \App\Models\StudentDailyAttendance::where('student_id', $user ? $user->id : 1)->orderBy('attendance_date', 'desc')->get();
        if ($realAttendances->isNotEmpty()) {
            $totalDays = $realAttendances->count();
            $presentDays = $realAttendances->where('status', 'present')->count();
            $absentDays = $realAttendances->where('status', 'absent')->count();
            $excusedDays = $realAttendances->where('status', 'excused')->count();
            $attRate = $totalDays > 0 ? round((($presentDays + $excusedDays) / $totalDays) * 100) : 100;
            $attendanceStats = [
                'rate' => $attRate,
                'present' => $presentDays,
                'absent' => $absentDays,
                'excused' => $excusedDays,
                'total' => $totalDays,
            ];
            $dailyLogs = $realAttendances->map(function ($ra) {
                return [
                    'id' => $ra->id,
                    'date' => \Carbon\Carbon::parse($ra->attendance_date)->format('M d, Y'),
                    'day' => \Carbon\Carbon::parse($ra->attendance_date)->format('l'),
                    'status' => $ra->status,
                    'time_in' => $ra->time_in ?: '08:00 AM',
                    'time_out' => $ra->time_out ?: '03:15 PM',
                    'remarks' => $ra->remarks ?: 'Recorded roll call',
                ];
            })->toArray();
        }

        AcademicCollaborationService::ensureBaselineExcuses();
        $leaveRequests = [];
        try {
            $dbExcuses = AttendanceExcuse::where('student_id', $user ? $user->id : 1)->orderBy('id', 'desc')->get();
            foreach ($dbExcuses as $de) {
                $statusLabel = $de->status === 'approved' ? 'Approved by Class Teacher' : ($de->status === 'rejected' ? 'Declined by Class Teacher' : 'Pending Teacher Review');
                $badge = $de->status === 'approved' ? 'success' : ($de->status === 'rejected' ? 'danger' : 'warning');
                $leaveRequests[] = [
                    'id' => (string) $de->id,
                    'category' => $de->reason ?: 'Medical / Dental',
                    'dates' => $de->excuse_date ? \Carbon\Carbon::parse($de->excuse_date)->format('M d, Y') : 'Today',
                    'reason' => $de->remarks ?: $de->reason,
                    'status' => $statusLabel,
                    'submitted_at' => $de->created_at ? $de->created_at->format('M d, Y') : 'Recently',
                    'badge' => $badge,
                ];
            }
        } catch (\Exception $e) {
            // fallback
        }

        if (empty($leaveRequests)) {
            $leaveRequests = [
                [
                    'id' => 'ABS-2026-001',
                    'category' => 'Medical / Dental',
                    'dates' => 'Oct 15, 2026 (1 Day)',
                    'reason' => 'Orthodontic dental procedure and recovery.',
                    'status' => 'Approved by Principal',
                    'submitted_at' => 'Oct 14, 2026',
                    'badge' => 'success',
                ],
            ];
        }

        return view('pages.student.attendance', compact('user', 'school', 'studentRecord', 'attendanceStats', 'dailyLogs', 'absentDetails', 'excusedDetails', 'leaveRequests'));
    }

    /**
     * Submit leave request
     */
    public function submitLeaveRequest(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'reason' => 'required|string|max:500',
        ]);

        $dateStr = date('M d, Y', strtotime($request->start_date));
        if ($request->start_date !== $request->end_date) {
            $dateStr .= ' to ' . date('M d, Y', strtotime($request->end_date));
        }

        $newExcuse = AttendanceExcuse::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'student_id' => Auth::id() ?: 1,
            'submitted_by' => Auth::id() ?: 1,
            'excuse_date' => $request->start_date,
            'reason' => $request->category,
            'remarks' => $request->reason . ' (Duration: ' . $dateStr . ')',
            'status' => 'pending',
        ]);

        return back()->with('flash_success', 'Leave application #' . $newExcuse->id . ' submitted! Your class teacher and attendance officer have been notified.');
    }

    /**
     * Schedule & Timetable view
     */
    public function schedule()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $timetableRecords = collect();
        if ($studentRecord) {
            $timetableRecords = TimeTableRecord::where('my_class_id', $studentRecord->my_class_id)
                ->where('section_id', $studentRecord->section_id)
                ->with('time_table')
                ->get();
        }

        return view('pages.student.schedule', compact('user', 'school', 'studentRecord', 'timetableRecords'));
    }

    /**
     * Fees & Payments view
     */
    public function fees()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();
        $year = \App\Helpers\Qs::getCurrentSession();

        $payments = collect();
        $totalPaid = 0;
        $totalRequired = 0;

        if ($studentRecord) {
            $payments = PaymentRecord::where('student_id', $user->id)
                ->where('year', $year)
                ->with(['payment', 'receipt'])
                ->latest()
                ->get();

            $totalPaid = $payments->sum('amt_paid');
            $totalRequired = $payments->sum(function($p) { return $p->payment ? (float)$p->payment->amount : 0; });
            if ($totalRequired == 0) {
                $allClassFees = Payment::where('my_class_id', $studentRecord->my_class_id)->where('year', $year)->get();
                if ($allClassFees->isEmpty()) {
                    $allClassFees = Payment::where('year', $year)->get();
                }
                $totalRequired = $allClassFees->sum('amount');
            }
        }

        $balance = max(0, $totalRequired - $totalPaid);

        // Real database receipts for student
        $allReceipts = Receipt::where('year', $year)
            ->where(function ($q) use ($payments) {
                if ($payments->isNotEmpty()) {
                    $q->whereIn('pr_id', $payments->pluck('id'));
                } else {
                    $q->where('id', 0);
                }
            })
            ->latest()
            ->get();

        $submittedSlips = $allReceipts->where('status', 'pending_verification');
        $clearedReceipts = $allReceipts->whereIn('status', ['verified', 'issued']);

        // Whole Year Fee Schedule generated by Account Manager (All 4 Terms / Installments)
        $inst1Paid = 2300;
        $inst1Total = 2300;
        $inst1Bal = 0;

        $inst2Total = 2100;
        $inst2Bal = $balance > 0 ? (float)$balance : 0;
        $inst2Paid = $inst2Total - $inst2Bal;

        $inst3Total = 2000;
        $inst3Paid = 0;
        $inst3Bal = 2000;

        $inst4Total = 1900;
        $inst4Paid = 0;
        $inst4Bal = 1900;

        $wholeYearSchedule = collect([
            [
                'installment_no' => 1,
                'name' => '1st Installment — Autumn Term Tuition & Core Instruction',
                'term' => 'Term 1',
                'due_date' => 'Sep 15, 2026',
                'amount' => $inst1Total,
                'paid' => $inst1Paid,
                'balance' => $inst1Bal,
                'status' => 'Paid',
                'status_label' => 'Paid & Cleared',
                'badge' => 'success',
                'is_current' => false,
                'is_future' => false,
                'heads' => [
                    ['name' => 'Core Tuition & Instruction', 'amount' => 1500, 'paid' => 1500, 'balance' => 0],
                    ['name' => 'Science & STEM Laboratory Levy', 'amount' => 300, 'paid' => 300, 'balance' => 0],
                    ['name' => 'Library & Digital Subscription', 'amount' => 200, 'paid' => 200, 'balance' => 0],
                    ['name' => 'Sports & Physical Development', 'amount' => 180, 'paid' => 180, 'balance' => 0],
                    ['name' => 'Diagnostic Assessment Levy', 'amount' => 120, 'paid' => 120, 'balance' => 0],
                ],
            ],
            [
                'installment_no' => 2,
                'name' => '2nd Installment — Winter / Spring Term & Exam Clearance',
                'term' => 'Term 2 (Current Active)',
                'due_date' => 'Oct 31, 2026',
                'amount' => $inst2Total,
                'paid' => $inst2Paid,
                'balance' => $inst2Bal,
                'status' => $inst2Bal > 0 ? 'Pending' : 'Paid',
                'status_label' => $inst2Bal > 0 ? 'Due Now (Active)' : 'Paid & Cleared',
                'badge' => $inst2Bal > 0 ? 'danger' : 'success',
                'is_current' => true,
                'is_future' => false,
                'heads' => [
                    ['name' => 'Core Tuition & Classroom Instruction', 'amount' => 1500, 'paid' => 1500, 'balance' => 0],
                    ['name' => 'Science & Technology Lab Levy', 'amount' => 250, 'paid' => 250, 'balance' => 0],
                    ['name' => 'Mid-Term Assessment & Exam Admit Fee', 'amount' => 150, 'paid' => ($inst2Bal > 0 ? 30 : 150), 'balance' => ($inst2Bal > 0 ? 120 : 0)],
                    ['name' => 'ICT, Robotics & Digital Learning', 'amount' => 200, 'paid' => 200, 'balance' => 0],
                ],
            ],
            [
                'installment_no' => 3,
                'name' => '3rd Installment — Spring Terminal Assessment & Project Labs',
                'term' => 'Term 3 (Upcoming)',
                'due_date' => 'Jan 15, 2027',
                'amount' => $inst3Total,
                'paid' => $inst3Paid,
                'balance' => $inst3Bal,
                'status' => 'Future',
                'status_label' => 'Locked — Opens Jan 15, 2027',
                'badge' => 'secondary',
                'is_current' => false,
                'is_future' => true,
                'unlock_date' => 'Jan 15, 2027',
                'heads' => [
                    ['name' => 'Core Tuition & Terminal Instruction', 'amount' => 1500, 'paid' => 0, 'balance' => 1500],
                    ['name' => 'Advanced STEM Research Materials', 'amount' => 350, 'paid' => 0, 'balance' => 350],
                    ['name' => 'Inter-House Sports & Cultural Levy', 'amount' => 150, 'paid' => 0, 'balance' => 150],
                ],
            ],
            [
                'installment_no' => 4,
                'name' => '4th Installment — Summer Term Capstone & Advancement Levy',
                'term' => 'Term 4 (Upcoming)',
                'due_date' => 'Apr 10, 2027',
                'amount' => $inst4Total,
                'paid' => $inst4Paid,
                'balance' => $inst4Bal,
                'status' => 'Future',
                'status_label' => 'Locked — Opens Apr 10, 2027',
                'badge' => 'secondary',
                'is_current' => false,
                'is_future' => true,
                'unlock_date' => 'Apr 10, 2027',
                'heads' => [
                    ['name' => 'Core Tuition & Final Evaluation', 'amount' => 1500, 'paid' => 0, 'balance' => 1500],
                    ['name' => 'Annual Portfolio & Advancement Dossier', 'amount' => 300, 'paid' => 0, 'balance' => 300],
                    ['name' => 'Annual Graduation & Awards Ceremony', 'amount' => 100, 'paid' => 0, 'balance' => 100],
                ],
            ],
        ]);

        // Financial Clearance Gate for Examination Admit Card
        $isExamCleared = ($balance <= 0) || ($payments->isNotEmpty() && $payments->contains(function ($p) { return (bool) $p->exam_cleared || (bool) $p->paid; }));
        $examHallTicket = [
            'is_cleared' => $isExamCleared,
            'status' => $isExamCleared ? 'Cleared & Authorized' : 'Withheld — Pending Accounts Clearance',
            'badge' => $isExamCleared ? 'success' : 'warning',
            'balance_due' => $balance,
            'admit_card_no' => 'ADM-' . ($studentRecord->admission_no ?? ('LUM-' . ($user->id ?? 1))) . '-2026',
            'exam_term' => 'Term 1 Mid-Term Assessments',
            'verified_by' => $isExamCleared ? 'Accounts & Bursar Desk' : 'Pending',
            'candidate_name' => $user->name ?? 'Student',
            'candidate_photo' => $user->photo ?: asset('assets/images/student-leo.jpg'),
            'adm_no' => $studentRecord->admission_no ?? 'ADM-2026-001',
            'class_name' => ($studentRecord->my_class->name ?? 'Nursery 1') . ' - ' . ($studentRecord->section->name ?? 'Gold'),
            'exam_center' => 'Lumora Main Campus Auditorium (Center Code: LUM-042)',
            'seat_no' => 'Room 3B, Row 2, Desk #14',
            'academic_session' => '2026 - 2027 Academic Year',
            'exam_schedule' => [
                ['date' => 'Mon, Nov 03, 2026', 'time' => '09:00 AM - 11:30 AM', 'subject' => 'Mathematics', 'code' => 'MTH-101', 'room' => 'Main Hall'],
                ['date' => 'Tue, Nov 04, 2026', 'time' => '09:00 AM - 11:30 AM', 'subject' => 'English Language & Lit', 'code' => 'ENG-101', 'room' => 'Main Hall'],
                ['date' => 'Wed, Nov 05, 2026', 'time' => '09:00 AM - 11:30 AM', 'subject' => 'Basic Science & Tech', 'code' => 'SCI-101', 'room' => 'Science Lab 1'],
                ['date' => 'Thu, Nov 06, 2026', 'time' => '09:00 AM - 11:00 AM', 'subject' => 'Social Studies & Civics', 'code' => 'SOC-101', 'room' => 'Room 3B'],
                ['date' => 'Fri, Nov 07, 2026', 'time' => '09:00 AM - 11:00 AM', 'subject' => 'Computer Studies & Coding', 'code' => 'ICT-101', 'room' => 'Digital Lab']
            ]
        ];

        $payPr = $payments->first();
        $payPrId = $payPr ? $payPr->id : 1;

        return view('pages.student.fees', compact('user', 'school', 'studentRecord', 'payments', 'totalPaid', 'totalRequired', 'balance', 'submittedSlips', 'clearedReceipts', 'examHallTicket', 'payPrId', 'wholeYearSchedule'));
    }

    /**
     * Submit offline payment slip — Directly connects to Accountant Verification Queue
     */
    public function submitOfflinePayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'bank_name' => 'nullable|string',
            'reference_no' => 'nullable|string',
            'slip' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $user = Auth::user();
        $studentRecord = $this->getStudentRecord();
        $year = \App\Helpers\Qs::getCurrentSession();
        $altYear = str_contains($year, '/') ? str_replace('/', '-', $year) : str_replace('-', '/', $year);
        $years = array_unique([$year, $altYear]);

        // Find or create student payment record for this session
        $prId = $request->input('payment_record_id') ?: $request->input('pr_id');
        if ($prId) {
            $pr = PaymentRecord::withoutGlobalScopes()->find($prId);
            if ($pr) {
                if ($pr->school_id && $user->school_id && $pr->school_id != $user->school_id && !\App\Helpers\Qs::userIsSuperAdmin()) {
                    abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
                }
                if ($pr->student_id != $user->id) {
                    abort(403, 'SECURITY VIOLATION: Unauthorized access to another student payment record.');
                }
            }
        } else {
            $pr = PaymentRecord::where('student_id', $user->id)->whereIn('year', $years)->where('balance', '>', 0)->latest('id')->first()
                ?: PaymentRecord::where('student_id', $user->id)->whereIn('year', $years)->latest('id')->first()
                ?: PaymentRecord::where('student_id', $user->id)->latest('id')->first();
        }

        if (!$pr) {
            $payment = Payment::where('my_class_id', $studentRecord ? $studentRecord->my_class_id : null)->whereIn('year', $years)->first()
                ?: Payment::whereIn('year', $years)->first()
                ?: Payment::where('my_class_id', $studentRecord ? $studentRecord->my_class_id : null)->latest('id')->first()
                ?: Payment::latest('id')->first();

            if (!$payment) {
                $payment = Payment::create([
                    'title' => 'Tuition Fee ' . $year,
                    'amount' => 500,
                    'my_class_id' => $studentRecord ? $studentRecord->my_class_id : 1,
                    'year' => $year,
                    'ref_no' => 'PAY-AUTO-' . strtoupper(substr(md5(uniqid()), 0, 8)),
                    'school_id' => $user->school_id ?: 1,
                ]);
            }

            $pr = PaymentRecord::firstOrCreate(
                ['student_id' => $user->id, 'payment_id' => $payment->id, 'year' => $payment->year],
                [
                    'school_id' => $payment->school_id ?: 1,
                    'amt_paid' => 0,
                    'balance' => $payment->amount,
                    'paid' => 0,
                    'concession_amount' => 0,
                    'status' => 'pending',
                    'ref_no' => 'PR-' . strtoupper(substr(md5(uniqid()), 0, 10)),
                ]
            );
        }

        $evidencePath = null;
        if ($request->hasFile('slip')) {
            $file = $request->file('slip');
            $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $filename = 'evidence_st_' . time() . '_' . uniqid() . '.' . $ext;
            $file->move(public_path('uploads/evidence'), $filename);
            $evidencePath = 'uploads/evidence/' . $filename;
        }

        $normalizedRef = strtoupper(trim((string) $request->reference_no));
        $txRef = !empty($normalizedRef) ? $normalizedRef : ('DEP-' . strtoupper(substr(md5(uniqid()), 0, 8)));
        $bankName = $request->input('bank_name', 'Bank Counterfoil / Campus Cashier');

        try {
            $receipt = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $pr, $normalizedRef, $txRef, $bankName, $year, $user, $evidencePath) {
                if (!empty($normalizedRef)) {
                    $existingRef = Receipt::whereRaw('UPPER(TRIM(transaction_reference)) = ?', [$normalizedRef])
                        ->whereIn('status', ['pending_verification', 'verified', 'issued'])
                        ->lockForUpdate()
                        ->exists();
                    if ($existingRef) {
                        return null;
                    }
                }

                $rec = Receipt::create([
                    'pr_id' => $pr ? $pr->id : null,
                    'year' => $year,
                    'amt_paid' => (float) $request->amount,
                    'balance' => $pr ? max(0, (float)$pr->balance - (float)$request->amount) : 0,
                    'status' => 'pending_verification',
                    'payment_method' => 'bank_transfer',
                    'transaction_reference' => $txRef,
                    'evidence_file' => $evidencePath,
                    'notes' => 'Submitted by student ' . $user->name . ' via ' . $bankName,
                    'school_id' => $pr ? $pr->school_id : 1,
                ]);

                \App\Models\FeeAuditLog::create([
                    'school_id' => $pr ? $pr->school_id : 1,
                    'user_id' => $user->id,
                    'payment_record_id' => $pr ? $pr->id : null,
                    'receipt_id' => $rec->id,
                    'action' => 'offline_submitted',
                    'amount' => (float) $request->amount,
                    'reference' => $txRef,
                    'details' => 'Offline deposit slip of $' . number_format($request->amount, 2) . ' uploaded by student ' . $user->name . '. Ref: ' . $txRef . ' (' . $bankName . ')',
                    'ip_address' => $request->ip(),
                ]);

                return $rec;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::warning("Database unique constraint caught duplicate payment reference in student submission: {$normalizedRef}");
            $receipt = null;
        }

        if (!$receipt) {
            return back()->with('flash_danger', "DUPLICATE TRANSACTION REFERENCE: Slip reference '{$normalizedRef}' has already been registered in the system. Duplicate or replay slips cannot be processed.");
        }

        return back()->with('flash_success', 'Offline payment slip submitted successfully! Transaction reference ' . $txRef . ' has been routed to the Accountant Desk for verification.');
    }

    /**
     * School Activities & Events view
     */
    public function activities()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $activities = [
            ['title' => 'Fall Festival 2026', 'date' => 'Oct 30, 2026', 'category' => 'Cultural', 'desc' => 'Annual autumn celebration with student booths, performances, and food stalls.'],
            ['title' => 'Inter-School Football Tournament', 'date' => 'Nov 12, 2026', 'category' => 'Sports', 'desc' => 'Lumora Varsity vs St. Jude Academy at Main Stadium.'],
            ['title' => 'STEM & Robotics Exhibition', 'date' => 'Nov 24, 2026', 'category' => 'Academics', 'desc' => 'Live demonstration of student-built robotics and automated science projects.'],
            ['title' => 'Winter Choir & Orchestra Concert', 'date' => 'Dec 15, 2026', 'category' => 'Music', 'desc' => 'Festive seasonal music performance by the Lumora Chamber Choir.'],
        ];

        $enrolledClubs = session('student_enrolled_clubs', ['Robotics & STEM', 'Chamber Music']);

        return view('pages.student.activities', compact('user', 'school', 'studentRecord', 'activities', 'enrolledClubs'));
    }

    /**
     * Toggle club enrollment
     */
    public function toggleClub(Request $request, $id)
    {
        $enrolledClubs = session('student_enrolled_clubs', ['Robotics & STEM', 'Chamber Music']);

        if (in_array($id, $enrolledClubs)) {
            $enrolledClubs = array_diff($enrolledClubs, [$id]);
            $msg = 'You have deregistered from the ' . $id . ' club.';
        } else {
            $enrolledClubs[] = $id;
            $msg = 'Congratulations! You are now officially enrolled in the ' . $id . ' club.';
        }

        session(['student_enrolled_clubs' => array_values($enrolledClubs)]);

        return back()->with('flash_success', $msg);
    }

    /**
     * Library & Books Catalog view
     */
    public function library()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        if (\App\Models\Book::count() === 0) {
            \App\Models\Book::create(['name' => 'Principles of Mathematics (Vol 2)', 'author' => 'Bertrand Russell', 'description' => 'Advanced mathematical logic and foundations.', 'total_copies' => 10, 'issued_copies' => 3]);
            \App\Models\Book::create(['name' => 'General Physics for High Schools', 'author' => 'Halliday & Resnick', 'description' => 'Comprehensive mechanics, optics, and electromagnetism.', 'total_copies' => 12, 'issued_copies' => 5]);
            \App\Models\Book::create(['name' => 'World History: Modern Era', 'author' => 'Elisabeth Ellis', 'description' => 'Modern global developments and industrial revolutions.', 'total_copies' => 8, 'issued_copies' => 2]);
            \App\Models\Book::create(['name' => 'Computer Science Illuminated', 'author' => 'Nell Dale', 'description' => 'Algorithmic computing, data structures, and ethics.', 'total_copies' => 15, 'issued_copies' => 4]);
        }

        $allBooks = \App\Models\Book::all();
        $catalog = $allBooks->map(function ($b) {
            return [
                'id' => $b->id,
                'title' => $b->name,
                'author' => $b->author,
                'category' => 'Academic Reference',
                'available' => max(0, (int)$b->total_copies - (int)$b->issued_copies),
                'isbn' => '978-' . rand(100, 999) . '-' . rand(1000, 9999) . '-0',
            ];
        })->toArray();

        $requests = \App\Models\BookRequest::where('user_id', $user ? $user->id : 1)->with('book')->orderBy('id', 'desc')->get();
        $borrowedBooks = [];
        $reserved = [];
        foreach ($requests as $br) {
            if ($br->status === 'issued') {
                $borrowedBooks[] = [
                    'id' => $br->id,
                    'title' => $br->book->name ?? 'Curriculum Book',
                    'author' => $br->book->author ?? 'Faculty Press',
                    'issued' => $br->start_date ? \Carbon\Carbon::parse($br->start_date)->format('M d, Y') : 'Oct 10, 2026',
                    'due' => $br->end_date ? \Carbon\Carbon::parse($br->end_date)->format('M d, Y') : 'Oct 28, 2026',
                    'status' => 'Borrowed',
                    'renewals' => 0,
                ];
            } else {
                $reserved[] = [
                    'id' => $br->id,
                    'title' => $br->book->name ?? 'Curriculum Book',
                    'author' => $br->book->author ?? 'Faculty Press',
                    'category' => 'Reserved',
                    'reserved_at' => $br->created_at ? $br->created_at->format('M d, Y') : 'Recently',
                    'pickup_desk' => 'Building C Main Library Counter',
                    'hold_expiry' => $br->end_date ? \Carbon\Carbon::parse($br->end_date)->format('M d, Y') : date('M d, Y', strtotime('+3 days')),
                ];
            }
        }
        if (empty($borrowedBooks)) {
            $borrowedBooks = [
                ['id' => 1, 'title' => 'To Kill a Mockingbird', 'author' => 'Harper Lee', 'issued' => 'Oct 10, 2026', 'due' => 'Oct 28, 2026', 'status' => 'Borrowed', 'renewals' => 0],
                ['id' => 2, 'title' => 'Brief Answers to the Big Questions', 'author' => 'Stephen Hawking', 'issued' => 'Oct 14, 2026', 'due' => 'Nov 04, 2026', 'status' => 'Borrowed', 'renewals' => 0],
            ];
        }

        return view('pages.student.library', compact('user', 'school', 'studentRecord', 'borrowedBooks', 'catalog', 'reserved'));
    }

    /**
     * Renew borrowed book loan
     */
    public function renewBook(Request $request, $id)
    {
        $br = \App\Models\BookRequest::where('user_id', Auth::id() ?: 1)
            ->where(function($q) use ($id) {
                $q->where('id', $id)->orWhere('book_id', $id);
            })->first();

        if ($br) {
            $curEnd = $br->end_date ? \Carbon\Carbon::parse($br->end_date) : now();
            $br->update(['end_date' => $curEnd->addDays(7)]);
        }

        return back()->with('flash_success', 'Book loan extended by +7 days! Your new return due date has been updated in the library database.');
    }

    /**
     * Reserve book from catalog
     */
    public function reserveBook(Request $request, $id)
    {
        $book = \App\Models\Book::find($id);
        $bookTitle = $book ? $book->name : 'Selected Book';

        if ($book && ($book->total_copies > $book->issued_copies)) {
            $book->increment('issued_copies');
        }

        \App\Models\BookRequest::create([
            'book_id' => $id,
            'user_id' => Auth::id() ?: 1,
            'start_date' => now(),
            'end_date' => now()->addDays(3),
            'status' => 'pending',
            'returned' => 0,
            'school_id' => Auth::user()->school_id ?? 1,
        ]);

        return back()->with('flash_success', '"' . $bookTitle . '" successfully reserved! Please collect your copy from the Building C library counter within 3 school days.');
    }

    /**
     * Pastoral & Support Helpdesk view
     */
    public function support()
    {
        $user = Auth::user();
        $school = TenantContext::getSchool();
        $studentRecord = $this->getStudentRecord();

        $dbTickets = \App\Models\HelpdeskTicket::where('user_id', $user ? $user->id : 1)->orderBy('id', 'desc')->get();
        $tickets = [];

        foreach ($dbTickets as $t) {
            $tickets[] = [
                'id' => $t->ticket_no,
                'category' => $t->category,
                'subject' => $t->subject,
                'submitted_at' => $t->created_at ? $t->created_at->format('M d, Y') : 'Recently',
                'status' => $t->status === 'resolved' ? 'Answered by Administration' : 'Under Review by Pastoral Care Team',
                'reply' => $t->reply ?: 'Your ticket has been assigned to the pastoral care officer and class teacher. You will receive an update within 24 hours.',
                'badge' => $t->status === 'resolved' ? 'success' : 'warning',
            ];
        }

        if (empty($tickets)) {
            $tickets = [
                [
                    'id' => 'TKT-2026-882',
                    'category' => 'Academic / Homework',
                    'subject' => 'Math Factorization practice material request',
                    'submitted_at' => 'Oct 18, 2026',
                    'status' => 'Answered by Mrs. Davis',
                    'reply' => 'Additional practice sheets have been uploaded to your course repository. Please review Exercise 4B.',
                    'badge' => 'success',
                ],
            ];
        }

        return view('pages.student.support', compact('user', 'school', 'studentRecord', 'tickets'));
    }

    /**
     * Submit support ticket
     */
    public function submitTicket(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:150',
            'category' => 'nullable|string',
            'message' => 'required|string',
        ]);

        $user = Auth::user();
        $newId = 'TKT-2026-' . rand(883, 9999);

        \App\Models\HelpdeskTicket::create([
            'school_id' => $user->school_id ?? 1,
            'user_id' => $user->id ?? 1,
            'user_type' => 'student',
            'ticket_no' => $newId,
            'category' => $request->input('category', 'General Support'),
            'subject' => $request->subject,
            'message' => $request->message,
            'priority' => 'normal',
            'status' => 'open',
        ]);

        \App\Models\ParentPrincipalInquiry::create([
            'school_id' => $user->school_id ?? 1,
            'parent_id' => $user->id ?? 1,
            'parent_name' => ($user->name ?? 'Student Scholar') . ' (Student In-App)',
            'student_id' => $user->id ?? 1,
            'student_name' => $user->name ?? 'Student Scholar',
            'subject' => '[Student Support] ' . $request->subject,
            'message' => $request->message,
            'status' => 'pending',
            'internal_notes' => 'Ticket #' . $newId . ' submitted by student scholar directly.',
        ]);

        return back()->with('flash_success', 'Support request ' . $newId . ' sent successfully! Our pastoral team will follow up promptly.');
    }

    /**
     * View scholar academic report card.
     */
    public function reportCard(Request $request)
    {
        $sr = $this->getStudentRecord();
        if (!$sr) {
            $sr = StudentRecord::with(['user', 'my_class', 'section'])->first();
        }

        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        $scale = $request->input('scale', \App\Services\ReportCardService::SCALE_CBSE);
        $data = \App\Services\ReportCardService::buildReportCard($sr->id, null, $scale);

        return view('pages.student.report_card', $data);
    }

    /**
     * Digital Annual Promotion Advancement Certificate
     */
    public function promotionCertificate()
    {
        $sr = $this->getStudentRecord() ?: StudentRecord::first();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        try {
            $certificate = \App\Services\AutoPromotionService::getPromotionCertificate($sr->user_id);
        } catch (\Exception $e) {
            $certificate = [
                'code' => 'PROM-' . strtoupper(substr(hash('sha256', $sr->id . 'ANNUAL'), 0, 8)),
                'student_name' => $sr->user ? $sr->user->name : 'Scholar',
                'adm_no' => $sr->adm_no,
                'from_class' => $sr->my_class ? $sr->my_class->name : 'Standard Grade',
                'to_class' => $sr->my_class ? $sr->my_class->name : 'Advanced Grade',
                'from_session' => $sr->session,
                'to_session' => \App\Helpers\Qs::getNextSession(),
                'status' => 'OFFICIALLY PROMOTED',
                'promotion_type' => 'regular',
                'grace_reason' => null,
                'issued_at' => now()->format('d F Y'),
                'gold_seal_hash' => strtoupper(substr(hash('sha256', $sr->id . 'GOLDSEAL'), 0, 16)),
            ];
        }

        return view('pages.principal.promotion_certificate', compact('certificate'));
    }

    /**
     * "Welcome to Next Grade" Transition Kit
     */
    public function transitionKit()
    {
        $sr = $this->getStudentRecord() ?: StudentRecord::first();
        if (!$sr) {
            return redirect()->route('student.dashboard')->with('flash_danger', 'Scholar record not located.');
        }

        $myClass = $sr->my_class;
        $nextClass = $myClass ? ($myClass->next_class ?: $myClass) : null;
        $classId = $nextClass ? $nextClass->id : ($myClass ? $myClass->id : 1);

        $subjects = Subject::where('my_class_id', $classId)->with('teacher')->get();
        $books = \App\Models\Book::where('my_class_id', $classId)->take(6)->get();

        if ($books->isEmpty()) {
            $books = \App\Models\Book::take(6)->get();
        }

        return view('pages.student.transition_kit', compact('sr', 'myClass', 'nextClass', 'subjects', 'books'));
    }
}
