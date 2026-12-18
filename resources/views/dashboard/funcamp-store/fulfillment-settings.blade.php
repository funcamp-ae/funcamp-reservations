<section class="border-top mt-6 pt-6" aria-labelledby="store-fulfillment-settings-title">
    <h2 id="store-fulfillment-settings-title" class="h4 mb-3">{{ __('store_catalog.notification_settings') }}</h2>

    @if ($canSetRecipients)
        <p id="store-fulfillment-settings-help">{{ __('store_catalog.notification_settings_help') }}</p>
        @if ($message = $errors->first('whatsapp_recipient_ids') ?: $errors->first('whatsapp_recipient_ids.*'))
            <p class="alert alert-danger" role="alert">{{ $message }}</p>
        @endif

        <form method="POST" action="{{ route('store-fulfillment.settings.update') }}" aria-describedby="store-fulfillment-settings-help">
            @csrf
            @method('PUT')

            @forelse ($recipients as $recipient)
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="whatsapp_recipient_ids[]"
                        value="{{ $recipient->id }}" id="whatsapp-recipient-{{ $recipient->id }}"
                        @checked(in_array($recipient->id, (array) old('whatsapp_recipient_ids', $selectedRecipientIds)))>
                    <label class="form-check-label" for="whatsapp-recipient-{{ $recipient->id }}">
                        {{ $recipient->name }} <bdi>({{ $recipient->phone }})</bdi>
                    </label>
                </div>
            @empty
                <p class="text-muted">{{ __('store_catalog.no_notification_recipients') }}</p>
            @endforelse

            <button type="submit" class="btn btn-primary">{{ __('store_catalog.save') }}</button>
        </form>
    @else
        <p class="alert alert-warning mb-0" role="status">{{ __('store_access_settings.recipients_unavailable') }}</p>
    @endif
</section>
