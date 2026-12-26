@extends('layouts.master')
@section('page_title', 'Transferred & Former Students')
@section('content')

<div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
        <div class="d-flex align-items-center">
            <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: rgba(220, 53, 69, 0.08); color: #dc3545;">
                <i class="icon-user-cancel font-size-base"></i>
            </div>
            <div>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Transferred &amp; Former Students</h6>
                <span class="text-muted font-size-xs">Scholars who have been issued Transfer Certificates (TC) or withdrawn. Historical grades and fee ledgers remain preserved.</span>
            </div>
        </div>
        <div class="header-elements">
            @if(Qs::userIsPrincipal() || Qs::userIsSchoolOwner())
            <a href="{{ route('principal.certificates') }}" class="btn btn-sm btn-outline-dark font-weight-semibold mr-2" style="border-radius: 6px;">
                <i class="icon-certificate mr-1 text-warning"></i> Issue Certificates Desk
            </a>
            @endif
            {!! Qs::getPanelOptions() !!}
        </div>
    </div>

    <div class="card-body p-3">
        <ul class="nav nav-tabs nav-tabs-highlight mb-3">
            <li class="nav-item">
                <a href="#all-transferred" class="nav-link active" data-toggle="tab">
                    <i class="icon-users4 mr-1"></i> All Former Students ({{ $students->count() }})
                </a>
            </li>
            @if($my_classes->count() > 0)
            <li class="nav-item dropdown">
                <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                    <i class="icon-grid52 mr-1"></i> Filter By Last Class
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow-sm">
                    @foreach($my_classes as $c)
                    <a href="#c{{ $c->id }}" class="dropdown-item" data-toggle="tab">
                        {{ $c->name }} ({{ $students->where('my_class_id', $c->id)->count() }})
                    </a>
                    @endforeach
                </div>
            </li>
            @endif
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="all-transferred">
                @if($students->isEmpty())
                    <div class="lumora-empty-state text-center py-5">
                        <i class="icon-user-check text-muted" style="font-size: 48px;"></i>
                        <h5 class="mt-3 font-weight-bold text-dark">No Departed or Transferred Scholars</h5>
                        <p class="text-muted font-size-sm">All admitted scholars are currently active on class rosters and daily attendance registers.</p>
                    </div>
                @else
                <div class="table-responsive">
                    <table class="table datatable-button-html5-columns lumora-table table-hover">
                        <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 60px;">Photo</th>
                            <th>Scholar Name</th>
                            <th>Admission No</th>
                            <th>Last Class &amp; Section</th>
                            <th>Status / Reason</th>
                            <th>Transfer Certificate</th>
                            <th class="text-right pr-3" style="width: 170px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($students as $s)
                            @php
                                $tc = $s->transferCertificates ? $s->transferCertificates->where('certificate_type', 'transfer_certificate')->first() : null;
                            @endphp
                            <tr>
                                <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <img class="rounded-circle shadow-sm" style="height: 38px; width: 38px; object-fit: cover; border: 1px solid var(--lumora-grey);" src="{{ $s->user->photo ?: asset('global_assets/images/user.png') }}" alt="photo">
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark font-size-sm">{{ $s->user->name }}</div>
                                    <div class="font-size-xs text-muted">{{ $s->user->gender }} &bull; {{ $s->user->email ?: 'No Email' }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1 font-family-monospace">{{ $s->adm_no }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-info font-weight-semibold px-2 py-1">{{ ($s->my_class ? $s->my_class->name : '') . ' — ' . ($s->section ? $s->section->name : '') }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-danger text-uppercase font-size-xs px-2 py-1">
                                        <i class="icon-exit mr-1"></i> {{ ucfirst($s->student_status ?: 'transferred') }}
                                    </span>
                                    @if($tc && $tc->reason_for_leaving)
                                        <div class="font-size-xs text-muted mt-1 text-truncate" style="max-width: 200px;" title="{{ $tc->reason_for_leaving }}">
                                            {{ $tc->reason_for_leaving }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($tc)
                                        <a href="{{ route('principal.certificates.verify', $tc->verification_code) }}" target="_blank" class="badge badge-light border text-primary font-family-monospace font-weight-bold px-2 py-1" title="View Verified TC">
                                            <i class="icon-certificate mr-1"></i> {{ $tc->certificate_no }}
                                        </a>
                                        <div class="font-size-xs text-muted">{{ date('M d, Y', strtotime($tc->issued_date)) }}</div>
                                    @else
                                        <span class="text-muted font-size-xs font-italic">Withdrawn / No TC</span>
                                    @endif
                                </td>
                                <td class="text-right pr-3">
                                    <div class="d-inline-flex align-items-center">
                                        {{-- 1-Click Reinstate / Add Back Button --}}
                                        <button type="button" onclick="if(confirm('Re-admit {{ addslashes($s->user->name) }} back to active class roster?')) { $('form#reinstate-{{ Qs::hash($s->id) }}').submit(); }" class="btn btn-xs btn-outline-success font-weight-semibold mr-1 shadow-sm" title="Re-admit / Add Back to Class">
                                            <i class="icon-user-check mr-1"></i> Re-admit
                                        </button>
                                        <form method="post" id="reinstate-{{ Qs::hash($s->id) }}" action="{{ route('st.reinstate', Qs::hash($s->id)) }}" class="hidden">@csrf @method('put')</form>

                                        <div class="dropdown">
                                            <a href="#" class="btn btn-xs btn-light text-muted" data-toggle="dropdown">
                                                <i class="icon-more2"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="dropdown-item">
                                                    <i class="icon-eye text-primary mr-2"></i> View Profile
                                                </a>
                                                <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($s->user->id)) }}" class="dropdown-item">
                                                    <i class="icon-file-text2 text-success mr-2"></i> Marksheet
                                                </a>
                                                @if($tc)
                                                <a target="_blank" href="{{ route('principal.certificates.verify', $tc->verification_code) }}" class="dropdown-item">
                                                    <i class="icon-printer text-warning mr-2"></i> Print Certificate
                                                </a>
                                                @endif
                                                <div class="dropdown-divider"></div>
                                                <a href="#" onclick="if(confirm('Re-admit {{ addslashes($s->user->name) }} back to active class roster?')) { $('form#reinstate-{{ Qs::hash($s->id) }}').submit(); }" class="dropdown-item text-success font-weight-semibold">
                                                    <i class="icon-user-check mr-2"></i> Re-admit to Active Class
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            @foreach($my_classes as $mc)
            <div class="tab-pane fade" id="c{{ $mc->id }}">
                @php
                    $classStudents = $students->where('my_class_id', $mc->id);
                @endphp
                @if($classStudents->isEmpty())
                    <div class="lumora-empty-state text-center py-5">
                        <i class="icon-user-check text-muted" style="font-size: 40px;"></i>
                        <h6 class="mt-3 font-weight-bold text-dark">No Former Students from {{ $mc->name }}</h6>
                        <p class="text-muted font-size-xs">All scholars in {{ $mc->name }} are active.</p>
                    </div>
                @else
                <div class="table-responsive">
                    <table class="table datatable-button-html5-columns lumora-table table-hover">
                        <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 60px;">Photo</th>
                            <th>Scholar Name</th>
                            <th>Admission No</th>
                            <th>Section</th>
                            <th>Status / Reason</th>
                            <th>Transfer Certificate</th>
                            <th class="text-right pr-3" style="width: 170px;">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($classStudents as $s)
                            @php
                                $tc = $s->transferCertificates ? $s->transferCertificates->where('certificate_type', 'transfer_certificate')->first() : null;
                            @endphp
                            <tr>
                                <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <img class="rounded-circle shadow-sm" style="height: 38px; width: 38px; object-fit: cover; border: 1px solid var(--lumora-grey);" src="{{ $s->user->photo ?: asset('global_assets/images/user.png') }}" alt="photo">
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark font-size-sm">{{ $s->user->name }}</div>
                                    <div class="font-size-xs text-muted">{{ $s->user->gender }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1 font-family-monospace">{{ $s->adm_no }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-info font-weight-semibold px-2 py-1">{{ $s->section ? $s->section->name : '' }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-danger text-uppercase font-size-xs px-2 py-1">
                                        <i class="icon-exit mr-1"></i> {{ ucfirst($s->student_status ?: 'transferred') }}
                                    </span>
                                    @if($tc && $tc->reason_for_leaving)
                                        <div class="font-size-xs text-muted mt-1 text-truncate" style="max-width: 200px;" title="{{ $tc->reason_for_leaving }}">
                                            {{ $tc->reason_for_leaving }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($tc)
                                        <a href="{{ route('principal.certificates.verify', $tc->verification_code) }}" target="_blank" class="badge badge-light border text-primary font-family-monospace font-weight-bold px-2 py-1">
                                            {{ $tc->certificate_no }}
                                        </a>
                                    @else
                                        <span class="text-muted font-size-xs font-italic">Withdrawn / No TC</span>
                                    @endif
                                </td>
                                <td class="text-right pr-3">
                                    <div class="d-inline-flex align-items-center">
                                        <button type="button" onclick="if(confirm('Re-admit {{ addslashes($s->user->name) }} back to active class roster?')) { $('form#reinstate-cls-{{ Qs::hash($s->id) }}').submit(); }" class="btn btn-xs btn-outline-success font-weight-semibold mr-1 shadow-sm" title="Re-admit / Add Back to Class">
                                            <i class="icon-user-check mr-1"></i> Re-admit
                                        </button>
                                        <form method="post" id="reinstate-cls-{{ Qs::hash($s->id) }}" action="{{ route('st.reinstate', Qs::hash($s->id)) }}" class="hidden">@csrf @method('put')</form>

                                        <div class="dropdown">
                                            <a href="#" class="btn btn-xs btn-light text-muted" data-toggle="dropdown">
                                                <i class="icon-more2"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="dropdown-item">
                                                    <i class="icon-eye text-primary mr-2"></i> View Profile
                                                </a>
                                                <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($s->user->id)) }}" class="dropdown-item">
                                                    <i class="icon-file-text2 text-success mr-2"></i> Marksheet
                                                </a>
                                                @if($tc)
                                                <a target="_blank" href="{{ route('principal.certificates.verify', $tc->verification_code) }}" class="dropdown-item">
                                                    <i class="icon-printer text-warning mr-2"></i> Print Certificate
                                                </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>

@endsection
