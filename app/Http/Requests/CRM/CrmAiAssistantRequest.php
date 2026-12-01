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
            'description' => ['present', 'nullable', 'string', 'max:100000'],
            'documents' => ['nullable', 'array', 'max:'.CrmAiAssistantService::MAX_DOCUMENTS],
            'documents.*' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'extensions:pdf,doc,docx,xls,xlsx', 'max:'.CrmAiAssistantService::MAX_FILE_SIZE_KB],
            'remove_documents' => ['nullable', 'array', 'max:'.CrmAiAssistantService::MAX_DOCUMENTS],
            'remove_documents.*' => ['required', 'uuid', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'description' => __('crm_ai.description'),
            'documents' => __('crm_ai.files'),
            'documents.*' => __('crm_ai.file'),
            'remove_documents' => __('crm_ai.remove'),
        ];
    }
}
