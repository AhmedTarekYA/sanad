<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmOffer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CrmOfferRepository
{
    public function __construct(private CrmOffer $model) {}

    /** @return LengthAwarePaginator<int, CrmOffer> */
    public function paginateForUser(int $crmUserId, ?string $type = null, bool $availableOnly = false): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->where('crm_user_id', $crmUserId);

        if ($type !== null) {
            $query->where('is_offer', $type === 'offer');
        }

        if ($availableOnly) {
            $query->where(fn (Builder $query) => $query->where('is_offer', false)
                ->orWhere(fn (Builder $query) => $query->where('is_offer', true)->whereDate('ends_at', '>=', today()->toDateString())));
        }

        return $query->latest('id')->paginate(15)->withQueryString();
    }

    public function findForUser(int $crmUserId, int $id): CrmOffer
    {
        return $this->model->newQuery()->where('crm_user_id', $crmUserId)->findOrFail($id);
    }

    /** @param array{price: numeric-string|int|float, discount_type: ?string, discount_value: numeric-string|int|float|null, crm_user_id: int, name: string, ends_at: ?string, is_offer: bool, description: ?string, image: string} $data */
    public function create(array $data): CrmOffer
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array{price: numeric-string|int|float, discount_type: ?string, discount_value: numeric-string|int|float|null, name: string, ends_at: ?string, is_offer?: bool, description: ?string, image?: string} $data */
    public function update(CrmOffer $offer, array $data): CrmOffer
    {
        $offer->update($data);

        return $offer->refresh();
    }

    public function delete(CrmOffer $offer): void
    {
        $offer->delete();
    }
}
