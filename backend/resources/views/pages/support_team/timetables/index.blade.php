@extends('layouts.master')
@section('page_title', 'Timetables & Daily Routines')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-lumora mr-1">
            <i class="icon-windows2 mr-1"></i> Manage Classes
        </a>
        <a href="{{ route('subjects.index') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-books mr-1"></i> Curriculum & Subjects
        </a>
    </div>
@endsection

@section('content')

    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
            <div class="d-flex align-items-center">
                <i class="icon-calendar3 mr-2 text-warning font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Academic Timetables & Daily Period Schedules</h6>
            </div>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-tt" class="nav-link active" data-toggle="tab">
                        <i class="icon-list mr-1"></i> All Timetables ({{ $tt_records->count() }})
                    </a>
                </li>
                @if($my_classes->count() > 0)
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                        <i class="icon-filter3 mr-1"></i> By Class
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                        @foreach($my_classes as $mc)
                            <a href="#ttr{{ $mc->id }}" class="dropdown-item" data-toggle="tab">{{ $mc->name }}</a>
                        @endforeach
                    </div>
                </li>
                @endif
                @if(Qs::userIsTeamSA())
                <li class="nav-item">
                    <a href="#add-tt" class="nav-link" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> Create Timetable
                    </a>
                </li>
                @endif
            </ul>

            <div class="tab-content">
                <!-- All Timetables Overview -->
                <div class="tab-pane fade show active" id="all-tt">
                    @if($tt_records->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-calendar3"></i>
                            <h5>No Timetables Created</h5>
                            <p>Generate routine schedules for weekly class periods or examination sessions.</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Schedule Title</th>
                                <th>Assigned Class</th>
                                <th>Schedule Type</th>
                                <th>Academic Session</th>
                                <th class="text-right" style="width: 150px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($tt_records as $ttr)
                                <tr>
                                    <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $ttr->name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                            {{ $ttr->my_class->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-semibold px-2 py-1">
                                            {{ $ttr->exam_id ? $ttr->exam->name : 'Regular Class Routine' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-muted font-size-xs font-weight-semibold">{{ $ttr->year }}</span>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center">
                                            <a href="{{ route('ttr.show', $ttr->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="View Timetable">
                                                <i class="icon-eye"></i>
                                            </a>
                                            @if(Qs::userIsTeamSA())
                                                <a href="{{ route('ttr.manage', $ttr->id) }}" class="btn btn-xs btn-primary mr-1" title="Manage Schedule Slots">
                                                    <i class="icon-calendar52"></i>
                                                </a>
                                                <a href="{{ route('ttr.edit', $ttr->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit">
                                                    <i class="icon-pencil"></i>
                                                </a>
                                            @endif
                                            @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                <a id="{{ $ttr->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete">
                                                    <i class="icon-trash"></i>
                                                </a>
                                                <form method="post" id="item-delete-{{ $ttr->id }}" action="{{ route('ttr.destroy', $ttr->id) }}" class="hidden">@csrf @method('delete')</form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>

                @if(Qs::userIsTeamSA())
                <div class="tab-pane fade" id="add-tt">
                   <div class="col-md-8 col-lg-6">
                       <form class="ajax-store" method="post" action="{{ route('ttr.store') }}">
                           @csrf
                           <div class="form-group row">
                               <label class="col-lg-3 col-form-label font-weight-semibold">Name <span class="text-danger">*</span></label>
                               <div class="col-lg-9">
                                   <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="e.g. 2026-2027 Class Schedule">
                               </div>
                           </div>

                           <div class="form-group row">
                               <label for="my_class_id" class="col-lg-3 col-form-label font-weight-semibold">Class <span class="text-danger">*</span></label>
                               <div class="col-lg-9">
                                   <select required data-placeholder="Select Class" class="form-control select" name="my_class_id" id="my_class_id">
                                       @foreach($my_classes as $mc)
                                           <option {{ old('my_class_id') == $mc->id ? 'selected' : '' }} value="{{ $mc->id }}">{{ $mc->name }}</option>
                                       @endforeach
                                   </select>
                               </div>
                           </div>

                           <div class="form-group row">
                               <label for="exam_id" class="col-lg-3 col-form-label font-weight-semibold">Schedule Type</label>
                               <div class="col-lg-9">
                                   <select class="select form-control" name="exam_id" id="exam_id">
                                       <option value="">Standard Class Timetable</option>
                                       @foreach($exams as $ex)
                                           <option {{ old('exam_id') == $ex->id ? 'selected' : '' }} value="{{ $ex->id }}">{{ $ex->name }} Examination</option>
                                       @endforeach
                                   </select>
                               </div>
                           </div>

                           <div class="text-right mt-4">
                               <button id="ajax-btn" type="submit" class="btn btn-primary px-3">
                                   Save Timetable <i class="icon-paperplane ml-2"></i>
                               </button>
                           </div>
                       </form>
                   </div>
                </div>
                @endif

                @foreach($my_classes as $mc)
                    <div class="tab-pane fade" id="ttr{{ $mc->id }}">                         <table class="table datatable-button-html5-columns">
                            <thead>
                            <tr>
                                <th>S/N</th>
                                <th>Name</th>
                                <th>Class</th>
                                <th>Type</th>
                                <th>Year</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($tt_records->where('my_class_id', $mc->id) as $ttr)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $ttr->name }}</td>
                                    <td>{{ $ttr->my_class->name }}</td>
                                    <td>{{ ($ttr->exam_id) ? $ttr->exam->name : 'Class TimeTable' }}
                                    <td>{{ $ttr->year }}</td>
                                    <td class="text-center">
                                        <div class="list-icons">
                                            <div class="dropdown">
                                                <a href="#" class="list-icons-item" data-toggle="dropdown">
                                                    <i class="icon-menu9"></i>
                                                </a>

                                                <div class="dropdown-menu dropdown-menu-right">
                                                    {{--View--}}
                                                    <a href="{{ route('ttr.show', $ttr->id) }}" class="dropdown-item"><i class="icon-eye"></i> View</a>

                                                    @if(Qs::userIsTeamSA())
                                                    {{--Manage--}}
                                                    <a href="{{ route('ttr.manage', $ttr->id) }}" class="dropdown-item"><i class="icon-plus-circle2"></i> Manage</a>
                                                    {{--Edit--}}
                                                    <a href="{{ route('ttr.edit', $ttr->id) }}" class="dropdown-item"><i class="icon-pencil"></i> Edit</a>
                                                    @endif

                                                    {{--Delete--}}
                                                    @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                        <a id="{{ $ttr->id }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item"><i class="icon-trash"></i> Delete</a>
                                                        <form method="post" id="item-delete-{{ $ttr->id }}" action="{{ route('ttr.destroy', $ttr->id) }}" class="hidden">@csrf @method('delete')</form>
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
                @endforeach

            </div>
        </div>
    </div>

    {{--TimeTable Ends--}}

@endsection
