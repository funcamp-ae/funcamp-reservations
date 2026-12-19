@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.title'))

@section('content')
<div class="container-xxl">
    @if ($errors->any())
        @php
            $catalogContext = old('_catalog_context');
            $catalogModalExists = in_array($catalogContext, ['store-catalog-create-modal', 'store-catalog-copy-modal'], true)
                || (is_string($catalogContext) && preg_match('/^store-catalog-edit-modal-\d+$/D', $catalogContext));
        @endphp
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
            @if ($catalogModalExists)
                <a class="d-inline-block mt-2" href="#{{ $catalogContext }}" data-bs-toggle="modal">{{ __('store_catalog.retry') }}</a>
            @endif
        </div>
    @endif

    <div class="card">
        <div class="card-header flex-wrap align-items-center gap-3 py-4">
            @include('dashboard.funcamp-store.tabs', ['activeTab' => $type])
            @can('store.manage')
                @if ($ready)
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#store-catalog-create-modal">
                            {{ __('store_catalog.add_'.$type) }}
                        </button>
                        @if ($type === 'products')
                            <button type="button" class="btn btn-light-primary" data-bs-toggle="modal" data-bs-target="#store-catalog-copy-modal">
                                {{ __('store_catalog.copy_stock') }}
                            </button>
                        @endif
                    </div>
                @endif
            @endcan
        </div>

        <div class="card-body">
            @if (!$ready)
                <div class="alert alert-warning mb-0">{{ __('store_catalog.schema_pending') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                @if ($type === 'products') <th scope="col">{{ __('store_catalog.sequence') }}</th> @endif
                                <th>{{ __('store_catalog.name') }}</th>
                                <th>{{ __('store_catalog.unit_price') }}</th>
                                @if ($type === 'products') <th>{{ __('store_catalog.stock') }}</th> @endif
                                <th>{{ __('store_catalog.active') }}</th>
                                <th>{{ __('store_catalog.display_order') }}</th>
                                @can('store.manage') <th></th> @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                @php($itemName = app()->getLocale() === 'ar' ? ($item->name_ar ?: $item->name) : ($item->name_en ?: $item->name))
                                @php($position = $items->firstItem() + $loop->index)
                                <tr>
                                    @if ($type === 'products') <td>{{ $position }}</td> @endif
                                    <td>{{ $itemName }}</td>
                                    <td>
                                        {{ $type === 'services' && (float) $item->unit_price === 0.0
                                            ? __('store_catalog.free')
                                            : number_format((float) $item->unit_price, 2).' AED' }}
                                    </td>
                                    @if ($type === 'products') <td>{{ $item->available_quantity ?? 0 }}</td> @endif
                                    <td>{{ $item->active ? __('store_catalog.enabled') : __('store_catalog.disabled') }}</td>
                                    <td class="text-nowrap">
                                        @can('store.manage')
                                            @php($moveUrl = route('funcamp-catalog.move', ['type' => $type, 'id' => $item->id, $type.'_page' => $items->currentPage()]))
                                            <form class="d-inline-flex gap-1 align-middle" method="POST" action="{{ $moveUrl }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" name="position" class="form-control form-control-sm w-70px"
                                                    min="1" step="1" value="{{ $position }}" required
                                                    aria-label="{{ __('store_catalog.position_for', ['name' => $itemName]) }}">
                                                <button type="submit" class="btn btn-sm btn-light btn-icon"
                                                    aria-label="{{ __('store_catalog.save_order') }}" title="{{ __('store_catalog.save_order') }}">
                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                            <form class="d-inline-flex gap-1 align-middle" method="POST" action="{{ $moveUrl }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" name="direction" value="up" class="btn btn-sm btn-light btn-icon"
                                                    aria-label="{{ __('store_catalog.move_up', ['name' => $itemName]) }}"
                                                    @disabled($loop->first && $items->onFirstPage())>
                                                    <i class="fas fa-arrow-up" aria-hidden="true"></i>
                                                </button>
                                                <button type="submit" name="direction" value="down" class="btn btn-sm btn-light btn-icon"
                                                    aria-label="{{ __('store_catalog.move_down', ['name' => $itemName]) }}"
                                                    @disabled($loop->last && !$items->hasMorePages())>
                                                    <i class="fas fa-arrow-down" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @else
                                            {{ $position }}
                                        @endcan
                                    </td>
                                    @can('store.manage')
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-light" href="#store-catalog-edit-modal-{{ $item->id }}"
                                                data-bs-toggle="modal">
                                                {{ __('store_catalog.edit') }}
                                            </a>
                                            <form class="d-inline-block" method="POST"
                                                action="{{ route('funcamp-catalog.destroy', ['type' => $type, 'id' => $item->id]) }}"
                                                data-confirm="{{ __('store_catalog.confirm_delete', ['name' => $itemName]) }}"
                                                onsubmit="return window.confirm(this.dataset.confirm)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light-danger">{{ __('dashboard.delete') }}</button>
                                            </form>
                                        </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ ($type === 'products' ? 6 : 4) + (auth()->user()?->can('store.manage') ? 1 : 0) }}" class="text-center text-muted">
                                        {{ __('store_catalog.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex align-items-center gap-3">
                    @if ($items->previousPageUrl())
                        <a class="btn btn-sm btn-light" href="{{ $items->previousPageUrl() }}">{{ __('dashboard.previous') }}</a>
                    @else
                        <button type="button" class="btn btn-sm btn-light" disabled>{{ __('dashboard.previous') }}</button>
                    @endif
                    <span>{{ $items->currentPage() }}</span>
                    @if ($items->nextPageUrl())
                        <a class="btn btn-sm btn-light" href="{{ $items->nextPageUrl() }}">{{ __('dashboard.next') }}</a>
                    @else
                        <button type="button" class="btn btn-sm btn-light" disabled>{{ __('dashboard.next') }}</button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

@if ($ready)
    @can('store.manage')
        <div class="modal fade" id="store-catalog-create-modal" tabindex="-1" aria-labelledby="store-catalog-create-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="store-catalog-create-modal-title">{{ __('store_catalog.add_'.$type) }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        @include('dashboard.funcamp-store.fields', [
                            'type' => $type,
                            'item' => null,
                            'copyStock' => false,
                            'stocks' => $stocks,
                            'formId' => 'store-catalog-create-form',
                            'catalogContext' => 'store-catalog-create-modal',
                            'restoreOldInput' => old('_catalog_context') === 'store-catalog-create-modal',
                        ])
                    </div>
                </div>
            </div>
        </div>

        @if ($type === 'products')
            <div class="modal fade" id="store-catalog-copy-modal" tabindex="-1" aria-labelledby="store-catalog-copy-modal-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="store-catalog-copy-modal-title">{{ __('store_catalog.copy_stock') }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            @include('dashboard.funcamp-store.fields', [
                                'type' => 'products',
                                'item' => null,
                                'copyStock' => true,
                                'stocks' => $stocks,
                                'formId' => 'store-catalog-copy-form',
                                'catalogContext' => 'store-catalog-copy-modal',
                                'restoreOldInput' => old('_catalog_context') === 'store-catalog-copy-modal',
                            ])
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @foreach ($items as $item)
            <div class="modal fade" id="store-catalog-edit-modal-{{ $item->id }}" tabindex="-1"
                aria-labelledby="store-catalog-edit-modal-title-{{ $item->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="store-catalog-edit-modal-title-{{ $item->id }}">{{ __('store_catalog.edit') }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('dashboard.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            @include('dashboard.funcamp-store.fields', [
                                'type' => $type,
                                'item' => $item,
                                'copyStock' => false,
                                'stocks' => collect(),
                                'formId' => 'store-catalog-edit-form-'.$item->id,
                                'catalogContext' => 'store-catalog-edit-modal-'.$item->id,
                                'restoreOldInput' => old('_catalog_context') === 'store-catalog-edit-modal-'.$item->id,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endcan
@endif
@endsection
