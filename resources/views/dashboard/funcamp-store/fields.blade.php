@php($restoreOldInput = $restoreOldInput ?? true)
@php($fieldPrefix = $formId ?? 'store-catalog-form')
<form id="{{ $formId ?? 'store-catalog-form' }}" method="POST" enctype="multipart/form-data" action="{{ $item ? route('funcamp-catalog.update', ['type' => $type, 'id' => $item->id]) : route('funcamp-catalog.save', ['type' => $type]) }}">
    @csrf
    @if (isset($catalogContext))
        <input type="hidden" name="_catalog_context" value="{{ $catalogContext }}">
    @endif
    @if ($item) @method('PUT') @endif
    @if ($copyStock)
        <input type="hidden" name="mode" value="copy">
        <div class="mb-4">
            <label for="{{ $fieldPrefix }}-source_stock_id" class="form-label">{{ __('store_catalog.copy_stock') }}</label>
            <select id="{{ $fieldPrefix }}-source_stock_id" name="source_stock_id" class="form-select" required>
                <option value="">{{ __('store_catalog.choose_stock') }}</option>
                @foreach ($stocks as $stock)
                    <option value="{{ $stock->id }}" @selected($restoreOldInput && (string) old('source_stock_id') === (string) $stock->id)>
                        {{ $stock->name }} #{{ $stock->id }}
                    </option>
                @endforeach
            </select>
            <p class="form-text">{{ __('store_catalog.copy_help') }}</p>
        </div>
    @endif
    <div class="mb-4">
        <label for="{{ $fieldPrefix }}-name" class="form-label">{{ __('store_catalog.name_en') }}</label>
        <input id="{{ $fieldPrefix }}-name" name="name" class="form-control" dir="ltr" maxlength="255" value="{{ $restoreOldInput ? old('name', $item->name_en ?? '') : ($item->name_en ?? '') }}" @if (!$copyStock) required @endif>
    </div>
    <div class="mb-4">
        <label for="{{ $fieldPrefix }}-name_ar" class="form-label">{{ __('store_catalog.name_ar') }}</label>
        <input id="{{ $fieldPrefix }}-name_ar" name="name_ar" class="form-control" dir="rtl" maxlength="255" value="{{ $restoreOldInput ? old('name_ar', $item->name_ar ?? '') : ($item->name_ar ?? '') }}">
    </div>
    @foreach (['ar' => 'rtl', 'en' => 'ltr'] as $language => $direction)
        @php($field = 'description_'.$language)
        <div class="mb-4">
            <label for="{{ $fieldPrefix }}-{{ $field }}" class="form-label">{{ __('store_catalog.'.$field) }}</label>
            <textarea id="{{ $fieldPrefix }}-{{ $field }}" name="{{ $field }}" class="form-control"
                lang="{{ $language }}" dir="{{ $direction }}" rows="3" maxlength="2000">{{ $restoreOldInput ? old($field, $item?->$field) : $item?->$field }}</textarea>
        </div>
    @endforeach
    <div class="mb-4">
        <label for="{{ $fieldPrefix }}-unit_price" class="form-label">{{ __('store_catalog.unit_price') }} (AED)</label>
        <input id="{{ $fieldPrefix }}-unit_price" name="unit_price" class="form-control" type="number" step="0.01" min="{{ $type === 'services' ? '0' : '0.01' }}"
            value="{{ $restoreOldInput ? old('unit_price', isset($item) ? (string) $item->unit_price : ($type === 'services' ? '0.00' : '')) : (isset($item) ? (string) $item->unit_price : ($type === 'services' ? '0.00' : '')) }}" required>
        @if ($type === 'services') <p class="form-text">{{ __('store_catalog.free_help') }}</p> @endif
    </div>
    @if ($type === 'products')
        @php($stockField = $item ? 'stock_quantity' : 'stock_change')
        @php($availableQuantity = $item->available_quantity ?? 0)
        <div class="mb-4">
            <label for="{{ $fieldPrefix }}-{{ $stockField }}" class="form-label">{{ __($item ? 'store_catalog.stock_adjustment' : 'store_catalog.initial_stock') }}</label>
            <input id="{{ $fieldPrefix }}-{{ $stockField }}" name="{{ $stockField }}" class="form-control" type="number" step="1" min="0" max="2147483647"
                value="{{ $restoreOldInput ? old($stockField, $availableQuantity) : $availableQuantity }}">
            @if ($item)
                <input type="hidden" name="original_stock_quantity" value="{{ $restoreOldInput ? old('original_stock_quantity', $availableQuantity) : $availableQuantity }}">
                <p class="form-text">{{ __('store_catalog.adjustment_help') }}</p>
            @endif
        </div>
        <div class="form-check mb-4">
            <input type="hidden" name="is_rentable" value="0">
            <input id="{{ $fieldPrefix }}-is_rentable" name="is_rentable" class="form-check-input" type="checkbox" value="1"
                @checked($restoreOldInput ? old('is_rentable', $item->is_rentable ?? false) : ($item->is_rentable ?? false))>
            <label for="{{ $fieldPrefix }}-is_rentable" class="form-check-label">{{ __('store_catalog.rentable') }}</label>
        </div>
    @endif
    <div class="mb-4">
        <label for="{{ $fieldPrefix }}-image" class="form-label">{{ __('store_catalog.image') }}</label>
        <input id="{{ $fieldPrefix }}-image" name="image" class="form-control" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="form-check mb-4">
        <input type="hidden" name="active" value="0">
        <input id="{{ $fieldPrefix }}-active" name="active" class="form-check-input" type="checkbox" value="1" @checked($restoreOldInput ? old('active', $item->active ?? false) : ($item->active ?? false))>
        <label for="{{ $fieldPrefix }}-active" class="form-check-label">{{ __('store_catalog.active') }}</label>
    </div>
    <button class="btn btn-primary" type="submit">{{ __('store_catalog.save') }}</button>
</form>
