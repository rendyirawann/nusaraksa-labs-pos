{{-- Navigasi horizontal (desktop). Item berasal dari App\Support\Navigation. --}}
@php($navGroups = \App\Support\Navigation::for(auth()->user()))
<nav class="menu menu-rounded menu-column menu-lg-row menu-root-here-bg-desktop menu-active-bg menu-state-primary menu-title-gray-800 menu-arrow-gray-500 align-items-stretch fw-semibold fs-6 py-1"
    data-kt-menu="true" aria-label="Navigasi utama">

    <div class="menu-item me-lg-2 {{ request()->routeIs('dashboard') ? 'here show menu-here-bg' : '' }}">
        <a class="menu-link py-3" href="{{ route('dashboard') }}">
            <span class="menu-icon"><i class="ki-outline ki-element-11 fs-3"></i></span>
            <span class="menu-title">Dashboard</span>
        </a>
    </div>

    @foreach ($navGroups as $group)
        @php($groupActive = \App\Support\Navigation::groupActive($group))
        <div data-kt-menu-trigger="{default: 'click', lg: 'hover'}" data-kt-menu-placement="bottom-start"
            class="menu-item menu-lg-down-accordion me-lg-2 {{ $groupActive ? 'here show menu-here-bg' : '' }}">
            <span class="menu-link py-3">
                <span class="menu-icon"><i class="ki-outline {{ $group['icon'] }} fs-3"></i></span>
                <span class="menu-title">{{ $group['label'] }}</span>
                <span class="menu-arrow d-lg-none"></span>
            </span>
            <div class="menu-sub menu-sub-lg-down-accordion menu-sub-lg-dropdown py-3 w-225px">
                @foreach ($group['items'] as $item)
                    <div class="menu-item">
                        <a class="menu-link {{ request()->is($item['active']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                            <span class="menu-icon"><i class="ki-outline {{ $item['icon'] }} fs-4"></i></span>
                            <span class="menu-title">{{ $item['label'] }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Semua peran bisa membuka log; controller membatasi isinya. --}}
    <div class="menu-item me-lg-2 {{ request()->is('admin/log-activity*') ? 'here show menu-here-bg' : '' }}">
        <a class="menu-link py-3" href="{{ route('log-activity.index') }}">
            <span class="menu-icon"><i class="ki-outline ki-notepad fs-3"></i></span>
            <span class="menu-title">Log aktivitas</span>
        </a>
    </div>
</nav>
