<?php

namespace App\Services;

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TwoFactorAuthService
{
    protected $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function generateSecretKey(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function getQRCodeUrl(User $user, string $secret): string
    {
        $companyName = $user->company->name;
        $appName = config('app.name');

        return $this->google2fa->getQRCodeUrl(
            $appName . ' - ' . $companyName,
            $user->email,
            $secret
        );
    }

    public function verifyKey(string $secret, string $key): bool
    {
        return $this->google2fa->verifyKey($secret, $key);
    }

    public function enableTwoFactor(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) {
            return false;
        }

        if (!$this->verifyKey($user->two_factor_secret, $code)) {
            return false;
        }

        // Generate recovery codes
        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_recovery_codes' => encrypt($recoveryCodes->toJson())
        ]);

        return true;
    }

    public function disableTwoFactor(User $user): void
    {
        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null
        ]);
    }

    public function generateRecoveryCodes(): Collection
    {
        return collect(range(1, 8))->map(function () {
            return Str::random(10) . '-' . Str::random(10);
        });
    }

    public function getRecoveryCodes(User $user): Collection
    {
        if (!$user->two_factor_recovery_codes) {
            return collect();
        }

        return collect(json_decode(decrypt($user->two_factor_recovery_codes)));
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $recoveryCodes = $this->getRecoveryCodes($user);

        if (!$recoveryCodes->contains($code)) {
            return false;
        }

        // Remove used recovery code
        $remainingCodes = $recoveryCodes->reject(function ($recoveryCode) use ($code) {
            return $recoveryCode === $code;
        });

        $user->update([
            'two_factor_recovery_codes' => encrypt($remainingCodes->toJson())
        ]);

        return true;
    }

    public function regenerateRecoveryCodes(User $user): Collection
    {
        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_recovery_codes' => encrypt($recoveryCodes->toJson())
        ]);

        return $recoveryCodes;
    }
}