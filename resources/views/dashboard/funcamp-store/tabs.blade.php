@once
    @push('css')
        <link rel="stylesheet" href="{{ asset('css/store-tabs.css') }}?v=1">
    @endpush
@endonce

<nav class="nav store-tabs" aria-label="{{ __('store_catalog.title') }}">
    @foreach (['products', 'services', 'requests'] as $tab)
        <a class="nav-link {{ $activeTab === $tab ? 'active' : '' }}"
            href="{{ $tab === 'requests' ? route('funcamp-catalog.requests') : route('funcamp-catalog.index', ['type' => $tab]) }}"
            @if ($activeTab === $tab) aria-current="page" @endif>
            {{ $tab === 'requests' ? __('store_requests.tab') : __('store_catalog.'.$tab) }}
        </a>
    @endforeach
    @can('store.manage')
        <a class="nav-link {{ $activeTab === 'settings' ? 'active' : '' }}" href="{{ route('store-access.settings') }}"
            @if ($activeTab === 'settings') aria-current="page" @endif>
            {{ __('store_access_settings.title') }}
        </a>
    @endcan
</nav>
