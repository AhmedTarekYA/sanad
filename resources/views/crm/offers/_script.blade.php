<script src="{{ asset('admin/assets/js/bundle/flatpickr.bundle.js') }}"></script>
<script>
    (function () {
        const form = document.getElementById('crm-offer-form');
        if (!form) return;

        if (typeof window.flatpickr === 'function') {
            flatpickr(form.elements.ends_at, { dateFormat: 'Y-m-d', allowInput: true, disableMobile: true });
        }

        const offerCheckbox = form.elements.is_offer;
        const endDate = form.elements.ends_at;
        const price = form.elements.price;
        const currency = form.elements.currency;
        const discountType = form.elements.discount_type;
        const discountValue = form.elements.discount_value;
        const endDateField = document.getElementById('offer-ends-at-field');

        function currencySymbol() {
            if (!currency || currency.selectedIndex < 0) return '';
            return currency.options[currency.selectedIndex].getAttribute('data-symbol') || '';
        }

        function updatePricePreview() {
            const base = Number(price.value);
            const value = Number(discountValue.value);
            const limit = discountType.value === 'percentage' ? 100 : base;
            discountValue.max = String(limit);
            const valid = price.value !== '' && discountValue.value !== '' && base >= 0 && value > 0 && value <= limit;
            const amount = discountType.value === 'percentage' ? Math.round(Math.round(base * 100) * Math.round(value * 100) / 10000) : Math.round(value * 100);
            const symbol = currencySymbol();
            document.getElementById('offer-final-price').textContent = valid ? ((Math.round(base * 100) - amount) / 100).toFixed(2) + (symbol ? ' ' + symbol : '') : '—';
        }

        function updateEndDateVisibility() {
            const isOffer = offerCheckbox.checked;
            endDateField.hidden = !isOffer;
            endDate.disabled = !isOffer;
            endDate.required = isOffer;
            ['offer-discount-type-field', 'offer-discount-value-field', 'offer-price-preview'].forEach(function (id) { document.getElementById(id).hidden = !isOffer; });
            [discountType, discountValue].forEach(function (field) {
                field.disabled = !isOffer;
                field.required = isOffer;
            });
            updatePricePreview();
            if (!isOffer) {
                if (endDate._flatpickr) endDate._flatpickr.close();
                endDate.removeAttribute('aria-invalid');
                endDate.classList.remove('is-invalid');
                const feedback = document.getElementById('offer-ends-at-error');
                feedback.textContent = '';
                feedback.classList.remove('d-block');
            }
        }

        [price, discountValue].forEach(function (field) { field.addEventListener('input', updatePricePreview); });
        discountType.addEventListener('change', updatePricePreview);
        if (currency) currency.addEventListener('change', updatePricePreview);
        offerCheckbox.addEventListener('change', updateEndDateVisibility);
        updateEndDateVisibility();

        if (typeof $.fn.dropify === 'function' && !$('#offer-image').data('dropify')) {
            $('#offer-image').dropify({
                messages: {
                    default: @json(__('crm_offers.image_placeholder')),
                    replace: @json(__('crm_offers.image_replace')),
                    remove: @json(__('remove')),
                    error: @json(__('crm_offers.failed'))
                }
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const errorBox = document.getElementById('crm-offer-error');
            const submit = form.querySelector('button[type="submit"]');
            errorBox.classList.add('d-none');
            errorBox.textContent = '';
            form.querySelectorAll('[aria-invalid]').forEach(function (field) {
                field.removeAttribute('aria-invalid');
                field.classList.remove('is-invalid');
            });
            form.querySelectorAll('.invalid-feedback').forEach(function (element) {
                element.textContent = '';
                element.classList.remove('d-block');
            });
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');

            const formData = new FormData(form);
            formData.set('is_offer', form.elements.is_offer.checked ? '1' : '0');

            $.ajax({
                url: form.action,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { Accept: 'application/json' },
                success: function (response) {
                    window.location.assign(response.data.url);
                },
                error: function (xhr) {
                    const response = xhr.responseJSON || {};
                    const errors = response.errors || response.data || {};
                    const messages = [];
                    let firstInvalid = null;
                    Object.keys(errors).forEach(function (name) {
                        const message = Array.isArray(errors[name]) ? errors[name][0] : String(errors[name]);
                        messages.push(message);
                        const field = form.elements.namedItem(name);
                        const feedback = document.getElementById('offer-' + name.replaceAll('_', '-') + '-error');
                        if (field) {
                            field.setAttribute('aria-invalid', 'true');
                            field.classList.add('is-invalid');
                            firstInvalid = firstInvalid || field;
                        }
                        if (feedback) {
                            feedback.textContent = message;
                            feedback.classList.add('d-block');
                        }
                    });
                    errorBox.textContent = messages.length ? messages.join(' ') : (response.message || @json(__('crm_offers.failed')));
                    errorBox.classList.remove('d-none');
                    if (firstInvalid) firstInvalid.focus();
                },
                complete: function () {
                    submit.disabled = false;
                    form.removeAttribute('aria-busy');
                }
            });
        });
    })();
</script>
