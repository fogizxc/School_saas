{{--School Settings & Branding--}}
<li class="nav-item">
    <a href="{{ route('school.settings') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['school.settings']) ? 'active' : '' }}">
        <i class="icon-gear"></i> <span>School Settings</span>
    </a>
</li>

{{--School Subscription (School Admin Billing)--}}
<li class="nav-item">
    <a href="{{ route('school.subscription') }}" class="nav-link {{ in_array(Route::currentRouteName(), ['school.subscription']) ? 'active' : '' }}">
        <i class="icon-credit-card"></i> <span>School Subscription</span>
    </a>
</li>
