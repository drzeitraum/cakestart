export function initSwitch() {
    document.addEventListener('change', async e => {
        const input = e.target.closest('[data-cs-switch]');
        if (!input) return;

        const checked = input.checked;
        input.disabled = true;

        try {
            const response = await fetch(input.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': document.querySelector('meta[name="csrfToken"]')?.content || ''
                }
            });

            if (response.ok && !response.redirected) {
                input.closest('tr')?.classList.toggle('cs-locked', !input.checked);
                const offTarget = input.dataset.offTarget && document.querySelector(input.dataset.offTarget);
                if (offTarget) offTarget.hidden = input.checked;
            } else {
                input.checked = !checked;
            }
        } catch (error) {
            input.checked = !checked;
            console.error(error);
        } finally {
            input.disabled = false;
        }
    });
}
