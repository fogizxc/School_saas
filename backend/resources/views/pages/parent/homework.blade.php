@extends('layouts.master')
@section('page_title', 'Homework & Assignments')

@section('content')
{{-- Header --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="font-weight-bold mb-1" style="color: #4E0D1B; font-size: 26px;">Homework & Assignments</h2>
        <div style="color: #4B5563; font-size: 14.5px;">
            Active class tasks, study materials, and due dates for <strong>{{ $selectedChild->user->name ?? 'Student' }}</strong>
        </div>
    </div>

    {{-- Multi-Child Switcher --}}
    @if($children->count() > 1)
        <div class="d-flex align-items-center mt-3 mt-md-0" style="gap: 10px;">
            @foreach($children as $ch)
                @php
                    $isActive = ($selectedChild && $selectedChild->id == $ch->id);
                    $childPhoto = $ch->user->photo ?: \App\Helpers\Qs::getDefaultUserImage();
                @endphp
                <a href="{{ route('parent.homework', ['child' => $ch->id]) }}"
                   class="parent-child-pill {{ $isActive ? 'active' : 'inactive' }}">
                    @if($isActive)
                        <div class="parent-child-check-badge"><i class="icon-checkmark3" style="font-size: 9px;"></i></div>
                    @endif
                    <img src="{{ $childPhoto }}" class="rounded-circle mr-2" style="width: 28px; height: 28px; object-fit: cover;">
                    <span style="font-size: 12.5px; font-weight: 700;">{{ $ch->user->name }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>

{{-- Quick Assignment Status Counters --}}
<div class="row mb-4">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Total Assigned</div>
            <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 32px;">{{ $homeworkList->count() }}</div>
            <span class="badge badge-light border mt-1">Current Term</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Pending Submissions</div>
            <div class="font-weight-bold mt-1" style="color: #4E0D1B; font-size: 32px;">{{ $homeworkList->where('status', 'pending')->count() }}</div>
            <span class="badge badge-danger mt-1" style="background: #4E0D1B;">Requires Action</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Completed Tasks</div>
            <div class="font-weight-bold mt-1 text-success" style="font-size: 32px;">{{ $homeworkList->where('status', 'completed')->count() }}</div>
            <span class="badge badge-success mt-1">Submitted</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="parent-card p-3 text-center">
            <div style="color: #6B7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">Evaluated &amp; Graded</div>
            <div class="font-weight-bold mt-1" style="color: #C6A879; font-size: 32px;">{{ $homeworkList->where('status', 'evaluated')->count() }}</div>
            <span class="badge badge-light border mt-1">{{ $homeworkList->where('status', 'evaluated')->count() }} Evaluated</span>
        </div>
    </div>
</div>

{{-- Assignments Cards List --}}
<div class="row">
    @forelse($homeworkList as $hw)
        <div class="col-lg-6 mb-4">
            <div class="parent-card h-100 p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge px-2 py-1 font-weight-bold text-uppercase" style="background: #10223D; color: #FFFFFF; font-size: 11px;">
                            {{ $hw['subject'] }}
                        </span>
                        @if($hw['status'] === 'pending')
                            <span class="badge badge-danger px-2 py-1" style="background: #4E0D1B;">
                                <i class="icon-alarm mr-1"></i> Due {{ $hw['due_date'] }}
                            </span>
                        @elseif($hw['status'] === 'completed')
                            <span class="badge badge-success px-2 py-1">
                                <i class="icon-checkmark mr-1"></i> Completed
                            </span>
                        @else
                            <span class="badge px-2 py-1" style="background: #C6A879; color: #FFFFFF;">
                                <i class="icon-star-full2 mr-1"></i> Score: {{ $hw['score'] }}
                            </span>
                        @endif
                    </div>

                    <h5 class="font-weight-bold mb-2" style="color: #10223D; font-size: 17px; line-height: 1.3;">
                        {{ $hw['title'] }}
                    </h5>

                    <p class="text-muted font-size-sm mb-3" style="line-height: 1.5;">
                        {{ $hw['instructions'] }}
                    </p>
                </div>

                <div class="pt-3 border-top d-flex justify-content-between align-items-center" style="border-color: rgba(78, 13, 27, 0.1) !important;">
                    <div class="font-size-xs text-muted">
                        <i class="icon-user-tie mr-1"></i> Instructor: <strong>{{ $hw['teacher'] }}</strong>
                    </div>

                    @if($hw['status'] === 'pending')
                        <form method="post" action="{{ route('parent.homework.complete', $hw['id']) }}">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedChild ? ($selectedChild->user_id ?? $selectedChild->id) : '' }}">
                            <button type="submit" class="btn btn-xs font-weight-bold" style="background: #10223D; color: #FFFFFF; border-radius: 6px; padding: 5px 12px;">
                                <i class="icon-checkmark mr-1"></i> Mark as Done
                            </button>
                        </form>
                    @else
                        <span class="text-success font-size-xs font-weight-bold">
                            <i class="icon-checkmark-circle mr-1"></i> Verified by Parent
                        </span>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="parent-card p-4 text-center text-muted">
                No homework or coursework tasks are assigned yet for this child.
            </div>
        </div>
    @endforelse
</div>
@endsection
