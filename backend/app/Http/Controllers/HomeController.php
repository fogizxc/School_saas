<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Http\Controllers\Accountant\AccountantController;
use App\Http\Controllers\Parent\ParentDashboardController;
use App\Http\Controllers\SchoolOwner\SchoolOwnerDashboardController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Teacher\TeacherDashboardController;
use App\Models\MyClass;
use App\Models\StudentRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    protected function legalPageData(): array
    {
        return [
            'app_name' => config('app.name'),
            'app_url' => config('app.url'),
            'contact_phone' => Qs::getSetting('phone'),
        ];
    }

    public function privacy_policy()
    {
        return view('pages.other.privacy_policy', $this->legalPageData());
    }

    public function terms_of_use()
    {
        return view('pages.other.terms_of_use', $this->legalPageData());
    }

    public function dashboard()
    {
        if (Qs::userIsStudent()) {
            return app(StudentDashboardController::class)->index();
        }

        if (Qs::userIsParent()) {
            return app(ParentDashboardController::class)->index(request());
        }

        if (Qs::userIsTeacher()) {
            return app(TeacherDashboardController::class)->index(request());
        }

        if (Qs::userIsAccountant()) {
            return app(AccountantController::class)->dashboard();
        }

        if (Qs::userIsSoftwareOwner()) {
            return redirect()->route('software_owner.dashboard');
        }

        if (Qs::userIsAccountManager()) {
            return redirect()->route('account_manager.dashboard');
        }

        if (Qs::userIsSchoolOwner()) {
            return app(SchoolOwnerDashboardController::class)->index(request());
        }

        if (Qs::userIsPrincipal()) {
            return redirect()->route('principal.dashboard');
        }

        if (Qs::userIsLibrarian()) {
            return redirect()->route('librarian.dashboard');
        }

        return redirect()->route('owner.dashboard');
    }

    protected function formatStudentSearchResult(StudentRecord $sr, string $fallbackName, string $url, string $category): array
    {
        $className = trim(($sr->my_class->name ?? '') . ' ' . ($sr->section->name ?? ''));

        return [
            'title' => $sr->user->name ?? $fallbackName,
            'subtitle' => "Adm: {$sr->adm_no} - Class: {$className}",
            'url' => $url,
            'icon' => 'icon-user',
            'category' => $category,
        ];
    }

    /**
     * Omnipresent Global Spotlight Search (Ctrl+K / Cmd+K)
     */
    public function omniSearch(Request $request)
    {
        $user = Auth::user();
        $q = trim((string) $request->get('q', ''));
        $results = [];

        $shortcuts = $this->getRoleSpotlightShortcuts($user);

        if ($q === '') {
            return response()->json([
                'status' => 'success',
                'query' => $q,
                'count' => count($results = array_slice($shortcuts, 0, 5)),
                'results' => $results,
            ]);
        }

        $qLower = strtolower($q);
        foreach ($shortcuts as $sc) {
            if (
                str_contains(strtolower($sc['title']), $qLower)
                || str_contains(strtolower($sc['subtitle']), $qLower)
                || str_contains(strtolower($sc['category']), $qLower)
            ) {
                $results[] = $sc;
            }
        }

        $like = Qs::likeOperator();
        if ($user && Qs::userIsParent()) {
            $students = StudentRecord::with(['user', 'my_class', 'section'])
                ->where('my_parent_id', $user->id)
                ->where(function ($query) use ($q, $like) {
                    $query->where('adm_no', $like, "%{$q}%")
                        ->orWhereHas('user', function ($uq) use ($q, $like) {
                            $uq->where('name', $like, "%{$q}%");
                        });
                })
                ->take(8)
                ->get();

            foreach ($students as $sr) {
                $results[] = $this->formatStudentSearchResult($sr, 'Ward', route('my_children'), 'My Children');
            }
        } elseif ($user && !Qs::userIsStudent() && !Qs::userIsLibrarian() && !Qs::userIsSoftwareOwner()) {
            $students = StudentRecord::with(['user', 'my_class', 'section'])
                ->where(function ($query) use ($q, $like) {
                    $query->where('adm_no', $like, "%{$q}%")
                        ->orWhereHas('user', function ($uq) use ($q, $like) {
                            $uq->where('name', $like, "%{$q}%")
                               ->orWhere('email', $like, "%{$q}%");
                        });
                })
                ->take(8)
                ->get();

            foreach ($students as $sr) {
                $studentUrl = Qs::userIsAccountManager()
                    ? route('account_manager.student_management', ['search' => $sr->adm_no])
                    : (Qs::userIsAccountant()
                        ? route('accountant.student_management', ['search' => $sr->adm_no])
                        : route('students.show', Qs::hash($sr->id)));

                $results[] = $this->formatStudentSearchResult($sr, 'Student', $studentUrl, 'Students');
            }

            $classes = MyClass::where('name', $like, "%{$q}%")->take(4)->get();
            $classRoute = Qs::userIsSchoolOwner() ? route('owner.classes') : route('classes.index');
            foreach ($classes as $c) {
                $results[] = [
                    'title' => "Class: {$c->name}",
                    'subtitle' => 'View Class Roster & Sections',
                    'url' => $classRoute,
                    'icon' => 'icon-library2',
                    'category' => 'Classes',
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ]);
    }

    protected function getRoleSpotlightShortcuts($user): array
    {
        if (!$user) {
            return [];
        }

        if (Qs::userIsSoftwareOwner()) {
            return [
                ['title' => 'SaaS Command Center', 'subtitle' => 'Platform Overview & Metrics', 'url' => route('software_owner.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Organizations', 'subtitle' => 'Schools, Plans & Suspensions', 'url' => route('software_owner.organizations'), 'icon' => 'icon-office', 'category' => 'Platform'],
                ['title' => 'Platform Revenue', 'subtitle' => 'Subscriptions & Commission Settlements', 'url' => route('software_owner.revenue'), 'icon' => 'icon-cash3', 'category' => 'Finance'],
                ['title' => 'Payment Gateway', 'subtitle' => 'Razorpay & Stripe Credentials', 'url' => route('software_owner.payment_gateway'), 'icon' => 'icon-credit-card', 'category' => 'Finance'],
            ];
        }

        if (Qs::userIsParent()) {
            return [
                ['title' => 'Parent Dashboard', 'subtitle' => 'Children Overview & Updates', 'url' => route('parent.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'School Fees & Bursary', 'subtitle' => 'Payments, Invoices & Vouchers', 'url' => route('parent.fees'), 'icon' => 'icon-credit-card', 'category' => 'Finance'],
                ['title' => 'Marks & Report Cards', 'subtitle' => 'Term Examination Results', 'url' => route('parent.grades'), 'icon' => 'icon-file-text', 'category' => 'Academics'],
                ['title' => 'Attendance & Excuses', 'subtitle' => 'Daily Attendance & Leave Notes', 'url' => route('parent.attendance'), 'icon' => 'icon-check', 'category' => 'Attendance'],
                ['title' => 'Helpdesk & Support', 'subtitle' => 'Inquiries & Pastoral Support', 'url' => route('parent.support'), 'icon' => 'icon-lifebuoy', 'category' => 'Support'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        if (Qs::userIsStudent()) {
            return [
                ['title' => 'Student Dashboard', 'subtitle' => 'Academic Home', 'url' => route('student.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Grades & Marksheets', 'subtitle' => 'Subject Marks & Dossiers', 'url' => route('student.grades'), 'icon' => 'icon-file-text', 'category' => 'Academics'],
                ['title' => 'Attendance Record', 'subtitle' => 'Presence & Absence Summary', 'url' => route('student.attendance'), 'icon' => 'icon-check', 'category' => 'Attendance'],
                ['title' => 'Class Timetable', 'subtitle' => 'Period Schedules', 'url' => route('student.schedule'), 'icon' => 'icon-calendar52', 'category' => 'Scheduling'],
                ['title' => 'Homework & Assignments', 'subtitle' => 'Tasks & Submissions', 'url' => route('student.assignments'), 'icon' => 'icon-book', 'category' => 'Academics'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        if (Qs::userIsTeacher()) {
            return [
                ['title' => 'Teacher Cockpit', 'subtitle' => 'Daily Schedule & Homeroom', 'url' => route('teacher.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Mark Attendance', 'subtitle' => 'Class Roll Call & Excuses', 'url' => route('teacher.attendance'), 'icon' => 'icon-check', 'category' => 'Attendance'],
                ['title' => 'Digital Gradebook', 'subtitle' => 'Enter & Save Exam Marks', 'url' => route('teacher.gradebook'), 'icon' => 'icon-file-text', 'category' => 'Academics'],
                ['title' => 'Lesson Planner & Syllabus', 'subtitle' => 'Unit Coverage Tracking', 'url' => route('teacher.planner'), 'icon' => 'icon-book3', 'category' => 'Academics'],
                ['title' => 'Timetables', 'subtitle' => 'Period Schedules', 'url' => route('tt.index'), 'icon' => 'icon-calendar52', 'category' => 'Scheduling'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        if (Qs::userIsAccountant()) {
            return [
                ['title' => 'Bursar Portal', 'subtitle' => 'Daily Till & Collections', 'url' => route('accountant.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Collect Fees & Payments', 'subtitle' => 'Receipts & Offline Payments', 'url' => route('payments.index'), 'icon' => 'icon-credit-card', 'category' => 'Finance'],
                ['title' => 'Fee Defaulters', 'subtitle' => 'Overdue Accounts & Reminders', 'url' => route('accountant.defaulters'), 'icon' => 'icon-warning', 'category' => 'Finance'],
                ['title' => 'Daily Cash Report', 'subtitle' => 'Ledger Summary & Exports', 'url' => route('accountant.daily_report'), 'icon' => 'icon-file-text', 'category' => 'Finance'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        if (Qs::userIsPrincipal()) {
            return [
                ['title' => 'Principal Cockpit', 'subtitle' => 'Campus Command Overview', 'url' => route('principal.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Academic & Syllabus Desk', 'subtitle' => 'Syllabi, Honors & Timetables', 'url' => route('principal.academics'), 'icon' => 'icon-book3', 'category' => 'Academics'],
                ['title' => 'Faculty & Substitution', 'subtitle' => 'Roll Call & Substitute Cover', 'url' => route('principal.faculty'), 'icon' => 'icon-check', 'category' => 'Attendance'],
                ['title' => 'Approvals Desk', 'subtitle' => 'Staff Leave & Concessions', 'url' => route('principal.approvals'), 'icon' => 'icon-checkbox-checked', 'category' => 'Approvals'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        if (Qs::userIsAccountManager()) {
            return [
                ['title' => 'Credential Dashboard', 'subtitle' => 'Onboarding & Readiness', 'url' => route('account_manager.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Student Management', 'subtitle' => 'Roster, Bulk Import & Accounts', 'url' => route('account_manager.student_management'), 'icon' => 'icon-users', 'category' => 'Admissions'],
                ['title' => 'Manage Credentials', 'subtitle' => 'Passwords & Delivery', 'url' => route('account_manager.credentials'), 'icon' => 'icon-key', 'category' => 'Security'],
                ['title' => 'ID Card Studio', 'subtitle' => 'Print Student ID Badges', 'url' => route('account_manager.id_cards'), 'icon' => 'icon-vcard', 'category' => 'Identity'],
            ];
        }

        if (Qs::userIsLibrarian()) {
            return [
                ['title' => 'Librarian Desk', 'subtitle' => 'Catalog, Issues & Holds', 'url' => route('librarian.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
                ['title' => 'Book Inventory', 'subtitle' => 'Manage School Books', 'url' => route('librarian.books'), 'icon' => 'icon-books', 'category' => 'Library'],
                ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
            ];
        }

        return [
            ['title' => 'Owner Dashboard', 'subtitle' => 'School Owner Command Hub', 'url' => route('owner.dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
            ['title' => 'Financial Health', 'subtitle' => 'Collections & Concessions', 'url' => route('owner.finances'), 'icon' => 'icon-credit-card', 'category' => 'Finance'],
            ['title' => 'Academic & Staff Desk', 'subtitle' => 'Classes, Marks & Staff', 'url' => route('owner.academics'), 'icon' => 'icon-file-text', 'category' => 'Academics'],
            ['title' => 'Timetables', 'subtitle' => 'Period Schedules', 'url' => route('tt.index'), 'icon' => 'icon-calendar52', 'category' => 'Scheduling'],
            ['title' => 'School Settings', 'subtitle' => 'Branding & Session Config', 'url' => route('school.settings'), 'icon' => 'icon-gear', 'category' => 'Settings'],
            ['title' => 'School Noticeboard', 'subtitle' => 'Official Circulars & Events', 'url' => route('notices.index'), 'icon' => 'icon-megaphone', 'category' => 'Notices'],
        ];
    }
}
