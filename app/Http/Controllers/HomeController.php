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
}
