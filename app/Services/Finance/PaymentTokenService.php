<?php

namespace App\Services\Finance;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentTokenService
{
    private const TTL_MINUTES = 30;

    public function issue(Invoice $invoice, User $user): string
    {
        $token = Str::random(64);
        $sessionHash = hash('sha256', (string) app('session')->getId());

        Cache::put(
            $this->tokenKey($token),
            [
                'invoice_id' => (int) $invoice->getKey(),
                'user_id' => (int) $user->getKey(),
                'session_hash' => $sessionHash,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
            ],
            now()->addMinutes(self::TTL_MINUTES)
        );

        return $token;
    }

    public function claim(Invoice $invoice, User $user, string $token): void
    {
        $payload = Cache::get($this->tokenKey($token));

        if (! is_array($payload)
            || ($payload['invoice_id'] ?? null) !== (int) $invoice->getKey()
            || ($payload['user_id'] ?? null) !== (int) $user->getKey()
            || ! hash_equals(
                (string) ($payload['session_hash'] ?? ''),
                hash('sha256', (string) app('session')->getId())
            )
            || (int) ($payload['expires_at'] ?? 0) <= now()->getTimestamp()
        ) {
            throw $this->invalidToken();
        }

        $claimed = Cache::add(
            $this->claimKey($token),
            true,
            now()->addMinutes(self::TTL_MINUTES)
        );

        if (! $claimed) {
            throw $this->invalidToken();
        }
    }

    private function tokenKey(string $token): string
    {
        return 'payment-token:'.hash('sha256', $token);
    }

    private function claimKey(string $token): string
    {
        return 'payment-token-claimed:'.hash('sha256', $token);
    }

    private function invalidToken(): ValidationException
    {
        return ValidationException::withMessages([
            'token_idempotensi' => 'Token pembayaran tidak valid atau sudah digunakan. Muat ulang formulir pembayaran.',
        ]);
    }
}