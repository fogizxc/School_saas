<?php

namespace App\Http\Controllers\Principal;

use App\Helpers\Mk;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\BookRequest;
use App\Models\Exam;
use App\Models\FeeAuditLog;
use App\Models\HelpdeskTicket;
use App\Models\MyClass;
use App\Models\ParentPrincipalInquiry;
use App\Models\PaymentRecord;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalAppointment;
use App\Models\PrincipalHonor;
use App\Models\School;
use App\Models\Setting;
use App\Models\StaffLeaveRequest;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentRecord;
use App\Models\StudentTransferCertificate;
use App\Models\Subject;
use App\Models\SyllabusTracker;
use App\Models\TeacherAttendance;
use App\Models\TermResultRelease;
use App\Models\TimetableSubstitution;
use App\Services\AutoPromotionService;
use App\Services\DocumentStorageService;
use App\Services\PrincipalCollaborationService;
use App\Services\ReportCardService;
use App\Services\TenantContext;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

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
     * 1. Principal 360° Owner Dashboard Dashboard
     */
    public function dashboard()
    {
        $metrics = PrincipalCollaborationService::getExecutiveCockpitData();
        $session = Qs::getCurrentSession();
        $schoolId = $this->getActiveSchoolId();

        $data['metrics'] = $metrics;
        $data['announcements'] = PrincipalAnnouncement::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->take(5)->get();
        $data['inquiries'] = ParentPrincipalInquiry::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->take(5)->get();
        $data['appointments'] = PrincipalAppointment::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->where('status', '!=', 'cancelled')->latest()->take(4)->get();
        $data['leave_requests'] = StaffLeaveRequest::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->take(4)->get();
        $data['honors'] = PrincipalHonor::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->take(4)->get();
        $data['classes'] = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->get();

        // Exam release status
        $data['term_release'] = TermResultRelease::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->where('session', $session)->latest()->first();

        return view('pages.principal.dashboard', $data);
    }

    /**
     * 2. Campus Directives & Official Circulars Desk
     */
    public function communications(Request $request)
    {
        PrincipalCollaborationService::ensureBaselinePrincipalData();

        $schoolId = $this->getActiveSchoolId();
        $data['announcements'] = PrincipalAnnouncement::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->paginate(10);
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
        $schoolId = $this->getActiveSchoolId();

        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => $author?->id,
            'author_name' => $this->principalAuthorName($author),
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

        $schoolId = $this->getActiveSchoolId();
        $inq = ParentPrincipalInquiry::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($id);
        $inq->update([
            'reply' => $request->reply,
            'internal_notes' => $request->internal_notes ?: $inq->internal_notes,
            'status' => 'resolved',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        try {
            HelpdeskTicket::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->when($inq->parent_id, fn($q) => $q->where('user_id', $inq->parent_id))
                ->where(function($q) use ($inq) {
                    $q->where('subject', $inq->subject)
                      ->orWhere('message', $inq->message);
                })->update([
                    'reply' => $request->reply,
                    'status' => 'resolved',
                    'replied_by' => Auth::id(),
                    'replied_at' => now(),
                ]);
        } catch (Throwable $e) {
            Log::warning("Failed syncing inquiry #{$inq->id} reply to helpdesk_tickets: " . $e->getMessage());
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
        $schoolId = $this->getActiveSchoolId();

        $data['exams'] = Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->get();
        $data['term_releases'] = TermResultRelease::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->where('session', $session)->latest()->get();
        $data['honors'] = PrincipalHonor::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->paginate(15);
        $data['classes'] = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['section', 'next_class'])
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->get();
        $data['subjects'] = Subject::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->with('teacher', 'my_class')->get();
        $data['teachers'] = User::where('user_type', 'teacher')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('name')
            ->get();
        $data['trackers'] = SyllabusTracker::with(['myClass', 'subject', 'teacher'])
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->orderBy('id', 'desc')
            ->get();
        $data['students'] = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['user', 'my_class'])
            ->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->orderBy('id', 'desc')
            ->get();
        $data['promotion_preview'] = AutoPromotionService::previewPromotion($schoolId);
        $data['progression_classes'] = $data['classes'];
        $data['is_exam_locked'] = (bool) Mk::examIsLocked();

        return view('pages.principal.academics', $data);
    }

    /**
     * Authorize or Lock Term Examination Results (Principal Exclusive).
     */
    public function toggleResultRelease(Request $request)
    {
        $this->ensurePrincipalAccess('Institutional Policy: Only the Principal can authorize or publish examination results.');

        $request->validate([
            'exam_id' => 'required',
            'term' => 'required|string',
        ]);

        $session = Qs::getCurrentSession();
        $schoolId = $this->getActiveSchoolId();
        $exam = Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->find($request->exam_id);
        $examName = $exam ? $exam->name : ($request->term . ' Examination');

        $release = TermResultRelease::firstOrNew([
            'exam_id' => $request->exam_id,
            'session' => $session,
            'school_id' => $schoolId,
        ]);

        $currentStatus = (bool) $release->is_released;
        $newStatus = !$currentStatus;

        $release->fill([
            'school_id' => $schoolId,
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
            $promo = AutoPromotionService::executeAutoPromotion($request->exam_id, Auth::id(), $schoolId);
            $actionText .= ". Annual class promotion automatically executed ({$promo['promoted_count']} students promoted, {$promo['nursery_vacancies']} Nursery vacancies created).";
        }

        return back()->with('flash_success', "Results for {$examName} have been {$actionText}.");
    }

    /**
     * Open or Close Teachers' Marks Entry Window (Principal Exclusive).
     */
    public function toggleMarksEntryWindow(Request $request)
    {
        $this->ensurePrincipalAccess('Institutional Policy: Only the Principal can open or close the marks submission window.');

        $schoolId = $this->getActiveSchoolId();
        $currentLock = (int) Mk::examIsLocked();
        $newLock = $currentLock === 1 ? 0 : 1;

        Setting::updateOrCreate(
            ['type' => 'lock_exam', 'school_id' => $schoolId],
            ['description' => (string) $newLock]
        );

        Qs::clearSettingsCache();

        $statusText = $newLock === 0
            ? 'OPEN. All teachers can now enter and update student marks.'
            : 'CLOSED. Marks entry window has been frozen campus-wide by the Principal.';

        return back()->with('flash_success', "Teachers' Marks Entry Window is now {$statusText}");
    }

    /**
     * Award Student Merit List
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
            'school_id' => $schoolId ?: $student->school_id,
            'student_id' => $student->id,
            'student_name' => $student->name,
            'class_name' => $className,
            'awarded_by' => Auth::id(),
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

        $schoolId = $this->getActiveSchoolId();
        $data['leave_requests'] = StaffLeaveRequest::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->latest()->paginate(10);
        $data['teachers'] = User::where('user_type', 'teacher')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->get();

        // Pending and recent fee concessions
        $session = Qs::getCurrentSession();
        $data['concessions'] = PaymentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('year', $session)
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

        $schoolId = TenantContext::getSchoolId();
        if (!$schoolId && !TenantContext::isPlatformMode()) {
            $schoolId = Auth::check() ? Auth::user()->school_id : null;
        }
        $pr = PaymentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($id);
        $newStatus = $request->action === 'approve' ? 'approved' : 'rejected';

        DB::transaction(function () use ($pr, $newStatus, $request) {
            $wasPendingApproval = ($pr->concession_status === 'pending_approval');
            $pr->concession_status = $newStatus;
            $pr->concession_approved_by = Auth::id();
            $pr->concession_reason = $request->remarks ?: $pr->concession_reason;

            if ($newStatus === 'approved') {
                if ($pr->getBasePayableAmount() > 0) {
                    $pr->recalculateBalance();
                    $pr->status = $pr->paid ? 'paid' : ($pr->amt_paid > 0 ? 'partial' : 'pending');
                } elseif ($wasPendingApproval && (float) $pr->concession_amount > 0) {
                    $pr->balance = max(0, (float) $pr->balance - (float) $pr->concession_amount);
                    $pr->paid = $pr->balance <= 0 ? 1 : 0;
                }
            } else {
                $pr->concession_amount = 0;
                $payable = $pr->getBasePayableAmount() ?: ((float) $pr->balance + (float) $pr->amt_paid);
                $pr->balance = max(0, $payable + (float) $pr->late_fee_amount - (float) $pr->amt_paid);
                $pr->paid = $pr->balance <= 0 ? 1 : 0;
                $pr->status = $pr->paid ? 'paid' : ($pr->amt_paid > 0 ? 'partial' : 'pending');
            }
            $pr->save();

            FeeAuditLog::create([
                'school_id' => $pr->school_id ?? (Auth::user()->school_id ?? null),
                'user_id' => Auth::id(),
                'payment_record_id' => $pr->id,
                'action' => 'concession_' . $newStatus,
                'amount' => $pr->concession_amount,
                'reference' => 'CONC-' . $pr->id,
                'details' => "Principal " . ($newStatus === 'approved' ? 'authorized' : 'declined') . " fee concession of ₹{$pr->concession_amount} for student ID {$pr->student_id}.",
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
        $schoolId = $this->getActiveSchoolId();

        User::where('id', $request->teacher_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();

        TeacherAttendance::updateOrCreate(
            [
                'teacher_id' => $request->teacher_id,
                'attendance_date' => $date,
            ],
            [
                'school_id' => $schoolId,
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

        $schoolId = $this->getActiveSchoolId();
        $subTeacher = User::where('id', $request->substitute_teacher_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();
        User::where('id', $request->absent_teacher_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();
        MyClass::where('id', $request->my_class_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();
        Subject::where('id', $request->subject_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();

        $sub = TimetableSubstitution::create([
            'school_id' => $schoolId,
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

        $teacherName = $subTeacher->name ?: 'Designated Teacher';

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

        $schoolId = $this->getActiveSchoolId();
        StudentRecord::where('school_id', $schoolId)
            ->where(function ($q) use ($request) {
                $q->where('id', $request->student_id)
                  ->orWhere('user_id', $request->student_id);
            })
            ->firstOrFail();

        $fineAmount = (float) $request->input('fine_amount', 0);
        $fineStatus = $fineAmount > 0 ? 'pending' : 'none';

        StudentDisciplinaryRecord::create([
            'school_id' => $schoolId,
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
        $rec = StudentDisciplinaryRecord::with('student.user')->findOrFail($id);

        // Multi-tenant isolation check
        $userSchoolId = Auth::user()->school_id;
        if ($rec->school_id && $userSchoolId && $rec->school_id != $userSchoolId && Auth::user()->user_type !== 'super_admin') {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to records belonging to another institution.');
        }

        $reason = $request->input('waiver_reason', 'Authorized Principal clemency waiver');

        $rec->update([
            'fine_status' => 'waived',
        ]);

        FeeAuditLog::create([
            'school_id' => $rec->school_id ?: $this->getActiveSchoolId(),
            'user_id' => Auth::id(),
            'action' => 'disciplinary_fine_waived',
            'amount' => $rec->fine_amount,
            'reference' => 'WAIVE-FINE-' . $rec->id,
            'details' => "Principal authorized fine waiver of ₹{$rec->fine_amount} for [{$rec->offense_title}] for scholar " . ($rec->student->user->name ?? 'Scholar') . ". Justification: {$reason}",
            'ip_address' => $request->ip(),
        ]);

        return back()->with('flash_success', "Disciplinary fine of ₹{$rec->fine_amount} has been waived by the Principal and logged in the institutional audit trail.");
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

        $schoolId = $this->getActiveSchoolId();
        $student = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['user', 'my_class'])
            ->findOrFail($request->student_id);
        $author = Auth::user();

        PrincipalAnnouncement::create([
            'school_id' => $schoolId ?: $student->school_id,
            'author_id' => $author?->id,
            'author_name' => $this->principalAuthorName($author),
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
    public function storeSyllabus(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $validated = $request->validate([
            'my_class_id' => 'required|exists:my_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id',
            'term' => 'required|string|max:80',
            'total_units' => 'required|integer|min:1|max:200',
            'completed_units' => 'nullable|integer|min:0|lte:total_units',
            'principal_feedback' => 'nullable|string',
        ]);

        MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($validated['my_class_id']);
        Subject::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($validated['subject_id']);

        $teacherId = $validated['teacher_id'] ?? null;
        if ($teacherId) {
            User::where('user_type', 'teacher')
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->findOrFail($teacherId);
        }

        $totalUnits = (int) $validated['total_units'];
        $completedUnits = (int) ($validated['completed_units'] ?? 0);
        $pct = (int) min(100, round(($completedUnits / max(1, $totalUnits)) * 100));
        $status = $pct >= 100 ? 'completed' : ($pct < 50 ? 'behind_schedule' : 'on_track');

        SyllabusTracker::create([
            'school_id' => $schoolId,
            'my_class_id' => $validated['my_class_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $teacherId,
            'total_units' => $totalUnits,
            'completed_units' => $completedUnits,
            'completion_percent' => $pct,
            'term' => $validated['term'],
            'status' => $status,
            'principal_feedback' => $validated['principal_feedback'] ?? null,
        ]);

        return back()->with('flash_success', 'Curriculum syllabus plan created.');
    }

    public function inspectSyllabus(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $validated = $request->validate([
            'tracker_id' => 'required',
            'status' => 'required|in:on_track,behind_schedule,completed',
            'total_units' => 'nullable|integer|min:1|max:200',
            'completed_units' => 'nullable|integer|min:0',
            'teacher_id' => 'nullable|exists:users,id',
            'term' => 'nullable|string|max:80',
            'principal_feedback' => 'nullable|string',
        ]);

        $tracker = SyllabusTracker::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($request->tracker_id);

        $totalUnits = (int) ($validated['total_units'] ?? $tracker->total_units);
        $completedUnits = (int) ($validated['completed_units'] ?? $tracker->completed_units);
        if ($completedUnits > $totalUnits) {
            return back()->withErrors(['completed_units' => 'Completed units cannot exceed total units.'])->withInput();
        }

        if (!empty($validated['teacher_id'])) {
            User::where('user_type', 'teacher')
                ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->findOrFail($validated['teacher_id']);
        }

        $pct = (int) min(100, round(($completedUnits / max(1, $totalUnits)) * 100));

        $tracker->update([
            'status' => $validated['status'],
            'total_units' => $totalUnits,
            'completed_units' => $completedUnits,
            'completion_percent' => $pct,
            'teacher_id' => $validated['teacher_id'] ?? $tracker->teacher_id,
            'term' => $validated['term'] ?? $tracker->term,
            'principal_feedback' => $validated['principal_feedback'] ?? $tracker->principal_feedback,
        ]);

        return back()->with('flash_success', 'Curriculum moderation updated.');
    }

    public function destroySyllabus($id)
    {
        $schoolId = $this->getActiveSchoolId();
        $tracker = SyllabusTracker::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($id);
        $tracker->delete();

        return back()->with('flash_success', 'Curriculum syllabus plan removed.');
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

        $schoolId = $this->getActiveSchoolId();
        $student = StudentRecord::with('user')
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($request->student_id);
        $seq = StudentTransferCertificate::withoutGlobalScopes()->count() + 1;
        do {
            $certNo = 'TC/LUM/' . date('Y') . '/' . str_pad($seq++, 3, '0', STR_PAD_LEFT);
        } while (StudentTransferCertificate::withoutGlobalScopes()->where('certificate_no', $certNo)->exists());
        $code = strtoupper(bin2hex(random_bytes(6)));

        $effectiveSchoolId = $schoolId ?: $student->school_id;
        $hasUnreturnedBooks = BookRequest::withoutGlobalScopes()
            ->when($effectiveSchoolId, fn($q) => $q->where('school_id', $effectiveSchoolId))
            ->where('user_id', $student->user_id)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('returned', false)->whereIn('status', ['approved', 'issued']);
                })->orWhere(function ($sub) {
                    $sub->where('fine_amount', '>', 0)->where('fine_paid', false);
                });
            })
            ->exists();
        $libraryCleared = !$hasUnreturnedBooks;

        $hasPendingFees = PaymentRecord::withoutGlobalScopes()
            ->when($effectiveSchoolId, fn($q) => $q->where('school_id', $effectiveSchoolId))
            ->where('student_id', $student->user_id)
            ->where('paid', 0)
            ->where('balance', '>', 0)
            ->exists();
        $feesCleared = !$hasPendingFees;

        StudentTransferCertificate::create([
            'school_id' => $effectiveSchoolId,
            'student_id' => $student->id,
            'certificate_no' => $certNo,
            'certificate_type' => $request->certificate_type,
            'reason_for_leaving' => $request->reason_for_leaving,
            'conduct_rating' => $request->conduct_rating,
            'library_cleared' => $libraryCleared,
            'fees_cleared' => $feesCleared,
            'issued_date' => now()->toDateString(),
            'signed_by_principal' => true,
            'principal_remarks' => $request->principal_remarks ?: 'Recommended with distinction for character and academic rigor.',
            'verification_code' => $code,
        ]);

        if ($request->certificate_type === 'transfer_certificate') {
            $student->update([
                'student_status' => 'transferred',
            ]);
        }

        return back()->with('flash_success', "Official {$request->certificate_type} [{$certNo}] issued and sealed with digital verification code [{$code}]. Scholar has been archived to Departed Roster.");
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

        $author = Auth::user();
        $schoolId = $this->getActiveSchoolId();

        PrincipalAnnouncement::create([
            'school_id' => $schoolId,
            'author_id' => Auth::id(),
            'author_name' => $this->principalAuthorName($author),
            'title' => 'RED ALERT: ' . $request->title,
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
        $cert = $this->findAuthorizedCertificate((string) $code);

        return view('pages.principal.certificate_print', compact('cert'));
    }

    /**
     * Download Official Certificate as Binary A4 PDF
     */
    public function pdfCertificate($code)
    {
        $cert = $this->findAuthorizedCertificate((string) $code);

        $school = $cert->student?->school_id ? School::find($cert->student->school_id) : TenantContext::getSchool();
        $logoPath = Qs::getSchoolLogoBase64($school);
        $crestPath = $logoPath;
        $cleanNo = preg_replace('/[^A-Za-z0-9_]/', '_', $cert->certificate_no);

        return DocumentStorageService::downloadPdf(
            'pages.principal.certificate_document',
            compact('cert', 'logoPath', 'crestPath', 'school'),
            "Official_Certificate_{$cleanNo}.pdf"
        );
    }

    /**
     * 9. Terminal Report Card Studio (Multi-Curriculum)
     */
    public function reportCards(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);

        $classes = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->get();
        $query = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->with(['user', 'my_class', 'section', 'my_parent']);
        if ($classId) {
            $query->where('my_class_id', $classId);
        }
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }
        $students = $query->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->orderBy('id', 'desc')
            ->paginate(25);

        return view('pages.principal.report_cards_index', compact('students', 'classes', 'scale', 'classId', 'sectionId'));
    }

    public function viewReportCard($id, Request $request)
    {
        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($id, null, $scale);

        return view('pages.principal.report_card_view', $data);
    }

    /**
     * Download single student's Report Card as A4 PDF.
     */
    public function viewReportCardPdf($id, Request $request)
    {
        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);
        $data = ReportCardService::buildReportCard($id, null, $scale);
        $st = $data['student'];
        $school = $st?->school_id ? School::find($st->school_id) : TenantContext::getSchool();
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $st?->adm_no ?: ('STU_' . $id));

        return DocumentStorageService::downloadPdf(
            'pages.principal.bulk_report_cards_pdf',
            [
                'dossiers'    => [$data],
                'targetClass' => $st?->my_class,
                'scale'       => $scale,
                'school'      => $school,
            ],
            "Report_Card_{$code}.pdf"
        );
    }

    /**
     * 1-Click Class-Wide Bulk PDF Report Cards Export
     */
    public function bulkReportCardsPdf(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $scale = $request->input('scale', ReportCardService::SCALE_CBSE);

        if (!$classId) {
            $firstClass = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->first();
            $classId = $firstClass?->id;
        }

        if (!$classId) {
            return back()->with('flash_warning', 'No classes configured yet for bulk report card export.');
        }

        $targetClass = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->findOrFail($classId);

        $query = StudentRecord::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->where('my_class_id', $classId)
            ->with(['user', 'my_class', 'section']);
        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        $students = $query->get();

        $dossiers = [];
        foreach ($students as $st) {
            $dossiers[] = ReportCardService::buildReportCard($st->user_id, null, $scale);
        }

        $school = $schoolId ? School::find($schoolId) : TenantContext::getSchool();

        if ($request->query('download') === 'pdf' || $request->query('format') === 'pdf') {
            $cleanClass = preg_replace('/[^A-Za-z0-9_-]/', '_', $targetClass->name ?? 'Class');
            return DocumentStorageService::downloadPdf(
                'pages.principal.bulk_report_cards_pdf',
                compact('dossiers', 'targetClass', 'scale', 'school'),
                "Class_Report_Cards_{$cleanClass}.pdf"
            );
        }

        return view('pages.principal.bulk_report_cards_print', compact('dossiers', 'targetClass', 'scale', 'school'));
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
        $schoolId = $this->getActiveSchoolId();
        $today = date('Ymd');

        $activeStudents = StudentRecord::with(['user', 'my_class'])
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->get();

        $matchedStudent = $activeStudents->first(function ($sr) use ($code, $today) {
            if ($sr->adm_no && strtoupper(trim($sr->adm_no)) === $code) {
                return true;
            }
            if ($sr->my_parent_id) {
                $expectedToken = Qs::generateDailyPickupToken((int) $sr->id, (int) $sr->my_parent_id, $today);
                if (hash_equals($expectedToken, $code)) {
                    return true;
                }
            }
            return false;
        });

        if (!$matchedStudent) {
            return back()->with('flash_danger', "GATE CLEARANCE DENIED: Pass [{$code}] is invalid, expired, or does not match an active campus scholar.");
        }

        $studentName = $matchedStudent->user ? $matchedStudent->user->name : ($matchedStudent->adm_no ?? 'Scholar');
        return back()->with('flash_success', "GATE CLEARANCE CONFIRMED: Pass [{$code}] verified for {$studentName}. Scholar authorized for dismissal.");
    }

    /**
     * 11. Principal Annual Promotions & Grace Override Desk
     */
    public function promotionsHub(Request $request)
    {
        $schoolId = $this->getActiveSchoolId();
        $session = Qs::getCurrentSession();

        $preview = AutoPromotionService::previewPromotion($schoolId, $request->input('exam_id'));
        $classes = MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->with('next_class')->orderBy('pipeline_order')->orderBy('id')->get();
        $exams = Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->where('year', $session)->get();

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
        $schoolId = $this->getActiveSchoolId();
        $pipeline = $request->input('pipeline', []);
        foreach ($pipeline as $classId => $data) {
            MyClass::when($schoolId, fn($q) => $q->where('school_id', $schoolId))
                ->where('id', $classId)
                ->update([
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
        $exams = Exam::when($schoolId, fn($q) => $q->where('school_id', $schoolId))->where('year', $session)->get();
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

    public function pdfCumulativeTranscript($id)
    {
        $transcript = AutoPromotionService::buildCumulativeTranscript($id);
        $admNo = preg_replace('/[^A-Za-z0-9_-]/', '_', $transcript['student']?->adm_no ?: ('STU_' . $id));

        return DocumentStorageService::downloadPdf(
            'pages.principal.cumulative_transcript_pdf',
            compact('transcript'),
            "Cumulative_Transcript_{$admNo}.pdf"
        );
    }

    /**
     * 16. Digital Annual Advancement Certificate View
     */
    public function viewPromotionCertificate($code)
    {
        try {
            $certificate = AutoPromotionService::getPromotionCertificate($code);
            return view('pages.principal.promotion_certificate', compact('certificate'));
        } catch (Throwable $e) {
            return back()->with('flash_danger', 'Promotion certificate is not yet available for this student until annual promotion is executed.');
        }
    }

    public function pdfPromotionCertificate($code)
    {
        try {
            $certificate = AutoPromotionService::getPromotionCertificate($code);
        } catch (Throwable $e) {
            return back()->with('flash_danger', 'Promotion certificate is not yet available for this student until annual promotion is executed.');
        }
        $schoolId = $this->getActiveSchoolId();
        $school = $schoolId ? School::find($schoolId) : TenantContext::getSchool();
        $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['code'] ?? $code);

        return DocumentStorageService::downloadPdf(
            'pages.principal.promotion_certificate_pdf',
            compact('certificate', 'school'),
            "Advancement_Certificate_{$cleanCode}.pdf"
        );
    }

    /**
     * Public Verification of Promotion Certificate
     */
    public function verifyPromotionPublic($code)
    {
        $certificate = $this->resolvePublicPromotionCertificate((string) $code);

        return view('pages.principal.promotion_certificate', compact('certificate'))->with('is_public_verification', true);
    }

    public function pdfPromotionCertificatePublic($code)
    {
        $certificate = $this->resolvePublicPromotionCertificate((string) $code);

        $school = null;
        if (!empty($certificate['adm_no'])) {
            $sr = StudentRecord::withoutGlobalScopes()
                ->where('adm_no', $certificate['adm_no'])
                ->when(!empty($certificate['school_id']), fn($q) => $q->where('school_id', $certificate['school_id']))
                ->first();
            if ($sr?->school_id) {
                $school = School::find($sr->school_id);
            }
        }
        $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['code'] ?? $code);

        return DocumentStorageService::downloadPdf(
            'pages.principal.promotion_certificate_pdf',
            compact('certificate', 'school'),
            "Advancement_Certificate_{$cleanCode}.pdf"
        );
    }

    protected function ensurePrincipalAccess(string $message): void
    {
        if (!Qs::userIsPrincipal() && !Qs::userIsSuperAdmin() && !Qs::userIsSoftwareOwner()) {
            abort(403, $message);
        }
    }

    protected function principalAuthorName(?User $author = null): string
    {
        return $author ? ($author->name . ' (Principal)') : 'Head of School (Principal)';
    }

    protected function findAuthorizedCertificate(string $code): StudentTransferCertificate
    {
        $cert = StudentTransferCertificate::withoutGlobalScopes()
            ->where('verification_code', $code)
            ->with(['student.user', 'student.my_class', 'student.section'])
            ->firstOrFail();

        $user = Auth::user();
        $certSchoolId = (int) ($cert->school_id ?: $cert->student?->school_id);
        if (!$user || (!Qs::userIsSuperAdmin() && (int) ($user->school_id ?: TenantContext::getSchoolId()) !== $certSchoolId)) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized certificate download.');
        }
        if ($user->user_type === 'student' && (int) $cert->student?->user_id !== (int) $user->id) {
            abort(403, 'SECURITY VIOLATION: Students can only download their own certificates.');
        }
        if ($user->user_type === 'parent' && !Qs::userIsMyChild($cert->student?->user_id, $user->id)) {
            abort(403, 'SECURITY VIOLATION: Parents can only download certificates of their registered wards.');
        }

        return $cert;
    }

    protected function resolvePublicPromotionCertificate(string $code): array
    {
        if (is_numeric($code) || strlen($code) < 6) {
            abort(404, 'Promotion Certificate record could not be verified.');
        }

        try {
            return AutoPromotionService::getPromotionCertificate($code, false);
        } catch (Throwable $e) {
            abort(404, 'Promotion Certificate record could not be verified.');
        }
    }
}
