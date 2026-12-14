<?php

namespace Modules\Donation\App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\App\Services\WalletAuditService;
use Modules\Donation\App\Services\WalletWithdrawalService;
use Modules\Donation\Entities\Wallet;
use Modules\Donation\Entities\WalletBankAccount;
use Modules\Donation\Entities\WalletReconciliation;
use Modules\Donation\Entities\WalletWithdrawal;

/**
 * Peninjauan rekening dan penarikan Saku Kebaikan.
 *
 * Memakai izin payouts.view / payouts.manage: pekerjaannya sama dengan
 * pencairan lembaga dan dikerjakan peran keuangan yang sama.
 */
class WalletAdminController
{
    public function __construct(
        private readonly WalletWithdrawalService $withdrawals,
        private readonly WalletAuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        abort_if($request->user()?->isOrganizationAdmin(), 403);

        $status = $request->string('status')->toString();

        return view('admin.wallet.index', [
            'withdrawals' => WalletWithdrawal::query()
                ->with(['wallet.user', 'bankAccount'])
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'pendingAccounts' => WalletBankAccount::query()->whereNull('verified_at')->with('user')->latest()->get(),
            'summary' => [
                'requested' => WalletWithdrawal::query()->where('status', 'requested')->count(),
                'approved' => WalletWithdrawal::query()->where('status', 'approved')->count(),
                'held' => (int) WalletWithdrawal::query()->whereIn('status', WalletWithdrawal::HOLDING_STATUSES)->sum('amount'),
                'balance' => (int) Wallet::query()->sum('balance_cached'),
            ],
            'reconciliations' => WalletReconciliation::query()->latest('reconciled_on')->limit(14)->get(),
            'inconsistent' => $this->audit->inconsistentWallets(),
        ]);
    }

    /**
     * Petugas mencatat dana yang benar-benar dipegang. Angka ini tidak bisa
     * diambil sistem: saldo merchant dibaca dari dashboard provider dan
     * saldo float dari rekening koran.
     */
    public function recordReconciliation(Request $request, WalletReconciliation $reconciliation)
    {
        $validated = $request->validate([
            'provider_balance' => ['nullable', 'integer', 'min:0'],
            'float_balance' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $reconciliation->forceFill($validated + [
            'checked_by' => $request->user()->getKey(),
            'checked_at' => now(),
        ])->save();

        $shortfall = $reconciliation->shortfall();

        if ($shortfall !== null && $shortfall > 0) {
            return back()->with('status_error', sprintf(
                'Dana yang dipegang kurang Rp%s dari kewajiban ke donatur. Hentikan penarikan dan telusuri.',
                number_format($shortfall, 0, ',', '.'),
            ));
        }

        return back()->with('status', 'Rekonsiliasi dicatat.');
    }

    public function verifyAccount(Request $request, WalletBankAccount $bankAccount)
    {
        $bankAccount->forceFill([
            'verified_at' => now(),
            'verified_by' => $request->user()->getKey(),
            'rejection_reason' => null,
        ])->save();

        return back()->with('status', 'Rekening diverifikasi.');
    }

    public function rejectAccount(Request $request, WalletBankAccount $bankAccount)
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        $bankAccount->forceFill([
            'verified_at' => null,
            'verified_by' => $request->user()->getKey(),
            'rejection_reason' => $validated['reason'],
        ])->save();

        return back()->with('status', 'Rekening ditolak.');
    }

    public function approve(Request $request, WalletWithdrawal $withdrawal)
    {
        return $this->run(fn () => $this->withdrawals->approve($withdrawal, $request->user()), 'Penarikan disetujui.');
    }

    public function reject(Request $request, WalletWithdrawal $withdrawal)
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        return $this->run(
            fn () => $this->withdrawals->reject($withdrawal, $request->user(), $validated['reason']),
            'Penarikan ditolak dan dana dilepas kembali.',
        );
    }

    public function markPaid(Request $request, WalletWithdrawal $withdrawal)
    {
        $request->validate(['evidence' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120']]);

        return $this->run(
            fn () => $this->withdrawals->markPaid($withdrawal, $request->user(), $request->file('evidence')),
            'Penarikan ditandai lunas dan saldo didebit.',
        );
    }

    public function markFailed(Request $request, WalletWithdrawal $withdrawal)
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        return $this->run(
            fn () => $this->withdrawals->markFailed($withdrawal, $request->user(), $validated['reason']),
            'Penarikan ditandai gagal dan dana dilepas kembali.',
        );
    }

    public function downloadEvidence(Request $request, WalletWithdrawal $withdrawal)
    {
        abort_if($request->user()?->isOrganizationAdmin(), 403);
        abort_if($withdrawal->evidence_path === null, 404);

        return Storage::disk('local')->download($withdrawal->evidence_path);
    }

    private function run(callable $action, string $message)
    {
        try {
            $action();
        } catch (WalletException $exception) {
            return back()->with('status_error', $exception->getMessage());
        }

        return back()->with('status', $message);
    }
}
