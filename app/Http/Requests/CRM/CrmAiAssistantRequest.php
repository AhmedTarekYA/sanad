<?php

namespace App\Http\Requests\CRM;

use App\Services\CRM\CrmAiAssistantService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CrmAiAssistantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('crm')?->canAccess('ai_assistant') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mode' => ['sometimes', 'required', 'in:disabled,suggestions,night_shift'],
            'timezone' => ['required_if:mode,night_shift', 'nullable', 'timezone:all'],
            'business_hours' => ['required_if:mode,night_shift', 'array:sat,sun,mon,tue,wed,thu,fri'],
            'business_hours.*' => ['array:enabled,from,to'],
            'business_hours.*.enabled' => ['required', 'boolean'],
            'business_hours.*.from' => ['required', 'date_format:H:i'],
            'business_hours.*.to' => ['required', 'date_format:H:i', 'different:business_hours.*.from'],
            'description' => ['present', 'required_if:mode,night_shift', 'nullable', 'string', 'max:100000'],
            'documents' => ['nullable', 'array', 'max:'.CrmAiAssistantService::MAX_DOCUMENTS],
            'documents.*' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'extensions:pdf,doc,docx,xls,xlsx', 'max:'.CrmAiAssistantService::maxFileSizeKb()],
            'remove_documents' => ['nullable', 'array', 'max:'.CrmAiAssistantService::MAX_DOCUMENTS],
            'remove_documents.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'mode' => __('crm_ai.mode_title'),
            'timezone' => __('crm_ai.timezone'),
            'business_hours' => __('crm_ai.hours_title'),
            'business_hours.*.from' => __('crm_ai.from'),
            'business_hours.*.to' => __('crm_ai.to'),
            'description' => __('crm_ai.description'),
            'documents' => __('crm_ai.files'),
            'documents.*' => __('crm_ai.file'),
            'remove_documents' => __('crm_ai.remove'),
        ];
    }
}
