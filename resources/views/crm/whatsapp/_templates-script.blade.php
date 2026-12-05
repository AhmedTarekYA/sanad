<script>
(function () {
    const root = document.getElementById('whatsapp-template-manager');
    if (!root) return;
    const text = JSON.parse(root.dataset.messages || '{}');
    const account = document.getElementById('template-manager-account');
    const form = document.getElementById('wb-template-create-form');
    const editor = document.getElementById('template-manager-editor');
    const toggle = document.getElementById('template-manager-create');
    const result = document.getElementById('wb-template-create-result');
    const status = document.getElementById('template-manager-result');
    const body = document.getElementById('wb-template-create-body');
    const language = document.getElementById('wb-template-create-language');
    const samples = document.getElementById('wb-template-create-examples');
    const list = document.getElementById('template-manager-list');
    let loadingVersion = 0;
    let creating = false;

    function errorMessage(xhr) {
        const response = xhr.responseJSON || {};
        const errors = response.errors || response.data || {};
        const messages = [];
        Object.values(errors).forEach(function (value) {
            if (Array.isArray(value)) messages.push.apply(messages, value);
        });
        return messages.join(' · ') || response.message || text.template_api_error;
    }

    function renderSamples() {
        const previous = {};
        samples.querySelectorAll('input').forEach(function (input) { previous[input.dataset.key] = input.value; });
        samples.innerHTML = '';
        const keys = Array.from(new Set(Array.from(body.value.matchAll(/\{\{([1-9][0-9]*)\}\}/g), function (match) { return Number(match[1]); }))).sort(function (a, b) { return a - b; });
        keys.forEach(function (key) {
            const label = document.createElement('label');
            label.htmlFor = 'template-manager-example-' + key;
            label.className = 'form-label';
            label.textContent = text.create_example + ' ' + key;
            const input = document.createElement('input');
            input.id = label.htmlFor;
            input.dataset.key = String(key);
            input.className = 'form-control mb-2';
            input.required = true;
            input.maxLength = 1024;
            input.value = previous[key] || '';
            input.placeholder = language.value === 'en_US' ? text.example_placeholder_en : text.example_placeholder_ar;
            input.setAttribute('aria-describedby', 'wb-template-create-result');
            samples.append(label, input);
        });
    }

    function loadCatalog() {
        if (!account.value) return;
        const requestedAccount = account.value;
        const version = ++loadingVersion;
        list.innerHTML = '';
        status.textContent = text.loading;
        list.setAttribute('aria-busy', 'true');
        $.get(root.dataset.catalogUrl, { account_id: requestedAccount })
            .done(function (response) {
                if (version !== loadingVersion || account.value !== requestedAccount) return;
                const items = response && response.data && Array.isArray(response.data.statuses) ? response.data.statuses : [];
                status.textContent = items.length ? '' : text.manage_empty;
                items.forEach(function (item) {
                    const row = document.createElement('tr');
                    const category = item.category === 'MARKETING' ? text.marketing : (item.category === 'UTILITY' ? text.utility : item.category);
                    const languageLabel = item.language === 'ar' ? text.language_ar : (String(item.language).startsWith('en') ? text.language_en : item.language);
                    [item.name, languageLabel, category, text['status_' + item.status] || item.status, item.text].forEach(function (value) {
                        const cell = document.createElement('td');
                        cell.textContent = value || '—';
                        cell.style.whiteSpace = 'pre-wrap';
                        row.append(cell);
                    });
                    list.append(row);
                });
            }).fail(function (xhr) {
                if (version === loadingVersion && account.value === requestedAccount) status.textContent = errorMessage(xhr);
            }).always(function () {
                if (version === loadingVersion) list.removeAttribute('aria-busy');
            });
    }

    function updateLanguagePlaceholders() {
        body.placeholder = language.value === 'en_US' ? text.body_placeholder_en : text.body_placeholder_ar;
        samples.querySelectorAll('input').forEach(function (input) {
            input.placeholder = language.value === 'en_US' ? text.example_placeholder_en : text.example_placeholder_ar;
        });
    }

    language.addEventListener('change', updateLanguagePlaceholders);
    toggle.addEventListener('click', function () {
        editor.hidden = !editor.hidden;
        toggle.setAttribute('aria-expanded', String(!editor.hidden));
        if (!editor.hidden) document.getElementById('wb-template-create-name').focus();
    });
    document.getElementById('template-manager-refresh').addEventListener('click', loadCatalog);
    body.addEventListener('input', renderSamples);
    account.addEventListener('change', function () {
        if (!creating) {
            form.reset();
            updateLanguagePlaceholders();
            renderSamples();
            result.textContent = '';
        }
        loadCatalog();
    });
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (creating || !account.value) return;
        const requestedAccount = account.value;
        const payload = {
            account_id: requestedAccount,
            _token: form.querySelector('input[name="_token"]').value,
            name: document.getElementById('wb-template-create-name').value,
            language: document.getElementById('wb-template-create-language').value,
            category: document.getElementById('wb-template-create-category').value,
            body: body.value,
            examples: Array.from(samples.querySelectorAll('input'), function (input) { return input.value; })
        };
        creating = true;
        account.disabled = true;
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('input,select,textarea,button').forEach(function (field) { field.disabled = true; field.removeAttribute('aria-invalid'); });
        result.textContent = text.loading;
        $.post(root.dataset.createUrl, payload)
            .done(function (response) {
                if (account.value !== requestedAccount) return;
                const state = response && response.data ? response.data.status : 'PENDING';
                result.textContent = text.create_success + ' ' + (text['status_' + state] || state);
                form.reset();
                updateLanguagePlaceholders();
                renderSamples();
                loadCatalog();
            }).fail(function (xhr) {
                if (account.value !== requestedAccount) return;
                result.textContent = errorMessage(xhr);
                const response = xhr.responseJSON || {};
                const errors = response.errors || response.data || {};
                Object.keys(errors).forEach(function (key) {
                    const field = document.getElementById('wb-template-create-' + key);
                    if (field) field.setAttribute('aria-invalid', 'true');
                });
            }).always(function () {
                creating = false;
                account.disabled = false;
                form.removeAttribute('aria-busy');
                form.querySelectorAll('input,select,textarea,button').forEach(function (field) { field.disabled = false; });
            });
    });
    loadCatalog();
})();
</script>
