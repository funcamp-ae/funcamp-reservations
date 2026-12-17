<nav class="nav nav-pills" aria-label="{{ __('store_catalog.title') }}">
    @foreach (['products', 'services', 'requests'] as $tab)
        <a class="nav-link {{ $activeTab === $tab ? 'active' : '' }}"
            href="{{ $tab === 'requests' ? route('funcamp-catalog.requests') : route('funcamp-catalog.index', ['type' => $tab]) }}"
            @if ($activeTab === $tab) aria-current="page" @endif>
            {{ $tab === 'requests' ? __('store_requests.tab') : __('store_catalog.'.$tab) }}
        </a>
    @endforeach
</nav>
