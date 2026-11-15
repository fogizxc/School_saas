@extends('layouts.master')
@section('page_title', 'My Children')

@section('content')
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div class="mb-2 mb-md-0">
            <h3 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 24px;">My Children</h3>
            <p class="text-muted mb-0 font-size-sm">Overview of your enrolled wards, academic status, and official student records.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn shadow-sm" style="background: #10223D; color: #FFFFFF; font-weight: 600; border-radius: 8px;">
            <i class="icon-arrow-left8 mr-1"></i> Back to Dashboard
        </a>
    </div>
</div>

{{-- Children Profile Cards Grid --}}
<div class="row mb-4">
    @forelse($students as $s)
        @php
            $photo = $s->user->photo;
            if (!$photo || str_contains($photo, 'localhost')) {
                $photo = ($loop->iteration % 2 == 1) ? asset('assets/images/student-leo.jpg') : asset('assets/images/student-emma.jpg');
            }
        @endphp
        <div class="col-md-6 col-lg-6 mb-4">
            <div class="parent-card h-100 p-4" style="border-radius: 14px; border: 1px solid rgba(78, 13, 27, 0.12); box-shadow: 0 4px 16px rgba(0,0,0,0.04);">
                {{-- Header with Photo and Badges --}}
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center">
                        <img src="{{ $photo }}" alt="{{ $s->user->name }}" class="rounded mr-3 shadow-sm" style="width: 64px; height: 64px; object-fit: cover; border: 2px solid #D5AF62;" onerror="this.onerror=null;this.src='{{ asset('assets/images/student-leo.jpg') }}';">
                        <div>
                            <h5 class="font-weight-bold mb-1" style="color: #10223D; font-size: 19px;">{{ $s->user->name }}</h5>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="badge px-2 py-1 font-weight-semibold" style="background: rgba(16, 34, 61, 0.08); color: #10223D; font-size: 12px; border-radius: 6px;">
                                    <i class="icon-graduation2 mr-1"></i> {{ $s->my_class->name ?? 'Class' }} - {{ $s->section->name ?? 'A' }}
                                </span>
                                <span class="badge badge-light border px-2 py-1 font-size-xs">Adm: {{ $s->adm_no ?? 'N/A' }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="d-none d-sm-block text-right">
                        <span class="badge badge-success px-2 py-1 font-weight-bold" style="border-radius: 12px; font-size: 11px;">
                            <i class="icon-checkmark2 mr-1"></i> Enrolled
                        </span>
                    </div>
                </div>

                {{-- Information Block: Spacious 2-Column Specs --}}
                <div class="p-3 rounded mb-3" style="background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.08); border-radius: 10px;">
                    <div class="row font-size-sm">
                        <div class="col-sm-6 mb-2 mb-sm-1">
                            <span class="text-muted d-block font-size-xs text-uppercase font-weight-semibold">Academic Session</span>
                            <span class="font-weight-bold" style="color: #10223D; font-size: 13.5px;">{{ $s->session ?? '2026-2027' }}</span>
                        </div>
                        <div class="col-sm-6 mb-2 mb-sm-1">
                            <span class="text-muted d-block font-size-xs text-uppercase font-weight-semibold">Attendance Standing</span>
                            <span class="font-weight-bold text-success font-size-sm"><i class="icon-checkmark3 mr-1"></i> 95% (Excellent)</span>
                        </div>
                        <div class="col-12 pt-2 border-top">
                            <span class="text-muted d-block font-size-xs text-uppercase font-weight-semibold">Email / Username</span>
                            <span class="font-weight-bold" style="color: #10223D; font-size: 13px; word-break: break-all;">
                                <i class="icon-mention mr-1 text-muted"></i> {{ $s->user->email ?? $s->user->username }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons: Elegant Two-Tier Layout (No Congestion or Overlapping) --}}
                <div class="mt-3">
                    {{-- Primary Action: Marksheet & Whole Year Results --}}
                    <a href="{{ route('parent.grades', ['child' => $s->id]) }}" class="btn btn-block font-weight-bold py-2 mb-2 shadow-sm d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #4E0D1B 0%, #6E1326 100%); color: #FFFFFF; border-radius: 8px; font-size: 13.5px; border: 1px solid #4E0D1B; transition: all 0.2s ease;">
                        <i class="icon-certificate mr-2 text-warning" style="font-size: 16px;"></i> Marksheet & Whole Year Results
                    </a>

                    {{-- Secondary Action Pair: Dashboard & Full Profile --}}
                    <div class="d-flex" style="gap: 10px;">
                        <a href="{{ route('dashboard', ['child' => $s->id]) }}" class="btn btn-sm flex-fill font-weight-bold py-2 d-flex align-items-center justify-content-center shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; font-size: 12.5px;">
                            <i class="icon-grid mr-1"></i> Child Dashboard
                        </a>
                        <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="btn btn-sm flex-fill font-weight-bold py-2 d-flex align-items-center justify-content-center" style="background: #FAF6F0; color: #10223D; border: 1.5px solid #10223D; border-radius: 6px; font-size: 12.5px;" title="Full Student Record">
                            <i class="icon-eye mr-1"></i> Student Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="parent-card p-4 text-center" style="border-radius: 14px;">
                <i class="icon-users4 mb-2" style="font-size: 36px; color: #4E0D1B;"></i>
                <h5 class="font-weight-bold">No Children Associated</h5>
                <p class="text-muted font-size-sm">Please contact the school office to associate your account with student records.</p>
            </div>
        </div>
    @endforelse
</div>

{{-- Full Tabular Records --}}
<div class="parent-card" style="border-radius: 14px; overflow: hidden; border: 1px solid rgba(78, 13, 27, 0.12);">
    <div class="parent-card-header d-flex justify-content-between align-items-center p-3" style="background: #FAF6F0; border-bottom: 1px solid rgba(78, 13, 27, 0.08);">
        <h5 class="parent-card-title mb-0 font-weight-bold" style="color: #4E0D1B; font-size: 17px;">
            <i class="icon-list3 mr-2"></i> Enrolled Children Registry
        </h5>
        <span class="badge badge-light border font-weight-bold">{{ $students->count() }} Linked Records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr style="background: #4E0D1B; color: #FFFFFF;">
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important; width: 60px;">S/N</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important; width: 80px;">Photo</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Student Name</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Admission No</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Class & Section</th>
                        <th style="color: #FFFFFF !important; background: #4E0D1B !important;">Email / ID</th>
                        <th class="text-right pr-4" style="color: #FFFFFF !important; background: #4E0D1B !important; min-width: 330px; white-space: nowrap;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($students as $s)
                        @php
                            $tblPhoto = $s->user->photo;
                            if (!$tblPhoto || str_contains($tblPhoto, 'localhost')) {
                                $tblPhoto = ($loop->iteration % 2 == 1) ? asset('assets/images/student-leo.jpg') : asset('assets/images/student-emma.jpg');
                            }
                        @endphp
                        <tr>
                            <td class="font-weight-semibold">{{ $loop->iteration }}</td>
                            <td>
                                <img class="rounded shadow-sm" style="height: 42px; width: 42px; object-fit: cover; border: 1.5px solid #10223D;" src="{{ $tblPhoto }}" alt="photo" onerror="this.onerror=null;this.src='{{ asset('assets/images/student-leo.jpg') }}';">
                            </td>
                            <td class="font-weight-bold" style="color: #10223D; font-size: 14.5px;">{{ $s->user->name }}</td>
                            <td><span class="badge badge-light border font-weight-semibold">{{ $s->adm_no }}</span></td>
                            <td>
                                <span class="badge badge-secondary px-2 py-1 font-weight-semibold" style="background: rgba(16, 34, 61, 0.08); color: #10223D;">
                                    {{ $s->my_class->name ?? '' }} {{ $s->section->name ?? '' }}
                                </span>
                            </td>
                            <td class="font-size-sm text-muted">{{ $s->user->email ?? $s->user->username }}</td>
                            <td class="text-right pr-4" style="white-space: nowrap;">
                                <div class="d-inline-flex align-items-center" style="gap: 8px;">
                                    <a href="{{ route('dashboard', ['child' => $s->id]) }}" class="btn btn-sm font-weight-bold px-3 py-1 shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 6px; font-size: 12px;" title="View Child Dashboard">
                                        <i class="icon-grid mr-1"></i> Dashboard
                                    </a>
                                    <a href="{{ route('parent.grades', ['child' => $s->id]) }}" class="btn btn-sm font-weight-bold px-3 py-1 shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border-radius: 6px; font-size: 12px;" title="View Marksheets & Whole Year Results">
                                        <i class="icon-certificate mr-1 text-warning"></i> Marksheet
                                    </a>
                                    <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="btn btn-sm font-weight-bold px-3 py-1" style="background: #FAF6F0; color: #10223D; border: 1.5px solid #10223D; border-radius: 6px; font-size: 12px;" title="Full Student Record">
                                        <i class="icon-eye mr-1"></i> Profile
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
