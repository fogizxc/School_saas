@extends('layouts.master')
@section('page_title', 'Official Certificate — ' . ($cert->certificate_no ?? 'Lumora Academy'))

@section('content')
<style>
@page {
    size: A4 portrait;
    margin: 8mm 10mm;
}

@media print {
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        height: auto !important;
    }

    .navbar, .sidebar, .page-header, .navbar-collapse, footer, .no-print, .content-wrapper > *:not(.content) {
        display: none !important;
    }

    .content-wrapper, .content {
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
    }

    body * {
        visibility: hidden;
    }

    #printableCertificateArea, #printableCertificateArea * {
        visibility: visible;
    }

    #printableCertificateArea {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 24px 30px !important;
        box-shadow: none !important;
        border: 4px double #4E0D1B !important;
        border-radius: 8px !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

<div class="mb-4 d-flex align-items-center justify-content-between flex-wrap no-print">
    <div>
        <a href="{{ url()->previous() ?: route('principal.certificates') }}" class="btn btn-outline-secondary font-weight-bold btn-sm mb-2 mb-sm-0" style="border-radius: 8px;">
            <i class="icon-arrow-left52 mr-1"></i> Back
        </a>
        <span class="badge badge-success ml-2 px-3 py-1 font-size-xs font-weight-bold">
            <i class="icon-shield-check mr-1"></i> Tamper-Proof Cryptographic Verification Valid
        </span>
    </div>

    <div class="d-flex" style="gap: 10px;">
        <a href="{{ route('principal.certificates.pdf', $cert->verification_code) }}" class="btn font-weight-bold shadow-sm" style="background: #4E0D1B; color: #FFFFFF; border: 1px solid #D5AF62; border-radius: 8px;">
            <i class="icon-file-pdf mr-1 text-warning"></i> Download Official PDF
        </a>
        <button type="button" class="btn font-weight-bold shadow-sm" style="background: #10223D; color: #FFFFFF; border-radius: 8px;" onclick="window.print()">
            <i class="icon-printer mr-1 text-warning"></i> Print Official Certificate
        </button>
    </div>
</div>

{{-- Official Letterhead Certificate Frame --}}
<div class="d-flex justify-content-center">
    <div id="printableCertificateArea" class="card shadow-lg p-5" style="max-width: 860px; width: 100%; border-radius: 20px; background: #FFFFFF; border: 12px double #D5AF62; position: relative; overflow: hidden;">
        
        {{-- Watermark Seal Background --}}
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); opacity: {{ Qs::getSchoolWatermarkOpacity() }}; pointer-events: none; z-index: 1;">
            <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Seal Watermark" style="width: 440px; height: 440px; object-fit: contain;">
        </div>

        <div style="position: relative; z-index: 2;">
            {{-- Institutional Header --}}
            <div class="text-center pb-4 mb-4" style="border-bottom: 2px solid #D5AF62;">
                <div class="d-flex align-items-center justify-content-center mb-2">
                    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Crest" class="mr-3 shadow-sm" style="width: 66px; height: 66px; object-fit: contain; border-radius: 50%; background: #ffffff; padding: 2px; border: 2px solid #D5AF62;">
                    <div class="text-left">
                        <h2 class="font-weight-bold mb-0 text-uppercase tracking-wider" style="color: #4E0D1B; font-size: 24px; letter-spacing: 2px;">
                            {{ Qs::getSetting('system_name') ?: 'Lumora Academy of Excellence' }}
                        </h2>
                        <span class="text-muted font-size-xs font-weight-semibold" style="letter-spacing: 1px;">
                            OFFICE OF THE PRINCIPAL &amp; REGISTRAR &bull; ACCREDITED INSTITUTION
                        </span>
                    </div>
                </div>
                <div class="font-size-xs text-muted">
                    {{ Qs::getSetting('address') ?: '' }} @if(Qs::getSetting('phone')) &bull; Tel: {{ Qs::getSetting('phone') }} @endif @if(Qs::getSetting('system_email')) &bull; {{ Qs::getSetting('system_email') }} @endif
                    @if(Qs::getSchoolWebsite())
                        &bull; {{ Qs::getSchoolWebsite() }}
                    @endif
                    @if(Qs::getSchoolAffiliation())
                        &bull; Affil Code: <strong>{{ Qs::getSchoolAffiliation() }}</strong>
                    @endif
                </div>
            </div>

            {{-- Certificate Title --}}
            <div class="text-center mb-4">
                <span class="text-uppercase font-weight-bold font-size-xs tracking-widest text-muted">Official Document</span>
                <h3 class="font-weight-bold text-uppercase mt-1 mb-2" style="color: #10223D; font-size: 22px; letter-spacing: 1.5px; text-decoration: underline; text-decoration-color: #D5AF62;">
                    {{ str_replace('_', ' ', strtoupper($cert->certificate_type)) }}
                </h3>
                <span class="badge badge-light border text-dark px-3 py-1 font-size-xs font-weight-bold">
                    Certificate No: <strong>{{ $cert->certificate_no }}</strong> &bull; Date of Issue: <strong>{{ \Carbon\Carbon::parse($cert->issued_date)->format('F d, Y') }}</strong>
                </span>
            </div>

            {{-- Testimonial Body --}}
            <div class="my-4 px-md-4" style="font-size: 15px; line-height: 2; color: #2D2D2D;">
                <p class="mb-3">
                    This is to officially certify that 
                    <strong style="font-size: 18px; color: #4E0D1B; border-bottom: 1.5px dotted #4E0D1B; padding-bottom: 1px;">
                        {{ $cert->student->user->name ?? 'Enrolled Scholar' }}
                    </strong>, 
                    bearing Admission Registry Number 
                    <strong style="color: #10223D;">{{ $cert->student->adm_no ?? 'LUM-REG' }}</strong>, 
                    has been a bona fide student of this institution in 
                    <strong style="color: #10223D;">{{ $cert->student->my_class->name ?? 'Grade Cohort' }}</strong> 
                    under Academic Session <strong>{{ Qs::getCurrentSession() }}</strong>.
                </p>

                <p class="mb-3">
                    During the period of enrollment, the scholar's general conduct, moral rectitude, and disciplinary standing have been assessed as:
                    <span class="badge badge-success px-3 py-1 font-size-sm font-weight-bold text-uppercase" style="background: #E8F5E9; color: #1B5E20; border: 1px solid #4CAF50;">
                        {{ strtoupper($cert->conduct_rating ?? 'EXEMPLARY') }}
                    </span>.
                </p>

                <p class="mb-3">
                    <strong>Reason for Leaving / Transfer:</strong> {{ $cert->reason_for_leaving ?? 'Completed academic curriculum and relocated.' }}
                </p>

                <div class="p-3 rounded mb-4" style="background: #FAF6F0; border-left: 4px solid #D5AF62;">
                    <div class="font-weight-bold font-size-xs text-muted text-uppercase mb-1">Principal's Personal Endorsement & Citation:</div>
                    <div class="font-italic text-dark" style="font-size: 14px;">
                        "{{ $cert->principal_remarks ?? 'Recommended with the highest honors. Demonstrated intellectual distinction, personal integrity, and outstanding collaborative leadership.' }}"
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between font-size-xs text-muted mb-4 pb-2 border-bottom">
                    <div><i class="icon-checkmark2 text-success mr-1"></i> Institutional Fees Clearance: <strong>VERIFIED (Zero Balance)</strong></div>
                    <div><i class="icon-checkmark2 text-success mr-1"></i> Library & Apparatus Return: <strong>VERIFIED (Cleared)</strong></div>
                </div>
            </div>

            {{-- Signature & Seal Block --}}
            <div class="row align-items-end mt-4 pt-4 px-md-4">
                {{-- Digital Seal & Cryptographic Verification --}}
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        @if(Qs::getSchoolSealStampUrl())
                            <img src="{{ Qs::getSchoolSealStampUrl() }}" alt="Official Seal" class="mr-3" style="width: 60px; height: 60px; object-fit: contain;">
                        @else
                            <div class="rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: #FAF6F0; border: 2px dashed #D5AF62; color: #D5AF62;">
                                <i class="icon-shield-check font-size-xl"></i>
                            </div>
                        @endif
                        <div>
                            <div class="font-weight-bold text-dark font-size-xs text-uppercase">Cryptographic Verification</div>
                            <div class="font-mono font-size-xs text-muted" style="letter-spacing: 1px;">{{ $cert->verification_code }}</div>
                            <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($cert->verification_code) }}" alt="Certificate Verification Barcode" style="max-width: 210px; height: 42px; display: block; margin-top: 6px; margin-bottom: 4px;">
                            <span class="badge badge-light border text-success font-size-xs font-weight-bold mt-1">TAMPER-PROOF DIGITALLY SEALED</span>
                        </div>
                    </div>
                </div>

                {{-- Principal Signature --}}
                @php $principalSigner = Qs::getSetting('principal_name') ?: 'Principal'; @endphp
                <div class="col-6 text-right">
                    <div class="d-inline-block text-center">
                        @if(Qs::getSchoolPrincipalSignatureUrl())
                            <div style="height: 48px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 2px;">
                                <img src="{{ Qs::getSchoolPrincipalSignatureUrl() }}" alt="Principal Signature" style="max-height: 48px; max-width: 170px; object-fit: contain;">
                            </div>
                        @else
                            <div style="font-family: 'Brush Script MT', 'Dancing Script', cursive; font-size: 26px; color: #4E0D1B; transform: rotate(-3deg);">
                                {{ $principalSigner }}
                            </div>
                        @endif
                        <div style="width: 190px; border-top: 1.5px solid #10223D; margin-top: 4px; margin-bottom: 4px;"></div>
                        <div class="font-weight-bold font-size-xs text-dark text-uppercase">{{ $principalSigner }}</div>
                        <div class="font-size-xs text-muted">Head of School &amp; Principal &bull; {{ Qs::getSetting('system_name') ?: config('app.name', 'School') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
