@extends('layouts.master')
@section('page_title', 'Manage Exams & Assessment Formulas')
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h6 class="card-title font-weight-bold">Manage Exams & Flexible Assessment Components</h6>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs nav-tabs-highlight">
                <li class="nav-item"><a href="#all-exams" class="nav-link active" data-toggle="tab"><i class="icon-list mr-2"></i> All Scheduled Exams</a></li>
                <li class="nav-item"><a href="#new-exam" class="nav-link" data-toggle="tab"><i class="icon-plus2 mr-2"></i> Schedule New Exam</a></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="all-exams">
                    <table class="table datatable-button-html5-columns">
                        <thead>
                        <tr>
                            <th>S/N</th>
                            <th>Exam Name & Category</th>
                            <th>Term</th>
                            <th>Component Split</th>
                            <th>Pass %</th>
                            <th>Annual Gate</th>
                            <th>Session</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($exams as $ex)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $ex->name }}</div>
                                    <span class="badge badge-light text-uppercase font-size-xs mt-1">
                                        {{ str_replace('_', ' ', $ex->category ?: 'term_exam') }}
                                    </span>
                                </td>
                                <td><span class="badge badge-light-blue font-weight-bold">Term {{ $ex->term }}</span></td>
                                <td>
                                    <span class="font-size-xs text-muted">
                                        CA: <strong>{{ $ex->assessment_weight ?: 40 }}</strong> | Theory: <strong>{{ $ex->theory_weight ?: 60 }}</strong>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-info font-weight-bold">{{ $ex->pass_percentage ?: 33 }}%</span>
                                </td>
                                <td>
                                    @if($ex->is_final)
                                        <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                                            <i class="icon-stairs-up mr-1"></i> Final Promotion Exam
                                        </span>
                                    @else
                                        <span class="badge badge-light text-muted font-size-xs">Progressive</span>
                                    @endif
                                </td>
                                <td>{{ $ex->year }}</td>
                                <td class="text-center">
                                    <div class="list-icons">
                                        <div class="dropdown">
                                            <a href="#" class="list-icons-item" data-toggle="dropdown">
                                                <i class="icon-menu9"></i>
                                            </a>

                                            <div class="dropdown-menu dropdown-menu-left">
                                                @if(Qs::userIsTeamSA())
                                                    <a href="{{ route('exams.edit', $ex->id) }}" class="dropdown-item"><i class="icon-pencil"></i> Edit Formula</a>
                                                @endif
                                                @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                                    <a id="{{ $ex->id }}" onclick="confirmDelete(this.id)" href="#" class="dropdown-item text-danger"><i class="icon-trash"></i> Delete</a>
                                                    <form method="post" id="item-delete-{{ $ex->id }}" action="{{ route('exams.destroy', $ex->id) }}" class="hidden">@csrf @method('delete')</form>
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

                <div class="tab-pane fade" id="new-exam">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-info border-0 alert-dismissible" style="background: #EFF6FF; color: #1E40AF; border-radius: 8px;">
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                                <span><i class="icon-info22 mr-2"></i> You are scheduling an Examination for Academic Session <strong>{{ Qs::getSetting('current_session') }}</strong>. Assessment formulas are customizable per exam by school leadership.</span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <form method="post" action="{{ route('exams.store') }}">
                                @csrf
                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Exam Title <span class="text-danger">*</span></label>
                                    <div class="col-lg-9">
                                        <input name="name" value="{{ old('name') }}" required type="text" class="form-control" placeholder="e.g. Annual Final Examination, Mid-Term Assessment">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="category" class="col-lg-3 col-form-label font-weight-semibold">Exam Category</label>
                                    <div class="col-lg-9">
                                        <select class="form-control select" name="category" id="category">
                                            <option value="term_exam">Terminal Examination</option>
                                            <option value="mid_term">Mid-Term Assessment</option>
                                            <option value="unit_test">Unit Test / Formative Evaluation</option>
                                            <option value="final_exam">Annual Final Promotion Exam</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label for="term" class="col-lg-3 col-form-label font-weight-semibold">Term / Sequence</label>
                                    <div class="col-lg-9">
                                        <select class="form-control select-search" name="term" id="term">
                                            <option value="1">Term 1 / Semester 1</option>
                                            <option value="2">Term 2 / Semester 2</option>
                                            <option value="3">Term 3 / Semester 3</option>
                                            <option value="4">Term 4 / Mid-Quarter</option>
                                            <option value="5">Term 5 / Annual Final</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Components Split</label>
                                    <div class="col-lg-4">
                                        <div class="input-group">
                                            <span class="input-group-prepend"><span class="input-group-text font-size-xs">CA:</span></span>
                                            <input name="assessment_weight" type="number" min="0" max="100" class="form-control text-center" value="{{ old('assessment_weight', 40) }}" placeholder="CA Max">
                                        </div>
                                    </div>
                                    <div class="col-lg-5">
                                        <div class="input-group">
                                            <span class="input-group-prepend"><span class="input-group-text font-size-xs">Theory:</span></span>
                                            <input name="theory_weight" type="number" min="0" max="100" class="form-control text-center" value="{{ old('theory_weight', 60) }}" placeholder="Theory Max">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Passing Threshold (%)</label>
                                    <div class="col-lg-9">
                                        <input name="pass_percentage" type="number" min="1" max="100" class="form-control" value="{{ old('pass_percentage', 33) }}" placeholder="e.g. 33 for CBSE, 40 for State Board">
                                        <span class="form-text text-muted font-size-xs">Minimum score percentage required across each subject for auto-promotion.</span>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-lg-3 col-form-label font-weight-semibold">Annual Promotion</label>
                                    <div class="col-lg-9">
                                        <div class="custom-control custom-checkbox mt-2">
                                            <input type="checkbox" name="is_final" value="1" class="custom-control-input" id="is_final">
                                            <label class="custom-control-label font-weight-semibold text-dark" for="is_final">
                                                Designate as Annual Final Exam (Triggers automated class progression when results are published)
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <button type="submit" class="btn btn-primary font-weight-bold px-3 py-2">
                                        <i class="icon-paperplane mr-1"></i> Save Examination Formula
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
