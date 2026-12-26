@extends('layouts.master')
@section('page_title', 'Chancellor Directives & Decrees — School Owner')

@section('content')
    <div class="owner-portal-wrapper">

        {{-- Flash Notifications --}}
        @if(session('flash_success'))
            <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm"
                style="border-radius: 8px; background: #F0FDF4; border-color: #22C55E; color: #15803D;">
                <i class="icon-checkmark-circle mr-1"></i> {{ session('flash_success') }}
            </div>
        @endif
        {{-- Flash & Validation Notifications --}}
        @include('pages.school_owner.partials.alerts')

        {{-- 1. Executive Breadcrumb & Header (Unslop: High-Craft, Neutral) --}}
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <a href="{{ route('owner.dashboard') }}" class="text-muted mr-2 font-size-sm">
                        <i class="icon-home2 mr-1"></i> Executive Cockpit
                    </a>
                    <span class="text-muted mr-2">/</span>
                    <span class="font-size-sm font-weight-bold" style="color: #181613;">Strategic Directives</span>
                </div>
                <h1 class="font-weight-bold text-dark mb-1"
                    style="font-size: 22px; font-weight: 700; color: #0F172A; letter-spacing: -0.02em;">
                    Chancellor Directives &amp; Decrees
                </h1>
                <p class="text-muted mb-0 font-size-sm" style="color: #64748B;">
                    Authoritative institutional mandates issued by the Chancellor across all academy branches and portals.
                </p>
            </div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                <button type="button" class="btn font-weight-medium px-3 py-2 text-white shadow-sm" data-toggle="modal"
                    data-target="#newDirectiveModal"
                    style="background: #181613; border: none; border-radius: 8px; font-size: 13px;">
                    <i class="icon-plus2 mr-1"></i> Issue New Decree
                </button>
                <a href="{{ route('owner.dashboard') }}"
                    class="btn btn-light border font-weight-medium px-3 py-2 text-dark shadow-sm"
                    style="border-radius: 8px; font-size: 13px; background: #FFFFFF; border-color: #E2E8F0;">
                    <i class="icon-arrow-left52 mr-1 text-muted"></i> Dashboard
                </a>
            </div>
        </div>

        {{-- 2. Vital Directives Metric Cards --}}
        <div class="row mb-4" style="gap: 14px 0;">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card border shadow-sm h-100 p-3"
                    style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-size-xs text-muted font-weight-medium"
                            style="font-size: 12px; color: #64748B;">Active Mandates</span>
                        <div class="rounded d-flex align-items-center justify-content-center"
                            style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                            <i class="icon-broadcast font-size-sm"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline my-1">
                        <span class="h3 font-weight-bold text-dark mb-0 mr-2"
                            style="font-size: 24px; font-weight: 700; color: #0F172A;">
                            <span class="counter-anim" data-target="{{ $activeCount }}">{{ $activeCount }}</span>
                        </span>
                        <span class="font-size-xs text-muted">Active Broadcasts</span>
                    </div>
                    <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                        <span>Live across all academy portals</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card border shadow-sm h-100 p-3"
                    style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-size-xs text-muted font-weight-medium"
                            style="font-size: 12px; color: #64748B;">Urgent Directives</span>
                        <div class="rounded d-flex align-items-center justify-content-center"
                            style="width: 32px; height: 32px; background: #FEF2F2; color: #DC2626; border-radius: 6px;">
                            <i class="icon-warning2 font-size-sm"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline my-1">
                        <span class="h3 font-weight-bold text-danger mb-0 mr-2" style="font-size: 24px; font-weight: 700;">
                            <span class="counter-anim" data-target="{{ $urgentCount }}">{{ $urgentCount }}</span>
                        </span>
                        <span class="font-size-xs text-muted">Urgent Priority</span>
                    </div>
                    <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                        <span>Flashing priority banners</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border shadow-sm h-100 p-3"
                    style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF; padding: 18px 20px !important;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-size-xs text-muted font-weight-medium"
                            style="font-size: 12px; color: #64748B;">Total Reach</span>
                        <div class="rounded d-flex align-items-center justify-content-center"
                            style="width: 32px; height: 32px; background: #F1F5F9; color: #475569; border-radius: 6px;">
                            <i class="icon-users4 font-size-sm"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline my-1">
                        <span class="h3 font-weight-bold text-dark mb-0 mr-2"
                            style="font-size: 24px; font-weight: 700; color: #0F172A;">
                            <span class="counter-anim" data-target="{{ $totalReach }}">{{ $totalReach }}</span>
                        </span>
                        <span class="font-size-xs text-muted">Audience Members</span>
                    </div>
                    <div class="font-size-xs text-muted mt-2 pt-2 border-top">
                        <span>Students, Parents, Faculty, &amp; Staff</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Directives Table --}}
        <div class="card border shadow-sm mb-4 overflow-hidden"
            style="border-radius: 12px; border-color: #E2E8F0; background: #FFFFFF;">
            <div class="p-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap"
                style="border-color: #E2E8F0 !important; background: #F8FAFC; gap: 10px;">
                <div class="d-flex align-items-center">
                    <i class="icon-list3 mr-2 text-muted" style="font-size: 16px;"></i>
                    <h5 class="mb-0 font-weight-bold" style="color: #0F172A; font-size: 15px;">
                        Registry of Chancellor Decrees &amp; Mandates
                    </h5>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <input type="text" id="directiveSearchInput" class="form-control form-control-sm"
                        placeholder="Search directives..."
                        style="width: 220px; border-radius: 6px; font-size: 12.5px; border: 1px solid #CBD5E1; background: #FFFFFF; padding: 6px 12px;">
                    <span class="badge border font-size-xs text-muted" style="background: #FFFFFF; border-color: #E2E8F0;">
                        {{ $directives->total() }} Records
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background: #F8FAFC;">
                        <tr>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">
                                Title &amp; Scope</th>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">
                                Audience</th>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">
                                Priority</th>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">
                                Date</th>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0;">
                                Status</th>
                            <th
                                style="padding: 12px 18px; font-size: 11.5px; font-weight: 600; color: #64748B; border-bottom: 1px solid #E2E8F0; text-align: right;">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody id="directivesTableBody">
                        @forelse($directives as $d)
                            <tr style="border-bottom: 1px solid #F1F5F9;">
                                <td style="padding: 14px 18px;">
                                    <div class="font-weight-medium text-dark font-size-sm" style="color: #0F172A;">
                                        {{ $d->title }}
                                    </div>
                                    <div class="text-muted text-truncate mt-1"
                                        style="max-width: 480px; font-size: 12px; color: #64748B;">
                                        {{ \Illuminate\Support\Str::limit($d->message, 120) }}
                                    </div>
                                </td>
                                <td style="padding: 14px 18px;">
                                    @if($d->audience == 'all')
                                        <span class="badge border font-size-xs"
                                            style="background: #F8FAFC; border-color: #E2E8F0; color: #334155; border-radius: 4px;">All
                                            Academy</span>
                                    @elseif($d->audience == 'teachers')
                                        <span class="badge border font-size-xs"
                                            style="background: #EFF6FF; border-color: #BFDBFE; color: #1D4ED8; border-radius: 4px;">Faculty
                                            Only</span>
                                    @elseif($d->audience == 'parents')
                                        <span class="badge border font-size-xs"
                                            style="background: #FFFBEB; border-color: #FDE68A; color: #92400E; border-radius: 4px;">Parents
                                            &amp; Students</span>
                                    @else
                                        <span class="badge border font-size-xs text-muted"
                                            style="background: #F8FAFC; border-color: #E2E8F0; border-radius: 4px;">{{ ucfirst($d->audience) }}</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px;">
                                    @if($d->priority == 'urgent')
                                        <span class="badge badge-danger px-2 py-0.5 font-size-xs font-weight-medium"
                                            style="border-radius: 4px;">URGENT</span>
                                    @elseif($d->priority == 'high')
                                        <span class="badge badge-warning px-2 py-0.5 font-size-xs font-weight-medium"
                                            style="border-radius: 4px; background: #F59E0B; color: #FFFFFF;">High</span>
                                    @else
                                        <span class="badge border font-size-xs text-muted"
                                            style="background: #F8FAFC; border-color: #E2E8F0; border-radius: 4px;">Normal</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px; font-size: 12px; color: #64748B; white-space: nowrap;">
                                    {{ $d->created_at->format('M d, Y') }}
                                </td>
                                <td style="padding: 14px 18px;">
                                    @if($d->is_active)
                                        <span class="badge badge-success px-2 py-0.5 font-size-xs font-weight-medium"
                                            style="border-radius: 4px; background: #16A34A;">
                                            <i class="icon-checkmark2 mr-1"></i> Active
                                        </span>
                                    @else
                                        <span class="badge border font-size-xs text-muted"
                                            style="border-radius: 4px; background: #F8FAFC; border-color: #E2E8F0;">
                                            Archived
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 14px 18px; text-align: right;">
                                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                        <form method="POST" action="{{ route('owner.directives.toggle', $d->id) }}"
                                            class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-light border"
                                                style="border-radius: 6px; font-size: 11.5px; padding: 4px 10px; border-color: #E2E8F0;"
                                                title="Toggle Broadcast">
                                                {{ $d->is_active ? 'Archive' : 'Activate' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('owner.directives.destroy', $d->id) }}"
                                            class="d-inline" onsubmit="return confirm('Permanently delete this directive?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger"
                                                style="border-radius: 6px; font-size: 11.5px; padding: 4px 8px; border-color: #E2E8F0;"
                                                title="Delete">
                                                <i class="icon-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="icon-megaphone mb-2" style="font-size: 32px; color: #94A3B8;"></i>
                                    <div class="font-weight-medium text-dark font-size-sm">No Chancellor Directives Recorded
                                    </div>
                                    <div class="font-size-xs text-muted mt-1">Click "Issue New Decree" to publish an official
                                        directive across campus portals.</div>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="noDirectivesMatchRow" style="display: none;">
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="icon-search4 mr-2 text-muted"></i>
                                <span>No decrees match your search query.</span>
                                <button type="button"
                                    class="btn btn-sm btn-link font-weight-medium ml-2 p-0 text-decoration-none text-primary"
                                    onclick="clearDirectivesSearch()">Clear Search</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($directives->hasPages())
                <div class="p-3 px-4 border-top d-flex align-items-center justify-content-between flex-wrap"
                    style="border-color: #E2E8F0 !important; background: #F8FAFC;">
                    <div class="font-size-xs text-muted">Showing page {{ $directives->currentPage() }} of
                        {{ $directives->lastPage() }}
                    </div>
                    <div>{{ $directives->links() }}</div>
                </div>
            @endif
        </div>

    </div>

    {{-- Modal: Issue New Chancellor Decree (Unslop: High-Craft Modal) --}}
    <div class="modal fade" id="newDirectiveModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content border-0 shadow-lg"
                style="border-radius: 12px; overflow: hidden; border: 1px solid #E2E8F0;">
                <div class="modal-header py-3 px-4 bg-white border-bottom" style="border-color: #E2E8F0 !important;">
                    <h5 class="modal-title font-weight-bold text-dark" style="font-size: 16px; color: #0F172A;">
                        <i class="icon-megaphone mr-2 text-primary"></i> Issue Chancellor Decree
                    </h5>
                    <button type="button" class="close text-muted" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('owner.directives.store') }}">
                    @csrf
                    <div class="modal-body p-4 bg-white">
                        <div class="form-group mb-3">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Subject / Directive Title <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control"
                                placeholder="e.g. Mandatory Faculty Assessment &amp; Term 3 Protocols" required
                                style="border-radius: 8px; border: 1px solid #CBD5E1; padding: 8px 12px; font-size: 13.5px;">
                            <small class="text-muted font-size-xs">The prefix [CHANCELLOR DIRECTIVE] will be automatically
                                attached.</small>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="font-weight-medium text-dark font-size-xs mb-1">Target Audience <span
                                        class="text-danger">*</span></label>
                                <select name="audience" class="form-control" required
                                    style="border-radius: 8px; border: 1px solid #CBD5E1; height: 38px; font-size: 13px;">
                                    <option value="all">Entire Academy (Staff, Parents &amp; Students)</option>
                                    <option value="teachers">Faculty Only</option>
                                    <option value="parents">Parents &amp; Legal Guardians</option>
                                    <option value="students">Student Body Only</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="font-weight-medium text-dark font-size-xs mb-1">Priority Level <span
                                        class="text-danger">*</span></label>
                                <select name="priority" class="form-control" required
                                    style="border-radius: 8px; border: 1px solid #CBD5E1; height: 38px; font-size: 13px;">
                                    <option value="urgent">Urgent Mandate (Top Flashing Banner)</option>
                                    <option value="high">High Priority</option>
                                    <option value="normal" selected>Normal Notice</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-medium text-dark font-size-xs mb-1">Policy Content &amp; Directive
                                Body <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control" rows="5"
                                placeholder="Specify governing directive details, requirements, deadlines, or actionable compliance items..."
                                required style="border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
                        </div>

                        <div class="form-check mb-2">
                            <input type="checkbox" name="require_acknowledgement" class="form-check-input" id="reqAck"
                                value="1" checked>
                            <label class="form-check-label font-weight-medium text-dark font-size-xs" for="reqAck">
                                Require Principal &amp; School Leadership Acknowledgment
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer py-3 px-4 bg-light border-top d-flex justify-content-between"
                        style="border-color: #E2E8F0 !important;">
                        <button type="button" class="btn btn-light border font-weight-medium" data-dismiss="modal"
                            style="border-radius: 8px; border-color: #E2E8F0;">Cancel</button>
                        <button type="submit" class="btn font-weight-medium px-4 text-white"
                            style="background: #181613; border: none; border-radius: 8px;">
                            <i class="icon-paperplane mr-1"></i> Broadcast Decree
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            window.clearDirectivesSearch = function () {
                const input = document.getElementById('directiveSearchInput');
                if (input) {
                    input.value = '';
                    input.dispatchEvent(new Event('input'));
                    input.focus();
                }
            };

            const searchInput = document.getElementById('directiveSearchInput');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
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
            $('.modal').on('click', function (e) {
                if ($(e.target).is('.modal')) {
                    $(this).modal('hide');
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    $('.modal.show').modal('hide');
                }
            });

            document.querySelectorAll('.counter-anim').forEach(function (el) {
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
