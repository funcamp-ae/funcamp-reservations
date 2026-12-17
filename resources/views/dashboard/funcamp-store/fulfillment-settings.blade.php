@extends('dashboard.layouts.app')

@section('pageTitle', __('store_catalog.notification_settings'))

@section('content')
    <div class="container-xxl">
        <section class="card" aria-labelledby="store-fulfillment-settings-title">
            <div class="card-header align-items-center">
                <h1 class="card-title" id="store-fulfillment-settings-title">{{ __('store_catalog.notification_settings') }}</h1>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <p class="alert alert-success">{{ session('success') }}</p>
                @endif
                @error('whatsapp_recipient_ids')
                    <p class="alert alert-danger">{{ $message }}</p>
                @enderror

                <p>{{ __('store_catalog.notification_settings_help') }}</p>
                <form method="POST" action="{{ route('store-fulfillment.settings.update') }}">
                    @csrf
                    @method('PUT')

                    @forelse ($recipients as $recipient)
                        <div class="form-check mb-3">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="whatsapp_recipient_ids[]"
                                value="{{ $recipient->id }}"
                                id="whatsapp-recipient-{{ $recipient->id }}"
                                @checked(in_array($recipient->id, old('whatsapp_recipient_ids', $selectedRecipientIds)))
                            >
                            <label class="form-check-label" for="whatsapp-recipient-{{ $recipient->id }}">
                                {{ $recipient->name }} <bdi>({{ $recipient->phone }})</bdi>
                            </label>
                        </div>
                    @empty
                        <p class="text-muted">{{ __('store_catalog.no_notification_recipients') }}</p>
                    @endforelse

                    <button type="submit" class="btn btn-primary">{{ __('store_catalog.save') }}</button>
                </form>
            </div>
        </section>
    </div>
@endsection
