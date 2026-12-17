@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.title'))

@section('content')
<div class="container-xxl">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-header flex-wrap align-items-center gap-3 py-4">
            <nav class="nav nav-pills" aria-label="{{ __('store_catalog.title') }}">
                @foreach (['products', 'services'] as $section)
                    <button type="button" class="nav-link {{ $type === $section ? 'active' : '' }}"
                        data-catalog-filter="{{ $section }}" aria-pressed="{{ $type === $section ? 'true' : 'false' }}"
                        @disabled(!$ready)>{{ __('store_catalog.'.$section) }}</button>
                @endforeach
            </nav>
            @can('store.manage')
                <a class="btn btn-light-success" href="{{ route('store-fulfillment.settings') }}">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i>
                    {{ __('store_catalog.notification_settings') }}
                </a>
            @endcan
            @if ($ready)
                @can('store.manage')
                    @foreach (['products', 'services'] as $section)
                        <div class="{{ $type === $section ? 'd-flex' : 'd-none' }} flex-wrap gap-2" data-catalog-actions="{{ $section }}">
                            <button type="button" class="btn btn-primary" data-catalog-form="{{ route('funcamp-catalog.create', ['type' => $section, 'modal' => 1]) }}">
                                {{ __('store_catalog.add_'.$section) }}
                            </button>
                            @if ($section === 'products')
                                <button type="button" class="btn btn-light-primary" data-catalog-form="{{ route('funcamp-catalog.create', ['type' => $section, 'mode' => 'copy', 'modal' => 1]) }}">
                                    {{ __('store_catalog.copy_stock') }}
                                </button>
                            @endif
                        </div>
                    @endforeach
                @endcan
            @endif
        </div>
        <div class="card-body">
            @if (!$ready)
                <div class="alert alert-warning mb-0">{{ __('store_catalog.schema_pending') }}</div>
            @else
                <p data-catalog-status role="status"></p>
                <button type="button" class="btn btn-light" data-catalog-retry hidden>{{ __('store_catalog.retry') }}</button>
                <div class="table-responsive" data-catalog-table hidden>
                    <table class="table align-middle">
                        <thead><tr>
                            <th>{{ __('store_catalog.name') }}</th>
                            <th>{{ __('store_catalog.unit_price') }}</th>
                            <th data-catalog-stock>{{ __('store_catalog.stock') }}</th>
                            <th>{{ __('store_catalog.active') }}</th>
                            @can('store.manage') <th></th> @endcan
                        </tr></thead>
                        <tbody data-catalog-rows></tbody>
                    </table>
                </div>
                <div class="mt-3" data-catalog-pages hidden>
                    <button type="button" class="btn btn-sm btn-light" data-catalog-prev>{{ __('dashboard.previous') }}</button>
                    <span class="mx-2" data-catalog-page></span>
                    <button type="button" class="btn btn-sm btn-light" data-catalog-next>{{ __('dashboard.next') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>

@if ($ready)
    @can('store.manage')
        <div class="modal fade" id="store-catalog-modal" tabindex="-1" aria-labelledby="store-catalog-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="store-catalog-modal-title"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
                    </div>
                    <div class="modal-body" data-catalog-modal-body></div>
                </div>
            </div>
        </div>
    @endcan
@endif
@endsection

@if ($ready)
    @push('scripts')
        <script type="module">
            import { initStoreCatalog } from {{ Illuminate\Support\Js::from(asset('dashboard/assets/js/custom/store-catalog.js')) }};

            initStoreCatalog({
                url: {{ Illuminate\Support\Js::from(route('funcamp-catalog.index')) }},
                type: {{ Illuminate\Support\Js::from($type) }},
                canManage: @can('store.manage') true @else false @endcan,
                labels: {{ Illuminate\Support\Js::from([
                    'loading' => __('store_catalog.loading'),
                    'loadFailed' => __('store_catalog.load_failed'),
                    'empty' => __('store_catalog.empty'),
                    'enabled' => __('store_catalog.enabled'),
                    'disabled' => __('store_catalog.disabled'),
                    'free' => __('store_catalog.free'),
                    'edit' => __('store_catalog.edit'),
                    'confirm' => __('dashboard.ok'),
                    'saveFailed' => __('store_catalog.save_failed'),
                ]) }},
            });
        </script>
    @endpush
@endif
