@extends('layouts.login_master')

@section('content')
<div class="page-content d-flex justify-content-center align-items-center" style="min-height: 100vh; padding: 2rem 1rem;">
    <div class="content-wrapper" style="max-width: 480px; width: 100%;">
        <div class="card shadow-lg border-0" style="border-radius: 12px; overflow: hidden; background: #ffffff;">
            <div class="card-header text-white text-center py-3" style="background: #6E1426;">
                <h4 class="mb-1 font-weight-bold">Use Emergency Recovery Code</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Single-Use Backup Authentication</p>
            </div>
            <div class="card-body p-4">
                @if(session('flash_danger'))
                    <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                        <i class="icon-warning2 mr-2"></i> {{ session('flash_danger') }}
                    </div>
                @endif

                <div class="alert alert-warning border-0 mb-3" style="border-radius: 8px; font-size: 0.85rem;">
                    <i class="icon-alert mr-1"></i> <strong>Caution:</strong> Recovery codes are single-use only. Once used, this code will be permanently invalidated.
                </div>

                <form method="POST" action="{{ route('mfa.recovery.post') }}">
                    @csrf
                    <div class="form-group">
                        <label for="recovery_code" class="font-weight-bold text-dark">Enter Backup Recovery Code:</label>
                        <input type="text" name="recovery_code" id="recovery_code"
                               class="form-control text-center font-weight-bold @error('recovery_code') is-invalid @enderror"
                               style="font-size: 1.25rem; letter-spacing: 2px; border-radius: 8px; height: 52px; text-transform: uppercase;"
                               required autofocus placeholder="XXXXX-XXXXX">
                        @error('recovery_code')
                            <span class="invalid-feedback text-center" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-block btn-lg text-white font-weight-bold shadow-sm" style="background: #10223D; border-radius: 8px;">
                            <i class="icon-key mr-2"></i> Consume Recovery Code & Login
                        </button>
                    </div>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <a href="{{ route('mfa.verify') }}" class="text-primary small font-weight-bold">
                        <i class="icon-arrow-left52 mr-1"></i> Back to TOTP code
                    </a>
                    <a href="{{ route('logout.get') }}" class="text-danger small">
                        <i class="icon-switch mr-1"></i> Log out
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
