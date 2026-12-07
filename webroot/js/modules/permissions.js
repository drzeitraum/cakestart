for (const root of document.querySelectorAll('[data-permissions]')) {
    const groups = [...root.querySelectorAll('[data-permission-group]')];
    const search = root.querySelector('[data-permission-search]');
    const overrides = root.querySelector('[data-permission-overrides]');
    const empty = root.querySelector('[data-permission-empty]');
    const expanded = new Set();

    const setExpanded = (group, open) => {
        group.querySelector('[data-permission-body]').classList.toggle('show', open);
        group.querySelector('[data-permission-toggle]').setAttribute('aria-expanded', String(open));
        group.querySelector('[data-permission-toggle]').classList.toggle('collapsed', !open);
    };
    const isAssigned = row => {
        const field = row.querySelector('input[type="checkbox"], select');
        return field && (!field.disabled || field.hasAttribute('data-permission-readonly')) && (field.tagName === 'SELECT' ? field.value !== 'inherit' : field.checked);
    };
    const filtering = () => search.value.trim() !== '' || Boolean(overrides?.checked);
    const update = (openMatches = false) => {
        const term = search.value.trim().toLowerCase();
        let found = false;
        for (const group of groups) {
            const rows = [...group.querySelectorAll('[data-permission-row]')];
            let visible = 0;
            for (const row of rows) {
                const match = row.dataset.permissionRow.toLowerCase().includes(term) && (!overrides?.checked || isAssigned(row));
                row.classList.toggle('d-none', !match);
                if (match) visible++;
            }
            group.classList.toggle('d-none', visible === 0);
            group.querySelector('[data-permission-count]').textContent = `${rows.filter(isAssigned).length} / ${rows.length}`;
            if (openMatches) setExpanded(group, filtering() ? visible > 0 : expanded.has(group));
            found ||= visible > 0;
        }
        empty.classList.toggle('d-none', found || groups.length === 0);
    };
    for (const group of groups) {
        group.querySelector('[data-permission-toggle]').addEventListener('click', () => {
            const open = !group.querySelector('[data-permission-body]').classList.contains('show');
            if (!filtering()) open ? expanded.add(group) : expanded.delete(group);
            setExpanded(group, open);
        });
    }
    for (const [selector, open] of [['[data-permission-expand]', true], ['[data-permission-collapse]', false]]) {
        root.querySelector(selector).addEventListener('click', () => {
            for (const group of groups) {
                if (group.classList.contains('d-none')) continue;
                if (!filtering()) open ? expanded.add(group) : expanded.delete(group);
                setExpanded(group, open);
            }
        });
    }
    search.addEventListener('input', () => update(true));
    overrides?.addEventListener('change', () => update(true));
    root.addEventListener('change', event => {
        if (event.target.closest('[data-permission-row]')) update();
    });
    update();
}
