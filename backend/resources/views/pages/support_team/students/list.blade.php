@extends('layouts.master')
@section('page_title', 'Student Information — '.$my_class->name)

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <span class="badge badge-champagne mr-2 font-size-xs px-2 py-1">
            <i class="icon-users4 mr-1"></i> {{ $students->count() }} Enrolled in {{ $my_class->name }}
        </span>
        <a href="{{ route('students.create') }}" class="btn btn-sm btn-primary mr-1">
            <i class="icon-user-plus mr-1"></i> Admit Student
        </a>
        <a href="{{ route('students.import.index') }}" class="btn btn-sm btn-navy">
            <i class="icon-file-spreadsheet mr-1"></i> 39-Col Import
        </a>
    </div>
@endsection

@section('content')

    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
            <div class="d-flex align-items-center">
                <i class="icon-graduation2 mr-2 text-primary font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Class Roster: {{ $my_class->name }}</h6>
            </div>
            <div class="header-elements">
                <a href="{{ route('students.transferred') }}" class="btn btn-sm btn-outline-danger font-weight-semibold mr-2" style="border-radius: 6px;">
                    <i class="icon-user-cancel mr-1"></i> Former Students
                </a>
                {!! Qs::getPanelOptions() !!}
            </div>
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-students" class="nav-link active" data-toggle="tab">
                        <i class="icon-users mr-1"></i> All {{ $my_class->name }} Students ({{ $students->count() }})
                    </a>
                </li>
                @if($sections->count() > 0)
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                        <i class="icon-grid52 mr-1"></i> Filter By Section
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                        @foreach($sections as $s)
                            <a href="#s{{ $s->id }}" class="dropdown-item" data-toggle="tab">
                                {{ $my_class->name.' — '.$s->name }}
                            </a>
                        @endforeach
                    </div>
                </li>
                @endif
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-students">
                    @if($students->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-users4"></i>
                            <h5>No Students Enrolled in {{ $my_class->name }}</h5>
                            <p>No student records have been admitted into this class for the active session.</p>
                            <a href="{{ route('students.create') }}" class="btn btn-sm btn-primary mr-2">
                                <i class="icon-user-plus mr-1"></i> Admit Single Student
                            </a>
                            <a href="{{ route('students.import.index') }}" class="btn btn-sm btn-navy">
                                <i class="icon-file-spreadsheet mr-1"></i> Batch CSV Import
                            </a>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th style="width: 60px;">Photo</th>
                                <th>Student Name</th>
                                <th>Admission No</th>
                                <th>Section</th>
                                <th>Contact Email</th>
                                <th class="text-right" style="width: 130px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($students as $s)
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
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-family: monospace;">{{ $s->adm_no }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-semibold px-2 py-1">{{ $s->section->name }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted font-size-sm">{{ $s->user->email ?: 'N/A' }}</span>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center">
                                            <a href="{{ route('students.show', Qs::hash($s->id)) }}" class="btn btn-xs btn-outline-lumora mr-1" title="View Full Profile">
                                                <i class="icon-eye"></i>
                                            </a>
                                            <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($s->user->id)) }}" class="btn btn-xs btn-outline-success mr-1" title="Marksheet">
                                                <i class="icon-file-text2"></i>
                                            </a>
                                            <div class="dropdown">
                                                <a href="#" class="btn btn-xs btn-light text-muted" data-toggle="dropdown">
                                                    <i class="icon-more2"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                    @if(Qs::userIsTeamSA())
                                                        <a href="{{ route('students.edit', Qs::hash($s->id)) }}" class="dropdown-item">
                                                            <i class="icon-pencil text-primary mr-2"></i> Edit Record
                                                        </a>
                                                        <a href="{{ route('st.reset_pass', Qs::hash($s->user->id)) }}" class="dropdown-item">
                                                            <i class="icon-lock text-warning mr-2"></i> Reset Password
                                                        </a>
                                                    @endif
                                                    @if(Qs::userIsSuperAdmin())
                                                        <div class="dropdown-divider"></div>
                                                        <a id="{{ Qs::hash($s->user->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger">
                                                            <i class="icon-trash text-danger mr-2"></i> Delete Student
                                                        </a>
                                                        <form method="post" id="item-delete-{{ Qs::hash($s->user->id) }}" action="{{ route('students.destroy', Qs::hash($s->user->id)) }}" class="hidden">@csrf @method('delete')</form>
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

                @foreach($sections as $se)
                    @php $secStudents = $students->where('section_id', $se->id); @endphp
                    <div class="tab-pane fade" id="s{{$se->id}}">
                        @if($secStudents->isEmpty())
                            <div class="lumora-empty-state">
                                <i class="icon-users4"></i>
                                <h5>No Students in Section {{ $se->name }}</h5>
                                <p>No student records are currently assigned to {{ $my_class->name }} — {{ $se->name }}.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table datatable-button-html5-columns lumora-table table-hover">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th style="width: 60px;">Photo</th>
                                        <th>Student Name</th>
                                        <th>Admission No</th>
                                        <th>Contact Email</th>
                                        <th class="text-right" style="width: 130px;">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($secStudents as $sr)
                                        <tr>
                                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                            <td>
                                                <img class="rounded-circle shadow-sm" style="height: 38px; width: 38px; object-fit: cover; border: 1px solid var(--lumora-grey);" src="{{ $sr->user->photo ?: asset('global_assets/images/user.png') }}" alt="photo">
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $sr->user->name }}</div>
                                                <div class="font-size-xs text-muted">{{ $sr->user->gender }}</div>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-family: monospace;">{{ $sr->adm_no }}</span>
                                            </td>
                                            <td>
                                                <span class="text-muted font-size-sm">{{ $sr->user->email ?: 'N/A' }}</span>
                                            </td>
                                            <td class="text-right">
                                                <div class="d-inline-flex align-items-center">
                                                    <a href="{{ route('students.show', Qs::hash($sr->id)) }}" class="btn btn-xs btn-outline-lumora mr-1" title="View Full Profile">
                                                        <i class="icon-eye"></i>
                                                    </a>
                                                    <a target="_blank" href="{{ route('marks.year_selector', Qs::hash($sr->user->id)) }}" class="btn btn-xs btn-outline-success mr-1" title="Marksheet">
                                                        <i class="icon-file-text2"></i>
                                                    </a>
                                                    <div class="dropdown">
                                                        <a href="#" class="btn btn-xs btn-light text-muted" data-toggle="dropdown">
                                                            <i class="icon-more2"></i>
                                                        </a>
                                                        <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                                            @if(Qs::userIsTeamSA())
                                                                <a href="{{ route('students.edit', Qs::hash($sr->id)) }}" class="dropdown-item">
                                                                    <i class="icon-pencil text-primary mr-2"></i> Edit Record
                                                                </a>
                                                                <a href="{{ route('st.reset_pass', Qs::hash($sr->user->id)) }}" class="dropdown-item">
                                                                    <i class="icon-lock text-warning mr-2"></i> Reset Password
                                                                </a>
                                                            @endif
                                                            @if(Qs::userIsSuperAdmin())
                                                                <div class="dropdown-divider"></div>
                                                                <a id="{{ Qs::hash($sr->user->id) }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger">
                                                                    <i class="icon-trash text-danger mr-2"></i> Delete Student
                                                                </a>
                                                                <form method="post" id="item-delete-{{ Qs::hash($sr->user->id) }}" action="{{ route('students.destroy', Qs::hash($sr->user->id)) }}" class="hidden">@csrf @method('delete')</form>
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

    {{--Student List Ends--}}

@endsection
