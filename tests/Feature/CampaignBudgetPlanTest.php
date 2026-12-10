<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Organization;
use Modules\Core\Entities\OrganizationMember;
use Modules\Transparency\Entities\CampaignBudgetItem;
use Modules\Transparency\Entities\CampaignUpdate;
use Tests\TestCase;

/**
 * Rencana anggaran menyimpan rencananya saja; realisasi selalu dihitung dari
 * laporan dana yang sudah dipublikasikan dan ditautkan ke pos tersebut.
 */
class CampaignBudgetPlanTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    private function campaign(): Campaign
    {
        $this->organization = Organization::create([
            'slug' => 'anggaran-org', 'name' => 'Anggaran Org', 'status' => 'verified', 'verified_at' => now(),
        ]);

        return Campaign::create([
            'organization_id' => $this->organization->id, 'title' => 'Kampanye Anggaran', 'slug' => 'kampanye-anggaran',
            'description' => 'Cerita', 'target_amount' => 20_000_000, 'status' => 'published', 'published_at' => now(),
        ]);
    }

    private function report(Campaign $campaign, int $amount, ?CampaignBudgetItem $item, bool $published = true): CampaignUpdate
    {
        $update = CampaignUpdate::create([
            'campaign_id' => $campaign->id, 'type' => 'fund_report', 'amount_used' => $amount,
            'budget_item_id' => $item?->id, 'title' => 'Laporan '.$amount, 'content' => 'Keterangan penyaluran.',
        ]);

        if ($published) {
            $update->forceFill(['status' => 'published', 'published_at' => now()])->save();
        }

        return $update;
    }

    public function test_realisation_counts_only_published_reports_linked_to_the_item(): void
    {
        $campaign = $this->campaign();
        $item = CampaignBudgetItem::create(['campaign_id' => $campaign->id, 'title' => 'Pengadaan', 'planned_amount' => 10_000_000]);
        $other = CampaignBudgetItem::create(['campaign_id' => $campaign->id, 'title' => 'Distribusi', 'planned_amount' => 5_000_000]);

        $this->report($campaign, 4_000_000, $item);
        $this->report($campaign, 1_000_000, $other);
        $this->report($campaign, 9_000_000, $item, published: false);
        $this->report($campaign, 500_000, null);

        $published = $campaign->updates()->public()->get();

        $this->assertSame(4_000_000, $item->realisedFrom($published), 'Draf tidak dihitung.');
        $this->assertSame(40, $item->progressFrom($published));
        $this->assertSame(1_000_000, $other->realisedFrom($published));
    }

    public function test_detail_page_shows_the_plan_against_its_realisation(): void
    {
        $campaign = $this->campaign();
        $item = CampaignBudgetItem::create(['campaign_id' => $campaign->id, 'title' => 'Pengadaan sembako', 'planned_amount' => 10_000_000]);
        CampaignBudgetItem::create(['campaign_id' => $campaign->id, 'title' => 'Distribusi relawan', 'planned_amount' => 5_000_000]);
        $this->report($campaign, 4_000_000, $item);

        $this->get(route('public.campaigns.show', $campaign->slug))
            ->assertOk()
            ->assertSee('Rencana vs realisasi')
            ->assertSee('Pengadaan sembako')
            ->assertSee('Rencana: Rp 10.000.000')
            ->assertSee('Sedang berjalan')
            ->assertSee('Distribusi relawan')
            ->assertSee('Belum disalurkan');
    }

    public function test_plan_block_is_hidden_when_the_campaign_has_no_budget_items(): void
    {
        $campaign = $this->campaign();

        $this->get(route('public.campaigns.show', $campaign->slug))
            ->assertOk()
            ->assertDontSee('Rencana vs realisasi');
    }

    public function test_organization_admin_manages_only_its_own_campaign_budget(): void
    {
        $campaign = $this->campaign();

        $owner = User::create([
            'name' => 'Admin Lembaga', 'email' => 'anggaran@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $owner->id, 'role' => 'admin']);

        $this->actingAs($owner)
            ->post(route('admin.transparency.budget.store', $campaign), ['title' => 'Pos baru', 'planned_amount' => 2_000_000])
            ->assertRedirect();

        $this->assertDatabaseHas('campaign_budget_items', ['campaign_id' => $campaign->id, 'title' => 'Pos baru']);

        $outsider = User::create([
            'name' => 'Lembaga Lain', 'email' => 'lain@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($outsider)
            ->get(route('admin.transparency.budget.index', $campaign))
            ->assertForbidden();
    }

    public function test_deleting_an_item_releases_its_reports_instead_of_removing_them(): void
    {
        $campaign = $this->campaign();
        $item = CampaignBudgetItem::create(['campaign_id' => $campaign->id, 'title' => 'Pos dihapus', 'planned_amount' => 3_000_000]);
        $report = $this->report($campaign, 1_000_000, $item);

        $reviewer = User::create([
            'name' => 'Reviewer', 'email' => 'reviewer-anggaran@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'reviewer', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($reviewer)
            ->delete(route('admin.transparency.budget.destroy', [$campaign, $item]))
            ->assertRedirect();

        $this->assertDatabaseMissing('campaign_budget_items', ['id' => $item->id]);
        $this->assertDatabaseHas('campaign_updates', ['id' => $report->id, 'budget_item_id' => null]);
    }
}
