{{-- resources/views/components/sidebar.blade.php --}}
@props(['active' => null, 'totalDevices' => 2480, 'scope' => 'Global', 'scopeSub' => 'All regions · 2,480 displays'])

@php
    // Determine active item dynamically if not passed explicitly
    $currentRoute = request()->route() ? request()->route()->getName() : '';
    $activeItem = $active ?? match(true) {
        $currentRoute === 'pair' => 'pair',
        $currentRoute === 'tv' => 'tv',
        str_starts_with((string)$currentRoute, 'schedules.') => 'schedules',
        $currentRoute === 'dashboard' => 'dashboard',
        default => 'displays'
    };
@endphp

<aside class="sidebar bd-sidebar" style="width: 252px; flex: none; flex-shrink: 0; background: #fff; border-right: 1px solid var(--border-subtle, #E4E4E4); display: flex; flex-direction: column; min-height: 100vh; padding: 0; font-family: var(--font-sans, Arial, sans-serif); color: var(--ink, #222222);">
    <!-- Logo Header -->
    <div style="display: flex; align-items: center; gap: 10px; padding: 20px 20px 16px;">
        <img src="{{ asset('bio-rad-logo.svg') }}" alt="Bio-Rad" style="height: 24px; display: block;">
        <span style="width: 1px; height: 20px; background: #E4E4E4; display: block;"></span>
        <span style="font-size: 15px; font-weight: 700; letter-spacing: -0.01em;">Display</span>
    </div>

    <!-- Workspace Scope Selector -->
    <div style="margin: 0 16px 14px; padding: 11px 12px; background: var(--surface-app, #F8F9F6); border: 1px solid var(--border-subtle, #E4E4E4); border-radius: 12px; cursor: pointer; transition: border-color 0.15s ease;" onmouseover="this.style.borderColor='#00A651'" onmouseout="this.style.borderColor='#E4E4E4'">
        <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: var(--ink-muted, #797979); margin-bottom: 5px;">Workspace scope</div>
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
            <span style="font-size: 14px; font-weight: 700;">{{ $scope }}</span>
            <span style="font-size: 12px; color: #797979;">▾</span>
        </div>
        {{-- <div style="font-size: 11.5px; color: var(--ink-soft, #5A5A5A); margin-top: 3px;">{{ $scopeSub }}</div> --}}
    </div>

    <!-- Navigation List -->
    <nav class="bd-sidebar-scroll" style="flex: 1; overflow-y: auto; padding: 4px 12px 12px;">
        <!-- OVERVIEW -->
        {{-- <div style="margin: 12px 8px 6px; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #797979;">Overview</div> --}}
        
        {{-- <a href="{{ route('dashboard') }}" style="text-decoration: none; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s ease; {{ $activeItem === 'dashboard' ? 'background: #E1F3EA; color: #008943;' : 'color: #3b3b3a;' }}" onmouseover="if('{{ $activeItem }}'!=='dashboard') this.style.background='#F4F4F4'" onmouseout="if('{{ $activeItem }}'!=='dashboard') this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: {{ $activeItem === 'dashboard' ? '#008943' : 'transparent' }}; flex: none;"></span>
            <img src="{{ asset('icons/data-analysis.svg') }}" alt="Dashboard" style="width: 18px; height: 18px; flex: none; object-fit: contain; {{ $activeItem === 'dashboard' ? 'filter: brightness(0) saturate(100%) invert(32%) sepia(96%) saturate(1478%) hue-rotate(124deg) brightness(96%) contrast(101%);' : 'filter: brightness(0) opacity(0.55);' }}">
            <span style="flex: 1; font-size: 13.5px; font-weight: {{ $activeItem === 'dashboard' ? '700' : '500' }};">Dashboard</span>
        </a> --}}

        <!-- MANAGE -->
        <div style="margin: 18px 8px 6px; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #797979;">Manage</div>
        
        <a href="{{ route('display') }}" style="text-decoration: none; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s ease; {{ $activeItem === 'displays' ? 'background: #E1F3EA; color: #008943;' : 'color: #3b3b3a;' }}" onmouseover="if('{{ $activeItem }}'!=='displays') this.style.background='#F4F4F4'" onmouseout="if('{{ $activeItem }}'!=='displays') this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: {{ $activeItem === 'displays' ? '#008943' : 'transparent' }}; flex: none;"></span>
            <img src="{{ asset('icons/monitor-chart.svg') }}" alt="Displays" style="width: 18px; height: 18px; flex: none; object-fit: contain; {{ $activeItem === 'displays' ? 'filter: brightness(0) saturate(100%) invert(32%) sepia(96%) saturate(1478%) hue-rotate(124deg) brightness(96%) contrast(101%);' : 'filter: brightness(0) opacity(0.55);' }}">
            <span style="flex: 1; font-size: 13.5px; font-weight: {{ $activeItem === 'displays' ? '700' : '500' }};">Displays</span>
            <span style="display:none;font-size: 11px; font-weight: 700; color: #008943; background: #CCEDDC; border-radius: 999px; padding: 1px 8px;">{{ $totalDevices }}</span>
        </a>

        {{-- <a href="{{ route('schedules.index') }}" style="text-decoration: none; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s ease; {{ $activeItem === 'schedules' ? 'background: #E1F3EA; color: #008943;' : 'color: #3b3b3a;' }}" onmouseover="if('{{ $activeItem }}'!=='schedules') this.style.background='#F4F4F4'" onmouseout="if('{{ $activeItem }}'!=='schedules') this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: {{ $activeItem === 'schedules' ? '#008943' : 'transparent' }}; flex: none;"></span>
            <img src="{{ asset('icons/document.svg') }}" alt="Scheduling" style="width: 18px; height: 18px; flex: none; object-fit: contain; {{ $activeItem === 'schedules' ? 'filter: brightness(0) saturate(100%) invert(32%) sepia(96%) saturate(1478%) hue-rotate(124deg) brightness(96%) contrast(101%);' : 'filter: brightness(0) opacity(0.55);' }}">
            <span style="flex: 1; font-size: 13.5px; font-weight: {{ $activeItem === 'schedules' ? '700' : '500' }};">Scheduling</span>
        </a> --}}

        {{-- <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/web-globe.svg') }}" alt="Workspaces" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Workspaces</span>
        </div> --}}

        {{-- <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/chat.svg') }}" alt="Content Library" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Content Library</span>
        </div> --}}

        {{-- <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/pencil.svg') }}" alt="Designer" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Designer</span>
        </div> --}}

        <!-- GOVERN -->
        {{-- <div style="margin: 18px 8px 6px; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #797979;">Govern</div> --}}
        
        {{-- <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/people-table.svg') }}" alt="Users & Roles" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Users & Roles</span>
        </div>

        <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/network.svg') }}" alt="Connectors" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Connectors</span>
            <span style="font-size: 11px; font-weight: 700; color: #008943; background: #CCEDDC; border-radius: 999px; padding: 1px 8px;">3</span>
        </div> --}}

        {{-- <a href="{{ route('pair') }}" style="text-decoration: none; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s ease; {{ $activeItem === 'pair' ? 'background: #E1F3EA; color: #008943;' : 'color: #3b3b3a;' }}" onmouseover="if('{{ $activeItem }}'!=='pair') this.style.background='#F4F4F4'" onmouseout="if('{{ $activeItem }}'!=='pair') this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: {{ $activeItem === 'pair' ? '#008943' : 'transparent' }}; flex: none;"></span>
            <img src="{{ asset('icons/rocket.svg') }}" alt="Device Onboarding" style="width: 18px; height: 18px; flex: none; object-fit: contain; {{ $activeItem === 'pair' ? 'filter: brightness(0) saturate(100%) invert(32%) sepia(96%) saturate(1478%) hue-rotate(124deg) brightness(96%) contrast(101%);' : 'filter: brightness(0) opacity(0.55);' }}">
            <span style="flex: 1; font-size: 13.5px; font-weight: {{ $activeItem === 'pair' ? '700' : '500' }};">Device Onboarding</span>
        </a> --}}

        <!-- PREVIEW -->
        {{-- <div style="margin: 18px 8px 6px; font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #797979;">Preview</div>
        
        <a href="{{ route('tv') }}" style="text-decoration: none; display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; transition: background 0.15s ease; {{ $activeItem === 'tv' ? 'background: #E1F3EA; color: #008943;' : 'color: #3b3b3a;' }}" onmouseover="if('{{ $activeItem }}'!=='tv') this.style.background='#F4F4F4'" onmouseout="if('{{ $activeItem }}'!=='tv') this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: {{ $activeItem === 'tv' ? '#008943' : 'transparent' }}; flex: none;"></span>
            <img src="{{ asset('icons/laptop.svg') }}" alt="TV Client" style="width: 18px; height: 18px; flex: none; object-fit: contain; {{ $activeItem === 'tv' ? 'filter: brightness(0) saturate(100%) invert(32%) sepia(96%) saturate(1478%) hue-rotate(124deg) brightness(96%) contrast(101%);' : 'filter: brightness(0) opacity(0.55);' }}">
            <span style="flex: 1; font-size: 13.5px; font-weight: {{ $activeItem === 'tv' ? '700' : '500' }};">TV Client</span>
        </a>

        <div style="display: flex; align-items: center; gap: 11px; padding: 9px 10px; border-radius: 10px; cursor: pointer; margin-bottom: 2px; color: #3b3b3a; transition: background 0.15s ease;" onmouseover="this.style.background='#F4F4F4'" onmouseout="this.style.background='transparent'">
            <span style="width: 3px; height: 18px; border-radius: 2px; background: transparent; flex: none;"></span>
            <img src="{{ asset('icons/mobile.svg') }}" alt="Mobile App" style="width: 18px; height: 18px; flex: none; object-fit: contain; filter: brightness(0) opacity(0.55);">
            <span style="flex: 1; font-size: 13.5px; font-weight: 500;">Mobile App</span>
        </div> --}}
    </nav>

    <!-- User Footer -->
    @php
        $u = auth()->user();
        $name = $u && $u->name === 'System Administrator' ? 'Admin' : ($u?->name ?? 'Admin');
        $email = $u?->email ?? 'admin@bio-rad.com';
        $init = strtoupper(substr($name, 0, 2));
    @endphp
    <div style="padding: 12px 14px; border-top: 1px solid #E4E4E4; display: flex; align-items: center; gap: 10px; cursor: pointer;" onclick="event.preventDefault(); document.getElementById('sidebar-logout-form').submit();">
        <span style="width: 34px; height: 34px; flex: none; border-radius: 999px; background: #00A651; color: #fff; font-size: 13px; font-weight: 700; display: flex; align-items: center; justify-content: center;">{{ $init }}</span>
        <div style="flex: 1; min-width: 0;">
            <div style="font-size: 13px; font-weight: 700; color: #222; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $name }}</div>
            <div style="font-size: 11px; color: #797979; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $email }}</div>
        </div>
        <span style="font-size: 11px; color: #797979; flex: none;">Sign out</span>
    </div>
    <form id="sidebar-logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>
</aside>
