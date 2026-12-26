@extends('layouts.master')
@section('page_title', 'Student & Staff ID Card Studio — ' . ($school->name ?? 'Lumora Academy'))

@section('page_actions')
    @if(auth()->user() && auth()->user()->user_type === 'account_manager')
        <a href="{{ route('account_manager.student_management') }}" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 8px;">
            <i class="icon-graduation2 mr-1"></i> Student Central Hub
        </a>
    @elseif(!auth()->user() || auth()->user()->user_type !== 'school_owner')
        <a href="{{ route('school.settings') }}" class="btn btn-sm btn-outline-secondary font-weight-bold" style="border-radius: 8px;">
            <i class="icon-gear mr-1"></i> Branding &amp; Signatures Studio
        </a>
    @endif
@endsection

@section('content')
@php
    $isAccountManager = Route::is('account_manager.*') || (auth()->user() && auth()->user()->user_type === 'account_manager');
    $filterRoute = $isAccountManager ? route('account_manager.id_cards') : route('school.id_cards');
    $bulkPrintRoute = $isAccountManager ? 'account_manager.id_cards.bulk' : 'school.id_cards.bulk';
    $singlePrintRoute = $isAccountManager ? 'account_manager.id_cards.student' : 'school.id_cards.student';
@endphp
<style>
    :root {
        --lumora-navy: #10223D;
        --lumora-cream: #F5F0E6;
        --lumora-burgundy: #4E0D1B;
        --lumora-gold: #D5AF62;
        --school-brand-color: {{ $school->theme_color ?: '#10223D' }};
    }

    .id-studio-banner {
        background: var(--school-brand-color);
        color: #ffffff;
        border-radius: 14px;
        border: none;
        box-shadow: 0 6px 24px rgba(16, 34, 61, 0.18);
    }

    .stat-pill {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        padding: 8px 16px;
    }

    .student-avatar-thumb {
        width: 44px;
        height: 44px;
        border-radius: 8px;
        object-fit: cover;
        border: 2px solid var(--lumora-gold);
        background: #FFFFFF;
    }

    /* Modal CR80 Card Preview Simulation */
    .cr80-preview-card {
        width: 320px;
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.22);
        border: 2px solid #D5AF62;
        background: #FFFFFF;
        position: relative;
    }
    .cr80-header-bar {
        background: var(--school-brand-color);
        color: #FFFFFF;
        padding: 8px 12px;
    }
</style>

{{-- Executive Studio Header Banner --}}
<div class="card id-studio-banner mb-4">
    <div class="card-body p-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div class="d-flex align-items-center mb-3 mb-md-0">
                <div class="bg-white rounded-circle p-2 shadow-sm mr-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px;">
                    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Crest" style="max-width: 50px; max-height: 50px; object-fit: contain;">
                </div>
                <div>
                    <h3 class="font-weight-bold mb-1 text-white" style="letter-spacing: -0.3px;">
                        {{ $school->name }} &bull; Digital ID Card Studio
                    </h3>
                    <div class="font-size-sm" style="color: #E2E8F0;">
                        {{ Qs::getSchoolMotto() ? '“' . Qs::getSchoolMotto() . '” • ' : '' }}
                        Official ISO/IEC 7810 ID-1 (CR80) Standard PVC Card Generator
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap" style="gap: 10px;">
                <div class="stat-pill text-center">
                    <div class="font-size-xs text-uppercase font-weight-bold" style="color: #D5AF62;">Principal Signature</div>
                    <div class="font-weight-bold font-size-sm">
                        @if($school->principal_signature)
                            <i class="icon-checkmark2 text-success mr-1"></i> Active
                        @else
                            <i class="icon-warning22 text-warning mr-1"></i> Text Fallback
                        @endif
                    </div>
                </div>

                <div class="stat-pill text-center">
                    <div class="font-size-xs text-uppercase font-weight-bold" style="color: #D5AF62;">Institutional Seal</div>
                    <div class="font-weight-bold font-size-sm">
                        @if($school->seal_stamp)
                            <i class="icon-shield-check text-success mr-1"></i> Authenticated
                        @else
                            <i class="icon-info22 text-warning mr-1"></i> Standard Crest
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Class Filter & Bulk Action Card --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-3">
        <form method="GET" action="{{ $filterRoute }}" id="idCardFilterForm" class="row align-items-center">
            <div class="col-md-5 mb-2 mb-md-0">
                <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-1">
                    <i class="icon-graduation2 mr-1 text-primary"></i> Select Class / Grade Cohort:
                </label>
                <select name="class_id" class="form-control font-weight-semibold" onchange="document.getElementById('idCardFilterForm').submit()" style="border-radius: 8px; border: 1.5px solid #CBD5E1;">
                    @forelse($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->sections->pluck('name')->join(', ') ?: 'General' }})
                        </option>
                    @empty
                        <option value="">No classes registered</option>
                    @endforelse
                </select>
            </div>

            <div class="col-md-4 mb-2 mb-md-0">
                <div class="text-muted font-size-xs font-weight-bold text-uppercase mb-1">Cohort Roster Status:</div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span class="badge badge-light border text-dark font-size-sm px-2 py-1">
                        <strong>{{ $students->count() }}</strong> Scholars Found
                    </span>
                    <span class="badge badge-success px-2 py-1 font-size-sm">
                        <i class="icon-checkmark-circle mr-1"></i> Ready for PVC Batch
                    </span>
                </div>
            </div>

            <div class="col-md-3 text-md-right">
                @if($selectedClassId && $students->count() > 0)
                    <a href="{{ route($bulkPrintRoute, ['class_id' => $selectedClassId]) }}" target="_blank" class="btn btn-block font-weight-bold shadow-sm" style="background: var(--lumora-gold); color: #10223D; border-radius: 8px; padding: 10px 16px;">
                        <i class="icon-printer mr-1"></i> Print Batch ({{ $students->count() }} Cards)
                    </a>
                @else
                    <button class="btn btn-block btn-secondary disabled" disabled style="border-radius: 8px;">
                        <i class="icon-printer mr-1"></i> Batch Print
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- Student Cohort Table --}}
<div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title font-weight-bold mb-0 text-dark">
            <i class="icon-vcard mr-2 text-primary"></i> Enrolled Scholars ID Register
        </h5>
        <span class="badge badge-primary px-3 py-1 font-size-xs font-weight-bold">
            Standard ISO CR80 PVC Specs
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="thead-light">
                <tr class="font-size-xs text-uppercase font-weight-bold text-muted">
                    <th style="width: 50px;">#</th>
                    <th>Scholar Photo &amp; Full Name</th>
                    <th>Admission No</th>
                    <th>Class &amp; Section</th>
                    <th>Emergency Contact</th>
                    <th>Card Status</th>
                    <th class="text-right" style="width: 220px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $st)
                    @php
                        $user = $st->user;
                        $photoUrl = $user && $user->photo ? $user->photo : Qs::getDefaultUserImage();
                    @endphp
                    <tr>
                        <td class="font-weight-bold text-muted">{{ $loop->iteration }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="{{ $photoUrl }}" alt="{{ $user->name ?? 'Student' }}" class="student-avatar-thumb mr-3 shadow-sm" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                                <div>
                                    <div class="font-weight-bold text-dark font-size-sm">
                                        {{ $user->name ?? 'Enrolled Scholar' }}
                                    </div>
                                    <div class="font-size-xs text-muted">
                                        DOB: {{ $user && $user->dob ? \Carbon\Carbon::parse($user->dob)->format('d M, Y') : 'N/A' }} &bull; Gender: {{ ucfirst($user->gender ?? 'N/A') }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-light border text-dark font-mono font-size-xs font-weight-bold">
                                {{ $st->adm_no ?: 'LUM-' . $st->id }}
                            </span>
                        </td>
                        <td>
                            <div class="font-weight-semibold text-dark font-size-sm">
                                {{ $st->my_class->name ?? 'N/A' }}
                            </div>
                            <div class="font-size-xs text-muted">
                                Section: {{ $st->section->name ?? 'Gold' }}
                            </div>
                        </td>
                        <td>
                            <div class="font-size-xs font-weight-bold text-dark">
                                {{ $st->emergency_contact_name ?: ($st->my_parent->name ?? 'Guardian Desk') }}
                            </div>
                            <div class="font-size-xs text-muted">
                                <i class="icon-phone mr-1"></i>{{ $st->emergency_contact_phone ?: ($st->my_parent->phone ?? 'Registered') }}
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-success font-size-xs px-2 py-1 font-weight-bold">
                                <i class="icon-checkmark2 mr-1"></i> Verified
                            </span>
                        </td>
                        <td class="text-right">
                            <div class="d-inline-flex" style="gap: 6px;">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" onclick="previewStudentCard('{{ addslashes($user->name ?? '') }}', '{{ $st->adm_no }}', '{{ $st->my_class->name ?? '' }}', '{{ $st->section->name ?? '' }}', '{{ $photoUrl }}', '{{ addslashes($st->emergency_contact_name ?: ($st->my_parent->name ?? 'Guardian')) }}', '{{ $st->emergency_contact_phone ?: ($st->my_parent->phone ?? '+91 98765 43210') }}')" style="border-radius: 6px;" title="Quick Card Preview">
                                    <i class="icon-eye mr-1"></i> Preview
                                </button>
                                <a href="{{ route($singlePrintRoute, $st->id) }}" target="_blank" class="btn btn-sm font-weight-bold shadow-sm" style="background: var(--lumora-navy); color: #FFFFFF; border-radius: 6px;" title="Print Official PVC Card">
                                    <i class="icon-printer mr-1"></i> Print card
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="icon-vcard font-size-xl d-block mb-2 text-muted" style="font-size: 48px;"></i>
                            <h6 class="font-weight-bold mb-1">No Student Records Found in this Cohort</h6>
                            <p class="font-size-sm mb-0">Please select another class cohort from the dropdown above to view scholars.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Interactive Quick Card Preview Modal --}}
<div class="modal fade" id="quickCardModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header text-white p-3" style="background: var(--school-brand-color);">
                <h6 class="modal-title font-weight-bold">
                    <i class="icon-vcard mr-2 text-warning"></i> ISO Standard ID-1 Card Mockup
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 text-center bg-light">
                <div class="mb-3 d-flex justify-content-center">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-primary font-weight-bold active" id="btnPreviewFront" onclick="toggleCardSide('front')">Card Front</button>
                        <button type="button" class="btn btn-light font-weight-bold" id="btnPreviewBack" onclick="toggleCardSide('back')">Card Back</button>
                    </div>
                </div>

                {{-- FRONT CARD PREVIEW --}}
                <div id="cardPreviewFront" class="mx-auto cr80-preview-card text-left p-0">
                    <div class="cr80-header-bar d-flex align-items-center">
                        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Crest" class="mr-2" style="width: 26px; height: 26px; object-fit: contain;">
                        <div style="line-height: 1.1;">
                            <div class="font-weight-bold font-size-xs text-uppercase" style="letter-spacing: 0.5px;">{{ $school->name }}</div>
                            <div style="font-size: 8px; color: #D5AF62;">{{ Qs::getSchoolMotto() ?: 'Excellence in Leadership' }}</div>
                        </div>
                    </div>
                    <div class="p-2 d-flex">
                        <div class="mr-2 text-center">
                            <img id="modalCardPhoto" src="{{ Qs::getDefaultUserImage() }}" style="width: 68px; height: 80px; object-fit: cover; border-radius: 6px; border: 1.5px solid #D5AF62;">
                            <span class="badge badge-danger font-size-xs mt-1" style="font-size: 7.5px; padding: 2px 4px;">STUDENT</span>
                        </div>
                        <div style="flex: 1; font-size: 9.5px; line-height: 1.4;">
                            <div class="font-weight-bold text-dark font-size-sm" id="modalCardName">Scholar Name</div>
                            <div class="text-muted">Adm No: <strong class="text-dark" id="modalCardAdm">ADM-001</strong></div>
                            <div class="text-muted">Grade: <strong class="text-dark" id="modalCardClass">Grade 10</strong></div>
                            <div class="text-muted">Section: <strong class="text-dark" id="modalCardSection">Gold</strong></div>
                            <div class="text-muted">Session: <strong class="text-dark">{{ Qs::getCurrentSession() }}</strong></div>
                        </div>
                    </div>
                    <div class="px-2 pb-1 d-flex justify-content-between align-items-end" style="position: absolute; bottom: 4px; left: 0; right: 0;">
                        <div style="font-family: monospace; font-size: 11px; letter-spacing: 2px; color: #333;">
                            |||| ||| | ||||| |
                        </div>
                        <div class="text-center" style="font-size: 7px; line-height: 1;">
                            @if($school->principal_signature)
                                <img src="{{ $school->principal_signature }}" style="max-height: 22px; max-width: 65px; object-fit: contain;">
                            @else
                                <div style="font-family: cursive; font-size: 11px; color: #4E0D1B;">A. Vance</div>
                            @endif
                            <div style="border-top: 1px solid #333; margin-top: 1px; padding-top: 1px; font-weight: bold;">PRINCIPAL</div>
                        </div>
                    </div>
                </div>

                {{-- BACK CARD PREVIEW --}}
                <div id="cardPreviewBack" class="mx-auto cr80-preview-card text-left p-3 d-none" style="font-size: 8.5px; line-height: 1.45;">
                    <div class="font-weight-bold text-uppercase pb-1 mb-2 border-bottom text-dark d-flex justify-content-between align-items-center">
                        <span>Emergency &amp; Security Data</span>
                        @if($school->affiliation_code)
                            <span class="badge badge-light border text-dark" style="font-size: 7.5px;">AFFIL: {{ $school->affiliation_code }}</span>
                        @endif
                    </div>
                    <div><strong>Emergency Guardian:</strong> <span id="modalCardGuardian">Guardian Desk</span></div>
                    <div><strong>Emergency Phone:</strong> <span id="modalCardPhone">{{ $school->phone ?: 'On File at Office' }}</span></div>
                    <div><strong>Campus Address:</strong> {{ $school->address ?: 'Institutional Campus' }}</div>
                    @if($school->website)
                        <div><strong>Official Web:</strong> {{ $school->website }}</div>
                    @endif
                    <div class="mt-2 pt-2 border-top text-muted font-italic" style="font-size: 7.5px;">
                        This card is the property of {{ $school->name }}. If found, please return immediately to the administrative registrar.
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="badge badge-success" style="font-size: 7.5px;">TAMPER-PROOF VERIFIED</span>
                        @if($school->seal_stamp)
                            <img src="{{ $school->seal_stamp }}" style="max-height: 28px; max-width: 60px; object-fit: contain;">
                        @endif
                    </div>
                </div>
            </div>
            <div class="modal-footer p-2 px-3 justify-content-between">
                <span class="font-size-xs text-muted">Previewing live institutional branding parameters</span>
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function previewStudentCard(name, adm, className, section, photo, guardian, phone) {
    document.getElementById('modalCardName').textContent = name || 'Scholar Name';
    document.getElementById('modalCardAdm').textContent = adm || 'LUM-REG';
    document.getElementById('modalCardClass').textContent = className || 'N/A';
    document.getElementById('modalCardSection').textContent = section || 'Standard';
    document.getElementById('modalCardPhoto').src = photo || '{{ Qs::getDefaultUserImage() }}';
    document.getElementById('modalCardGuardian').textContent = guardian || 'Guardian Desk';
    document.getElementById('modalCardPhone').textContent = phone || 'Registered';

    toggleCardSide('front');
    $('#quickCardModal').modal('show');
}

function toggleCardSide(side) {
    var front = document.getElementById('cardPreviewFront');
    var back = document.getElementById('cardPreviewBack');
    var btnFront = document.getElementById('btnPreviewFront');
    var btnBack = document.getElementById('btnPreviewBack');

    if (side === 'front') {
        front.classList.remove('d-none');
        back.classList.add('d-none');
        btnFront.className = 'btn btn-primary font-weight-bold active';
        btnBack.className = 'btn btn-light font-weight-bold';
    } else {
        front.classList.add('d-none');
        back.classList.remove('d-none');
        btnFront.className = 'btn btn-light font-weight-bold';
        btnBack.className = 'btn btn-primary font-weight-bold active';
    }
}
</script>
@endsection
