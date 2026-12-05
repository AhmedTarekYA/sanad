<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Services\CRM\CrmAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmSubscriptionController extends Controller
{
    public function __construct(private CrmAccountService $accounts) {}

    public function expired(Request $request): View|RedirectResponse
    {
        $user = Auth::guard('crm')->user();
        $subscription = $this->accounts->subscription($user);

        if (! $subscription['expired']) {
            return redirect()->route('crm.dashboard');
        }

        return view('crm.subscription-expired', [
            'subscription' => $subscription,
            'accountEmail' => $this->accounts->tenantAccount($user)->email,
            'support' => $this->accounts->renewalSupport($user),
            'renewalPending' => $request->boolean('check'),
        ]);
    }

    public function status(): JsonResponse
    {
        return response()->json($this->accounts->subscription(Auth::guard('crm')->user()));
    }
}
