(() => {
    const dashboard = document.querySelector('.store-requests');
    const live = dashboard?.querySelector('[data-store-live]');
    if (!live) return;

    function showLiveStatus(connected) {
        live.hidden = false;
        live.textContent = connected ? live.dataset.live : live.dataset.paused;
        live.classList.toggle('is-paused', !connected);
    }

    dashboard.addEventListener('click', event => {
        const detailsButton = event.target.closest('[data-store-details]');
        if (detailsButton) {
            document.getElementById(detailsButton.getAttribute('aria-controls'))?.showModal();
            return;
        }

        if (event.target.closest('[data-store-print]')) {
            window.print();
            return;
        }

        const row = event.target.closest('[data-store-order-row]');
        if (row && !event.target.closest('a') && !window.getSelection()?.toString()) {
            row.querySelector('a').click();
        }
    });

    let refreshing = false;
    let submitting = false;
    dashboard.addEventListener('submit', event => {
        if (event.target.method !== 'dialog') submitting = true;
    });
    window.addEventListener('pageshow', () => { submitting = false; });

    async function refresh() {
        if (document.hidden || refreshing || submitting) return;

        const endpoint = new URL(window.location.href);
        const selected = dashboard.querySelector('[data-selected-order]').dataset.selectedOrder;
        if (selected) endpoint.searchParams.set('order', selected);
        refreshing = true;

        try {
            const response = await fetch(endpoint, {
                headers: { 'X-Store-Requests-Refresh': '1' },
                cache: 'no-store',
                signal: AbortSignal.timeout(10000),
            });
            if (!response.ok || response.redirected) throw new Error('Request failed');

            const incoming = new DOMParser().parseFromString(await response.text(), 'text/html');
            const currentSections = [...dashboard.querySelectorAll('[data-store-refresh]')];
            const replacements = currentSections.map(section => incoming.querySelector(`[data-store-refresh="${section.dataset.storeRefresh}"]`));
            if (replacements.some(section => !section)) throw new Error('Order data unavailable');

            if (!submitting && !dashboard.querySelector('dialog[open]')
                && !currentSections.some(section => section.contains(document.activeElement))) {
                currentSections.forEach((section, index) => section.replaceWith(replacements[index]));
            }
            showLiveStatus(true);
        } catch {
            showLiveStatus(false);
        } finally {
            refreshing = false;
        }
    }

    refresh();
    window.setInterval(refresh, 20000);
})();
