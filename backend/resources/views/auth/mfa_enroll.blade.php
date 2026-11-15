@extends('layouts.login_master')

@section('content')
<div class="page-content d-flex justify-content-center align-items-center" style="min-height: 100vh; padding: 2rem 1rem;">
    <div class="content-wrapper" style="max-width: 600px; width: 100%;">
        <div class="card shadow-lg border-0" style="border-radius: 12px; overflow: hidden; background: #ffffff;">
            <div class="card-header text-white text-center py-3" style="background: #10223D;">
                <h4 class="mb-1 font-weight-bold" style="letter-spacing: 0.5px;">Staff Two-Factor Authentication Setup</h4>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;">ASVS 5.0 Level 2 Privileged Account Enforcement</p>
            </div>
            <div class="card-body p-4">
                @if(session('flash_danger'))
                    <div class="alert alert-danger border-0 mb-3" style="border-radius: 8px;">
                        <i class="icon-warning2 mr-2"></i> {{ session('flash_danger') }}
                    </div>
                @endif

                <div class="alert alert-info border-0 mb-3" style="border-radius: 8px; font-size: 0.9rem;">
                    <strong>Mandatory Staff Security:</strong> Privileged accounts must configure TOTP (Google Authenticator, Microsoft Authenticator, 1Password, or YubiKey Authenticator).
                </div>

                <div class="text-center my-3 p-3" style="background: #FAF5EE; border-radius: 8px; border: 1px dashed #6E1426;">
                    <div class="font-weight-bold text-dark mb-1">Your Authenticator Secret Key:</div>
                    <code class="font-weight-bold text-danger" style="font-size: 1.25rem; letter-spacing: 2px;">{{ $secret }}</code>
                    <div class="text-muted small mt-2">
                        Account: <strong>{{ $user->email ?: $user->username }}</strong> | Issuer: <strong>{{ config('app.name', 'Lumora SaaS') }}</strong>
                    </div>
                    <div class="mt-2 text-muted" style="word-break: break-all; font-size: 0.75rem;">
                        <code>{{ $qrUri }}</code>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="font-weight-bold text-dark">One-Time Backup Recovery Codes:</label>
                    <div class="p-3" style="background: #f8f9fa; border-radius: 8px; border: 1px solid #dee2e6;">
                        <p class="small text-muted mb-2">Save these 8 recovery codes in a secure password manager. Each code can only be used once if you lose access to your device.</p>
                        <div class="row">
                            @foreach($recoveryCodes as $code)
                                <div class="col-6 mb-1">
                                    <code class="font-weight-bold text-dark" style="font-size: 0.95rem;">{{ $code }}</code>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('mfa.enroll.post') }}">
                    @csrf
                    <div class="form-group">
                        <label for="code" class="font-weight-bold text-dark">Enter 6-Digit Verification Code from Authenticator App:</label>
                        <input type="text" name="code" id="code" class="form-control text-center font-weight-bold text-primary @error('code') is-invalid @enderror"
                               style="font-size: 1.5rem; letter-spacing: 6px; border-radius: 8px; height: 52px;"
                               maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required autofocus placeholder="000000">
                        @error('code')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-block btn-lg text-white font-weight-bold shadow-sm" style="background: #6E1426; border-radius: 8px;">
                            <i class="icon-shield-check mr-2"></i> Verify and Activate 2FA
                        </button>
                    </div>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('logout.get') }}" class="text-muted small">
                        <i class="icon-switch mr-1"></i> Log out and enroll later
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
