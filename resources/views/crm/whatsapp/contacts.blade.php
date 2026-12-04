@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/dataTables.min.css') }}">
    <style>
        .wa-history-item {
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            padding: 8px 0;
        }
    </style>
@endsection

@section('content')
    <div id="whatsapp-contacts-root"
         data-index-url="{{ route('crm.whatsapp_contacts') }}"
         data-store-url="{{ route('crm.whatsapp_contacts.store') }}"
         data-import-url="{{ route('crm.whatsapp_contacts.import') }}"
         data-show-url-template="{{ route('crm.whatsapp_contacts.show', ['id' => '__ID__']) }}"
         data-update-url-template="{{ route('crm.whatsapp_contacts.update', ['id' => '__ID__']) }}"
         data-delete-url-template="{{ route('crm.whatsapp_contacts.destroy', ['id' => '__ID__']) }}"
         data-t-request-failed="{{ __('whatsapp_request_failed') }}"
         data-t-loading="{{ __('whatsapp_loading') }}"
         data-t-no-contacts="{{ __('whatsapp_no_contacts') }}"
         data-t-confirm-delete="{{ __('whatsapp_delete_contact_confirm') }}"
         data-t-import-done="{{ __('whatsapp_import_done') }}"
         data-t-created="{{ __('whatsapp_created') }}"
         data-t-updated="{{ __('whatsapp_updated') }}"
         data-t-failed="{{ __('failed') }}"
         data-t-no-history="{{ __('whatsapp_no_conversations_yet') }}"
         data-t-no-custom-fields="{{ __('whatsapp_no_custom_fields') }}">

        <div class="row g-3">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="mb-1">{{ __('whatsapp_contacts') }}</h5>
                    <small class="text-muted">{{ __('whatsapp_contacts_count') }}: <span id="wa-contacts-total">0</span></small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary" id="wa-add-contact">
                        <i class="fa fa-plus"></i> {{ __('whatsapp_add_contact') }}
                    </button>
                    <button type="button" class="btn btn-outline-secondary" id="wa-import-open">
                        <i class="fa fa-file-excel"></i> {{ __('whatsapp_import_contacts') }}
                    </button>
                    <a class="btn btn-outline-success" href="{{ route('crm.whatsapp_contacts.export') }}">
                        <i class="fa fa-file-export"></i> {{ __('whatsapp_export_contacts') }}
                    </a>
                </div>
            </div>

            <div class="col-12">
                <div class="card mb-3">
                    <div class="card-body py-2">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label class="form-label mb-1 small fw-semibold">{{ __('search') }}</label>
                                <input type="text" id="wa-filter-search" class="form-control form-control-sm"
                                       placeholder="{{ __('search') }}">
                            </div>
                            <div class="col-12 col-md-7 d-flex gap-2">
                                <button type="button" class="btn btn-primary btn-sm flex-grow-1" id="wa-filter-apply">
                                    <i class="fa fa-filter"></i> {{ __('auth.filter') }}
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="wa-filter-reset" title="{{ __('whatsapp_all') }}">
                                    <i class="fa fa-refresh"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card mb-3">
                    <div class="card-body table-border-style">
                        <div class="table-responsive">
                            <table id="dataTableObject" class="table display dataTable table-hover" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>{{ __('name') }}</th>
                                    <th>{{ __('whatsapp_number') }}</th>
                                    <th>{{ __('email') }}</th>
                                    <th>{{ __('whatsapp_source') }}</th>
                                                                        <th style="width:210px;">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody id="wa-contacts-body">
                                <tr>
                                    <td colspan="5" class="text-center text-muted">{{ __('whatsapp_loading') }}</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <small class="text-muted" id="wa-page-info"></small>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wa-prev-page" disabled>
                                <i class="fa fa-angle-left"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wa-next-page" disabled>
                                <i class="fa fa-angle-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="wa-contact-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="wa-contact-modal-title">{{ __('whatsapp_add_contact') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="wa-contact-id" value="">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('whatsapp_number') }}</label>
                                <input type="text" id="wa-contact-wa-id" class="form-control" dir="ltr" maxlength="30" placeholder="{{ __('whatsapp_number_placeholder') }}">
                                <div class="form-text">{{ __('whatsapp_number_input_hint') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('name') }}</label>
                                <input type="text" id="wa-contact-name" class="form-control" maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('email') }}</label>
                                <input type="email" id="wa-contact-email" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('whatsapp_source') }}</label>
                                <input type="text" id="wa-contact-source" class="form-control" maxlength="60">
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('notes') }}</label>
                                <textarea id="wa-contact-note" class="form-control" rows="3" maxlength="5000"></textarea>
                            </div>
                        </div>
                        <div class="text-danger small mt-2 d-none" id="wa-contact-error"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('close') }}</button>
                        <button type="button" class="btn btn-primary" id="wa-contact-save">{{ __('save') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="wa-details-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('whatsapp_contact_details') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                    </div>
                    <div class="modal-body" id="wa-details-body">
                        <div class="text-muted">{{ __('whatsapp_loading') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="wa-import-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('whatsapp_import_contacts') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border small py-2 px-3">
                            <p class="mb-2">{{ __('whatsapp_import_template_help') }}</p>
                            <ul class="mb-0 ps-3">
                                <li><code>wa_id</code> — {{ __('whatsapp_import_wa_id_help') }}</li>
                                <li><code>name</code> — {{ __('whatsapp_import_name_help') }}</li>
                                <li><code>email</code>, <code>source</code>, <code>note</code> — {{ __('whatsapp_import_optional_fields_help') }}</li>
                            </ul>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="wa-import-file">{{ __('whatsapp_import') }}</label>
                            <input type="file" class="form-control" id="wa-import-file" accept=".csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel">
                        </div>
                        <div class="small text-muted d-none" id="wa-import-result"></div>
                    </div>
                    <div class="modal-footer">
                        <a class="btn btn-outline-primary me-auto" href="{{ route('crm.whatsapp_contacts.template') }}">
                            <i class="fa fa-download"></i> {{ __('whatsapp_download_add_template') }}
                        </a>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('close') }}</button>
                        <button type="button" class="btn btn-primary" id="wa-import-save">{{ __('whatsapp_import') }}</button>
                    </div>
                </div>
            </div>
        </div>

    </div>
    @include('crm.partials.help-modal', [
        'title' => __('crm_help_contacts_title'),
        'description' => __('crm_help_contacts_desc'),
    ])
@endsection

@section('js')
    <script src="{{ asset('admin/assets/js/bundle/dataTables.bundle.js') }}"></script>
    <script>
        (function () {
            const root = document.getElementById('whatsapp-contacts-root');
            if (!root) {
                return;
            }

            const urls = {
                index: root.dataset.indexUrl,
                store: root.dataset.storeUrl,
                import: root.dataset.importUrl,
                showTpl: root.dataset.showUrlTemplate,
                updateTpl: root.dataset.updateUrlTemplate,
                deleteTpl: root.dataset.deleteUrlTemplate,
            };

            const t = {
                requestFailed: root.dataset.tRequestFailed || '',
                loading: root.dataset.tLoading || '',
                noContacts: root.dataset.tNoContacts || '',
                confirmDelete: root.dataset.tConfirmDelete || '',
                importDone: root.dataset.tImportDone || '',
                created: root.dataset.tCreated || '',
                updated: root.dataset.tUpdated || '',
                failed: root.dataset.tFailed || '',
                noHistory: root.dataset.tNoHistory || '',
                noCustomFields: root.dataset.tNoCustomFields || ''
            };

            const state = {
                pageUrl: urls.index,
                prevUrl: null,
                nextUrl: null,
                search: '',
            };

            const csrf = document.querySelector('meta[name="csrf-token"]')
                ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                : '';

            const modal = (id) => {
                const element = document.getElementById(id);

                return element && window.bootstrap ? new bootstrap.Modal(element) : null;
            };

            const contactModal = modal('wa-contact-modal');
            const detailsModal = modal('wa-details-modal');
            const importModal = modal('wa-import-modal');

            const escapeHtml = (value) => String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');

            const urlWithId = (template, id) => String(template || '').replace('__ID__', encodeURIComponent(String(id)));

            const errorMessage = (xhr) => {
                const data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : null;
                if (data) {
                    const first = Object.values(data)[0];
                    if (first && first[0]) {
                        return first[0];
                    }
                }
                return xhr && xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : t.requestFailed;
            };

            const notifyError = (xhr) => {
                const message = errorMessage(xhr);
                if (window.errorToster) {
                    errorToster(message);
                } else {
                    alert(message);
                }
            };

            const notifySuccess = (message) => {
                if (window.successToster) {
                    successToster(message);
                }
            };

            const formatDate = (value) => {
                if (!value) {
                    return '';
                }
                const date = new Date(value);

                return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString();
            };

            function renderContacts(items) {
                const body = document.getElementById('wa-contacts-body');

                if (!items.length) {
                    body.innerHTML = `<tr><td colspan="5" class="text-center text-muted">${escapeHtml(t.noContacts)}</td></tr>`;
                    return;
                }

                body.innerHTML = items.map((contact) => {
                    const name = contact.name || contact.wa_id || '-';
                    const chatUrl = contact.wa_id ? `{{ route('crm.whatsapp_chat', [], false) }}?wa_id=${encodeURIComponent(contact.wa_id)}` : '';

                    return `
                        <tr>
                            <td><div class="fw-bold">${escapeHtml(name)}</div></td>
                            <td dir="ltr">${escapeHtml(contact.wa_id || '')}</td>
                            <td dir="ltr">${escapeHtml(contact.email || '')}</td>
                            <td>${escapeHtml(contact.source || '')}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    ${chatUrl ? `<a class="btn btn-sm btn-success" href="${escapeHtml(chatUrl)}" title="{{ __('whatsapp_chat') }}"><i class="fab fa-whatsapp"></i></a>` : `<button type="button" class="btn btn-sm btn-success" disabled title="{{ __('whatsapp_number') }}"><i class="fab fa-whatsapp"></i></button>`}
                                    <button type="button" class="btn btn-sm btn-secondary" data-action="view" data-id="${contact.id}" title="{{ __('whatsapp_view') }}"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="btn btn-sm btn-primary" data-action="edit" data-id="${contact.id}" title="{{ __('edit') }}"><i class="fas fa-pen"></i></button>
                                                                        <button type="button" class="btn btn-sm btn-danger" data-action="delete" data-id="${contact.id}" title="{{ __('delete') }}"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            function renderPagination(pagination, items) {
                state.prevUrl = pagination.previous_page_url || null;
                state.nextUrl = pagination.next_page_url || null;
                document.getElementById('wa-prev-page').disabled = !state.prevUrl;
                document.getElementById('wa-next-page').disabled = !state.nextUrl;
                document.getElementById('wa-contacts-total').textContent = String(items.length);
                document.getElementById('wa-page-info').textContent = `#${pagination.current_page} · ${pagination.per_page}`;
            }

            function loadContacts(url) {
                const body = document.getElementById('wa-contacts-body');
                body.innerHTML = `<tr><td colspan="5" class="text-center text-muted">${escapeHtml(t.loading)}</td></tr>`;

                $.ajax({
                    url: url || urls.index,
                    type: 'GET',
                    headers: { 'Accept': 'application/json' },
                    data: { search: state.search },
                    success: function (response) {
                        const data = response.data || {};
                        state.pageUrl = url || urls.index;
                        renderContacts(data.items || []);
                        renderPagination(data.pagination || {}, data.items || []);
                    },
                    error: function (xhr) {
                        body.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${escapeHtml(errorMessage(xhr))}</td></tr>`;
                    }
                });
            }

            function openContactModal(contact) {
                const isEdit = !!(contact && contact.id);
                document.getElementById('wa-contact-modal-title').textContent = isEdit ? '{{ __('whatsapp_edit_contact') }}' : '{{ __('whatsapp_add_contact') }}';
                document.getElementById('wa-contact-id').value = isEdit ? contact.id : '';
                document.getElementById('wa-contact-wa-id').value = isEdit ? contact.wa_id : '';
                document.getElementById('wa-contact-wa-id').readOnly = isEdit;
                document.getElementById('wa-contact-name').value = isEdit ? (contact.name || '') : '';
                document.getElementById('wa-contact-email').value = isEdit ? (contact.email || '') : '';
                document.getElementById('wa-contact-source').value = isEdit ? (contact.source || '') : '';
                document.getElementById('wa-contact-note').value = isEdit ? (contact.note || '') : '';
                document.getElementById('wa-contact-error').classList.add('d-none');

                if (contactModal) {
                    contactModal.show();
                }
            }

            function saveContact() {
                const id = document.getElementById('wa-contact-id').value;
                const payload = {
                    wa_id: document.getElementById('wa-contact-wa-id').value.trim(),
                    name: document.getElementById('wa-contact-name').value.trim(),
                    email: document.getElementById('wa-contact-email').value.trim(),
                    source: document.getElementById('wa-contact-source').value.trim(),
                    note: document.getElementById('wa-contact-note').value.trim()
                };

                $.ajax({
                    url: id ? urlWithId(urls.updateTpl, id) : urls.store,
                    type: id ? 'PUT' : 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    data: payload,
                    success: function (response) {
                        if (contactModal) {
                            contactModal.hide();
                        }
                        notifySuccess(response.message);
                        loadContacts(state.pageUrl);
                                },
                    error: function (xhr) {
                        const target = document.getElementById('wa-contact-error');
                        target.textContent = errorMessage(xhr);
                        target.classList.remove('d-none');
                    }
                });
            }

            function openDetails(id) {
                const body = document.getElementById('wa-details-body');
                body.innerHTML = `<div class="text-muted">${escapeHtml(t.loading)}</div>`;
                if (detailsModal) {
                    detailsModal.show();
                }

                $.ajax({
                    url: urlWithId(urls.showTpl, id),
                    type: 'GET',
                    headers: { 'Accept': 'application/json' },
                    success: function (response) {
                        const data = response.data || {};
                        const contact = data.contact || {};
                        const stats = data.stats || {};
                        const history = data.conversation_history || [];
                        const customFields = contact.custom_fields && Object.keys(contact.custom_fields).length
                            ? escapeHtml(JSON.stringify(contact.custom_fields))
                            : `<span class="text-muted">${escapeHtml(t.noCustomFields)}</span>`;

                        const historyHtml = history.length
                            ? history.map((message) => `
                                <div class="wa-history-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>${escapeHtml(message.direction === 'out' || message.direction === 'outgoing' ? contact.wa_id : contact.wa_id)}</strong>
                                        <small class="text-muted">${escapeHtml(formatDate(message.wa_timestamp || message.created_at))}</small>
                                    </div>
                                    <div class="small">${escapeHtml(message.body || message.type || '')}</div>
                                </div>
                            `).join('')
                            : `<div class="text-muted">${escapeHtml(t.noHistory)}</div>`;

                        body.innerHTML = `
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="fw-bold">${escapeHtml(contact.name || contact.wa_id)}</div>
                                    <div class="text-muted" dir="ltr">${escapeHtml(contact.wa_id || '')}</div>
                                </div>
                                <div class="col-md-6">
                                    <div><strong>{{ __('whatsapp_total_messages') }}:</strong> ${Number(stats.total_messages || 0)}</div>
                                    <div><strong>{{ __('whatsapp_total_conversations') }}:</strong> ${Number(stats.total_conversations || 0)}</div>
                                    <div><strong>{{ __('whatsapp_last_activity') }}:</strong> ${escapeHtml(formatDate(stats.last_activity))}</div>
                                    <div><strong>{{ __('whatsapp_registered_at') }}:</strong> ${escapeHtml(formatDate(stats.registered_at))}</div>
                                </div>
                                <div class="col-12">
                                    <strong>{{ __('notes') }}:</strong> ${escapeHtml(contact.note || '-')}
                                </div>
                                <div class="col-12">
                                    <strong>{{ __('whatsapp_custom_fields') }}:</strong> ${customFields}
                                </div>
                            </div>
                            <h6 class="mb-2">{{ __('whatsapp_conversation_history') }}</h6>
                            <div>${historyHtml}</div>
                        `;
                    },
                    error: function (xhr) {
                        body.innerHTML = `<div class="text-danger">${escapeHtml(errorMessage(xhr))}</div>`;
                    }
                });
            }

            function deleteContact(id) {
                const confirmPromise = window.Swal
                    ? Swal.fire({
                        title: t.confirmDelete,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: '{{ __('delete') }}',
                        cancelButtonText: '{{ __('cancel') }}'
                    }).then((result) => result.isConfirmed)
                    : Promise.resolve(window.confirm(t.confirmDelete));

                confirmPromise.then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    $.ajax({
                        url: urlWithId(urls.deleteTpl, id),
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        success: function (response) {
                            notifySuccess(response.message);
                            loadContacts(state.pageUrl);
                        },
                        error: notifyError
                    });
                });
            }

            function importContacts() {
                const input = document.getElementById('wa-import-file');
                if (!input.files || !input.files.length) {
                    return;
                }

                const formData = new FormData();
                formData.append('file', input.files[0]);

                $.ajax({
                    url: urls.import,
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        const data = response.data || {};
                        const result = document.getElementById('wa-import-result');
                        result.textContent = `${t.importDone} — ${t.created}: ${data.created || 0} · ${t.updated}: ${data.updated || 0} · ${t.failed}: ${data.failed || 0}`;
                        result.classList.remove('d-none');
                        notifySuccess(response.message);
                        loadContacts(urls.index);
                    },
                    error: notifyError
                });
            }

            document.getElementById('wa-filter-apply').addEventListener('click', function () {
                state.search = document.getElementById('wa-filter-search').value.trim();
                loadContacts(urls.index);
            });

            document.getElementById('wa-filter-search').addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    document.getElementById('wa-filter-apply').click();
                }
            });

            document.getElementById('wa-filter-reset').addEventListener('click', function () {
                document.getElementById('wa-filter-search').value = '';
                state.search = '';
                loadContacts(urls.index);
            });

            document.getElementById('wa-prev-page').addEventListener('click', function () {
                if (state.prevUrl) {
                    loadContacts(state.prevUrl);
                }
            });

            document.getElementById('wa-next-page').addEventListener('click', function () {
                if (state.nextUrl) {
                    loadContacts(state.nextUrl);
                }
            });

            document.getElementById('wa-add-contact').addEventListener('click', function () {
                openContactModal(null);
            });

            document.getElementById('wa-contact-save').addEventListener('click', saveContact);
            document.getElementById('wa-import-open').addEventListener('click', function () {
                document.getElementById('wa-import-result').classList.add('d-none');
                if (importModal) {
                    importModal.show();
                }
            });
            document.getElementById('wa-import-save').addEventListener('click', importContacts);

            root.addEventListener('click', function (event) {
                const contactButton = event.target.closest('[data-action]');
                if (contactButton) {
                    const id = contactButton.getAttribute('data-id');
                    const action = contactButton.getAttribute('data-action');

                    if (action === 'delete') {
                        deleteContact(id);
                    } else if (action === 'view') {
                        openDetails(id);
                    } else if (action === 'edit') {
                        $.ajax({
                            url: urlWithId(urls.showTpl, id),
                            type: 'GET',
                            headers: { 'Accept': 'application/json' },
                            success: function (response) {
                                openContactModal(response.data.contact || {});
                            },
                            error: notifyError
                        });
                    }
                    return;
                }

            });

            loadContacts(urls.index);
        })();
    </script>
@endsection
