<?php

namespace App\Services;

use App\Models\User;
use Modules\Core\Entities\Organization;
use Modules\Donation\Entities\Donation;
use Modules\Operations\App\Services\Admin\PayoutBalanceService;

/**
 * Konteks pengunjung untuk shell publik: identitas, jumlah notifikasi belum
 * dibaca, dan ringkasan dana yang relevan dengan perannya.
 *
 * Angka dana diambil dari data yang sudah ada. Untuk lembaga dipakai saldo
 * siap cair milik PayoutBalanceService; untuk donatur dipakai total donasi
 * berstatus paid. Aplikasi belum punya dompet/saldo titipan, jadi tidak ada
 * nilai yang dikarang di sini.
 */
class PublicViewerService
{
    public function __construct(private readonly PayoutBalanceService $balance) {}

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
            'eyebrow' => 'Jejak kebaikan',
            'title' => $user->name,
            'amount' => (int) Donation::query()->where('user_id', $user->getKey())->where('status', 'paid')->sum('gross_amount'),
            'caption' => 'Total donasi yang sudah tersalurkan',
            'actions' => [
                ['icon' => 'volunteer_activism', 'tint' => '', 'label' => 'Donasi saya', 'url' => route('public.donations')],
                ['icon' => 'grid_view', 'tint' => 'teal', 'label' => 'Semua program', 'url' => route('public.program')],
                ['icon' => 'mail', 'tint' => 'amber', 'label' => 'Inbox', 'url' => route('public.inbox')],
                ['icon' => 'quiz', 'tint' => 'green', 'label' => 'Pusat bantuan', 'url' => route('public.account.help')],
            ],
        ];
    }
}
