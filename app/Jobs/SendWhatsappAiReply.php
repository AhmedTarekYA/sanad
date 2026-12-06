<?php

namespace App\Jobs;

use App\Services\CRM\WhatsappAutoReplyService;
use App\Services\Sanad\WhatsappChatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappAiReply implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    public function __construct(public int $messageId) {}

    public function handle(WhatsappAutoReplyService $service, WhatsappChatService $chat): void
    {
        $service->reply($this->messageId, $chat);
    }
}
