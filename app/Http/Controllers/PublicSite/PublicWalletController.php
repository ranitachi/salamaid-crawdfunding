<?php

namespace App\Http\Controllers\PublicSite;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\App\Services\WalletWithdrawalService;
use Modules\Donation\Entities\WalletBankAccount;
use Modules\Donation\Entities\WalletTopup;
use Modules\Payment\App\Services\CreateMayarTopupPaymentAction;

class PublicWalletController
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly CreateMayarTopupPaymentAction $createTopupPayment,
        private readonly WalletWithdrawalService $withdrawals,
    ) {}

    public function show(Request $request): View
    {
        $wallet = $this->wallet->forUser($request->user());

        return view('public.wallet', [
            'wallet' => $wallet,
            'available' => $this->wallet->availableAmount($wallet),
            'reserved' => $this->wallet->reservedAmount($wallet),
            'entries' => $wallet->entries()->paginate(15),
            'accounts' => WalletBankAccount::query()->where('user_id', $request->user()->getKey())->latest()->get(),
            'withdrawals' => \Modules\Donation\Entities\WalletWithdrawal::query()
                ->where('wallet_id', $wallet->getKey())->with('bankAccount')->latest()->limit(10)->get(),
        ]);
    }

    public function storeBankAccount(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_code' => ['required', 'string', 'max:20'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            'account_name' => ['required', 'string', 'max:120'],
        ]);

        WalletBankAccount::create($validated + ['user_id' => $request->user()->getKey()]);

        return back()->with('status_message', 'Rekening ditambahkan dan menunggu verifikasi petugas.');
    }

    public function requestWithdrawal(Request $request)
    {
        $validated = $request->validate([
            'bank_account_id' => ['required', 'uuid'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $account = WalletBankAccount::query()
            ->where('user_id', $user->getKey())
            ->whereKey($validated['bank_account_id'])
            ->firstOrFail();

        try {
            $this->withdrawals->request($this->wallet->forUser($user), $account, (int) $validated['amount']);
        } catch (WalletException $exception) {
            return back()->withInput()->with('status_error', $exception->getMessage());
        }

        return back()->with('status_message', 'Pengajuan penarikan dikirim dan sedang ditinjau petugas.');
    }

    public function topup(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.config('wallet.topup.min'), 'max:'.config('wallet.topup.max')],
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
