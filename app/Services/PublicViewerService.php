<?php

namespace App\Services;

use App\Models\User;
use Modules\Core\Entities\Organization;
use Modules\Core\Entities\PromoBanner;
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
            return [
                'authenticated' => false,
                'organization' => null,
                'unreadCount' => 0,
                'wallet' => null,
                'banners' => $this->banners('donor'),
                'navigation' => $this->guestNavigation(),
                'fab' => $this->guestFab(),
            ];
        }

        $organization = $this->managedOrganization($user);

        return [
            'authenticated' => true,
            'organization' => $organization,
            'unreadCount' => $user->unreadNotifications()->count(),
            'wallet' => $organization ? $this->organizationWallet($organization) : $this->donorWallet($user),
            'walletBalance' => $organization ? null : $this->wallet->balance($user),
            'banners' => $this->banners($organization ? 'organization' : 'donor'),
            'navigation' => $organization ? $this->organizationNavigation() : null,
            'fab' => $organization ? $this->organizationFab() : null,
            // Individu tidak menggalang dana mandiri, jadi tombol tengah
            // tidak ditawarkan kepadanya; jalurnya menjadi mitra tetap ada
            // di halaman Jadi Mitra.
        ];
    }

    /** @return \Illuminate\Support\Collection<int, PromoBanner> */
    private function banners(string $audience)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('promo_banners')) {
            return collect();
        }

        return PromoBanner::query()->forAudience($audience)->get();
    }

    /**
     * Admin lembaga memakai tab Pencairan, bukan Inbox, sesuai beranda
     * organisasi pada mockup. Tab lain tetap sama.
     *
     * @return array<int, array{label: string, icon: string, route: string}>
     */
    private function organizationNavigation(): array
    {
        return [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'public.home'],
            ['label' => 'Program', 'icon' => 'grid_view', 'route' => 'public.program'],
            ['label' => 'Pencairan', 'icon' => 'receipt_long', 'route' => 'public.org.payouts'],
            ['label' => 'Profil', 'icon' => 'domain', 'route' => 'public.account'],
        ];
    }

    /**
     * Tombol tengah tab bar, satu-satunya tempat keputusannya diambil.
     * Hanya lembaga yang mendapatkannya, sesuai mockup: individu tidak
     * menggalang dana mandiri, dan tamu sudah punya tile Galang Dana di
     * beranda sehingga tab bar tidak perlu enam slot.
     *
     * @return array{label: string, url: string}
     */
    private function guestNavigation(): array
    {
        return [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'public.home'],
            ['label' => 'Program', 'icon' => 'grid_view', 'route' => 'public.program'],
            ['label' => 'Inbox', 'icon' => 'receipt_long', 'route' => 'public.inbox'],
            ['label' => 'Profil', 'icon' => 'apartment', 'route' => 'public.account'],
        ];
    }

    /** @return array{label: string, url: string} */
    private function guestFab(): array
    {
        return ['label' => 'Galang Dana', 'url' => route('public.partner.register')];
    }

    private function organizationFab(): array
    {
        return ['label' => 'Galang Dana', 'url' => route('public.org.campaigns.create')];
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
            'infoAction' => ['icon' => 'info', 'label' => 'Cara kerja pencairan', 'url' => route('public.help')],
            'primaryAction' => ['icon' => 'add', 'label' => 'Ajukan pencairan', 'url' => route('public.org.payouts')],
            'historyAction' => ['icon' => 'history', 'label' => 'Riwayat pencairan', 'url' => route('public.org.payouts')],
            'actions' => [
                ['icon' => 'add_circle', 'tint' => '', 'label' => 'Galang baru', 'url' => route('public.org.campaigns.create')],
                ['icon' => 'calculate', 'tint' => 'teal', 'label' => 'Penyaluran dana', 'url' => route('public.org.payouts')],
                ['icon' => 'campaign', 'tint' => 'amber', 'label' => 'Kabar terbaru', 'url' => route('admin.campaigns.index')],
                ['icon' => 'receipt_long', 'tint' => 'green', 'label' => 'Laporan SPJ', 'url' => route('admin.campaigns.index')],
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
            'infoAction' => ['icon' => 'info', 'label' => 'Cara kerja Saku Kebaikan', 'url' => route('public.help')],
            'primaryAction' => ['icon' => 'add', 'label' => 'Isi saldo', 'url' => route('public.wallet')],
            'historyAction' => ['icon' => 'history', 'label' => 'Mutasi saldo', 'url' => route('public.wallet')],
            'actions' => [
                ['icon' => 'add_circle', 'tint' => '', 'label' => 'Isi saldo', 'url' => route('public.wallet')],
                ['icon' => 'volunteer_activism', 'tint' => 'teal', 'label' => 'Donasi saya', 'url' => route('public.donations')],
                ['icon' => 'grid_view', 'tint' => 'amber', 'label' => 'Semua program', 'url' => route('public.program')],
                ['icon' => 'mail', 'tint' => 'green', 'label' => 'Inbox', 'url' => route('public.inbox')],
            ],
        ];
    }
}
