<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmOfferRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CrmOfferService
{
    public function __construct(private CrmOfferRepository $repository) {}

    /** @return LengthAwarePaginator<int, CrmOffer> */
    public function paginateForUser(CrmUser $user, ?string $type = null): LengthAwarePaginator
    {
        abort_unless($user->canAccess('crm_offers'), 403);

        return $this->repository->paginateForUser($user->tenantId(), $type);
    }

    public function findForUser(CrmUser $user, int $id): CrmOffer
    {
        abort_unless($user->canAccess('crm_offers'), 403);

        return $this->repository->findForUser($user->tenantId(), $id);
    }

    /** @param array{name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string, image: UploadedFile} $data */
    public function storeForUser(CrmUser $user, array $data): CrmOffer
    {
        abort_unless($user->canAccess('crm_offers_create'), 403);
        $image = uploadFile($data['image'], 'crm/offers/');

        try {
            return DB::transaction(fn (): CrmOffer => $this->repository->create([
                ...$this->payload($data),
                'crm_user_id' => $user->tenantId(),
                'image' => $image,
            ]));
        } catch (Throwable $exception) {
            deleteFile($image);

            throw $exception;
        }
    }

    /** @param array{name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string, image?: ?UploadedFile} $data */
    public function updateForUser(CrmUser $user, int $id, array $data): CrmOffer
    {
        abort_unless($user->canAccess('crm_offers_edit'), 403);
        $offer = $this->repository->findForUser($user->tenantId(), $id);
        if (! array_key_exists('is_offer', $data)) {
            $data['is_offer'] = $offer->is_offer;
        }
        if ($data['is_offer'] && empty($data['ends_at'])) {
            throw ValidationException::withMessages([
                'ends_at' => __('validation.required', ['attribute' => __('crm_offers.ends_at')]),
            ]);
        }
        $oldImage = $offer->image;
        $payload = $this->payload($data);
        $image = isset($data['image']) ? uploadFile($data['image'], 'crm/offers/') : null;

        if ($image !== null) {
            $payload['image'] = $image;
        }

        try {
            $offer = DB::transaction(fn (): CrmOffer => $this->repository->update($offer, $payload));
        } catch (Throwable $exception) {
            if ($image !== null) {
                deleteFile($image);
            }

            throw $exception;
        }

        if ($image !== null) {
            deleteFile($oldImage);
        }

        return $offer;
    }

    public function deleteForUser(CrmUser $user, int $id): void
    {
        abort_unless($user->canAccess('crm_offers_delete'), 403);
        $offer = $this->repository->findForUser($user->tenantId(), $id);
        DB::transaction(fn () => $this->repository->delete($offer));
        deleteFile($offer->image);
    }

    /**
     * @param  array{name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string}  $data
     * @return array{name: string, ends_at: ?string, description: ?string, is_offer: bool}
     */
    private function payload(array $data): array
    {
        $description = trim((string) ($data['description'] ?? ''));

        return [
            'name' => trim($data['name']),
            'is_offer' => (bool) ($data['is_offer'] ?? false),
            'ends_at' => $data['ends_at'] ?? null,
            'description' => $description !== '' ? $description : null,
        ];
    }
}
