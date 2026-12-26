@extends('layouts.master')
@section('page_title', 'Annual Academic Advancement Certificate — ' . $certificate['code'])

@section('content')
<div class="d-print-none d-flex justify-content-between align-items-center mb-4 flex-wrap">
    <div>
        <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary font-weight-semibold">
            <i class="icon-arrow-left52 mr-1"></i> Back to Dashboard
        </a>
    </div>
    <div class="d-flex align-items-center" style="gap: 10px;">
        @php
            $promPdfUrl = isset($is_public_verification) && $is_public_verification
                ? route('promotions.verify_public.pdf', $certificate['code'])
                : (Auth::check() && Auth::user()->user_type === 'parent'
                    ? route('parent.promotion_certificate.pdf')
                    : (Auth::check() && Auth::user()->user_type === 'student'
                        ? route('student.promotion_certificate.pdf')
                        : route('principal.certificates.promotion.pdf', $certificate['code'])));
        @endphp
        <a href="{{ route('promotions.verify_public', $certificate['code']) }}" target="_blank" class="btn btn-sm btn-outline-primary font-weight-semibold">
            <i class="icon-link mr-1"></i> Public Verification Link
        </a>
        <a href="{{ $promPdfUrl }}" class="btn btn-sm btn-outline-danger font-weight-bold">
            <i class="icon-file-pdf mr-1"></i> Download PDF
        </a>
        <button onclick="window.print()" class="btn btn-sm btn-navy-student font-weight-bold" style="background: #10223D; color: #fff;">
            <i class="icon-printer mr-1 text-warning"></i> Print Official Certificate
        </button>
    </div>
</div>

<!-- Certificate Canvas Frame -->
<div class="card shadow-lg mx-auto p-4 p-md-5" style="max-width: 900px; border-radius: 20px; border: 8px double #CBD5E1; background: #FFFCF5; position: relative; overflow: hidden;">

    <!-- Decorative Watermark Seal Background -->
    <div style="position: absolute; right: -50px; bottom: -50px; opacity: 0.04; font-size: 320px; pointer-events: none; color: #10223D;">
        <i class="icon-certificate"></i>
    </div>

    <!-- Institutional Header -->
    <div class="text-center mb-4">
        <div class="d-inline-block p-2 mb-2" style="background: #10223D; border-radius: 50%; color: #F59E0B; width: 64px; height: 64px; line-height: 48px; font-size: 32px;">
            <i class="icon-medal-star"></i>
        </div>
        <h4 class="text-uppercase font-weight-bold text-dark mb-1" style="letter-spacing: 2px; font-size: 20px;">
            Institutional Certificate of Academic Advancement
        </h4>
        <div class="text-muted font-size-xs text-uppercase font-weight-semibold" style="letter-spacing: 1px;">
            Office of the Head of School & Academic Directorate
        </div>
        <div class="mt-2" style="width: 120px; height: 3px; background: #F59E0B; margin: 0 auto; border-radius: 2px;"></div>
    </div>

    <!-- Core Certificate Proclamation -->
    <div class="text-center my-4 py-3">
        <p class="text-muted font-size-sm mb-1 text-uppercase font-weight-semibold" style="letter-spacing: 1px;">
            This is to officially certify that
        </p>
        <h2 class="font-weight-bold text-dark my-2" style="font-family: serif; font-size: 36px; letter-spacing: -0.5px; color: #0F172A;">
            {{ $certificate['student_name'] }}
        </h2>
        <div class="font-size-sm text-secondary mb-3">
            Scholastic Registry Admission ID: <strong class="text-dark">{{ $certificate['adm_no'] }}</strong>
        </div>

        <p class="font-size-md text-muted mx-auto" style="max-width: 650px; line-height: 1.7;">
            Having fulfilled all curricular requisites, demonstration of subject mastery, and exemplary conduct across the
            academic session <strong class="text-dark">{{ $certificate['from_session'] }}</strong> in
            <strong class="text-dark">{{ $certificate['from_class'] }}</strong>, is hereby officially conferred the standing of:
        </p>

        <!-- Status Badge -->
        <div class="my-4">
            <span class="badge px-4 py-2 font-size-md font-weight-bold" style="background: #10223D; color: #F59E0B; border: 2px solid #F59E0B; border-radius: 30px; letter-spacing: 1.5px;">
                <i class="icon-checkmark-circle mr-2"></i> {{ $certificate['status'] }}
            </span>
        </div>

        <p class="font-size-md text-muted mx-auto" style="max-width: 650px;">
            And is officially advanced and matriculated into <strong class="text-dark" style="font-size: 18px;">{{ $certificate['to_class'] }}</strong>
            for the upcoming academic year <strong class="text-dark">{{ $certificate['to_session'] }}</strong>.
        </p>

        @if(!empty($certificate['grace_reason']))
            <div class="alert alert-warning p-2 font-size-xs mx-auto text-dark" style="max-width: 550px; background: #FEF3C7; border: 1px dashed #F59E0B; border-radius: 8px;">
                <i class="icon-shield-check mr-1 text-warning"></i> Head of School Discretionary Grace Endorsement: {{ $certificate['grace_reason'] }}
            </div>
        @endif
    </div>

    <!-- Sign-off & Seal Row -->
    <div class="row align-items-end mt-5 pt-4 border-top border-light">
        <div class="col-4 text-center">
            <div class="font-weight-bold text-dark font-size-sm" style="font-family: cursive; font-size: 20px;">Academic Dean</div>
            <div style="border-top: 1px solid #94A3B8; width: 140px; margin: 5px auto 3px;"></div>
            <div class="font-size-xs text-muted text-uppercase">Academic Directorate</div>
        </div>
        <div class="col-4 text-center">
            <!-- Golden Wax Seal Emblem -->
            <div class="d-inline-block text-center p-3" style="border-radius: 50%; border: 3px dashed #F59E0B; background: #FFFBEB;">
                <i class="icon-shield-check" style="font-size: 28px; color: #D97706;"></i>
                <div class="font-size-xs font-weight-bold text-uppercase mt-1" style="color: #92400E; font-size: 9px; letter-spacing: 0.5px;">
                    SEAL CERTIFIED
                </div>
            </div>
        </div>
        <div class="col-4 text-center">
            <div class="font-weight-bold text-dark font-size-sm" style="font-family: cursive; font-size: 20px;">Head of School</div>
            <div style="border-top: 1px solid #94A3B8; width: 140px; margin: 5px auto 3px;"></div>
            <div class="font-size-xs text-muted text-uppercase">Executive Headmaster</div>
        </div>
    </div>

    <!-- Verification Bar -->
    <div class="mt-4 pt-3 text-center border-top border-light font-size-xs text-muted d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
        <div>
            Issued Date: <strong class="text-dark">{{ $certificate['issued_at'] }}</strong>
        </div>
        <div>
            Certificate Code: <code class="font-weight-bold text-dark">{{ $certificate['code'] }}</code>
        </div>
        <div>
            Reference Hash: <code class="text-muted">{{ $certificate['gold_seal_hash'] }}</code>
        </div>
    </div>
</div>
@endsection
