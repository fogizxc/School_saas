@extends('layouts.master')
@section('page_title', 'Curriculum & Subjects')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('classes.index') }}" class="btn btn-sm btn-outline-lumora mr-1">
            <i class="icon-windows2 mr-1"></i> Manage Classes
        </a>
        <a href="{{ route('tt.index') }}" class="btn btn-sm btn-outline-lumora">
            <i class="icon-calendar3 mr-1"></i> Timetable Routines
        </a>
    </div>
@endsection

@section('content')

    <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white header-elements-inline py-3" style="border-bottom: 1px solid var(--lumora-grey);">
            <div class="d-flex align-items-center">
                <i class="icon-books mr-2 text-success font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Curriculum Subjects & Faculty Allocations</h6>
            </div>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-subjects" class="nav-link active" data-toggle="tab">
                        <i class="icon-list mr-1"></i> All Subjects ({{ $subjects->count() }})
                    </a>
                </li>
                @if($my_classes->count() > 0)
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                        <i class="icon-filter3 mr-1"></i> By Class
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                        @foreach($my_classes as $c)
                            <a href="#c{{ $c->id }}" class="dropdown-item" data-toggle="tab">{{ $c->name }}</a>
                        @endforeach
                    </div>
                </li>
                @endif
                <li class="nav-item">
                    <a href="#new-subject" class="nav-link" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> Add Subject
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- All Subjects Overview -->
                <div class="tab-pane fade show active" id="all-subjects">
                    @if($subjects->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-books"></i>
                            <h5>No Curriculum Subjects Added</h5>
                            <p>Configure course subjects (e.g. Mathematics, English Language, Physics) for your classes.</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subject Name</th>
                                <th>Code / Short</th>
                                <th>Target Class</th>
                                <th>Assigned Teacher</th>
                                <th class="text-right" style="width: 120px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($subjects as $s)
                                <tr>
                                    <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $s->name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-family: monospace;">
                                            {{ $s->slug }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                            {{ $s->my_class->name }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($s->teacher_id && $s->teacher)
                                            <a target="_blank" href="{{ route('users.show', Qs::hash($s->teacher_id)) }}" class="font-weight-semibold text-primary">
                                                <i class="icon-user-tie mr-1 text-muted"></i>{{ $s->teacher->name }}
                                            </a>
                                        @else
                                            <span class="text-muted font-italic font-size-xs">Not Assigned</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center">
                                            @if(Qs::userIsTeamSA())
                                                <a href="{{ route('subjects.edit', $s->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit Subject">
                                                    <i class="icon-pencil"></i>
                                                </a>
                                            @endif
                                            @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                <a id="{{ $s->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete Subject">
                                                    <i class="icon-trash"></i>
                                                </a>
                                                <form method="post" id="item-delete-{{ $s->id }}" action="{{ route('subjects.destroy', $s->id) }}" class="hidden">@csrf @method('delete')</form>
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

                <!-- Add Subject Tab -->
                <div class="tab-pane fade" id="new-subject">
                    <div class="row">
                        <div class="col-md-8 col-lg-6">
                            <form class="ajax-store" method="post" action="{{ route('subjects.store') }}">
                                @csrf
                                <div class="form-group row">
                                    <label for="name" class="col-lg-3 col-form-label font-weight-semibold">Subject Name <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input id="name" name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="e.g. Mathematics, English Language">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="slug" class="col-lg-3 col-form-label font-weight-semibold">Short Code <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input id="slug" required name="slug" value="{{ old('slug') }}" type="text" class="form-control" placeholder="e.g. MTH, ENG, PHY">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="my_class_id" class="col-lg-3 col-form-label font-weight-semibold">Assigned Class <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <select required data-placeholder="Select Class" class="form-control select" name="my_class_id" id="my_class_id">
                                            <option value=""></option>
                                            @foreach($my_classes as $c)
                                                <option {{ old('my_class_id') == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="teacher_id" class="col-lg-3 col-form-label font-weight-semibold">Subject Teacher <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <select required data-placeholder="Select Teacher" class="form-control select-search" name="teacher_id" id="teacher_id">
                                            <option value=""></option>
                                            @foreach($teachers as $t)
                                                <option {{ old('teacher_id') == Qs::hash($t->id) ? 'selected' : '' }} value="{{ Qs::hash($t->id) }}">{{ $t->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="text-right mt-4">
                                    <button type="submit" class="btn btn-primary px-3">
                                        Save Subject <i class="icon-paperplane ml-2"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Per-Class Tabs -->
                @foreach($my_classes as $c)
                    @php $classSubs = $subjects->where('my_class.id', $c->id); @endphp
                    <div class="tab-pane fade" id="c{{ $c->id }}">
                        @if($classSubs->isEmpty())
                            <div class="lumora-empty-state">
                                <i class="icon-books"></i>
                                <h5>No Subjects for {{ $c->name }}</h5>
                                <p>No course subjects have been allocated to this class yet.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table datatable-button-html5-columns lumora-table table-hover">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Subject Name</th>
                                        <th>Code</th>
                                        <th>Assigned Teacher</th>
                                        <th class="text-right" style="width: 120px;">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($classSubs as $s)
                                        <tr>
                                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                            <td>
                                                <div class="font-weight-bold text-dark font-size-sm">{{ $s->name }}</div>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" style="font-family: monospace;">
                                                    {{ $s->slug }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($s->teacher_id && $s->teacher)
                                                    <a target="_blank" href="{{ route('users.show', Qs::hash($s->teacher_id)) }}" class="font-weight-semibold text-primary">
                                                        <i class="icon-user-tie mr-1 text-muted"></i>{{ $s->teacher->name }}
                                                    </a>
                                                @else
                                                    <span class="text-muted font-italic font-size-xs">Not Assigned</span>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <div class="d-inline-flex align-items-center">
                                                    @if(Qs::userIsTeamSA())
                                                        <a href="{{ route('subjects.edit', $s->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit Subject">
                                                            <i class="icon-pencil"></i>
                                                        </a>
                                                    @endif
                                                    @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                        <a id="{{ $s->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete Subject">
                                                            <i class="icon-trash"></i>
                                                        </a>
                                                        <form method="post" id="item-delete-{{ $s->id }}" action="{{ route('subjects.destroy', $s->id) }}" class="hidden">@csrf @method('delete')</form>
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
                @endforeach

            </div>
        </div>
    </div>

    {{--subject List Ends--}}

@endsection
