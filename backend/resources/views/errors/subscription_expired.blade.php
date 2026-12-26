@extends('layouts.login_master')

@section('content')
<div class="page-content" style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #14243A;">
    <div class="card shadow-lg border-0 text-center p-4" style="max-width: 520px; border-radius: 16px; background: #ffffff;">
        <div class="mb-3">
            <div style="width: 72px; height: 72px; margin: 0 auto; border-radius: 50%; background: rgba(118, 46, 66, 0.12); display: flex; align-items: center; justify-content: center;">
                <i class="icon-hour-glass2 text-danger font-size-xl" style="font-size: 32px; color: #762E42 !important;"></i>
            </div>
        </div>
        <h3 class="font-weight-bold" style="color: #14243A;">School Services Temporarily Paused</h3>
        <p class="text-muted mt-2" style="font-size: 15px;">
            The academic portal for <strong>{{ $school->name }}</strong> is currently inactive pending subscription renewal.
        </p>
        <div class="p-3 my-3 rounded" style="background: #F5F0E6; color: #14243A; font-size: 14px; text-align: left;">
            <p class="mb-1"><i class="icon-info22 mr-2" style="color: #762E42;"></i> <strong>What should I do?</strong></p>
            Please contact the school administrative office or billing administrator to reactivate system access.
        </div>
        <div class="mt-2">
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-dark px-4 py-2" style="border-radius: 8px;">
                    <i class="icon-switch mr-2"></i> Log Out
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
