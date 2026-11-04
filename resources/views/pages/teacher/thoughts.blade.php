@extends('layouts.master')
@section('page_title', 'Teacher Portal — Daily Class Thoughts')

@section('content')
<div class="teacher-portal-wrapper">

    <!-- Header Banner -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                <h2 class="font-weight-bold text-dark mb-0" style="font-size: 24px; letter-spacing: -0.5px;">
                    Daily Homeroom Thoughts & Reflections
                </h2>
                <span class="badge badge-gold-ring px-2 py-0 font-size-xs font-weight-bold">
                    <i class="icon-stars mr-1"></i> Class Teacher Exclusive
                </span>
            </div>
            <p class="text-muted mb-0 font-size-sm">
                Share everyday inspiring thoughts, growth-mindset quotes, and pastoral guidance directly with your <strong>{{ $classTeacherClass }}</strong> scholars and their parents.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('teacher.classes') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-users4 mr-1"></i> My Classes Desk
            </a>
            <span class="badge badge-light-blue p-2 px-3 font-weight-bold font-size-sm">
                <i class="icon-broadcast mr-1 text-primary"></i> Live on Student & Parent Portals
            </span>
        </div>
    </div>

    @if(session('flash_success') || session('success'))
    <div class="alert alert-success alert-dismissible fade show font-weight-semibold mb-4" role="alert" style="border-radius: 10px; border-left: 5px solid #10B981; background: #ECFDF5; color: #065F46;">
        <i class="icon-checkmark-circle mr-2 font-size-base"></i>
        {{ session('flash_success') ?? session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #065F46;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @if(session('flash_error') || session('error'))
    <div class="alert alert-danger alert-dismissible fade show font-weight-semibold mb-4" role="alert" style="border-radius: 10px; border-left: 5px solid #EF4444; background: #FEF2F2; color: #991B1B;">
        <i class="icon-alert mr-2 font-size-base"></i>
        {{ session('flash_error') ?? session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="color: #991B1B;">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    <!-- Quick Pastoral Metric Cards -->
    <div class="row mb-4">
        <div class="col-sm-6 col-xl-4 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(213, 175, 98, 0.15); color: #B45309;">
                    <i class="icon-bubble-quote" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Active Broadcast</div>
                    <div class="font-weight-bold text-dark mt-1" style="font-size: 16px; line-height: 1.2;">
                        {{ $activeThought['title'] ?? 'Growth Mindset Reflection' }}
                    </div>
                    <div class="font-size-xs text-muted mt-1">Updated for {{ $activeThought['date'] ?? date('l, F j') }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 185, 129, 0.1); color: #10B981;">
                    <i class="icon-users" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Cohort Distribution</div>
                    <div class="text-success font-weight-bold mt-1" style="font-size: 20px;">26 Scholars • 38 Parents</div>
                    <div class="font-size-xs text-muted">{{ $classTeacherClass }} Homeroom Cohort</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-4 mb-3 mb-xl-0">
            <div class="teacher-card p-3 h-100 d-flex align-items-center">
                <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(16, 34, 61, 0.08); color: #10223D;">
                    <i class="icon-medal-star" style="font-size: 24px;"></i>
                </div>
                <div>
                    <div class="font-size-xs text-muted font-weight-bold text-uppercase">Class Teacher Authority</div>
                    <div class="font-weight-bold mt-1" style="color: #10223D; font-size: 18px;">{{ Auth::user()->name ?: 'Mrs. Sarah Davis' }}</div>
                    <div class="font-size-xs text-muted">Lead Advisor • {{ $classTeacherClass }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN 2-COLUMN WORKSPACE -->
    <div class="row">

        <!-- ============================================== -->
        <!-- LEFT COLUMN: THOUGHT COMPOSER (col-lg-7)       -->
        <!-- ============================================== -->
        <div class="col-lg-7 mb-4">
            <div class="teacher-card p-4 shadow-sm" style="border: 1.5px solid #D5AF62; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                    <div>
                        <h4 class="font-weight-bold text-dark mb-0" style="font-size: 18px;">
                            <i class="icon-pencil5 mr-2" style="color: #D5AF62;"></i> Compose Today's Homeroom Thought
                        </h4>
                        <span class="font-size-xs text-muted">Broadcast will instantly display on Student and Parent Portal dashboards for {{ $classTeacherClass }}.</span>
                    </div>
                    <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold">
                        {{ date('d M Y') }}
                    </span>
                </div>

                <form action="{{ route('teacher.thoughts.store') }}" method="POST" id="thoughtForm">
                    @csrf

                    <!-- Theme / Category Pills -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-2" style="letter-spacing: 0.5px;">
                            1. Select Character Virtue / Category
                        </label>
                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            @php
                                $categories = [
                                    ['name' => 'Growth Mindset & Resilience', 'color' => '#10B981', 'icon' => 'icon-stars'],
                                    ['name' => 'Intellectual Curiosity', 'color' => '#3B82F6', 'icon' => 'icon-brain'],
                                    ['name' => 'Character & Empathy', 'color' => '#D5AF62', 'icon' => 'icon-heart5'],
                                    ['name' => 'Academic Rigor & Excellence', 'color' => '#8B5CF6', 'icon' => 'icon-graduation'],
                                    ['name' => 'Gratitude & Wellness', 'color' => '#EC4899', 'icon' => 'icon-smile'],
                                ];
                            @endphp
                            @foreach($categories as $idx => $cat)
                                <label class="category-radio-pill mb-0" style="cursor: pointer;">
                                    <input type="radio" name="category" value="{{ $cat['name'] }}" {{ $idx === 0 ? 'checked' : '' }} class="d-none category-input" data-color="{{ $cat['color'] }}" data-name="{{ $cat['name'] }}" data-icon="{{ $cat['icon'] }}">
                                    <span class="badge p-2 px-3 font-weight-bold font-size-xs d-flex align-items-center category-badge-label" style="border: 1.5px solid #E2E8F0; background: #FAF6F0; color: #4A5568; border-radius: 20px; transition: all 0.2s ease;">
                                        <i class="{{ $cat['icon'] }} mr-1" style="color: {{ $cat['color'] }};"></i> {{ $cat['name'] }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Thought Title -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-1" style="letter-spacing: 0.5px;">
                            2. Thought Title / Daily Theme
                        </label>
                        <input type="text" name="title" id="inputTitle" class="form-control" placeholder="e.g. The Power of 'Yet' • Embracing Creative Curiosity" value="The Power of Curiosity in Scientific Discovery" required style="border-radius: 8px; border: 1.5px solid #E2E8F0; padding: 10px 14px; font-weight: 600;">
                    </div>

                    <!-- Inspirational Quote -->
                    <div class="form-group mb-3 position-relative">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-1" style="letter-spacing: 0.5px;">
                            3. Thought / Inspirational Quote of the Day <span class="text-danger">*</span>
                        </label>
                        <div class="position-relative">
                            <textarea name="quote" id="inputQuote" rows="3" class="form-control" placeholder="Type an inspiring quote or aphorism for your students..." required style="border-radius: 8px; border: 1.5px solid #E2E8F0; padding: 12px 14px; font-style: italic; font-size: 14.5px; line-height: 1.45;">"The important thing is not to stop questioning. Curiosity has its own reason for existence."</textarea>
                            <i class="icon-quotes-left position-absolute" style="top: 12px; right: 14px; opacity: 0.2; font-size: 26px; pointer-events: none; color: #D5AF62;"></i>
                        </div>
                    </div>

                    <!-- Quote Author -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-1" style="letter-spacing: 0.5px;">
                            4. Author / Source
                        </label>
                        <input type="text" name="quote_author" id="inputAuthor" class="form-control" placeholder="e.g. Albert Einstein, Maya Angelou, or Mrs. Sarah Davis" value="Albert Einstein" style="border-radius: 8px; border: 1.5px solid #E2E8F0; padding: 10px 14px;">
                    </div>

                    <!-- Teacher's Personal Morning Reflection -->
                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-dark font-size-xs text-uppercase mb-1" style="letter-spacing: 0.5px;">
                            5. Class Teacher's Morning Reflection & Message to Scholars <span class="text-danger">*</span>
                        </label>
                        <textarea name="reflection" id="inputReflection" rows="4" class="form-control" placeholder="Write a warm, supportive message to guide your homeroom students through their day..." required style="border-radius: 8px; border: 1.5px solid #E2E8F0; padding: 12px 14px; font-size: 13.5px; line-height: 1.5;">Good morning Grade 5-B scholars! As we commence our second term science projects today, remember that encountering a challenging question is not failure—it is where learning actually happens. Let us support each other with kindness, keep our curiosities sharp, and celebrate every small breakthrough today.</textarea>
                        <small class="form-text text-muted">
                            <i class="icon-info22 mr-1 text-primary"></i> Parents will also see this note in the Parent Portal to stay aligned with your classroom's pastoral focus today.
                        </small>
                    </div>

                    <!-- Target Scope & Submit -->
                    <div class="p-3 rounded mb-4 d-flex align-items-center justify-content-between flex-wrap" style="background: #FAF6F0; border: 1px solid #ECE4D8; gap: 10px;">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-2 mr-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #10223D; color: #D5AF62;">
                                <i class="icon-shield-check"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold font-size-xs text-dark">Target Homeroom: {{ $classTeacherClass }}</div>
                                <div class="font-size-xs text-muted">Publishing immediately activates this thought for all enrolled students & guardians.</div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-navy-teacher px-4 py-2 font-weight-bold shadow-sm" style="border-radius: 8px; font-size: 13.5px;">
                            <i class="icon-paperplane mr-1 text-warning"></i> Publish Daily Thought
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- RIGHT COLUMN: LIVE PREVIEW & ARCHIVE (col-lg-5)-->
        <!-- ============================================== -->
        <div class="col-lg-5 mb-4">

            <!-- Real-Time Visual Live Preview Card -->
            <div class="teacher-card p-4 mb-4 shadow-sm" style="background: linear-gradient(135deg, #FFFDF8 0%, #FAF6F0 100%); border: 1.5px solid #D5AF62;">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <span class="badge badge-gold-ring px-2 py-1 font-size-xs font-weight-bold" style="background: #10223D; color: #D5AF62;">
                        <i class="icon-eye mr-1"></i> Live Preview: Student & Parent View
                    </span>
                    <span class="font-size-xs text-muted">Real-Time Sync</span>
                </div>

                <!-- Preview Box Simulated in Portal Frame -->
                <div class="p-3 rounded" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; box-shadow: 0 4px 14px rgba(0,0,0,0.05); position: relative; overflow: hidden;">
                    <!-- Gold Top Accent Stripe -->
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #D5AF62, #B68D40);"></div>

                    <div class="d-flex align-items-center justify-content-between mb-2 pt-1">
                        <div class="d-flex align-items-center">
                            <span class="badge px-2 py-1 font-size-xs font-weight-bold mr-2" id="previewCategoryBadge" style="background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; border-radius: 12px;">
                                <i class="icon-stars mr-1" id="previewCategoryIcon"></i> <span id="previewCategoryText">Growth Mindset & Resilience</span>
                            </span>
                        </div>
                        <span class="font-size-xs text-muted font-weight-bold" id="previewDate">{{ date('l, M j, Y') }}</span>
                    </div>

                    <h5 class="font-weight-bold text-dark mb-2" id="previewTitle" style="font-size: 15.5px; color: #10223D;">
                        The Power of Curiosity in Scientific Discovery
                    </h5>

                    <!-- Quote Block -->
                    <div class="p-3 rounded mb-3 position-relative" style="background: #FAF6F0; border-left: 3.5px solid #D5AF62;">
                        <p class="font-italic font-weight-semibold text-dark mb-1" id="previewQuote" style="font-size: 14px; line-height: 1.45;">
                            "The important thing is not to stop questioning. Curiosity has its own reason for existence."
                        </p>
                        <div class="text-right font-size-xs font-weight-bold" style="color: #B45309;">
                            — <span id="previewAuthor">Albert Einstein</span>
                        </div>
                    </div>

                    <!-- Teacher Message -->
                    <div class="mb-3">
                        <div class="font-size-xs text-uppercase font-weight-bold text-muted mb-1" style="letter-spacing: 0.5px;">
                            <i class="icon-bubble-dots4 mr-1 text-primary"></i> Morning Note from Mrs. Sarah Davis:
                        </div>
                        <p class="font-size-xs text-dark mb-0 leading-relaxed" id="previewReflection" style="line-height: 1.5;">
                            Good morning Grade 5-B scholars! As we commence our second term science projects today, remember that encountering a challenging question is not failure—it is where learning actually happens. Let us support each other with kindness, keep our curiosities sharp, and celebrate every small breakthrough today.
                        </p>
                    </div>

                    <!-- Endorsement Signature -->
                    <div class="pt-2 border-top d-flex align-items-center justify-content-between font-size-xs text-muted">
                        <div class="d-flex align-items-center">
                            <img src="{{ asset('global_assets/images/user.png') }}" class="rounded-circle mr-2" width="24" height="24" alt="Teacher" style="border: 1px solid #D5AF62;">
                            <span class="font-weight-bold text-dark">{{ Auth::user()->name ?: 'Mrs. Sarah Davis' }}</span>
                        </div>
                        <span class="badge badge-light px-2 py-0" style="color: #10223D; font-weight: 600;">
                            Class Teacher • {{ $classTeacherClass }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Thoughts Archive & History -->
            <div class="teacher-card p-4 shadow-sm" style="border: 1px solid #ECE4D8; background: #FFFFFF;">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <h5 class="font-weight-bold text-dark mb-0" style="font-size: 16px;">
                        <i class="icon-history mr-1" style="color: #10223D;"></i> Thoughts Archive & History
                    </h5>
                    <span class="badge badge-light px-2 py-1 font-size-xs font-weight-bold">{{ count($thoughts) }} Total</span>
                </div>

                <div class="thoughts-archive-list" style="max-height: 480px; overflow-y: auto;">
                    @foreach($thoughts as $th)
                        <div class="p-3 rounded mb-3" style="background: {{ !empty($th['active']) ? '#FFFDF8' : '#FAF6F0' }}; border: 1.5px solid {{ !empty($th['active']) ? '#D5AF62' : '#E2E8F0' }}; position: relative;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge px-2 py-0 font-size-xs font-weight-bold" style="background: {{ !empty($th['active']) ? '#ECFDF5' : '#E2E8F0' }}; color: {{ !empty($th['active']) ? '#065F46' : '#4B5563' }};">
                                    <i class="{{ $th['category_icon'] ?? 'icon-stars' }} mr-1"></i> {{ $th['category'] }}
                                </span>
                                @if(!empty($th['active']))
                                    <span class="badge badge-success px-2 py-0 font-size-xs font-weight-bold" style="background: #10B981;">
                                        <i class="icon-broadcast mr-1"></i> CURRENTLY ACTIVE
                                    </span>
                                @else
                                    <span class="font-size-xs text-muted">{{ $th['date'] }}</span>
                                @endif
                            </div>

                            <h6 class="font-weight-bold text-dark mb-1 font-size-sm mt-2">{{ $th['title'] }}</h6>
                            <p class="font-size-xs font-italic text-dark mb-1" style="line-height: 1.4;">
                                "{{ $th['quote'] }}"
                            </p>
                            <div class="font-size-xs text-muted mb-2">
                                — <strong>{{ $th['quote_author'] }}</strong>
                            </div>

                            <div class="pt-2 border-top d-flex align-items-center justify-content-between flex-wrap" style="gap: 6px;">
                                <span class="font-size-xs text-muted">
                                    <i class="icon-calendar mr-1"></i> {{ $th['date'] }}
                                </span>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    @if(empty($th['active']))
                                        <form action="{{ route('teacher.thoughts.activate', $th['id']) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-dark font-weight-bold" style="border-radius: 6px; font-size: 11px;">
                                                <i class="icon-checkmark3 mr-1 text-success"></i> Broadcast This
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('teacher.thoughts.delete', $th['id']) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this thought from the archive?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-outline-danger font-weight-bold" style="border-radius: 6px; font-size: 11px;" title="Delete thought">
                                            <i class="icon-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Real-Time Interactive Live Preview Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var inputTitle = document.getElementById('inputTitle');
    var inputQuote = document.getElementById('inputQuote');
    var inputAuthor = document.getElementById('inputAuthor');
    var inputReflection = document.getElementById('inputReflection');

    var previewTitle = document.getElementById('previewTitle');
    var previewQuote = document.getElementById('previewQuote');
    var previewAuthor = document.getElementById('previewAuthor');
    var previewReflection = document.getElementById('previewReflection');
    var previewCategoryText = document.getElementById('previewCategoryText');
    var previewCategoryBadge = document.getElementById('previewCategoryBadge');
    var previewCategoryIcon = document.getElementById('previewCategoryIcon');

    // Real-time title update
    if (inputTitle && previewTitle) {
        inputTitle.addEventListener('input', function() {
            previewTitle.textContent = this.value || 'Today\'s Homeroom Theme';
        });
    }

    // Real-time quote update
    if (inputQuote && previewQuote) {
        inputQuote.addEventListener('input', function() {
            previewQuote.textContent = '"' + (this.value || 'Your inspiring quote here...') + '"';
        });
    }

    // Real-time author update
    if (inputAuthor && previewAuthor) {
        inputAuthor.addEventListener('input', function() {
            previewAuthor.textContent = this.value || '{{ Auth::user()->name ?: "Mrs. Sarah Davis" }}';
        });
    }

    // Real-time reflection update
    if (inputReflection && previewReflection) {
        inputReflection.addEventListener('input', function() {
            previewReflection.textContent = this.value || 'Morning note to scholars will display here.';
        });
    }

    // Real-time category selector update
    var categoryRadios = document.querySelectorAll('.category-input');
    categoryRadios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            // Update active pill UI
            document.querySelectorAll('.category-badge-label').forEach(function(badge) {
                badge.style.background = '#FAF6F0';
                badge.style.borderColor = '#E2E8F0';
                badge.style.color = '#4A5568';
            });
            var activeLabel = this.closest('label').querySelector('.category-badge-label');
            if (activeLabel) {
                activeLabel.style.background = '#FFFDF8';
                activeLabel.style.borderColor = '#D5AF62';
                activeLabel.style.color = '#10223D';
            }

            var catName = this.getAttribute('data-name');
            var catColor = this.getAttribute('data-color');
            var catIcon = this.getAttribute('data-icon');

            if (previewCategoryText) previewCategoryText.textContent = catName;
            if (previewCategoryIcon) previewCategoryIcon.className = catIcon + ' mr-1';
            if (previewCategoryBadge) {
                previewCategoryBadge.style.color = catColor;
                previewCategoryBadge.style.borderColor = catColor;
            }
        });
    });
});
</script>
@endsection
