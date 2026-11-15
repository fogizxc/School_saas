<li class="nav-item">
    <a href="{{ route('librarian.dashboard') }}" class="nav-link {{ Route::is('librarian.dashboard') ? 'active' : '' }}" data-title="Library Operations Cockpit">
        <i class="icon-meter-fast"></i>
        <span>Library Dashboard</span>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('librarian.books') }}" class="nav-link {{ Route::is('librarian.books') ? 'active' : '' }}" data-title="Books Catalog">
        <i class="icon-books"></i>
        <span>Books Catalog</span>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('librarian.circulation') }}" class="nav-link {{ Route::is('librarian.circulation') ? 'active' : '' }}" data-title="Circulation & Loans">
        <i class="icon-loop3"></i>
        <span>Circulation Desk</span>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('my_account') }}" class="nav-link {{ Route::is('my_account') ? 'active' : '' }}" data-title="Librarian Account Settings">
        <i class="icon-user-lock"></i>
        <span>Account &amp; Security</span>
    </a>
</li>