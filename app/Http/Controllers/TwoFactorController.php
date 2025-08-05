<?php

namespace App\Http\Controllers;

use App\Services\TwoFactorAuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TwoFactorController extends Controller
{
    protected $twoFactorService;

    public function __construct(TwoFactorAuthService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    public function setup(): JsonResponse
    {
        $user = auth()->user();

        if ($user->hasTwoFactorEnabled()) {
            return response()->json([
                'message' => 'Two-factor authentication is already enabled'
            ], 422);
        }

        $secret = $this->twoFactorService->generateSecretKey();
        $qrCodeUrl = $this->twoFactorService->getQRCodeUrl($user, $secret);

        // Store secret temporarily (not activated yet)
        $user->update(['two_factor_secret' => $secret]);

        return response()->json([
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl
        ]);
    }

    public function enable(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|size:6'
        ]);

        $user = auth()->user();

        if (!$this->twoFactorService->enableTwoFactor($user, $request->code)) {
            return response()->json([
                'message' => 'Invalid verification code'
            ], 422);
        }

        $recoveryCodes = $this->twoFactorService->getRecoveryCodes($user);

        return response()->json([
            'message' => 'Two-factor authentication enabled successfully',
            'recovery_codes' => $recoveryCodes
        ]);
    }

    public function disable(Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required|string'
        ]);

        $user = auth()->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid password'
            ], 422);
        }

        $this->twoFactorService->disableTwoFactor($user);

        return response()->json([
            'message' => 'Two-factor authentication disabled successfully'
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string'
        ]);

        $user = auth()->user();
        $code = $request->code;

        // Try TOTP code first
        if (strlen($code) === 6 && $this->twoFactorService->verifyKey($user->two_factor_secret, $code)) {
            return response()->json(['verified' => true]);
        }

        // Try recovery code
        if (strlen($code) > 6 && $this->twoFactorService->useRecoveryCode($user, $code)) {
            return response()->json([
                'verified' => true,
                'recovery_code_used' => true
            ]);
        }

        return response()->json([
            'message' => 'Invalid verification code'
        ], 422);
    }

    public function regenerateRecoveryCodes(): JsonResponse
    {
        $user = auth()->user();

        if (!$user->hasTwoFactorEnabled()) {
            return response()->json([
                'message' => 'Two-factor authentication is not enabled'
            ], 422);
        }

        $recoveryCodes = $this->twoFactorService->regenerateRecoveryCodes($user);

        return response()->json([
            'recovery_codes' => $recoveryCodes
        ]);
    }
}