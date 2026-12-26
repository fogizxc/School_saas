@extends('layouts.master')
@section('page_title', 'Platform System Settings • Software Owner')
@section('content')

<div class="teacher-portal-wrapper">
    @if(session('flash_success'))
        <div class="alert alert-success alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            {{ session('flash_success') }}
        </div>
    @endif
    @if(session('flash_danger'))
        <div class="alert alert-danger alert-styled-left alert-arrow-left alert-bordered mb-4 shadow-sm" style="border-radius: 12px;">
            {{ session('flash_danger') }}
        </div>
    @endif
    {{-- Header Banner --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
        <div>
            <div class="d-flex align-items-center mb-1">
                <span class="badge badge-navy-teacher mr-2" style="background: #10223D; color: #D5AF62; border: 1px solid #D5AF62; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 6px;">
                    <i class="icon-gear mr-1"></i> SaaS Platform Configuration
                </span>
                <span class="text-muted font-size-xs" style="color: #64748B;">Global Master Control</span>
            </div>
            <h3 class="font-weight-bold mb-0" style="color: #10223D; font-size: 24px; letter-spacing: -0.5px;">Platform System Settings</h3>
            <p class="text-muted mb-0" style="font-size: 13.5px; color: #64748B;">Configure default platform parameters, brand identities, academic sessions, and exam security policies.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="{{ route('software_owner.dashboard') }}" class="btn btn-navy-teacher font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 10px; font-size: 13px;">
                <i class="icon-arrow-left8 mr-1"></i> Command Centre
            </a>
            <a href="{{ route('software_owner.organizations') }}" class="btn btn-outline-dark font-weight-bold px-3 py-2 shadow-sm ml-2" style="border-radius: 10px; font-size: 13px; border-color: #ECE4D8; color: #10223D; background: #FFFFFF;">
                <i class="icon-office mr-1"></i> Organizations
            </a>
        </div>
    </div>

    {{-- Settings Form Card --}}
    <div class="teacher-card shadow-sm mb-4" style="background: #FFFFFF; border: 1.5px solid #ECE4D8; border-radius: 18px; overflow: hidden;">
        <div class="p-3 px-4 d-flex align-items-center justify-content-between" style="background: #FAF6F0; border-bottom: 1.5px solid #ECE4D8;">
            <div class="d-flex align-items-center">
                <i class="icon-sliders mr-2" style="color: #D5AF62; font-size: 18px;"></i>
                <span style="font-size: 14px; font-weight: 700; color: #10223D;">Global Platform Parameters</span>
            </div>
            <span class="badge badge-light" style="background: #FFFFFF; border: 1px solid #ECE4D8; color: #64748B; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                Active Session: {{ $s['current_session'] ?? '2026-2027' }}
            </span>
        </div>

        <div class="p-4">
            <form enctype="multipart/form-data" method="post" action="{{ Route::is('software_owner.*') ? route('software_owner.settings.update') : route('settings.update') }}">
                @csrf @method('PUT')
                <div class="row">
                    {{-- Left Column: Core Identity --}}
                    <div class="col-md-6 pr-md-4 border-right" style="border-color: #ECE4D8 !important;">
                        <h6 class="font-weight-bold mb-3 pb-2 border-bottom" style="color: #10223D; font-size: 13.5px; border-color: #ECE4D8 !important;">
                            <i class="icon-office mr-1" style="color: #D5AF62;"></i> Institutional Identity &amp; Term Calendar
                        </h6>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Platform / School Name <span class="text-danger">*</span></label>
                            <input name="system_name" value="{{ $s['system_name'] }}" required type="text" class="form-control" placeholder="Name of School or Platform" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Current Academic Session <span class="text-danger">*</span></label>
                                <select required name="current_session" id="current_session" class="form-control" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                                    <option value="">Select session…</option>
                                    @for($y = (int) date('Y') - 2; $y <= (int) date('Y') + 2; $y++)
                                        @php $sessionOption = ($y - 1) . '-' . $y; @endphp
                                        <option value="{{ $sessionOption }}" {{ ($s['current_session'] == $sessionOption) ? 'selected' : '' }}>{{ $sessionOption }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">School Acronym</label>
                                <input name="system_title" value="{{ $s['system_title'] }}" type="text" class="form-control" placeholder="e.g. LUMORA" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Official Phone</label>
                                <input name="phone" value="{{ $s['phone'] }}" type="text" class="form-control" placeholder="+91 98765 43210" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                            </div>
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Official Email</label>
                                <input name="system_email" value="{{ $s['system_email'] }}" type="email" class="form-control" placeholder="contact@institution.edu" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Official Physical Address <span class="text-danger">*</span></label>
                            <input required name="address" value="{{ $s['address'] }}" type="text" class="form-control" placeholder="Full campus address" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">This Term Ends</label>
                                <input name="term_ends" value="{{ $s['term_ends'] }}" type="text" class="form-control date-pick" placeholder="Date Term Ends" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                            </div>
                            <div class="col-6">
                                <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Next Term Begins</label>
                                <input name="term_begins" value="{{ $s['term_begins'] }}" type="text" class="form-control date-pick" placeholder="Date Term Begins" style="border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold" style="font-size: 12px; color: #10223D;">Examination Gate Lock</label>
                            <div class="d-flex align-items-center">
                                <select class="form-control mr-3" name="lock_exam" id="lock_exam" style="max-width: 140px; border-radius: 10px; border: 1.5px solid #ECE4D8; font-size: 13px; height: 42px;">
                                    <option {{ $s['lock_exam'] ? 'selected' : '' }} value="1">Locked (Yes)</option>
                                    <option {{ $s['lock_exam'] ?: 'selected' }} value="0">Open (No)</option>
                                </select>
                                <small class="text-muted" style="font-size: 11.5px;">When locked, examination score entry is frozen school-wide.</small>
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: Fees & Branding --}}
                    <div class="col-md-6 pl-md-4 mt-4 mt-md-0">
                        <h6 class="font-weight-bold mb-3 pb-2 border-bottom" style="color: #10223D; font-size: 13.5px; border-color: #ECE4D8 !important;">
                            <i class="icon-cash3 mr-1" style="color: #D5AF62;"></i> Default Term Fee Matrix
                        </h6>

                        <div class="p-3 mb-4" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 12px;">
                            @foreach($class_types as $ct)
                            <div class="form-group row align-items-center mb-2">
                                <label class="col-sm-5 col-form-label font-weight-bold" style="font-size: 12px; color: #10223D;">{{ $ct->name }}</label>
                                <div class="col-sm-7">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text font-weight-bold" style="background: #ECE4D8; border-color: #ECE4D8; font-size: 12px;">$</span>
                                            <span class="input-group-text font-weight-bold" style="background: #ECE4D8; border-color: #ECE4D8; font-size: 12px;">₹</span>
                                        </div>
                                        <input class="form-control" value="{{ $s['next_term_fees_'.strtolower($ct->code)] ?? '' }}" name="next_term_fees_{{ strtolower($ct->code) }}" placeholder="0.00" type="text" style="border-radius: 0 10px 10px 0; border: 1.5px solid #ECE4D8; font-size: 13px; height: 38px;">
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <h6 class="font-weight-bold mb-3 pb-2 border-bottom" style="color: #10223D; font-size: 13.5px; border-color: #ECE4D8 !important;">
                            <i class="icon-image2 mr-1" style="color: #D5AF62;"></i> Institutional Crest / Logo
                        </h6>

                        <div class="d-flex align-items-center p-3 mb-3" style="background: #FAF6F0; border: 1px solid #ECE4D8; border-radius: 12px;">
                            <div class="mr-3 p-2 bg-white rounded shadow-sm d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; border: 1px solid #ECE4D8;">
                                <img src="{{ $s['logo'] }}" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>
                            <div style="flex: 1;">
                                <label class="font-weight-bold d-block mb-1" style="font-size: 12px; color: #10223D;">Upload Replacement Crest</label>
                                <input name="logo" accept="image/*" type="file" class="form-control-file" style="font-size: 12px;">
                                <small class="text-muted d-block mt-1" style="font-size: 11px;">Recommended: PNG or SVG with transparent background, square ratio.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top" style="border-color: #ECE4D8 !important;">
                    <a href="{{ route('software_owner.dashboard') }}" class="btn btn-outline-secondary font-weight-bold px-3 py-2" style="border-radius: 10px; font-size: 13px;">
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2 shadow-sm" style="border-radius: 10px; font-size: 13.5px;">
                        <i class="icon-checkmark4 mr-1"></i> Save Platform Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
