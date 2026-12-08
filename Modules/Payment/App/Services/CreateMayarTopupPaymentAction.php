<?php

namespace Modules\Payment\App\Services;

use Illuminate\Support\Carbon;
use Modules\Donation\Entities\WalletTopup;
use Modules\Payment\Entities\Payment;

/**
 * Pembayaran untuk pengisian Saku Kebaikan.
 *
 * Bentuknya sama dengan pembayaran donasi dan memakai MayarClient yang sama;
 * bedanya hanya pada entitas yang dibayar. Penyelesaiannya tetap melalui
 * ApplyPaymentStatusAction, bukan jalur tersendiri.
 */
class CreateMayarTopupPaymentAction
{
    public function __construct(private readonly MayarClient $client) {}

    public function execute(WalletTopup $topup, string $name, string $email, string $mobile, ?string $redirectUrl = null): Payment
    {
        $expiresAt = now()->addHour();
        $payload = [
            'name' => $name,
            'amount' => (int) $topup->amount,
            'email' => $email,
            'mobile' => $mobile,
            'description' => 'Isi Saku Kebaikan Salamaid',
            'expiredAt' => $expiresAt->utc()->toIso8601String(),
            'extraData' => ['walletTopupId' => $topup->id],
        ];

        if ($redirectUrl) {
            $payload['redirectUrl'] = $redirectUrl;
        }

        $data = $this->client->createPaymentRequest($payload);
        $transactionId = (string) ($data['transactionId'] ?? '');

        if ($transactionId === '' || empty($data['link'])) {
            throw new \RuntimeException('Response Mayar tidak memiliki transactionId atau link.');
        }

        return Payment::updateOrCreate(
            ['payable_type' => 'wallet_topup', 'payable_id' => $topup->id],
            [
                'provider' => 'mayar',
                'order_id' => $transactionId,
                'channel_code' => 'mayar_checkout',
                'redirect_url' => $data['link'],
                'status' => 'pending',
                'expired_at' => $this->expiry($data['expiredAt'] ?? null, $expiresAt),
                'raw_request_json' => $payload,
            ],
        );
    }

    private function expiry(mixed $value, Carbon $fallback): Carbon
    {
        try {
            if (is_numeric($value)) {
                $timestamp = (int) $value;
                $expiry = $timestamp >= 100_000_000_000
                    ? Carbon::createFromTimestampMs($timestamp)
                    : ($timestamp >= 1_000_000_000 ? Carbon::createFromTimestamp($timestamp) : null);
            } elseif (is_string($value) && trim($value) !== '') {
                $expiry = Carbon::parse($value);
            } else {
                $expiry = null;
            }

            return $expiry?->isFuture() ? $expiry : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
