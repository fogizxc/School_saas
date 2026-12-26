@extends('layouts.master')
@section('page_title', 'Edit School: ' . $school->name)

@section('content')
<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="card-title font-weight-bold mb-0" style="color: #14243A;">
            <i class="icon-pencil7 mr-2" style="color: #762E42;"></i> Edit School: {{ $school->name }}
        </h5>
        <a href="{{ route('super_admin.schools.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="icon-arrow-left52 mr-1"></i> Back to Schools
        </a>
    </div>

    <form method="POST" action="{{ route('super_admin.schools.update', $school->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card-body p-4">
            {{-- Official School Crest / Logo (Software Owner Exclusive) --}}
            <div class="p-3 mb-4 rounded" style="background: #FFFDF8; border: 1.5px solid #D5AF62;">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <div style="width: 70px; height: 70px; border-radius: 12px; border: 1.5px dashed #D5AF62; background: #FFFFFF; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 4px;">
                            <img id="editLogoPreview" src="{{ \App\Helpers\Qs::getSchoolLogoUrl($school) }}" alt="Crest Preview" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                    </div>
                    <div class="col">
                        <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                            <label class="font-weight-bold mb-0" style="color: #10223D; font-size: 14px;">
                                Official School Crest / Logo
                            </label>
                            <span class="badge px-2 py-1 font-size-xs font-weight-bold" style="background: rgba(118, 46, 66, 0.15); color: #762E42; border: 1px solid rgba(118, 46, 66, 0.3); border-radius: 6px;">
                                <i class="icon-lock2 mr-1"></i> Software Owner Exclusive
                            </span>
                        </div>
                        <input type="file" name="logo" class="form-control-file" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){document.getElementById('editLogoPreview').src=e.target.result;};r.readAsDataURL(this.files[0]);}">
                        <small class="text-muted d-block mt-1">Upload to replace institutional crest across all certificates, ID cards, and receipts.</small>
                    </div>
                </div>
            </div>

            <h6 class="font-weight-bold text-uppercase font-size-xs text-muted mb-3">School Identity</h6>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">School Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $school->name) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">School Code</label>
                    <input type="text" class="form-control bg-light" readonly value="{{ $school->code }}">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">Official Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $school->email) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="font-weight-semibold">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $school->phone) }}">
                </div>
            </div>

            <div class="form-group">
                <label class="font-weight-semibold">Campus Address</label>
                <textarea name="address" class="form-control" rows="2">{{ old('address', $school->address) }}</textarea>
            </div>

            <hr class="my-4">

            <h6 class="font-weight-bold text-uppercase font-size-xs text-muted mb-3">Platform Status & Subscription Controls</h6>
            <div class="row">
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">School Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-control" required>
                        <option value="active" {{ $school->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="trial" {{ $school->status === 'trial' ? 'selected' : '' }}>Trial</option>
                        <option value="suspended" {{ $school->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="inactive" {{ $school->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Subscription Plan <span class="text-danger">*</span></label>
                    <select name="subscription_plan" class="form-control" required>
                        <option value="starter" {{ $school->subscription_plan === 'starter' ? 'selected' : '' }}>Starter</option>
                        <option value="standard" {{ $school->subscription_plan === 'standard' ? 'selected' : '' }}>Standard</option>
                        <option value="premium" {{ $school->subscription_plan === 'premium' ? 'selected' : '' }}>Premium</option>
                        <option value="enterprise" {{ $school->subscription_plan === 'enterprise' ? 'selected' : '' }}>Enterprise</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Subscription Status <span class="text-danger">*</span></label>
                    <select name="subscription_status" class="form-control" required>
                        <option value="active" {{ $school->subscription_status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="trial" {{ $school->subscription_status === 'trial' ? 'selected' : '' }}>Trial</option>
                        <option value="past_due" {{ $school->subscription_status === 'past_due' ? 'selected' : '' }}>Past Due</option>
                        <option value="canceled" {{ $school->subscription_status === 'canceled' ? 'selected' : '' }}>Canceled</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-semibold">Academic Session</label>
                    <input type="text" name="current_session" class="form-control" value="{{ old('current_session', $school->current_session) }}">
                </div>
            </div>
        </div>

        <div class="card-footer bg-light py-3 d-flex justify-content-end">
            <a href="{{ route('super_admin.schools.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
            <button type="submit" class="btn text-white font-weight-bold px-4" style="background-color: #14243A; border-radius: 8px;">
                <i class="icon-check mr-1"></i> Save Changes
            </button>
        </div>
    </form>
</div>
@endsection
