@extends('layouts.login_master')

@section('content')
<div class="page-content d-flex justify-content-center align-items-center" style="min-height: 100vh; padding: 2rem 1rem;">
    <div class="content-wrapper" style="max-width: 480px; width: 100%;">
        <div class="card shadow-lg border-0" style="border-radius: 12px; overflow: hidden; background: #ffffff;">
            <div class="card-header text-white text-center py-3" style="background: #10223D;">
                <h4 class="mb-1 font-weight-bold">Two-Factor Authentication</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Enter your 6-digit verification code</p>
            </div>
            <div class="card-body p-4">
                @if(session('flash_danger'))
                    <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                        <i class="icon-warning2 mr-2"></i> {{ session('flash_danger') }}
                    </div>
                @endif
                @if(session('flash_warning'))
                    <div class="alert alert-warning border-0 mb-3" style="border-radius: 8px;">
                        <i class="icon-info22 mr-2"></i> {{ session('flash_warning') }}
                    </div>
                @endif

                <div class="text-center mb-3">
                    <div class="mb-2">
                        <i class="icon-shield-check text-primary" style="font-size: 48px;"></i>
                    </div>
                    <p class="text-muted small">
                        Please open your authenticator app for <strong>{{ $user->email ?: $user->username }}</strong> and enter the current 6-digit code.
                    </p>
                </div>

                <form method="POST" action="{{ route('mfa.verify.post') }}">
                    @csrf
                    <div class="form-group">
                        <input type="text" name="code" id="code" class="form-control text-center font-weight-bold text-primary @error('code') is-invalid @enderror"
                               style="font-size: 1.75rem; letter-spacing: 8px; border-radius: 8px; height: 56px;"
                               maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required autofocus placeholder="000000">
                        @error('code')
                            <span class="invalid-feedback text-center" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-block btn-lg text-white font-weight-bold shadow-sm" style="background: #6E1426; border-radius: 8px;">
                            <i class="icon-unlocked mr-2"></i> Authenticate Session
                        </button>
                    </div>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <a href="{{ route('mfa.recovery') }}" class="text-muted small">
                        <i class="icon-key mr-1"></i> Use a recovery code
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
