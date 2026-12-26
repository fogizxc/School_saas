@extends('layouts.login_master')

@section('content')
<div class="page-content" style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0F172A; padding: 24px;">
    <div class="card border-0 shadow-lg text-center p-4 p-md-5" style="max-width: 480px; width: 100%; border-radius: 20px; background: #FFFFFF; border: 1px solid #E2E8F0;">
        <div class="mb-3">
            <div style="width: 64px; height: 64px; margin: 0 auto; border-radius: 50%; background: #FEF2F2; color: #DC2626; display: flex; align-items: center; justify-content: center; border: 1px solid #FCA5A5;">
                <i class="icon-warning22" style="font-size: 28px;"></i>
            </div>
        </div>
        <span class="badge border font-weight-bold text-uppercase px-2 py-1 mb-2 align-self-center font-size-xs" style="background: #FEF2F2; color: #DC2626; border-color: #FECACA;">Error 500 &bull; Server Error</span>
        <h3 class="font-weight-bold mb-1" style="color: #0F172A; font-size: 22px; letter-spacing: -0.02em;">Something Went Wrong</h3>
        <p class="text-muted mt-1 mb-4 font-size-sm" style="line-height: 1.5;">
            An unexpected error occurred while processing your request. Please try again.
        </p>
        <div class="d-flex justify-content-center" style="gap: 12px;">
            <a href="{{ route('dashboard') }}" class="btn font-weight-bold px-4 py-2 text-white font-size-sm" style="background: #0F172A; border-radius: 8px;">
                <i class="icon-home4 mr-1 font-size-xs"></i> Back to Dashboard
            </a>
            <a href="javascript:window.location.reload()" class="btn btn-light border font-weight-bold px-3 py-2 text-dark font-size-sm" style="border-radius: 8px; border-color: #CBD5E1;">
                Retry
            </a>
        </div>
    </div>
</div>
@endsection
