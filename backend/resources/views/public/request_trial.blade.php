@extends('layouts.login_master')

@section('content')
<div class="page-content login-cover">
    <div class="content-wrapper">
        <div class="content d-flex justify-content-center align-items-center py-4">
            <div class="card mb-0 shadow-sm" style="width: 100%; max-width: 640px; border-radius: 12px;">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center" style="border-radius: 12px 12px 0 0;">
                    <div>
                        <h5 class="mb-0 font-weight-bold">{{ config('app.name', 'CampusHub') }} &mdash; 14-Day School Trial Request</h5>
                        <small class="text-white-50">Multi-tenant ERP, Automated Fee Collections, WhatsApp Receipts &amp; Report Cards</small>
                    </div>
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Sign In</a>
                </div>
                <div class="card-body p-4">
                    @if (session('trial_success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('trial_success') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('public.trial.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-8 form-group">
                                <label class="font-weight-semibold small text-muted">Institution / School Name *</label>
                                <input type="text" name="school_name" value="{{ old('school_name') }}" required class="form-control" placeholder="e.g. St. Xavier Public Academy">
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="font-weight-semibold small text-muted">Affiliation Board</label>
                                <select name="board" class="form-control">
                                    <option value="CBSE" {{ old('board') === 'CBSE' ? 'selected' : '' }}>CBSE</option>
                                    <option value="ICSE" {{ old('board') === 'ICSE' ? 'selected' : '' }}>ICSE / ISC</option>
                                    <option value="State Board" {{ old('board') === 'State Board' ? 'selected' : '' }}>State Board</option>
                                    <option value="IB / IGCSE" {{ old('board') === 'IB / IGCSE' ? 'selected' : '' }}>IB / IGCSE</option>
                                    <option value="Montessori / Nursery" {{ old('board') === 'Montessori / Nursery' ? 'selected' : '' }}>Montessori / Nursery</option>
                                    <option value="Other" {{ old('board') === 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">Principal / Director Name *</label>
                                <input type="text" name="contact_name" value="{{ old('contact_name') }}" required class="form-control" placeholder="Full name">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">Approximate Students</label>
                                <input type="number" name="student_strength" value="{{ old('student_strength', 500) }}" min="10" max="50000" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">Official Email *</label>
                                <input type="email" name="email" value="{{ old('email') }}" required class="form-control" placeholder="principal@yourschool.edu.in">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">Mobile / WhatsApp Number *</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" required class="form-control" placeholder="10-digit mobile number">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">City</label>
                                <input type="text" name="city" value="{{ old('city') }}" class="form-control" placeholder="e.g. Jaipur">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-semibold small text-muted">State</label>
                                <select name="state" class="form-control">
                                    <option value="">Select state...</option>
                                    @foreach($states as $st)
                                        <option value="{{ $st->name }}" {{ old('state') === $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-semibold small text-muted">Requirements / Migration Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="Optional: Tell us about current fee workflows, transport routes, or Excel roster size.">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-semibold py-2">
                            Request 14-Day Institutional Trial
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
