@if(Auth::check())
    @php
        $currRoute = Route::currentRouteName();
    @endphp

    <nav class="lumora-mobile-dock d-md-none" aria-label="Mobile Navigation Dock">
        @if(Qs::userIsParent())
            <a href="{{ route('dashboard') }}" target="_self" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'my_children', 'parent.dashboard']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('parent.attendance') }}" target="_self" class="lumora-dock-item {{ $currRoute === 'parent.attendance' ? 'active' : '' }}">
                <i class="icon-calendar52"></i>
                <span>Attendance</span>
            </a>
            <a href="{{ route('parent.homework') }}" target="_self" class="lumora-dock-item {{ in_array($currRoute, ['parent.homework', 'parent.homework.complete']) ? 'active' : '' }}">
                <i class="icon-file-text"></i>
                <span>Homework</span>
            </a>
            <a href="{{ route('parent.grades') }}" target="_self" class="lumora-dock-item {{ in_array($currRoute, ['parent.grades', 'parent.grades.pdf', 'parent.grades.print']) ? 'active' : '' }}">
                <i class="icon-graduation2"></i>
                <span>Grades</span>
            </a>
            <a href="{{ route('parent.fees') }}" target="_self" class="lumora-dock-item {{ $currRoute === 'parent.fees' ? 'active' : '' }}">
                <i class="icon-credit-card"></i>
                <span>Fees</span>
            </a>

        @elseif(Qs::userIsTeacher())
            <a href="{{ route('teacher.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'teacher.dashboard']) ? 'active' : '' }}">
                <i class="icon-meter-fast"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('teacher.classes') }}" class="lumora-dock-item {{ $currRoute === 'teacher.classes' ? 'active' : '' }}">
                <i class="icon-users4"></i>
                <span>Roll Call</span>
            </a>
            <a href="{{ route('teacher.gradebook') }}" class="lumora-dock-item {{ in_array($currRoute, ['teacher.gradebook', 'teacher.gradebook.save']) ? 'active' : '' }}">
                <i class="icon-stats-growth"></i>
                <span>Gradebook</span>
            </a>
            <a href="{{ route('teacher.assignments') }}" class="lumora-dock-item {{ $currRoute === 'teacher.assignments' ? 'active' : '' }}">
                <i class="icon-clipboard3"></i>
                <span>Homework</span>
            </a>
            <a href="{{ route('teacher.noticeboard') }}" class="lumora-dock-item {{ $currRoute === 'teacher.noticeboard' ? 'active' : '' }}">
                <i class="icon-bell2"></i>
                <span>Notices</span>
            </a>

        @elseif(Qs::userIsStudent())
            <a href="{{ route('student.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'student.dashboard']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('student.grades') }}" class="lumora-dock-item {{ in_array($currRoute, ['student.grades', 'student.grades.pdf', 'student.grades.print']) ? 'active' : '' }}">
                <i class="icon-certificate"></i>
                <span>Marks</span>
            </a>
            <a href="{{ route('student.schedule') }}" class="lumora-dock-item {{ $currRoute === 'student.schedule' ? 'active' : '' }}">
                <i class="icon-alarm"></i>
                <span>Routine</span>
            </a>
            <a href="{{ route('student.assignments') }}" class="lumora-dock-item {{ in_array($currRoute, ['student.assignments', 'student.homework']) ? 'active' : '' }}">
                <i class="icon-pencil7"></i>
                <span>Tasks</span>
            </a>
            <a href="{{ route('student.library') }}" class="lumora-dock-item {{ $currRoute === 'student.library' ? 'active' : '' }}">
                <i class="icon-books"></i>
                <span>Library</span>
            </a>

        @elseif(Qs::userIsPrincipal())
            <a href="{{ route('principal.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'principal.dashboard']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Desk</span>
            </a>
            <a href="{{ route('principal.academics') }}" class="lumora-dock-item {{ $currRoute === 'principal.academics' ? 'active' : '' }}">
                <i class="icon-meter-fast"></i>
                <span>Academics</span>
            </a>
            <a href="{{ route('principal.approvals') }}" class="lumora-dock-item {{ $currRoute === 'principal.approvals' ? 'active' : '' }}">
                <i class="icon-stamp"></i>
                <span>Approvals</span>
            </a>
            <a href="{{ route('principal.faculty') }}" class="lumora-dock-item {{ $currRoute === 'principal.faculty' ? 'active' : '' }}">
                <i class="icon-users"></i>
                <span>Faculty</span>
            </a>
            <a href="{{ route('principal.communications') }}" class="lumora-dock-item {{ $currRoute === 'principal.communications' ? 'active' : '' }}">
                <i class="icon-megaphone"></i>
                <span>Directives</span>
            </a>

        @elseif(Qs::userIsSchoolOwner())
            <a href="{{ route('owner.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'owner.dashboard']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Executive</span>
            </a>
            <a href="{{ route('owner.finances') }}" class="lumora-dock-item {{ $currRoute === 'owner.finances' ? 'active' : '' }}">
                <i class="icon-cash3"></i>
                <span>Finances</span>
            </a>
            <a href="{{ route('owner.directives') }}" class="lumora-dock-item {{ $currRoute === 'owner.directives' ? 'active' : '' }}">
                <i class="icon-law"></i>
                <span>Directives</span>
            </a>
            <a href="{{ route('owner.campus') }}" class="lumora-dock-item {{ $currRoute === 'owner.campus' ? 'active' : '' }}">
                <i class="icon-grid6"></i>
                <span>Campus</span>
            </a>
            <a href="{{ route('owner.settings') }}" class="lumora-dock-item {{ $currRoute === 'owner.settings' ? 'active' : '' }}">
                <i class="icon-equalizer2"></i>
                <span>Settings</span>
            </a>

        @elseif(Qs::userIsAccountant())
            <a href="{{ route('accountant.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'accountant.dashboard']) ? 'active' : '' }}">
                <i class="icon-meter-fast"></i>
                <span>Ledger</span>
            </a>
            <a href="{{ route('accountant.verifications') }}" class="lumora-dock-item {{ $currRoute === 'accountant.verifications' ? 'active' : '' }}">
                <i class="icon-shield-check"></i>
                <span>Slips</span>
            </a>
            <a href="{{ route('payments.index') }}" class="lumora-dock-item {{ $currRoute === 'payments.index' ? 'active' : '' }}">
                <i class="icon-coins"></i>
                <span>Fees</span>
            </a>
            <a href="{{ route('payments.manage') }}" class="lumora-dock-item {{ $currRoute === 'payments.manage' ? 'active' : '' }}">
                <i class="icon-file-text2"></i>
                <span>Invoices</span>
            </a>
            <a href="{{ route('accountant.daily_report') }}" class="lumora-dock-item {{ $currRoute === 'accountant.daily_report' ? 'active' : '' }}">
                <i class="icon-file-stats"></i>
                <span>Reports</span>
            </a>

        @elseif(Qs::userIsSoftwareOwner())
            <a href="{{ route('software_owner.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'software_owner.dashboard']) ? 'active' : '' }}">
                <i class="icon-meter-fast"></i>
                <span>Hub</span>
            </a>
            <a href="{{ route('software_owner.organizations') }}" class="lumora-dock-item {{ $currRoute === 'software_owner.organizations' ? 'active' : '' }}">
                <i class="icon-office"></i>
                <span>Schools</span>
            </a>
            <a href="{{ route('software_owner.subscriptions') }}" class="lumora-dock-item {{ $currRoute === 'software_owner.subscriptions' ? 'active' : '' }}">
                <i class="icon-credit-card2"></i>
                <span>Plans</span>
            </a>
            <a href="{{ route('software_owner.account_managers') }}" class="lumora-dock-item {{ $currRoute === 'software_owner.account_managers' ? 'active' : '' }}">
                <i class="icon-users4"></i>
                <span>Staff</span>
            </a>
            <a href="{{ route('software_owner.audit_log') }}" class="lumora-dock-item {{ $currRoute === 'software_owner.audit_log' ? 'active' : '' }}">
                <i class="icon-history"></i>
                <span>Audit</span>
            </a>

        @elseif(Qs::userIsAccountManager())
            <a href="{{ route('account_manager.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'account_manager.dashboard']) ? 'active' : '' }}">
                <i class="icon-meter-fast"></i>
                <span>Desk</span>
            </a>
            <a href="{{ route('account_manager.student_management') }}" class="lumora-dock-item {{ str_starts_with($currRoute, 'account_manager.student_management') ? 'active' : '' }}">
                <i class="icon-graduation2"></i>
                <span>Students</span>
            </a>
            <a href="{{ route('account_manager.credentials') }}" class="lumora-dock-item {{ $currRoute === 'account_manager.credentials' ? 'active' : '' }}">
                <i class="icon-key"></i>
                <span>Credentials</span>
            </a>
            <a href="{{ route('account_manager.audit_log') }}" class="lumora-dock-item {{ $currRoute === 'account_manager.audit_log' ? 'active' : '' }}">
                <i class="icon-history"></i>
                <span>Audit</span>
            </a>
            <a href="{{ route('my_account') }}" class="lumora-dock-item {{ $currRoute === 'my_account' ? 'active' : '' }}">
                <i class="icon-user"></i>
                <span>Profile</span>
            </a>

        @elseif(Qs::userIsLibrarian())
            <a href="{{ route('librarian.dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'librarian.dashboard']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Hub</span>
            </a>
            <a href="{{ route('librarian.books') }}" class="lumora-dock-item {{ $currRoute === 'librarian.books' ? 'active' : '' }}">
                <i class="icon-books"></i>
                <span>Catalog</span>
            </a>
            <a href="{{ route('librarian.circulation') }}" class="lumora-dock-item {{ $currRoute === 'librarian.circulation' ? 'active' : '' }}">
                <i class="icon-reading"></i>
                <span>Circulation</span>
            </a>
            <a href="{{ route('my_account') }}" class="lumora-dock-item {{ $currRoute === 'my_account' ? 'active' : '' }}">
                <i class="icon-user"></i>
                <span>Profile</span>
            </a>

        @else
            <a href="{{ route('dashboard') }}" class="lumora-dock-item {{ in_array($currRoute, ['dashboard', 'home']) ? 'active' : '' }}">
                <i class="icon-home4"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('my_account') }}" class="lumora-dock-item {{ $currRoute === 'my_account' ? 'active' : '' }}">
                <i class="icon-user"></i>
                <span>Profile</span>
            </a>
        @endif
    </nav>
@endif
