@php
    $nav = [
        'Overview' => [
            ['route' => 'home', 'match' => 'home', 'icon' => 'ri-dashboard-3-line', 'label' => 'Dashboard'],
        ],
        'Administration' => [
            ['route' => 'admin.access.index', 'match' => 'admin.access.*', 'icon' => 'ri-user-shared-line', 'label' => 'Access', 'can' => 'access.view'],
            ['route' => 'admin.branches.index', 'match' => 'admin.branches.*', 'icon' => 'ri-building-2-line', 'label' => 'Branches', 'can' => 'branches.view'],
            ['route' => 'admin.roles.index', 'match' => 'admin.roles.*', 'icon' => 'ri-shield-user-line', 'label' => 'Roles', 'can' => 'roles.view'],
            ['route' => 'admin.permissions.index', 'match' => 'admin.permissions.*', 'icon' => 'ri-key-2-line', 'label' => 'Permissions', 'can' => 'permissions.view'],
        ],
        'Monitoring' => [
            ['route' => 'admin.logs.whatsapp', 'match' => 'admin.logs.whatsapp', 'icon' => 'ri-whatsapp-line', 'label' => 'WhatsApp log', 'can' => 'logs.whatsapp'],
            ['route' => 'admin.logs.application', 'match' => 'admin.logs.application', 'icon' => 'ri-file-list-3-line', 'label' => 'Application log', 'can' => 'logs.application'],
        ],
    ];

    // Hide links (and empty groups) the user isn't allowed to open.
    $nav = collect($nav)
        ->map(fn ($items) => array_values(array_filter($items, fn ($i) => empty($i['can']) || auth()->user()->can($i['can']))))
        ->filter();
@endphp

<aside class="app-sidebar" id="app-sidebar" aria-label="Main navigation">
    <div class="app-brand">
        <a href="{{ route('home') }}" class="app-brand__link" aria-label="Zwork Panel home">
            <img src="{{ asset('assets/images/logo-dark.png') }}" alt="Zwork Technology" class="app-brand__logo">
        </a>
        <button type="button" class="app-icon-btn d-lg-none" data-sidebar-close aria-label="Close menu">
            <i class="ri-close-line"></i>
        </button>
    </div>

    <nav class="app-nav">
        @foreach ($nav as $group => $items)
            <p class="app-nav__group">{{ $group }}</p>
            <ul class="app-nav__list">
                @foreach ($items as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}" class="app-nav__link {{ $active ? 'is-active' : '' }}"
                            @if ($active) aria-current="page" @endif>
                            <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>

</aside>
