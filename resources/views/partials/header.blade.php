<div class="lumora-page-header">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
        <div>
            <!-- Breadcrumbs -->
            <ul class="lumora-breadcrumb mb-2">
                <li class="lumora-breadcrumb-item">
                    <a href="{{ route('dashboard') }}"><i class="icon-home2 mr-1"></i> Lumora</a>
                </li>
                @hasSection('page_category')
                    <li class="lumora-breadcrumb-item">@yield('page_category')</li>
                @endif
                <li class="lumora-breadcrumb-item active">@yield('page_title')</li>
            </ul>

            <!-- Page Title & Purpose Description -->
            <h1 class="lumora-page-title d-flex align-items-center mb-1">
                @yield('page_title')
            </h1>
            <p class="lumora-page-subtitle">
                @hasSection('page_description')
                    @yield('page_description')
                @else
                    Unified institutional operations and administrative management portal.
                @endif
            </p>
        </div>

        <!-- Primary Action / Contextual Buttons Area -->
        <div class="mt-3 mt-md-0 d-flex align-items-center flex-wrap">
            @yield('page_actions')

            @if(Qs::userIsSuperAdmin() && !View::hasSection('page_actions'))
                <a href="{{ route('super_admin.schools.index') }}" class="btn btn-sm btn-outline-lumora font-weight-bold ml-2">
                    <i class="icon-office mr-1"></i> All Schools
                </a>
            @elseif(Qs::userIsAdmin() && !View::hasSection('page_actions'))
                <a href="{{ route('school.settings') }}" class="btn btn-sm btn-outline-lumora font-weight-bold ml-2">
                    <i class="icon-gear mr-1"></i> School Settings
                </a>
            @endif
        </div>
    </div>
</div>
