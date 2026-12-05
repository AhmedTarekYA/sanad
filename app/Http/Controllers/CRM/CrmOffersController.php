<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmOfferIndexRequest;
use App\Http\Requests\CRM\CrmOfferRequest;
use App\Http\Resources\CRM\CrmOfferResource;
use App\Services\CRM\CrmOfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmOffersController extends Controller
{
    public function __construct(private CrmOfferService $service) {}

    public function index(CrmOfferIndexRequest $request): View|JsonResponse
    {
        $type = $request->validated('type');
        $offers = $this->service->paginateForUser(Auth::guard('crm')->user(), $type, $request->boolean('available_only'));

        if ($request->expectsJson()) {
            return jsonSuccess([
                'items' => CrmOfferResource::collection($offers->getCollection())->resolve($request),
                'pagination' => ['current_page' => $offers->currentPage(), 'last_page' => $offers->lastPage(), 'total' => $offers->total()],
            ]);
        }

        return view('crm.offers.index', ['pageTitle' => __('crm_offers.title'), 'offers' => $offers, 'type' => $type]);
    }

    public function create(): View
    {
        return view('crm.offers.create', ['pageTitle' => __('crm_offers.create')]);
    }

    public function store(CrmOfferRequest $request): JsonResponse
    {
        $offer = $this->service->storeForUser(Auth::guard('crm')->user(), $request->validated());

        return jsonSuccess(['offer' => (new CrmOfferResource($offer))->resolve($request), 'url' => route('crm.crm_offers.index')], null, 201);
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        $offer = $this->service->findForUser(Auth::guard('crm')->user(), $id);

        if ($request->expectsJson()) {
            return jsonSuccess(['offer' => (new CrmOfferResource($offer))->resolve($request)]);
        }

        return view('crm.offers.show', ['pageTitle' => __('crm_offers.details'), 'offer' => $offer]);
    }

    public function edit(int $id): View
    {
        return view('crm.offers.edit', [
            'pageTitle' => __('crm_offers.edit'),
            'offer' => $this->service->findForUser(Auth::guard('crm')->user(), $id),
        ]);
    }

    public function update(CrmOfferRequest $request, int $id): JsonResponse
    {
        $offer = $this->service->updateForUser(Auth::guard('crm')->user(), $id, $request->validated());

        return jsonSuccess(['offer' => (new CrmOfferResource($offer))->resolve($request), 'url' => route('crm.crm_offers.index')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->service->deleteForUser(Auth::guard('crm')->user(), $id);

        return jsonSuccess();
    }
}
