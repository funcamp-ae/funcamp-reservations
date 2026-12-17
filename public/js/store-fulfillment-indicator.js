document.addEventListener('DOMContentLoaded', () => {
    const link = document.querySelector('[data-fulfillment-indicator]');
    const badge = link?.querySelector('[data-fulfillment-badge]');
    const seenKey = link?.dataset.fulfillmentSeenKey;
    let latestId = 0;
    let seenId = 0;
    let unreadCount = 0;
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
        unreadCount = 0;
        render();
    }

    function render() {
        badge.textContent = String(unreadCount);
        badge.classList.toggle('d-none', unreadCount === 0);
    }

    async function refresh() {
        if (!badge) return;
        request?.abort();
        request = new AbortController();
        const currentRequest = request;
        readSeenId();
        const after = seenId;
        const url = new URL(link.dataset.fulfillmentIndicator, window.location.origin);
        url.searchParams.set('after', String(after));

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: currentRequest.signal,
            });
            if (!response.ok) return;
            const { latest_id, unread_count } = await response.json();
            if (currentRequest !== request || after !== seenId
                || !Number.isSafeInteger(latest_id) || !Number.isSafeInteger(unread_count) || unread_count < 0) return;

            latestId = latest_id;
            unreadCount = unread_count;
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
                refresh();
            }
        });
        refresh();
    }

    const notify = setupNotifications();
    window.Echo?.channel('store-fulfillments')
        .listen('.store-fulfillments.changed', () => {
            refresh();
            notify?.();
        })
        .subscribed(refresh);

    function setupNotifications() {
        const config = document.querySelector('[data-store-notification-title]');
        const Notifications = window.Notification;
        if (!config || !Notifications) return;

        const AudioContext = window.AudioContext || window.webkitAudioContext;
        const permissionKey = 'store-notification-permission-attempt';
        let audio;
        let requestingPermission = false;

        function alreadyAttempted(phase) {
            try {
                return sessionStorage.getItem(`${permissionKey}:${phase}`) === '1';
            } catch {
                return false;
            }
        }

        async function askPermission(phase) {
            if (Notifications.permission !== 'default' || requestingPermission || alreadyAttempted(phase)) return;

            requestingPermission = true;
            try {
                await Notifications.requestPermission();
                sessionStorage.setItem(`${permissionKey}:${phase}`, '1');
            } catch {
                // The browser can block a request without changing the permission.
            } finally {
                requestingPermission = false;
            }
        }

        function unlockAudio() {
            if (!AudioContext) return;
            audio ??= new AudioContext();
            if (audio.state === 'suspended') audio.resume().catch(() => {});
        }

        function playSound() {
            const tone = audio.createOscillator();
            const volume = audio.createGain();
            const start = audio.currentTime;
            volume.gain.setValueAtTime(0.08, start);
            volume.gain.exponentialRampToValueAtTime(0.001, start + 0.2);
            tone.frequency.value = 660;
            tone.connect(volume);
            volume.connect(audio.destination);
            tone.start(start);
            tone.stop(start + 0.2);
        }

        function onInteraction(event) {
            if (!event.isTrusted || requestingPermission) return;
            document.removeEventListener('click', onInteraction, true);
            document.removeEventListener('keydown', onInteraction, true);
            if (Notifications.permission === 'denied') return;
            askPermission('interaction');
            unlockAudio();
        }

        askPermission('load');
        document.addEventListener('click', onInteraction, true);
        document.addEventListener('keydown', onInteraction, true);

        return () => {
            if (Notifications.permission !== 'granted') return;
            const usePageSound = audio?.state === 'running' && document.hasFocus();
            try {
                const notification = new Notifications(config.dataset.storeNotificationTitle, {
                    body: config.dataset.storeNotificationBody,
                    icon: config.dataset.storeNotificationIcon,
                    tag: 'funcamp-store-fulfillment',
                    silent: usePageSound,
                });
                notification.onclick = () => {
                    window.focus();
                    notification.close();
                };
            } catch {
                // Some browsers expose Notification but require a service worker.
            }
            if (usePageSound) playSound();
        };
    }
});
