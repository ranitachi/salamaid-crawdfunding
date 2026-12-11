<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Modules\Catalog\Entities\Campaign;
use Modules\Donation\App\Services\PlatformFeeService;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\Donation;
use Modules\Payment\App\Services\CreateMayarPaymentAction;
use Modules\Payment\Entities\Payment;
use Modules\Payment\Entities\PaymentChannel;

class PublicDonationCheckoutService
{
    public function __construct(
        private readonly CreateMayarPaymentAction $createPayment,
        private readonly WalletService $wallet,
        private readonly PlatformFeeService $fee,
    ) {}

    /** @return array{donation: Donation, payment: ?Payment} */
    public function create(Campaign $campaign, array $input): array
    {
        if (($input['payment_method'] ?? 'mayar') === 'wallet') {
            return ['donation' => $this->createFromWallet($campaign, $input), 'payment' => null];
        }

        // gross_amount adalah yang benar-benar ditagihkan, karena nilai itu
        // pula yang dikirim ke penyedia pembayaran.
        $quote = $this->fee->quote($campaign, (int) $input['amount']);

        $donation = Donation::create([
            'campaign_id' => $campaign->getKey(),
            'user_id' => auth()->id(),
            'gross_amount' => $quote['charge'],
            'fee_platform' => $quote['fee'],
            'fee_channel' => 0,
            'net_amount' => $quote['net'],
            'method' => 'mayar',
            'anonymous' => (bool) ($input['anonymous'] ?? false),
            'message' => $input['message'] ?? null,
            'status' => 'pending',
        ]);

        $statusUrl = URL::temporarySignedRoute('public.payments.status', now()->addDay(), ['donation' => $donation->getKey()]);
        $payment = $this->createPayment->execute($donation, $input['name'], $input['email'], $input['mobile'], $statusUrl);

        return compact('donation', 'payment');
    }

    /**
     * Donasi yang dibayar dari Saku Kebaikan: tidak ada pembayaran ke
     * provider. Pendebitan saldo dan pembuatan donasi berada dalam satu
     * transaksi supaya saldo tidak pernah berkurang tanpa donasi, atau
     * sebaliknya.
     */
    private function createFromWallet(Campaign $campaign, array $input): Donation
    {
        $user = auth()->user();

        if ($user === null) {
            throw new RuntimeException('Saku Kebaikan hanya bisa dipakai setelah masuk akun.');
        }

        $quote = $this->fee->quote($campaign, (int) $input['amount']);
        $wallet = $this->wallet->forUser($user);

        return DB::transaction(function () use ($campaign, $input, $user, $quote, $wallet) {
            $donation = Donation::create([
                'campaign_id' => $campaign->getKey(),
                'user_id' => $user->getKey(),
                'gross_amount' => $quote['charge'],
                'fee_platform' => $quote['fee'],
                'fee_channel' => 0,
                'net_amount' => $quote['net'],
                'method' => 'wallet',
                'anonymous' => (bool) ($input['anonymous'] ?? false),
                'message' => $input['message'] ?? null,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // Saldo didebit sebesar yang ditagihkan, bukan nominal donasinya,
            // supaya mode biaya ke donatur tetap berlaku dari Saku Kebaikan.
            $this->wallet->debit($wallet, $quote['charge'], 'donation', 'donation', (string) $donation->getKey());

            return $donation;
        });
    }

    public function campaign(string $slug): ?Campaign
    {
        if (! Schema::hasTable('campaigns') || ! Schema::hasTable('organizations')) return null;

        return Campaign::query()->published()->where('slug', $slug)
            ->whereHas('organization', fn ($query) => $query->where('status', 'verified'))
            ->with('organization:id,name,slug,status,logo_url,banner_url,tagline,primary_color,secondary_color,description,address,contact_email,contact_phone,website_url,instagram_url,facebook_url,whatsapp_url')
            ->first();
    }

    public function regenerate(Donation $donation, ?string $mobile = null): Payment
    {
        $donation->loadMissing(['campaign', 'payment', 'user']);
        $payment = $donation->payment;

        if (! in_array((string) $donation->status, ['pending', 'expired'], true)
            || ($payment && $payment->provider !== 'mayar')
            || $payment?->status === 'paid') {
            throw new RuntimeException('Donasi ini tidak memerlukan link pembayaran baru.');
        }

        $request = is_array($payment?->raw_request_json) ? $payment->raw_request_json : [];
        $name = trim((string) ($request['name'] ?? $donation->user?->name));
        $email = trim((string) ($request['email'] ?? $donation->user?->email));
        $mobile = trim((string) ($mobile ?: ($request['mobile'] ?? '')));

        if ($name === '' || $email === '' || $mobile === '') {
            throw new RuntimeException('Data kontak donasi tidak lengkap untuk membuat link baru.');
        }

        $statusUrl = URL::temporarySignedRoute('public.payments.status', now()->addDay(), ['donation' => $donation->getKey()]);

        return $this->createPayment->execute($donation, $name, $email, $mobile, $statusUrl);
    }

    public function channels()
    {
        if (! Schema::hasTable('payment_channels')) return collect();
        return PaymentChannel::query()->where('active', true)->orderBy('label')->get(['id', 'provider', 'code', 'method', 'label']);
    }
}
