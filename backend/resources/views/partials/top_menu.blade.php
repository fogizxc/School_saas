@php
    $isPortal = Qs::userIsSchoolOwner() || Qs::userIsParent() || Qs::userIsStudent() || Qs::userIsTeacher() || Qs::userIsAccountant() || Qs::userIsPrincipal() || Qs::userIsSoftwareOwner() || Qs::userIsAccountManager() || Qs::userIsLibrarian();
    $isTeacher = Qs::userIsTeacher();
    $headerIconColor = $isPortal ? '#4E0D1B' : '#FFFFFF';
    $navbarBg = $isPortal ? 'background: #FAF6F0; border-bottom: 1px solid rgba(78, 13, 27, 0.08);' : 'background: #10223D; border-bottom: 1px solid rgba(213, 175, 98, 0.25);';
    $navbarTheme = $isPortal ? 'navbar-light' : 'navbar-dark';
@endphp

<div class="navbar navbar-expand-md {{ $navbarTheme }} lumora-header-navbar position-relative d-flex align-items-center justify-content-between px-3" style="min-height: 70px; height: 70px; {{ $navbarBg }}">
    
    <!-- 1. EXTREME LEFT: Header Left Zone (Universal Sidebar Retract / Extract / Mobile Toggle) -->
    <div class="header-left-zone d-flex align-items-center">
        <!-- Desktop Sidebar Toggle Button (All Portals & Panels) -->
        <button type="button" class="btn btn-link p-0 d-none d-md-inline-flex align-items-center justify-content-center" id="parentNavbarToggleBtn" title="Toggle Sidebar (Ctrl+B)" style="width: 38px; height: 38px; border-radius: 8px; transition: all 0.2s; outline: none; text-decoration: none; cursor: pointer;">
            <i class="icon-paragraph-justify3" style="font-size: 21px; color: {{ $headerIconColor }};"></i>
        </button>
        <!-- Mobile Sidebar Toggle Button -->
        <button type="button" class="navbar-toggler sidebar-mobile-main-toggle d-md-none p-0 mr-2" style="border: none; outline: none; background: transparent; cursor: pointer;">
            <i class="icon-paragraph-justify3" style="font-size: 21px; color: {{ $headerIconColor }};"></i>
        </button>
    </div>

    <!-- 2. CENTER: Lumora Logo - Dark logo on light/cream background, light logo on dark background -->
    <div class="lumora-header-center-logo">
        <a href="{{ route('dashboard') }}" class="d-inline-flex align-items-center justify-content-center" title="LUMORA School Management System">
            <img src="{{ asset('assets/images/' . ($isPortal ? 'lumora-logo.png' : 'lumora-logo-light.png')) }}?v={{ filemtime(public_path('assets/images/' . ($isPortal ? 'lumora-logo.png' : 'lumora-logo-light.png'))) }}" alt="LUMORA" class="lumora-navbar-logo-img">
        </a>
    </div>

    <!-- 3. EXTREME RIGHT: Notification Bell + Monogram Avatar -->
    <div class="header-right-zone d-flex align-items-center">
        <!-- Notification Logo (Left of the circle) -->
        <a href="{{ Qs::userIsSchoolOwner() ? route('owner.dashboard') : (Qs::userIsSoftwareOwner() ? route('software_owner.dashboard') : (Qs::userIsAccountManager() ? route('account_manager.dashboard') : (Qs::userIsTeacher() ? route('teacher.noticeboard') : (Qs::userIsAccountant() ? route('accountant.verifications') : (Qs::userIsPrincipal() ? route('principal.communications') : route('notices.index')))))) }}" class="navbar-nav-link p-1 position-relative mr-2 d-inline-flex align-items-center justify-content-center" title="Notifications" style="color: {{ $headerIconColor }}; text-decoration: none;">
            <i class="icon-bell2" style="font-size: 20px; color: {{ $headerIconColor }};"></i>
            <span class="parent-notification-dot"></span>
        </a>

        <!-- Circular User Avatar Initials Monogram -->
        <div class="dropdown dropdown-user d-flex align-items-center">
            @php
                $userName = Auth::user()->name ?? 'User';
                $nameParts = explode(' ', trim($userName));
                $userInitials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                if (!$userInitials) $userInitials = 'LU';

                $customPhoto = Auth::user()->photo;
                $hasCustomPhoto = $customPhoto && !str_contains($customPhoto, 'localhost') && !str_contains($customPhoto, 'assets/images') && !str_contains($customPhoto, 'global_assets');
            @endphp

            <a href="#" class="d-inline-flex align-items-center justify-content-center p-0 rounded-circle lumora-user-avatar-trigger" data-toggle="dropdown" aria-expanded="false" title="Account / Click to Sign Out" style="outline: none; text-decoration: none;">
                @if($hasCustomPhoto)
                    <img src="{{ $customPhoto }}" class="rounded-circle lumora-avatar-img" alt="{{ Auth::user()->name }}">
                @else
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #10223D; color: #D5AF62; font-weight: 700; font-size: 13px; border: 2px solid #D5AF62; box-shadow: 0 2px 6px rgba(16,34,61,0.2);">
                        {{ $userInitials }}
                    </div>
                @endif
            </a>

            <div class="dropdown-menu dropdown-menu-right shadow-lg border-0" style="min-width: 220px; border-radius: 12px; margin-top: 10px; overflow: hidden;">
                <div class="dropdown-header text-uppercase font-size-xs text-muted font-weight-bold px-3 py-2" style="background: #F8F9FA;">
                    Signed In As
                    <div class="text-dark font-weight-bold font-size-sm mt-1 text-truncate">{{ Auth::user()->name }}</div>
                </div>
                <div class="dropdown-divider my-0"></div>

                @if(Qs::userIsStudent())
                    <a href="{{ route('student.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-grid text-muted mr-2"></i> Student Portal Dashboard
                    </a>
                @elseif(Qs::userIsParent())
                    <a href="{{ route('my_children') }}" class="dropdown-item py-2">
                        <i class="icon-users4 text-muted mr-2"></i> My Children
                    </a>
                @elseif(Qs::userIsTeacher())
                    <a href="{{ route('teacher.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-home4 text-muted mr-2"></i> Teacher Portal Dashboard
                    </a>
                    <a href="{{ route('teacher.classes') }}" class="dropdown-item py-2">
                        <i class="icon-users4 text-muted mr-2"></i> My Classes
                    </a>
                    <a href="{{ route('teacher.gradebook') }}" class="dropdown-item py-2">
                        <i class="icon-stats-growth text-muted mr-2"></i> Gradebook & CA
                    </a>
                @elseif(Qs::userIsAccountant())
                    <a href="{{ route('accountant.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-meter-fast text-muted mr-2"></i> Accountant Desk
                    </a>
                    <a href="{{ route('accountant.verifications') }}" class="dropdown-item py-2">
                        <i class="icon-shield-check text-muted mr-2"></i> Verification Queue
                    </a>
                    <a href="{{ route('payments.manage') }}" class="dropdown-item py-2">
                        <i class="icon-credit-card text-muted mr-2"></i> Student Invoices
                    </a>
                @elseif(Qs::userIsSoftwareOwner())
                    <a href="{{ route('software_owner.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-meter-fast text-primary mr-2"></i> Command Centre
                    </a>
                    <a href="{{ route('software_owner.subscriptions') }}" class="dropdown-item py-2">
                        <i class="icon-cash3 text-success mr-2"></i> Subscriptions
                    </a>
                    <a href="{{ route('software_owner.organizations') }}" class="dropdown-item py-2">
                        <i class="icon-office text-info mr-2"></i> Organizations
                    </a>
                    <a href="{{ route('software_owner.account_managers') }}" class="dropdown-item py-2">
                        <i class="icon-user-tie text-secondary mr-2"></i> Account Managers
                    </a>
                @elseif(Qs::userIsAccountManager())
                    <a href="{{ route('account_manager.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-grid text-teal mr-2"></i> Credential Dashboard
                    </a>
                    <a href="{{ route('account_manager.credentials') }}" class="dropdown-item py-2">
                        <i class="icon-key text-info mr-2"></i> Manage Credentials
                    </a>
                    <a href="{{ route('account_manager.student_management') }}" class="dropdown-item py-2">
                        <i class="icon-graduation2 text-primary mr-2"></i> Student Management
                    </a>
                    <a href="{{ route('account_manager.id_cards') }}" class="dropdown-item py-2">
                        <i class="icon-vcard text-warning mr-2"></i> ID Card Studio
                    </a>
                    <a href="{{ route('account_manager.nursery_intake') }}" class="dropdown-item py-2">
                        <i class="icon-user-plus text-success mr-2"></i> Nursery Intake
                    </a>
                    <a href="{{ route('account_manager.audit_log') }}" class="dropdown-item py-2">
                        <i class="icon-history text-muted mr-2"></i> Operations Log
                    </a>
                @elseif(Qs::userIsSchoolOwner())
                    <a href="{{ route('owner.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-meter-fast text-warning mr-2"></i> Executive Cockpit
                    </a>
                    <a href="{{ route('students.create') }}" class="dropdown-item py-2">
                        <i class="icon-user-plus text-primary mr-2"></i> Admit Student
                    <a href="{{ route('owner.classes') }}" class="dropdown-item py-2">
                        <i class="icon-books text-primary mr-2"></i> Classes &amp; Capacity
                    </a>
                    <a href="{{ route('owner.finances') }}" class="dropdown-item py-2">
                        <i class="icon-cash text-muted mr-2"></i> Financial Health
                    </a>
                    <a href="{{ route('owner.subscription') }}" class="dropdown-item py-2">
                        <i class="icon-cash3 text-success mr-2"></i> SaaS License & Subs
                    </a>
                    <a href="{{ route('school.settings') }}" class="dropdown-item py-2">
                        <i class="icon-gear text-info mr-2"></i> School Settings
                    </a>
                @elseif(Qs::userIsPrincipal())
                    <a href="{{ route('principal.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-meter-fast text-warning mr-2"></i> Principal's Cockpit
                    </a>
                    <a href="{{ route('principal.communications') }}" class="dropdown-item py-2">
                        <i class="icon-megaphone text-info mr-2"></i> Campus Directives
                    </a>
                    <a href="{{ route('principal.approvals') }}" class="dropdown-item py-2">
                        <i class="icon-checkbox-checked text-success mr-2"></i> Approvals Desk
                    </a>
                @elseif(Qs::userIsLibrarian())
                    <a href="{{ route('librarian.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-books text-info mr-2"></i> Librarian Desk
                    </a>
                    <a href="{{ route('librarian.books') }}" class="dropdown-item py-2">
                        <i class="icon-library2 text-primary mr-2"></i> Book Inventory
                    </a>
                @else
                    <a href="{{ route('users.show', Qs::hash(Auth::user()->id)) }}" class="dropdown-item py-2">
                        <i class="icon-user-tie text-muted mr-2"></i> Staff Profile
                    </a>
                @endif

                <a href="{{ route('my_account') }}" class="dropdown-item py-2">
                    <i class="icon-lock2 text-muted mr-2"></i> Security & Password
                </a>

                @if(Qs::userIsSuperAdmin())
                    <div class="dropdown-divider my-1"></div>
                    <a href="{{ route('super_admin.schools.index') }}" class="dropdown-item py-2">
                        <i class="icon-office text-warning mr-2"></i> Manage Schools
                    </a>
                    <a href="{{ route('settings') }}" class="dropdown-item py-2">
                        <i class="icon-gear text-muted mr-2"></i> System Settings
                    </a>
                @endif

                <div class="dropdown-divider my-1"></div>
                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item py-2 text-danger font-weight-bold">
                    <i class="icon-switch2 text-danger mr-2"></i> Sign Out
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</div>


