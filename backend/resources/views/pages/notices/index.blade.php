@extends('layouts.master')
@section('page_title', 'School Noticeboard & Calendar — Lumora')
@section('content')

@php
    $canManageAll = $canManageAll ?? (Qs::userIsSuperAdmin() || Qs::userIsTeamSA() || Qs::userIsAdmin() || Qs::userIsAccountant());
    $allowedAudiences = $allowedAudiences ?? ['all', 'students', 'parents', 'staff'];
@endphp

@if(session('flash_success'))
    <div class="alert alert-success border-0 alert-dismissible mb-3" style="border-radius: 8px;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        {{ session('flash_success') }}
    </div>
@endif
@if(session('flash_danger') || session('pop_error'))
    <div class="alert alert-danger border-0 alert-dismissible mb-3" style="border-radius: 8px;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        {{ session('flash_danger') ?? session('pop_error') }}
    </div>
@endif

<div class="card" style="border-radius: 12px; border: 1px solid #D8DCE2; box-shadow: 0 4px 16px rgba(20, 36, 58, 0.04); background: #ffffff;">
    <div class="card-header header-elements-inline" style="background: #14243A; color: #F5F0E6; border-radius: 12px 12px 0 0; padding: 1.25rem 1.5rem;">
        <div>
            <span class="badge badge-warning text-dark font-weight-bold mr-2 text-uppercase" style="background: #E5C378; letter-spacing: 0.5px;">Official Board</span>
            <h5 class="card-title font-weight-bold d-inline mb-0" style="color: #ffffff;">Noticeboard &amp; School Calendar</h5>
            <div class="small mt-1" style="color: #D8DCE2;">Central broadcast desk for announcements, circulars, and academic calendar dates.</div>
        </div>
        <div class="header-elements">
            @if($canManageAll)
                <button type="button" class="btn btn-sm font-weight-bold" data-toggle="modal" data-target="#newNoticeModal" style="background: #E5C378; color: #14243A; border-radius: 6px;">
                    <i class="icon-plus-circle2 mr-1"></i> Post Announcement
                </button>
            @endif
        </div>
    </div>

    <div class="card-body" style="background: #fafbfc; padding: 1.5rem;">
        <div class="row">
            <!-- Notices List Column -->
            <div class="col-lg-8">
                <!-- Filter Tabs -->
                <div class="d-flex align-items-center flex-wrap mb-3" style="gap: 6px;">
                    <span class="text-muted font-size-sm font-weight-semibold mr-2">Audience:</span>
                    <a href="{{ route('notices.index') }}" class="btn btn-sm {{ !request('audience') ? 'btn-dark' : 'btn-light' }}" style="border-radius: 20px;">All</a>
                    @if($canManageAll || in_array('students', $allowedAudiences))
                        <a href="{{ route('notices.index', ['audience' => 'students']) }}" class="btn btn-sm {{ request('audience') == 'students' ? 'btn-primary' : 'btn-light' }}" style="border-radius: 20px;">Students</a>
                    @endif
                    @if($canManageAll || in_array('parents', $allowedAudiences))
                        <a href="{{ route('notices.index', ['audience' => 'parents']) }}" class="btn btn-sm {{ request('audience') == 'parents' ? 'btn-success' : 'btn-light' }}" style="border-radius: 20px;">Parents</a>
                    @endif
                    @if($canManageAll || in_array('staff', $allowedAudiences))
                        <a href="{{ route('notices.index', ['audience' => 'staff']) }}" class="btn btn-sm {{ request('audience') == 'staff' ? 'btn-info' : 'btn-light' }}" style="border-radius: 20px;">Staff Only</a>
                    @endif
                </div>

                @if($notices->count() > 0)
                    @foreach($notices as $notice)
                        <div class="card mb-3" style="border-radius: 8px; border: 1px solid {{ $notice->priority == 'urgent' ? '#f5c6cb' : '#E2E8F0' }}; background: #ffffff; box-shadow: 0 2px 6px rgba(0,0,0,0.02);">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        @if(!$notice->is_active)
                                            <span class="badge badge-secondary font-weight-bold text-uppercase px-2 py-1 mr-1" style="font-size: 10px;">Inactive</span>
                                        @endif
                                        @if($notice->priority == 'urgent')
                                            <span class="badge badge-danger font-weight-bold text-uppercase px-2 py-1 mr-1" style="font-size: 10px;">Urgent</span>
                                        @elseif($notice->priority == 'high')
                                            <span class="badge badge-warning text-dark font-weight-bold text-uppercase px-2 py-1 mr-1" style="font-size: 10px;">High Priority</span>
                                        @endif
                                        <span class="badge badge-light border text-uppercase font-weight-semibold px-2 py-1" style="font-size: 10px; color: #4A5568;">
                                            Audience: {{ ucfirst($notice->audience) }}
                                        </span>
                                        <h5 class="font-weight-bold mt-2 mb-1" style="color: #14243A; font-size: 1.1rem;">{{ $notice->title }}</h5>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap: 10px;">
                                        @if($canManageAll)
                                            <button type="button" class="btn btn-link text-primary p-0" data-toggle="modal" data-target="#editNoticeModal-{{ $notice->id }}" title="Edit notice"><i class="icon-pencil7 font-size-sm"></i></button>
                                        @endif
                                        @if(Qs::userIsSchoolOwner() || Qs::userIsSuperAdmin())
                                            <form method="POST" action="{{ route('notices.destroy', $notice->id) }}" onsubmit="return confirm('Are you sure you want to delete this notice?');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link text-danger p-0" title="Delete notice"><i class="icon-trash font-size-sm"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-2 text-dark font-size-sm" style="line-height: 1.6; white-space: pre-line;">{{ $notice->content }}</div>

                                <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top text-muted font-size-xs">
                                    <span>
                                        <i class="icon-user font-size-xs mr-1"></i> Posted by {{ $notice->creator->name ?? 'School Administration' }}
                                        &bull; {{ $notice->created_at->diffForHumans() }}
                                    </span>
                                    @if($notice->event_date)
                                        <span class="badge badge-info px-2 py-1" style="font-size: 11px;">
                                            <i class="icon-calendar3 mr-1"></i> Event: {{ $notice->event_date->format('M d, Y') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($canManageAll)
                            <div class="modal fade" id="editNoticeModal-{{ $notice->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden;">
                                        <div class="modal-header text-white" style="background: #14243A; padding: 1rem 1.5rem;">
                                            <h5 class="modal-title font-weight-bold text-white"><i class="icon-pencil7 mr-2 text-warning"></i> Edit Notice</h5>
                                            <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                                        </div>
                                        <form method="POST" action="{{ route('notices.update', $notice->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-body p-4">
                                                <div class="form-group mb-3">
                                                    <label class="font-weight-bold text-dark font-size-sm">Notice Title <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" value="{{ $notice->title }}" class="form-control" required>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="font-weight-bold text-dark font-size-sm">Notice Content <span class="text-danger">*</span></label>
                                                    <textarea name="content" rows="4" class="form-control" required>{{ $notice->content }}</textarea>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 form-group mb-3">
                                                        <label class="font-weight-bold text-dark font-size-sm">Audience</label>
                                                        <select name="audience" class="form-control" required>
                                                            <option value="all" {{ $notice->audience === 'all' ? 'selected' : '' }}>Entire School (All)</option>
                                                            <option value="students" {{ $notice->audience === 'students' ? 'selected' : '' }}>Students Only</option>
                                                            <option value="parents" {{ $notice->audience === 'parents' ? 'selected' : '' }}>Parents Only</option>
                                                            <option value="staff" {{ $notice->audience === 'staff' ? 'selected' : '' }}>Staff Only</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-6 form-group mb-3">
                                                        <label class="font-weight-bold text-dark font-size-sm">Priority</label>
                                                        <select name="priority" class="form-control" required>
                                                            <option value="normal" {{ $notice->priority === 'normal' ? 'selected' : '' }}>Normal</option>
                                                            <option value="high" {{ $notice->priority === 'high' ? 'selected' : '' }}>High Priority</option>
                                                            <option value="urgent" {{ $notice->priority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="font-weight-bold text-dark font-size-sm">Calendar Event Date (Optional)</label>
                                                    <input type="date" name="event_date" value="{{ $notice->event_date ? $notice->event_date->format('Y-m-d') : '' }}" class="form-control">
                                                </div>
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" class="custom-control-input" id="activeSwitch-{{ $notice->id }}" name="is_active" value="1" {{ $notice->is_active ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-semibold text-dark" for="activeSwitch-{{ $notice->id }}">Published / Visible on Board</label>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light">
                                                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary font-weight-bold px-4" style="background: #14243A; border-color: #14243A;">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                    <div class="mt-3">
                        {{ $notices->links() }}
                    </div>
                @else
                    <div class="card p-4 text-center text-muted" style="border-radius: 8px; border: 1px dashed #CBD5E0; background: #ffffff;">
                        <i class="icon-bell-cross icon-2x mb-2 text-secondary"></i>
                        <p class="mb-0 font-weight-semibold">No announcements have been published for this audience filter yet.</p>
                    </div>
                @endif
            </div>

            <!-- School Events & Calendar Sidebar -->
            <div class="col-lg-4">
                <div class="card" style="border-radius: 8px; border: 1px solid #E2E8F0; background: #ffffff;">
                    <div class="card-header bg-light py-2 px-3 border-bottom font-weight-bold" style="color: #14243A;">
                        <i class="icon-calendar52 mr-1 text-primary"></i> Upcoming Academic Events
                    </div>
                    <div class="card-body p-3">
                        @if($upcomingEvents->count() > 0)
                            <div class="list-feed">
                                @foreach($upcomingEvents as $evt)
                                    <div class="list-feed-item {{ $evt->priority == 'urgent' ? 'border-danger' : 'border-primary' }} mb-2">
                                        <div class="text-muted font-size-xs font-weight-semibold text-uppercase">
                                            {{ $evt->event_date->format('D, M d, Y') }}
                                        </div>
                                        <div class="font-weight-bold text-dark font-size-sm">{{ $evt->title }}</div>
                                        <div class="text-muted font-size-xs">{{ \Illuminate\Support\Str::limit($evt->content, 80) }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted small mb-0 text-center py-3">No upcoming dated events scheduled on the school calendar.</p>
                        @endif
                    </div>
                </div>

                <!-- Academic Year Notice Noticebox -->
                <div class="card mt-3" style="border-radius: 8px; border: 1px solid #E5C378; background: #FFFDF9;">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center">
                            <i class="icon-info22 icon-2x mr-2" style="color: #762E42;"></i>
                            <div>
                                <h6 class="font-weight-bold mb-0" style="color: #14243A;">Lumora Isolation Guarantee</h6>
                                <p class="text-muted small mb-0 mt-1">All board announcements and calendar schedules are strictly scoped to your active school institution. No cross-school broadcast leakage.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canManageAll)
<!-- New Notice Modal -->
<div class="modal fade" id="newNoticeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden;">
            <div class="modal-header text-white" style="background: #14243A; padding: 1rem 1.5rem;">
                <h5 class="modal-title font-weight-bold text-white"><i class="icon-megaphone mr-2 text-warning"></i> Post School Notice</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('notices.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Notice Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. Mid-Term Examination Schedule or Annual Sports Day">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-sm">Notice Content <span class="text-danger">*</span></label>
                        <textarea name="content" rows="4" class="form-control" required placeholder="Write detailed notice information, instructions or circular details..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Audience <span class="text-danger">*</span></label>
                            <select name="audience" class="form-control" required>
                                <option value="all">Entire School (All)</option>
                                <option value="students">Students Only</option>
                                <option value="parents">Parents Only</option>
                                <option value="staff">Staff Only</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold text-dark font-size-sm">Priority</label>
                            <select name="priority" class="form-control" required>
                                <option value="normal">Normal</option>
                                <option value="high">High Priority</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label class="font-weight-bold text-dark font-size-sm">Calendar Event Date (Optional)</label>
                        <input type="date" name="event_date" class="form-control">
                        <small class="text-muted">Set a date if this notice corresponds to a scheduled event on the school calendar.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="padding: 0.75rem 1.5rem;">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold px-4" style="background: #14243A; border-color: #14243A;">
                        <i class="icon-paperplane mr-1"></i> Publish Notice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection
