@extends('layouts.master')
@section('page_title', 'Class Sections & Divisions')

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
                <i class="icon-grid52 mr-2 text-info font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Class Sections & Teacher Allocations</h6>
            </div>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-sections" class="nav-link active" data-toggle="tab">
                        <i class="icon-list mr-1"></i> All Sections ({{ $sections->count() }})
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
                    <a href="#new-section" class="nav-link" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> Create New Section
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- All Sections Overview -->
                <div class="tab-pane fade show active" id="all-sections">
                    @if($sections->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-grid52"></i>
                            <h5>No Class Sections Configured</h5>
                            <p>Sections represent classroom divisions (e.g. Diamond, Gold, Section A) assigned to classes.</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Section Name</th>
                                <th>Assigned Class</th>
                                <th>Class Teacher</th>
                                <th class="text-right" style="width: 120px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($sections as $s)
                                <tr>
                                    <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="d-inline-flex align-items-center">
                                            <span class="font-weight-bold text-dark font-size-sm mr-2">{{ $s->name }}</span>
                                            @if($s->active)
                                                <span class="badge badge-success font-size-xs px-2 py-0">Active</span>
                                            @endif
                                        </div>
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
                                                <a href="{{ route('sections.edit', $s->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit Section">
                                                    <i class="icon-pencil"></i>
                                                </a>
                                            @endif
                                            @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                <a id="{{ $s->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete Section">
                                                    <i class="icon-trash"></i>
                                                </a>
                                                <form method="post" id="item-delete-{{ $s->id }}" action="{{ route('sections.destroy', $s->id) }}" class="hidden">@csrf @method('delete')</form>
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

                <!-- Create New Section Tab -->
                <div class="tab-pane fade" id="new-section">
                    <div class="row">
                        <div class="col-md-8 col-lg-6">
                            <form class="ajax-store" method="post" action="{{ route('sections.store') }}">
                                @csrf
                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Section Name <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="e.g. A, B, Gold, Diamond">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="my_class_id" class="col-lg-3 col-form-label font-weight-semibold">Assigned Class <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <select required data-placeholder="Select Class" class="form-control select" name="my_class_id" id="my_class_id">
                                            @foreach($my_classes as $c)
                                                <option {{ old('my_class_id') == $c->id ? 'selected' : '' }} value="{{ $c->id }}">{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="teacher_id" class="col-lg-3 col-form-label font-weight-semibold">Class Teacher</label>
                                    <div class="col-lg-9">
                                        <select data-placeholder="Select Teacher (Optional)" class="form-control select-search" name="teacher_id" id="teacher_id">
                                            <option value="">-- No Teacher Assigned --</option>
                                            @foreach($teachers as $t)
                                                <option {{ old('teacher_id') == Qs::hash($t->id) ? 'selected' : '' }} value="{{ Qs::hash($t->id) }}">{{ $t->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="text-right mt-4">
                                    <button type="submit" class="btn btn-primary px-3">
                                        Save Section <i class="icon-paperplane ml-2"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Per-Class Section Tabs -->
                @foreach($my_classes as $d)
                    @php $classSecs = $sections->where('my_class.id', $d->id); @endphp
                    <div class="tab-pane fade" id="c{{ $d->id }}">
                        @if($classSecs->isEmpty())
                            <div class="lumora-empty-state">
                                <i class="icon-grid52"></i>
                                <h5>No Sections for {{ $d->name }}</h5>
                                <p>No sections are currently configured for this class.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table datatable-button-html5-columns lumora-table table-hover">
                                    <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Section Name</th>
                                        <th>Class Teacher</th>
                                        <th class="text-right" style="width: 120px;">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($classSecs as $s)
                                        <tr>
                                            <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                            <td>
                                                <div class="d-inline-flex align-items-center">
                                                    <span class="font-weight-bold text-dark font-size-sm mr-2">{{ $s->name }}</span>
                                                    @if($s->active)
                                                        <span class="badge badge-success font-size-xs px-2 py-0">Active</span>
                                                    @endif
                                                </div>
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
                                                        <a href="{{ route('sections.edit', $s->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit Section">
                                                            <i class="icon-pencil"></i>
                                                        </a>
                                                    @endif
                                                    @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                        <a id="{{ $s->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete Section">
                                                            <i class="icon-trash"></i>
                                                        </a>
                                                        <form method="post" id="item-delete-{{ $s->id }}" action="{{ route('sections.destroy', $s->id) }}" class="hidden">@csrf @method('delete')</form>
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

    {{--Section List Ends--}}

@endsection
