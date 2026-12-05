<script>
    (function () {
        const form = document.getElementById('crm-sale-form');
        if (!form) return;

        const appointment = form.elements.appointment_at;
        if (appointment.dataset.initialAppointment) {
            const date = new Date(appointment.dataset.initialAppointment);
            const pad = (value) => String(value).padStart(2, '0');
            appointment.value = date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate())
                + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const errorBox = document.getElementById('crm-sale-error');

            errorBox.classList.add('d-none');
            errorBox.textContent = '';
            form.querySelectorAll('[aria-invalid]').forEach(function (field) {
                field.removeAttribute('aria-invalid');
                field.classList.remove('is-invalid');
            });
            form.querySelectorAll('.invalid-feedback').forEach(function (feedback) {
                feedback.textContent = '';
            });
            const formData = new FormData(form);
            formData.set('appointment_at', appointment.value ? new Date(appointment.value).toISOString() : '');

            $.ajax({
                url: form.dataset.action,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'Accept': 'application/json' },
                success: function (response) {
                    if (window.successToster) successToster('{{ __('auth.done successfully') }}');
                    window.location.href = (response.data || {}).url || '{{ route('crm.crm_sales.index') }}';
                },
                error: function (xhr) {
                    const data = xhr.responseJSON || {};
                    const errors = data.errors || data.data || {};
                    let firstInvalid = null;
                    const messages = Object.keys(errors).map(function (key) {
                        const value = errors[key];
                        const message = Array.isArray(value) ? value[0] : value;
                        const field = form.elements.namedItem(key);
                        const feedback = document.getElementById('crm-sale-' + key.replaceAll('_', '-') + '-error');
                        if (field) {
                            field.setAttribute('aria-invalid', 'true');
                            field.classList.add('is-invalid');
                            firstInvalid = firstInvalid || field;
                        }
                        if (feedback) feedback.textContent = message;
                        return message;
                    });

                    errorBox.textContent = messages.length ? messages.join(' ') : '{{ __('whatsapp_request_failed') }}';
                    errorBox.classList.remove('d-none');
                    if (firstInvalid) firstInvalid.focus();
                }
            });
        });
    })();
</script>
