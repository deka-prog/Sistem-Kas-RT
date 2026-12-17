<header class="app-topbar">
    <details class="account-menu">
        <summary class="account-menu-trigger">
            @if (auth()->user()->profile_photo_path)
                <img class="user-avatar" data-profile-photo src="{{ asset('storage/'.ltrim(auth()->user()->profile_photo_path, '/')) }}" alt="">
                <span class="user-avatar user-avatar-placeholder" data-profile-fallback aria-hidden="true" hidden>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            @else
                <span class="user-avatar user-avatar-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            @endif
            <span>{{ auth()->user()->name }}</span>
        </summary>
        <div class="account-menu-popover">
            <a class="account-menu-item" href="{{ route('akun.edit') }}">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 10a3.3 3.3 0 1 0 0-6.6A3.3 3.3 0 0 0 10 10Zm0 1.7c-3.5 0-6.3 1.8-6.3 4v.9h12.6v-.9c0-2.2-2.8-4-6.3-4Z"/></svg>
                Profil Saya
            </a>
            <a class="account-menu-item" href="{{ route('akun.edit') }}#password">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.5 8V6.4a4.5 4.5 0 0 1 9 0V8h.8c.7 0 1.2.5 1.2 1.2v6.2c0 .7-.5 1.2-1.2 1.2h-10c-.7 0-1.2-.5-1.2-1.2V9.2C4.1 8.5 4.6 8 5.3 8h.2Zm1.8 0h5.4V6.4a2.7 2.7 0 0 0-5.4 0V8Z"/></svg>
                Ganti Password
            </a>
            <div class="account-menu-divider" role="separator"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="account-menu-item" type="submit">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M8.2 3.2h-4A1.2 1.2 0 0 0 3 4.4v11.2a1.2 1.2 0 0 0 1.2 1.2h4v-1.9h-3.3V5.1h3.3V3.2Zm4.5 2.1-1.3 1.3 2.4 2.5H7.4v1.8h6.4l-2.4 2.5 1.3 1.3 4.7-4.7-4.7-4.7Z"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </details>
</header>
