@extends('layouts.master')
@section('page_title', 'Teacher Portal — Noticeboard')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Staff Noticeboard & School Circulars</h2>
            <p class="text-muted mb-0 font-size-sm">Official faculty circulars, administrative memos, exam schedules, and academic directives.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-newspaper mr-1"></i> {{ count($notices) }} Active School Circulars
            </span>
        </div>
    </div>

    <!-- Notices Grid -->
    <div class="row">
        @forelse($notices as $n)
            <div class="col-lg-6 mb-4">
                <div class="teacher-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge badge-light-blue font-weight-bold px-2 py-1 font-size-xs">
                                Audience: {{ ucfirst($n->audience ?? 'Faculty & Staff') }}
                            </span>
                            <span class="font-size-xs text-muted">
                                <i class="icon-calendar mr-1"></i> {{ $n->created_at ? $n->created_at->format('M d, Y') : date('M d, Y') }}
                            </span>
                        </div>
                        <h5 class="font-weight-bold text-dark mb-2" style="font-size: 16.5px;">{{ $n->title }}</h5>
                        <p class="font-size-sm text-muted mb-3 leading-relaxed" style="line-height: 1.6;">
                            {{ $n->content ?? $n->description }}
                        </p>
                    </div>
                    <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                        <span class="font-size-xs text-muted"><i class="icon-office mr-1"></i> Principal's Directorate</span>
                        <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                            Verified Circular
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="teacher-card p-5 text-center text-muted">
                    <i class="icon-newspaper font-size-lg mb-2 d-block" style="font-size: 32px;"></i>
                    No staff notices currently published.
                </div>
            </div>
        @endforelse
    </div>

</div>
@endsection
