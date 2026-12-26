@extends('layouts.master')
@section('page_title', 'Register New School')

@section('content')
<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="card-title font-weight-bold mb-0" style="color: #14243A;">
            <i class="icon-plus3 mr-2" style="color: #762E42;"></i> Register New School
        </h5>
        <a href="{{ route('super_admin.schools.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="icon-arrow-left52 mr-1"></i> Back to Schools
        </a>
    </div>

    <form method="POST" action="{{ route('super_admin.schools.store') }}">
        @csrf
        <div class="card-body p-4">
            <h6 class="font-weight-bold text-uppercase font-size-xs text-muted mb-3">School Identity & Profile</h6>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">School Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. St. Xavier International Academy" value="{{ old('name') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">School Code / Short ID</label>
                    <input type="text" name="code" class="form-control" placeholder="e.g. SXIA-01 (Auto-generated if empty)" value="{{ old('code') }}">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">Official Email</label>
                    <input type="email" name="email" class="form-control" placeholder="admin@school.edu" value="{{ old('email') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210" value="{{ old('phone') }}">
                </div>
            </div>

            <div class="form-group">
                <label class="font-weight-semibold">Campus Address</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Full street address">{{ old('address') }}</textarea>
            </div>

            <div class="row">
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">City</label>
                    <input type="text" name="city" class="form-control" placeholder="City" value="{{ old('city') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">State / Region</label>
                    <input type="text" name="state" class="form-control" placeholder="State" value="{{ old('state') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">Postal / PIN Code</label>
                    <input type="text" name="postal_code" class="form-control" placeholder="Postal Code" value="{{ old('postal_code') }}">
                </div>
            </div>

            <hr class="my-4">

            <h6 class="font-weight-bold text-uppercase font-size-xs text-muted mb-3">Subscription & Academic Defaults</h6>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">Initial Subscription Plan <span class="text-danger">*</span></label>
                    <select name="subscription_plan" class="form-control" required>
                        <option value="starter">Starter (Up to 250 Students)</option>
                        <option value="standard" selected>Standard (Up to 750 Students)</option>
                        <option value="premium">Premium (Up to 2,000 Students)</option>
                        <option value="enterprise">Enterprise (Unlimited Students)</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">Duration (Months) <span class="text-danger">*</span></label>
                    <select name="subscription_months" class="form-control" required>
                        <option value="1">1 Month</option>
                        <option value="3">3 Months (Quarterly)</option>
                        <option value="6">6 Months (Half-Yearly)</option>
                        <option value="12" selected>12 Months (1 Year)</option>
                        <option value="24">24 Months (2 Years)</option>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label class="font-weight-semibold">Initial Academic Session</label>
                    <input type="text" name="current_session" class="form-control" value="2026-2027" placeholder="e.g. 2026-2027">
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-3 d-flex justify-content-end">
            <a href="{{ route('super_admin.schools.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
            <button type="submit" class="btn text-white font-weight-bold px-4" style="background-color: #14243A; border-radius: 8px;">
                <i class="icon-check mr-1"></i> Register School
            </button>
        </div>
    </form>
</div>
@endsection
