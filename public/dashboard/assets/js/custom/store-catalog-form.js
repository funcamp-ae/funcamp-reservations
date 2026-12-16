export function bindCatalogForm(form, { confirm, saveFailed, target = document.body, onSaved }) {
    const submit = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled) return;

        submit.disabled = true;
        let result;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                redirect: 'error',
            });
            result = await response.json();

            if (response.status === 422 && result.errors) {
                const messages = document.createElement('ul');
                for (const message of Object.values(result.errors).flat()) {
                    const item = document.createElement('li');
                    item.textContent = message;
                    messages.append(item);
                }
                await Swal.fire({ target, icon: 'error', html: messages, confirmButtonText: confirm });
                return;
            }

            if (!response.ok || !result.redirect_url) throw new Error('Catalog save failed');

            await Swal.fire({ target, icon: 'success', text: result.message, confirmButtonText: confirm });
        } catch {
            await Swal.fire({ target, icon: 'error', text: saveFailed, confirmButtonText: confirm });
            return;
        } finally {
            submit.disabled = false;
        }

        onSaved(result);
    });
}
