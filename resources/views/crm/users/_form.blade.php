@php($user = $user ?? null)
@php($selectedPermissions = old('permissions', $user->permissions ?? []))
<style>
.crm-img-uploader{width:110px;height:110px;border:2px dashed #dee2e6;border-radius:14px;cursor:pointer;overflow:hidden;position:relative;background:#f8f9fa;transition:border-color .2s,background .2s;flex:0 0 auto}
.crm-img-uploader:hover{border-color:#203df4;background:#f0f3ff}
.crm-img-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;gap:5px;color:#9aa0ac;pointer-events:none}
.crm-img-empty i{font-size:26px;opacity:.6}
.crm-img-empty span{font-size:11px;font-weight:600}
.crm-img-has{position:relative;width:100%;height:100%}
.crm-img-has img{width:100%;height:100%;object-fit:cover;display:block}
.crm-img-clear{position:absolute;top:5px;inset-inline-end:5px;width:22px;height:22px;border:none;background:rgba(0,0,0,.55);color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:11px;padding:0;line-height:1;z-index:1}
.crm-img-clear:hover{background:rgba(220,53,69,.85)}
[data-pc-theme="dark"] .crm-img-uploader{border-color:rgba(255,255,255,.18);background:rgba(255,255,255,.04)}
[data-pc-theme="dark"] .crm-img-uploader:hover{border-color:#203df4;background:rgba(32,61,244,.1)}
</style>
<form id="crm-user-form" class="from-submit-global" data-action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div id="crm-user-error" class="alert alert-danger d-none"></div>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('name') }} <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? '') }}" data-validation="required">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('email') }} <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" dir="ltr" value="{{ old('email', $user->email ?? '') }}" data-validation="required,email">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('phone') }}</label>
            <input type="text" name="phone" class="form-control" dir="ltr" value="{{ old('phone', $user->phone ?? '') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('password') }} @if(! $user)<span class="text-danger">*</span>@endif</label>
            <input type="password" name="password" class="form-control" dir="ltr" autocomplete="new-password" @if(! $user) data-validation="required,length" data-validation-length="min6" @endif>
            @if($user)
                <div class="form-text">{{ __('optional') }}</div>
            @endif
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">{{ __('status') }}</label>
            <select name="is_active" class="form-select">
                <option value="1" @selected((string) old('is_active', (int) ($user->is_active ?? 1)) === '1')>{{ __('active') }}</option>
                <option value="0" @selected((string) old('is_active', (int) ($user->is_active ?? 1)) === '0')>{{ __('inactive') }}</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label fw-semibold d-block">{{ __('image') }}</label>
            <input type="file" name="image" id="crm-img-input" accept=".jpg,.jpeg,.png,.webp" class="d-none">
            <div class="crm-img-uploader" id="crm-img-uploader" title="{{ __('image') }}">
                <div class="crm-img-empty" id="crm-img-empty" @if($user && $user->image) style="display:none" @endif>
                    <i class="fal fa-image"></i>
                    <span>{{ __('image') }}</span>
                </div>
                <div class="crm-img-has" id="crm-img-has" @if(! ($user && $user->image)) style="display:none" @endif>
                    <img id="crm-img-thumb" src="{{ ($user && $user->image) ? $user->image_url : '' }}" alt="">
                    <button type="button" class="crm-img-clear" id="crm-img-clear" title="{{ __('remove') }}"><i class="fal fa-times"></i></button>
                </div>
            </div>
            <div class="form-text mt-1">JPG, PNG, WEBP — 4MB</div>
        </div>
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-semibold mb-0">{{ __('permissions') }}</label>
                <div class="form-check mb-0">
                    <input class="form-check-input crm-perm-select-all" type="checkbox" id="select-all-main" data-target="perm-group-main">
                    <label class="form-check-label small" for="select-all-main">{{ __('select_all') }}</label>
                </div>
            </div>
            <div class="row g-2 mb-2" id="perm-group-main">
                @foreach($permissionPages as $page)
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $page }}"
                                   id="permission-{{ $page }}" @checked(in_array($page, $selectedPermissions, true))>
                            <label class="form-check-label" for="permission-{{ $page }}">{{ $page === 'ai_assistant' ? __('crm_ai.title') : ($page === 'team' ? __('crm_team') : __($page)) }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border rounded p-3 bg-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-semibold small text-muted">{{ __('crm_sales') }}</div>
                    <div class="form-check mb-0">
                        <input class="form-check-input crm-perm-select-all" type="checkbox" id="select-all-sales" data-target="perm-group-sales">
                        <label class="form-check-label small" for="select-all-sales">{{ __('select_all') }}</label>
                    </div>
                </div>
                <div class="row g-2" id="perm-group-sales">
                    @foreach($salesPermissions as $perm)
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm }}"
                                       id="permission-{{ $perm }}" @checked(in_array($perm, $selectedPermissions, true))>
                                <label class="form-check-label" for="permission-{{ $perm }}">{{ __($perm) }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="border rounded p-3 bg-light mt-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="fw-semibold small text-muted">{{ __('crm_offers.title') }}</div>
                    <div class="form-check mb-0">
                        <input class="form-check-input crm-perm-select-all" type="checkbox" id="select-all-offers" data-target="perm-group-offers">
                        <label class="form-check-label small" for="select-all-offers">{{ __('select_all') }}</label>
                    </div>
                </div>
                <div class="row g-2" id="perm-group-offers">
                    @foreach($offerPermissions as $permission)
                        <div class="col-md-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}"
                                    id="permission-{{ $permission }}" @checked(in_array($permission, $selectedPermissions, true))>
                                <label class="form-check-label" for="permission-{{ $permission }}">{{ __($permission) }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">{{ __('save') }}</button>
        <a href="{{ route('crm.users.index') }}" class="btn btn-outline-secondary">{{ __('cancel') }}</a>
    </div>
</form>
<script>
(function () {
    var uploader = document.getElementById('crm-img-uploader');
    var input    = document.getElementById('crm-img-input');
    var empty    = document.getElementById('crm-img-empty');
    var has      = document.getElementById('crm-img-has');
    var thumb    = document.getElementById('crm-img-thumb');
    var clear    = document.getElementById('crm-img-clear');
    if (!uploader || !input) return;

    uploader.addEventListener('click', function (e) {
        if (e.target.closest('#crm-img-clear')) return;
        input.click();
    });

    input.addEventListener('change', function () {
        var file = input.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            thumb.src = e.target.result;
            empty.style.display = 'none';
            has.style.display = '';
        };
        reader.readAsDataURL(file);
    });

    if (clear) {
        clear.addEventListener('click', function (e) {
            e.stopPropagation();
            input.value = '';
            thumb.src = '';
            empty.style.display = '';
            has.style.display = 'none';
        });
    }
})();
</script>
<script>
(function () {
    var selectAlls = document.querySelectorAll('.crm-perm-select-all');

    function syncSelectAll(selectAll) {
        var target = document.getElementById(selectAll.dataset.target);
        if (!target) return;
        var boxes = target.querySelectorAll('input[type="checkbox"]');
        var checked = 0;
        boxes.forEach(function (box) { if (box.checked) checked++; });
        selectAll.checked = boxes.length > 0 && checked === boxes.length;
        selectAll.indeterminate = checked > 0 && checked < boxes.length;
    }

    selectAlls.forEach(function (selectAll) {
        var target = document.getElementById(selectAll.dataset.target);
        if (!target) return;
        var boxes = target.querySelectorAll('input[type="checkbox"]');

        selectAll.addEventListener('change', function () {
            boxes.forEach(function (box) { box.checked = selectAll.checked; });
            selectAll.indeterminate = false;
        });

        boxes.forEach(function (box) {
            box.addEventListener('change', function () { syncSelectAll(selectAll); });
        });

        syncSelectAll(selectAll);
    });
})();
</script>
