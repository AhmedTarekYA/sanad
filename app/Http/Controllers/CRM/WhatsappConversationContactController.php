<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\WhatsappConversationContactRequest;
use App\Services\Sanad\WhatsappContactService;
use Illuminate\Http\JsonResponse;

class WhatsappConversationContactController extends Controller
{
    public function __invoke(WhatsappConversationContactRequest $request, int $conversationId, WhatsappContactService $service): JsonResponse
    {
        $contact = $service->saveFromConversation($request->user('crm'), $conversationId, $request->validated('name'));

        return jsonSuccess(['contact' => ['id' => $contact->id, 'name' => $contact->name, 'wa_id' => $contact->wa_id]]);
    }
}
