export function initModal() {
    const modalElement = document.getElementById('modal');
    if (!modalElement) return;

    // Highlight tabs with validation errors and open the first invalid field.
    function focusInvalidField() {
        const fields = [...modalElement.querySelectorAll('.is-invalid:not([type="hidden"])')];
        if (!fields.length) return false;

        const tabs = [...modalElement.querySelectorAll('[data-bs-toggle="tab"], [data-bs-toggle="pill"], [data-bs-toggle="list"]')];
        const fieldTab = field => {
            const pane = field.closest('.tab-pane');
            if (!pane?.id) return;

            return tabs.find(tab =>
                tab.getAttribute('aria-controls') === pane.id ||
                (tab.getAttribute('data-bs-target') || tab.getAttribute('href')) === '#' + pane.id
            );
        };

        fields.forEach(field => fieldTab(field)?.classList.add('text-danger'));

        const field = fields[0];
        const tab = fieldTab(field);
        const focus = () => {
            field.focus();
            field.scrollIntoView({behavior: 'smooth', block: 'center'});
        };

        if (tab && !tab.classList.contains('active')) {
            tab.addEventListener('shown.bs.tab', focus, {once: true});
            bootstrap.Tab.getOrCreateInstance(tab).show();
        } else {
            focus();
        }

        return true;
    }

    async function logResponseError(action, response) {
        const body = await response.text();
        console.error(`[CakeStart Modal] ${action}: HTTP ${response.status} ${response.statusText}`, {
            url: response.url,
            response: body || 'Empty response. Check logs/error.log and PHP/server logs.'
        });
    }

    async function openModal(url) {
        try {
            const response = await fetch(url, {
                headers: {'X-CakeStart-Modal': '1'}
            });

            if (!response.ok) {
                await logResponseError('load', response);
                throw new Error(`HTTP ${response.status}`);
            }

            if (response.headers.get('Content-Type')?.includes('application/json')) {
                const result = await response.json();
                if (result.redirect) window.location.href = result.redirect;
                return;
            }

            modalElement.innerHTML = await response.text();

            modalElement.addEventListener('shown.bs.modal', () => {
                if (!focusInvalidField()) modalElement.querySelector('[autofocus]')?.focus();
            }, {once: true});

            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        } catch (error) {
            console.error('[CakeStart Modal] load failed', error);
            window.alert(modalElement.dataset.loadError || 'Could not open the form. Please try again.');
        }
    }

    document.addEventListener('click', e => {
        const link = e.target.closest('[data-cs-modal]');
        if (!link) return;

        e.preventDefault();
        openModal(link.href);
    });

    document.addEventListener('submit', async e => {
        const form = e.target.closest('[data-cs-modal-form]');
        if (!form) return;

        e.preventDefault();

        const button = form.querySelector('[type="submit"]');
        if (button?.disabled) return;
        if (button) button.disabled = true;

        try {
            const response = await fetch(form.getAttribute('action') || window.location.href, {
                method: form.getAttribute('method') || 'POST',
                body: new FormData(form),
                headers: {'X-CakeStart-Modal': '1'}
            });

            if (response.status === 422) {
                modalElement.innerHTML = await response.text();
                focusInvalidField();
                return;
            }

            if (!response.ok) {
                await logResponseError('submit', response);
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            if (typeof result?.redirect !== 'string' || !result.redirect) {
                throw new Error('Missing redirect in modal response');
            }

            bootstrap.Modal.getInstance(modalElement)?.hide();
            window.location.href = result.redirect;
        } catch (error) {
            console.error('[CakeStart Modal] submit failed', error);
            window.alert(modalElement.dataset.submitError || 'The save result could not be confirmed. Check the list before submitting again.');
        } finally {
            if (button) button.disabled = false;
        }
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        modalElement.innerHTML = '';
    });

    document.dispatchEvent(new CustomEvent('cakestart:modal-ready', {detail: openModal}));
}
