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
            @include('dashboard.funcamp-store.fields')
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module">
        import { bindCatalogForm } from {{ Illuminate\Support\Js::from(asset('dashboard/assets/js/custom/store-catalog-form.js')) }};

        bindCatalogForm(document.getElementById('store-catalog-form'), {
            confirm: {{ Illuminate\Support\Js::from(__('dashboard.ok')) }},
            saveFailed: {{ Illuminate\Support\Js::from(__('store_catalog.save_failed')) }},
            onSaved: (result) => window.location.assign(result.redirect_url),
        });
    </script>
@endpush
