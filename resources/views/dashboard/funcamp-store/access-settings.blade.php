@extends('dashboard.layouts.app')

@section('pageTitle', __('store_access_settings.title'))

@section('content')
    <div class="container-xxl">
        <section class="card" aria-labelledby="store-access-settings-title">
            <div class="card-header flex-wrap align-items-center gap-3 py-4">
                @include('dashboard.funcamp-store.tabs', ['activeTab' => 'settings'])
                <h1 class="card-title" id="store-access-settings-title">{{ __('store_access_settings.title') }}</h1>
            </div>
            <div class="card-body">
                @if ($available)
                    <p id="store-access-settings-help">{{ __('store_access_settings.help') }}</p>
                    <form method="POST" action="{{ route('store-access.settings.update') }}" aria-describedby="store-access-settings-help">
                        @csrf
                        @method('PUT')
                        @foreach ($hours as $field => $value)
                            <div class="mb-4">
                                <label class="form-label" for="{{ $field }}">{{ __('store_access_settings.'.$field) }}</label>
                                <input class="form-control @error($field) is-invalid @enderror" type="number" id="{{ $field }}"
                                    name="{{ $field }}" min="0" max="{{ $maxHours }}" step="0.01"
                                    value="{{ old($field, $value) }}" required
                                    @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                                @error($field)<div class="invalid-feedback" id="{{ $field }}-error">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                        <button type="submit" class="btn btn-primary">{{ __('store_catalog.save') }}</button>
                    </form>
                @else
                    <p class="alert alert-warning mb-0" role="status">{{ __('store_access_settings.unavailable') }}</p>
                @endif

                @include('dashboard.funcamp-store.fulfillment-settings')
            </div>
        </section>
    </div>
@endsection
