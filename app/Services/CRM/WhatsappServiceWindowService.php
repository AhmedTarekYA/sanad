<?php

namespace App\Services\CRM;

use App\Models\CRM\WhatsappBusinessSetting;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Repositories\CRM\WhatsappServiceWindowRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class WhatsappServiceWindowService
{
    private const DEFAULT_TEMPLATE_NAME = 'start_conversation';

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
        return $this->supportedTemplates($this->accountTemplates($tenantId, $conversationId));
    }

    /** @return Collection<int, WhatsappBusinessSetting> */
    public function accounts(int $tenantId): Collection
    {
        return $this->repository->accounts($tenantId);
    }

    public function ensureDefaultTemplates(int $tenantId): void
    {
        foreach ($this->accounts($tenantId) as $account) {
            try {
                $this->ensureDefaultTemplateForAccount($tenantId, $account->id);
            } catch (Throwable $exception) {
                Log::warning('whatsapp.default_template.failed', [
                    'tenant_id' => $tenantId,
                    'account_id' => $account->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function ensureDefaultTemplateForAccount(int $tenantId, int $accountId): void
    {
        foreach ($this->templatesForAccount($tenantId, $accountId) as $template) {
            if (($template['name'] ?? null) === self::DEFAULT_TEMPLATE_NAME) {
                return;
            }
        }

        $this->createTemplate($tenantId, $accountId, [
            'name' => self::DEFAULT_TEMPLATE_NAME,
            'language' => app()->getLocale() === 'ar' ? 'ar' : 'en_US',
            'category' => 'UTILITY',
            'body' => __('whatsapp_window.default_template_body'),
            'examples' => [__('whatsapp_window.default_template_example')],
        ]);
    }

    /** @return array{items: array<int, array<string, mixed>>, statuses: array<int, array<string, string>>} */
    public function catalog(int $tenantId, int $conversationId): array
    {
        $conversation = $this->repository->conversation($tenantId, $conversationId);

        return $this->accountCatalog($tenantId, $conversation->whatsapp_business_setting_id);
    }

    /** @return array{items: array<int, array<string, mixed>>, statuses: array<int, array<string, string>>} */
    public function accountCatalog(int $tenantId, ?int $accountId): array
    {
        $templates = $this->templatesForAccount($tenantId, $accountId);

        return [
            'items' => $this->supportedTemplates($templates),
            'statuses' => array_map(fn (array $template): array => [
                'name' => $template['name'], 'language' => $template['language'], 'status' => $template['status'],
                'category' => $template['category'] ?? '',
                'text' => implode("\n", array_column($template['components'] ?? [], 'text')),
            ], $templates),
        ];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createTemplate(int $tenantId, int $accountId, array $data): array
    {
        $setting = $this->repository->setting($tenantId, $accountId);
        if (! $setting->business_account_id) {
            throw new RuntimeException(__('whatsapp_window.missing_waba'));
        }
        $body = trim($data['body']);
        preg_match_all('/\{\{([1-9][0-9]*)\}\}/', $body, $matches);
        $keys = array_values(array_unique(array_map('intval', $matches[1])));
        sort($keys);
        $expected = $keys === [] ? [] : range(1, count($keys));
        $withoutVariables = preg_replace('/\{\{[1-9][0-9]*\}\}/', '', $body);
        $examples = array_map(trim(...), $data['examples'] ?? []);
        if ($body === '' || $keys !== $expected || str_contains($withoutVariables, '{{') || str_contains($withoutVariables, '}}')
            || count($examples) !== count($keys) || in_array('', $examples, true)) {
            throw ValidationException::withMessages(['body' => __('whatsapp_window.create_variables_error')]);
        }
        $component = ['type' => 'BODY', 'text' => $body];
        if ($examples !== []) {
            $component['example'] = ['body_text' => [$examples]];
        }
        $result = $this->gateway->createMessageTemplate($setting->api_version, $setting->business_account_id, $setting->access_token, [
            'name' => $data['name'], 'language' => $data['language'], 'category' => $data['category'],
            'parameter_format' => 'POSITIONAL', 'components' => [$component],
        ]);

        return ['id' => $result['id'] ?? null, 'status' => $result['status'] ?? 'PENDING',
            'name' => $data['name'], 'language' => $data['language']];
    }

    /** @return array<int, array<string, mixed>> */
    private function accountTemplates(int $tenantId, int $conversationId): array
    {
        $conversation = $this->repository->conversation($tenantId, $conversationId);

        return $this->templatesForAccount($tenantId, $conversation->whatsapp_business_setting_id);
    }

    /** @return array<int, array<string, mixed>> */
    private function templatesForAccount(int $tenantId, ?int $accountId): array
    {
        $setting = $this->repository->setting($tenantId, $accountId);
        if (! $setting->business_account_id) {
            throw new RuntimeException(__('whatsapp_window.missing_waba'));
        }

        return $this->gateway->getMessageTemplates($setting->api_version, $setting->business_account_id, $setting->access_token);
    }

    /** @return array<int, array<string, mixed>> */
    private function supportedTemplates(array $templates): array
    {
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

        return array_merge($this->prepareAccountTemplate($tenantId, $conversation->whatsapp_business_setting_id, $data), [
            'to' => $conversation->wa_id, 'account_id' => $conversation->whatsapp_business_setting_id,
        ]);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function prepareAccountTemplate(int $tenantId, int $accountId, array $data): array
    {
        $template = collect($this->accountCatalog($tenantId, $accountId)['items'])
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
            'name' => $template['name'], 'language' => $template['language'], 'preview' => implode("\n", $texts),
            'components' => collect($components)->map(fn (array $parameters, string $type): array => ['type' => $type, 'parameters' => $parameters])->values()->all(),
        ];
    }
}
