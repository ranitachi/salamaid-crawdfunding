<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;
use Tests\TestCase;

class PublicCampaignDetailTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(): Campaign
    {
        $category = Category::create(['name' => 'Kemanusiaan', 'slug' => 'kemanusiaan', 'icon' => 'heart', 'is_active' => true]);
        $organization = Organization::create(['slug' => 'detail-org', 'name' => 'Detail Org', 'status' => 'verified', 'verified_at' => now()]);

        return Campaign::create([
            'organization_id' => $organization->id,
            'category_id' => $category->id,
            'title' => 'Bantu Keluarga Terdampak',
            'slug' => 'bantu-keluarga-terdampak',
            'description' => 'Cerita kampanye dari database.',
            'target_amount' => 1_000_000,
            'deadline_at' => now()->addDays(30),
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    public function test_detail_page_renders_the_redesigned_sections_from_database(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.campaigns.show', $campaign->slug))
            ->assertOk()
            ->assertSee('phd-funding', false)
            ->assertSee('data-ph-tabs', false)
            ->assertSee('Bantu Keluarga Terdampak')
            ->assertSee('Detail Org')
            ->assertSee(route('public.organizations.show', 'detail-org'), false)
            ->assertSee('Cerita kampanye dari database.')
            ->assertSee(route('public.campaigns.donate', [$campaign->slug, 'amount' => 25000]), false);
    }

    public function test_detail_page_keeps_the_legacy_version_reachable(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.campaigns.show', [$campaign->slug, 'ui' => 'lama']))
            ->assertOk()
            ->assertSee('public-campaign-content', false)
            ->assertSee('Bantu Keluarga Terdampak')
            ->assertDontSee('data-ph-tabs', false);
    }

    public function test_allocation_tab_summarises_real_money_and_lists_published_reports(): void
    {
        $campaign = $this->campaign();

        \Modules\Donation\Entities\Donation::create([
            'campaign_id' => $campaign->id, 'gross_amount' => 400000, 'fee_platform' => 0,
            'net_amount' => 400000, 'method' => 'mayar', 'status' => 'paid',
        ]);
        \Modules\Transparency\Entities\CampaignUpdate::create([
            'campaign_id' => $campaign->id, 'type' => 'fund_report', 'amount_used' => 150000,
            'title' => 'Penyaluran tahap pertama', 'content' => 'Pembelian paket sembako.',
        ])->forceFill(['status' => 'published', 'published_at' => now()])->save();

        \Modules\Transparency\Entities\CampaignUpdate::create([
            'campaign_id' => $campaign->id, 'type' => 'fund_report', 'amount_used' => 999000,
            'title' => 'Belum ditinjau', 'content' => 'Draf.',
        ]);

        $this->get(route('public.campaigns.show', $campaign->slug))
            ->assertOk()
            ->assertSee('Ringkasan finansial')
            ->assertSee('Riwayat penyaluran dana')
            ->assertSee('Rp 400.000')          // total donasi masuk
            ->assertSee('Rp 150.000')          // sudah disalurkan
            ->assertSee('Rp 250.000')          // belum disalurkan
            ->assertSee('Penyaluran tahap pertama')
            ->assertDontSee('Belum ditinjau', false);
    }

    public function test_checkout_prefills_the_amount_chosen_on_the_detail_page(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.campaigns.donate', [$campaign->slug, 'amount' => 25000]))
            ->assertOk()
            ->assertSee('value="25000"', false);
    }
}
