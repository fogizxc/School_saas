<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta id="csrf-token" name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="Raghav Sharma — Lumora Cluster">

    <title> @yield('page_title') | {{ config('app.name') }} </title>

    @include('partials.inc_top')

    <script>
        (function () {
            try {
                var isOwner = {{ Qs::userIsSchoolOwner() ? 'true' : 'false' }};
                var isTeacher = {{ Qs::userIsTeacher() ? 'true' : 'false' }};
                var isStudent = {{ Qs::userIsStudent() ? 'true' : 'false' }};
                var isAccountant = {{ Qs::userIsAccountant() ? 'true' : 'false' }};
                var isPrincipal = {{ Qs::userIsPrincipal() ? 'true' : 'false' }};
                var key = isOwner ? 'lumora_owner_sidebar_retracted' : (isTeacher ? 'lumora_teacher_sidebar_retracted' : (isStudent ? 'lumora_student_sidebar_retracted' : (isAccountant ? 'lumora_accountant_sidebar_retracted' : (isPrincipal ? 'lumora_principal_sidebar_retracted' : 'lumora_parent_sidebar_retracted'))));
                if (localStorage.getItem(key) === 'true') {
                    document.documentElement.classList.add('sidebar-xs');
                    document.documentElement.classList.add('parent-sidebar-retracted');
                }
            } catch (e) { }
        })();
    </script>
</head>

<body class="{{ Qs::portalTheme() }} {{ in_array(Route::currentRouteName(), ['payments.invoice', 'marks.tabulation', 'marks.show', 'ttr.manage', 'ttr.show']) ? 'sidebar-xs' : '' }}">

    @if(Qs::userIsSchoolOwner() || Qs::userIsParent() || Qs::userIsStudent() || Qs::userIsTeacher() || Qs::userIsAccountant() || Qs::userIsPrincipal() || Qs::userIsAccountManager() || Qs::userIsSoftwareOwner())
        <div class="page-content">
            @include('partials.menu')
            <div class="sidebar-mobile-backdrop" id="sidebarMobileBackdrop" aria-hidden="true"></div>
            <div class="content-wrapper">
                @include('partials.top_menu')

                <div class="content lumora-main-content">
                    {{--Error Alert Area--}}
                    @if($errors->any())
                        <div class="alert alert-danger border-0 alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>

                            @foreach($errors->all() as $er)
                                <span><i class="icon-arrow-right5"></i> {{ $er }}</span> <br>
                            @endforeach

                        </div>
                    @endif
                    <div id="ajax-alert" style="display: none"></div>

                    @php
                        $urgentAlert = \App\Models\PrincipalAnnouncement::where('priority', 'urgent')
                            ->where('is_active', true)
                            ->latest()
                            ->first();
                    @endphp
                    @if($urgentAlert)
                        <div class="alert alert-danger border-0 d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm" style="background: #4E0D1B; color: #FAF6F0; border-radius: 12px; border-left: 4px solid #D5AF62;">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; border-radius: 8px; background: rgba(255,255,255,0.12);">
                                    <i class="icon-warning22 text-white font-size-lg"></i>
                                </div>
                                <div>
                                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 10px; border-radius: 4px;">HEAD OF SCHOOL DIRECTIVE</span>
                                    <strong class="font-weight-semibold text-white mr-2">{{ $urgentAlert->title }}</strong>
                                    <span class="text-white opacity-90 font-size-sm">{{ $urgentAlert->message }}</span>
                                </div>
                            </div>
                            <button type="button" class="close text-white opacity-75" data-dismiss="alert" style="outline: none;"><span>&times;</span></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>
    @elseif(Auth::check())
        @include('partials.top_menu')
        <div class="page-content">
            @include('partials.menu')
            <div class="sidebar-mobile-backdrop" id="sidebarMobileBackdrop" aria-hidden="true"></div>
            <div class="content-wrapper">
                @include('partials.header')

                <div class="content">
                    {{--Error Alert Area--}}
                    @if($errors->any())
                        <div class="alert alert-danger border-0 alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>

                            @foreach($errors->all() as $er)
                                <span><i class="icon-arrow-right5"></i> {{ $er }}</span> <br>
                            @endforeach

                        </div>
                    @endif
                    <div id="ajax-alert" style="display: none"></div>

                    @php
                        $urgentAlert = \App\Models\PrincipalAnnouncement::where('priority', 'urgent')
                            ->where('is_active', true)
                            ->latest()
                            ->first();
                    @endphp
                    @if($urgentAlert)
                        <div class="alert alert-danger border-0 d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm" style="background: #4E0D1B; color: #FAF6F0; border-radius: 12px; border-left: 4px solid #D5AF62;">
                            <div class="d-flex align-items-center">
                                <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; border-radius: 8px; background: rgba(255,255,255,0.12);">
                                    <i class="icon-warning22 text-white font-size-lg"></i>
                                </div>
                                <div>
                                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 10px; border-radius: 4px;">HEAD OF SCHOOL DIRECTIVE</span>
                                    <strong class="font-weight-semibold text-white mr-2">{{ $urgentAlert->title }}</strong>
                                    <span class="text-white opacity-90 font-size-sm">{{ $urgentAlert->message }}</span>
                                </div>
                            </div>
                            <button type="button" class="close text-white opacity-75" data-dismiss="alert" style="outline: none;"><span>&times;</span></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>
    @else
        <div class="content-wrapper p-3 p-md-4">
            @yield('content')
        </div>
    @endif

    @include('partials.mobile_dock')
    @include('partials.inc_bottom')
    @yield('scripts')
</body>

</html>