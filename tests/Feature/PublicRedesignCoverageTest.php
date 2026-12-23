<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Organization;
use Tests\TestCase;

/**
 * Setiap halaman publik punya versi Stitch baru dan versi lama (?ui=lama).
 * Tes ini menjaga keduanya tetap hidup setelah redesign.
 */
class PublicRedesignCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(): Campaign
    {
        $organization = Organization::create([
            'slug' => 'coverage-org', 'name' => 'Coverage Org', 'status' => 'verified',
            'verified_at' => now(), 'description' => 'Lembaga uji cakupan redesign.',
        ]);

        return Campaign::create([
            'organization_id' => $organization->id, 'title' => 'Kampanye Cakupan',
            'slug' => 'kampanye-cakupan', 'description' => 'Cerita kampanye cakupan.',
            'target_amount' => 1_000_000, 'status' => 'published', 'published_at' => now(),
        ]);
    }

    public static function guestPages(): array
    {
        return [
            'beranda' => ['public.home', 'ps-tabbar'],
            'program' => ['public.program', 'phprog'],
            'lembaga' => ['public.organizations.index', 'pho-grid'],
            'mitra' => ['public.partner', 'php-hero'],
            'mitra daftar' => ['public.partner.register', 'ph-form'],
            'mitra status' => ['public.partner.status', 'ph-topbar'],
            'akun tamu' => ['public.user', 'phuser__gateway'],
            'tentang' => ['public.about', 'phinfo-hero'],
            'kontak' => ['public.contact', 'phinfo-hero'],
            'bantuan' => ['public.help', 'phinfo-hero'],
            'privasi' => ['public.privacy', 'phinfo-hero'],
            'syarat' => ['public.terms', 'phinfo-hero'],
            'masuk' => ['public.login', 'phlogin'],
            'daftar' => ['public.register', 'phreg'],
            'lupa password' => ['public.password.request', 'phauth-card'],
        ];
    }

    /**
     * @dataProvider guestPages
     */
    public function test_guest_page_renders_the_redesign_and_keeps_the_legacy_version(string $route, string $marker): void
    {
        $this->get(route($route, ['ui' => 'baru']))
            ->assertOk()
            ->assertSee($marker, false)
            ->assertSee('ps-tabbar', false);

        $this->get(route($route, ['ui' => 'lama']))
            ->assertOk()
            ->assertSee('public-bottom-nav', false)
            ->assertDontSee($marker, false);
    }

    public function test_campaign_pages_render_the_redesign_and_keep_the_legacy_version(): void
    {
        $campaign = $this->campaign();

        foreach ([
            [route('public.campaigns.show', $campaign->slug), 'phd2'],
            [route('public.campaigns.donate', $campaign->slug), 'phc-amounts'],
            [route('public.campaigns.transparency', $campaign->slug), 'ph-topbar'],
            [route('public.organizations.show', 'coverage-org'), 'phg-hero'],
        ] as [$url, $marker]) {
            $this->get($url.'?ui=baru')->assertOk()->assertSee($marker, false);
            $this->get($url.'?ui=lama')->assertOk()->assertSee('public-bottom-nav', false)->assertDontSee($marker, false);
        }
    }

    public function test_account_pages_render_the_redesign_and_keep_the_legacy_version(): void
    {
        $user = User::create([
            'name' => 'Donatur Cakupan', 'email' => 'cakupan@salamaid.test',
            'password' => 'rahasia-lokal-12345', 'role' => 'user', 'is_active' => true,
            'email_verified_at' => now(),
        ]);

        foreach ([
            [route('public.account'), 'phprof'],
            [route('public.donations'), 'phdon'],
            [route('public.inbox'), 'phinbox'],
        ] as [$url, $marker]) {
            $this->actingAs($user)->get($url.'?ui=baru')->assertOk()->assertSee($marker, false);
            $this->actingAs($user)->get($url.'?ui=lama')->assertOk()->assertSee('public-bottom-nav', false)->assertDontSee($marker, false);
        }
    }

    public function test_zakat_calculator_renders_with_program_options(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.feature', 'kalkulator-zakat'))
            ->assertOk()
            ->assertSee('Kalkulator Zakat')
            ->assertSee('Ringkasan Zakat')
            ->assertSee($campaign->title);
    }
}
