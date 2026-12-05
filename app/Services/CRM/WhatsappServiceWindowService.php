<?php

namespace App\Services\CRM;

use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Repositories\CRM\WhatsappServiceWindowRepository;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WhatsappServiceWindowService
{
    public function __construct(
        private WhatsappServiceWindowRepository $repository,
        private WhatsappBusinessRepositoryInterface $gateway,
    ) {}

    /** @return array{is_open: bool, last_customer_message_at: ?string, expires_at: ?string, server_now: string} */
    public function forRecipient(int $tenantId, string $waId, ?int $accountId): array
    {
        $lastInbound = $this->repository->lastInboundAt($tenantId, $waId, $accountId);
        $expiresAt = $lastInbound?->copy()->addHours(24);

        return [
            'is_open' => $expiresAt !== null && $expiresAt->isFuture(),
            'last_customer_message_at' => $lastInbound?->toIso8601String(),
            'expires_at' => $expiresAt?->toIso8601String(),
            'server_now' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    public function forConversation(int $tenantId, int $conversationId): array
    {
        $conversation = $this->repository->conversation($tenantId, $conversationId);

        return $this->forRecipient($tenantId, $conversation->wa_id, $conversation->whatsapp_business_setting_id);
    }

    public function assertCanSend(int $tenantId, string $waId, int $accountId): void
    {
        if (! $this->forRecipient($tenantId, $waId, $accountId)['is_open']) {
            throw new RuntimeException(__('whatsapp_window.closed_error'));
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function templates(int $tenantId, int $conversationId): array
    {
        $conversation = $this->repository->conversation($tenantId, $conversationId);
        $setting = $this->repository->setting($tenantId, $conversation->whatsapp_business_setting_id);
        if (! $setting->business_account_id) {
            throw new RuntimeException(__('whatsapp_window.missing_waba'));
        }

        $templates = $this->gateway->getMessageTemplates($setting->api_version, $setting->business_account_id, $setting->access_token);
        $supported = [];
        foreach ($templates as $template) {
            if (($template['status'] ?? '') !== 'APPROVED' || ($template['category'] ?? '') === 'AUTHENTICATION') {
                continue;
            }
            $fields = [];
            $texts = [];
            foreach ($template['components'] ?? [] as $component) {
                $type = strtolower($component['type'] ?? '');
                if (! in_array($type, ['header', 'body', 'footer', 'buttons'], true)
                    || ($type === 'header' && ($component['format'] ?? 'TEXT') !== 'TEXT')
                    || ($type === 'buttons' && collect($component['buttons'] ?? [])->contains(fn (array $button): bool => ! in_array($button['type'] ?? '', ['URL', 'PHONE_NUMBER', 'QUICK_REPLY'], true) || str_contains($button['url'] ?? '', '{{')))) {
                    continue 2;
                }
                $text = $component['text'] ?? '';
                if ($text !== '') {
                    $texts[$type] = $text;
                }
                preg_match_all('/\{\{\s*([a-z_]+|\d+)\s*\}\}/i', $text, $matches);
                $keys = array_values(array_unique($matches[1]));
                if (($template['parameter_format'] ?? 'POSITIONAL') !== 'NAMED') {
                    sort($keys, SORT_NUMERIC);
                }
                foreach ($keys as $key) {
                    $fields[] = ['component' => $type, 'key' => $key];
                }
            }
            $supported[] = [
                'name' => $template['name'], 'language' => $template['language'],
                'category' => $template['category'], 'parameter_format' => $template['parameter_format'] ?? 'POSITIONAL',
                'text' => implode("\n", $texts), 'texts' => $texts, 'fields' => $fields,
            ];
        }

        return $supported;
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function prepareTemplate(int $tenantId, int $conversationId, array $data): array
    {
        $conversation = $this->repository->conversation($tenantId, $conversationId);
        $template = collect($this->templates($tenantId, $conversationId))
            ->first(fn (array $item): bool => $item['name'] === $data['template_name'] && $item['language'] === $data['language']);
        if ($template === null) {
            throw ValidationException::withMessages(['template_name' => __('whatsapp_window.invalid_template')]);
        }
        $values = $data['parameters'] ?? [];
        if (count($values) !== count($template['fields'])) {
            throw ValidationException::withMessages(['parameters' => __('whatsapp_window.invalid_parameters')]);
        }
        $components = [];
        $texts = $template['texts'];
        foreach ($template['fields'] as $index => $field) {
            $value = trim($values[$index]);
            if ($value === '') {
                throw ValidationException::withMessages(['parameters' => __('whatsapp_window.invalid_parameters')]);
            }
            $parameter = ['type' => 'text', 'text' => $value];
            if ($template['parameter_format'] === 'NAMED') {
                $parameter['parameter_name'] = $field['key'];
            }
            $components[$field['component']][] = $parameter;
            $texts[$field['component']] = preg_replace_callback('/\{\{\s*'.preg_quote($field['key'], '/').'\s*\}\}/', fn (): string => $value, $texts[$field['component']]);
        }

        return [
            'to' => $conversation->wa_id, 'account_id' => $conversation->whatsapp_business_setting_id,
            'name' => $template['name'], 'language' => $template['language'], 'preview' => implode("\n", $texts),
            'components' => collect($components)->map(fn (array $parameters, string $type): array => ['type' => $type, 'parameters' => $parameters])->values()->all(),
        ];
    }
}
