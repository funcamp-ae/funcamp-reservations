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

    const notify = setupNotifications();
    window.Echo?.channel('store-fulfillments')
        .listen('.store-fulfillments.changed', () => {
            refresh();
            notify?.();
        })
        .subscribed(refresh);

    function setupNotifications() {
        const button = document.querySelector('[data-store-notification-key]');
        if (!button || !('Notification' in window)) return;

        const key = button.dataset.storeNotificationKey;
        const controls = button.closest('[data-store-notification-controls]');
        const hint = controls.querySelector('[data-store-notification-permission]');
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        let audio;
        let enabled = false;

        try {
            enabled = localStorage.getItem(key) === '1';
        } catch {
            // The user can still enable notifications for this page.
        }

        function updateButton() {
            const active = enabled && Notification.permission === 'granted';
            button.textContent = active ? button.dataset.disableText : button.dataset.enableText;
            button.setAttribute('aria-pressed', String(active));
        }

        function unlockAudio() {
            if (!AudioContext) return;
            audio ??= new AudioContext();
            if (audio.state === 'suspended') audio.resume().catch(() => {});
        }

        function playSound() {
            if (audio?.state !== 'running' || !document.hasFocus()) return;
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

        button.addEventListener('click', async () => {
            button.disabled = true;
            hint.hidden = true;
            try {
                if (enabled && Notification.permission === 'granted') {
                    enabled = false;
                } else {
                    unlockAudio();
                    const permission = Notification.permission === 'default'
                        ? await Notification.requestPermission()
                        : Notification.permission;
                    enabled = permission === 'granted';
                    hint.hidden = enabled;
                }
                localStorage.setItem(key, enabled ? '1' : '0');
            } catch {
                hint.hidden = enabled;
            } finally {
                button.disabled = false;
                updateButton();
            }
        });

        window.addEventListener('storage', (event) => {
            if (event.key !== key) return;
            enabled = event.newValue === '1';
            updateButton();
        });
        document.addEventListener('pointerdown', () => { if (enabled) unlockAudio(); }, { once: true });
        document.addEventListener('keydown', () => { if (enabled) unlockAudio(); }, { once: true });
        controls.classList.remove('d-none');
        updateButton();

        return () => {
            if (!enabled || Notification.permission !== 'granted') return;
            try {
                const notification = new Notification(button.dataset.notificationTitle, {
                    body: button.dataset.notificationBody,
                    icon: button.dataset.notificationIcon,
                    tag: 'funcamp-store-fulfillment',
                    silent: document.hasFocus(),
                });
                notification.onclick = () => {
                    window.focus();
                    notification.close();
                };
            } catch {
                // Some browsers expose Notification but require a service worker.
            }
            playSound();
        };
    }
});
