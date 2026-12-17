<a class="d-inline-flex flex-column align-items-center gap-1 px-3 py-2 text-primary"
    href="{{ $storeUrl }}" target="_blank" rel="noopener">
    <img src="{{ $qrImage }}" width="112" height="112" alt="" class="rounded border">
    <span class="fw-semibold">{{ __('store_catalog.open_camp_store', ['camp' => $campName]) }}</span>
</a>
@if ($printable)
    <div class="d-inline-flex align-items-center">
        <button type="button" class="btn btn-sm btn-light-primary" data-print-store-qr>
            <i class="bi bi-printer" aria-hidden="true"></i>{{ __('store_catalog.print_qr') }}
        </button>
        <template>
            <meta charset="utf-8">
            <title>{{ $campName }}</title>
            <style>
                body { margin: 24px; text-align: center; font-family: sans-serif; }
                img { width: 60mm; height: 60mm; }
            </style>
            <main lang="{{ app()->getLocale() }}" dir="auto">
                <h1>{{ $campName }}</h1>
                <img src="{{ $qrImage }}" alt="{{ __('store_catalog.open_camp_store', ['camp' => $campName]) }}">
                <div dir="ltr">{{ $storeUrl }}</div>
            </main>
        </template>
    </div>

    @pushOnce('scripts')
        <script>
            document.querySelectorAll('[data-print-store-qr]').forEach((button) => {
                button.addEventListener('click', () => {
                    const frame = document.createElement('iframe');
                    frame.style.cssText = 'position: fixed; width: 0; height: 0; border: 0;';
                    frame.setAttribute('aria-hidden', 'true');
                    frame.tabIndex = -1;
                    frame.addEventListener('load', () => {
                        const printWindow = frame.contentWindow;
                        printWindow.addEventListener('afterprint', () => frame.remove(), { once: true });
                        printWindow.focus();
                        printWindow.print();
                    }, { once: true });
                    frame.srcdoc = '<!doctype html>' + button.nextElementSibling.innerHTML;
                    document.body.append(frame);
                });
            });
        </script>
    @endPushOnce
@endif
