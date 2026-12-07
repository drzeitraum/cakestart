/** Load a section branch once; subsequent toggles only change its visibility. */
document.addEventListener('click', async event => {
    const button = event.target.closest('[data-cs-tree-toggle]');
    if (!button) return;
    const tree = button.closest('[data-cs-section-tree]');
    if (!tree || tree.closest('.cs-tree-dragging, .cs-sort-saving') || button.disabled) return;
    const branch = document.getElementById(button.getAttribute('aria-controls'));
    if (!branch) return;

    if (branch.dataset.loaded !== '1') {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(button.dataset.url, {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            if (!response.ok || response.redirected) throw new Error(`HTTP ${response.status}`);
            const template = document.createElement('template');
            template.innerHTML = (await response.text()).trim();
            const list = template.content.firstElementChild;
            if (!list?.matches('ul[data-cs-tree-list]') || template.content.childElementCount !== 1) {
                throw new Error('Invalid section tree response');
            }
            branch.replaceChildren(list);
            branch.dataset.loaded = '1';
            if (!list.children.length) {
                button.classList.add('invisible');
                return;
            }
        } catch (error) {
            window.alert(tree.dataset.errorLoad || 'Could not load subsections');
            console.error('CakeStart section tree:', error);
            return;
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    }

    const expanded = branch.classList.toggle('show');
    button.setAttribute('aria-expanded', String(expanded));
});

/** Load the parent selector only when the administrator needs to change it. */
document.addEventListener('focusin', async event => {
    const select = event.target.closest('select[data-cs-parent-options]');
    if (!select || select.dataset.loaded === '1' || select.getAttribute('aria-busy') === 'true') return;
    select.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(select.dataset.csParentOptions, {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
        });
        if (!response.ok || response.redirected) throw new Error(`HTTP ${response.status}`);
        const rows = await response.json();
        if (!Array.isArray(rows)) throw new Error('Invalid parent options response');
        const value = select.value;
        const empty = select.querySelector('option[value=""]')?.cloneNode(true);
        const options = rows.map(row => new Option(row.label, String(row.id)));
        // Preserve the submitted value even if a concurrent change removed its option.
        if (value !== '' && !options.some(option => option.value === value)) {
            throw new Error('Parent section no longer available');
        }
        select.replaceChildren(...(empty ? [empty, ...options] : options));
        select.value = value;
        select.dataset.loaded = '1';
    } catch (error) {
        window.alert(select.dataset.error || 'Could not load parent sections');
        console.error('CakeStart parent sections:', error);
    } finally {
        select.removeAttribute('aria-busy');
    }
});

/** Keep the selected section visible after a normal page navigation. */
const tree = document.querySelector('[data-cs-section-tree]');
const selected = tree?.querySelector('.cs-tree-link[aria-current="page"]');
if (selected && tree.scrollHeight > tree.clientHeight) {
    const viewport = tree.getBoundingClientRect();
    const row = selected.getBoundingClientRect();
    const visibleBottom = Math.min(viewport.bottom, window.innerHeight);
    const visibleHeight = visibleBottom - viewport.top;
    if (visibleHeight > 0 && (row.top < viewport.top || row.bottom > visibleBottom)) {
        tree.scrollTop += row.top - viewport.top - (visibleHeight - row.height) / 2;
    }
}
