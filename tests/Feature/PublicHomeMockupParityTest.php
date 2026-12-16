<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;
use Modules\Core\Entities\OrganizationMember;
use Modules\Core\Entities\PromoBanner;
use Tests\TestCase;

/**
 * Beranda mengikuti mockup Stitch: banner promo per audiens, rail kampanye
 * mendesak, dan tab bar yang berbeda untuk admin lembaga.
 */
class PublicHomeMockupParityTest extends TestCase
{
    use RefreshDatabase;

    private function organization(string $slug = 'parity-org'): Organization
    {
        return Organization::create(['slug' => $slug, 'name' => 'Parity Org', 'status' => 'verified', 'verified_at' => now()]);
    }

    private function campaign(Organization $organization, string $slug, int $daysLeft, ?Category $category = null): Campaign
    {
        return Campaign::create([
            'organization_id' => $organization->id, 'category_id' => $category?->id, 'title' => 'Kampanye '.$slug, 'slug' => $slug,
            'description' => 'Cerita', 'target_amount' => 1_000_000, 'deadline_at' => now()->addDays($daysLeft),
            'status' => 'published', 'is_featured' => true, 'published_at' => now(),
        ]);
    }

    public function test_home_shows_the_urgent_rail_with_its_mockup_wording(): void
    {
        $category = Category::create(['name' => 'Kemanusiaan', 'slug' => 'kemanusiaan', 'icon' => 'heart', 'is_active' => true]);
        $organization = $this->organization();
        $this->campaign($organization, 'paling-mendesak', 2, $category);
        $this->campaign($organization, 'masih-lama', 90, $category);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Galang dana mendesak')
            ->assertSee('Kebaikan pilihan')
            ->assertSee('Bareng kamu')
            ->assertSee('Prioritas kebaikan')
            ->assertSee('Mendesak');
    }

    public function test_banner_is_shown_only_to_its_audience(): void
    {
        PromoBanner::create(['title' => 'Ajakan untuk donatur', 'audience' => 'donor', 'is_active' => true]);
        PromoBanner::create(['title' => 'Ajakan untuk lembaga', 'audience' => 'organization', 'is_active' => true]);
        PromoBanner::create(['title' => 'Ajakan nonaktif', 'audience' => 'all', 'is_active' => false]);

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Ajakan untuk donatur')
            ->assertDontSee('Ajakan untuk lembaga')
            ->assertDontSee('Ajakan nonaktif');

        $organization = $this->organization('banner-org');
        $admin = User::create([
            'name' => 'Admin Lembaga', 'email' => 'lembaga-banner@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'admin']);

        $this->actingAs($admin)->get(route('public.home'))
            ->assertOk()
            ->assertSee('Ajakan untuk lembaga')
            ->assertDontSee('Ajakan untuk donatur');
    }

    public function test_organization_admin_gets_the_pencairan_tab_instead_of_inbox(): void
    {
        $organization = $this->organization('nav-org');
        $admin = User::create([
            'name' => 'Admin Nav', 'email' => 'nav@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'admin']);

        $this->actingAs($admin)->get(route('public.home'))
            ->assertOk()
            ->assertSee('Pencairan')
            ->assertSee('Laporan SPJ')
            ->assertSee('Penyaluran dana');

        $donor = User::create([
            'name' => 'Donatur Nav', 'email' => 'donatur-nav@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($donor)->get(route('public.home'))
            ->assertOk()
            ->assertSee('Inbox')
            ->assertDontSee('Laporan SPJ');
    }

    public function test_public_header_uses_the_horizontal_lockup_and_admin_keeps_its_own(): void
    {
        $settings = app(\App\Services\AppSettingsService::class)->all();

        $this->assertSame('/icon/logo-salamaid.png', $settings['public_logo_url'], 'Header publik memakai lockup mendatar.');
        $this->assertNotSame($settings['public_logo_url'], $settings['logo_url'], 'Logo admin tetap terpisah.');

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee($settings['public_logo_url'], false)
            ->assertDontSee('src="'.$settings['logo_url'].'"', false);
    }

    public function test_banner_crud_requires_the_content_permission(): void
    {
        $admin = User::create([
            'name' => 'Admin Konten', 'email' => 'konten@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin/promo-banners')->assertOk();
        $this->actingAs($admin)->post(route('admin.promo-banners.store'), [
            'title' => 'Banner baru', 'audience' => 'all', 'is_active' => '1',
        ])->assertRedirect(route('admin.promo-banners.index'));

        $this->assertDatabaseHas('promo_banners', ['title' => 'Banner baru', 'is_active' => true]);

        $support = User::create([
            'name' => 'Support', 'email' => 'support-banner@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'support', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->actingAs($support)->get('/admin/promo-banners')->assertForbidden();
    }

    public function test_banner_supports_image_upload_replacement_and_rejects_unsafe_inputs(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin Upload', 'email' => 'upload-banner@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.promo-banners.store'), [
            'title' => 'Banner Unggah',
            'eyebrow' => 'Sorotan',
            'cta_label' => 'Lihat',
            'cta_url' => '/program',
            'audience' => 'all',
            'is_active' => '1',
            'image' => \Illuminate\Http\UploadedFile::fake()->image('banner-awal.png', 1200, 600),
        ])->assertRedirect(route('admin.promo-banners.index'));

        $banner = PromoBanner::where('title', 'Banner Unggah')->firstOrFail();
        $this->assertNotNull($banner->image_url);
        $this->assertStringStartsWith('/storage/promo-banners/', $banner->image_url);

        $firstDiskPath = ltrim(str_replace('/storage/', '', $banner->image_url), '/');
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($firstDiskPath);

        // Ganti gambar: file lama harus dihapus dan file baru tersimpan
        $this->actingAs($admin)->patch(route('admin.promo-banners.update', $banner), [
            'title' => 'Banner Unggah Baru',
            'audience' => 'donor',
            'is_active' => '1',
            'image' => \Illuminate\Http\UploadedFile::fake()->image('banner-baru.jpg', 1200, 600),
        ])->assertRedirect(route('admin.promo-banners.index'));

        $banner->refresh();
        $secondDiskPath = ltrim(str_replace('/storage/', '', (string) $banner->image_url), '/');
        $this->assertNotSame($firstDiskPath, $secondDiskPath);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($firstDiskPath);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($secondDiskPath);

        // Tolak file berbahaya (.php) dan skema javascript: pada cta_url
        $this->actingAs($admin)->post(route('admin.promo-banners.store'), [
            'title' => 'Banner Berbahaya',
            'audience' => 'all',
            'cta_url' => 'javascript:alert(1)',
            'image' => \Illuminate\Http\UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors(['cta_url', 'image']);

        // Hapus banner: file pada disk ikut dibersihkan
        $this->actingAs($admin)->delete(route('admin.promo-banners.destroy', $banner))
            ->assertRedirect(route('admin.promo-banners.index'));
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($secondDiskPath);
    }
}
