@extends('layouts.login_master')

@section('content')
    <div class="page-content login-cover">
        <div class="content-wrapper">
            <div class="content d-flex justify-content-center align-items-center">
                <form class="login-form" method="POST" action="{{ route('password.otp.verify') }}">
                    @csrf
                    <div class="card mb-0">
                        <div class="card-body">
                            @if (session('status'))
                                <div class="alert alert-success" role="alert">
                                    {{ session('status') }}
                                </div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    {{ $errors->first() }}
                                </div>
                            @endif

                            <div class="text-center mb-3">
                                <i class="icon-lock2 icon-2x text-success border-success border-3 rounded-round p-3 mb-3 mt-1"></i>
                                <h5 class="mb-0">Verify WhatsApp OTP</h5>
                                <span class="d-block text-muted">Enter the 6-digit code sent to {{ $maskedPhone }}</span>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-semibold small text-muted">6-Digit OTP</label>
                                <input name="otp" required type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control text-center font-weight-bold" placeholder="------" autocomplete="one-time-code">
                            </div>

                            <div class="form-group">
                                <label class="font-weight-semibold small text-muted">New Password (min 8 characters)</label>
                                <input name="password" required type="password" minlength="8" class="form-control" placeholder="Enter strong new password" autocomplete="new-password">
                            </div>

                            <div class="form-group">
                                <label class="font-weight-semibold small text-muted">Confirm New Password</label>
                                <input name="password_confirmation" required type="password" minlength="8" class="form-control" placeholder="Re-enter new password" autocomplete="new-password">
                            </div>

                            <button type="submit" class="btn btn-success btn-block">
                                <i class="icon-checkmark3 mr-2"></i> Reset Password
                            </button>

                            <div class="text-center mt-3">
                                <a href="{{ route('password.request') }}" class="text-muted small">Request another code</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
