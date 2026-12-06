<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmAiAssistantRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CrmAiAssistantService
{
    public const MAX_DOCUMENTS = 10;

    public const MAX_FILE_SIZE_KB = 10240;

    public function __construct(private CrmAiAssistantRepository $repository) {}

    public static function maxFileSizeKb(): int
    {
        return (int) min(self::MAX_FILE_SIZE_KB, floor(UploadedFile::getMaxFilesize() / 1024));
    }

    public static function maxRequestSizeBytes(): int
    {
        return ini_parse_quantity((string) ini_get('post_max_size'));
    }

    public function findForUser(CrmUser $user): ?CrmAiAssistant
    {
        abort_unless($user->canAccess('ai_assistant'), 403);

        return $this->repository->findForUser($user->tenantId());
    }

    /**
     * @param  array{description?: ?string, documents?: array<int, UploadedFile>, remove_documents?: array<int, string>, mode?: string, timezone?: ?string, business_hours?: array<string, mixed>}  $data
     */
    public function saveForUser(CrmUser $user, array $data): void
    {
        abort_unless($user->canAccess('ai_assistant'), 403);
        $uploadedPaths = [];
        $removedPaths = [];

        try {
            DB::transaction(function () use ($user, $data, &$uploadedPaths, &$removedPaths): void {
                $assistant = $this->repository->lockForUser($user->tenantId());
                $documents = collect($assistant->documents ?? []);
                $removeIds = $data['remove_documents'] ?? [];

                abort_if(array_diff($removeIds, $documents->pluck('id')->all()) !== [], 404);
                $removedPaths = $documents->whereIn('id', $removeIds)->pluck('path')->all();
                $retained = $documents->whereNotIn('id', $removeIds)->values()->all();

                if (count($retained) + count($data['documents'] ?? []) > self::MAX_DOCUMENTS) {
                    throw ValidationException::withMessages(['documents' => __('crm_ai.too_many_files', ['count' => self::MAX_DOCUMENTS])]);
                }

                foreach ($data['documents'] ?? [] as $file) {
                    $path = $file->store('crm/ai-assistant/'.$user->tenantId(), 'local');

                    if ($path === false) {
                        throw new RuntimeException('Unable to store assistant document.');
                    }

                    $uploadedPaths[] = $path;
                    $retained[] = [
                        'id' => (string) Str::uuid(),
                        'name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'size' => $file->getSize(),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    ];
                }

                $description = trim((string) ($data['description'] ?? ''));
                $this->repository->update($assistant, [
                    'description' => $description !== '' ? $description : null,
                    'documents' => $retained,
                    'mode' => $data['mode'] ?? $assistant->mode,
                    'timezone' => $data['timezone'] ?? $assistant->timezone,
                    'business_hours' => $data['business_hours'] ?? $assistant->business_hours,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($uploadedPaths);

            throw $exception;
        }

        Storage::disk('local')->delete($removedPaths);
    }

    public function downloadForUser(CrmUser $user, string $documentId): StreamedResponse
    {
        $assistant = $this->findForUser($user);
        $document = collect($assistant?->documents ?? [])->firstWhere('id', $documentId);
        abort_if($document === null, 404);
        abort_unless(Storage::disk('local')->exists($document['path']), 404);

        return Storage::disk('local')->download($document['path'], $document['name'], [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
