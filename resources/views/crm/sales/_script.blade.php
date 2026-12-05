<script>
    (function () {
        const form = document.getElementById('crm-sale-form');
        if (!form) { return; }

        const teamMember = document.getElementById('crm-sale-team-member');
        const appointment = document.getElementById('crm-sale-appointment');
        const manualAppointment = document.getElementById('crm-sale-manual-appointment');
        const scheduledAppointment = document.getElementById('crm-sale-scheduled-appointment');
        const appointmentDate = document.getElementById('crm-sale-appointment-date');
        const appointmentSlot = document.getElementById('crm-sale-appointment-slot');
        const appointmentStatus = document.getElementById('crm-sale-appointment-status');
        const timezoneInput = document.getElementById('crm-sale-timezone');
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
        const initialAppointment = appointment.dataset.initialAppointment;
        timezoneInput.value = timezone;

        function toLocalInputValue(value) {
            if (!value) { return ''; }
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) { return ''; }
            const pad = (part) => String(part).padStart(2, '0');
            return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate())
                + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
        }

        function setSlotPlaceholder(message, isLoading) {
            appointmentSlot.replaceChildren(new Option(message, ''));
            appointmentSlot.disabled = true;
            appointmentSlot.setAttribute('aria-busy', String(Boolean(isLoading)));
            appointmentStatus.textContent = message;
            appointment.value = '';
        }

        function loadAppointmentSlots(preferredValue) {
            if (!teamMember.value || !appointmentDate.value) {
                setSlotPlaceholder(teamMember.value
                    ? '{{ __('crm_sales_fields.appointment_select_date') }}'
                    : '{{ __('crm_sales_fields.appointment_select_assignee') }}');
                return;
            }

            setSlotPlaceholder('{{ __('crm_sales_fields.appointment_loading') }}', true);
            const requestedMemberId = teamMember.value;
            const requestedDate = appointmentDate.value;
            const url = teamMember.dataset.slotsUrl.replace('TEAM_MEMBER_ID', encodeURIComponent(requestedMemberId));

            $.ajax({
                url: url,
                type: 'GET',
                data: { date: appointmentDate.value, timezone: timezone },
                headers: { 'Accept': 'application/json' },
                success: function (response) {
                    if (teamMember.value !== requestedMemberId || appointmentDate.value !== requestedDate) { return; }

                    const slots = (response.data || {}).slots || [];
                    appointmentSlot.replaceChildren(new Option(
                        slots.length ? '{{ __('crm_sales_fields.appointment_time') }}' : '{{ __('crm_sales_fields.appointment_no_slots') }}',
                        ''
                    ));
                    slots.forEach(function (slot) {
                        appointmentSlot.add(new Option(slot.label, slot.value));
                    });

                    const selectedSlot = slots.find(function (slot) {
                        return preferredValue && new Date(slot.value).getTime() === new Date(preferredValue).getTime();
                    });
                    if (!selectedSlot && preferredValue) {
                        appointmentSlot.add(new Option('{{ __('crm_sales_fields.appointment_current_not_available') }}', preferredValue));
                    }
                    appointmentSlot.add(new Option('{{ __('crm_sales_fields.appointment_none') }}', '__none__'));
                    appointmentSlot.value = selectedSlot ? selectedSlot.value : '';
                    if (!selectedSlot && preferredValue) {
                        appointmentSlot.value = preferredValue;
                    }
                    appointment.value = selectedSlot ? selectedSlot.value : (preferredValue || '');
                    appointmentSlot.disabled = slots.length === 0 && !preferredValue;
                    appointmentSlot.setAttribute('aria-busy', 'false');
                    appointmentStatus.textContent = slots.length
                        ? '{{ __('crm_sales_fields.appointment_loaded') }}'
                        : '{{ __('crm_sales_fields.appointment_no_slots') }}';
                },
                error: function () {
                    if (teamMember.value !== requestedMemberId || appointmentDate.value !== requestedDate) { return; }

                    setSlotPlaceholder('{{ __('whatsapp_request_failed') }}');
                }
            });
        }

        function syncAppointmentMode() {
            const hasAssignee = Boolean(teamMember.value);
            manualAppointment.classList.toggle('d-none', hasAssignee);
            manualAppointment.disabled = hasAssignee;
            scheduledAppointment.classList.toggle('d-none', !hasAssignee);
            appointmentDate.disabled = !hasAssignee;
            appointmentSlot.disabled = !hasAssignee;

            if (hasAssignee) {
                if (!appointment.value && manualAppointment.value) {
                    const manualDate = new Date(manualAppointment.value);
                    if (!Number.isNaN(manualDate.getTime())) {
                        appointment.value = manualDate.toISOString();
                    }
                }
                if (!appointmentDate.value && appointment.value) {
                    appointmentDate.value = toLocalInputValue(appointment.value).slice(0, 10);
                }
                loadAppointmentSlots(appointment.value);
                return;
            }

            if (appointment.value) {
                manualAppointment.value = toLocalInputValue(appointment.value);
            }
            setSlotPlaceholder('{{ __('crm_sales_fields.appointment_select_assignee') }}');
        }

        if (initialAppointment) {
            appointment.value = initialAppointment;
            manualAppointment.value = toLocalInputValue(initialAppointment);
            appointmentDate.value = toLocalInputValue(initialAppointment).slice(0, 10);
        }

        teamMember.addEventListener('change', syncAppointmentMode);
        appointmentDate.addEventListener('change', function () {
            loadAppointmentSlots('');
        });
        appointmentSlot.addEventListener('change', function () {
            appointment.value = appointmentSlot.value === '__none__' ? '' : appointmentSlot.value;
        });
        syncAppointmentMode();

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
                feedback.classList.remove('d-block');
            });

            timezoneInput.value = timezone;
            if (teamMember.value) {
                appointment.value = appointmentSlot.value === '__none__' ? '' : appointmentSlot.value;
            } else {
                appointment.value = manualAppointment.value ? new Date(manualAppointment.value).toISOString() : '';
            }

            const formData = new FormData(form);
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
                        let field = form.elements.namedItem(key);
                        if (key === 'appointment_at') {
                            field = teamMember.value ? (appointmentSlot.disabled ? appointmentDate : appointmentSlot) : manualAppointment;
                        }
                        const feedback = document.getElementById('crm-sale-' + key.replaceAll('_', '-') + '-error');
                        if (field) {
                            field.setAttribute('aria-invalid', 'true');
                            field.classList.add('is-invalid');
                            firstInvalid = firstInvalid || field;
                        }
                        if (feedback) {
                            feedback.textContent = message;
                            feedback.classList.add('d-block');
                        }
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
