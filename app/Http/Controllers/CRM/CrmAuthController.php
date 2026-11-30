<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmLoginRequest;
use App\Services\CRM\CrmAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmAuthController extends Controller
{
    public function __construct(private CrmAccountService $accounts) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('crm')->check()) {
            return redirect()->route('crm.dashboard');
        }

        return view('crm.auth.login');
    }

    public function showLoginn(): View|RedirectResponse
    {
        if (Auth::guard('crm')->check()) {
            return redirect()->route('crm.dashboard');
        }

        return view('crm.auth.loginn');
    }

    public function login(CrmLoginRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->accounts->authenticate($request->validated());
        $request->session()->regenerate();
        $subscription = $this->accounts->subscription($user);
        $destination = $subscription['expired'] ? route('crm.subscription.expired') : route('crm.dashboard');

        if ($request->expectsJson()) {
            return jsonSuccess(['url' => $destination], __('auth.login successful'));
        }

        return $subscription['expired'] ? redirect()->to($destination) : redirect()->intended($destination);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('crm')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/login');
    }
}
