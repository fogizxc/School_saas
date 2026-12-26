<div class="sidebar sidebar-dark sidebar-main sidebar-expand-md">


    <!-- Sidebar content -->
    <div class="sidebar-content">
        @if(Qs::userIsSoftwareOwner())
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- SOFTWARE OWNER — LUMORA PLATFORM COMMAND CENTRE SIDEBAR    -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width:100%; min-width:0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="Lumora Platform Command" style="width:44px; height:44px; min-width:44px; cursor: pointer;">
                        <img src="{{ asset('assets/images/lumora-badge-square-light.png') }}?v={{ filemtime(public_path('assets/images/lumora-badge-square-light.png')) }}" alt="Lumora" width="42" height="42" style="width:42px; height:42px; object-fit:contain; image-rendering:-webkit-optimize-contrast;">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size:13.5px; letter-spacing:-0.2px; line-height:1.25;">Lumora Platform</div>
                        <div style="font-size:10.5px; color:#D5AF62; letter-spacing:0.3px; font-weight:600; margin-top:1px;">
                            <i class="icon-stars mr-1"></i>Software Owner
                        </div>
                    </div>
                </div>
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('software_owner.dashboard') }}" class="nav-link {{ Route::is('software_owner.dashboard') ? 'active' : '' }}" data-title="Platform Command Centre">
                            <i class="icon-meter-fast"></i><span>Command Centre</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.organizations') }}" class="nav-link {{ Route::is('software_owner.organizations') ? 'active' : '' }}" data-title="Organizations">
                            <i class="icon-office"></i><span>Organizations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.onboard') }}" class="nav-link {{ Route::is('software_owner.onboard*') ? 'active' : '' }}" data-title="Onboard School">
                            <i class="icon-plus-circle2"></i><span>Onboard School</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.subscriptions') }}" class="nav-link {{ Route::is('software_owner.subscriptions') ? 'active' : '' }}" data-title="Subscriptions">
                            <i class="icon-cash3"></i><span>Subscriptions</span>
                            @php $pendingSubs = \App\Models\SubscriptionInvoice::where('status','pending')->count(); @endphp
                            @if($pendingSubs > 0)
                                <span class="badge ml-auto px-2 font-weight-bold" style="font-size:10px; background:#D5AF62; color:#10223D; border-radius:999px;">{{ $pendingSubs }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.account_managers') }}" class="nav-link {{ Route::is('software_owner.account_managers') ? 'active' : '' }}" data-title="Access &amp; Credentials">
                            <i class="icon-user-lock"></i><span>Access &amp; Credentials</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.revenue') }}" class="nav-link {{ Route::is('software_owner.revenue') ? 'active' : '' }}" data-title="Revenue Analytics">
                            <i class="icon-stats-growth2"></i><span>Revenue Analytics</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.offline_commissions') }}" class="nav-link {{ Route::is('software_owner.offline_commissions*') ? 'active' : '' }}" data-title="Offline Fee Commissions (1%)">
                            <i class="icon-coins"></i><span>Offline Fees (1%)</span>
                            @php
                                $accruedCount = \App\Models\OfflineFeeCommission::withoutGlobalScopes()->where('status', 'accrued')->count();
                            @endphp
                            @if($accruedCount > 0)
                                <span class="badge ml-auto px-2 font-weight-bold" style="font-size:10px; background:#D5AF62; color:#10223D; border-radius:999px;">{{ $accruedCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.audit_log') }}" class="nav-link {{ Route::is('software_owner.audit_log') ? 'active' : '' }}" data-title="Platform Audit Log">
                            <i class="icon-history"></i><span>Platform Audit Log</span>
                        </a>
                    </li>
                    <li class="nav-item-divider my-2" style="border-top:1px solid rgba(255,255,255,0.1);"></li>
                    <li class="nav-item">
                        <a href="{{ route('super_admin.schools.index') }}" class="nav-link {{ Route::is('super_admin.schools.*') ? 'active' : '' }}" data-title="Multi-School Directory">
                            <i class="icon-city"></i><span>Multi-School Directory</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('software_owner.payment_gateway') }}" class="nav-link {{ Route::is('software_owner.payment_gateway*') ? 'active' : '' }}" data-title="Gateway & Co-Founder Commission">
                            <i class="icon-credit-card"></i><span>Gateway &amp; Co-Founder</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('settings') }}" class="nav-link {{ Route::is('settings') || Route::is('software_owner.settings') ? 'active' : '' }}" data-title="Platform System Settings">
                            <i class="icon-gear"></i><span>Platform Settings</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Security & Settings">
                            <i class="icon-user-lock"></i><span>Security &amp; Profile</span>
                        </a>
                    </li>
                </ul>

                <!-- Software Owner Bottom Badge -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Software Platform Owner" style="background: #0D1826; border: 1px solid rgba(213, 175, 98, 0.35); color: #FAF6F0; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.18);">
                    <div class="active-class-expanded">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span style="font-size: 11px; font-weight: 600; color: #D5AF62;">Platform Command</span>
                            <i class="icon-stars text-warning" style="font-size: 12px;"></i>
                        </div>
                        <div style="font-size: 12.5px; font-weight: 600; letter-spacing: -0.2px;">Software Owner Desk</div>
                        <div style="font-size: 10px; color: #94A3B8; margin-top: 3px;">Full Platform Infrastructure</div>
                    </div>
                    <div class="active-class-mini" style="display:none;">
                        <span style="font-size:11px; font-weight:700; color:#D5AF62;">SWO</span>
                    </div>
                </div>
            </div>

        @elseif(Qs::userIsAccountManager())
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- ACCOUNT MANAGER — CREDENTIAL OPERATIONS CENTRE SIDEBAR     -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width:100%; min-width:0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="Credential Operations Centre" style="width:44px; height:44px; min-width:44px; cursor: pointer;">
                        <img src="{{ asset('assets/images/lumora-badge-square-light.png') }}?v={{ filemtime(public_path('assets/images/lumora-badge-square-light.png')) }}" alt="Lumora" width="42" height="42" style="width:42px; height:42px; object-fit:contain; image-rendering:-webkit-optimize-contrast;">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size:13.5px; letter-spacing:-0.2px; line-height:1.25;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'All Organizations' }}
                        </div>
                        <div style="font-size:10.5px; color:#D5AF62; letter-spacing:0.3px; font-weight:600; margin-top:1px;">
                            <i class="icon-lock3 mr-1"></i>Account Manager
                        </div>
                    </div>
                </div>
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('account_manager.dashboard') }}" class="nav-link {{ Route::is('account_manager.dashboard') ? 'active' : '' }}" data-title="Credential Dashboard">
                            <i class="icon-grid"></i><span>Credential Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('account_manager.credentials') }}" class="nav-link {{ Route::is('account_manager.credentials') ? 'active' : '' }}" data-title="Manage Credentials">
                            <i class="icon-users4"></i><span>Manage Credentials</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('account_manager.student_management') }}" class="nav-link {{ Route::is('account_manager.student_management*') ? 'active' : '' }}" data-title="Student Management">
                            <i class="icon-graduation2"></i><span>Student Management</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('account_manager.id_cards') }}" class="nav-link {{ Route::is('account_manager.id_cards*') || Route::is('school.id_cards*') ? 'active' : '' }}" data-title="ID Card Studio">
                            <i class="icon-vcard"></i><span>ID Card Studio</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('account_manager.nursery_intake') }}" class="nav-link {{ Route::is('account_manager.nursery_intake') ? 'active' : '' }}" data-title="Nursery Intake Desk">
                            <i class="icon-user-plus"></i><span>Nursery Intake Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('account_manager.audit_log') }}" class="nav-link {{ Route::is('account_manager.audit_log') ? 'active' : '' }}" data-title="Audit Log">
                            <i class="icon-history"></i><span>Operations Audit Log</span>
                        </a>
                    </li>
                    <li class="nav-item-divider my-2" style="border-top:1px solid rgba(255,255,255,0.1);"></li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Account & Security">
                            <i class="icon-user-lock"></i><span>Account &amp; Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Account Manager Bottom Badge -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Credential Operations Centre" style="background: #0D1826; border: 1px solid rgba(213, 175, 98, 0.35); color: #FAF6F0; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.18);">
                    <div class="active-class-expanded">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span style="font-size: 11px; font-weight: 600; color: #D5AF62;">Credential Desk</span>
                            <i class="icon-key" style="font-size: 12px; color: #D5AF62;"></i>
                        </div>
                        <div style="font-size: 12.5px; font-weight: 600; letter-spacing: -0.2px;">Account Manager Desk</div>
                        <div style="font-size: 10px; color: #94A3B8; margin-top: 3px;">Full Identity &amp; Access Authority</div>
                    </div>
                    <div class="active-class-mini" style="display:none;">
                        <span style="font-size:11px; font-weight:700; color:#D5AF62;">ACM</span>
                    </div>
                </div>
            </div>

        @elseif(Qs::userIsSchoolOwner())
            <!-- Dedicated Lumora School Owner / Proprietor Sidebar -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Proprietor Desk" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora Academy' }}
                        </div>
                        <div style="font-size: 10.5px; color: #D5AF62; letter-spacing: 0.3px; font-weight: 600; margin-top: 1px;">
                            <i class="icon-stars mr-1"></i> School Owner Desk
                        </div>
                    </div>
                </div>

                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    {{-- 1. Executive Cockpit --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.dashboard') }}" class="nav-link {{ Route::is('owner.dashboard') || (Route::is('dashboard') && Qs::userIsSchoolOwner()) ? 'active' : '' }}" data-title="Executive Cockpit">
                            <i class="icon-meter-fast"></i>
                            <span>Executive Cockpit</span>
                        </a>
                    </li>

                    {{-- 2. Classes & Sections (Primary Ownership) --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.classes') }}" class="nav-link {{ Route::is('owner.classes*') ? 'active' : '' }}" data-title="Academic Classes & Sections">
                            <i class="icon-windows2"></i>
                            <span>Classes &amp; Sections</span>
                        </a>
                    </li>

                    {{-- 3. Fee Structure Builder (Primary Ownership) --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.fee_structures') }}" class="nav-link {{ Route::is('owner.fee_structures*') ? 'active' : '' }}" data-title="Class Fee Structures">
                            <i class="icon-calculator2"></i>
                            <span>Fee Structure Builder</span>
                        </a>
                    </li>

                    {{-- 4. Financial Health & Ledger --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.finances') }}" class="nav-link {{ Route::is('owner.finances*') || Route::is('owner.audit_ledger') ? 'active' : '' }}" data-title="Financial Health">
                            <i class="icon-cash3"></i>
                            <span>Financial Health</span>
                        </a>
                    </li>

                    {{-- 4b. Daily Fee Counter Day-End Cash Handover --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.cash_handover') }}" class="nav-link {{ Route::is('owner.cash_handover*') ? 'active' : '' }}" data-title="Daily Cash Handover">
                            <i class="icon-cash"></i>
                            <span>Daily Cash Handover</span>
                        </a>
                    </li>

                    {{-- 4c. Bank & Settlement Accounts --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.payment_settings') }}" class="nav-link {{ Route::is('owner.payment_settings*') ? 'active' : '' }}" data-title="Bank & Payout Accounts">
                            <i class="icon-library2"></i>
                            <span>Bank &amp; Payout Accounts</span>
                        </a>
                    </li>

                    {{-- 5. 1% Offline Processing Fee Ledger per Student --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.offline_commission') }}" class="nav-link {{ Route::is('owner.offline_commission*') ? 'active' : '' }}" data-title="1% Offline Fee Commission Bill">
                            <i class="icon-coins"></i>
                            <span>1% Offline Fee Bill</span>
                        </a>
                    </li>

                    {{-- 5b. Academic Session Rollover Wizard --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.session_rollover') }}" class="nav-link {{ Route::is('owner.session_rollover*') ? 'active' : '' }}" data-title="Session Rollover Wizard">
                            <i class="icon-calendar52"></i>
                            <span>Session Rollover</span>
                        </a>
                    </li>

                    {{-- 6. School Settings & Profile --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.settings') }}" class="nav-link {{ Route::is('owner.settings*') ? 'active' : '' }}" data-title="School Profile & Settings">
                            <i class="icon-gear"></i>
                            <span>School Settings</span>
                        </a>
                    </li>

                    {{-- 6. Meta WhatsApp Cloud API (BYOK) --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.whatsapp_settings') }}" class="nav-link {{ Route::is('owner.whatsapp_settings*') ? 'active' : '' }}" data-title="WhatsApp Meta BYOK">
                            <i class="icon-bubbles4"></i>
                            <span>WhatsApp API (BYOK)</span>
                        </a>
                    </li>

                    {{-- 7. SaaS License & Subscription --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.subscription') }}" class="nav-link {{ Route::is('owner.subscription*') ? 'active' : '' }}" data-title="SaaS License & Subscription">
                            <i class="icon-credit-card"></i>
                            <span>SaaS License &amp; Subs</span>
                            @php
                                $curSchool = \App\Services\TenantContext::getSchool();
                                $daysLeft = $curSchool ? $curSchool->daysLeftInSubscription() : 0;
                            @endphp
                            @if($daysLeft <= 15 && $daysLeft > 0)
                                <span class="badge badge-warning ml-auto px-1 font-weight-bold" style="font-size:10px;">{{ $daysLeft }}d</span>
                            @elseif($daysLeft <= 0)
                                <span class="badge badge-danger ml-auto px-1 font-weight-bold" style="font-size:10px;">Renew</span>
                            @else
                                <span class="badge ml-auto px-1 font-weight-bold" style="font-size:10px; background: rgba(213,175,98,0.25); color:#F5D78E;">Active</span>
                            @endif
                        </a>
                    </li>

                    {{-- 7. Account & Security --}}
                    {{-- 8. Campus Academics, Dorms & Notices --}}
                    <li class="nav-item">
                        <a href="{{ route('owner.academics') }}" class="nav-link {{ Route::is('owner.academics*') ? 'active' : '' }}" data-title="Academic &amp; Faculty Oversight">
                            <i class="icon-graduation2"></i>
                            <span>Academic Oversight</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dorms.index') }}" class="nav-link {{ Route::is('dorms.*') ? 'active' : '' }}" data-title="Hostels &amp; Dormitories">
                            <i class="icon-home2"></i>
                            <span>Hostels &amp; Dormitories</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.*') ? 'active' : '' }}" data-title="School Noticeboard">
                            <i class="icon-megaphone"></i>
                            <span>Noticeboard &amp; Calendar</span>
                        </a>
                    </li>

                    {{-- 9. Account & Security --}}
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Owner Security & Settings">
                            <i class="icon-user-lock"></i>
                            <span>Account &amp; Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Executive Proprietor Badge -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Executive Authority: School Proprietor" style="background: #0D1826; border: 1px solid rgba(213, 175, 98, 0.35); color: #FAF6F0; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.18);">
                    <div class="active-class-expanded">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span style="font-size: 11px; font-weight: 600; color: #D5AF62;">Chancellor Desk</span>
                            <i class="icon-certificate text-warning" style="font-size: 12px;"></i>
                        </div>
                        <div style="font-size: 12.5px; font-weight: 600; letter-spacing: -0.2px;">Institutional Governor</div>
                        <div style="font-size: 10px; color: #94A3B8; margin-top: 3px;">Full Proprietor Oversight</div>
                    </div>
                </div>
            </div>
        @elseif(Qs::userIsParent())
            <!-- Dedicated Lumora Parents Portal Sidebar -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Inspired Academy" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}
                        </div>
                        <div style="font-size: 10.5px; color: #E8D6B5; letter-spacing: 0.3px; font-weight: 500; margin-top: 1px;">
                            Inspired Academy
                        </div>
                    </div>
                </div>

                <!-- Edge Arrow Toggle (Half inside, half outside on the header divider line; no border, no box) -->
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ Route::is('dashboard') || Route::is('home') ? 'active' : '' }}" data-title="Dashboard">
                            <i class="icon-grid"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_children') }}" class="nav-link {{ Route::is('my_children') ? 'active' : '' }}" data-title="My Children">
                            <i class="icon-users4"></i>
                            <span>My Children</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.attendance') }}" class="nav-link {{ Route::is('parent.attendance') ? 'active' : '' }}" data-title="Attendance">
                            <i class="icon-calendar2"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.grades') }}" class="nav-link {{ Route::is('parent.grades') ? 'active' : '' }}" data-title="Academics & Grades">
                            <i class="icon-graduation2"></i>
                            <span>Academics & Grades</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.reports') }}" class="nav-link {{ Route::is('parent.reports') ? 'active' : '' }}" data-title="Reports">
                            <i class="icon-file-text2"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.report_card') }}" class="nav-link {{ Route::is('parent.report_card') ? 'active' : '' }}" data-title="Terminal Report Card">
                            <i class="icon-certificate"></i>
                            <span>Report Card</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.pickup_pass') }}" class="nav-link {{ Route::is('parent.pickup_pass') ? 'active' : '' }}" data-title="Gate Pickup Pass">
                            <i class="icon-qrcode"></i>
                            <span>Gate Pickup Pass</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.promotion_certificate') }}" class="nav-link {{ Route::is('parent.promotion_certificate*') ? 'active' : '' }}" data-title="Advancement Certificate">
                            <i class="icon-medal-star"></i>
                            <span>Advancement Certificate</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.transition_kit') }}" class="nav-link {{ Route::is('parent.transition_kit*') ? 'active' : '' }}" data-title="Next Grade Transition Kit">
                            <i class="icon-stars"></i>
                            <span>Next Grade Transition</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.fees') }}" class="nav-link {{ Route::is('parent.fees') ? 'active' : '' }}" data-title="Fees & Payments">
                            <i class="icon-credit-card"></i>
                            <span>Fees & Payments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.homework') }}" class="nav-link {{ Route::is('parent.homework') ? 'active' : '' }}" data-title="Homework">
                            <i class="icon-file-text"></i>
                            <span>Homework</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.calendar') }}" class="nav-link {{ Route::is('parent.calendar') ? 'active' : '' }}" data-title="School Calendar">
                            <i class="icon-calendar52"></i>
                            <span>School Calendar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.ptm') }}" class="nav-link {{ Route::is('parent.ptm*') ? 'active' : '' }}" data-title="PTM & Teacher Chat">
                            <i class="icon-bubbles3"></i>
                            <span>PTM &amp; Teacher Connect</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('parent.support') }}" class="nav-link {{ Route::is('parent.support') ? 'active' : '' }}" data-title="Support">
                            <i class="icon-question4"></i>
                            <span>Support</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Parent Account & Security">
                            <i class="icon-user-lock"></i>
                            <span>Parent Account & Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Family / Children Enrolled Pill -->
                @php
                    $parentChildrenCount = \App\Models\StudentRecord::where('my_parent_id', Auth::user()->id)->count();
                    if ($parentChildrenCount == 0) $parentChildrenCount = 1;
                @endphp
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Parent Portal: {{ $parentChildrenCount }} {{ \Illuminate\Support\Str::plural('Child', $parentChildrenCount) }} Enrolled" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 11px; font-weight: 600; opacity: 0.9;">Family Enrolment</div>
                        <div style="font-size: 13px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">{{ $parentChildrenCount }} {{ \Illuminate\Support\Str::plural('Student', $parentChildrenCount) }} Enrolled</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 700; color: #10223D; letter-spacing: -0.3px;">FAM</span>
                    </div>
                </div>
            </div>
        @elseif(Qs::userIsStudent())
            <!-- Dedicated Lumora Student Portal Sidebar -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Inspired Academy" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}
                        </div>
                        <div style="font-size: 10.5px; color: #E8D6B5; letter-spacing: 0.3px; font-weight: 500; margin-top: 1px;">
                            Inspired Academy
                        </div>
                    </div>
                </div>

                <!-- Edge Arrow Toggle (Half inside, half outside on the header divider line; round circular badge) -->
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ Route::is('dashboard') || Route::is('student.dashboard') ? 'active' : '' }}" data-title="Dashboard">
                            <i class="icon-grid"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.classes') }}" class="nav-link {{ Route::is('student.classes') ? 'active' : '' }}" data-title="My Classes">
                            <i class="icon-users"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.assignments') }}" class="nav-link {{ Route::is('student.assignments') ? 'active' : '' }}" data-title="Assignments">
                            <i class="icon-file-text"></i>
                            <span>Assignments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.grades') }}" class="nav-link {{ Route::is('student.grades') || in_array(Route::currentRouteName(), ['marks.show', 'marks.year_selector', 'marks.year_select']) ? 'active' : '' }}" data-title="Grades & Progress">
                            <i class="icon-graduation"></i>
                            <span>Grades & Progress</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.reports') }}" class="nav-link {{ Route::is('student.reports') ? 'active' : '' }}" data-title="Reports & Records">
                            <i class="icon-file-text2"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.report_card') }}" class="nav-link {{ Route::is('student.report_card') ? 'active' : '' }}" data-title="Report Card">
                            <i class="icon-certificate"></i>
                            <span>Report Card</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.promotion_certificate') }}" class="nav-link {{ Route::is('student.promotion_certificate*') ? 'active' : '' }}" data-title="Advancement Certificate">
                            <i class="icon-medal-star"></i>
                            <span>Advancement Certificate</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.transition_kit') }}" class="nav-link {{ Route::is('student.transition_kit*') ? 'active' : '' }}" data-title="Next Grade Transition Kit">
                            <i class="icon-stars"></i>
                            <span>Next Grade Transition</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.attendance') }}" class="nav-link {{ Route::is('student.attendance') ? 'active' : '' }}" data-title="Attendance">
                            <i class="icon-calendar2"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.schedule') }}" class="nav-link {{ Route::is('student.schedule') ? 'active' : '' }}" data-title="Schedule & Calendar">
                            <i class="icon-calendar3"></i>
                            <span>Schedule & Calendar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.fees') }}" class="nav-link {{ Route::is('student.fees') ? 'active' : '' }}" data-title="Fees & Payments">
                            <i class="icon-credit-card"></i>
                            <span>Fees & Payments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.activities') }}" class="nav-link {{ Route::is('student.activities') ? 'active' : '' }}" data-title="School Activities">
                            <i class="icon-trophy3"></i>
                            <span>School Activities</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.library') }}" class="nav-link {{ Route::is('student.library') ? 'active' : '' }}" data-title="Library">
                            <i class="icon-books"></i>
                            <span>Library</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('student.support') }}" class="nav-link {{ Route::is('student.support') ? 'active' : '' }}" data-title="Support">
                            <i class="icon-help"></i>
                            <span>Support</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Student Account & Security">
                            <i class="icon-user-lock"></i>
                            <span>Account & Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Enrolled Class Pill for Student -->
                @php
                    $myStudentRecord = \App\Models\StudentRecord::where('user_id', Auth::user()->id)->with(['my_class', 'section'])->first();
                    $studentClassName = $myStudentRecord && $myStudentRecord->my_class ? $myStudentRecord->my_class->name : 'Class 5';
                    $studentSectionName = $myStudentRecord && $myStudentRecord->section ? $myStudentRecord->section->name : 'A';
                    $studentClassName = $myStudentRecord && $myStudentRecord->my_class ? $myStudentRecord->my_class->name : 'Unassigned';
                    $studentSectionName = $myStudentRecord && $myStudentRecord->section ? $myStudentRecord->section->name : '';
                @endphp
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Enrolled Class: {{ $studentClassName }} (Sec {{ $studentSectionName }})" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Enrolled Class: {{ $studentClassName }}{{ $studentSectionName ? ' (Sec ' . $studentSectionName . ')' : '' }}" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 11px; font-weight: 600; opacity: 0.9;">Enrolled Class</div>
                        <div style="font-size: 13px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">{{ $studentClassName }} - {{ $studentSectionName }}</div>
                        <div style="font-size: 13px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">{{ $studentClassName }}{{ $studentSectionName ? ' - ' . $studentSectionName : '' }}</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 700; color: #10223D; letter-spacing: -0.3px;">{{ substr($studentClassName, 0, 3) }}</span>
                    </div>
                </div>
            </div>
        @elseif(Qs::userIsTeacher())
            <!-- Dedicated Lumora Teacher Portal Sidebar (Matching Reference Image) -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Inspired Academy" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}
                        </div>
                        <div style="font-size: 10.5px; color: #E8D6B5; letter-spacing: 0.3px; font-weight: 500; margin-top: 1px;">
                            Inspired Academy
                        </div>
                    </div>
                </div>

                <!-- Edge Arrow Toggle (Half inside, half outside on the header divider line) -->
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ Route::is('dashboard') || Route::is('teacher.dashboard') ? 'active' : '' }}" data-title="Dashboard">
                            <i class="icon-home4"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.classes') }}" class="nav-link {{ Route::is('teacher.classes') ? 'active' : '' }}" data-title="My Classes">
                            <i class="icon-users4"></i>
                            <span>My Classes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.students') }}" class="nav-link {{ Route::is('teacher.students') ? 'active' : '' }}" data-title="Student Directory">
                            <i class="icon-address-book"></i>
                            <span>Student Directory</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.attendance') }}" class="nav-link {{ Route::is('teacher.attendance') ? 'active' : '' }}" data-title="Attendance Tracker">
                            <i class="icon-calendar2"></i>
                            <span>Attendance Tracker</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.gradebook') }}" class="nav-link {{ Route::is('teacher.gradebook') ? 'active' : '' }}" data-title="Gradebook & CA">
                            <i class="icon-stats-growth"></i>
                            <span>Gradebook & CA</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.assignments') }}" class="nav-link {{ Route::is('teacher.assignments') ? 'active' : '' }}" data-title="Assignments">
                            <i class="icon-clipboard3"></i>
                            <span>Assignments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.planner') }}" class="nav-link {{ Route::is('teacher.planner') ? 'active' : '' }}" data-title="Lesson Planner">
                            <i class="icon-calendar52"></i>
                            <span>Lesson Planner</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tt.index') }}" class="nav-link {{ Route::is('tt.index') || Route::is('ttr.show') ? 'active' : '' }}" data-title="Class Timetables">
                            <i class="icon-calendar3"></i>
                            <span>Class Timetables</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('marks.index') }}" class="nav-link {{ Route::is('marks.index') || Route::is('marks.manage') ? 'active' : '' }}" data-title="Exam Marks Entry">
                            <i class="icon-graduation2"></i>
                            <span>Exam Marks Entry</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.noticeboard') }}" class="nav-link {{ Route::is('teacher.noticeboard') ? 'active' : '' }}" data-title="Noticeboard">
                            <i class="icon-newspaper"></i>
                            <span>Noticeboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('teacher.ptm') }}" class="nav-link {{ Route::is('teacher.ptm*') ? 'active' : '' }}" data-title="PTM & Parent Messages">
                            <i class="icon-bubbles3"></i>
                            <span>PTM &amp; Parent Messages</span>
                        </a>
                    </li>
                    @if(Qs::teacherIsClassTeacher())
                    <li class="nav-item">
                        <a href="{{ route('teacher.thoughts') }}" class="nav-link {{ Route::is('teacher.thoughts*') ? 'active' : '' }}" data-title="Daily Class Thoughts">
                            <i class="icon-bubble-quote" style="color: #D5AF62;"></i>
                            <span>Daily Class Thoughts</span>
                            <span class="badge badge-gold ml-auto font-size-xs d-none d-md-inline-block" style="background: rgba(213, 175, 98, 0.2); color: #D5AF62; border: 1px solid rgba(213, 175, 98, 0.4); font-size: 9.5px; padding: 2px 6px;">Homeroom</span>
                        </a>
                    </li>
                    @endif
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Settings">
                            <i class="icon-cog3"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Active Class / Role Pill -->
                @if(Qs::teacherIsClassTeacher())
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Homeroom: {{ Qs::getTeacherHomeroomClass() ?? 'Grade 5-B' }}" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 11px; font-weight: 600; opacity: 0.9;">Homeroom Class</div>
                        <div style="font-size: 13.5px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">{{ Qs::getTeacherHomeroomClass() ?? 'Grade 5-B' }}</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 700; color: #10223D; letter-spacing: -0.3px;">5-B</span>
                    </div>
                </div>
                @else
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Faculty Role: Subject Teacher" style="background: rgba(255, 255, 255, 0.08); color: #FAF6F0; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.7;">Faculty Role:</div>
                        <div style="font-size: 13.5px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px; color: #E8D6B5;">Subject Teacher</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 800; color: #D5AF62;">SUBJ</span>
                    </div>
                </div>
                @endif
            </div>
        @elseif(Qs::userIsAccountant())
            <!-- Dedicated Lumora Accountant Portal Sidebar (Matching Student Panel Style) -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Inspired Academy" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}
                        </div>
                        <div style="font-size: 10.5px; color: #E8D6B5; letter-spacing: 0.3px; font-weight: 500; margin-top: 1px;">
                            Inspired Academy
                        </div>
                    </div>
                </div>

                <!-- Edge Arrow Toggle (Half inside, half outside on the header divider line) -->
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('accountant.dashboard') }}" class="nav-link {{ Route::is('accountant.dashboard') || Route::is('dashboard') ? 'active' : '' }}" data-title="Dashboard">
                            <i class="icon-grid"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.daily_report') }}" class="nav-link {{ Route::is('accountant.daily_report') ? 'active' : '' }}" data-title="Accountant Desk">
                            <i class="icon-cash3"></i>
                            <span>Accountant Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.student_management') }}" class="nav-link {{ Route::is('accountant.student_management*') ? 'active' : '' }}" data-title="Student Management">
                            <i class="icon-graduation2"></i>
                            <span>Student Management</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.verifications') }}" class="nav-link {{ Route::is('accountant.verifications') ? 'active' : '' }}" data-title="Verification Queue">
                            <i class="icon-checkmark-circle2"></i>
                            <span>Verification Queue</span>
                            @php
                                $pendingVerifCount = \App\Models\Receipt::where('status', 'pending_verification')->count();
                            @endphp
                            @if($pendingVerifCount > 0)
                                <span class="badge badge-warning ml-auto px-1 font-weight-bold" style="font-size: 10px; background: #D5AF62; color: #10223D;">{{ $pendingVerifCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.fee_publishing') }}" class="nav-link {{ Route::is('accountant.fee_publishing*') ? 'active' : '' }}" data-title="Term Fee Publishing">
                            <i class="icon-paperplane"></i>
                            <span>Term Fee Publishing</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.create') }}" class="nav-link {{ Route::is('payments.create') ? 'active' : '' }}" data-title="Create Fee Schedule">
                            <i class="icon-plus-circle2"></i>
                            <span>Create Fee Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.index') }}" class="nav-link {{ Route::is('payments.index') || Route::is('payments.edit') ? 'active' : '' }}" data-title="Fee Structures & Heads">
                            <i class="icon-coin-dollar"></i>
                            <span>Fee Structures & Heads</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.manage') }}" class="nav-link {{ Route::is('payments.manage') || Route::is('payments.invoice') || Route::is('payments.receipts') ? 'active' : '' }}" data-title="Student Invoices & Slips">
                            <i class="icon-file-text2"></i>
                            <span>Student Invoices & Slips</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.defaulters') }}" class="nav-link {{ Route::is('accountant.defaulters') ? 'active' : '' }}" data-title="Fee Defaulters & Concessions">
                            <i class="icon-cash3"></i>
                            <span>Fee Defaulters & Sibling Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.fee_rollover') }}" class="nav-link {{ Route::is('accountant.fee_rollover*') ? 'active' : '' }}" data-title="Annual Fee Rollover Desk">
                            <i class="icon-sync"></i>
                            <span>Annual Fee Rollover</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.platform_commission') }}" class="nav-link {{ Route::is('accountant.platform_commission*') ? 'active' : '' }}" data-title="1% Platform Commission">
                            <i class="icon-coins"></i>
                            <span>1% Platform Commission</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.audit_trail') }}" class="nav-link {{ Route::is('accountant.audit_trail') ? 'active' : '' }}" data-title="Financial Audit Trail">
                            <i class="icon-history"></i>
                            <span>Financial Audit Trail</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notifications.index') }}" class="nav-link {{ Route::is('notifications.index') ? 'active' : '' }}" data-title="WhatsApp Delivery Logs">
                            <i class="icon-bubble-dots4"></i>
                            <span>WhatsApp Delivery Logs</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.index') ? 'active' : '' }}" data-title="Noticeboard & Calendar">
                            <i class="icon-calendar52"></i>
                            <span>Noticeboard & Calendar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Account & Security">
                            <i class="icon-user-lock"></i>
                            <span>Account & Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Status Pill for Accountant (Matching Golden Pill in Reference Image) -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Financial Fiscal Year: {{ Qs::getSetting('current_session') }} / 100% Audit Compliance" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 11px; font-weight: 600; opacity: 0.9;">Financial Session</div>
                        <div style="font-size: 13px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">{{ Qs::getSetting('current_session') }} &bull; Active Desk</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 700; color: #10223D; letter-spacing: -0.3px;">FIN</span>
                    </div>
                </div>
            </div>
        @elseif(Qs::userIsPrincipal())
            <!-- Dedicated Lumora Head of School / Principal Portal Sidebar -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }} Inspired Academy" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25; word-break: break-word;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}
                        </div>
                        <div style="font-size: 10.5px; color: #E8D6B5; letter-spacing: 0.3px; font-weight: 500; margin-top: 1px;">
                            Head of School Desk
                        </div>
                    </div>
                </div>

                <!-- Edge Arrow Toggle (Half inside, half outside on the header divider line) -->
                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)" aria-label="Toggle Sidebar">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('principal.dashboard') }}" class="nav-link {{ Route::is('principal.dashboard') || Route::is('dashboard') ? 'active' : '' }}" data-title="Executive Cockpit">
                            <i class="icon-grid"></i>
                            <span>Executive Cockpit</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.faculty') }}" class="nav-link {{ Route::is('principal.faculty*') ? 'active' : '' }}" data-title="Faculty & Substitution Desk">
                            <i class="icon-user-tie"></i>
                            <span>Faculty & Substitution</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.performance') }}" class="nav-link {{ Route::is('principal.performance*') ? 'active' : '' }}" data-title="Scholar Dossier & Outliers">
                            <i class="icon-users"></i>
                            <span>Scholars & Outlier Radar</span>
                        </a>
                    </li>
                    <li class="nav-item nav-item-submenu {{ in_array(Route::currentRouteName(), ['students.index', 'students.list', 'students.show']) ? 'nav-item-expanded nav-item-open' : '' }}">
                        <a href="#" class="nav-link" data-title="Active Students & Class Rosters">
                            <i class="icon-address-book"></i>
                            <span>Students &amp; Class Rosters</span>
                        </a>
                        <ul class="nav nav-group-sub">
                            <li class="nav-item">
                                <a href="{{ route('students.index') }}" class="nav-link {{ Route::is('students.index') ? 'active' : '' }}">
                                    Student Directory
                                </a>
                            </li>
                            @foreach(App\Models\MyClass::orderBy('pipeline_order')->orderBy('id')->get() as $c)
                                <li class="nav-item">
                                    <a href="{{ route('students.list', $c->id) }}" class="nav-link {{ request()->is('students/list/'.$c->id) ? 'active' : '' }}">
                                        {{ $c->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.discipline') }}" class="nav-link {{ Route::is('principal.discipline*') ? 'active' : '' }}" data-title="Discipline & Fines">
                            <i class="icon-shield-notice"></i>
                            <span>Discipline & Sanction Fines</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.academics') }}" class="nav-link {{ Route::is('principal.academics') ? 'active' : '' }}" data-title="Academic Oversight & Results Gate">
                            <i class="icon-graduation2"></i>
                            <span>Academic Oversight</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.exams.index') }}" class="nav-link {{ Route::is('principal.exams*') || Route::is('exams*') ? 'active' : '' }}" data-title="Term Examinations Setup">
                            <i class="icon-file-text"></i>
                            <span>Term Examinations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('subjects.index') }}" class="nav-link {{ Route::is('subjects.*') ? 'active' : '' }}" data-title="Subjects &amp; Faculty Map">
                            <i class="icon-books"></i>
                            <span>Subjects &amp; Mapping</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('grades.index') }}" class="nav-link {{ Route::is('grades.*') ? 'active' : '' }}" data-title="Grading Scale">
                            <i class="icon-stats-bars"></i>
                            <span>Grading Scale</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tt.index') }}" class="nav-link {{ Route::is('tt.*') || Route::is('ttr.*') ? 'active' : '' }}" data-title="Class Timetables">
                            <i class="icon-calendar52"></i>
                            <span>Class Timetables</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('marks.tabulation') }}" class="nav-link {{ Route::is('marks.*') ? 'active' : '' }}" data-title="Exam Marks &amp; Tabulation">
                            <i class="icon-table2"></i>
                            <span>Marks &amp; Tabulation</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('pins.index') }}" class="nav-link {{ Route::is('pins.*') ? 'active' : '' }}" data-title="Result Access Pins">
                            <i class="icon-key"></i>
                            <span>Result Access Pins</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dorms.index') }}" class="nav-link {{ Route::is('dorms.*') ? 'active' : '' }}" data-title="Hostels &amp; Dormitories">
                            <i class="icon-home2"></i>
                            <span>Hostels &amp; Dormitories</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.*') ? 'active' : '' }}" data-title="Official Noticeboard">
                            <i class="icon-newspaper"></i>
                            <span>Noticeboard &amp; Calendar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.academics.promotions') }}" class="nav-link {{ Route::is('principal.academics.promotions*') ? 'active' : '' }}" data-title="Promotions & Grace Desk">
                            <i class="icon-stairs-up"></i>
                            <span>Promotions &amp; Grace Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.academics.moderation_radar') }}" class="nav-link {{ Route::is('principal.academics.moderation_radar*') ? 'active' : '' }}" data-title="Bell Curve Radar">
                            <i class="icon-pulse2"></i>
                            <span>Bell Curve Radar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.report_cards') }}" class="nav-link {{ Route::is('principal.report_cards*') ? 'active' : '' }}" data-title="Report Card Studio">
                            <i class="icon-certificate"></i>
                            <span>Report Card Studio</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.communications') }}" class="nav-link {{ Route::is('principal.communications*') ? 'active' : '' }}" data-title="Campus Directives & Circulars">
                            <i class="icon-megaphone"></i>
                            <span>Campus Directives</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.approvals') }}" class="nav-link {{ Route::is('principal.approvals*') ? 'active' : '' }}" data-title="Approvals Desk">
                            <i class="icon-shield-check"></i>
                            <span>Approvals Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.certificates') }}" class="nav-link {{ Route::is('principal.certificates*') ? 'active' : '' }}" data-title="Transfer & Character Certificates">
                            <i class="icon-file-check"></i>
                            <span>Transfer Certificates</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('students.transferred') }}" class="nav-link {{ Route::is('students.transferred*') ? 'active' : '' }}" data-title="Departed & Transferred Scholars">
                            <i class="icon-user-cancel"></i>
                            <span>Departed Scholars</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Executive Security">
                            <i class="icon-user-lock"></i>
                            <span>Executive Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Status Pill for Principal / Head of School (Matching Golden Pill in Reference Image) -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Office of the Principal • Executive Authority • {{ Qs::getSetting('current_session') }}" style="background: #D5AF62; color: #10223D; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.12);">
                    <div class="active-class-expanded">
                        <div style="font-size: 11px; font-weight: 600; opacity: 0.9;">Executive Authority</div>
                        <div style="font-size: 13px; font-weight: 700; letter-spacing: -0.2px; margin-top: 1px;">Head of School &bull; Active</div>
                    </div>
                    <div class="active-class-mini" style="display: none;">
                        <span style="font-size: 11px; font-weight: 700; color: #10223D; letter-spacing: -0.3px;">HEAD</span>
                    </div>
                </div>
            </div>
        @elseif(Qs::userIsLibrarian())
            <!-- Dedicated Lumora Librarian & Media Desk Sidebar -->
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="d-flex align-items-center parent-sidebar-brand-content" style="width: 100%; min-width: 0;">
                    <div class="parent-brand-logo-wrap mr-2 d-flex align-items-center justify-content-center" data-title="Library & Media Desk" style="width: 44px; height: 44px; min-width: 44px; cursor: pointer;">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="School Logo" width="42" height="42" style="width: 42px; height: 42px; object-fit: contain; image-rendering: -webkit-optimize-contrast;" onerror="this.onerror=null;this.src='{{ asset('assets/images/lumora-badge-square-light.png') }}';">
                    </div>
                    <div class="parent-sidebar-brand-text pr-2">
                        <div class="font-weight-bold text-white" style="font-size: 13.5px; letter-spacing: -0.2px; line-height: 1.25;">
                            {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora Academy' }}
                        </div>
                        <div style="font-size: 10.5px; color: #D5AF62; letter-spacing: 0.3px; font-weight: 600; margin-top: 1px;">
                            <i class="icon-books mr-1"></i> Library &amp; Media Desk
                        </div>
                    </div>
                </div>

                <button type="button" class="parent-sidebar-arrow-btn d-none d-md-flex align-items-center justify-content-center" id="parentSidebarArrowToggle" title="Toggle Sidebar (Ctrl+B)">
                    <i class="icon-arrow-left8 parent-toggle-arrow-icon"></i>
                </button>
            </div>

            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('librarian.dashboard') }}" class="nav-link {{ Route::is('librarian.dashboard') ? 'active' : '' }}" data-title="Operations Cockpit">
                            <i class="icon-meter-fast"></i>
                            <span>Library Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('librarian.books') }}" class="nav-link {{ Route::is('librarian.books*') ? 'active' : '' }}" data-title="Books Catalog">
                            <i class="icon-books"></i>
                            <span>Books Catalog</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('librarian.circulation') }}" class="nav-link {{ Route::is('librarian.circulation*') ? 'active' : '' }}" data-title="Circulation Desk">
                            <i class="icon-loop3"></i>
                            <span>Circulation Desk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.*') ? 'active' : '' }}" data-title="Noticeboard &amp; Calendar">
                            <i class="icon-calendar52"></i>
                            <span>Noticeboard &amp; Calendar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Account & Security">
                            <i class="icon-user-lock"></i>
                            <span>Account &amp; Security</span>
                        </a>
                    </li>
                </ul>

                <!-- Bottom Status Pill for Librarian -->
                <div class="teacher-active-class-pill mx-3 my-4 p-3" data-title="Library & Media Desk • Active Desk" style="background: #0D1826; border: 1px solid rgba(213, 175, 98, 0.35); color: #FAF6F0; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.18);">
                    <div class="active-class-expanded">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span style="font-size: 11px; font-weight: 600; color: #D5AF62;">Library Desk</span>
                            <i class="icon-books text-warning" style="font-size: 12px;"></i>
                        </div>
                        <div style="font-size: 12.5px; font-weight: 600; letter-spacing: -0.2px;">Media &amp; Archives</div>
                        <div style="font-size: 10px; color: #94A3B8; margin-top: 3px;">Full Catalog Access</div>
                    </div>
                </div>
            </div>
        @else
            <!-- User Profile Card -->
            <div class="sidebar-user">
                <div class="card-body p-0">
                    <div class="media align-items-center">
                        <div class="mr-3">
                            <a href="{{ route('my_account') }}">
                                <img src="{{ Auth::user()->photo ?: asset('global_assets/images/user.png') }}" width="42" height="42" class="rounded-circle" style="object-fit: cover; border: 2px solid var(--lumora-champagne-light);" alt="photo">
                            </a>
                        </div>

                        <div class="media-body">
                            <div class="media-title font-weight-bold">{{ Auth::user()->name }}</div>
                            <div class="d-flex align-items-center mt-1">
                                <span class="badge-role">{{ ucwords(str_replace('_', ' ', Auth::user()->user_type)) }}</span>
                            </div>
                        </div>

                        <div class="ml-2">
                            <a href="{{ route('my_account') }}" class="text-white-50 hover-white" title="Account Settings">
                                <i class="icon-cog3 font-size-base"></i>
                            </a>
                        </div>
                    </div>

                    <!-- School Context Tag -->
                    <div class="mt-2 pt-2 border-top border-white-10 font-size-xs text-white-50 text-truncate">
                        <i class="icon-office mr-1 text-warning"></i>
                        {{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora Platform' }}
                    </div>
            <div class="parent-sidebar-brand position-relative px-3 py-3" style="border-bottom: 1px solid rgba(255, 255, 255, 0.08);">
                <div class="parent-sidebar-brand-text">
                    <div class="font-weight-bold text-white" style="font-size: 13.5px;">{{ \App\Services\TenantContext::getSchool()->name ?? 'Lumora' }}</div>
                    <div style="font-size: 10.5px; color: #D5AF62;">{{ ucwords(str_replace('_', ' ', Auth::user()->user_type)) }}</div>
                </div>
            </div>

            <!-- Main Navigation Architecture -->
            <div class="card card-sidebar-mobile">
                <ul class="nav nav-sidebar" data-nav-type="accordion">

                    <!-- 1. OVERVIEW -->
                    <li class="nav-item-header">Overview</li>
                
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ Route::is('dashboard') || Route::is('home') ? 'active' : '' }}">
                        <i class="icon-home4"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                @if(Qs::userIsTeamAccount())
            <div class="parent-sidebar-nav-wrapper mt-2">
                <ul class="nav nav-sidebar parent-portal-nav" data-nav-type="accordion">
                    <li class="nav-item">
                        <a href="{{ route('accountant.dashboard') }}" class="nav-link {{ Route::is('accountant.dashboard') ? 'active' : '' }}">
                            <i class="icon-cash3"></i>
                            <span>Accountant Desk</span>
                        <a href="{{ route('dashboard') }}" class="nav-link {{ Route::is('dashboard') || Route::is('home') ? 'active' : '' }}">
                            <i class="icon-home4"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                @endif

                <!-- 2. PARENT & STUDENT QUICK ACCESS -->
                @if(Qs::userIsParent())
                    <li class="nav-item-header">Parent Portal</li>
                    <li class="nav-item">
                        <a href="{{ route('my_children') }}" class="nav-link {{ Route::is('my_children') ? 'active' : '' }}">
                            <i class="icon-users4"></i>
                            <span>My Children</span>
                        <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.*') ? 'active' : '' }}">
                            <i class="icon-megaphone"></i>
                            <span>Noticeboard &amp; Calendar</span>
                        </a>
                    </li>
                @endif

                <!-- 3. PEOPLE & ADMISSIONS (Admin, SuperAdmin, Teacher) -->
                @if(Qs::userIsTeamSAT())
                    <li class="nav-item-header">People & Admissions</li>

                    <li class="nav-item nav-item-submenu {{ in_array(Route::currentRouteName(), ['students.create', 'students.import.index', 'students.list', 'students.edit', 'students.show', 'students.promotion', 'students.promotion_manage', 'students.graduated', 'students.transferred']) ? 'nav-item-expanded nav-item-open' : '' }}">
                        <a href="#" class="nav-link">
                            <i class="icon-users"></i>
                            <span>Students</span>
                        </a>
                        <ul class="nav nav-group-sub">
                            @if(Qs::userIsTeamSA())
                                <li class="nav-item">
                                    <a href="{{ route('students.create') }}" class="nav-link {{ Route::is('students.create') ? 'active' : '' }}">
                                        Admit Student
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('students.import.index') }}" class="nav-link {{ Route::is('students.import.index') ? 'active' : '' }}">
                                        Bulk Onboarding (39-Col)
                                    </a>
                                </li>
                            @endif

                            {{-- Student Class Lists --}}
                            @foreach(App\Models\MyClass::orderBy('name')->get() as $c)
                                <li class="nav-item">
                                    <a href="{{ route('students.list', $c->id) }}" class="nav-link {{ request()->is('students/list/'.$c->id) ? 'active' : '' }}">
                                        {{ $c->name }}
                                    </a>
                                </li>
                            @endforeach

                            @if(Qs::userIsTeamSA())
                                <li class="nav-item">
                                    <a href="{{ route('students.promotion') }}" class="nav-link {{ Route::is('students.promotion') ? 'active' : '' }}">
                                        Promote Students
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('students.promotion_manage') }}" class="nav-link {{ Route::is('students.promotion_manage') ? 'active' : '' }}">
                                        Manage Promotions
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('students.graduated') }}" class="nav-link {{ Route::is('students.graduated') ? 'active' : '' }}">
                                        Graduated Students
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('students.transferred') }}" class="nav-link {{ Route::is('students.transferred') ? 'active' : '' }}">
                                        Departed &amp; Transferred
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </li>

                    @if(Qs::userIsTeamSA())
                        <li class="nav-item">
                            <a href="{{ route('users.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['users.index', 'users.create', 'users.edit', 'users.show']) ? 'active' : '' }}">
                                <i class="icon-user-tie"></i>
                                <span>Staff & User Accounts</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('dorms.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['dorms.index', 'dorms.create', 'dorms.edit']) ? 'active' : '' }}">
                                <i class="icon-home2"></i>
                                <span>Hostels & Dormitories</span>
                            </a>
                        </li>
                    @endif
                @endif

                <!-- 4. ACADEMIC MANAGEMENT -->
                @if(Qs::userIsAcademic() || Qs::userIsTeamSAT())
                    <li class="nav-item-header">Academic Management</li>

                    @if(Qs::userIsTeamSA())
                        <li class="nav-item">
                            <a href="{{ route('classes.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['classes.index', 'classes.edit']) ? 'active' : '' }}">
                                <i class="icon-windows2"></i>
                                <span>Classes & Grades</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('sections.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['sections.index', 'sections.edit']) ? 'active' : '' }}">
                                <i class="icon-grid"></i>
                                <span>Class Sections</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('subjects.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['subjects.index', 'subjects.edit']) ? 'active' : '' }}">
                                <i class="icon-books"></i>
                                <span>Curriculum & Subjects</span>
                            </a>
                        </li>
                    @endif

                    <li class="nav-item">
                        <a href="{{ route('tt.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['tt.index', 'ttr.edit', 'ttr.show', 'ttr.manage']) ? 'active' : '' }}">
                            <i class="icon-calendar52"></i>
                            <span>Timetables & Routines</span>
                        <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}">
                            <i class="icon-user-lock"></i>
                            <span>Security &amp; Password</span>
                        </a>
                    </li>

                    {{-- Exams & Marks --}}
                    @if(Qs::userIsTeamSAT())
                        <li class="nav-item nav-item-submenu {{ in_array(Route::currentRouteName(), ['exams.index', 'exams.edit', 'grades.index', 'grades.edit', 'marks.index', 'marks.manage', 'marks.bulk', 'marks.tabulation', 'marks.batch_fix']) ? 'nav-item-expanded nav-item-open' : '' }}">
                            <a href="#" class="nav-link">
                                <i class="icon-graduation2"></i>
                                <span>Examinations & Marks</span>
                            </a>
                            <ul class="nav nav-group-sub">
                                @if(Qs::userIsTeamSA())
                                    <li class="nav-item">
                                        <a href="{{ route('exams.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['exams.index', 'exams.edit']) ? 'active' : '' }}">
                                            Exam Schedules
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('grades.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['grades.index', 'grades.edit']) ? 'active' : '' }}">
                                            Grading Systems
                                        </a>
                                    </li>
                                @endif
                                <li class="nav-item">
                                    <a href="{{ route('marks.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['marks.index', 'marks.manage']) ? 'active' : '' }}">
                                        Marks Entry
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('marks.bulk') }}" class="nav-link {{ Route::is('marks.bulk') ? 'active' : '' }}">
                                        Marksheet Records
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('marks.tabulation') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['marks.tabulation', 'marks.print_tabulation']) ? 'active' : '' }}">
                                        Tabulation Sheets
                                    </a>
                                </li>
                                @if(Qs::userIsTeamSA())
                                    <li class="nav-item">
                                        <a href="{{ route('marks.batch_fix') }}" class="nav-link {{ Route::is('marks.batch_fix') ? 'active' : '' }}">
                                            Marks Batch Fix
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif

                <!-- 5. FEES & FINANCE (Accountant, Admin, Super Admin) -->
                @if(Qs::userIsTeamAccount())
                    <li class="nav-item-header">Fees & Finance</li>

                    <li class="nav-item">
                        <a href="{{ route('accountant.verifications') }}" class="nav-link {{ Route::is('accountant.verifications') ? 'active' : '' }}">
                            <i class="icon-checkmark-circle"></i>
                            <span>Verification Queue</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.create') }}" class="nav-link {{ Route::is('payments.create') ? 'active' : '' }}">
                            <i class="icon-plus-circle2"></i>
                            <span>Create Fee Schedule</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.index') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['payments.index', 'payments.edit', 'payments.show']) ? 'active' : '' }}">
                            <i class="icon-coin-dollar"></i>
                            <span>Fee Structures & Heads</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payments.manage') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['payments.manage', 'payments.invoice', 'payments.receipts']) ? 'active' : '' }}">
                            <i class="icon-receipt"></i>
                            <span>Student Invoices & Slips</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('accountant.audit_trail') }}" class="nav-link {{ Route::is('accountant.audit_trail') ? 'active' : '' }}">
                            <i class="icon-history"></i>
                            <span>Financial Audit Trail</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notifications.index') }}" class="nav-link {{ Route::is('notifications.index') ? 'active' : '' }}">
                            <i class="icon-bubbles4 text-success"></i>
                            <span>WhatsApp Delivery Logs</span>
                        </a>
                    </li>
                @endif

                <!-- 6. COMMUNICATION -->
                <li class="nav-item-header">Communication</li>

                <li class="nav-item">
                    <a href="{{ route('notices.index') }}" class="nav-link {{ Route::is('notices.index') ? 'active' : '' }}">
                        <i class="icon-megaphone"></i>
                        <span>Noticeboard & Calendar</span>
                    </a>
                </li>

                <!-- HEAD OF SCHOOL COCKPIT -->
                @if(Qs::userIsPrincipal())
                    <li class="nav-item-header">Head of School Cockpit</li>
                    <li class="nav-item">
                        <a href="{{ route('principal.dashboard') }}" class="nav-link {{ Route::is('principal.dashboard') ? 'active' : '' }}">
                            <i class="icon-meter-fast text-warning"></i>
                            <span>Principal's 360° Cockpit</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.communications') }}" class="nav-link {{ Route::is('principal.communications') ? 'active' : '' }}">
                            <i class="icon-megaphone text-info"></i>
                            <span>Campus Directives</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.academics') }}" class="nav-link {{ Route::is('principal.academics') ? 'active' : '' }}">
                            <i class="icon-certificate text-success"></i>
                            <span>Results Gate & Honor Roll</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('principal.approvals') }}" class="nav-link {{ Route::is('principal.approvals') ? 'active' : '' }}">
                            <i class="icon-checkbox-checked" style="color: #D5AF62;"></i>
                            <span>Approvals Desk</span>
                        </a>
                    </li>
                @endif



                <!-- 8. MY ACCOUNT -->
                <li class="nav-item-header">Account</li>

                <li class="nav-item">
                    <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}">
                        <i class="icon-user-lock"></i>
                        <span>Security & Password</span>
                    </a>
            </ul>
        </div>
                </ul>
            </div>
        @endif
    </div>
</div>
