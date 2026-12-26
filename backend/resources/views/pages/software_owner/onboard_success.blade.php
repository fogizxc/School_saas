@extends('layouts.master')
@section('page_title', 'Institution Provisioning Success & Credentials Dispatch')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Floating Toast Feedback --}}
    <div id="lumoraToastContainer" class="lumora-toast-container"></div>

    <!-- Success Celebration Banner -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; background: #10223D; color: #FAF6F0; overflow: hidden;">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 20px;">
                    <div style="width: 64px; height: 64px; border-radius: 16px; background: rgba(213, 175, 98, 0.2); border: 2px solid #D5AF62; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #D5AF62;">
                        <i class="icon-checkmark-circle2"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: #10B981; color: #FFFFFF; border-radius: 6px;">PROVISIONED SUCCESSFULLY</span>
                            <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(213, 175, 98, 0.3); color: #D5AF62; border: 1px solid #D5AF62; border-radius: 6px;">CODE: {{ $school->code }}</span>
                            <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(255, 255, 255, 0.15); color: #FAF6F0; border-radius: 6px; text-transform: uppercase;">{{ $school->subscription_plan }} PLAN</span>
                        </div>
                        <h2 class="font-weight-bold mb-1 mt-2" style="font-size: 26px; color: #FAF6F0; letter-spacing: -0.5px;">
                            {{ $school->name }}
                        </h2>
                        <p class="mb-0 text-white-50 font-size-sm">
                            <i class="icon-location4 mr-1 text-warning"></i> {{ $school->city ?? '' }}{{ $school->city && $school->state ? ', ' : '' }}{{ $school->state ?? 'India' }} &bull; 
                            <i class="icon-calendar mr-1 text-warning"></i> Session {{ $school->current_session }} &bull; 
                            <i class="icon-shield-check mr-1 text-warning"></i> Sovereign Tenancy Isolated
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                    <a href="{{ route('super_admin.schools.switch', $school->id) }}" class="btn btn-warning font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13.5px;">
                        <i class="icon-enter3 mr-1"></i> Enter School Workspace
                    </a>
                    <a href="{{ route('software_owner.organizations') }}" class="btn btn-outline-light font-weight-bold px-3 py-2" style="border-radius: 10px; font-size: 13px;">
                        <i class="icon-office mr-1"></i> Organizations
                    </a>
                    <a href="{{ route('software_owner.onboard') }}" class="btn btn-outline-light font-weight-bold px-3 py-2" style="border-radius: 10px; font-size: 13px;">
                        <i class="icon-plus2 mr-1"></i> Onboard Another
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- DUAL CREDENTIALS CARDS -->
    <div class="row mb-4">
        {{-- 1. School Owner (Proprietor) Credential Card --}}
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 14px; border: 1.5px solid #D5AF62; overflow: hidden;">
                <div class="card-header py-3 px-4" style="background: #FFFDF8; border-bottom: 1.5px solid #D5AF62;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(213, 175, 98, 0.2); border: 1px solid #D5AF62; display: flex; align-items: center; justify-content: center; color: #762E42; font-size: 16px;">
                                <i class="icon-certificate"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 14.5px;">School Owner (Proprietor)</h6>
                                <span class="badge badge-light-blue" style="font-size: 10.5px;">Executive Governance Clearance</span>
                            </div>
                        </div>
                        <span class="badge px-2 py-1" style="background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7; font-size: 11px;">Active</span>
                    </div>
                </div>
                <div class="card-body p-4" style="background: #FFFFFF;">
                    <div class="mb-3">
                        <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Full Name</div>
                        <div style="font-size: 15px; font-weight: 700; color: #10223D;">{{ $schoolOwner->name }}</div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Login Email</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs" onclick="copyToClipboard('{{ $schoolOwner->email }}', 'Owner Email')">
                                <i class="icon-copy3 mr-1"></i> Copy
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #10223D; font-family: monospace;">
                            {{ $schoolOwner->email }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Username</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs" onclick="copyToClipboard('{{ $schoolOwner->username }}', 'Owner Username')">
                                <i class="icon-copy3 mr-1"></i> Copy
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #10223D; font-family: monospace;">
                            {{ $schoolOwner->username }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Initial Password</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs text-danger font-weight-bold" onclick="copyToClipboard('{{ $schoolOwnerPassword }}', 'Owner Password')">
                                <i class="icon-copy3 mr-1"></i> Copy Password
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm d-flex justify-content-between align-items-center" style="background: #FFFDF8; border: 1.5px solid #D5AF62; color: #762E42; font-family: monospace;">
                            <span id="so_pass_display">{{ $schoolOwnerPassword }}</span>
                            <i class="icon-eye ml-2 text-muted" style="cursor: pointer;" onclick="togglePassMask('so_pass_display', '{{ $schoolOwnerPassword }}')"></i>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 font-size-xs text-muted" style="border-top: 1px dashed #ECE4D8;">
                        <span>Contact: <strong>{{ $schoolOwner->phone ?: 'Not provided' }}</strong></span>
                        <span>Portal: <code>{{ $loginUrl }}</code></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Account Manager (Bursar) Credential Card --}}
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm" style="border-radius: 14px; border: 1.5px solid #4E0D1B; overflow: hidden;">
                <div class="card-header py-3 px-4" style="background: #FFFDF8; border-bottom: 1.5px solid #4E0D1B;">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(78, 13, 27, 0.1); border: 1px solid #4E0D1B; display: flex; align-items: center; justify-content: center; color: #4E0D1B; font-size: 16px;">
                                <i class="icon-user-lock"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 14.5px;">Account Manager (Bursar)</h6>
                                <span class="badge" style="background: rgba(78, 13, 27, 0.1); color: #4E0D1B; font-size: 10.5px;">Campus Operations &amp; Fee Hub</span>
                            </div>
                        </div>
                        <span class="badge px-2 py-1" style="background: #E8F5E9; color: #1B5E20; border: 1px solid #A5D6A7; font-size: 11px;">Active</span>
                    </div>
                </div>
                <div class="card-body p-4" style="background: #FFFFFF;">
                    <div class="mb-3">
                        <div style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Full Name</div>
                        <div style="font-size: 15px; font-weight: 700; color: #10223D;">{{ $accountManager->name }}</div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Login Email</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs" onclick="copyToClipboard('{{ $accountManager->email }}', 'Manager Email')">
                                <i class="icon-copy3 mr-1"></i> Copy
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #10223D; font-family: monospace;">
                            {{ $accountManager->email }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Username</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs" onclick="copyToClipboard('{{ $accountManager->username }}', 'Manager Username')">
                                <i class="icon-copy3 mr-1"></i> Copy
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm" style="background: #F8FAFC; border: 1px solid #E2E8F0; color: #10223D; font-family: monospace;">
                            {{ $accountManager->username }}
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 11px; font-weight: 700; color: #8C7863; text-transform: uppercase;">Initial Password</span>
                            <button type="button" class="btn btn-link p-0 font-size-xs text-danger font-weight-bold" onclick="copyToClipboard('{{ $accountManagerPassword }}', 'Manager Password')">
                                <i class="icon-copy3 mr-1"></i> Copy Password
                            </button>
                        </div>
                        <div class="p-2 rounded mt-1 font-weight-bold font-size-sm d-flex justify-content-between align-items-center" style="background: #FFFDF8; border: 1.5px solid #4E0D1B; color: #4E0D1B; font-family: monospace;">
                            <span id="am_pass_display">{{ $accountManagerPassword }}</span>
                            <i class="icon-eye ml-2 text-muted" style="cursor: pointer;" onclick="togglePassMask('am_pass_display', '{{ $accountManagerPassword }}')"></i>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 font-size-xs text-muted" style="border-top: 1px dashed #ECE4D8;">
                        <span>Contact: <strong>{{ $accountManager->phone ?: 'Not provided' }}</strong></span>
                        <span>Portal: <code>{{ $loginUrl }}</code></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═════════════════════════════════════════════════════════════════ -->
    <!-- AUTOMATED EMAIL DRAFT & DISPATCH DESK                             -->
    <!-- ═════════════════════════════════════════════════════════════════ -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; overflow: hidden; border: 1px solid #ECE4D8;">
        <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between flex-wrap" style="background: #10223D; color: #FAF6F0; border-bottom: 2px solid #D5AF62; gap: 12px;">
            <div class="d-flex align-items-center" style="gap: 10px;">
                <i class="icon-envelop5 text-warning" style="font-size: 20px;"></i>
                <div>
                    <h5 class="mb-0 font-weight-bold" style="font-size: 16px; color: #FAF6F0;">
                        Official Institutional Credentials Email Dispatch
                    </h5>
                    <span class="text-white-50 font-size-xs">Automated executive notification drafted for {{ $schoolOwner->email }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                @if($emailDispatched)
                    <span class="badge px-3 py-2 font-weight-bold" style="background: #10B981; color: #FFFFFF; border-radius: 8px; font-size: 12px;">
                        <i class="icon-checkmark4 mr-1"></i> Email Dispatched Directly via SMTP
                    </span>
                @else
                    <span class="badge px-3 py-2 font-weight-bold" style="background: #F59E0B; color: #FFFFFF; border-radius: 8px; font-size: 12px;">
                        <i class="icon-file-text2 mr-1"></i> Draft Compiled (Ready for 1-Click Send)
                    </span>
                @endif
                <button type="button" class="btn btn-warning font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 8px; font-size: 13px;" onclick="copyDraftEmail()">
                    <i class="icon-copy3 mr-1"></i> Copy Email Draft
                </button>
                <a href="mailto:{{ $schoolOwner->email }}?subject={{ rawurlencode('Welcome to Lumora: Sovereign Credentials for ' . $school->name) }}&body={{ rawurlencode($emailDraftText) }}" class="btn btn-outline-light font-weight-bold px-3 py-2" style="border-radius: 8px; font-size: 13px;">
                    <i class="icon-paperplane mr-1"></i> Open in Mail Client
                </a>
            </div>
        </div>

        <div class="card-body p-4" style="background: #FAF6F0;">
            <div class="alert alert-light p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap" style="background: #FFFFFF; border: 1px solid #ECE4D8; border-radius: 10px; gap: 12px;">
                <div>
                    <div class="font-size-xs font-weight-bold text-muted text-uppercase">Email Recipient</div>
                    <div class="font-weight-bold" style="color: #10223D; font-size: 14px;">{{ $schoolOwner->name }} &lt;{{ $schoolOwner->email }}&gt;</div>
                </div>
                <div>
                    <div class="font-size-xs font-weight-bold text-muted text-uppercase">Email Subject</div>
                    <div class="font-weight-semibold" style="color: #10223D; font-size: 13.5px;">Welcome to Lumora: Sovereign Credentials for {{ $school->name }}</div>
                </div>
                <div>
                    <div class="font-size-xs font-weight-bold text-muted text-uppercase">Target Platform Login</div>
                    <div class="font-weight-semibold text-primary font-size-sm">{{ $loginUrl }}</div>
                </div>
            </div>

            <!-- Email Draft Preview Container -->
            <div class="position-relative">
                <textarea id="rawEmailDraftText" class="form-control" rows="18" readonly style="font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 12.5px; background: #FFFFFF; border-radius: 10px; color: #1E293B; line-height: 1.55; padding: 18px; border: 1.5px solid #CBD5E1;">{{ $emailDraftText }}</textarea>
                <button type="button" onclick="copyDraftEmail()" class="btn btn-sm btn-navy-teacher font-weight-bold shadow-sm" style="position: absolute; top: 12px; right: 26px; border-radius: 6px; font-size: 12px;">
                    <i class="icon-copy3 mr-1 text-warning"></i> Copy Draft
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    function showLumoraToast(msg) {
        var container = document.getElementById('lumoraToastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'lumora-toast';
        toast.innerHTML = '<i class="icon-checkmark4 text-warning mr-2"></i> ' + msg;
        container.appendChild(toast);
        setTimeout(function() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function() { toast.remove(); }, 300);
        }, 2800);
    }

    function copyToClipboard(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(function() {
            showLumoraToast(label + ' copied to clipboard!');
        }).catch(function() {
            showLumoraToast('Copied: ' + text);
        });
    }

    function copyDraftEmail() {
        var textarea = document.getElementById('rawEmailDraftText');
        if (!textarea) return;
        textarea.select();
        navigator.clipboard.writeText(textarea.value).then(function() {
            showLumoraToast('Complete credentials email copied to clipboard!');
        }).catch(function() {
            document.execCommand('copy');
            showLumoraToast('Complete credentials email copied!');
        });
    }

    function togglePassMask(elementId, plainPass) {
        var el = document.getElementById(elementId);
        if (el.textContent === '••••••••••••') {
            el.textContent = plainPass;
        } else {
            el.textContent = '••••••••••••';
        }
    }
</script>
@endsection
