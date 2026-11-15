@extends('layouts.master')
@section('page_title', 'Edit Exam - '.$ex->name. ' ('.$ex->year.')')
@section('content')

    <div class="card">
        <div class="card-header header-elements-inline">
            <h6 class="card-title font-weight-bold">Edit Examination Formula</h6>
            {!! Qs::getPanelOptions() !!}
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <form method="post" action="{{ route('exams.update', $ex->id) }}">
                        @csrf @method('PUT')
                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-semibold">Name <span class="text-danger">*</span></label>
                            <div class="col-lg-9">
                                <input name="name" value="{{ $ex->name }}" required type="text" class="form-control" placeholder="Name of Exam">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="category" class="col-lg-3 col-form-label font-weight-semibold">Exam Category</label>
                            <div class="col-lg-9">
                                <select class="form-control select" name="category" id="category">
                                    <option {{ $ex->category == 'term_exam' ? 'selected' : '' }} value="term_exam">Terminal Examination</option>
                                    <option {{ $ex->category == 'mid_term' ? 'selected' : '' }} value="mid_term">Mid-Term Assessment</option>
                                    <option {{ $ex->category == 'unit_test' ? 'selected' : '' }} value="unit_test">Unit Test / Formative Evaluation</option>
                                    <option {{ $ex->category == 'final_exam' ? 'selected' : '' }} value="final_exam">Annual Final Promotion Exam</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="term" class="col-lg-3 col-form-label font-weight-semibold">Term / Sequence</label>
                            <div class="col-lg-9">
                                <select class="form-control select-search" name="term" id="term">
                                    <option {{ $ex->term == 1 ? 'selected' : '' }} value="1">Term 1 / Semester 1</option>
                                    <option {{ $ex->term == 2 ? 'selected' : '' }} value="2">Term 2 / Semester 2</option>
                                    <option {{ $ex->term == 3 ? 'selected' : '' }} value="3">Term 3 / Semester 3</option>
                                    <option {{ $ex->term == 4 ? 'selected' : '' }} value="4">Term 4 / Mid-Quarter</option>
                                    <option {{ $ex->term == 5 ? 'selected' : '' }} value="5">Term 5 / Annual Final</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-semibold">Components Split</label>
                            <div class="col-lg-4">
                                <div class="input-group">
                                    <span class="input-group-prepend"><span class="input-group-text font-size-xs">CA:</span></span>
                                    <input name="assessment_weight" type="number" min="0" max="100" class="form-control text-center" value="{{ $ex->assessment_weight ?: 40 }}" placeholder="CA Max">
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="input-group">
                                    <span class="input-group-prepend"><span class="input-group-text font-size-xs">Theory:</span></span>
                                    <input name="theory_weight" type="number" min="0" max="100" class="form-control text-center" value="{{ $ex->theory_weight ?: 60 }}" placeholder="Theory Max">
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-semibold">Passing Threshold (%)</label>
                            <div class="col-lg-9">
                                <input name="pass_percentage" type="number" min="1" max="100" class="form-control" value="{{ $ex->pass_percentage ?: 33 }}">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-lg-3 col-form-label font-weight-semibold">Annual Promotion</label>
                            <div class="col-lg-9">
                                <div class="custom-control custom-checkbox mt-2">
                                    <input type="checkbox" name="is_final" value="1" class="custom-control-input" id="is_final" {{ $ex->is_final ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-semibold text-dark" for="is_final">
                                        Designate as Annual Final Exam (Triggers automated class progression when results are published)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-primary font-weight-bold px-3 py-2">
                                <i class="icon-paperplane mr-1"></i> Update Exam Formula
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
