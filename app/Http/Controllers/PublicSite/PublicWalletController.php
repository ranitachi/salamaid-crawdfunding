<?php

namespace App\Http\Controllers\PublicSite;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\WalletTopup;
use Modules\Payment\App\Services\CreateMayarTopupPaymentAction;

class PublicWalletController
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly CreateMayarTopupPaymentAction $createTopupPayment,
    ) {}

    public function show(Request $request): View
    {
        $wallet = $this->wallet->forUser($request->user());

        return view('public.wallet', [
            'wallet' => $wallet,
            'entries' => $wallet->entries()->paginate(15),
        ]);
    }

    public function topup(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
            'mobile' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{8,24}$/'],
        ]);

        $user = $request->user();
        $wallet = $this->wallet->forUser($user);

        if (! $wallet->isSpendable()) {
            return back()->with('status_error', 'Saku Kebaikan sedang tidak aktif. Hubungi tim Salamaid.');
        }

        $topup = WalletTopup::create([
            'wallet_id' => $wallet->getKey(),
            'amount' => (int) $validated['amount'],
            'status' => 'pending',
        ]);

        try {
            $payment = $this->createTopupPayment->execute(
                $topup,
                $user->name,
                $user->email,
                $validated['mobile'],
                URL::route('public.wallet'),
            );
        } catch (\Throwable $exception) {
            report($exception);
            $topup->forceFill(['status' => 'failed'])->save();

            return back()->withInput()->with('status_error', 'Pengisian saldo belum dapat dibuat. Silakan coba lagi.');
        }

        return redirect()->away($payment->redirect_url);
    }
}
