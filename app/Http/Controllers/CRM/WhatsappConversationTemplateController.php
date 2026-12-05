<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\WhatsappConversationTemplateRequest;
use App\Http\Requests\CRM\WhatsappTemplateCreateRequest;
use App\Services\CRM\WhatsappServiceWindowService;
use App\Services\Sanad\WhatsappChatService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class WhatsappConversationTemplateController extends Controller
{
    public function __construct(private WhatsappServiceWindowService $windows, private WhatsappChatService $chat) {}

    public function index(int $conversationId): JsonResponse
    {
        $user = Auth::guard('crm')->user();
        abort_unless($user->canAccess('whatsapp_chat'), 403);
        try {
            return jsonSuccess($this->windows->catalog($user->tenantId(), $conversationId));
        } catch (ModelNotFoundException $exception) {
            abort(404);
        } catch (RuntimeException $exception) {
            return jsonValid(['template' => [$exception->getMessage()]], $exception->getMessage());
        }
    }

    public function create(WhatsappTemplateCreateRequest $request, int $conversationId): JsonResponse
    {
        try {
            return jsonSuccess($this->windows->createTemplate($request->user('crm')->tenantId(), $conversationId, $request->validated()), null, 201);
        } catch (ModelNotFoundException $exception) {
            abort(404);
        } catch (RuntimeException $exception) {
            return jsonValid(['template' => [$exception->getMessage()]], $exception->getMessage());
        }
    }

    public function store(WhatsappConversationTemplateRequest $request, int $conversationId): JsonResponse
    {
        try {
            return jsonSuccess($this->chat->sendConversationTemplate($request->user('crm'), $conversationId, $request->validated()), null, 201);
        } catch (ModelNotFoundException $exception) {
            abort(404);
        } catch (RuntimeException $exception) {
            return jsonValid(['template' => [$exception->getMessage()]], $exception->getMessage());
        }
    }
}
