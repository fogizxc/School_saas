@php
    $isPortal = Qs::userIsSchoolOwner() || Qs::userIsParent() || Qs::userIsStudent() || Qs::userIsTeacher() || Qs::userIsAccountant() || Qs::userIsPrincipal() || Qs::userIsSoftwareOwner() || Qs::userIsAccountManager();
    $isTeacher = Qs::userIsTeacher();
    $headerIconColor = $isPortal ? '#4E0D1B' : '#FFFFFF';
    $navbarBg = $isPortal ? 'background: #FAF6F0; border-bottom: 1px solid rgba(78, 13, 27, 0.08);' : 'background: #10223D; border-bottom: 1px solid rgba(213, 175, 98, 0.25);';
    $navbarTheme = $isPortal ? 'navbar-light' : 'navbar-dark';
@endphp

<div class="navbar navbar-expand-md {{ $navbarTheme }} lumora-header-navbar position-relative d-flex align-items-center justify-content-between px-3" style="min-height: 70px; height: 70px; {{ $navbarBg }}">
    
    <!-- 1. EXTREME LEFT: Header Left Zone -->
    <div class="header-left-zone d-flex align-items-center">
        @if(!$isPortal)
            <!-- Desktop Sidebar Toggle Button for Admin/Staff only -->
            <button type="button" class="btn btn-link p-0 d-none d-md-inline-flex align-items-center justify-content-center" id="parentNavbarToggleBtn" title="Toggle Sidebar (Ctrl+B)" style="width: 38px; height: 38px; border-radius: 8px; transition: all 0.2s; outline: none; text-decoration: none;">
                <i class="icon-paragraph-justify3" style="font-size: 21px; color: {{ $headerIconColor }};"></i>
            </button>
        @endif
        <!-- Mobile Sidebar Toggle Button -->
        <button type="button" class="navbar-toggler sidebar-mobile-main-toggle d-md-none p-0 mr-2" style="border: none; outline: none; background: transparent;">
            <i class="icon-paragraph-justify3" style="font-size: 21px; color: {{ $headerIconColor }};"></i>
        </button>
    </div>

    <!-- 2. CENTER: Lumora Logo - Dark logo on light/cream background, light logo on dark background -->
    <div class="lumora-header-center-logo">
        <a href="{{ route('dashboard') }}" class="d-inline-flex align-items-center justify-content-center" title="LUMORA School Management System">
            <img src="{{ asset('assets/images/' . ($isPortal ? 'lumora-logo.png' : 'lumora-logo-light.png')) }}?v={{ filemtime(public_path('assets/images/' . ($isPortal ? 'lumora-logo.png' : 'lumora-logo-light.png'))) }}" alt="LUMORA" class="lumora-navbar-logo-img">
        </a>
    </div>

    <!-- 3. EXTREME RIGHT: Notification Bell + Circular User Avatar (Click to Logout/Account) -->
    <div class="header-right-zone d-flex align-items-center">
        <!-- Notification Logo (Left of the circle) -->
        <a href="{{ Qs::userIsSchoolOwner() ? route('owner.dashboard') : (Qs::userIsSoftwareOwner() ? route('software_owner.dashboard') : (Qs::userIsAccountManager() ? route('account_manager.dashboard') : (Qs::userIsTeacher() ? route('teacher.noticeboard') : (Qs::userIsAccountant() ? route('accountant.verifications') : (Qs::userIsPrincipal() ? route('principal.communications') : route('notices.index')))))) }}" class="navbar-nav-link p-1 position-relative mr-2 d-inline-flex align-items-center justify-content-center" title="Notifications" style="color: {{ $headerIconColor }}; text-decoration: none;">
            <i class="icon-bell2" style="font-size: 20px; color: {{ $headerIconColor }};"></i>
            <span class="parent-notification-dot"></span>
        </a>

        <!-- Circular User Avatar Photo (Photo in that circle only; click to logout/menu) -->
        <div class="dropdown dropdown-user d-flex align-items-center">
            @php
                $userPhoto = Auth::user()->photo;
                if (!$userPhoto || str_contains($userPhoto, 'localhost')) {
                    if (Qs::userIsSchoolOwner()) {
                        $userPhoto = asset('assets/images/principal-vance.jpg');
                    } elseif (Qs::userIsSoftwareOwner()) {
                        $userPhoto = asset('assets/images/principal-vance.jpg');
                    } elseif (Qs::userIsAccountManager()) {
                        $userPhoto = asset('assets/images/parent-sarah.jpg');
                    } elseif (Qs::userIsParent()) {
                        $userPhoto = asset('assets/images/parent-sarah.jpg');
                    } elseif (Qs::userIsStudent()) {
                        $userPhoto = asset('assets/images/student-leo.jpg');
                    } elseif (Qs::userIsTeacher()) {
                        $userPhoto = asset('assets/images/teacher-davis.jpg');
                    } elseif (Qs::userIsAccountant()) {
                        $userPhoto = asset('assets/images/parent-sarah.jpg');
                    } elseif (Qs::userIsPrincipal()) {
                        $userPhoto = asset('assets/images/principal-vance.jpg');
                    } else {
                        $userPhoto = asset('global_assets/images/user.png');
                    }
                }
            @endphp

            <a href="#" class="d-inline-flex align-items-center justify-content-center p-0 rounded-circle lumora-user-avatar-trigger" data-toggle="dropdown" aria-expanded="false" title="Account / Click to Sign Out" style="outline: none; text-decoration: none;">
                <img src="{{ $userPhoto }}" class="rounded-circle lumora-avatar-img" alt="{{ Auth::user()->name }}">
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
                    <a href="{{ route('account_manager.audit_log') }}" class="dropdown-item py-2">
                        <i class="icon-history text-muted mr-2"></i> Operations Log
                    </a>
                @elseif(Qs::userIsSchoolOwner())
                    <a href="{{ route('owner.dashboard') }}" class="dropdown-item py-2">
                        <i class="icon-meter-fast text-warning mr-2"></i> Executive Cockpit
                    </a>
                    <a href="{{ route('students.create') }}" class="dropdown-item py-2">
                        <i class="icon-user-plus text-primary mr-2"></i> Admit Student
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
                        <i class="icon-megaphone text-info mr-2"></i> Directives & Inquiries
                    </a>
                    <a href="{{ route('principal.approvals') }}" class="dropdown-item py-2">
                        <i class="icon-checkbox-checked text-success mr-2"></i> Approvals Desk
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

<!-- ==========================================================================
     Lumora Global Quick Search / Command Spotlight Modal (⌘K / Ctrl+K)
     ========================================================================== -->
<div class="modal fade" id="lumoraQuickSearchModal" tabindex="-1" role="dialog" aria-labelledby="lumoraQuickSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow-lg border-0" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header border-0 pb-0" style="background: var(--lumora-navy); padding: 1.25rem 1.5rem;">
                <div class="d-flex align-items-center w-100">
                    <i class="icon-search4 mr-2 text-warning font-size-lg"></i>
                    <input type="text" id="lumoraGlobalQuickInput" class="form-control border-0 text-white font-weight-semibold" 
                           placeholder="Jump to any module, class, student, or finance tool... (e.g. 'admit', 'marks', 'fees', 'classes')" 
                           style="background: transparent; font-size: 15px; box-shadow: none; outline: none;" autofocus>
                    <span class="badge badge-light text-muted d-none d-sm-inline-block font-size-xs px-2 py-1 ml-2" style="border-radius: 4px;">ESC to close</span>
                </div>
            </div>
            <div class="modal-body p-3" style="background: #FAF7F2; max-height: 480px; overflow-y: auto;">
                <div id="lumoraQuickSearchResults">
                    <!-- Academic Management -->
                    <div class="lumora-search-category mb-3">
                        <div class="text-uppercase font-size-xs text-muted font-weight-bold px-2 mb-2" style="letter-spacing: 0.5px;">Academic Structure & Exams</div>
                        <div class="list-group list-group-flush rounded bg-white shadow-sm">
                            <a href="{{ route('classes.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-windows2 text-primary mr-2"></i><strong>Classes & Grades</strong> <span class="text-muted font-size-xs ml-2">Academic level management</span></div>
                                <span class="badge badge-light text-muted">Academic</span>
                            </a>
                            <a href="{{ route('sections.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-grid52 text-info mr-2"></i><strong>Class Sections</strong> <span class="text-muted font-size-xs ml-2">Arms and divisions</span></div>
                                <span class="badge badge-light text-muted">Academic</span>
                            </a>
                            <a href="{{ route('subjects.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-books text-success mr-2"></i><strong>Curriculum & Subjects</strong> <span class="text-muted font-size-xs ml-2">Course allocations & teachers</span></div>
                                <span class="badge badge-light text-muted">Academic</span>
                            </a>
                            <a href="{{ route('tt.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-calendar3 text-warning mr-2"></i><strong>Timetables & Routines</strong> <span class="text-muted font-size-xs ml-2">Weekly period schedules</span></div>
                                <span class="badge badge-light text-muted">Academic</span>
                            </a>
                            <a href="{{ route('marks.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-check text-danger mr-2"></i><strong>Examinations & Marks</strong> <span class="text-muted font-size-xs ml-2">Result records & grading</span></div>
                                <span class="badge badge-light text-muted">Academic</span>
                            </a>
                        </div>
                    </div>

                    <!-- People & Admissions -->
                    <div class="lumora-search-category mb-3">
                        <div class="text-uppercase font-size-xs text-muted font-weight-bold px-2 mb-2" style="letter-spacing: 0.5px;">People & Admissions</div>
                        <div class="list-group list-group-flush rounded bg-white shadow-sm">
                            <a href="{{ route('students.create') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-user-plus text-success mr-2"></i><strong>Admit Student (Single)</strong> <span class="text-muted font-size-xs ml-2">Multi-step registration</span></div>
                                <span class="badge badge-light text-muted">Admissions</span>
                            </a>
                            <a href="{{ route('students.import.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-file-spreadsheet text-success mr-2"></i><strong>39-Column Bulk Student Import</strong> <span class="text-muted font-size-xs ml-2">CSV / Excel batch roster</span></div>
                                <span class="badge badge-light text-muted">Admissions</span>
                            </a>
                            <a href="{{ route('users.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-users4 text-primary mr-2"></i><strong>Staff & User Directory</strong> <span class="text-muted font-size-xs ml-2">Teachers, accountants, admins</span></div>
                                <span class="badge badge-light text-muted">People</span>
                            </a>
                        </div>
                    </div>

                    <!-- Fees & Finance -->
                    <div class="lumora-search-category mb-3">
                        <div class="text-uppercase font-size-xs text-muted font-weight-bold px-2 mb-2" style="letter-spacing: 0.5px;">Fees & Finance</div>
                        <div class="list-group list-group-flush rounded bg-white shadow-sm">
                            <a href="{{ route('accountant.verifications') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-checkbox-checked text-warning mr-2"></i><strong>Offline Bank Slip Verification</strong> <span class="text-muted font-size-xs ml-2">Review pending parent slips</span></div>
                                <span class="badge badge-light text-muted">Finance</span>
                            </a>
                            <a href="{{ route('payments.create') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-plus-circle2 text-success mr-2"></i><strong>Create Fee Schedule</strong> <span class="text-muted font-size-xs ml-2">Instalments & fee heads</span></div>
                                <span class="badge badge-light text-muted">Finance</span>
                            </a>
                            <a href="{{ route('payments.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-coins text-info mr-2"></i><strong>Fee Structures & Invoices</strong> <span class="text-muted font-size-xs ml-2">Payment slips & receipts</span></div>
                                <span class="badge badge-light text-muted">Finance</span>
                            </a>
                            <a href="{{ route('accountant.audit_trail') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-history text-secondary mr-2"></i><strong>Financial Audit Trail</strong> <span class="text-muted font-size-xs ml-2">Immutable fee transaction log</span></div>
                                <span class="badge badge-light text-muted">Finance</span>
                            </a>
                        </div>
                    </div>

                    <!-- Portals & Academic Collaboration -->
                    <div class="lumora-search-category mb-3">
                        <div class="text-uppercase font-size-xs text-muted font-weight-bold px-2 mb-2" style="letter-spacing: 0.5px;">Portals & Cross-Panel Collaboration</div>
                        <div class="list-group list-group-flush rounded bg-white shadow-sm">
                            <a href="{{ route('teacher.assignments') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-clipboard3 text-danger mr-2"></i><strong>Homework, Assignments & Grading</strong> <span class="text-muted font-size-xs ml-2">Teacher & student live desk</span></div>
                                <span class="badge badge-light text-muted">Teacher / Student</span>
                            </a>
                            <a href="{{ route('teacher.attendance') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-calendar52 text-primary mr-2"></i><strong>Attendance Excuses & Medical Notes</strong> <span class="text-muted font-size-xs ml-2">Parent/student leave review</span></div>
                                <span class="badge badge-light text-muted">Teacher / Parent</span>
                            </a>
                            <a href="{{ route('teacher.communications') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-bubbles4 text-success mr-2"></i><strong>Parent-Teacher Direct Messages</strong> <span class="text-muted font-size-xs ml-2">Direct homeroom communications</span></div>
                                <span class="badge badge-light text-muted">Teacher / Parent</span>
                            </a>
                            <a href="{{ route('accountant.dashboard') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-meter-fast text-warning mr-2"></i><strong>Accountant Desk & Till Reconciliation</strong> <span class="text-muted font-size-xs ml-2">Defaulters & Exam Clearance</span></div>
                                <span class="badge badge-light text-muted">Accountant</span>
                            </a>
                            <a href="{{ route('principal.dashboard') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-shield-check text-warning mr-2"></i><strong>Principal's 360° Cockpit</strong> <span class="text-muted font-size-xs ml-2">Head of School executive command</span></div>
                                <span class="badge badge-light text-muted">Principal</span>
                            </a>
                            <a href="{{ route('principal.communications') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-megaphone text-info mr-2"></i><strong>Executive Directives & Parent Dialogue</strong> <span class="text-muted font-size-xs ml-2">Broadcast sealed memos & office hours</span></div>
                                <span class="badge badge-light text-muted">Principal</span>
                            </a>
                            <a href="{{ route('principal.academics') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-certificate text-success mr-2"></i><strong>Results Gate & Golden Honor Roll</strong> <span class="text-muted font-size-xs ml-2">Authorize report cards & issue distinctions</span></div>
                                <span class="badge badge-light text-muted">Principal</span>
                            </a>
                        </div>
                    </div>

                    <!-- Communication & Settings -->
                    <div class="lumora-search-category mb-2">
                        <div class="text-uppercase font-size-xs text-muted font-weight-bold px-2 mb-2" style="letter-spacing: 0.5px;">Communication & System</div>
                        <div class="list-group list-group-flush rounded bg-white shadow-sm">
                            <a href="{{ route('notices.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-megaphone text-warning mr-2"></i><strong>School Noticeboard & Calendar</strong> <span class="text-muted font-size-xs ml-2">Announcements & circulars</span></div>
                                <span class="badge badge-light text-muted">Notices</span>
                            </a>
                            <a href="{{ route('my_account') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-lock2 text-primary mr-2"></i><strong>Security & Password</strong> <span class="text-muted font-size-xs ml-2">Credentials & 2FA</span></div>
                                <span class="badge badge-light text-muted">Account</span>
                            </a>
                            @if(Qs::userIsSuperAdmin())
                            <a href="{{ route('super_admin.schools.index') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-office text-warning mr-2"></i><strong>Platform Schools Directory</strong> <span class="text-muted font-size-xs ml-2">Multi-school tenant oversight</span></div>
                                <span class="badge badge-light text-muted">Super Admin</span>
                            </a>
                            <a href="{{ route('settings') }}" class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center justify-content-between lumora-search-item">
                                <div><i class="icon-gear text-secondary mr-2"></i><strong>System Settings</strong> <span class="text-muted font-size-xs ml-2">Platform configuration</span></div>
                                <span class="badge badge-light text-muted">Super Admin</span>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

                <div id="lumoraNoSearchResults" class="text-center py-4 d-none">
                    <i class="icon-search4 text-muted font-size-lg mb-2"></i>
                    <p class="text-muted font-size-sm mb-0">No matching school modules found. Try keywords like <code>admit</code>, <code>class</code>, <code>fees</code>, or <code>marks</code>.</p>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 border-0 d-flex justify-content-between align-items-center" style="background: #FAF7F2; border-top: 1px solid var(--lumora-grey) !important;">
                <div class="font-size-xs text-muted">
                    <span class="mr-2"><kbd class="bg-white text-dark border">↑</kbd> <kbd class="bg-white text-dark border">↓</kbd> navigate</span>
                    <span><kbd class="bg-white text-dark border">Enter</kbd> select</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Keyboard shortcut handler: ⌘K or Ctrl+K or /
    document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            $('#lumoraQuickSearchModal').modal('show');
        }
    });

    $('#lumoraQuickSearchModal').on('shown.bs.modal', function () {
        $('#lumoraGlobalQuickInput').trigger('focus').val('');
        filterLumoraQuickLinks('');
    });

    // Real-time live filtering
    $('#lumoraGlobalQuickInput').on('input', function () {
        var query = $(this).val().toLowerCase().trim();
        filterLumoraQuickLinks(query);
    });

    function filterLumoraQuickLinks(query) {
        var matchCount = 0;
        $('.lumora-search-item').each(function () {
            var text = $(this).text().toLowerCase();
            if (query === '' || text.indexOf(query) !== -1) {
                $(this).removeClass('d-none');
                matchCount++;
            } else {
                $(this).addClass('d-none');
            }
        });

        // Hide/show categories based on whether children are visible
        $('.lumora-search-category').each(function () {
            var visibleItems = $(this).find('.lumora-search-item:not(.d-none)').length;
            if (visibleItems === 0) {
                $(this).addClass('d-none');
            } else {
                $(this).removeClass('d-none');
            }
        });

        if (matchCount === 0 && query !== '') {
            $('#lumoraNoSearchResults').removeClass('d-none');
        } else {
            $('#lumoraNoSearchResults').addClass('d-none');
        }
    }
});
</script>
