import { bindCatalogForm } from './store-catalog-form.js';

export function initStoreCatalog({ url, type, canManage, labels }) {
    let active = type;
    let catalog;
    let loading = false;
    let pendingCatalog;
    let requestPages = { products: 1, services: 1 };
    const filters = document.querySelectorAll('[data-catalog-filter]');
    const actions = document.querySelectorAll('[data-catalog-actions]');
    const table = document.querySelector('[data-catalog-table]');
    const stockHeader = document.querySelector('[data-catalog-stock]');
    const rows = document.querySelector('[data-catalog-rows]');
    const status = document.querySelector('[data-catalog-status]');
    const retry = document.querySelector('[data-catalog-retry]');
    const pages = document.querySelector('[data-catalog-pages]');
    const previous = document.querySelector('[data-catalog-prev]');
    const next = document.querySelector('[data-catalog-next]');
    const pageNumber = document.querySelector('[data-catalog-page]');

    function renderCatalog() {
        const products = active === 'products';
        for (const filter of filters) {
            const selected = filter.dataset.catalogFilter === active;
            filter.classList.toggle('active', selected);
            filter.setAttribute('aria-pressed', String(selected));
        }
        for (const action of actions) {
            const selected = action.dataset.catalogActions === active;
            action.classList.toggle('d-flex', selected);
            action.classList.toggle('d-none', !selected);
        }

        if (!catalog) return;
        const { items, page, has_more: hasMore } = catalog[active];
        table.hidden = items.length === 0;
        stockHeader.hidden = !products;
        pages.hidden = page === 1 && !hasMore;
        pageNumber.textContent = page;
        previous.disabled = loading || page === 1;
        next.disabled = loading || !hasMore;

        rows.replaceChildren();
        for (const item of items) {
            const row = rows.insertRow();
            const price = Number(item.unit_price);
            row.insertCell().textContent = item.name;
            row.insertCell().textContent = !products && price === 0 ? labels.free : price.toFixed(2) + ' AED';
            if (products) row.insertCell().textContent = item.available_quantity ?? 0;
            row.insertCell().textContent = item.active ? labels.enabled : labels.disabled;

            if (canManage) {
                const cell = row.insertCell();
                if (item.edit_url) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'btn btn-sm btn-light';
                    button.textContent = labels.edit;
                    const formUrl = new URL(item.edit_url, window.location.href);
                    formUrl.searchParams.set('modal', '1');
                    button.dataset.catalogForm = formUrl.href;
                    cell.append(button);
                }
            }
        }
        if (!loading && retry.hidden) status.textContent = items.length === 0 ? labels.empty : '';
    }

    async function loadCatalog(request = requestPages) {
        pendingCatalog?.abort();
        const controller = new AbortController();
        pendingCatalog = controller;
        requestPages = request;
        loading = true;
        previous.disabled = true;
        next.disabled = true;
        status.textContent = labels.loading;
        retry.hidden = true;

        try {
            const endpoint = new URL(url, window.location.href);
            for (const [section, page] of Object.entries(request)) {
                endpoint.searchParams.set(section + '_page', page);
            }
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Could not load catalog');
            const result = await response.json();
            if (!controller.signal.aborted) catalog = result;
        } catch {
            if (!controller.signal.aborted) {
                status.textContent = labels.loadFailed;
                retry.hidden = false;
            }
        } finally {
            if (!controller.signal.aborted) {
                loading = false;
                renderCatalog();
            }
        }
    }

    function changePage(step) {
        if (loading || !catalog) return;
        loadCatalog({ products: catalog.products.page, services: catalog.services.page, [active]: catalog[active].page + step });
    }

    for (const filter of filters) {
        filter.addEventListener('click', () => {
            active = filter.dataset.catalogFilter;
            renderCatalog();
        });
    }
    retry.addEventListener('click', () => loadCatalog());
    previous.addEventListener('click', () => changePage(-1));
    next.addEventListener('click', () => changePage(1));

    if (canManage) {
        bindCatalogModal(labels, (editing) => {
            const currentPages = { products: catalog?.products.page ?? 1, services: catalog?.services.page ?? 1 };
            if (!editing) currentPages[active] = 1;
            loadCatalog(currentPages);
        });
    }
    loadCatalog();
}

function bindCatalogModal(labels, refresh) {
    const element = document.getElementById('store-catalog-modal');
    const title = document.getElementById('store-catalog-modal-title');
    const body = element.querySelector('[data-catalog-modal-body]');
    const modal = bootstrap.Modal.getOrCreateInstance(element);
    let pending;
    let trigger;

    element.addEventListener('hide.bs.modal', (event) => {
        if (body.querySelector('button[type="submit"]:disabled')) event.preventDefault();
        else pending?.abort();
    });
    element.addEventListener('hidden.bs.modal', () => {
        body.replaceChildren();
        if (trigger?.isConnected) trigger.focus();
        else document.querySelector('[data-catalog-filter].active')?.focus();
    });

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-catalog-form]');
        if (!button) return;
        pending?.abort();
        trigger = button;
        const request = new AbortController();
        pending = request;
        title.textContent = button.textContent.trim();
        body.textContent = labels.loading;
        modal.show();

        try {
            const response = await fetch(button.dataset.catalogForm, { signal: request.signal, redirect: 'error', cache: 'no-store' });
            if (!response.ok) throw new Error('Could not load form');
            const markup = await response.text();
            if (request.signal.aborted) return;

            const content = new DOMParser().parseFromString(markup, 'text/html');
            const form = content.getElementById('store-catalog-form');
            if (!form) throw new Error('Catalog form missing');
            body.replaceChildren(form);
            const editing = Boolean(form.elements.namedItem('_method'));
            bindCatalogForm(form, {
                confirm: labels.confirm,
                saveFailed: labels.saveFailed,
                target: element,
                onSaved: () => {
                    modal.hide();
                    refresh(editing);
                },
            });
        } catch {
            if (!request.signal.aborted) body.textContent = labels.loadFailed;
        }
    });
}
