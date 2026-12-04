@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/cssbundle/dropify.min.css') }}">
    <style>
        .crm-team-card {
            border-radius: 16px;
            border: 1px solid rgba(0,0,0,0.08);
            transition: box-shadow 0.2s ease;
        }
        .crm-team-card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.10);
        }
        .crm-team-avatar {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 50%;
        }
        .crm-team-avatar-placeholder {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: var(--crm-chip, #f3f4f6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: var(--crm-muted, #9ca3af);
        }
    </style>
@endsection

@section('content')
    <div id="crm-team-root"
         data-index-url="{{ route('crm.team.index') }}"
         data-store-url="{{ route('crm.team.store') }}"
         data-show-url-template="{{ route('crm.team.show', ['id' => '__ID__']) }}"
         data-update-url-template="{{ route('crm.team.update', ['id' => '__ID__']) }}"
         data-delete-url-template="{{ route('crm.team.destroy', ['id' => '__ID__']) }}"
         data-schedule-url-template="{{ route('crm.team.schedule', ['id' => '__ID__']) }}"
         data-t-no-members="{{ __('crm_team_no_members') }}"
         data-t-confirm-delete="{{ __('crm_team_delete_confirm') }}"
         data-t-loading="{{ __('whatsapp_loading') }}"
         data-t-failed="{{ __('whatsapp_request_failed') }}"
         data-t-minutes="{{ __('crm_team_minutes') }}">

        <div class="row g-3">
            <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h5 class="mb-0">{{ __('crm_team') }}</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crm-team-modal" id="crm-team-add-btn">
                    <i class="fal fa-plus me-1" aria-hidden="true"></i>{{ __('crm_team_add') }}
                </button>
            </div>

            <div class="col-12">
                <div id="crm-team-loading" class="text-center text-muted py-5">
                    <i class="fal fa-spinner fa-spin fa-2x"></i>
                </div>
                <div id="crm-team-empty" class="text-center text-muted py-5 d-none">
                    <i class="fal fa-users fa-3x mb-3 d-block opacity-50"></i>
                    <span>{{ __('crm_team_no_members') }}</span>
                </div>
                <div id="crm-team-grid" class="row g-3 d-none"></div>
            </div>
        </div>
    </div>

    {{-- Add/Edit Modal --}}
    <div class="modal fade" id="crm-team-modal" tabindex="-1" aria-labelledby="crm-team-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="crm-team-modal-title">{{ __('crm_team_add') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('cancel') }}"></button>
                </div>
                <div class="modal-body">
                    <div id="crm-team-form-error" class="alert alert-danger d-none" role="alert"></div>
                    <form id="crm-team-form" enctype="multipart/form-data" novalidate>
                        <input type="hidden" id="crm-team-member-id" value="">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="crm-team-name" class="form-label fw-semibold">{{ __('name') }} <span class="text-danger">*</span></label>
                                <input type="text" id="crm-team-name" name="name" class="form-control" required maxlength="191">
                            </div>
                            <div class="col-md-6">
                                <label for="crm-team-phone" class="form-label fw-semibold">{{ __('phone') }}</label>
                                <input type="text" id="crm-team-phone" name="phone" class="form-control" maxlength="30" dir="ltr">
                            </div>
                            <div class="col-md-6">
                                <label for="crm-team-specialty" class="form-label fw-semibold">{{ __('crm_team_specialty') }}</label>
                                <input type="text" id="crm-team-specialty" name="specialty" class="form-control" maxlength="191">
                            </div>
                            <div class="col-md-6">
                                <label for="crm-team-session-duration" class="form-label fw-semibold">{{ __('crm_team_session_duration') }} <span class="text-danger">*</span></label>
                                <input type="number" id="crm-team-session-duration" name="session_duration" class="form-control" required min="5" max="480" value="30">
                            </div>
                            <div class="col-12">
                                <label for="crm-team-bio" class="form-label fw-semibold">{{ __('crm_team_bio') }}</label>
                                <textarea id="crm-team-bio" name="bio" class="form-control" rows="3" maxlength="2000"></textarea>
                            </div>
                            <div class="col-12">
                                <label for="crm-team-photo" class="form-label fw-semibold">{{ __('image') }}</label>
                                <input type="file" id="crm-team-photo" name="photo" class="dropify"
                                       data-allowed-file-extensions="jpg jpeg png webp"
                                       data-max-file-size="4M" data-height="160"
                                       accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="crm-team-is-active" name="is_active" value="1" checked>
                                    <label class="form-check-label" for="crm-team-is-active">{{ __('is_active') }}</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="crm-team-save-btn">{{ __('save') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('admin/assets/js/bundle/dropify.bundle.js') }}"></script>
    <script>
        (function () {
            const root = document.getElementById('crm-team-root');
            const grid = document.getElementById('crm-team-grid');
            const loading = document.getElementById('crm-team-loading');
            const empty = document.getElementById('crm-team-empty');
            const form = document.getElementById('crm-team-form');
            const memberIdInput = document.getElementById('crm-team-member-id');
            const formError = document.getElementById('crm-team-form-error');
            const saveBtn = document.getElementById('crm-team-save-btn');
            const addBtn = document.getElementById('crm-team-add-btn');
            const modalTitle = document.getElementById('crm-team-modal-title');
            const indexUrl = root.dataset.indexUrl;
            const storeUrl = root.dataset.storeUrl;
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const t = {
                noMembers: root.dataset.tNoMembers,
                confirmDelete: root.dataset.tConfirmDelete,
                loading: root.dataset.tLoading,
                failed: root.dataset.tFailed,
                minutes: root.dataset.tMinutes,
                addMember: '{{ __('crm_team_add') }}',
                editMember: '{{ __('edit') }}',
            };

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (c) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
                });
            }

            function photoUrl(photo) {
                if (!photo) { return ''; }
                return photo;
            }

            function renderCard(member) {
                const scheduleUrl = root.dataset.scheduleUrlTemplate.replace('__ID__', member.id);
                const isActive = member.is_active;
                const avatarHtml = member.photo_url
                    ? `<img src="${escapeHtml(member.photo_url)}" alt="${escapeHtml(member.name)}" class="crm-team-avatar">`
                    : `<div class="crm-team-avatar-placeholder"><i class="fal fa-user" aria-hidden="true"></i></div>`;

                return `
                    <div class="col-12 col-sm-6 col-lg-4" data-member-id="${member.id}">
                        <div class="card crm-team-card h-100">
                            <div class="card-body d-flex flex-column gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    ${avatarHtml}
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold text-truncate">${escapeHtml(member.name)}</div>
                                        ${member.specialty ? `<span class="badge bg-primary-subtle text-primary">${escapeHtml(member.specialty)}</span>` : ''}
                                    </div>
                                    <span class="badge ${isActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'} ms-auto">
                                        ${isActive ? '{{ __('active') }}' : '{{ __('inactive') }}'}
                                    </span>
                                </div>
                                ${member.phone ? `<div class="small text-muted"><i class="fal fa-phone me-1" aria-hidden="true"></i><span dir="ltr">${escapeHtml(member.phone)}</span></div>` : ''}
                                <div class="small">
                                    <span class="badge bg-info-subtle text-info"><i class="fal fa-clock me-1" aria-hidden="true"></i>${escapeHtml(String(member.session_duration))} ${escapeHtml(t.minutes)}</span>
                                </div>
                                <div class="d-flex gap-2 mt-auto pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1"
                                            data-action="edit" data-id="${member.id}"
                                            title="{{ __('edit') }}">
                                        <i class="fal fa-pen me-1" aria-hidden="true"></i>{{ __('edit') }}
                                    </button>
                                    <a href="${escapeHtml(scheduleUrl)}" class="btn btn-sm btn-outline-secondary flex-grow-1"
                                       title="{{ __('crm_team_schedule') }}">
                                        <i class="fal fa-calendar me-1" aria-hidden="true"></i>{{ __('crm_team_schedule') }}
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-action="delete" data-id="${member.id}"
                                            title="{{ __('delete') }}">
                                        <i class="fal fa-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }

            function renderMembers(members) {
                loading.classList.add('d-none');
                if (!members.length) {
                    empty.classList.remove('d-none');
                    grid.classList.add('d-none');
                    return;
                }
                empty.classList.add('d-none');
                grid.classList.remove('d-none');
                grid.innerHTML = members.map(renderCard).join('');
            }

            function load() {
                loading.classList.remove('d-none');
                empty.classList.add('d-none');
                grid.classList.add('d-none');

                $.ajax({
                    url: indexUrl,
                    type: 'GET',
                    headers: { 'Accept': 'application/json' },
                    success: function (response) {
                        renderMembers((response.data || {}).members || []);
                    },
                    error: function () {
                        loading.classList.add('d-none');
                        empty.classList.remove('d-none');
                    },
                });
            }

            function resetForm() {
                memberIdInput.value = '';
                form.reset();
                formError.classList.add('d-none');
                formError.innerHTML = '';
                // Reset dropify
                const dropifyEl = document.getElementById('crm-team-photo');
                if (dropifyEl && dropifyEl.dropify) {
                    dropifyEl.dropify().resetPreview();
                } else if (typeof $.fn.dropify === 'function') {
                    $(dropifyEl).data('dropify') && $(dropifyEl).data('dropify').resetPreview();
                }
                document.getElementById('crm-team-is-active').checked = true;
            }

            function showFormError(messages) {
                const items = Array.isArray(messages) ? messages : [messages];
                formError.innerHTML = items.filter(Boolean).map(function (m) { return '<div>' + escapeHtml(m) + '</div>'; }).join('');
                formError.classList.remove('d-none');
            }

            addBtn.addEventListener('click', function () {
                resetForm();
                modalTitle.textContent = t.addMember;
            });

            saveBtn.addEventListener('click', function () {
                const memberId = memberIdInput.value;
                const isEdit = !!memberId;
                const url = isEdit ? root.dataset.updateUrlTemplate.replace('__ID__', memberId) : storeUrl;
                const method = isEdit ? 'POST' : 'POST';

                formError.classList.add('d-none');
                saveBtn.disabled = true;

                const formData = new FormData(form);
                if (isEdit) {
                    formData.append('_method', 'PUT');
                }
                if (!document.getElementById('crm-team-is-active').checked) {
                    formData.delete('is_active');
                    formData.append('is_active', '0');
                }

                $.ajax({
                    url: url,
                    type: method,
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    success: function (response) {
                        saveBtn.disabled = false;
                        if (window.successToster) { successToster(response.message || '{{ __('auth.done successfully') }}'); }
                        bootstrap.Modal.getInstance(document.getElementById('crm-team-modal')).hide();
                        load();
                    },
                    error: function (xhr) {
                        saveBtn.disabled = false;
                        const resp = xhr.responseJSON || {};
                        const data = resp.data;
                        if (data && typeof data === 'object') {
                            const msgs = [];
                            Object.values(data).forEach(function (v) {
                                if (Array.isArray(v)) { v.forEach(function (m) { msgs.push(m); }); }
                                else if (v) { msgs.push(String(v)); }
                            });
                            showFormError(msgs.length ? msgs : (resp.message || t.failed));
                        } else {
                            showFormError(resp.message || t.failed);
                        }
                    },
                });
            });

            grid.addEventListener('click', function (event) {
                const editBtn = event.target.closest('[data-action="edit"]');
                const deleteBtn = event.target.closest('[data-action="delete"]');

                if (editBtn) {
                    const memberId = editBtn.dataset.id;
                    const showUrl = root.dataset.showUrlTemplate.replace('__ID__', memberId);

                    resetForm();
                    memberIdInput.value = memberId;
                    modalTitle.textContent = t.editMember;

                    $.ajax({
                        url: showUrl,
                        type: 'GET',
                        headers: { 'Accept': 'application/json' },
                        success: function (response) {
                            const member = (response.data || {}).member || {};
                            document.getElementById('crm-team-name').value = member.name || '';
                            document.getElementById('crm-team-phone').value = member.phone || '';
                            document.getElementById('crm-team-specialty').value = member.specialty || '';
                            document.getElementById('crm-team-bio').value = member.bio || '';
                            document.getElementById('crm-team-session-duration').value = member.session_duration || 30;
                            document.getElementById('crm-team-is-active').checked = !!member.is_active;

                            if (member.photo_url) {
                                const dropify = $('#crm-team-photo').data('dropify');
                                if (dropify) {
                                    dropify.settings.defaultFile = member.photo_url;
                                    dropify.destroy();
                                    dropify.init();
                                }
                            }

                            const modal = new bootstrap.Modal(document.getElementById('crm-team-modal'));
                            modal.show();
                        },
                        error: function () {
                            if (window.errorToster) { errorToster(t.failed); }
                        },
                    });
                }

                if (deleteBtn) {
                    const memberId = deleteBtn.dataset.id;
                    const deleteUrl = root.dataset.deleteUrlTemplate.replace('__ID__', memberId);

                    const doDelete = function () {
                        $.ajax({
                            url: deleteUrl,
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                            success: function () {
                                if (window.successToster) { successToster('{{ __('auth.done successfully') }}'); }
                                load();
                            },
                            error: function () {
                                if (window.errorToster) { errorToster(t.failed); }
                            },
                        });
                    };

                    if (window.Swal) {
                        Swal.fire({
                            text: t.confirmDelete,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: '{{ __('delete') }}',
                            cancelButtonText: '{{ __('cancel') }}',
                        }).then(function (result) { if (result.isConfirmed) { doDelete(); } });
                    } else if (window.confirm(t.confirmDelete)) {
                        doDelete();
                    }
                }
            });

            // Init dropify
            if (typeof $.fn.dropify === 'function') {
                $('#crm-team-photo').dropify();
            }

            load();
        })();
    </script>
@endsection
