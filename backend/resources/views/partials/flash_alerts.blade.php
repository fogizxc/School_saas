{{-- Global Flash Alert Area for Danger, Error & Warning Feedback --}}
@if(session('flash_danger') && !request()->routeIs('owner.*', 'account_manager.credentials*', 'account_manager.dashboard', 'account_manager.nursery_intake*', 'account_manager.student_management*', 'software_owner.subscriptions*', 'software_owner.account_managers*', 'software_owner.offline_commissions*', 'software_owner.onboard*', 'software_owner.payment_gateway*', 'settings', 'software_owner.settings*', 'school.settings*', 'teacher.planner*', 'teacher.thoughts*', 'accountant.dashboard', 'accountant.verifications*', 'accountant.platform_commission*', 'principal.promotions*'))
    <div class="alert alert-danger border-0 alert-dismissible mb-4 shadow-sm" style="border-radius: 10px;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> {{ session('flash_danger') }}</span>
    </div>
@endif
@if(session('flash_error'))
    <div class="alert alert-danger border-0 alert-dismissible mb-4 shadow-sm" style="border-radius: 10px;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-semibold"><i class="icon-cancel-circle2 mr-1"></i> {{ session('flash_error') }}</span>
    </div>
@endif
@if(session('flash_warning'))
    <div class="alert alert-warning border-0 alert-dismissible mb-4 shadow-sm" style="border-radius: 10px;">
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        <span class="font-weight-semibold"><i class="icon-warning22 mr-1"></i> {{ session('flash_warning') }}</span>
    </div>
@endif
