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

    public function test_checkout_prefills_the_amount_chosen_on_the_detail_page(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.campaigns.donate', [$campaign->slug, 'amount' => 25000]))
            ->assertOk()
            ->assertSee('value="25000"', false);
    }
}
