@extends('layouts.master')
@section('page_title', 'Teacher Portal — Communications')

@section('content')
<div class="teacher-portal-wrapper">

    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4" style="background: #E8F5E9; border-color: #4CAF50; color: #1B5E20; border-radius: 12px;">
            <span class="font-weight-semibold"><i class="icon-checkmark-circle mr-1"></i> Sent!</span> {{ session('flash_success') }}
        </div>
    @endif

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 24px; letter-spacing: -0.5px;">Parent-Teacher Communications & Pastoral Messaging</h2>
            <p class="text-muted mb-0 font-size-sm">Direct, synchronized message threads with parents and guardians of students in <strong>{{ $activeClass }}</strong>.</p>
        </div>
        <div class="mt-2 mt-md-0 d-flex align-items-center">
            <span class="badge badge-gold-ring p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-bubbles4 mr-1"></i> Two-Way Sync Active With Parent Portal
            </span>
        </div>
    </div>

    <div class="row">
        <!-- Message Threads Column -->
        <div class="col-lg-5 mb-4">
            <div class="teacher-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="teacher-card-title mb-0 font-weight-bold"><i class="icon-bubbles mr-2 text-warning"></i> Inbox Threads</h5>
                    <span class="badge badge-light-blue px-2 py-1 font-size-xs font-weight-bold">{{ count($messages) }} Conversations</span>
                </div>

                <div class="threads-container">
                    @foreach($messages as $idx => $m)
                        <div class="thread-item p-3 rounded mb-2 cursor-pointer {{ $idx == 0 ? 'active-thread' : '' }}" onclick="selectThread('{{ $m['id'] }}', '{{ addslashes($m['parent_name']) }}', '{{ addslashes($m['relation']) }}', '{{ addslashes($m['subject']) }}', '{{ addslashes($m['snippet']) }}', '{{ $m['avatar'] }}', '{{ $m['time'] }}')" style="background: {{ $idx == 0 ? 'rgba(213, 175, 98, 0.15)' : '#FAF6F0' }}; border: 1.5px solid {{ $idx == 0 ? '#D5AF62' : '#ECE4D8' }}; cursor: pointer;">
                            <div class="d-flex align-items-start">
                                <img src="{{ $m['avatar'] }}" alt="{{ $m['parent_name'] }}" class="rounded-circle mr-3" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid #D5AF62;">
                                <div class="flex-grow-1 min-width-0">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <h6 class="font-weight-bold text-dark mb-0 font-size-sm text-truncate">{{ $m['parent_name'] }}</h6>
                                        <span class="font-size-xs text-muted">{{ $m['time'] }}</span>
                                    </div>
                                    <div class="font-size-xs text-muted mb-1">{{ $m['relation'] }}</div>
                                    <div class="font-size-xs font-weight-bold text-dark text-truncate">{{ $m['subject'] }}</div>
                                    <p class="font-size-xs text-muted mb-0 text-truncate" style="max-width: 260px;">{{ $m['snippet'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Selected Conversation & Reply Column -->
        <div class="col-lg-7 mb-4">
            <div class="teacher-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <!-- Active Thread Header -->
                    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center">
                            <img id="activeParentAvatar" src="{{ $messages[0]['avatar'] ?? asset('assets/images/parent-sarah.jpg') }}" class="rounded-circle mr-3" style="width: 48px; height: 48px; object-fit: cover; border: 2px solid #D5AF62;">
                            <div>
                                <h5 id="activeParentName" class="font-weight-bold text-dark mb-0" style="font-size: 16px;">
                                    {{ $messages[0]['parent_name'] ?? 'Sarah Jenkins' }}
                                </h5>
                                <span id="activeParentRelation" class="font-size-xs text-muted">
                                    {{ $messages[0]['relation'] ?? "Leo's Mother" }} • Parent Portal Verified
                                </span>
                            </div>
                        </div>
                        <span class="badge badge-success px-2 py-1 font-size-xs font-weight-bold" style="background: #E8F5E9; color: #2E7D32;">
                            <i class="icon-checkmark-circle mr-1"></i> Active Thread
                        </span>
                    </div>

                    <!-- Conversation History Bubble -->
                    <div class="chat-bubble-container mb-4" style="max-height: 280px; overflow-y: auto;">
                        <!-- Incoming Parent Message -->
                        <div class="d-flex align-items-start mb-3">
                            <div class="p-3 rounded" style="background: #FAF6F0; border: 1px solid #ECE4D8; max-width: 85%;">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="font-weight-bold font-size-xs text-dark" id="bubbleSubject">
                                        {{ $messages[0]['subject'] ?? 'Homework Assistance in Math' }}
                                    </span>
                                    <span class="font-size-xs text-muted ml-3" id="bubbleTime">
                                        {{ $messages[0]['time'] ?? '10:45 AM' }}
                                    </span>
                                </div>
                                <p class="font-size-sm text-dark mb-0 leading-relaxed" id="bubbleBody">
                                    {{ $messages[0]['snippet'] ?? 'Can Leo attend tutorial after school for factorization questions?' }}
                                </p>
                            </div>
                        </div>

                        <!-- Teacher Standard Response Placeholder -->
                        <div class="d-flex align-items-start justify-content-end mb-3">
                            <div class="p-3 rounded text-white" style="background: #14243A; max-width: 85%;">
                                <div class="font-weight-bold font-size-xs mb-1" style="color: #D5AF62;">
                                    {{ Auth::user()->name ?: 'Mrs. Sarah Davis' }} (You)
                                </div>
                                <p class="font-size-sm mb-0 leading-relaxed" style="color: #FAF6F0;">
                                    Certainly! I hold tutorial clinics on Tuesdays and Thursdays at 2:30 PM in Room 102. Leo is very welcome to join and bring his workbook.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reply Input Box -->
                <form method="POST" action="{{ route('teacher.communications.reply') }}" class="pt-3 border-top">
                    @csrf
                    <input type="hidden" name="msg_id" id="formMsgId" value="{{ $messages[0]['id'] ?? 'MSG-101' }}">
                    <div class="form-group mb-2">
                        <textarea name="reply" class="form-control" rows="3" placeholder="Type your response to the parent..." required style="border-radius: 8px; font-size: 13.5px;"></textarea>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-size-xs text-muted"><i class="icon-lock2 mr-1"></i> Encrypted pastoral correspondence</span>
                        <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2">
                            <i class="icon-paperplane mr-1"></i> Send Reply to Parent
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
function selectThread(id, name, relation, subject, body, avatar, time) {
    document.getElementById('formMsgId').value = id;
    document.getElementById('activeParentName').textContent = name;
    document.getElementById('activeParentRelation').textContent = relation + ' • Parent Portal Verified';
    document.getElementById('activeParentAvatar').src = avatar;
    document.getElementById('bubbleSubject').textContent = subject;
    document.getElementById('bubbleBody').textContent = body;
    document.getElementById('bubbleTime').textContent = time;

    var items = document.querySelectorAll('.thread-item');
    items.forEach(function(i) {
        i.style.background = '#FAF6F0';
        i.style.borderColor = '#ECE4D8';
    });
    event.currentTarget.style.background = 'rgba(213, 175, 98, 0.15)';
    event.currentTarget.style.borderColor = '#D5AF62';
}
</script>
@endsection
