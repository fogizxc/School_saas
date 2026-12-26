@extends('layouts.master')
@section('page_title', 'Manage Dorms')
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h6 class="card-title">Manage Dorms</h6>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight">
                <li class="nav-item"><a href="#all-dorms" class="nav-link active" data-toggle="tab">Manage Dorms</a></li>
                <li class="nav-item"><a href="#dorm-residents" class="nav-link" data-toggle="tab"><i class="icon-bed2"></i> Hostel Allocation</a></li>
                <li class="nav-item"><a href="#new-dorm" class="nav-link" data-toggle="tab"><i class="icon-plus2"></i> Create New Dorm</a></li>
            </ul>

            <div class="tab-content">
                    <div class="tab-pane fade show active" id="all-dorms">
                        <table class="table datatable-button-html5-columns">
                            <thead>
                            <tr>
                                <th>S/N</th>
                                <th>Name</th>
                                <th>Warden</th>
                                <th>Occupancy</th>
                                <th>Monthly Fee</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($dorms as $d)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-weight-semibold">{{ $d->name }}</td>
                                    <td>{{ $d->warden_name ?: '—' }}</td>
                                    <td>
                                        @php $cap = max(1, (int) ($d->capacity ?? 40)); $occ = (int) ($d->students_count ?? 0); @endphp
                                        <span class="badge {{ $occ >= $cap ? 'badge-danger' : 'badge-light border text-dark' }}">{{ $occ }} / {{ $cap }} beds</span>
                                    </td>
                                    <td>₹{{ number_format((float) ($d->monthly_fee ?? 0), 2) }}</td>
                                    <td>{{ $d->description }}</td>
                                    <td class="text-center">
                                        <div class="list-icons">
                                            <div class="dropdown">
                                                <a href="#" class="list-icons-item" data-toggle="dropdown">
                                                    <i class="icon-menu9"></i>
                                                </a>

                                                <div class="dropdown-menu dropdown-menu-left">
                                                    @if(Qs::userIsTeamSA())
                                                    {{--Edit--}}
                                                    <a href="{{ route('dorms.edit', $d->id) }}" class="dropdown-item"><i class="icon-pencil"></i> Edit</a>
                                                    @endif
                                                    @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                    {{--Delete--}}
                                                    <a id="{{ $d->id }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item"><i class="icon-trash"></i> Delete</a>
                                                    <form method="post" id="item-delete-{{ $d->id }}" action="{{ route('dorms.destroy', $d->id) }}" class="hidden">@csrf @method('delete')</form>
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

                <div class="tab-pane fade" id="dorm-residents">
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <form method="post" action="{{ route('dorms.assign_student') }}" class="card border shadow-none">
                                @csrf
                                <div class="card-header bg-light"><h6 class="card-title mb-0 font-weight-semibold">Allocate Bed &amp; Auto-Sync Hostel Fee</h6></div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="font-weight-semibold">Student <span class="text-danger">*</span></label>
                                        <select name="student_record_id" class="form-control select-search" required>
                                            <option value="">Select Student</option>
                                            @foreach(($students ?? collect()) as $st)
                                                <option value="{{ $st->id }}">{{ $st->user->name ?? 'Scholar' }} ({{ $st->adm_no }}) - {{ $st->my_class->name ?? '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="font-weight-semibold">Dormitory <span class="text-danger">*</span></label>
                                        <select name="dorm_id" class="form-control select" required>
                                            <option value="">Select Dorm</option>
                                            @foreach($dorms as $dm)
                                                <option value="{{ $dm->id }}">{{ $dm->name }} (₹{{ number_format((float)($dm->monthly_fee ?? 0), 2) }}/mo)</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="font-weight-semibold">Room / Bed No</label>
                                        <input type="text" name="dorm_room_no" class="form-control" placeholder="e.g. Room 204-B">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-block">Assign Hostel &amp; Sync Fee</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-7">
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr>
                                        <th>Scholar</th>
                                        <th>Dormitory</th>
                                        <th>Room</th>
                                        <th>Fee/mo</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(($residents ?? collect()) as $res)
                                        <tr>
                                            <td>{{ $res->user->name ?? 'Scholar' }} <small class="text-muted d-block">{{ $res->adm_no }}</small></td>
                                            <td>{{ $res->dorm->name ?? '—' }}</td>
                                            <td>{{ $res->dorm_room_no ?: '—' }}</td>
                                            <td>₹{{ number_format((float)($res->dorm->monthly_fee ?? 0), 2) }}</td>
                                            <td>
                                                <form method="post" action="{{ route('dorms.unassign_student', $res->id) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Vacate</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-3">No hostel residents assigned yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="new-dorm">

                    <div class="row">
                        <div class="col-md-6">
                            <form class="ajax-store" method="post" action="{{ route('dorms.store') }}">
                                @csrf
                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Name <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="Name of Dormitory">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Description</label>
                                    <div class="col-lg-9">
                                        <input name="description" value="{{ old('description') }}"  type="text" class="form-control" placeholder="Description of Dormitory">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Bed Capacity</label>
                                    <div class="col-lg-9">
                                        <input name="capacity" value="{{ old('capacity', 40) }}" type="number" min="1" max="5000" class="form-control" placeholder="40">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Warden Name</label>
                                    <div class="col-lg-9">
                                        <input name="warden_name" value="{{ old('warden_name') }}" type="text" class="form-control" placeholder="Hostel Warden Name">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Monthly Fee (₹)</label>
                                    <div class="col-lg-9">
                                        <input name="monthly_fee" value="{{ old('monthly_fee', 0) }}" type="number" min="0" step="0.01" class="form-control" placeholder="0.00">
                                    </div>
                                </div>

                                <div class="text-right">
                                    <button id="ajax-btn" type="submit" class="btn btn-primary">Submit form <i class="icon-paperplane ml-2"></i></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{--Dorm List Ends--}}

@endsection
