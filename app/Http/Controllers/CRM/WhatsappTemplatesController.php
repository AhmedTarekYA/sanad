<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\WhatsappTemplateCreateRequest;
use App\Services\CRM\WhatsappServiceWindowService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WhatsappTemplatesController extends Controller
{
    public function __construct(private WhatsappServiceWindowService $service) {}

    public function index(Request $request): View
    {
        abort_unless($request->user('crm')->canAccess('whatsapp_chat'), 403);

        $tenantId = $request->user('crm')->tenantId();
        $this->service->ensureDefaultTemplates($tenantId);

        return view('crm.whatsapp.templates', [
            'pageTitle' => __('whatsapp_window.manage_title'),
            'accounts' => $this->service->accounts($tenantId),
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        abort_unless($request->user('crm')->canAccess('whatsapp_chat'), 403);
        $data = $request->validate(['account_id' => ['required', 'integer']]);
        try {
            return jsonSuccess($this->service->accountCatalog($request->user('crm')->tenantId(), (int) $data['account_id']));
        } catch (ModelNotFoundException $exception) {
            abort(404);
        } catch (RuntimeException $exception) {
            return jsonValid(['template' => [$exception->getMessage()]], $exception->getMessage());
        }
    }

    public function store(WhatsappTemplateCreateRequest $request): JsonResponse
    {
        try {
            return jsonSuccess($this->service->createTemplate($request->user('crm')->tenantId(), (int) $request->validated('account_id'), $request->validated()), null, 201);
        } catch (ModelNotFoundException $exception) {
            abort(404);
        } catch (RuntimeException $exception) {
            return jsonValid(['template' => [$exception->getMessage()]], $exception->getMessage());
        }
    }
}
