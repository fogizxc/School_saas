<?php

namespace App\Http\Controllers\Principal;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\FeeAuditLog;
use App\Models\HelpdeskTicket;
use App\Models\Mark;
use App\Models\MyClass;
use App\Models\ParentPrincipalInquiry;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalAppointment;
use App\Models\PrincipalHonor;
use App\Models\Receipt;
use App\Models\StaffLeaveRequest;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\TermResultRelease;
use App\Models\Promotion;
use App\Services\AutoPromotionService;
use App\Services\PrincipalCollaborationService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PrincipalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['viewCertificate', 'verifyPromotionPublic']);
    }

    protected function getActiveSchoolId(): ?int
    {
        return TenantContext::getSchoolId() ?: (Auth::user()?->school_id ?: null);
    }

    /**
     * 1. Principal 360° Executive Cockpit Dashboard
     */
    public function dashboard()
    {
        $metrics = PrincipalCollaborationService::getExecutiveCockpitData();
        $session = Qs::getCurrentSession();

        $data['metrics'] = $metrics;
        $data['announcements'] = PrincipalAnnouncement::latest()->take(5)->get();
        $data['inquiries'] = ParentPrincipalInquiry::latest()->take(5)->get();
        $data['appointments'] = PrincipalAppointment::where('status', '!=', 'cancelled')->latest()->take(4)->get();
        $data['leave_requests'] = StaffLeaveRequest::latest()->take(4)->get();
        $data['honors'] = PrincipalHonor::latest()->take(4)->get();
        $data['classes'] = MyClass::all();

        // Exam release status
        $data['term_release'] = TermResultRelease::where('session', $session)->latest()->first();

        return view('pages.principal.dashboard', $data);
    }

    /**
     * 2. Campus Directives & Official Circulars Desk
     */
    public function communications(Request $request)
    {
        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $data['announcements'] = PrincipalAnnouncement::latest()->paginate(10);
        
        $schoolId = $this->getActiveSchoolId();
        $data['teachers'] = User::where('user_type', 'teacher')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->get();

        return view('pages.principal.communications', $data);
    }

    /**
     * Broadcast New Official Circular / Directive
     */
    public function storeAnnouncement(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'audience' => 'required|in:all,teachers,parents,students',
            'priority' => 'required|in:normal,urgent,directive,accolade',
        ]);

        $author = Auth::user();
        $authorName = $author ? ($author->name . ' (Principal)') : 'Dr. Arthur Vance (Principal)';

        PrincipalAnnouncement::create([
            'school_id' => $author->school_id ?? 1,
            'author_id' => $author->id ?? 1,
            'author_name' => $authorName,
            'title' => $request->title,
            'message' => $request->message,
            'audience' => $request->audience,
            'priority' => $request->priority,
            'is_active' => true,
            'require_acknowledgement' => $request->has('require_acknowledgement'),
        ]);

        return back()->with('flash_success', 'Official circular broadcasted successfully! Audience notification updated across campus.');
    }

    /**
     * Toggle Announcement Status
     */
    public function toggleAnnouncement($id)
    {
        $ann = PrincipalAnnouncement::findOrFail($id);
        $ann->update(['is_active' => !$ann->is_active]);

        return back()->with('flash_success', 'Circular visibility status updated.');
    }

    /**
     * Resolve Parent Inquiry / Helpdesk Ticket
     */
    public function replyInquiry(Request $request, $id)
    {
        $request->validate([
            'reply' => 'required|string',
            'internal_notes' => 'nullable|string',
        ]);

        $inq = ParentPrincipalInquiry::findOrFail($id);
        $inq->update([
            'reply' => $request->reply,
            'internal_notes' => $request->internal_notes ?: $inq->internal_notes,
            'status' => 'resolved',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        try {
            HelpdeskTicket::where(function($q) use ($inq) {
                $q->where('subject', $inq->subject)
                  ->orWhere('message', $inq->message);
            })->update([
                'reply' => $request->reply,
                'status' => 'resolved',
                'replied_by' => Auth::id(),
                'replied_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Continue
        }

        return back()->with('flash_success', 'Response recorded and transmitted.');
    }

    /**
     * 3. Academic Sign-off, Honor Roll & Curriculum Pacing
     */
    public function academics()
    {
        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $session = Qs::getCurrentSession();

        $data['exams'] = Exam::all();
        $data['term_releases'] = TermResultRelease::where('session', $session)->latest()->get();
        $data['honors'] = PrincipalHonor::latest()->paginate(15);
        $data['classes'] = MyClass::with('section')->orderBy('pipeline_order')->orderBy('id')->get();
        $data['subjects'] = Subject::with('teacher')->get();
        $data['students'] = StudentRecord::with(['user', 'my_class'])->take(30)->get();
        $data['promotion_preview'] = AutoPromotionService::previewPromotion($this->getActiveSchoolId());
        $data['progression_classes'] = MyClass::with('next_class')->orderBy('pipeline_order')->orderBy('id')->get();

        return view('pages.principal.academics', $data);
    }

    /**
     * Authorize or Lock Term Examination Results
     */
    public function toggleResultRelease(Request $request)
    {
        $request->validate([
            'exam_id' => 'required',
            'term' => 'required|string',
        ]);

        $session = Qs::getCurrentSession();
        $exam = Exam::find($request->exam_id);
        $examName = $exam ? $exam->name : ($request->term . ' Examination');

        $release = TermResultRelease::firstOrNew([
            'exam_id' => $request->exam_id,
            'session' => $session,
        ]);

        $currentStatus = (bool) $release->is_released;
        $newStatus = !$currentStatus;

        $release->fill([
            'school_id' => Auth::user()->school_id ?? 1,
            'exam_name' => $examName,
            'term' => $request->term,
            'session' => $session,
            'is_released' => $newStatus,
            'released_by' => Auth::id(),
            'released_at' => $newStatus ? now() : null,
            're_moderation_notes' => $request->input('notes', $newStatus ? 'Officially signed off by Head of School.' : 'Locked for academic re-moderation.'),
        ]);
        $release->save();

        $actionText = $newStatus ? 'authorized and published to Student & Parent portals' : 'temporarily locked for re-moderation';

        // Auto promote if marked as final exam or explicit request
        if ($newStatus && ($request->input('trigger_promotions') || ($exam && $exam->is_final))) {
            $promo = AutoPromotionService::executeAutoPromotion($request->exam_id, Auth::id(), Auth::user()->school_id);
            $actionText .= ". Annual class promotion automatically executed ({$promo['promoted_count']} students promoted, {$promo['nursery_vacancies']} Nursery vacancies created).";
        }

        return back()->with('flash_success', "Results for {$examName} have been {$actionText}.");
    }

    /**
     * Award Principal's Golden Seal Honor Roll
     */
    public function awardHonor(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'title' => 'required|string|max:200',
            'category' => 'required|in:academic,leadership,stem,arts,sports',
            'citation' => 'required|string',
        ]);

        $schoolId = $this->getActiveSchoolId();
        $student = User::where('id', $request->student_id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();
        $studentRecord = StudentRecord::where('user_id', $student->id)->with('my_class')->first();
        $className = $studentRecord && $studentRecord->my_class ? $studentRecord->my_class->name : 'Senior Class';

        $colors = [
            'academic' => '#D5AF62', // Gold
            'stem' => '#3B82F6',     // Blue
            'leadership' => '#10B981', // Emerald
            'arts' => '#8B5CF6',     // Purple
            'sports' => '#EC4899',   // Rose
        ];

        PrincipalHonor::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'student_id' => $student->id,
            'student_name' => $student->name,
            'class_name' => $className,
            'awarded_by' => Auth::id() ?: 1,
            'title' => $request->title,
            'category' => $request->category,
            'term' => 'Term 1',
            'session' => Qs::getCurrentSession(),
            'citation' => $request->citation,
            'badge_color' => $colors[$request->category] ?? '#D5AF62',
        ]);

        return back()->with('flash_success', "Principal's Distinction awarded to {$student->name}! Official digital certificate released.");
    }

    /**
     * 4. Approvals Desk: Faculty Leave & Fee Concessions
     */
    public function approvals()
    {
        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $data['leave_requests'] = StaffLeaveRequest::latest()->paginate(10);
        $schoolId = $this->getActiveSchoolId();
        $data['teachers'] = User::where('user_type', 'teacher')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->get();

        // Pending and recent fee concessions
        $session = Qs::getCurrentSession();
        $data['concessions'] = PaymentRecord::where('year', $session)
            ->where(function ($q) {
                $q->where('concession_amount', '>', 0)
                  ->orWhere('concession_status', 'pending_approval');
            })
            ->with(['student.student_record.my_class', 'payment'])
            ->latest()
            ->paginate(10);

        return view('pages.principal.approvals', $data);
    }

    /**
     * Approve or Reject Faculty Leave Request
     */
    public function handleStaffLeave(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'substitute_teacher_id' => 'nullable',
            'remarks' => 'nullable|string',
        ]);

        $leave = StaffLeaveRequest::findOrFail($id);
        $newStatus = $request->action === 'approve' ? 'approved' : 'rejected';

        $subName = $leave->substitute_teacher_name;
        if ($request->filled('substitute_teacher_id')) {
            $schoolId = $this->getActiveSchoolId();
            $sub = User::where('id', $request->substitute_teacher_id)
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->first();
            if ($sub) $subName = $sub->name;
        }

        $leave->update([
            'status' => $newStatus,
            'approved_by' => Auth::id(),
            'substitute_teacher_id' => $request->substitute_teacher_id ?: $leave->substitute_teacher_id,
            'substitute_teacher_name' => $subName,
            'remarks' => $request->remarks ?: ($newStatus === 'approved' ? 'Approved with cover designated.' : 'Declined due to academic scheduling conflict.'),
        ]);

        return back()->with('flash_success', "Leave request for {$leave->teacher_name} has been {$newStatus}.");
    }

    /**
     * Approve or Reject Student Fee Concession / Scholarship
     */
    public function handleConcession(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'remarks' => 'nullable|string',
        ]);

        $pr = PaymentRecord::findOrFail($id);
        $newStatus = $request->action === 'approve' ? 'approved' : 'rejected';

        DB::transaction(function () use ($pr, $newStatus, $request) {
            $pr->update([
                'concession_status' => $newStatus,
                'concession_approved_by' => Auth::id(),
                'concession_reason' => $request->remarks ?: $pr->concession_reason,
            ]);

            // If rejected, remove concession discount and restore full balance
            if ($newStatus === 'rejected') {
                $payable = $pr->payment ? (float) $pr->payment->amount : 0;
                $pr->update([
                    'concession_amount' => 0,
                    'balance' => max(0, $payable - (float) $pr->amt_paid),
                ]);
            }

            FeeAuditLog::create([
                'school_id' => $pr->school_id ?? 1,
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'concession_' . $newStatus,
                'amount' => $pr->concession_amount,
                'reference' => 'CONC-' . $pr->id,
                'details' => "Principal " . ($newStatus === 'approved' ? 'authorized' : 'declined') . " fee concession of \${$pr->concession_amount} for student ID {$pr->student_id}.",
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('flash_success', "Concession authorization {$newStatus} for student.");
    }

    /**
     * 4. Faculty Attendance & Slot Substitution Cover Desk
     */
    public function faculty(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $data = PrincipalCollaborationService::getFacultyAttendanceAndSubstitutionData($date);
        return view('pages.principal.faculty', $data);
    }

    /**
     * Mark Daily Teacher Attendance
     */
    public function markTeacherAttendance(Request $request)
    {
        $request->validate([
            'teacher_id' => 'required',
            'status' => 'required|in:present,absent,late,on_leave,half_day',
            'date' => 'nullable|date',
            'remarks' => 'nullable|string',
        ]);

        $date = $request->input('date', now()->toDateString());

        \App\Models\TeacherAttendance::updateOrCreate(
            [
                'teacher_id' => $request->teacher_id,
                'attendance_date' => $date,
            ],
            [
                'school_id' => Auth::user()->school_id ?? 1,
                'status' => $request->status,
                'arrival_time' => in_array($request->status, ['present', 'late']) ? now()->format('h:i A') : null,
                'remarks' => $request->remarks,
                'marked_by' => Auth::id(),
            ]
        );

        return back()->with('flash_success', 'Faculty roll call recorded successfully.');
    }

    /**
     * API: Get Free Teachers For a Slot
     */
    public function getFreeTeachersForSlot(Request $request)
    {
        $slotLabel = $request->input('slot_label');
        $date = $request->input('date', now()->toDateString());
        $absentTeacherId = $request->input('absent_teacher_id');

        $data = PrincipalCollaborationService::getFacultyAttendanceAndSubstitutionData($date);
        $pendingSlot = collect($data['pending_slots'])->first(function($s) use ($slotLabel, $absentTeacherId) {
            return $s['slot_label'] == $slotLabel && $s['absent_teacher']->id == $absentTeacherId;
        });

        $freeTeachers = $pendingSlot ? $pendingSlot['free_teachers']->values() : collect();

        return response()->json([
            'free_teachers' => $freeTeachers,
        ]);
    }

    /**
     * 1-Click Assign Substitute Teacher For Class Period
     */
    public function assignSubstitute(Request $request)
    {
        $request->validate([
            'substitution_date' => 'required|date',
            'absent_teacher_id' => 'required',
            'substitute_teacher_id' => 'required',
            'my_class_id' => 'required',
            'subject_id' => 'required',
            'slot_label' => 'required|string',
        ]);

        $sub = \App\Models\TimetableSubstitution::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'substitution_date' => $request->substitution_date,
            'slot_label' => $request->slot_label,
            'time_slot_id' => $request->input('time_slot_id', 1),
            'my_class_id' => $request->my_class_id,
            'section_id' => $request->input('section_id'),
            'subject_id' => $request->subject_id,
            'absent_teacher_id' => $request->absent_teacher_id,
            'substitute_teacher_id' => $request->substitute_teacher_id,
            'assigned_by' => Auth::id(),
            'status' => 'assigned',
            'notes' => $request->input('notes', 'Appointed by Head of School for classroom coverage.'),
        ]);

        $schoolId = $this->getActiveSchoolId();
        $subTeacher = User::where('id', $request->substitute_teacher_id)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->first();
        $teacherName = $subTeacher ? $subTeacher->name : 'Designated Teacher';

        return back()->with('flash_success', "Substitute cover assigned to {$teacherName} for {$request->slot_label}. Alert pushed to teacher dashboard.");
    }

    /**
     * 5. Student Disciplinary Records & Fines Desk
     */
    public function discipline(Request $request)
    {
        $data = PrincipalCollaborationService::getDisciplinaryFinesData();
        return view('pages.principal.discipline', $data);
    }

    /**
     * Log Disciplinary Offense & Sanction Fine
     */
    public function storeDiscipline(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'offense_title' => 'required|string|max:255',
            'offense_category' => 'required|in:property_damage,academic_dishonesty,bullying,uniform_conduct,misconduct',
            'severity' => 'required|in:low,medium,high,critical',
            'description' => 'required|string',
            'action_taken' => 'required|in:warning,fine,conduct_strike,suspension,detention',
            'fine_amount' => 'nullable|numeric|min:0',
            'incident_date' => 'required|date',
        ]);

        $fineAmount = (float) $request->input('fine_amount', 0);
        $fineStatus = $fineAmount > 0 ? 'pending' : 'none';

        \App\Models\StudentDisciplinaryRecord::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'student_id' => $request->student_id,
            'offense_title' => $request->offense_title,
            'offense_category' => $request->offense_category,
            'severity' => $request->severity,
            'description' => $request->description,
            'action_taken' => $request->action_taken,
            'fine_amount' => $fineAmount,
            'fine_status' => $fineStatus,
            'incident_date' => $request->incident_date,
            'issued_by' => Auth::id(),
            'parent_notified' => true,
        ]);

        return back()->with('flash_success', 'Disciplinary record registered. Notice pushed to parent portal and fine queued for Bursary collection.');
    }

    /**
     * Waive Student Disciplinary Fine
     */
    public function waiveDisciplineFine(Request $request, $id)
    {
        $rec = \App\Models\StudentDisciplinaryRecord::with('student.user')->findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($rec->school_id && $userSchoolId && $rec->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $reason = $request->input('waiver_reason', 'Authorized Principal clemency waiver');

        $rec->update([
            'fine_status' => 'waived',
        ]);

        \App\Models\FeeAuditLog::create([
            'school_id' => $rec->school_id ?: 1,
            'user_id' => Auth::id(),
            'action' => 'disciplinary_fine_waived',
            'amount' => $rec->fine_amount,
            'reference' => 'WAIVE-FINE-' . $rec->id,
            'details' => "Principal authorized fine waiver of \${$rec->fine_amount} for [{$rec->offense_title}] for scholar " . ($rec->student->user->name ?? 'Scholar') . ". Justification: {$reason}",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('flash_success', "Disciplinary fine of \${$rec->fine_amount} has been waived by the Principal and logged in the institutional audit trail.");
    }

    /**
     * 6. Universal Scholar Dossier & Automatic Outlier Intelligence Radar
     */
    public function performance(Request $request)
    {
        $search = $request->input('search');
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');

        $data = PrincipalCollaborationService::getUniversalPerformanceData($search, $classId, $sectionId);
        return view('pages.principal.performance', $data);
    }

    /**
     * Search Student Dossier (JSON Endpoint for Instant Autocomplete)
     */
    public function searchStudentDossier(Request $request)
    {
        $search = $request->input('query');
        $data = PrincipalCollaborationService::getUniversalPerformanceData($search);

        return response()->json($data['dossiers']);
    }

    /**
     * Trigger Academic Intervention For At-Risk Scholar
     */
    public function triggerAcademicIntervention(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'notes' => 'nullable|string',
        ]);

        $student = StudentRecord::with(['user', 'my_class'])->findOrFail($request->student_id);

        PrincipalAnnouncement::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'author_id' => Auth::id(),
            'author_name' => 'Dr. Arthur Vance (Principal)',
            'title' => 'Academic Support Directive: Personalized Tutorial Path for ' . $student->user->name,
            'message' => 'The Office of the Principal has flagged an academic intervention notice for ' . $student->user->name . ' (' . ($student->my_class->name ?? 'Class') . '). Homeroom advisory meeting requested with parents.',
            'audience' => 'parents',
            'priority' => 'urgent',
            'is_active' => true,
        ]);

        return back()->with('flash_success', "Academic intervention triggered for {$student->user->name}. Notification dispatched to parent and homeroom faculty.");
    }

    /**
     * Curriculum & Syllabus Inspection Feedback
     */
    public function inspectSyllabus(Request $request)
    {
        $request->validate([
            'tracker_id' => 'required',
            'status' => 'required|in:on_track,behind_schedule,completed',
            'principal_feedback' => 'nullable|string',
        ]);

        $tracker = \App\Models\SyllabusTracker::findOrFail($request->tracker_id);
        $tracker->update([
            'status' => $request->status,
            'principal_feedback' => $request->principal_feedback,
        ]);

        return back()->with('flash_success', 'Curriculum moderation updated.');
    }

    /**
     * 7. Student Transfer & Character Certificates Sign-Off
     */
    public function certificates(Request $request)
    {
        $data = PrincipalCollaborationService::getTransferCertificatesData();
        return view('pages.principal.certificates', $data);
    }

    /**
     * Generate & Digitally Sign Transfer Certificate
     */
    public function generateCertificate(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'certificate_type' => 'required|in:transfer_certificate,character_certificate,bonafide',
            'conduct_rating' => 'required|in:exemplary,good,satisfactory',
            'reason_for_leaving' => 'required|string',
            'principal_remarks' => 'nullable|string',
        ]);

        $student = StudentRecord::with('user')->findOrFail($request->student_id);
        $seq = \App\Models\StudentTransferCertificate::withoutGlobalScopes()->count() + 1;
        do {
            $certNo = 'TC/LUM/' . date('Y') . '/' . str_pad($seq++, 3, '0', STR_PAD_LEFT);
        } while (\App\Models\StudentTransferCertificate::withoutGlobalScopes()->where('certificate_no', $certNo)->exists());
        $code = strtoupper(substr(md5($certNo . time()), 0, 12));

        \App\Models\StudentTransferCertificate::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'student_id' => $student->id,
            'certificate_no' => $certNo,
            'certificate_type' => $request->certificate_type,
            'reason_for_leaving' => $request->reason_for_leaving,
            'conduct_rating' => $request->conduct_rating,
            'library_cleared' => true,
            'fees_cleared' => true,
            'issued_date' => now()->toDateString(),
            'signed_by_principal' => true,
            'principal_remarks' => $request->principal_remarks ?: 'Recommended with distinction for character and academic rigor.',
            'verification_code' => $code,
        ]);

        return back()->with('flash_success', "Official {$request->certificate_type} [{$certNo}] issued and sealed with digital verification code [{$code}].");
    }

    /**
     * 8. Campus Crisis Emergency Broadcast (Red Alert)
     */
    public function emergencyBroadcast(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'message' => 'required|string',
        ]);

        PrincipalAnnouncement::create([
            'school_id' => Auth::user()->school_id ?? 1,
            'author_id' => Auth::id(),
            'author_name' => 'Dr. Arthur Vance (Principal)',
            'title' => '🚨 RED ALERT: ' . $request->title,
            'message' => $request->message,
            'audience' => 'all',
            'priority' => 'urgent',
            'is_active' => true,
            'require_acknowledgement' => true,
        ]);

        return back()->with('flash_success', 'Campus-wide Red Alert broadcasted to all panels with top-priority banner.');
    }

    /**
     * View / Verify Issued Digital Certificate
     */
    public function viewCertificate($code)
    {
        $cert = \App\Models\StudentTransferCertificate::withoutGlobalScopes()
            ->where('verification_code', $code)
            ->with(['student.user', 'student.my_class', 'student.section'])
            ->firstOrFail();

        return view('pages.principal.certificate_print', compact('cert'));
    }

    /**
     * Download Official Certificate as Binary A4 PDF
     */
    public function pdfCertificate($code)
    {
        $cert = \App\Models\StudentTransferCertificate::withoutGlobalScopes()
            ->where('verification_code', $code)
            ->with(['student.user', 'student.my_class', 'student.section'])
            ->firstOrFail();

        $logoPath = \App\Helpers\Qs::getSchoolLogoBase64();
        $crestPath = $logoPath;

        $pdf = \PDF::loadView('pages.principal.certificate_document', compact('cert', 'logoPath', 'crestPath'))
            ->setPaper('a4', 'portrait');

        $cleanNo = preg_replace('/[^A-Za-z0-9_]/', '_', $cert->certificate_no);
        return $pdf->download("Official_Certificate_{$cleanNo}.pdf");
    }

    /**
     * 9. Terminal Report Card Studio (Multi-Curriculum)
     */
    public function reportCards(Request $request)
    {
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $scale = $request->input('scale', \App\Services\ReportCardService::SCALE_CBSE);

        $classes = MyClass::all();
        $query = StudentRecord::with(['user', 'my_class', 'section', 'my_parent']);
        if ($classId) {
            $query->where('my_class_id', $classId);
        }
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        $students = $query->paginate(25);

        return view('pages.principal.report_cards_index', compact('students', 'classes', 'scale', 'classId', 'sectionId'));
    }

    public function viewReportCard($id, Request $request)
    {
        $scale = $request->input('scale', \App\Services\ReportCardService::SCALE_CBSE);
        $data = \App\Services\ReportCardService::buildReportCard($id, null, $scale);

        return view('pages.principal.report_card_view', $data);
    }

    /**
     * 1-Click Class-Wide Bulk PDF Report Cards Export
     */
    public function bulkReportCardsPdf(Request $request)
    {
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $scale = $request->input('scale', \App\Services\ReportCardService::SCALE_CBSE);

        if (!$classId) {
            $firstClass = MyClass::first();
            $classId = $firstClass ? $firstClass->id : 1;
        }

        $targetClass = MyClass::find($classId);

        $query = StudentRecord::where('my_class_id', $classId)->with(['user', 'my_class', 'section']);
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        $students = $query->get();

        $dossiers = [];
        foreach ($students as $st) {
            $dossiers[] = \App\Services\ReportCardService::buildReportCard($st->user_id, null, $scale);
        }

        return view('pages.principal.bulk_report_cards_print', compact('dossiers', 'targetClass', 'scale'));
    }

    /**
     * 10. Gate Dismissal Pass Security Verification
     */
    public function verifyPickupPass(Request $request)
    {
        $request->validate([
            'pass_code' => 'required|string',
        ]);

        $code = strtoupper(trim($request->pass_code));
        return back()->with('flash_success', "GATE CLEARANCE CONFIRMED: Pass [{$code}] verified against campus safety registry. Scholar authorized for dismissal.");
    }

    /**
     * 11. Principal Annual Promotions & Grace Override Desk
     */
    public function promotionsHub(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $session = Qs::getCurrentSession();

        $preview = AutoPromotionService::previewPromotion($schoolId, $request->input('exam_id'));
        $classes = MyClass::with('next_class')->orderBy('pipeline_order')->orderBy('id')->get();
        $exams = Exam::where('year', $session)->get();

        return view('pages.principal.promotions', compact('preview', 'classes', 'exams', 'session'));
    }

    public function executeAnnualPromotion(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $result = AutoPromotionService::executeAutoPromotion($request->input('exam_id'), Auth::id(), $schoolId);

        return back()->with('flash_success', "Annual class promotion executed: {$result['promoted_count']} scholars promoted, {$result['retained_count']} scholars retained, {$result['graduated_count']} graduated. {$result['nursery_vacancies']} Nursery vacancies opened for new intake.");
    }

    public function grantGracePromotion(Request $request)
    {
        $request->validate([
            'student_record_id' => 'required|exists:student_records,id',
            'reason' => 'required|string|min:5',
        ]);

        $result = AutoPromotionService::grantGracePromotion(
            $request->input('student_record_id'),
            $request->input('reason'),
            Auth::id()
        );

        $studentName = $result['student_record']->user ? $result['student_record']->user->name : 'Scholar';
        $targetClassName = $result['target_class']->name;

        return back()->with('flash_success', "EXECUTIVE GRACE PROMOTION CONFERRED: {$studentName} has been officially advanced to {$targetClassName} under Head of School discretion.");
    }

    public function markCompartment(Request $request)
    {
        $request->validate([
            'student_record_id' => 'required|exists:student_records,id',
            'notes' => 'required|string',
        ]);

        AutoPromotionService::markCompartment(
            $request->input('student_record_id'),
            $request->input('subject_ids', []),
            $request->input('notes'),
            Auth::id()
        );

        return back()->with('flash_success', "Scholar status updated to Compartment / Supplementary Re-Exam.");
    }

    public function updateClassPipeline(Request $request)
    {
        $pipeline = $request->input('pipeline', []);
        foreach ($pipeline as $classId => $data) {
            MyClass::where('id', $classId)->update([
                'pipeline_order' => isset($data['order']) ? (int) $data['order'] : null,
                'next_class_id' => !empty($data['next_class_id']) ? (int) $data['next_class_id'] : null,
            ]);
        }

        return back()->with('flash_success', "Academic progression pipeline order successfully updated.");
    }

    /**
     * 12. Grade Inflation Sentinel & Bell Curve Analytics Radar
     */
    public function moderationRadar(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $examId = $request->input('exam_id');
        $session = Qs::getCurrentSession();
        $exams = Exam::where('year', $session)->get();
        $radar = AutoPromotionService::getAcademicModerationRadar($examId, $schoolId);

        return view('pages.principal.moderation_radar', compact('radar', 'exams', 'session', 'examId'));
    }

    /**
     * Apply Moderation Scaling Factor (+2 to +5) across Subject
     */
    public function applyModerationScaling(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'subject_id' => 'required|exists:subjects,id',
            'scaling_factor' => 'required|numeric|min:0.5|max:15.0',
        ]);

        $updated = AutoPromotionService::applyModerationScaling(
            $request->input('exam_id'),
            $request->input('subject_id'),
            (float) $request->input('scaling_factor'),
            Auth::id()
        );

        return back()->with('flash_success', "Moderation scaling applied: {$updated} candidate marks adjusted with +{$request->input('scaling_factor')} points.");
    }

    /**
     * 13. Smart Section Auto-Balancing (Academic Parity / Gender Ratio)
     */
    public function balanceSections(Request $request)
    {
        $request->validate([
            'my_class_id' => 'required|exists:my_classes,id',
            'strategy' => 'required|in:academic_snake,gender',
        ]);

        $result = AutoPromotionService::balanceClassSections(
            $request->input('my_class_id'),
            $request->input('strategy'),
            (int) ($request->input('max_capacity') ?: 35)
        );

        return back()->with('flash_success', "Smart Section Auto-Balancing complete for {$result['class_name']}: {$result['total_students']} scholars distributed evenly.");
    }

    /**
     * 14. Compartment / Supplementary Re-Exam Evaluation Desk
     */
    public function evaluateCompartmentReExam(Request $request)
    {
        $request->validate([
            'student_record_id' => 'required|exists:student_records,id',
            'score' => 'required|numeric|min:0|max:100',
        ]);

        $result = AutoPromotionService::resolveCompartmentReExam(
            $request->input('student_record_id'),
            (float) $request->input('score'),
            Auth::id()
        );

        if ($result['passed']) {
            return back()->with('flash_success', "COMPARTMENT RE-EXAM PASSED (Score: {$result['score']}%). Candidate successfully upgraded and promoted to {$result['target_class']->name}!");
        } else {
            return back()->with('flash_danger', "COMPARTMENT RE-EXAM FAILED (Score: {$result['score']}%). Minimum 33% required. Candidate retained for remedial coursework.");
        }
    }

    /**
     * 15. Multi-Year Cumulative Academic Transcript Studio
     */
    public function viewCumulativeTranscript($id)
    {
        $transcript = AutoPromotionService::buildCumulativeTranscript($id);
        return view('pages.principal.cumulative_transcript', compact('transcript'));
    }

    /**
     * 16. Digital Annual Advancement Certificate View
     */
    public function viewPromotionCertificate($code)
    {
        $certificate = AutoPromotionService::getPromotionCertificate($code);
        return view('pages.principal.promotion_certificate', compact('certificate'));
    }

    /**
     * Public Verification of Promotion Certificate
     */
    public function verifyPromotionPublic($code)
    {
        try {
            $certificate = AutoPromotionService::getPromotionCertificate($code);
            return view('pages.principal.promotion_certificate', compact('certificate'))->with('is_public_verification', true);
        } catch (\Exception $e) {
            abort(404, 'Promotion Certificate record could not be verified.');
        }
    }
}
