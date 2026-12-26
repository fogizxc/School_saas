@extends('layouts.master')
@section('page_title', 'Head of School — Faculty Attendance & Substitution Cover')

@section('content')
<div class="container-fluid p-0">

    <!-- 1. Executive Desk Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-pill text-uppercase mr-2 font-weight-bold" style="background: rgba(78, 13, 27, 0.1); color: #4E0D1B; font-size: 11px; padding: 6px 12px; letter-spacing: 0.5px;">
                    <i class="icon-user-tie mr-1"></i> Faculty Punctuality & Classroom Cover
                </span>
                <span class="text-muted font-size-sm"><i class="icon-calendar3 mr-1"></i> {{ date('l, F j, Y', strtotime($date)) }}</span>
            </div>
            <h1 class="h3 font-weight-bold mb-1" style="color: #10223D; letter-spacing: -0.5px;">Faculty Attendance & Period Cover Desk</h1>
            <p class="text-muted mb-0 font-size-sm">Monitor daily teacher punctuality, track leaves, and immediately assign free teachers to cover absent periods.</p>
        </div>

        <div class="mt-3 mt-md-0 d-flex align-items-center">
            <form method="GET" action="{{ route('principal.faculty') }}" class="form-inline">
                <input type="date" name="date" class="form-control form-control-sm mr-2" value="{{ $date }}" onchange="this.form.submit()" style="border-radius: 8px; border: 1.5px solid rgba(78,13,27,0.15);">
            </form>
            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-dark btn-sm font-weight-semibold shadow-sm" style="border-radius: 8px;">
                <i class="icon-arrow-left52 mr-1"></i> Cockpit
            </a>
        </div>
    </div>

    <!-- 2. Daily Faculty Pulse Metrics -->
    <div class="row mb-4">
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #10B981 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Present On Duty</div>
                            <h3 class="font-weight-bold mb-0 text-success mt-1">{{ $present_count }} <span class="font-size-xs text-muted font-weight-normal">/ {{ $total_faculty }}</span></h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                            <i class="icon-checkmark4 font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #EF4444 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Absent Today</div>
                            <h3 class="font-weight-bold mb-0 text-danger mt-1">{{ $absent_count }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(239, 68, 68, 0.1); color: #EF4444;">
                            <i class="icon-cross2 font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #F59E0B !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">On Approved Leave</div>
                            <h3 class="font-weight-bold mb-0 text-warning mt-1">{{ $leave_count }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                            <i class="icon-calendar font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0 mb-3" style="border-radius: 14px; background: #FFFFFF; border-left: 4px solid #3B82F6 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted font-size-xs text-uppercase font-weight-bold">Substitutions Active</div>
                            <h3 class="font-weight-bold mb-0 text-primary mt-1">{{ $substitutions->count() }}</h3>
                        </div>
                        <div class="rounded-circle p-2" style="background: rgba(59, 130, 246, 0.1); color: #3B82F6;">
                            <i class="icon-users4 font-size-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PERIOD SUBSTITUTION DESK: Free Teacher Slot Assignment -->
    @if(count($pending_slots) > 0)
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: #FFFFFF; border: 1.5px solid rgba(213, 175, 98, 0.4) !important;">
            <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(78, 13, 27, 0.08); color: #4E0D1B;">
                        <i class="icon-alarm font-size-base"></i>
                    </div>
                    <div>
                        <h6 class="font-weight-bold mb-0" style="color: #10223D;">Classroom Slots Requiring Cover (Absent Faculty)</h6>
                        <span class="text-muted font-size-xs">The engine automatically detects present teachers who are free during that exact period.</span>
                    </div>
                </div>
                <span class="badge badge-warning font-weight-bold px-2 py-1" style="border-radius: 6px;">{{ count($pending_slots) }} Slots Needing Review</span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                            <tr>
                                <th>Class & Subject</th>
                                <th>Time Slot</th>
                                <th>Absent Teacher</th>
                                <th>Cover Status</th>
                                <th>Available Free Teachers (Auto-Matched)</th>
                                <th class="text-right pr-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pending_slots as $slot)
                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $slot['my_class']->name ?? 'Grade' }}</div>
                                        <div class="text-muted font-size-xs"><i class="icon-book mr-1 text-warning"></i> {{ $slot['subject']->name ?? 'Subject' }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-semibold" style="border-radius: 6px;">
                                            {{ $slot['slot_label'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-danger font-weight-bold">
                                            <i class="icon-user-cancel mr-1"></i> {{ $slot['absent_teacher']->name }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($slot['is_covered'])
                                            <span class="badge badge-success font-weight-bold px-2 py-1" style="border-radius: 6px;">
                                                <i class="icon-checkmark mr-1"></i> Covered by {{ $slot['is_covered']->substituteTeacher->name ?? 'Teacher' }}
                                            </span>
                                        @else
                                            <span class="badge badge-danger font-weight-bold px-2 py-1" style="border-radius: 6px;">
                                                <i class="icon-warning22 mr-1"></i> Cover Required
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!$slot['is_covered'])
                                            <form method="POST" action="{{ route('principal.faculty.substitutes.assign') }}" class="form-inline d-flex align-items-center">
                                                @csrf
                                                <input type="hidden" name="substitution_date" value="{{ $date }}">
                                                <input type="hidden" name="slot_label" value="{{ $slot['slot_label'] }}">
                                                <input type="hidden" name="time_slot_id" value="{{ $slot['time_slot_id'] }}">
                                                <input type="hidden" name="my_class_id" value="{{ $slot['my_class']->id ?? 1 }}">
                                                <input type="hidden" name="subject_id" value="{{ $slot['subject']->id ?? 1 }}">
                                                <input type="hidden" name="absent_teacher_id" value="{{ $slot['absent_teacher']->id }}">

                                                <select name="substitute_teacher_id" class="form-control form-control-sm mr-2" required style="border-radius: 8px; font-size: 12px; min-width: 190px;">
                                                    <option value="">-- Choose Free Teacher ({{ count($slot['free_teachers']) }} Free) --</option>
                                                    @foreach($slot['free_teachers'] as $free)
                                                        <option value="{{ $free->id }}">{{ $free->name }} (Available)</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-sm text-white font-weight-semibold shadow-sm" style="background: #4E0D1B; border-radius: 8px;">
                                                    <i class="icon-paperplane mr-1"></i> Assign Cover
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted font-size-xs font-italic">Substitute notified on their portal.</span>
                                        @endif
                                    </td>
                                    <td class="text-right pr-4">
                                        @if($slot['is_covered'])
                                            <span class="text-success font-weight-bold font-size-xs"><i class="icon-shield-check mr-1"></i> Classroom Secured</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- 4. Faculty Daily Attendance Register & Roll Call -->
    <div class="card border-0 shadow-sm" style="border-radius: 16px; background: #FFFFFF;">
        <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid rgba(0,0,0,0.06);">
            <div class="d-flex align-items-center">
                <div class="rounded-circle mr-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-list3 font-size-base"></i>
                </div>
                <div>
                    <h6 class="font-weight-bold mb-0" style="color: #10223D;">Official Faculty Attendance Register</h6>
                    <span class="text-muted font-size-xs">Update roll call status for teachers. Setting a teacher to Absent enables slot substitution above.</span>
                </div>
            </div>
            <span class="badge badge-light border text-dark font-weight-bold px-3 py-1 font-size-xs">{{ $all_teachers->count() }} Registered Faculty</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background: #FAF6F0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: #4E0D1B;">
                        <tr>
                            <th>Teacher Profile</th>
                            <th>Email & ID</th>
                            <th>Status Today</th>
                            <th>Arrival Time</th>
                            <th>Remarks / Log</th>
                            <th class="text-right pr-4">Quick Roll Call</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $attByTeacher = $attendances->keyBy('teacher_id'); @endphp
                        @forelse($all_teachers as $teacher)
                            @php $att = $attByTeacher->get($teacher->id); @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="mr-2">
                                            <img src="{{ $teacher->photo ?: Qs::getDefaultUserImage() }}" width="36" height="36" class="rounded-circle border" style="object-fit: cover;" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ $teacher->name }}</div>
                                            <div class="text-muted font-size-xs">Faculty Member</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-size-xs text-dark">{{ $teacher->email }}</div>
                                    <div class="text-muted font-size-xs">Code: #TCH-{{ $teacher->id }}</div>
                                </td>
                                <td>
                                    @if(!$att)
                                        <span class="badge badge-light border text-muted font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-minus2 mr-1"></i> Unmarked Today
                                        </span>
                                    @elseif($att->status === 'present')
                                        <span class="badge badge-success font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-checkmark mr-1"></i> Present
                                        </span>
                                    @elseif($att->status === 'absent')
                                        <span class="badge badge-danger font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-cross mr-1"></i> Absent
                                        </span>
                                    @elseif($att->status === 'late')
                                        <span class="badge badge-warning font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-alarm mr-1"></i> Late Arrival
                                        </span>
                                    @else
                                        <span class="badge badge-info font-weight-semibold px-2 py-1" style="border-radius: 6px;">
                                            <i class="icon-calendar mr-1"></i> On Leave
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="font-size-xs font-weight-semibold text-muted">{{ $att && $att->arrival_time ? $att->arrival_time : '—' }}</span>
                                </td>
                                <td>
                                    <span class="font-size-xs text-muted">{{ $att && $att->remarks ? $att->remarks : 'Normal duty' }}</span>
                                </td>
                                <td class="text-right pr-4">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-dark dropdown-toggle font-weight-semibold" type="button" data-toggle="dropdown" style="border-radius: 8px;">
                                            Update Status
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right shadow-sm border-0 p-2" style="border-radius: 10px;">
                                            <form method="POST" action="{{ route('principal.faculty.attendance') }}">
                                                @csrf
                                                <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                                                <input type="hidden" name="date" value="{{ $date }}">
                                                

                                                <button type="submit" name="status" value="present" class="dropdown-item py-2 text-success font-weight-semibold">
                                                    <i class="icon-checkmark mr-2"></i> Mark Present
                                                </button>
                                                <button type="submit" name="status" value="absent" class="dropdown-item py-2 text-danger font-weight-semibold">
                                                    <i class="icon-cross mr-2"></i> Mark Absent (Needs Cover)
                                                </button>
                                                <button type="submit" name="status" value="late" class="dropdown-item py-2 text-warning font-weight-semibold">
                                                    <i class="icon-alarm mr-2"></i> Mark Late Arrival
                                                </button>
                                                <button type="submit" name="status" value="on_leave" class="dropdown-item py-2 text-info font-weight-semibold">
                                                    <i class="icon-calendar mr-2"></i> Mark Official Leave
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No registered faculty members found for this school.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
