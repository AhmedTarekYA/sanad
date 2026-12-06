@extends('crm.layout')

@section('page-title', $pageTitle)

@section('style')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/crm-ai-assistant.css') }}">
@endsection

@section('content')
<div id="crm-ai-assistant" data-max-files="{{ $maxDocuments }}" data-max-size="{{ $maxFileSizeMb }}" data-max-request-size="{{ $maxRequestSizeBytes }}"
     data-has-errors="{{ $errors->any() ? '1' : '0' }}" data-messages="{{ json_encode(__('crm_ai.client')) }}">
    <header class="ai-page-heading">
        <div class="ai-page-title">
            <span class="ai-brand-icon"><img src="{{ asset('brand/ai-icon.png') }}" alt="" width="36" height="36"></span>
            <div>
                <span class="ai-eyebrow">{{ __('crm_ai.eyebrow') }}</span>
                <h1>{{ $pageTitle }}</h1>
            </div>
        </div>
        <button type="submit" form="ai-knowledge-form" class="btn btn-primary ai-save-button">
            <i class="fal fa-check" aria-hidden="true"></i> {{ __('crm_ai.save') }}
        </button>
    </header>
    <p class="ai-page-intro">{{ __('crm_ai.intro') }}</p>

    @if(session('assistant_saved'))
        <div class="alert alert-success" role="status">{{ session('assistant_saved') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div id="ai-client-error" class="alert alert-danger" role="alert" hidden></div>

    <form id="ai-knowledge-form" method="POST" action="{{ route('crm.ai_assistant.store') }}" enctype="multipart/form-data">
        @csrf
        <section class="card mb-3" aria-labelledby="ai-mode-heading">
            <div class="card-body">
                <h2 class="ai-section-title" id="ai-mode-heading">{{ __('crm_ai.mode_title') }}</h2>
                <p class="ai-muted" id="ai-mode-hint">{{ __('crm_ai.mode_hint') }}</p>
                <div class="d-flex flex-wrap gap-3 mb-3" role="group" aria-labelledby="ai-mode-heading" aria-describedby="ai-mode-hint">
                    @foreach(['disabled', 'suggestions', 'night_shift'] as $mode)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mode" id="ai-mode-{{ $mode }}" value="{{ $mode }}" @checked(old('mode', $assistant?->mode ?? 'suggestions') === $mode)>
                            <label class="form-check-label" for="ai-mode-{{ $mode }}">{{ __('crm_ai.mode_'.$mode) }}</label>
                        </div>
                    @endforeach
                </div>
                <h3 class="h6">{{ __('crm_ai.hours_title') }}</h3>
                <p class="ai-muted small">{{ __('crm_ai.hours_hint') }}</p>
                <label class="form-label" for="ai-timezone">{{ __('crm_ai.timezone') }}</label>
                <select name="timezone" id="ai-timezone" class="form-select mb-3">
                    @foreach(\DateTimeZone::listIdentifiers() as $timezone)
                        <option value="{{ $timezone }}" @selected(old('timezone', $assistant?->timezone ?? 'Africa/Cairo') === $timezone)>{{ $timezone }}</option>
                    @endforeach
                </select>
                @foreach(['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'] as $day)
                    @php($hours = old('business_hours.'.$day, $assistant?->business_hours[$day] ?? ['enabled' => false, 'from' => '09:00', 'to' => '17:00']))
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-12 col-sm-4">
                            <input type="hidden" name="business_hours[{{ $day }}][enabled]" value="0">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="ai-day-{{ $day }}" name="business_hours[{{ $day }}][enabled]" value="1" @checked($hours['enabled'] ?? false)>
                                <label class="form-check-label" for="ai-day-{{ $day }}">{{ __('crm_ai.day_'.$day) }}</label>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label small" for="ai-from-{{ $day }}">{{ __('crm_ai.from') }} — {{ __('crm_ai.day_'.$day) }}</label>
                            <input class="form-control" type="time" id="ai-from-{{ $day }}" name="business_hours[{{ $day }}][from]" value="{{ $hours['from'] ?? '09:00' }}" required>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label small" for="ai-to-{{ $day }}">{{ __('crm_ai.to') }} — {{ __('crm_ai.day_'.$day) }}</label>
                            <input class="form-control" type="time" id="ai-to-{{ $day }}" name="business_hours[{{ $day }}][to]" value="{{ $hours['to'] ?? '17:00' }}" required>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        <div class="ai-workspace">
            <div class="ai-editor-column">
                <section class="card ai-editor" aria-labelledby="ai-description-label">
                    <div class="card-body">
                        @php($descriptionValue = old('description', $assistant?->description))
                        <div class="ai-section-heading">
                            <label for="ai-description" id="ai-description-label" class="ai-section-title">{{ __('crm_ai.description') }}</label>
                            <span class="ai-count"><output for="ai-description" id="ai-word-count" aria-live="off">0</output> {{ __('crm_ai.words') }}</span>
                        </div>
                        <p id="ai-description-hint" class="ai-muted">{{ __('crm_ai.description_hint') }}</p>
                        <a href="#ai-files-heading" class="ai-upload-shortcut small">{{ __('crm_ai.upload_instead') }}</a>
                        <div class="ai-prompt-area">
                            <span class="ai-muted small">{{ __('crm_ai.prompts_title') }}</span>
                            <div class="ai-prompts">
                                @foreach(__('crm_ai.prompts') as $prompt)
                                    <button type="button" class="ai-prompt" data-prompt="{{ $prompt['text'] }}">{{ $prompt['label'] }} <span aria-hidden="true">+</span></button>
                                @endforeach
                            </div>
                        </div>
                        <textarea id="ai-description" name="description" class="form-control" rows="50" maxlength="100000"
                                  placeholder="{{ __('crm_ai.placeholder') }}" aria-describedby="ai-description-hint ai-description-error ai-character-hint"
                                  @if($errors->has('description')) aria-invalid="true" @endif>{{ is_string($descriptionValue) ? $descriptionValue : $assistant?->description }}</textarea>
                        <div id="ai-description-error" class="text-danger small">{{ $errors->first('description') }}</div>
                        <div class="ai-editor-footer" id="ai-character-hint">
                            <span><output for="ai-description" id="ai-character-count" aria-live="off">0</output> {{ __('crm_ai.characters') }}</span>
                            <span>{{ __('crm_ai.goal') }}</span>
                        </div>
                    </div>
                </section>

                <section class="card ai-files" aria-labelledby="ai-files-heading">
                    <div class="card-body">
                        <h2 class="ai-section-title" id="ai-files-heading">{{ __('crm_ai.files') }}</h2>
                        <p class="ai-muted">{{ __('crm_ai.files_intro') }}</p>
                        <div class="ai-upload-zone">
                            <i class="fal fa-cloud-arrow-up" aria-hidden="true"></i>
                            <label for="ai-documents" class="form-label fw-semibold">{{ __('crm_ai.choose_files') }}</label>
                            <input type="file" class="form-control" id="ai-documents" name="documents[]" multiple
                                   accept=".pdf,.doc,.docx,.xls,.xlsx" aria-describedby="ai-files-hint ai-files-error ai-pending-hint"
                                   @if($errors->has('documents') || $errors->has('documents.*')) aria-invalid="true" @endif>
                            <div class="form-text" id="ai-files-hint">{{ __('crm_ai.files_hint', ['size' => $maxFileSizeMb, 'count' => $maxDocuments]) }}</div>
                        </div>
                        <div id="ai-files-error" class="text-danger small">{{ $errors->first('documents') ?: $errors->first('documents.*') }}</div>
                        <div id="ai-pending-files" class="mt-3" hidden>
                            <p class="ai-muted small" id="ai-pending-hint">{{ __('crm_ai.files_pending') }}</p>
                            <ul id="ai-selected-files" class="ai-document-list"></ul>
                            <button type="button" id="ai-clear-files" class="btn btn-sm btn-outline-secondary">{{ __('crm_ai.clear_selection') }}</button>
                        </div>
                        <h3 class="ai-files-subtitle">{{ __('crm_ai.saved_files') }}</h3>
                        <ul class="ai-document-list" id="ai-saved-files">
                            @forelse($assistant?->documents ?? [] as $document)
                                <li class="ai-document">
                                    <i class="fal fa-file-lines" aria-hidden="true"></i>
                                    <div class="ai-document-details">
                                        <a href="{{ route('crm.ai_assistant.download', $document['id']) }}" class="ai-file-name">
                                            {{ $document['name'] }} <span class="visually-hidden">— {{ __('crm_ai.download') }}</span>
                                        </a>
                                        <span class="ai-muted small">{{ number_format($document['size'] / 1024, 1) }} KB</span>
                                    </div>
                                    <div class="ai-document-remove form-check">
                                        <input class="form-check-input" id="remove-{{ $document['id'] }}" type="checkbox" name="remove_documents[]" value="{{ $document['id'] }}"
                                               @checked(in_array($document['id'], (array) old('remove_documents', []), true))>
                                        <label class="form-check-label small" for="remove-{{ $document['id'] }}">{{ __('crm_ai.remove') }}<span class="visually-hidden">: {{ $document['name'] }}</span></label>
                                    </div>
                                </li>
                            @empty
                                <li class="ai-muted small">{{ __('crm_ai.empty_files') }}</li>
                            @endforelse
                        </ul>
                        <p class="ai-muted small mb-0 mt-3"><i class="fal fa-lock" aria-hidden="true"></i> {{ __('crm_ai.private') }}</p>
                    </div>
                </section>
                <div class="ai-save-footer">
                    <div>
                        <p id="ai-save-status" class="ai-muted small mb-1" role="status">{{ __('crm_ai.save_hint') }}</p>
                        @if($assistant?->updated_at)
                            <span class="ai-muted small">{{ __('crm_ai.saved_at') }}: <time datetime="{{ $assistant->updated_at->toIso8601String() }}">{{ $assistant->updated_at->format('Y-m-d H:i') }}</time></span>
                        @endif
                    </div>
                    <button type="submit" class="btn btn-primary ai-save-button">{{ __('crm_ai.save') }}</button>
                </div>
            </div>

            <aside class="ai-companion-column" aria-labelledby="ai-strength-heading">
                <div class="card ai-companion" data-level="0">
                    <div class="card-body">
                        <div class="ai-robot-scene" aria-hidden="true">
                            <span class="ai-spark ai-spark-one">✦</span><span class="ai-spark ai-spark-two">✧</span>
                            <div class="ai-robot">
                                <div class="ai-antenna"></div>
                                <div class="ai-robot-head">
                                    <div class="ai-robot-face"><span class="ai-eye"></span><span class="ai-eye"></span><span class="ai-smile"></span></div>
                                </div>
                                <div class="ai-robot-body"><img src="{{ asset('brand/ai-icon.png') }}" alt="" width="32" height="32"></div>
                            </div>
                        </div>
                        <p id="ai-encouragement" class="ai-speech" aria-live="polite" aria-atomic="true">{{ __('crm_ai.client.messages.0') }}</p>
                        <div class="ai-section-heading">
                            <h2 class="ai-section-title" id="ai-strength-heading">{{ __('crm_ai.strength') }}</h2>
                            <strong id="ai-strength-percent">0%</strong>
                        </div>
                        <progress id="ai-strength" max="100" value="0" aria-labelledby="ai-strength-heading" aria-describedby="ai-strength-hint">0%</progress>
                        <div class="ai-strength-details"><strong id="ai-strength-label">{{ __('crm_ai.client.levels.0') }}</strong><span id="ai-total-files" class="ai-muted small"></span></div>
                        <p class="ai-muted small" id="ai-strength-hint">{{ __('crm_ai.strength_hint') }}</p>
                        <h3 class="ai-files-subtitle">{{ __('crm_ai.journey') }}</h3>
                        <ol class="ai-milestones">
                            @foreach(__('crm_ai.milestones') as $milestone)
                                <li data-milestone="{{ [1, 100, 300, 600, 1000][$loop->index] }}"><i class="fal fa-check" aria-hidden="true"></i> {{ $milestone }}</li>
                            @endforeach
                        </ol>
                    </div>
                </div>
                <div class="ai-tip">
                    <h3 class="ai-files-subtitle"><i class="fal fa-lightbulb" aria-hidden="true"></i> {{ __('crm_ai.next_tip') }}</h3>
                    <p class="ai-muted small">{{ __('crm_ai.tip') }}</p>
                    <p class="ai-muted small mb-0">{{ __('crm_ai.knowledge_note') }}</p>
                </div>
            </aside>
        </div>
    </form>
</div>
@endsection

@section('js')
    <script src="{{ asset('admin/assets/js/crm-ai-assistant.js') }}" defer></script>
@endsection
