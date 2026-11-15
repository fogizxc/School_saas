<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Repositories\UserRepo;

class HomeController extends Controller
{
    protected $user;
    public function __construct(UserRepo $user)
    {
        $this->user = $user;
    }


    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function privacy_policy()
    {
        $data['app_name'] = config('app.name');
        $data['app_url'] = config('app.url');
        $data['contact_phone'] = Qs::getSetting('phone');
        return view('pages.other.privacy_policy', $data);
    }

    public function terms_of_use()
    {
        $data['app_name'] = config('app.name');
        $data['app_url'] = config('app.url');
        $data['contact_phone'] = Qs::getSetting('phone');
        return view('pages.other.terms_of_use', $data);
    }

    public function dashboard()
    {
        if (Qs::userIsStudent()) {
            return app(\App\Http\Controllers\Student\StudentDashboardController::class)->index();
        }

        if (Qs::userIsParent()) {
            return app(\App\Http\Controllers\Parent\ParentDashboardController::class)->index(request());
        }

        if (Qs::userIsTeacher()) {
            return app(\App\Http\Controllers\Teacher\TeacherDashboardController::class)->index(request());
        }

        if (Qs::userIsAccountant()) {
            return app(\App\Http\Controllers\Accountant\AccountantController::class)->dashboard();
        }

        if (Qs::userIsSoftwareOwner()) {
            return redirect()->route('software_owner.dashboard');
        }

        if (Qs::userIsAccountManager()) {
            return redirect()->route('account_manager.dashboard');
        }

        if (Qs::userIsSchoolOwner()) {
            return app(\App\Http\Controllers\SchoolOwner\SchoolOwnerDashboardController::class)->index(request());
        }

        if (Qs::userIsPrincipal()) {
            return redirect()->route('principal.dashboard');
        }

        if (Qs::userIsLibrarian()) {
            return redirect()->route('librarian.dashboard');
        }

        return redirect()->route('owner.dashboard');
    }

    /**
     * Omnipresent Global Spotlight Search (Ctrl+K / ⌘K)
     */
    public function omniSearch(\Illuminate\Http\Request $request)
    {
        $q = trim($request->get('q', ''));
        $results = [];

        // 1. System Navigation Shortcuts
        $shortcuts = [
            ['title' => 'Dashboard', 'subtitle' => 'System Command Hub', 'url' => url('/dashboard'), 'icon' => 'icon-home4', 'category' => 'Navigation'],
            ['title' => 'School Fees & Bursary', 'subtitle' => 'Payments, Invoices & Vouchers', 'url' => url('/parent/fees'), 'icon' => 'icon-credit-card', 'category' => 'Finance'],
            ['title' => 'Report Cards & Tabulations', 'subtitle' => 'Holistic Gradebook & Dossiers', 'url' => url('/marks/tabulation'), 'icon' => 'icon-file-text', 'category' => 'Academics'],
            ['title' => 'Daily Attendance Roll Call', 'subtitle' => 'Class Register & Excuses', 'url' => url('/attendance'), 'icon' => 'icon-check', 'category' => 'Attendance'],
            ['title' => 'Campus Gate Dismissal Pass', 'subtitle' => 'Security Verification QR', 'url' => url('/parent/pickup-pass/1'), 'icon' => 'icon-qrcode', 'category' => 'Security'],
            ['title' => 'Timetable & Substitution', 'subtitle' => 'Period Schedules & Cover', 'url' => url('/timetable'), 'icon' => 'icon-calendar52', 'category' => 'Scheduling'],
            ['title' => 'Helpdesk & Grievance Tickets', 'subtitle' => 'Inquiries & Pastoral Support', 'url' => url('/parent/support'), 'icon' => 'icon-lifebuoy', 'category' => 'Support'],
        ];

        if (!empty($q)) {
            $qLower = strtolower($q);
            foreach ($shortcuts as $sc) {
                if (strpos(strtolower($sc['title']), $qLower) !== false || strpos(strtolower($sc['subtitle']), $qLower) !== false || strpos(strtolower($sc['category']), $qLower) !== false) {
                    $results[] = $sc;
                }
            }

            // 2. Search Students by Name or Admission Number
            $students = \App\Models\StudentRecord::with(['user', 'my_class', 'section'])
                ->where(function ($query) use ($q) {
                    $query->where('adm_no', 'like', "%{$q}%")
                        ->orWhereHas('user', function ($uq) use ($q) {
                            $uq->where('name', 'like', "%{$q}%")
                               ->orWhere('email', 'like', "%{$q}%");
                        });
                })
                ->take(8)
                ->get();

            foreach ($students as $sr) {
                $stName = $sr->user->name ?? 'Student';
                $className = ($sr->my_class->name ?? '') . ' ' . ($sr->section->name ?? '');
                $results[] = [
                    'title' => $stName,
                    'subtitle' => "Adm: {$sr->adm_no} • Class: {$className}",
                    'url' => route('students.show', Qs::hash($sr->id)),
                    'icon' => 'icon-user',
                    'category' => 'Scholars',
                ];
            }

            // 3. Search Classes
            $classes = \App\Models\MyClass::where('name', 'like', "%{$q}%")->take(4)->get();
            foreach ($classes as $c) {
                $results[] = [
                    'title' => "Class: {$c->name}",
                    'subtitle' => 'View Class Roster & Sections',
                    'url' => route('classes.index'),
                    'icon' => 'icon-library2',
                    'category' => 'Classes',
                ];
            }
        } else {
            // Default top 5 quick actions
            $results = array_slice($shortcuts, 0, 5);
        }

        return response()->json([
            'status' => 'success',
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ]);
    }
}
