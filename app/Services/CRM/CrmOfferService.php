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
    public function paginateForUser(CrmUser $user, ?string $type = null, bool $availableOnly = false): LengthAwarePaginator
    {
        abort_unless($user->canAccess('crm_offers'), 403);

        return $this->repository->paginateForUser($user->tenantId(), $type, $availableOnly);
    }

    public function findForUser(CrmUser $user, int $id): CrmOffer
    {
        abort_unless($user->canAccess('crm_offers'), 403);

        return $this->repository->findForUser($user->tenantId(), $id);
    }

    /** @param array{price: numeric-string|int|float, currency?: ?string, discount_type?: ?string, discount_value?: numeric-string|int|float|null, name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string, image: UploadedFile} $data */
    public function storeForUser(CrmUser $user, array $data): CrmOffer
    {
        abort_unless($user->canAccess('crm_offers_create'), 403);
        $payload = $this->payload($data);
        $image = uploadFile($data['image'], 'crm/offers/');

        try {
            return DB::transaction(fn (): CrmOffer => $this->repository->create([
                ...$payload,
                'crm_user_id' => $user->tenantId(),
                'image' => $image,
            ]));
        } catch (Throwable $exception) {
            deleteFile($image);

            throw $exception;
        }
    }

    /** @param array{price: numeric-string|int|float, currency?: ?string, discount_type?: ?string, discount_value?: numeric-string|int|float|null, name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string, image?: ?UploadedFile} $data */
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
        foreach (['discount_type', 'discount_value'] as $field) {
            if (! array_key_exists($field, $data)) {
                $data[$field] = $offer->{$field};
            }
        }
        if (! in_array($data['currency'] ?? null, CrmOffer::CURRENCIES, true)) {
            $data['currency'] = $offer->currency_code;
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
     * @param  array{price: numeric-string|int|float, currency?: ?string, discount_type?: ?string, discount_value?: numeric-string|int|float|null, name: string, ends_at?: ?string, is_offer?: bool|int|string, description?: ?string}  $data
     * @return array{price: numeric-string|int|float, currency: string, discount_type: ?string, discount_value: numeric-string|int|float|null, name: string, ends_at: ?string, description: ?string, is_offer: bool}
     */
    private function payload(array $data): array
    {
        $isOffer = (bool) ($data['is_offer'] ?? false);
        if ($isOffer) {
            if (! in_array($data['discount_type'] ?? null, ['percentage', 'fixed'], true) || empty($data['discount_value'])) {
                throw ValidationException::withMessages(['discount_value' => __('crm_offers.discount_required')]);
            }
            $limit = $data['discount_type'] === 'percentage' ? 100 : $data['price'];
            if ($data['discount_value'] > $limit) {
                throw ValidationException::withMessages(['discount_value' => __('crm_offers.discount_limit')]);
            }
        }
        $description = trim((string) ($data['description'] ?? ''));

        return [
            'name' => trim($data['name']),
            'price' => $data['price'],
            'currency' => in_array($data['currency'] ?? null, CrmOffer::CURRENCIES, true) ? $data['currency'] : CrmOffer::DEFAULT_CURRENCY,
            'discount_type' => $isOffer ? $data['discount_type'] : null,
            'discount_value' => $isOffer ? $data['discount_value'] : null,
            'is_offer' => (bool) ($data['is_offer'] ?? false),
            'ends_at' => $data['ends_at'] ?? null,
            'description' => $description !== '' ? $description : null,
        ];
    }
}
