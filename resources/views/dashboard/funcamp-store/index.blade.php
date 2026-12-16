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
                    <a class="nav-link {{ $type === $section ? 'active' : '' }}" href="{{ route('funcamp-catalog.index', ['type' => $section]) }}">
                        {{ __('store_catalog.'.$section) }}
                    </a>
                @endforeach
            </nav>
            @if ($ready)
                @can('store.manage')
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-primary" href="{{ route('funcamp-catalog.create', ['type' => $type]) }}">
                            {{ __('store_catalog.add_'.$type) }}
                        </a>
                        @if ($type === 'products')
                            <a class="btn btn-light-primary" href="{{ route('funcamp-catalog.create', ['type' => $type, 'mode' => 'copy']) }}">
                                {{ __('store_catalog.copy_stock') }}
                            </a>
                        @endif
                    </div>
                @endcan
            @endif
        </div>
        <div class="card-body">
            @if (!$ready)
                <div class="alert alert-warning mb-0">{{ __('store_catalog.schema_pending') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr>
                            <th>{{ __('store_catalog.name') }}</th>
                            <th>{{ __('store_catalog.unit_price') }}</th>
                            @if ($type === 'products') <th>{{ __('store_catalog.stock') }}</th> @endif
                            <th>{{ __('store_catalog.active') }}</th>
                            @can('store.manage') <th></th> @endcan
                        </tr></thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td>{{ app()->getLocale() === 'ar' ? ($item->name_ar ?: $item->name) : $item->name }}</td>
                                    <td>{{ $type === 'services' && (float) $item->unit_price === 0.0 ? __('store_catalog.free') : number_format((float) $item->unit_price, 2).' AED' }}</td>
                                    @if ($type === 'products') <td>{{ $item->available_quantity ?? 0 }}</td> @endif
                                    <td>{{ $item->active ? __('store_catalog.enabled') : __('store_catalog.disabled') }}</td>
                                    @can('store.manage')
                                        <td><a class="btn btn-sm btn-light" href="{{ route('funcamp-catalog.edit', ['type' => $type, 'id' => $item->id]) }}">{{ __('store_catalog.edit') }}</a></td>
                                    @endcan
                                </tr>
                            @empty
                                <tr><td colspan="5">{{ __('store_catalog.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $items->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
