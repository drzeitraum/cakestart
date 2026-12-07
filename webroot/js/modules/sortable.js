/** CakeStart sortable: flat tables and nested trees, native HTML Drag & Drop. */
const csrfToken = () => document.querySelector('meta[name="csrfToken"]')?.content || '';
const directItems = list => [...list.children].filter(el => el.matches('[data-id]'));

async function saveOrder(url, data) {
    const body = new URLSearchParams();
    for (const [key, value] of Object.entries(data)) {
        if (Array.isArray(value)) value.forEach(item => body.append(`${key}[]`, String(item)));
        else body.set(key, String(value));
    }
    const response = await fetch(url, {method: 'POST', credentials: 'same-origin', headers: {
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
            'X-CSRF-Token': csrfToken(), 'Accept': 'application/json'
        }, body: body.toString()});
    if (!response.ok || response.redirected) {
        const error = new Error(`HTTP ${response.status}`);
        if (response.status === 422 && !response.redirected) {
            const result = await response.json().catch(() => null);
            if (typeof result?.message === 'string') {
                error.serverMessage = result.message;
            }
        }
        throw error;
    }
}

function initFlat(list) {
    for (const handle of list.querySelectorAll('[data-cs-sort-handle]')) handle.draggable = false;
    let pending = null, dragging = null, saving = false;
    const order = () => directItems(list).map(el => Number(el.dataset.id));
    const cleanup = () => {
        if (dragging) {
            dragging.item.style.display = dragging.display;
            dragging.placeholder.remove();
            dragging.ghost.remove();
            dragging = null;
        }
        pending = null;
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('blur', onCancel);
    };
    const revert = () => {
        if (dragging) {
            const {item, fromNext} = dragging;
            list.insertBefore(item, fromNext?.parentElement === list ? fromNext : null);
        }
        cleanup();
    };
    const place = y => {
        if (!dragging) return;
        const before = directItems(list).filter(el => el !== dragging.item).find(row => {
            const rect = row.getBoundingClientRect();
            return y < rect.top + rect.height / 2;
        }) || null;
        const placeholder = dragging.placeholder;
        if (placeholder.nextElementSibling !== before) list.insertBefore(placeholder, before);
    };
    const moveGhost = (x, y) => {
        if (dragging) dragging.ghost.style.transform = `translate3d(${x - dragging.offsetX}px, ${y - dragging.offsetY}px, 0)`;
    };
    const begin = () => {
        const {item, x, y} = pending;
        const rect = item.getBoundingClientRect();
        const fromNext = item.nextElementSibling, display = item.style.display;
        const placeholder = document.createElement('tr');
        placeholder.className = 'cs-flat-placeholder';
        placeholder.setAttribute('aria-hidden', 'true');
        const cell = placeholder.insertCell();
        cell.colSpan = item.cells.length;
        const box = document.createElement('div');
        box.className = 'cs-flat-placeholder-box';
        box.style.height = `${Math.ceil(rect.height)}px`;
        const grip = document.createElement('span');
        grip.className = 'cs-flat-placeholder-grip';
        const icon = item.querySelector('[data-cs-sort-handle] svg')?.cloneNode(true);
        if (icon) grip.append(icon);
        const label = document.createElement('span');
        label.className = 'cs-flat-placeholder-label';
        label.textContent = item.cells[1]?.querySelector('strong')?.textContent?.trim() || item.cells[1]?.textContent?.trim() || '';
        box.append(grip, label);
        cell.append(box);
        const ghost = document.createElement('div');
        ghost.className = 'cs-sort-ghost';
        const ghostGrip = grip.cloneNode(true), ghostLabel = label.cloneNode(true);
        ghostGrip.className = 'cs-sort-ghost-grip';
        ghostLabel.className = 'cs-sort-ghost-label';
        ghost.append(ghostGrip, ghostLabel);
        list.insertBefore(placeholder, item);
        item.style.display = 'none';
        document.body.append(ghost);
        dragging = {item, fromNext, display, placeholder, ghost, offsetX: x - rect.left, offsetY: y - rect.top, previous: order().join(',')};
    };
    function onMove(event) {
        if (!pending || event.pointerId !== pending.pointerId) return;
        if (!dragging) {
            if (Math.hypot(event.clientX - pending.x, event.clientY - pending.y) < 5) return;
            begin();
        }
        event.preventDefault();
        moveGhost(event.clientX, event.clientY);
        place(event.clientY);
    }
    async function onUp(event) {
        if (!pending || event.pointerId !== pending.pointerId) return;
        if (!dragging) { cleanup(); return; }
        const rect = list.getBoundingClientRect();
        if (event.clientX < rect.left - 32 || event.clientX > rect.right + 32 || event.clientY < rect.top || event.clientY > rect.bottom) { revert(); return; }
        const {item, placeholder, fromNext, display, previous} = dragging;
        item.style.display = display;
        list.insertBefore(item, placeholder);
        const updated = order();
        cleanup();
        if (updated.join(',') === previous) return;
        const pagination = document.querySelector('#pagination');
        const offset = Math.max(0, (Number(pagination?.dataset.current || 1) - 1) * Number(pagination?.dataset.limit || 0));
        saving = true;
        try {
            await saveOrder(list.dataset.action, {sorts: updated, pageOffset: offset});
        } catch (error) {
            list.insertBefore(item, fromNext?.parentElement === list ? fromNext : null);
            window.alert(list.dataset.error || 'Could not save order');
            console.error('CakeStart sortable:', error);
        } finally {
            saving = false;
        }
    }
    function onCancel() { revert(); }
    list.addEventListener('pointerdown', event => {
        if (saving || event.button !== 0 || !event.isPrimary) return;
        const handle = event.target.closest('[data-cs-sort-handle]');
        if (!handle || !list.contains(handle)) return;
        const item = handle.closest('tr[data-id]');
        if (!item || item.parentElement !== list) return;
        event.preventDefault();
        pending = {item, x: event.clientX, y: event.clientY, pointerId: event.pointerId};
        window.addEventListener('pointermove', onMove, {passive: false});
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('blur', onCancel);
    });
    list.addEventListener('dragstart', event => {
        if (event.target.closest('[data-cs-sort-handle]')) event.preventDefault();
    });
}

function initTree(root) {
    const topList = root.querySelector(':scope > ul');
    if (!topList) return;
    const workspace = root.closest('#cs-sections-workspace') || root;
    const handles = root.querySelectorAll('[data-cs-sort-handle]');
    handles.forEach(handle => { handle.draggable = false; });

    let pending = null, dragging = null, saving = false;
    const INDENT_STEP = 20;
    let previewBranch = null;
    const childList = item => item.querySelector(':scope > .cs-tree-branch > ul');
    const depth = list => {
        let level = 0, host = list.closest('.cs-tree-item[data-id]');
        while (host) { level++; host = host.parentElement.closest('.cs-tree-item[data-id]'); }
        return level;
    };
    const directNodes = list => [...list.children].filter(el => el.matches('.cs-tree-item[data-id]'));
    const order = list => directNodes(list).map(item => Number(item.dataset.id));
    const parentId = list => {
        const host = list.closest('.cs-tree-item[data-id]');
        return host ? Number(host.dataset.id) : null;
    };
    const syncToggles = () => {
        for (const item of root.querySelectorAll('.cs-tree-item[data-id]')) {
            const branch = item.querySelector(':scope > .cs-tree-branch');
            if (branch?.dataset.loaded !== '1') continue;
            const hasChildren = directNodes(childList(item)).length > 0;
            const toggle = item.querySelector(':scope > .cs-tree-row .cs-tree-toggle');
            toggle?.classList.toggle('invisible', !hasChildren);
            if (!hasChildren) {
                item.querySelector(':scope > .cs-tree-branch')?.classList.remove('show');
                toggle?.setAttribute('aria-expanded', 'false');
            }
        }
    };
    const expand = item => {
        item.querySelector(':scope > .cs-tree-branch')?.classList.add('show');
        const toggle = item.querySelector(':scope > .cs-tree-row .cs-tree-toggle');
        toggle?.classList.remove('invisible');
        toggle?.setAttribute('aria-expanded', 'true');
    };
    // Reveal a collapsed destination during drag without activating its toggle.
    // The expand chevron becomes visible only when a successful drop adds a child.
    const previewList = list => {
        const host = list?.closest('.cs-tree-item[data-id]');
        const branch = host?.querySelector(':scope > .cs-tree-branch');
        if (previewBranch?.branch === branch) return;
        if (previewBranch) {
            previewBranch.branch.classList.remove('show');
            previewBranch = null;
        }
        if (branch && !branch.classList.contains('show')) {
            branch.classList.add('show');
            previewBranch = {branch, host};
        }
    };
    const cleanup = () => {
        previewList(null);
        if (dragging) {
            dragging.item.style.display = dragging.display;
            dragging.item.removeAttribute('data-cs-dragged');
            dragging.ghost.remove();
            dragging.placeholder.remove();
            workspace.classList.remove('cs-tree-dragging');
            dragging = null;
        }
        pending = null;
        syncToggles();
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('blur', onCancel);
    };
    const revert = () => {
        if (dragging) {
            const {item, fromList, fromNext, display} = dragging;
            item.style.display = display;
            fromList.insertBefore(item, fromNext?.parentElement === fromList ? fromNext : null);
        }
        cleanup();
    };
    const moveGhost = (x, y) => {
        if (!dragging) return;
        // Keep the cursor attached to the same grip position as in the source.
        dragging.ghost.style.transform = `translate3d(${x - dragging.offsetX}px, ${y - dragging.offsetY}px, 0)`;
    };
    // A preview must be the whole branch, including visible descendants.
    // Remove cloned IDs to avoid duplicate collapse targets in the document.
    const branchCopy = (item, placeholder = false) => {
        const copy = item.cloneNode(true);
        if (placeholder) {
            copy.removeAttribute('data-id');
            copy.classList.add('cs-sort-placeholder');
            copy.setAttribute('aria-hidden', 'true');
        }
        for (const node of copy.querySelectorAll('[id]')) node.removeAttribute('id');
        for (const node of copy.querySelectorAll('[data-bs-target]')) node.removeAttribute('data-bs-target');
        for (const node of copy.querySelectorAll('[aria-controls]')) node.removeAttribute('aria-controls');
        return copy;
    };
    const place = (list, before) => {
        if (!dragging || !list || dragging.item.contains(list)) return false;
        if (dragging.item.hasAttribute('data-cs-root-only') && list !== topList) return false;
        const holder = dragging.placeholder;
        if (before === holder) before = holder.nextElementSibling;
        if (holder.parentElement === list && holder.nextElementSibling === before) return false;
        list.insertBefore(holder, before);
        previewList(list);
        return true;
    };
    // Vertical movement chooses a sibling position. Horizontal movement changes depth.
    // Unlike a middle-of-row drop, merely hovering a parent never creates children.
    const chooseVertical = (x, y) => {
        const {placeholder, item} = dragging;
        const viewport = root.getBoundingClientRect();
        if (y < viewport.top || y > viewport.bottom) return;
        const el = document.elementFromPoint(x, y);
        let row = el?.closest('.cs-tree-row');
        if (!row || !root.contains(row) || placeholder.contains(row) || item.contains(row) || row.closest('.cs-tree-item') === item) {
            let best = null, distance = 34;
            for (const candidate of root.querySelectorAll('.cs-tree-row')) {
                const r = candidate.getBoundingClientRect();
                if (!r.height || !r.width || r.bottom <= viewport.top || r.top >= viewport.bottom || placeholder.contains(candidate) || candidate.closest('.cs-tree-item') === item || item.contains(candidate)) continue;
                const dy = y < r.top ? r.top - y : y > r.bottom ? y - r.bottom : 0;
                const dx = x < r.left ? r.left - x : x > r.right ? x - r.right : 0;
                const d = Math.hypot(dx, dy);
                if (d < distance) { distance = d; best = candidate; }
            }
            row = best;
        }
        if (!row) return;
        const target = row.closest('.cs-tree-item[data-id]');
        if (!target || target === item || item.contains(target)) return;
        const rect = row.getBoundingClientRect();
        const after = y >= rect.top + rect.height / 2;
        place(target.parentElement, after ? target.nextElementSibling : target);
    };
    const indent = () => {
        const {placeholder, item} = dragging;
        let previous = placeholder.previousElementSibling;
        // The source remains hidden in its old list during drag; it is not a parent.
        while (previous === item) previous = previous.previousElementSibling;
        if (!previous || !previous.matches('.cs-tree-item[data-id]') || item.contains(previous)) return false;
        const children = childList(previous);
        if (!children) return false;
        return place(children, null);
    };
    const outdent = () => {
        const parent = dragging.placeholder.parentElement.closest('.cs-tree-item[data-id]');
        if (!parent || dragging.item.contains(parent)) return false;
        return place(parent.parentElement, parent.nextElementSibling);
    };
    const choose = (x, y) => {
        if (!dragging) return;
        if (Math.abs(y - dragging.lastVerticalY) >= 2) {
            chooseVertical(x, y);
            dragging.lastVerticalY = y;
        }
        // Nestable-like horizontal gesture: every 20px shifts one hierarchy level.
        // No toggle/arrow is changed until pointerup successfully commits the drop.
        const desired = Math.max(0, dragging.fromDepth + Math.trunc((x - dragging.startX) / INDENT_STEP));
        for (let n = 0; n < 10 && depth(dragging.placeholder.parentElement) < desired; n++) {
            if (!indent()) break;
        }
        for (let n = 0; n < 10 && depth(dragging.placeholder.parentElement) > desired; n++) {
            if (!outdent()) break;
        }
    };
    function begin(e) {
        const {item, x, y} = pending;
        const row = item.querySelector(':scope > .cs-tree-row');
        const rect = item.getBoundingClientRect();
        const fromList = item.parentElement, fromNext = item.nextElementSibling;
        const display = item.style.display;
        // Both previews preserve the entire visible subtree. This prevents
        // surrounding rows from collapsing when the real branch is hidden.
        const placeholder = branchCopy(item, true);
        const ghost = document.createElement('ul');
        ghost.className = 'cs-sort-ghost cs-sort-ghost--branch list-unstyled mb-0';
        ghost.setAttribute('aria-hidden', 'true');
        ghost.append(branchCopy(item));
        ghost.style.width = `${rect.width}px`;
        fromList.insertBefore(placeholder, item);
        item.style.display = 'none';
        item.setAttribute('data-cs-dragged', '');
        workspace.append(ghost);
        dragging = {item, fromList, fromNext, display, placeholder, ghost,
            offsetX: x - rect.left, offsetY: y - rect.top, startX: x,
            fromDepth: depth(fromList), lastVerticalY: y, previous: order(fromList).join(',')};
        workspace.classList.add('cs-tree-dragging');
        moveGhost(e.clientX, e.clientY);
    }
    function onMove(e) {
        if (!pending || e.pointerId !== pending.pointerId) return;
        if (!dragging) {
            if (Math.hypot(e.clientX - pending.x, e.clientY - pending.y) < 5) return;
            begin(e);
        }
        e.preventDefault();
        moveGhost(e.clientX, e.clientY);
        choose(e.clientX, e.clientY);
    }
    async function onUp(e) {
        if (!pending || e.pointerId !== pending.pointerId) return;
        if (!dragging) { cleanup(); return; }
        const {item, placeholder, fromList, fromNext, display, previous} = dragging;
        const x = e.clientX, y = e.clientY;
        const r = root.getBoundingClientRect();
        // Allow a short leftward gesture to outdent a first-level item to root.
        if (x < r.left - 32 || x > r.right || y < r.top || y > r.bottom) { revert(); return; }
        const newList = placeholder.parentElement;
        const newParent = newList.closest('.cs-tree-item[data-id]');
        previewList(null);
        item.style.display = display;
        newList.insertBefore(item, placeholder);
        if (newParent) expand(newParent);
        const from = parentId(fromList), to = parentId(newList);
        const move = {
            id: Number(item.dataset.id),
            from_parent_id: from,
            to_parent_id: to,
            from_order: order(fromList),
            to_order: order(newList)
        };
        if (fromList === newList && move.to_order.join(',') === previous) { cleanup(); return; }
        saving = true;
        workspace.classList.add('cs-sort-saving');
        cleanup();
        try {
            await saveOrder(root.dataset.action, {tree_move: JSON.stringify(move)});
            // Refresh the selected form and its public URL if its ancestry changed.
            if (from !== to && item.querySelector('.cs-tree-link[aria-current="page"]')) {
                window.location.reload();
            }
        } catch (error) {
            fromList.insertBefore(item, fromNext?.parentElement === fromList ? fromNext : null);
            syncToggles();
            window.alert(error.serverMessage || root.dataset.error || 'Could not save section order');
            console.error('CakeStart sortable tree:', error);
        } finally {
            saving = false;
            workspace.classList.remove('cs-sort-saving');
        }
    }
    function onCancel() { revert(); }

    root.addEventListener('pointerdown', e => {
        if (saving || e.button !== 0 || !e.isPrimary || root.querySelector('[aria-busy="true"]')) return;
        const handle = e.target.closest('[data-cs-sort-handle]');
        if (!handle || !root.contains(handle)) return;
        const item = handle.closest('.cs-tree-item[data-id]');
        if (!item || !root.contains(item)) return;
        e.preventDefault();
        pending = {item, x: e.clientX, y: e.clientY, pointerId: e.pointerId};
        window.addEventListener('pointermove', onMove, {passive: false});
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
        window.addEventListener('blur', onCancel);
    });
    // Block the browser's HTML5 drag ghost; nested sorting uses Pointer Events.
    root.addEventListener('dragstart', e => {
        if (e.target.closest('[data-cs-sort-handle]')) e.preventDefault();
    });
}

export function initSortable(container = document) {
    container.querySelectorAll('[data-cs-sortable]').forEach(list => {
        if (list.dataset.csSortableReady === '1') return;
        list.dataset.csSortableReady = '1';
        if (list.dataset.csSortable === 'tree') initTree(list);
        else initFlat(list);
    });
}
