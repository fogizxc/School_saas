@extends('layouts.master')
@section('page_title', 'Welcome to Your Next Grade — Scholastic Transition Kit')

@section('content')
<div class="student-portal-wrapper">
    <!-- Header Hero Banner -->
    <div class="card border-0 mb-4 shadow-sm" style="border-radius: 14px; background: #10223D; color: #fff; overflow: hidden; position: relative;">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <span class="badge px-3 py-1 font-size-xs font-weight-bold mb-3" style="background: rgba(245, 158, 11, 0.2); color: #F59E0B; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 20px;">
                        <i class="icon-stars mr-1"></i> Academic Advancement Transition Kit
                    </span>
                    <h2 class="font-weight-bold text-white mb-2" style="font-size: 28px; letter-spacing: -0.5px;">
                        Academic Progression — {{ $sr->user ? $sr->user->name : 'Student' }}
                    </h2>
                    <p class="font-size-md text-white-50 mb-4" style="max-width: 600px; line-height: 1.6;">
                        Welcome to your preparatory portal for <strong class="text-white">{{ $nextClass ? $nextClass->name : ($myClass ? $myClass->name : 'Advanced Grade') }}</strong>. 
                        Explore your prescribed library booklist, meet your faculty instructors, and review key syllabus milestones for the new academic year.
                    </p>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
                        <a href="{{ route('student.promotion_certificate') }}" class="btn btn-warning font-weight-bold px-3 py-2 text-dark shadow-sm" style="border-radius: 8px;">
                        @php
                            $promoCertUrl = \App\Helpers\Qs::userIsParent()
                                ? route('parent.promotion_certificate', $sr->id)
                                : route('student.promotion_certificate');
                        @endphp
                        <a href="{{ $promoCertUrl }}" class="btn btn-warning font-weight-bold px-3 py-2 text-dark shadow-sm" style="border-radius: 8px;">
                            <i class="icon-certificate mr-1"></i> View Promotion Certificate
                        </a>
                        <a href="#booklist-section" class="btn btn-outline-light font-weight-semibold px-3 py-2" style="border-radius: 8px;">
                            <i class="icon-books mr-1"></i> Prescribed Booklist
                        </a>
                    </div>
                </div>
                <div class="col-md-4 text-center d-none d-md-block">
                    <div style="font-size: 110px; color: rgba(255, 255, 255, 0.15);">
                        <i class="icon-graduation"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3-Pillar Overview Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card p-3 shadow-sm border-0 h-100" style="background: #ffffff; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center mb-2">
                    <div class="p-2 rounded mr-3" style="background: #EFF6FF; color: #2563EB;">
                        <i class="icon-book font-size-lg"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">Prescribed Texts</div>
                        <h5 class="mb-0 font-weight-bold text-dark">{{ $books->count() }} Library References</h5>
                    </div>
                </div>
                <p class="font-size-xs text-muted mb-0">Core textbooks and supplementary readers reserved for your cohort.</p>
            </div>
        </div>
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card p-3 shadow-sm border-0 h-100" style="background: #ffffff; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center mb-2">
                    <div class="p-2 rounded mr-3" style="background: #ECFDF5; color: #059669;">
                        <i class="icon-tree6 font-size-lg"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">Curricular Subjects</div>
                        <h5 class="mb-0 font-weight-bold text-dark">{{ $subjects->count() }} Learning Units</h5>
                    </div>
                </div>
                <p class="font-size-xs text-muted mb-0">Specialized disciplines tailored for advanced grade level rigor.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 shadow-sm border-0 h-100" style="background: #ffffff; border-radius: 12px; border: 1px solid #E2E8F0;">
                <div class="d-flex align-items-center mb-2">
                    <div class="p-2 rounded mr-3" style="background: #FEF3C7; color: #D97706;">
                        <i class="icon-users4 font-size-lg"></i>
                    </div>
                    <div>
                        <div class="font-size-xs text-muted text-uppercase font-weight-bold">Faculty Cadre</div>
                        <h5 class="mb-0 font-weight-bold text-dark">Assigned Mentors</h5>
                    </div>
                </div>
                <p class="font-size-xs text-muted mb-0">Dedicated educators guiding your academic and personal growth.</p>
            </div>
        </div>
    </div>

    <!-- Section 1: Prescribed Library Booklist -->
    <div id="booklist-section" class="card shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #E2E8F0;">
        <div class="card-header bg-light d-flex justify-content-between align-items-center" style="padding: 18px 24px;">
            <div>
                <h5 class="mb-0 font-weight-bold text-dark">
                    <i class="icon-books mr-1 text-primary"></i> Prescribed Library Booklist & Core Readers
                </h5>
                <span class="font-size-xs text-muted">Reserved copies available at the campus library desk</span>
            </div>
            <span class="badge badge-primary font-weight-bold font-size-xs px-2 py-1">Grade: {{ $nextClass ? $nextClass->name : ($myClass ? $myClass->name : 'Advanced') }}</span>
        </div>

        <div class="card-body p-4">
            <div class="row">
                @forelse($books as $b)
                    <div class="col-md-4 col-sm-6 mb-3">
                        <div class="p-3 border rounded h-100 d-flex flex-column justify-content-between" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge badge-light border text-muted font-size-xs">{{ $b->author ?: 'Prescribed Text' }}</span>
                                    <span class="badge badge-success font-size-xs">In Circulation</span>
                                </div>
                                <h6 class="font-weight-bold text-dark mb-1">{{ $b->name }}</h6>
                                <p class="text-muted font-size-xs mb-2">{{ $b->description ?: 'Essential curriculum reader prescribed by the academic board.' }}</p>
                            </div>
                            <div class="pt-2 border-top border-light font-size-xs text-muted d-flex justify-content-between">
                                <span>Shelf: <strong>{{ $b->location ?: 'Main Stack' }}</strong></span>
                                <span>Copies: <strong>{{ $b->total_copies ?: 10 }}</strong></span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-4 text-muted">
                        Prescribed textbook lists are currently being cataloged by the Head Librarian.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Section 2: Curricular Subjects & Faculty Overview -->
    <div class="card shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #E2E8F0;">
        <div class="card-header bg-light d-flex justify-content-between align-items-center" style="padding: 18px 24px;">
            <div>
                <h5 class="mb-0 font-weight-bold text-dark">
                    <i class="icon-graduation2 mr-1 text-success"></i> Upcoming Curriculum & Faculty Instructors
                </h5>
                <span class="font-size-xs text-muted">Subjects syllabus overview and dedicated academic mentors</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="font-weight-bold font-size-xs text-uppercase">Subject Title</th>
                        <th class="font-weight-bold font-size-xs text-uppercase">Subject Code / Slug</th>
                        <th class="font-weight-bold font-size-xs text-uppercase">Assigned Faculty</th>
                        <th class="font-weight-bold font-size-xs text-uppercase text-right">Academic Department</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subjects as $sub)
                        <tr>
                            <td>
                                <span class="font-weight-bold text-dark">{{ $sub->name }}</span>
                            </td>
                            <td>
                                <code class="font-weight-bold text-primary">{{ $sub->slug ?: strtoupper(substr($sub->name, 0, 4)) }}</code>
                            </td>
                            <td>
                                <span class="font-weight-semibold text-secondary">
                                    <i class="icon-user-tie mr-1 text-muted"></i> {{ $sub->teacher ? $sub->teacher->name : 'Department Faculty' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <span class="badge badge-light border text-dark font-size-xs font-weight-semibold">Core Curriculum</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-3 text-muted">Standard Grade syllabus registered.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
