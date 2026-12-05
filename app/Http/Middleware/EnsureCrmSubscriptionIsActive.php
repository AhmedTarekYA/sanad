<?php

namespace App\Http\Middleware;

use App\Services\CRM\CrmAccountService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCrmSubscriptionIsActive
{
    public function __construct(private CrmAccountService $accounts) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('crm.logout')) {
            return $next($request);
        }

        $user = $this->accounts->find((int) Auth::guard('crm')->id());

        if ($user === null || ! $this->accounts->isActive($user)) {
            Auth::guard('crm')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => __('auth.crm_account_inactive'), 'redirect_url' => route('crm.login')], 401)
                : redirect()->route('crm.login')->withErrors(['email' => __('auth.crm_account_inactive')]);
        }

        Auth::guard('crm')->setUser($user);
        $subscription = $this->accounts->subscription($user);

        if ($subscription['expired'] && ! $request->routeIs('crm.subscription.*')) {
            return $request->expectsJson()
                ? response()->json([
                    'code' => 'subscription_expired',
                    'message' => __('crm_subscription.expired_title'),
                    'redirect_url' => route('crm.subscription.expired'),
                ], 402)
                : redirect()->route('crm.subscription.expired');
        }

        view()->share('crmSubscription', $subscription);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
