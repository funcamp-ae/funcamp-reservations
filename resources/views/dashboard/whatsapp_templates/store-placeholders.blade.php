@php
    $storeTemplateTypes = \App\Services\StoreCustomerWhatsAppNotifications::TEMPLATES;
@endphp

<div class="mt-3" id="storeTemplatePlaceholders"
    data-template-types="{{ implode(' ', $storeTemplateTypes) }}"
    @if (!in_array($selectedType, $storeTemplateTypes, true)) hidden @endif>
    <div class="row g-3">
        @foreach (\App\Services\StoreCustomerWhatsAppNotifications::PLACEHOLDERS as $language => $placeholders)
            <div class="col-sm-6" lang="{{ $language }}" dir="{{ $language === 'ar' ? 'rtl' : 'ltr' }}">
                <div class="fw-semibold">{{ __('dashboard.'.($language === 'ar' ? 'arabic_message' : 'english_message')) }}</div>
                <ul class="mb-0">
                    @foreach ($placeholders as $placeholder)
                        <li><bdi>{{ $placeholder }}</bdi></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const select = document.getElementById('typeSelect');
            const list = document.getElementById('storeTemplatePlaceholders');
            const types = list.dataset.templateTypes.split(' ');
            const update = () => { list.hidden = !types.includes(select.value); };
            select.addEventListener('change', update);
            update();
        })();
    </script>
@endpush
