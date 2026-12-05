function createOption(value, selected = false) {
    const option = new Option(value, value);
    option.selected = selected;
    return option;
}

function createParamField(parameter) {
    const wrapper = document.createElement('div');
    wrapper.className = 'mb-3';

    const name = parameter.name;
    const id = `params-${name.replaceAll('_', '-')}`;

    if (parameter.type === 'bool') {
        const check = document.createElement('div');
        check.className = 'form-check';

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = `params[${name}]`;
        hidden.value = '0';

        const input = document.createElement('input');
        input.type = 'checkbox';
        input.name = `params[${name}]`;
        input.value = '1';
        input.id = id;
        input.className = 'form-check-input';
        input.checked = Boolean(parameter.default);

        const label = document.createElement('label');
        label.className = 'form-check-label';
        label.htmlFor = id;
        label.textContent = name.replaceAll('_', ' ');

        check.append(hidden, input, label);
        wrapper.append(check);

        return wrapper;
    }

    const label = document.createElement('label');
    label.className = 'form-label';
    label.htmlFor = id;
    label.textContent = name.replaceAll('_', ' ');

    const input = document.createElement('input');
    input.id = id;
    input.name = `params[${name}]`;
    input.className = 'form-control';
    input.required = parameter.required;
    input.value = parameter.default ?? '';

    if (parameter.type === 'int') {
        input.type = 'number';
    } else if (parameter.type === 'float') {
        input.type = 'number';
        input.step = 'any';
    } else {
        input.type = 'text';
    }

    wrapper.append(label, input);

    return wrapper;
}

async function loadMeta(form, preserveAction = false) {
    const cell = form.querySelector('[data-cs-cell-name]');
    const action = form.querySelector('[data-cs-cell-action]');
    const template = form.querySelector('[data-cs-cell-template]');
    const params = form.querySelector('[data-cs-cell-params]');

    if (!cell?.value || !action || !template || !params) return;

    const oldAction = action.value;

    const url = new URL(form.dataset.csCellMetaUrl, window.location.origin);
    url.searchParams.set('cell', cell.value);

    if (preserveAction && oldAction) {
        url.searchParams.set('action', oldAction);
    }

    const response = await fetch(url, {
        headers: {
            'X-CakeStart-Modal': '1',
        },
    });

    if (!response.ok) return;

    const data = await response.json();

    action.replaceChildren();

    data.actions.forEach(name => {
        action.add(createOption(name, name === data.action));
    });

    template.replaceChildren();
    const selectedTemplate = data.templates.includes(data.defaultTemplate) ? data.defaultTemplate : data.templates[0];

    data.templates.forEach(name => {
        template.add(createOption(
            name,
            name === selectedTemplate
        ));
    });

    params.replaceChildren();

    if (!data.params.length) {
        const empty = document.createElement('div');
        empty.className = 'text-muted mb-3';
        empty.textContent = 'This action has no parameters';
        params.append(empty);
        return;
    }

    data.params.forEach(parameter => {
        params.append(createParamField(parameter));
    });
}

document.addEventListener('change', event => {
    const form = event.target.closest('[data-cs-cell-form]');
    if (!form) return;

    if (event.target.matches('[data-cs-cell-name]')) {
        loadMeta(form, false);
        return;
    }

    if (event.target.matches('[data-cs-cell-action]')) {
        loadMeta(form, true);
    }
});
