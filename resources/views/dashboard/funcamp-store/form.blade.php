@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.title'))

@section('content')
<div class="container-xxl">
    <div class="card">
        <div class="card-header align-items-center">
            <h2 class="card-title">{{ $item ? __('store_catalog.edit') : ($copyStock ? __('store_catalog.copy_stock') : __('store_catalog.add_'.$type)) }}</h2>
            <a href="{{ route('funcamp-catalog.index', ['type' => $type]) }}" class="btn btn-sm btn-light">{{ __('store_catalog.back') }}</a>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif
            <form method="POST" enctype="multipart/form-data" action="{{ $item ? route('funcamp-catalog.update', ['type' => $type, 'id' => $item->id]) : route('funcamp-catalog.save', ['type' => $type]) }}">
                @csrf
                @if ($item) @method('PUT') @endif
                @if ($copyStock)
                    <input type="hidden" name="mode" value="copy">
                    <div class="mb-4">
                        <label for="source_stock_id" class="form-label">{{ __('store_catalog.copy_stock') }}</label>
                        <select id="source_stock_id" name="source_stock_id" class="form-select" required>
                            <option value="">{{ __('store_catalog.choose_stock') }}</option>
                            @foreach ($stocks as $stock)
                                <option value="{{ $stock->id }}" @selected((string) old('source_stock_id') === (string) $stock->id)>
                                    {{ $stock->name }} #{{ $stock->id }}
                                </option>
                            @endforeach
                        </select>
                        <p class="form-text">{{ __('store_catalog.copy_help') }}</p>
                    </div>
                @endif
                <div class="mb-4">
                    <label for="name" class="form-label">{{ __('store_catalog.name') }}</label>
                    <input id="name" name="name" class="form-control" maxlength="255" value="{{ old('name', $item->name ?? '') }}" @if (!$copyStock) required @endif>
                </div>
                <div class="mb-4">
                    <label for="name_ar" class="form-label">{{ __('store_catalog.name_ar') }}</label>
                    <input id="name_ar" name="name_ar" class="form-control" dir="rtl" maxlength="255" value="{{ old('name_ar', $item->name_ar ?? '') }}">
                </div>
                <div class="mb-4">
                    <label for="unit_price" class="form-label">{{ __('store_catalog.unit_price') }} (AED)</label>
                    <input id="unit_price" name="unit_price" class="form-control" type="number" step="0.01" min="{{ $type === 'services' ? '0' : '0.01' }}"
                        value="{{ old('unit_price', isset($item) ? (string) $item->unit_price : ($type === 'services' ? '0.00' : '')) }}" @if (!$copyStock) required @endif>
                    @if ($type === 'services') <p class="form-text">{{ __('store_catalog.free_help') }}</p> @endif
                </div>
                @if ($type === 'products')
                    <div class="mb-4">
                        <label for="stock_change" class="form-label">{{ __($item ? 'store_catalog.stock_adjustment' : 'store_catalog.initial_stock') }}</label>
                        <input id="stock_change" name="stock_change" class="form-control" type="number" step="1"
                            @if (!$item) min="0" @endif value="{{ old('stock_change', '0') }}">
                        @if ($item) <p class="form-text">{{ __('store_catalog.adjustment_help', ['stock' => $item->available_quantity ?? 0]) }}</p> @endif
                    </div>
                @endif
                <div class="mb-4">
                    <label for="image" class="form-label">{{ __('store_catalog.image') }}</label>
                    <input id="image" name="image" class="form-control" type="file" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-check mb-4">
                    <input type="hidden" name="active" value="0">
                    <input id="active" name="active" class="form-check-input" type="checkbox" value="1" @checked(old('active', $item->active ?? false))>
                    <label for="active" class="form-check-label">{{ __('store_catalog.active') }}</label>
                </div>
                <button class="btn btn-primary" type="submit">{{ __('store_catalog.save') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
