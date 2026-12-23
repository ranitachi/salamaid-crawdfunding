<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Entities\Organization;
use Modules\Core\Entities\OrganizationMember;
use Tests\TestCase;

/**
 * Login publik diuji lewat form sungguhan (POST public.login.store), bukan
 * actingAs, supaya validasi, guard is_active, regenerasi sesi, dan arah
 * redirect ikut terbukti.
 */
class PublicLoginTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'rahasia-lokal-12345';

    private function donor(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Donatur Uji',
            'email' => 'donatur.uji@salamaid.test',
            'password' => Hash::make(self::PASSWORD),
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }

    public function test_login_page_renders_with_public_shell(): void
    {
        $this->get(route('public.login'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_correct_credentials_sign_the_user_in(): void
    {
        $donor = $this->donor();

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('public.account'));

        $this->assertAuthenticatedAs($donor);
    }

    public function test_wrong_password_is_rejected_without_leaking_which_field_failed(): void
    {
        $donor = $this->donor();

        $this->from(route('public.login'))
            ->post(route('public.login.store'), [
                'email' => $donor->email,
                'password' => 'password-yang-salah',
            ])
            ->assertRedirect(route('public.login'))
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_unknown_email_gives_the_same_message(): void
    {
        $this->from(route('public.login'))
            ->post(route('public.login.store'), [
                'email' => 'tidak-ada@salamaid.test',
                'password' => self::PASSWORD,
            ])
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_sign_in(): void
    {
        $donor = $this->donor(['is_active' => false]);

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $donor = $this->donor();

        $this->get(route('public.login'));
        $before = session()->getId();

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_intended_url_is_honoured_after_login(): void
    {
        $donor = $this->donor();

        $this->get(route('public.wallet'))->assertRedirect(route('public.login'));

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('public.wallet'));
    }

    public function test_donor_home_hides_wallet_card_when_disabled_and_shows_when_enabled(): void
    {
        $donor = $this->donor();

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        // Bawaan: Saku Kebaikan disembunyikan sesuai evaluasi, fitur unggulan tetap tampil.
        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('Saku Kebaikan')
            ->assertDontSee('ph-wallet', false)
            ->assertSee('Sedekah Subuh');

        config(['platform.wallet_enabled' => true]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Saku Kebaikan')
            ->assertSee('ph-wallet', false);
    }

    public function test_organization_admin_home_shows_the_treasury_card_and_nav(): void
    {
        $organization = Organization::create([
            'slug' => 'login-org', 'name' => 'Lembaga Login', 'status' => 'verified', 'verified_at' => now(),
        ]);
        $admin = $this->donor([
            'email' => 'admin.login@salamaid.test',
            'role' => 'organization_admin',
        ]);
        OrganizationMember::create([
            'organization_id' => $organization->id,
            'user_id' => $admin->id,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->post(route('public.login.store'), [
            'email' => $admin->email,
            'password' => self::PASSWORD,
        ]);

        $response = $this->get(route('public.home'))->assertOk();
        $response->assertSee('Kas organisasi');
        $response->assertSee('Pencairan');
        $response->assertDontSee('Saku Kebaikan');

        // Admin lembaga sudah mitra: tombol tengah membuka halaman riwayat galang dana.
        $response->assertSee('ps-tabbar__fab', false);
        $response->assertSee(route('public.org.campaigns.index'), false);
        $response->assertDontSee(route('public.partner.register'), false);

        // Tab Pencairan mengurus kas lembaga, bukan Saku Kebaikan pribadi.
        $response->assertSee(route('public.org.payouts'), false);
        $response->assertDontSee(route('public.wallet'), false);

        $this->get(route('public.org.campaigns.index'))->assertOk()->assertSee('Galang Dana Organisasi');
        $this->get(route('public.org.campaigns.create'))->assertOk()->assertSee('Buat Program Baru');
        $this->post(route('public.org.campaigns.store'), [
            'organization_id' => $organization->id,
            'title' => 'Kampanye Mobile Lembaga',
            'target_amount' => 5_000_000,
            'fee_mode' => 'organization',
            'description' => 'Deskripsi kampanye mobile lembaga.',
            'agree_terms' => '1',
        ])->assertRedirect();

        $created = \Modules\Catalog\Entities\Campaign::where('title', 'Kampanye Mobile Lembaga')->firstOrFail();
        $this->assertSame('draft', $created->status);

        $this->get(route('public.org.campaigns.preview', $created))->assertOk()->assertSee('Pratinjau Kampanye');
        $this->post(route('public.org.campaigns.submit', $created))
            ->assertRedirect(route('public.org.campaigns.moderation', $created));

        $created->refresh();
        $this->assertSame('under_review', $created->status);
        $this->get(route('public.org.campaigns.moderation', $created))->assertOk()->assertSee('Pengajuan Berhasil Dikirim!');
        $this->get(route('public.org.payouts'))->assertOk()->assertSee('Pencairan Dana');
    }

    public function test_only_an_organization_gets_the_centre_button(): void
    {
        // Tamu: tombol tengah mengarah ke pendaftaran mitra.
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('ps-tabbar__fab', false)
            ->assertSee(route('public.partner.register'), false);

        // Individu yang sudah masuk tidak menggalang dana mandiri.
        $donor = $this->donor();
        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('ps-tabbar__fab', false);
    }

    public function test_donor_tab_bar_follows_the_mockup(): void
    {
        $donor = $this->donor();
        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        $response = $this->get(route('public.home'))->assertOk();
        $response->assertSee('Donasi Saya');
        $response->assertSee(route('public.donations'), false);
    }

    public function test_first_visit_to_the_wallet_does_not_claim_it_is_inactive(): void
    {
        $donor = $this->donor();

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        // Dompet baru sempat dianggap tidak aktif, sehingga formulir isi saldo
        // ikut tersembunyi pada kunjungan pertama.
        $this->get(route('public.wallet'))
            ->assertOk()
            ->assertDontSee('sedang tidak aktif')
            ->assertSee('Isi saldo');
    }

    public function test_an_already_signed_in_visitor_is_not_sent_to_a_dead_page(): void
    {
        $donor = $this->donor();
        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        // Middleware guest memakai RouteServiceProvider::HOME; nilai bawaan
        // '/home' tidak ada di aplikasi ini dan berakhir 404.
        $this->get(route('public.login'))->assertRedirect(route('public.account'));
        $this->get(route('public.register'))->assertRedirect(route('public.account'));
        $this->followingRedirects()->get(route('public.login'))->assertOk();
    }

    public function test_logout_returns_to_the_public_home_as_a_guest(): void
    {
        $donor = $this->donor();

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ]);

        $this->post(route('public.logout'))->assertRedirect(route('public.home'));

        $this->assertGuest();
    }
}
