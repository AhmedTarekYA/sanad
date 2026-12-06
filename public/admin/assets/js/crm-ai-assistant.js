(() => {
    'use strict';

    const root = document.getElementById('crm-ai-assistant');
    if (!root) return;

    const messages = JSON.parse(root.dataset.messages);
    const form = document.getElementById('ai-knowledge-form');
    const description = document.getElementById('ai-description');
    const input = document.getElementById('ai-documents');
    const errorBox = document.getElementById('ai-client-error');
    const companion = root.querySelector('.ai-companion');
    const speech = document.getElementById('ai-encouragement');
    const status = document.getElementById('ai-save-status');
    const maxFiles = Number(root.dataset.maxFiles);
    const maxSize = Number(root.dataset.maxSize);
    const maxRequestSize = Number(root.dataset.maxRequestSize);
    const formatter = new Intl.NumberFormat(document.documentElement.lang || 'ar');
    const savedDocuments = Array.from(root.querySelectorAll('#ai-saved-files .ai-document'));
    let dirty = root.dataset.hasErrors === '1';
    let saving = false;
    let lastLevel = -1;
    let messageTimer;
    let animationTimer;

    const validFile = (file) => /\.(pdf|docx?|xlsx?)$/i.test(file.name) && file.size > 0 && file.size <= maxSize * 1024 * 1024;
    const selectedFiles = () => Array.from(input.files || []);
    const retainedFiles = () => savedDocuments.filter((row) => !row.querySelector('input').checked).length;

    function markDirty() {
        dirty = true;
        status.textContent = messages.dirty;
    }

    function celebrate() {
        companion.classList.remove('ai-celebrate');
        window.requestAnimationFrame(() => companion.classList.add('ai-celebrate'));
        clearTimeout(animationTimer);
        animationTimer = setTimeout(() => companion.classList.remove('ai-celebrate'), 650);
    }

    function updateKnowledge(fileAdded = false) {
        const words = (description.value.match(/[\p{L}\p{N}][\p{L}\p{M}\p{N}]*/gu) || []).length;
        const fileCount = retainedFiles() + selectedFiles().filter(validFile).length;
        const strength = Math.min(100, Math.floor(words / 10) + Math.min(fileCount, 5) * 4);
        const level = strength >= 100 ? 4 : strength >= 60 ? 3 : strength >= 30 ? 2 : strength > 0 || words > 0 ? 1 : 0;
        document.getElementById('ai-word-count').textContent = formatter.format(words);
        document.getElementById('ai-character-count').textContent = formatter.format(description.value.length);
        document.getElementById('ai-strength-percent').textContent = formatter.format(strength) + '%';
        document.getElementById('ai-strength').value = strength;
        document.getElementById('ai-strength-label').textContent = messages.levels[level];
        document.getElementById('ai-total-files').textContent = formatter.format(fileCount) + ' ' + messages.file_count;
        companion.dataset.level = String(level);
        root.querySelectorAll('[data-milestone]').forEach((item) => {
            item.classList.toggle('is-complete', words >= Number(item.dataset.milestone));
        });

        if (level !== lastLevel || fileAdded) {
            clearTimeout(messageTimer);
            messageTimer = setTimeout(() => {
                speech.textContent = fileAdded ? messages.file_message : messages.messages[level];
            }, lastLevel < 0 ? 0 : 550);
            if (lastLevel >= 0 && (level > lastLevel || fileAdded)) celebrate();
            lastLevel = level;
        }
    }

    function selectionError() {
        if (selectedFiles().some((file) => !validFile(file))) {
            return messages.invalid_file.replace(':size', String(maxSize));
        }
        if (retainedFiles() + selectedFiles().length > maxFiles) {
            return messages.too_many_files.replace(':count', String(maxFiles));
        }
        const requestSize = selectedFiles().reduce((total, file) => total + file.size, 0) + new Blob([description.value]).size + 65536;
        if (maxRequestSize > 0 && requestSize > maxRequestSize) {
            return messages.request_too_large.replace(':size', String(maxRequestSize / 1024 / 1024));
        }
        return '';
    }

    function showFileError(message) {
        errorBox.textContent = message;
        errorBox.hidden = !message;
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        document.getElementById('ai-files-error').textContent = message;
    }

    function renderSelection() {
        const list = document.getElementById('ai-selected-files');
        list.replaceChildren();
        selectedFiles().forEach((file) => {
            const item = document.createElement('li');
            item.className = 'ai-document ai-file-name';
            item.textContent = file.name + ' · ' + formatter.format(Math.ceil(file.size / 1024)) + ' KB';
            list.append(item);
        });
        document.getElementById('ai-pending-files').hidden = selectedFiles().length === 0;
        showFileError(selectionError());
    }

    function bindWorkingHours() {
        const section = document.getElementById('ai-working-hours');
        const modes = root.querySelectorAll('input[name="mode"]');
        const rows = Array.from(root.querySelectorAll('[data-hours-day]'));
        const apply = document.getElementById('ai-apply-hours');
        if (!section || !apply) return;

        function refreshHours() {
            section.hidden = root.querySelector('input[name="mode"]:checked')?.value !== 'night_shift';
            rows.forEach((row) => {
                const enabled = row.querySelector('[data-day-enabled]').checked;
                row.querySelector('.ai-day-times').hidden = !enabled;
                row.querySelector('[data-day-off]').hidden = enabled;
                row.querySelector('[data-work-day]').hidden = !enabled;
            });
            apply.disabled = !rows.some((row) => row.querySelector('[data-day-enabled]').checked);
        }

        modes.forEach((mode) => mode.addEventListener('change', refreshHours));
        rows.forEach((row) => row.querySelector('[data-day-enabled]').addEventListener('change', refreshHours));
        const firstWorkingDay = rows.find((row) => row.querySelector('[data-day-enabled]').checked);
        if (firstWorkingDay) {
            const times = firstWorkingDay.querySelectorAll('input[type="time"]');
            document.getElementById('ai-shared-from').value = times[0].value;
            document.getElementById('ai-shared-to').value = times[1].value;
        }
        apply.addEventListener('click', () => {
            const from = document.getElementById('ai-shared-from');
            const to = document.getElementById('ai-shared-to');
            if (!from.value || !to.value) {
                const empty = !from.value ? from : to;
                empty.required = true;
                empty.reportValidity();
                return;
            }
            rows.filter((row) => row.querySelector('[data-day-enabled]').checked).forEach((row) => {
                const times = row.querySelectorAll('input[type="time"]');
                times[0].value = from.value;
                times[1].value = to.value;
            });
            const feedback = document.getElementById('ai-hours-feedback');
            feedback.textContent = feedback.dataset.applied;
            markDirty();
        });
        refreshHours();
    }

    bindWorkingHours();

    root.querySelectorAll('input[name="mode"], #ai-timezone, input[name^="business_hours["]').forEach((field) => {
        field.addEventListener('change', markDirty);
    });

    description.addEventListener('input', () => {
        markDirty();
        updateKnowledge();
    });
    input.addEventListener('change', () => {
        markDirty();
        renderSelection();
        updateKnowledge(selectedFiles().some(validFile));
    });
    root.querySelectorAll('input[name="remove_documents[]"]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            markDirty();
            showFileError(selectionError());
            updateKnowledge();
        });
    });
    document.getElementById('ai-clear-files').addEventListener('click', () => {
        input.value = '';
        markDirty();
        renderSelection();
        updateKnowledge();
        input.focus();
    });
    root.querySelectorAll('[data-prompt]').forEach((button) => {
        button.addEventListener('click', () => {
            const addition = (description.value ? '\n\n' : '') + button.dataset.prompt + '\n';
            if (description.value.length + addition.length > description.maxLength) {
                description.focus();
                return;
            }
            description.value += addition;
            description.focus();
            description.setSelectionRange(description.value.length, description.value.length);
            description.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    form.addEventListener('submit', (event) => {
        const error = selectionError();
        if (error || saving) {
            event.preventDefault();
            if (error) {
                showFileError(error);
                input.focus();
            }
            return;
        }
        saving = true;
        form.setAttribute('aria-busy', 'true');
        root.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = true; });
        status.textContent = messages.saving;
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirty && !saving) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    window.addEventListener('pageshow', () => {
        saving = false;
        form.removeAttribute('aria-busy');
        root.querySelectorAll('button[type="submit"]').forEach((button) => { button.disabled = false; });
    });
    if (dirty) status.textContent = messages.dirty;
    updateKnowledge();
})();
