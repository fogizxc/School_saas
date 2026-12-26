@extends('layouts.login_master')

@section('content')
    <div class="page-content login-cover">
        <div class="content-wrapper">
            <div class="content d-flex justify-content-center align-items-center">
                <div class="card mb-0" style="width: 100%; max-width: 440px;">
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
                            <i class="icon-spinner11 icon-2x text-warning border-warning border-3 rounded-round p-3 mb-3 mt-1"></i>
                            <h5 class="mb-0">Password Recovery</h5>
                            <span class="d-block text-muted">Recover access via your School's Email or WhatsApp OTP</span>
                        </div>

                        <ul class="nav nav-tabs nav-tabs-bottom nav-justified mb-3" role="tablist">
                            <li class="nav-item">
                                <a href="#tab-email-reset" class="nav-link {{ $errors->has('identifier') ? '' : 'active' }}" data-toggle="tab">
                                    <i class="icon-envelop mr-1"></i> Email Link
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="#tab-whatsapp-otp" class="nav-link {{ $errors->has('identifier') ? 'active' : '' }}" data-toggle="tab">
                                    <i class="icon-mobile mr-1"></i> WhatsApp OTP
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade {{ $errors->has('identifier') ? '' : 'show active' }}" id="tab-email-reset">
                                <form method="POST" action="{{ route('password.email') }}">
                                    @csrf
                                    <input type="hidden" name="channel" value="email">
                                    <div class="form-group">
                                        <label class="font-weight-semibold small text-muted">Email or Username</label>
                                        <input name="email" required type="text" class="form-control" value="{{ old('email') }}" placeholder="Enter your email or username">
                                    </div>
                                    <button type="submit" class="btn bg-blue btn-block">
                                        <i class="icon-envelop mr-2"></i> Send Reset Link
                                    </button>
                                </form>
                            </div>

                            <div class="tab-pane fade {{ $errors->has('identifier') ? 'show active' : '' }}" id="tab-whatsapp-otp">
                                <form method="POST" action="{{ route('password.otp.send') }}">
                                    @csrf
                                    <div class="form-group">
                                        <label class="font-weight-semibold small text-muted">Registered Mobile, Email, or Username</label>
                                        <input name="identifier" required type="text" class="form-control" value="{{ old('identifier') }}" placeholder="e.g. 9876543210 or parent@school.com">
                                        <small class="form-text text-muted">Sends a 6-digit OTP via your school's official WhatsApp number.</small>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-block">
                                        <i class="icon-mobile mr-2"></i> Send WhatsApp OTP
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="text-center mt-3">
                            <a href="{{ route('login') }}" class="text-muted small"><i class="icon-arrow-left52 mr-1"></i> Back to Sign In</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
