<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmAccountRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CrmAccountService
{
    public function __construct(private CrmAccountRepository $repository) {}

    public function find(int $id): ?CrmUser
    {
        return $this->repository->find($id);
    }

    /** @param array{email: string, password: string} $credentials */
    public function authenticate(array $credentials): CrmUser
    {
        $user = $this->repository->findByEmail($credentials['email']);

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $this->isActive($user)) {
            throw ValidationException::withMessages(['email' => __('auth.crm_account_inactive')]);
        }

        if (! Auth::guard('crm')->attempt($credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return Auth::guard('crm')->user();
    }

    public function tenantAccount(CrmUser $user): CrmUser
    {
        return $user->tenant_owner_id === null
            ? $user
            : $this->repository->find($user->tenantId()) ?? abort(403);
    }

    public function isActive(CrmUser $user): bool
    {
        return $user->is_active && $this->tenantAccount($user)->is_active;
    }

    /**
     * @return array{expired: bool, ends_at: ?string, expires_label: string, remaining_days: ?int, remaining_label: string, server_now: string}
     */
    public function subscription(CrmUser $user): array
    {
        $now = now();
        $endsAt = $this->tenantAccount($user)->subscription_ends_at;
        $expired = $endsAt !== null && $endsAt->lessThanOrEqualTo($now);
        $remainingDays = $endsAt === null
            ? null
            : max(0, (int) ceil(($endsAt->getTimestamp() - $now->getTimestamp()) / 86400));

        return [
            'expired' => $expired,
            'ends_at' => $endsAt?->toIso8601String(),
            'expires_label' => $endsAt?->format('Y/m/d H:i T') ?? '',
            'remaining_days' => $remainingDays,
            'remaining_label' => $remainingDays === null
                ? __('crm_subscription.active')
                : trans_choice('crm_subscription.days_remaining', $remainingDays, ['count' => $remainingDays]),
            'server_now' => $now->toIso8601String(),
        ];
    }

    /** @return array{url: string, email: string, via_whatsapp: bool} */
    public function renewalSupport(CrmUser $user): array
    {
        $user = $this->tenantAccount($user);
        $settings = $this->repository->supportSettings();
        $whatsapp = preg_replace('/\D+/', '', (string) $settings?->whatsapp) ?? '';
        $configuredEmail = trim((string) $settings?->email);
        $email = filter_var($configuredEmail, FILTER_VALIDATE_EMAIL) ? $configuredEmail : 'info@sanadcx.com';
        $message = __('crm_subscription.support_message', ['email' => $user->email]);

        return [
            'url' => $whatsapp !== ''
                ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($message)
                : 'mailto:'.$email.'?subject='.rawurlencode(__('crm_subscription.renewal_subject')).'&body='.rawurlencode($message),
            'email' => $email,
            'via_whatsapp' => $whatsapp !== '',
        ];
    }
}
