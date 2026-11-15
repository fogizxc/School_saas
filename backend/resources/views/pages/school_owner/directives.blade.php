@extends('layouts.master')
@section('page_title', 'Chancellor Directives & Decrees — School Owner')

@section('content')
<div class="teacher-portal-wrapper">

    {{-- Flash Notifications --}}
    @if(session('flash_success'))
        <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 12px; background: #E8F5E9; color: #1B5E20; font-weight: 600; padding: 14px 20px;">
            <i class="icon-checkmark4 mr-2"></i> {{ session('flash_success') }}
        </div>
    @endif

    {{-- 1. Executive Breadcrumb & Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1">
                <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                    <i class="icon-home2 mr-1"></i> Executive Cockpit
                </a>
                <span class="text-muted mr-2">/</span>
                <span class="font-size-sm font-weight-bold" style="color: #4E0D1B;">Strategic Directives</span>
            </div>
            <h1 class="teacher-greeting-title mb-1" style="font-size: 26px; font-weight: 800; color: #10223D; letter-spacing: -0.5px;">
                Chancellor Directives &amp; Decrees
            </h1>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                <span class="badge badge-light mr-1" style="color: #4E0D1B; background: #FAF6F0; border: 1px solid rgba(78, 13, 27, 0.1); font-size: 11.5px; font-weight: 600;">
                    <i class="icon-megaphone mr-1"></i> Executive Mandates
                </span>
                Authoritative institutional mandates issued by the Chancellor across all academy branches and portals.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm text-white" data-toggle="modal" data-target="#newDirectiveModal" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-plus2 mr-1 text-warning"></i> Issue New Decree
            </button>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px; background: #FFFFFF; border: 1.5px solid #ECE4D8; color: #10223D;">
                <i class="icon-arrow-left52 mr-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Official Directive Banner -->
    <div class="alert alert-styled-left alert-arrow-left alert-bordered mb-3 shadow-sm" style="background: #FFFDF8; border-color: #D5AF62; border-radius: 12px; border-left: 5px solid #4E0D1B !important; padding: 14px 20px;">
        <div class="d-flex align-items-center">
            <i class="icon-megaphone mr-3" style="font-size: 26px; color: #4E0D1B;"></i>
            <div>
                <div class="font-weight-bold text-dark font-size-sm">Sovereign Governance Mandate Authority</div>
                <div class="font-size-xs text-muted">Decrees issued here broadcast immediately across active portals, requiring institutional leadership acknowledgment and enforcing statutory compliance.</div>
            </div>
        </div>
    </div>

    <!-- Friendly Non-Tech Quick Guide Ribbon -->
    <div class="lumora-user-guide-ribbon mb-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 18px;">
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">1</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Click "Issue New Decree" to publish an authoritative policy</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">2</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Target specific groups (All Academy, Faculty, or Parents)</span>
                </div>
                <div class="d-flex align-items-center">
                    <span class="lumora-guide-step-num">3</span>
                    <span style="font-size: 13px; font-weight: 600; color: #10223D;">Activate or archive broadcasts anytime with 1 click</span>
                </div>
            </div>
            <span class="badge badge-light-blue px-3 py-1 font-weight-bold" style="font-size: 11.5px;">
                <i class="icon-info22 mr-1"></i> Decrees Guide
            </span>
        </div>
    </div>

    {{-- 2. Vital Directives Metric Cards --}}
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-broadcast" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Active Mandates</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: #10223D;">
                        <span class="counter-anim" data-target="{{ $activeCount }}">{{ $activeCount }}</span> Active
                    </div>
                    <div class="font-size-xs text-muted">Live across all academy portals</div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3 mb-md-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(220, 38, 38, 0.1); color: #DC2626;">
                    <i class="icon-warning2" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Urgent Directives</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: #DC2626;">
                        <span class="counter-anim" data-target="{{ $urgentCount }}">{{ $urgentCount }}</span> Urgent
                    </div>
                    <div class="font-size-xs text-muted">High priority flashing banners</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-users4" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">Total Reach</div>
                    <div class="font-weight-bold mt-1" style="font-size: 24px; color: #10223D;">
                        <span class="counter-anim" data-target="{{ $totalReach }}">{{ $totalReach }}</span> Connected
                    </div>
                    <div class="font-size-xs text-muted">Students, Parents, Faculty, &amp; Staff</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Directives Table --}}
    <div class="teacher-card p-0 mb-4 overflow-hidden">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap" style="border-color: #ECE4D8 !important; background: #FAF6F0; gap: 10px;">
            <div class="d-flex align-items-center">
                <i class="icon-list3 mr-2" style="font-size: 18px; color: #4E0D1B;"></i>
                <h5 class="teacher-card-title mb-0 font-weight-bold" style="color: #10223D; font-size: 15px;">
                    Registry of Chancellor Decrees &amp; Mandates
                </h5>
            </div>
            <div class="d-flex align-items-center" style="gap: 10px;">
                <input type="text" id="directiveSearchInput" class="form-control form-control-sm" placeholder="Search directives..." style="width: 220px; border-radius: 8px; font-size: 12.5px; border: 1.5px solid #ECE4D8; background: #FFFFFF; padding: 6px 12px;">
                <span class="badge badge-light-blue px-2 py-1 font-weight-bold" style="font-size: 11px;">
                    {{ $directives->total() }} Records
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table student-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="padding: 12px 18px;">Title &amp; Scope</th>
                        <th style="padding: 12px 18px;">Target Audience</th>
                        <th style="padding: 12px 18px;">Priority</th>
                        <th style="padding: 12px 18px;">Published Date</th>
                        <th style="padding: 12px 18px;">Status</th>
                        <th style="padding: 12px 18px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="directivesTableBody">
                    @forelse($directives as $d)
                        <tr>
                            <td style="padding: 14px 18px;">
                                <div class="font-weight-bold text-dark font-size-sm">
                                    {{ $d->title }}
                                </div>
                                <div class="text-muted text-truncate mt-1" style="max-width: 480px; font-size: 12px;">
                                    {{ \Illuminate\Support\Str::limit($d->message, 120) }}
                                </div>
                            </td>
                            <td style="padding: 14px 18px;">
                                @if($d->audience == 'all')
                                    <span class="badge badge-dark px-2 py-1" style="font-size: 11px; border-radius: 6px;">All Academy</span>
                                @elseif($d->audience == 'teachers')
                                    <span class="badge badge-info px-2 py-1" style="font-size: 11px; border-radius: 6px;">Faculty Only</span>
                                @elseif($d->audience == 'parents')
                                    <span class="badge badge-warning px-2 py-1" style="font-size: 11px; border-radius: 6px; background: #FEF3C7; color: #92400E;">Parents &amp; Students</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1" style="font-size: 11px; border-radius: 6px;">{{ ucfirst($d->audience) }}</span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px;">
                                @if($d->priority == 'urgent')
                                    <span class="badge badge-danger px-2 py-1 font-weight-bold" style="font-size: 11px; border-radius: 6px;">URGENT</span>
                                @elseif($d->priority == 'high')
                                    <span class="badge badge-warning px-2 py-1" style="font-size: 11px; border-radius: 6px;">High</span>
                                @else
                                    <span class="badge badge-light px-2 py-1 text-muted" style="font-size: 11px; border-radius: 6px; border: 1px solid #ECE4D8;">Normal</span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; font-size: 12px; color: #8C7863; white-space: nowrap;">
                                {{ $d->created_at->format('M d, Y • h:i A') }}
                            </td>
                            <td style="padding: 14px 18px;">
                                @if($d->is_active)
                                    <span class="badge badge-success px-2 py-1" style="font-size: 11px; border-radius: 6px; background: #DEF7EC; color: #03543F;">
                                        <i class="icon-checkmark2 mr-1"></i> Active Broadcast
                                    </span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1" style="font-size: 11px; border-radius: 6px; background: #F1F5F9; color: #64748B;">
                                        Archived
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; text-align: right;">
                                <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                    <form method="POST" action="{{ route('owner.directives.toggle', $d->id) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $d->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" style="border-radius: 8px; font-size: 11.5px; padding: 4px 12px;" title="Toggle Broadcast">
                                            {{ $d->is_active ? 'Archive' : 'Activate' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('owner.directives.destroy', $d->id) }}" class="d-inline" onsubmit="return confirm('Permanently delete this directive?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 8px; font-size: 11.5px; padding: 4px 8px;" title="Delete">
                                            <i class="icon-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="icon-megaphone mb-2" style="font-size: 36px; color: #CBD5E1;"></i>
                                <div class="font-weight-semibold">No Chancellor Directives Recorded</div>
                                <div style="font-size: 12.5px;">Click "Issue New Decree" to publish an official directive across campus portals.</div>
                            </td>
                        </tr>
                    @endforelse
                    <tr id="noDirectivesMatchRow" style="display: none;">
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="icon-search4 mr-2" style="color: #D5AF62;"></i>
                            <span>No decrees match your search query.</span>
                            <button type="button" class="btn btn-sm btn-link font-weight-bold ml-2 p-0 text-decoration-none" style="color: #10223D;" onclick="clearDirectivesSearch()">Clear Search</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($directives->hasPages())
            <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap" style="border-color: #ECE4D8 !important; background: #FFFDF8;">
                <div class="font-size-xs text-muted">Showing page {{ $directives->currentPage() }} of {{ $directives->lastPage() }}</div>
                <div>{{ $directives->links() }}</div>
            </div>
        @endif
    </div>

</div>

{{-- Modal: Issue New Chancellor Decree --}}
<div class="modal fade" id="newDirectiveModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content lumora-modal-animated border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #10223D 0%, #4E0D1B 100%);">
                <h5 class="modal-title font-weight-bold" style="font-size: 16px;">
                    <i class="icon-stars mr-2 text-warning"></i> Issue Authoritative Chancellor Decree
                </h5>
                <button type="button" class="close text-white opacity-75" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" action="{{ route('owner.directives.store') }}">
                @csrf
                <div class="modal-body p-4" style="background: #FAF6F0;">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Mandate Subject / Directive Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Mandatory Faculty Assessment &amp; Term 3 Strategic Protocols" required style="border-radius: 8px; border: 1px solid #CBD5E1; padding: 10px 14px;">
                        <small class="text-muted">The prefix [CHANCELLOR DIRECTIVE] will be automatically attached.</small>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Target Academy Audience <span class="text-danger">*</span></label>
                            <select name="audience" class="form-control" required style="border-radius: 8px; border: 1px solid #CBD5E1; height: 42px;">
                                <option value="all">Entire Academy (All Staff, Parents &amp; Students)</option>
                                <option value="teachers">Faculty &amp; Department Chairs Only</option>
                                <option value="parents">Parents &amp; Legal Guardians Only</option>
                                <option value="students">Student Body Only</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Priority &amp; Urgency <span class="text-danger">*</span></label>
                            <select name="priority" class="form-control" required style="border-radius: 8px; border: 1px solid #CBD5E1; height: 42px;">
                                <option value="urgent">Urgent Strategic Mandate (Flashing Top Banner)</option>
                                <option value="high">High Priority Executive Notice</option>
                                <option value="normal" selected>Standard Institutional Directive</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Executive Directive Message &amp; Policy Content <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="6" placeholder="Specify the governing directive, timeline, actionable requirements, and compliance milestones for leadership and faculty..." required style="border-radius: 8px; border: 1px solid #CBD5E1;"></textarea>
                    </div>

                    <div class="form-check mb-2">
                        <input type="checkbox" name="require_acknowledgement" class="form-check-input" id="reqAck" value="1" checked>
                        <label class="form-check-label font-weight-bold text-dark" for="reqAck" style="font-size: 12.5px;">
                            Require Principal &amp; Key Leadership Acknowledgment Receipt
                        </label>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary font-weight-semibold" data-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-bold px-4" style="background: linear-gradient(135deg, #4E0D1B 0%, #10223D 100%); border-radius: 8px;">
                        <i class="icon-paperplane mr-2 text-warning"></i> Seal &amp; Broadcast Decree
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    window.clearDirectivesSearch = function() {
        const input = document.getElementById('directiveSearchInput');
        if (input) {
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        }
    };

    const searchInput = document.getElementById('directiveSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#directivesTableBody tr:not(#noDirectivesMatchRow)');
            let matchCount = 0;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matches = text.includes(query);
                row.style.display = matches ? '' : 'none';
                if (matches) matchCount++;
            });
            const noMatchRow = document.getElementById('noDirectivesMatchRow');
            if (noMatchRow) {
                noMatchRow.style.display = (matchCount === 0 && rows.length > 0) ? '' : 'none';
            }
        });
    }

    // Modal smooth dismiss on backdrop click and Escape key
    $('.modal').on('click', function(e) {
        if ($(e.target).is('.modal')) {
            $(this).modal('hide');
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            $('.modal.show').modal('hide');
        }
    });

    document.querySelectorAll('.counter-anim').forEach(function(el) {
        var rawTarget = el.getAttribute('data-target') || el.innerText.replace(/[^0-9.]/g, '');
        var target = parseFloat(rawTarget);
        if (isNaN(target)) return;
        var start = 0;
        var duration = 1200;
        var startTime = null;

        function animateCount(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var current = progress * target;
            el.innerText = Math.floor(current).toLocaleString();
            if (progress < 1) {
                window.requestAnimationFrame(animateCount);
            } else {
                el.innerText = target.toLocaleString();
            }
        }
        window.requestAnimationFrame(animateCount);
    });
});
</script>
@endsection
@endsection
