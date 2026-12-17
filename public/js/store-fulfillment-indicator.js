document.addEventListener('DOMContentLoaded', () => {
    const link = document.querySelector('[data-fulfillment-indicator]');
    const badge = link?.querySelector('[data-fulfillment-badge]');
    const seenKey = link?.dataset.fulfillmentSeenKey;
    let latestId = 0;
    let seenId = 0;
    let request;

    function readSeenId() {
        try {
            seenId = Math.max(seenId, Number(localStorage.getItem(seenKey)) || 0);
        } catch {
            // The indicator still works for this page when storage is unavailable.
        }
    }

    function rememberSeen(id) {
        readSeenId();
        seenId = Math.max(seenId, id);
        try {
            localStorage.setItem(seenKey, String(seenId));
        } catch {
            // Keep the acknowledgement in memory for this page.
        }
        render();
    }

    function render() {
        badge.hidden = latestId <= seenId;
    }

    async function refresh() {
        if (!badge) return;
        request?.abort();
        request = new AbortController();
        const currentRequest = request;

        try {
            const response = await fetch(link.dataset.fulfillmentIndicator, {
                headers: { Accept: 'application/json' },
                signal: currentRequest.signal,
            });
            if (!response.ok) return;
            const { latest_id } = await response.json();
            if (currentRequest !== request || !Number.isSafeInteger(latest_id)) return;

            latestId = latest_id;
            readSeenId();
            render();
        } catch {
            // Subscription and focus changes will refresh the indicator again.
        }
    }

    if (badge) {
        readSeenId();
        if (link.dataset.viewedFulfillment !== undefined) {
            rememberSeen(Number(link.dataset.viewedFulfillment));
        }
        link.addEventListener('click', () => rememberSeen(latestId));
        window.addEventListener('focus', refresh);
        window.addEventListener('storage', (event) => {
            if (event.key === seenKey) {
                readSeenId();
                render();
            }
        });
        refresh();
    }

    window.Echo?.channel('store-fulfillments')
        .listen('.store-fulfillments.changed', refresh)
        .subscribed(refresh);
});
