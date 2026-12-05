@php
    $menuId = $menuId ?? 'userDropdownMenu';
@endphp
<div class="user-dropdown-menu" id="{{ $menuId }}" role="menu">
    <div class="user-dropdown-header">
        <div class="user-dropdown-avatar">
            @if($authUser->avatar_url)
                <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}">
            @else
                <span>{{ strtoupper(substr($authUser->name, 0, 1)) }}</span>
            @endif
        </div>
        <div class="user-dropdown-info">
            <div class="user-dropdown-name">{{ $authUser->name }}</div>
            <div class="user-dropdown-role">{{ $currentRoleLabel }} · {{ '@'.$authUser->username }}</div>
        </div>
    </div>

    <div class="user-dropdown-divider"></div>

    <a href="{{ route('profile.edit') }}" class="user-dropdown-item" role="menuitem">
        <span class="user-dropdown-icon user-dropdown-icon--accent" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd"/></svg>
        </span>
        <span class="user-dropdown-label">Pengaturan Profil</span>
        <svg class="user-dropdown-arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/>
        </svg>
    </a>

    <div class="user-dropdown-divider"></div>

    <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah Anda yakin ingin keluar?')">
        @csrf
        <button type="submit" class="user-dropdown-item user-dropdown-item--danger" role="menuitem">
            <span class="user-dropdown-icon user-dropdown-icon--danger" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd"/><path fill-rule="evenodd" d="M19 10a.75.75 0 0 0-.75-.75H8.704l1.048-1.08a.75.75 0 1 0-1.004-1.11l-2.5 2.567a.75.75 0 0 0 0 1.086l2.5 2.567a.75.75 0 1 0 1.004-1.11l-1.048-1.08h9.546A.75.75 0 0 0 19 10Z" clip-rule="evenodd"/></svg>
            </span>
            <span class="user-dropdown-label">Keluar / Logout</span>
        </button>
    </form>
</div>
