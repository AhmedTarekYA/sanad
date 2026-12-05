<?php

namespace App\Services\Sanad;

use App\Models\CRM\CrmContactNote;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Repositories\CRM\WhatsappContactRepository;
use App\Services\MainService;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class WhatsappContactService extends MainService
{
    public function __construct(
        protected WhatsappContact $contact,
        protected WhatsappMessage $message,
        private WhatsappContactRepository $repository,
    ) {
        $this->model = $contact;
        $this->fileFolder = null;
        $this->files = [];
    }

    public function saveFromConversation(CrmUser $user, int $conversationId, string $name): WhatsappContact
    {
        abort_unless($user->canAccess('whatsapp_chat') && $user->canAccess('whatsapp_contacts'), 403);
        $conversation = $this->repository->conversation($user->tenantId(), $conversationId);

        return DB::transaction(fn (): WhatsappContact => $this->repository->saveConversationContact($user->tenantId(), $conversation, trim($name)));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listForUser(CrmUser $user, array $filters = []): Paginator
    {
        $limit = (int) ($filters['limit'] ?? 25);
        $limit = max(1, min($limit, 200));

        $query = $this->contact->query()
            ->where('crm_user_id', $user->tenantId());

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $digits = preg_replace('/\D+/', '', $search) ?? '';
            $query->where(function ($query) use ($search, $digits): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('wa_id', 'like', '%'.($digits !== '' ? $digits : $search).'%');
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate($limit)
            ->appends($filters);
    }

    public function findForUser(CrmUser $user, int $id): ?WhatsappContact
    {
        return $this->contact->query()
            ->where('crm_user_id', $user->tenantId())
            ->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function detailsForUser(CrmUser $user, int $id): array
    {
        $contact = $this->findForUser($user, $id);

        abort_if($contact === null, 404);

        $messages = $this->message->query()
            ->where('crm_user_id', $user->tenantId())
            ->where(function ($query) use ($contact): void {
                $query->where('from_wa_id', $contact->wa_id)
                    ->orWhere('to_wa_id', $contact->wa_id);
            });

        $totalMessages = (clone $messages)->count();

        $history = (clone $messages)
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'wamid', 'direction', 'from_wa_id', 'to_wa_id', 'type', 'body', 'wa_timestamp', 'created_at']);

        $totalConversations = WhatsappConversation::query()
            ->where('crm_user_id', $user->tenantId())
            ->where('wa_id', $contact->wa_id)
            ->count();

        return [
            'contact' => $contact,
            'stats' => [
                'last_activity' => $contact->last_activity,
                'total_conversations' => $totalConversations,
                'total_messages' => $totalMessages,
                'registered_at' => $contact->registered_at ?? $contact->created_at,
            ],
            'conversation_history' => $history,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeForUser(CrmUser $user, array $data): WhatsappContact
    {
        $waId = $this->normalizeWaId((string) ($data['wa_id'] ?? ''));
        $contact = $waId === ''
            ? $this->contact->query()->make(['crm_user_id' => $user->tenantId(), 'wa_id' => null, 'registered_at' => now()])
            : $this->contact->query()->firstOrCreate(
                ['crm_user_id' => $user->tenantId(), 'wa_id' => $waId],
                ['registered_at' => now()]
            );

        $contact->fill($this->contactPayload($data));

        if ($contact->registered_at === null) {
            $contact->registered_at = now();
        }

        $contact->save();

        return $contact;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForUser(CrmUser $user, int $id, array $data): WhatsappContact
    {
        $contact = $this->findForUser($user, $id);

        abort_if($contact === null, 404);

        $contact->fill($this->contactPayload($data));
        $contact->save();

        return $contact;
    }

    public function deleteForUser(CrmUser $user, int $id): bool
    {
        $contact = $this->findForUser($user, $id);

        if ($contact === null) {
            return false;
        }

        return (bool) $contact->delete();
    }

    /**
     * @return array<string, int|array<int, array<string, mixed>>>
     */
    public function importForUser(CrmUser $user, string $path): array
    {
        try {
            $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable) {
            return ['created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []];
        }

        $header = array_shift($rows);
        $map = [];

        foreach (($header ?: []) as $index => $column) {
            $map[strtolower(trim((string) $column))] = $index;
        }

        $created = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $waId = $this->normalizeWaId((string) $this->csvGet($row, $map, ['wa_id', 'waid', 'phone', 'number']));

            $contact = $waId === ''
                ? $this->contact->query()->make(['crm_user_id' => $user->tenantId(), 'wa_id' => null])
                : $this->contact->query()->firstOrNew(['crm_user_id' => $user->tenantId(), 'wa_id' => $waId]);
            $isNew = ! $contact->exists;

            if ($isNew) {
                $contact->registered_at = now();
            }

            $name = $this->csvGet($row, $map, ['name']);
            $email = $this->csvGet($row, $map, ['email']);
            $source = $this->csvGet($row, $map, ['source']);
            $note = $this->csvGet($row, $map, ['note', 'notes']);

            if ($name !== null && trim($name) !== '') {
                $contact->name = trim($name);
            }
            if ($email !== null && trim($email) !== '') {
                $contact->email = trim($email);
            }
            if ($source !== null && trim($source) !== '') {
                $contact->source = trim($source);
            }
            if ($note !== null && trim($note) !== '') {
                $contact->note = trim($note);
            }

            $customFields = $this->csvGet($row, $map, ['custom_fields', 'customfields']);
            if ($customFields !== null && trim($customFields) !== '') {
                $decoded = json_decode($customFields, true);
                if (is_array($decoded)) {
                    $contact->custom_fields = $decoded;
                }
            }

            $contact->save();

            if ($isNew) {
                $created++;
            } else {
                $updated++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function contactNotesForUser(CrmUser $user, int $contactId, int $limit = 50): array
    {
        $contact = $this->findForUser($user, $contactId);
        abort_if($contact === null, 404);

        $limit = max(1, min($limit, 200));

        $notes = CrmContactNote::query()
            ->with(['crmUser:id,name'])
            ->where('whatsapp_contact_id', $contact->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (CrmContactNote $note): array => [
                'id' => $note->id,
                'whatsapp_contact_id' => $note->whatsapp_contact_id,
                'crm_user_id' => $note->crm_user_id,
                'note' => $note->note,
                'created_at' => $note->created_at,
                'updated_at' => $note->updated_at,
                'user' => $note->crmUser
                    ? ['id' => $note->crmUser->id, 'name' => $note->crmUser->name]
                    : null,
            ])
            ->values()
            ->toArray();

        return $notes;
    }

    public function storeContactNoteForUser(CrmUser $user, int $contactId, string $note): CrmContactNote
    {
        $contact = $this->findForUser($user, $contactId);
        abort_if($contact === null, 404);

        return CrmContactNote::query()->create([
            'whatsapp_contact_id' => $contact->id,
            'crm_user_id' => $user->id,
            'note' => trim($note),
        ]);
    }

    public function updateContactNoteForUser(CrmUser $user, int $contactId, int $noteId, string $note): CrmContactNote
    {
        $contact = $this->findForUser($user, $contactId);
        abort_if($contact === null, 404);

        $noteModel = CrmContactNote::query()
            ->where('whatsapp_contact_id', $contact->id)
            ->find($noteId);

        abort_if($noteModel === null, 404);

        $noteModel->note = trim($note);
        $noteModel->save();

        return $noteModel;
    }

    public function deleteContactNoteForUser(CrmUser $user, int $contactId, int $noteId): bool
    {
        $contact = $this->findForUser($user, $contactId);
        abort_if($contact === null, 404);

        $noteModel = CrmContactNote::query()
            ->where('whatsapp_contact_id', $contact->id)
            ->find($noteId);

        if ($noteModel === null) {
            return false;
        }

        return (bool) $noteModel->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function contactPayload(array $data): array
    {
        return [
            'name' => $this->nullableString($data['name'] ?? null),
            'profile_pic' => $this->nullableString($data['profile_pic'] ?? null),
            'email' => $this->nullableString($data['email'] ?? null),
            'source' => $this->nullableString($data['source'] ?? null),
            'note' => $this->nullableString($data['note'] ?? null),
            'custom_fields' => $data['custom_fields'] ?? null,
        ];
    }

    /**
     * @param  array<int, mixed>|string  $values
     * @return array<int, int>
     */
    protected function normalizeIds(array|string $values): array
    {
        if (is_string($values)) {
            $values = explode(',', $values);
        }

        return array_values(array_filter(array_map('intval', $values)));
    }

    protected function normalizeWaId(string $value): string
    {
        return preg_replace('/\D+/', '', trim($value)) ?? '';
    }

    /**
     * @param  array<int, string|null>  $row
     * @param  array<string, int>  $map
     * @param  array<int, string>  $keys
     */
    protected function csvGet(array $row, array $map, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $map)) {
                continue;
            }

            $value = $row[$map[$key]] ?? null;

            return $value === null ? null : (string) $value;
        }

        return null;
    }

    protected function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
