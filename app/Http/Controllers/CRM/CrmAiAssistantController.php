<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmAiAssistantRequest;
use App\Services\CRM\CrmAiAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmAiAssistantController extends Controller
{
    public function __construct(private CrmAiAssistantService $service) {}

    public function index(): View
    {
        return view('crm.ai-assistant.index', [
            'pageTitle' => __('crm_ai.title'),
            'assistant' => $this->service->findForUser(Auth::guard('crm')->user()),
            'maxDocuments' => CrmAiAssistantService::MAX_DOCUMENTS,
            'maxFileSizeMb' => CrmAiAssistantService::maxFileSizeKb() / 1024,
            'maxRequestSizeBytes' => CrmAiAssistantService::maxRequestSizeBytes(),
        ]);
    }

    public function store(CrmAiAssistantRequest $request): RedirectResponse
    {
        $this->service->saveForUser(Auth::guard('crm')->user(), $request->validated());

        return redirect()->route('crm.ai_assistant.index')->with('assistant_saved', __('crm_ai.saved'));
    }

    public function download(string $document): StreamedResponse
    {
        return $this->service->downloadForUser(Auth::guard('crm')->user(), $document);
    }
}
