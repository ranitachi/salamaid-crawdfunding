<?php

namespace App\Services;

use App\Models\User;
use Modules\Core\Entities\Organization;
use Modules\Donation\App\Services\WalletService;
use Modules\Operations\App\Services\Admin\PayoutBalanceService;

/**
 * Konteks pengunjung untuk shell publik: identitas, jumlah notifikasi belum
 * dibaca, dan ringkasan dana yang relevan dengan perannya.
 *
 * Angka dana selalu berasal dari data nyata: saldo siap cair milik
 * PayoutBalanceService untuk lembaga, dan saldo buku besar Saku Kebaikan
 * untuk donatur.
 */
class PublicViewerService
{
    public function __construct(
        private readonly PayoutBalanceService $balance,
        private readonly WalletService $wallet,
    ) {}

    /** @return array<string, mixed> */
    public function context(?User $user): array
    {
        if ($user === null) {
            return ['authenticated' => false, 'organization' => null, 'unreadCount' => 0, 'wallet' => null];
        }

        $organization = $this->managedOrganization($user);

        return [
            'authenticated' => true,
            'organization' => $organization,
            'unreadCount' => $user->unreadNotifications()->count(),
            'wallet' => $organization ? $this->organizationWallet($organization) : $this->donorWallet($user),
            'walletBalance' => $organization ? null : $this->wallet->balance($user),
        ];
    }

    private function managedOrganization(User $user): ?Organization
    {
        if (! $user->isOrganizationAdmin()) {
            return null;
        }

        return Organization::query()->whereIn('id', $user->managedOrganizationIds())->first();
    }

    /** @return array<string, mixed> */
    private function organizationWallet(Organization $organization): array
    {
        return [
            'eyebrow' => 'Kas organisasi',
            'title' => $organization->name,
            'amount' => $this->balance->availableAmount((string) $organization->getKey()),
            'caption' => 'Saldo siap diajukan untuk pencairan',
            'actions' => [
                ['icon' => 'add_circle', 'tint' => '', 'label' => 'Galang baru', 'url' => route('admin.campaigns.create')],
                ['icon' => 'payments', 'tint' => 'teal', 'label' => 'Pencairan', 'url' => route('admin.payouts.index')],
                ['icon' => 'campaign', 'tint' => 'amber', 'label' => 'Kabar terbaru', 'url' => route('admin.campaigns.index')],
                ['icon' => 'domain', 'tint' => 'green', 'label' => 'Profil lembaga', 'url' => $organization->slug ? route('public.organizations.show', $organization->slug) : route('public.organizations.index')],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function donorWallet(User $user): array
    {
        return [
            'eyebrow' => 'Saku Kebaikan',
            'title' => $user->name,
            'amount' => $this->wallet->balance($user),
            'caption' => 'Saldo siap dipakai berdonasi tanpa isi ulang data pembayaran',
            'actions' => [
                ['icon' => 'add_circle', 'tint' => '', 'label' => 'Isi saldo', 'url' => route('public.wallet')],
                ['icon' => 'volunteer_activism', 'tint' => 'teal', 'label' => 'Donasi saya', 'url' => route('public.donations')],
                ['icon' => 'grid_view', 'tint' => 'amber', 'label' => 'Semua program', 'url' => route('public.program')],
                ['icon' => 'mail', 'tint' => 'green', 'label' => 'Inbox', 'url' => route('public.inbox')],
            ],
        ];
    }
}
