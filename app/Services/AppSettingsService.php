<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AppSettingsService
{
    public const CACHE_KEY = 'salamaid.app_settings';

    public const PUBLIC_NAVIGATION_DEFAULTS = [
        ['label' => 'Beranda', 'icon' => 'home', 'route' => 'public.home'],
        ['label' => 'Program', 'icon' => 'grid_view', 'route' => 'public.program'],
        ['label' => 'Lembaga', 'icon' => 'domain', 'route' => 'public.organizations.index'],
        ['label' => 'Donasi', 'icon' => 'favorite', 'route' => 'public.donations'],
        ['label' => 'Inbox', 'icon' => 'mail', 'route' => 'public.inbox'],
        ['label' => 'Akun', 'icon' => 'account_circle', 'route' => 'public.user'],
    ];

    /**
     * Bilah navigasi layout publik baru (acuan desain Stitch Des 2026):
     * empat tab mengapit satu tombol tengah "Galang Dana".
     * Menu yang tidak muat di bilah tetap dapat diakses lewat footer layout.
     */
    public const PUBLIC_SHELL_NAVIGATION_DEFAULTS = [
        ['label' => 'Beranda', 'icon' => 'home', 'route' => 'public.home'],
        ['label' => 'Program', 'icon' => 'grid_view', 'route' => 'public.program'],
        ['label' => 'Donasi Saya', 'icon' => 'receipt_long', 'route' => 'public.donations'],
        ['label' => 'Inbox', 'icon' => 'mail', 'route' => 'public.inbox'],
        ['label' => 'Akun', 'icon' => 'account_circle', 'route' => 'public.user'],
    ];

    /** @var array<string, string> */
    public const DEFAULTS = [
        'app_name' => 'Salamaid',
        'app_tagline' => 'Admin Console',
        'public_tagline' => 'Jembatan Kebaikan',
        'primary_color' => '#D92D20',
        'primary_soft_color' => '#FEE4E2',
        'accent_color' => '#FF806F',
        'brand_icon' => 'S',
        'logo_url' => '/icon/icon-web.png',
        // Header publik memakai lockup mendatar (ikon + wordmark) seperti
        // mockup; logo_url yang kotak tetap dipakai admin dan ikon aplikasi.
        'public_logo_url' => '/icon/logo-salamaid.png',
        'favicon_url' => '/icon/icon-web.png',
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => '',
        'contact_city' => '',
        'contact_country' => 'Indonesia',
        'about_title' => 'Tentang Salamaid',
        'about_content' => 'Salamaid adalah platform gotong royong yang mempertemukan kepedulian dengan program kebaikan yang transparan.',
        'contact_description' => 'Hubungi tim Salamaid melalui kanal berikut untuk pertanyaan, kerja sama, atau bantuan.',
    ];

    /** @return array<string, string> */
    public function all(): array
    {
        $defaults = self::DEFAULTS;

        if (! Schema::hasTable('app_settings')) {
            return $defaults;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array =>
            AppSetting::query()->pluck('value', 'key')->map(fn ($value): string => (string) $value)->all()
        );

        $settings = array_replace($defaults, $stored);

        foreach (['primary_color', 'primary_soft_color', 'accent_color'] as $color) {
            if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $settings[$color])) {
                $settings[$color] = $defaults[$color];
            }
        }

        return $settings;
    }

    /** @param array<string, string|null> $values */
    public function update(array $values): array
    {
        foreach ($values as $key => $value) {
            AppSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'branding', 'type' => 'string'],
            );
        }

        Cache::forget(self::CACHE_KEY);

        return $this->all();
    }

    /** @return array<int, array{label: string, icon: string, route: string}> */
    public function publicNavigation(): array
    {
        return $this->navigationFor('public_navigation', self::PUBLIC_NAVIGATION_DEFAULTS, 3);
    }

    /**
     * Navigasi bawah untuk layout publik baru.
     *
     * @return array<int, array{label: string, icon: string, route: string}>
     */
    public function publicShellNavigation(): array
    {
        return $this->navigationFor('public_shell_navigation', self::PUBLIC_SHELL_NAVIGATION_DEFAULTS, 2);
    }

    public function resolveFaviconUrl(?string $overrideUrl = null): string
    {
        if (filled($overrideUrl)) {
            return (string) $overrideUrl;
        }

        $user = auth()->user();
        if (
            $user
            && method_exists($user, 'isOrganizationAdmin')
            && $user->isOrganizationAdmin()
            && Schema::hasTable('organizations')
            && Schema::hasColumn('organizations', 'favicon_url')
        ) {
            $orgFavicon = \Modules\Core\Entities\Organization::query()
                ->whereIn('id', $user->managedOrganizationIds())
                ->whereNotNull('favicon_url')
                ->value('favicon_url');

            if (filled($orgFavicon)) {
                return (string) $orgFavicon;
            }
        }

        return (string) ($this->all()['favicon_url'] ?? self::BRAND_DEFAULTS['favicon_url']);
    }

    /**
     * @param  array<int, array{label: string, icon: string, route: string}>  $defaults
     * @return array<int, array{label: string, icon: string, route: string}>
     */
    private function navigationFor(string $key, array $defaults, int $minimum): array
    {
        if (! Schema::hasTable('app_settings')) {
            return $defaults;
        }

        $raw = AppSetting::query()->where('key', $key)->value('value');
        $items = json_decode((string) $raw, true);

        if (! is_array($items) || count($items) < $minimum) {
            return $defaults;
        }

        return collect($items)->filter(fn ($item): bool => is_array($item)
            && filled($item['label'] ?? null)
            && filled($item['icon'] ?? null)
            && filled($item['route'] ?? null)
            && \Illuminate\Support\Facades\Route::has($item['route']))->map(fn ($item): array => [
                'label' => (string) $item['label'],
                'icon' => (string) $item['icon'],
                'route' => (string) $item['route'],
            ])->values()->all() ?: $defaults;
    }
}
