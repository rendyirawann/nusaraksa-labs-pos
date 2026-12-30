{{-- Drawer navigasi (mobile & tablet). Item berasal dari App\Support\Navigation. --}}
@php($navGroups = \App\Support\Navigation::for(auth()->user()))
<aside id="kt_app_sidebar" class="d-flex flex-column" aria-label="Navigasi utama" aria-hidden="true">

    <div class="d-flex align-items-center justify-content-between gap-2 px-5 pt-5 pb-4">
        <a href="{{ route('dashboard') }}" class="app-brand">
            <img src="{{ $brand['logo_url'] }}" alt="" class="app-brand__mark" width="34" height="34" />
            <span class="min-w-0">
                <span class="app-brand__name d-block">{{ $brand['name'] }}</span>
                <span class="app-brand__tagline">{{ $brand['tagline'] }}</span>
            </span>
        </a>
        <button type="button" class="btn btn-icon btn-sm btn-active-color-primary" data-app-sidebar-toggle
            aria-label="Tutup menu navigasi">
            <i class="ki-outline ki-cross fs-2"></i>
        </button>
    </div>

    <div class="separator mx-5 mb-3"></div>

    <nav class="px-4 flex-column-fluid">
        <div class="menu menu-column menu-rounded menu-sub-indention menu-active-bg fw-semibold fs-6" data-kt-menu="true">

            <div class="menu-item">
                <a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <span class="menu-icon"><i class="ki-outline ki-element-11 fs-3"></i></span>
                    <span class="menu-title">Dashboard</span>
                </a>
            </div>

            @foreach ($navGroups as $group)
                <div class="menu-item pt-4">
                    <div class="menu-content pb-1">
                        <span class="pos-nav-heading">{{ $group['label'] }}</span>
                    </div>
                </div>
                @foreach ($group['items'] as $item)
                    <div class="menu-item">
                        <a class="menu-link {{ request()->is($item['active']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                            <span class="menu-icon"><i class="ki-outline {{ $item['icon'] }} fs-3"></i></span>
                            <span class="menu-title">{{ $item['label'] }}</span>
                        </a>
                    </div>
                @endforeach
            @endforeach

            <div class="menu-item pt-4">
                <div class="menu-content pb-1">
                    <span class="pos-nav-heading">Akun saya</span>
                </div>
            </div>

            <div data-kt-menu-trigger="click"
                class="menu-item menu-accordion {{ request()->is('admin/my-*') || request()->is('admin/mmy-*') ? 'here show' : '' }}">
                <span class="menu-link">
                    <span class="menu-icon"><i class="ki-outline ki-profile-circle fs-3"></i></span>
                    <span class="menu-title">Akun & keamanan</span>
                    <span class="menu-arrow"></span>
                </span>
                <div class="menu-sub menu-sub-accordion {{ request()->is('admin/my-*') || request()->is('admin/mmy-*') ? 'show' : '' }}">
                    <div class="menu-item">
                        <a class="menu-link {{ request()->routeIs('account.index') ? 'active' : '' }}" href="{{ route('account.index') }}">
                            <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                            <span class="menu-title">Ringkasan</span>
                        </a>
                    </div>
                    <div class="menu-item">
                        <a class="menu-link {{ request()->is('admin/my-security*') ? 'active' : '' }}" href="{{ route('my-security.index') }}">
                            <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                            <span class="menu-title">Keamanan</span>
                        </a>
                    </div>
                    <div class="menu-item">
                        <a class="menu-link {{ request()->is('admin/my-activity*') ? 'active' : '' }}" href="{{ route('my-activity.index') }}">
                            <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                            <span class="menu-title">Aktivitas</span>
                        </a>
                    </div>
                    <div class="menu-item">
                        <a class="menu-link {{ request()->is('admin/mmy-login-session*') ? 'active' : '' }}" href="{{ route('my-login-session.index') }}">
                            <span class="menu-bullet"><span class="bullet bullet-dot"></span></span>
                            <span class="menu-title">Sesi login</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="menu-item">
                <a class="menu-link {{ request()->is('admin/log-activity*') ? 'active' : '' }}" href="{{ route('log-activity.index') }}">
                    <span class="menu-icon"><i class="ki-outline ki-notepad fs-3"></i></span>
                    <span class="menu-title">Log aktivitas</span>
                </a>
            </div>
        </div>
    </nav>

    @auth
        <div class="px-5 py-5 mt-auto">
            <div class="separator mb-4"></div>
            <div class="d-flex align-items-center gap-3 min-w-0">
                <x-avatar :size="36" />
                <div class="d-flex flex-column min-w-0">
                    <span class="fw-bold fs-7 text-gray-800 text-truncate">{{ auth()->user()->name }}</span>
                    <span class="text-muted fs-8">{{ auth()->user()->role_label }}</span>
                </div>
            </div>
        </div>
    @endauth
</aside>
