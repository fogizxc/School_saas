@extends('layouts.master')
@section('page_title', 'Academic Classes & Levels')

@section('page_actions')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('sections.index') }}" class="btn btn-sm btn-outline-lumora mr-1">
            <i class="icon-grid52 mr-1"></i> Manage Sections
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
                <i class="icon-windows2 mr-2 text-primary font-size-lg"></i>
                <h6 class="card-title font-weight-bold mb-0 text-dark">Institutional Class Hierarchy</h6>
            </div>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body p-3">
            <ul class="nav nav-tabs nav-tabs-highlight mb-3">
                <li class="nav-item">
                    <a href="#all-classes" class="nav-link active" data-toggle="tab">
                        <i class="icon-list mr-1"></i> Configured Classes ({{ $my_classes->count() }})
                    </a>
                </li>
                @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                <li class="nav-item">
                    <a href="#new-class" class="nav-link" data-toggle="tab">
                        <i class="icon-plus2 mr-1"></i> Create New Class
                    </a>
                </li>
                @endif
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-classes">
                    @if($my_classes->isEmpty())
                        <div class="lumora-empty-state">
                            <i class="icon-windows2"></i>
                            <h5>No Classes Created Yet</h5>
                            <p>Get started by defining your school's class hierarchy (e.g. Grade 1, Primary 2, JSS 1).</p>
                        </div>
                    @else
                    <div class="table-responsive">
                        <table class="table datatable-button-html5-columns lumora-table table-hover">
                            <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Class Name</th>
                                <th>Class Category / Type</th>
                                <th>Class Roster</th>
                                <th class="text-right" style="width: 140px;">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($my_classes as $c)
                                <tr>
                                    <td class="font-weight-semibold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <a href="{{ route('students.list', $c->id) }}" class="font-weight-bold text-dark font-size-base text-decoration-none hover-primary">
                                            {{ $c->name }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                            {{ $c->class_type->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('students.list', $c->id) }}" class="btn btn-xs btn-outline-lumora font-size-xs">
                                            <i class="icon-users mr-1"></i> View Students
                                        </a>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex align-items-center">
                                            @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                <a href="{{ route('classes.edit', $c->id) }}" class="btn btn-xs btn-outline-lumora mr-1" title="Edit Class">
                                                    <i class="icon-pencil"></i>
                                                </a>
                                                <a id="{{ $c->id }}" onclick="confirmDelete(this.id)" href="#" class="btn btn-xs btn-outline-danger" title="Delete Class">
                                                    <i class="icon-trash"></i>
                                                </a>
                                                <form method="post" id="item-delete-{{ $c->id }}" action="{{ route('classes.destroy', $c->id) }}" class="hidden">@csrf @method('delete')</form>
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

                @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                <div class="tab-pane fade" id="new-class">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info border-0 alert-dismissible mb-4">
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                                <div class="d-flex align-items-center">
                                    <i class="icon-info22 mr-2 font-size-lg"></i>
                                    <span>When a class is created, a default Section (A) will be automatically initialized. Additional sections can be managed at <a target="_blank" class="font-weight-bold" href="{{ route('sections.index') }}">Manage Sections</a>.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 col-lg-6">
                            <form class="ajax-store" method="post" action="{{ route('classes.store') }}">
                                @csrf
                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Class Name <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="e.g. Primary 1, Grade 5, JSS 2">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="class_type_id" class="col-lg-3 col-form-label font-weight-semibold">Class Type <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <select required data-placeholder="Select Class Type" class="form-control select" name="class_type_id" id="class_type_id">
                                            @foreach($class_types as $ct)
                                                <option {{ old('class_type_id') == $ct->id ? 'selected' : '' }} value="{{ $ct->id }}">{{ $ct->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="text-right mt-4">
                                    <button id="ajax-btn" type="submit" class="btn btn-primary px-3">
                                        Save Class <i class="icon-paperplane ml-2"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{--Class List Ends--}}

@endsection
