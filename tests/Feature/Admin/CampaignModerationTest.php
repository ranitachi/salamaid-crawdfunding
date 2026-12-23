<?php

namespace Tests\Feature\Admin;

use App\Contracts\AdminAuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Mockery;
use Modules\Catalog\App\Queries\CampaignModerationQuery;
use Modules\Catalog\Entities\CampaignMedia;
use Modules\Core\Entities\OrganizationMember;
use Modules\Donation\Entities\Donation;

class CampaignModerationTest extends AdminReviewTestCase
{
    public function test_organization_admin_can_view_only_its_campaign_and_organization_donors(): void
    {
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        $foreignOrganization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($organization, 'published');
        $foreignCampaign = $this->campaign($foreignOrganization, 'published');
        $donor = $this->user('user');
        $donor->update(['name' => 'Donatur Milik Lembaga', 'mobile' => '+628120000001']);
        $foreignDonor = $this->user('user');
        $foreignDonor->update(['name' => 'Donatur Lembaga Lain']);

        Donation::create(['campaign_id' => $campaign->id, 'user_id' => $donor->id, 'gross_amount' => 125000, 'net_amount' => 123000, 'method' => 'qris', 'status' => 'paid', 'paid_at' => now()]);
        Donation::create(['campaign_id' => $foreignCampaign->id, 'user_id' => $foreignDonor->id, 'gross_amount' => 90000, 'net_amount' => 88000, 'method' => 'qris', 'status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.campaigns.donors', $campaign))
            ->assertOk()
            ->assertSee('Donatur Milik Lembaga')
            ->assertSee($donor->email)
            ->assertSee('+628120000001')
            ->assertSee('Rp 125.000')
            ->assertDontSee('Donatur Lembaga Lain');

        $this->actingAs($admin)
            ->get(route('admin.donors.index'))
            ->assertOk()
            ->assertSee('Donatur Milik Lembaga')
            ->assertDontSee('Donatur Lembaga Lain');

        $this->actingAs($this->user('admin'))
            ->get(route('admin.donors.index'))
            ->assertOk()
            ->assertSee('Donatur Milik Lembaga')
            ->assertSee('Donatur Lembaga Lain');
    }

    public function test_organization_admin_can_upload_an_optimized_cover_on_create(): void
    {
        Storage::fake('public');
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'organization_id' => $organization->id,
            'title' => 'Campaign dengan Cover',
            'slug' => 'campaign-dengan-cover',
            'description' => 'Deskripsi campaign dengan gambar cover.',
            'target_amount' => 1000000,
            'fee_mode' => 'organization',
            'cover' => UploadedFile::fake()->image('cover.png', 2400, 1600),
        ])->assertRedirect();

        $campaign = \Modules\Catalog\Entities\Campaign::query()->where('slug', 'campaign-dengan-cover')->firstOrFail();
        $this->assertStringStartsWith('/storage/campaigns/', $campaign->cover_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($campaign->cover_url, PHP_URL_PATH)));
        $this->assertSame('image/jpeg', mime_content_type(Storage::disk('public')->path(str_replace('/storage/', '', parse_url($campaign->cover_url, PHP_URL_PATH)))));
    }

    public function test_cover_upload_replaces_only_previous_owned_cover_and_invalid_types_are_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($organization, 'draft', ['cover_url' => '/storage/campaigns/old.jpg']);
        Storage::disk('public')->put('campaigns/old.jpg', 'old-cover');

        $this->actingAs($admin)->put(route('admin.campaigns.update', $campaign), [
            'organization_id' => $organization->id,
            'title' => $campaign->title,
            'slug' => $campaign->slug,
            'description' => $campaign->description,
            'target_amount' => $campaign->target_amount,
            'fee_mode' => 'organization',
            'cover' => UploadedFile::fake()->image('new.webp', 1800, 1000),
        ])->assertRedirect();

        $campaign->refresh();
        $newPath = str_replace('/storage/', '', parse_url($campaign->cover_url, PHP_URL_PATH));
        Storage::disk('public')->assertMissing('campaigns/old.jpg');
        Storage::disk('public')->assertExists($newPath);

        $response = $this->actingAs($admin)->put(route('admin.campaigns.update', $campaign), [
            'organization_id' => $organization->id,
            'title' => $campaign->title,
            'slug' => $campaign->slug,
            'description' => $campaign->description,
            'target_amount' => $campaign->target_amount,
            'fee_mode' => 'organization',
            'cover' => UploadedFile::fake()->create('cover.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('cover');
    }

    public function test_organization_admin_can_add_and_remove_campaign_media(): void
    {
        Storage::fake('public');
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($organization, 'draft');

        $this->actingAs($admin)->post(route('admin.campaigns.media.store', $campaign), [
            'media' => UploadedFile::fake()->image('story.png', 1200, 800),
            'caption' => 'Dokumentasi kegiatan',
        ])->assertRedirect(route('admin.campaigns.show', $campaign));

        $media = CampaignMedia::query()->where('campaign_id', $campaign->id)->firstOrFail();
        $path = str_replace('/storage/', '', parse_url($media->url, PHP_URL_PATH));
        Storage::disk('public')->assertExists($path);
        $this->assertSame('Dokumentasi kegiatan', $media->caption);

        $this->actingAs($admin)->delete(route('admin.campaigns.media.destroy', [$campaign, $media]))
            ->assertRedirect(route('admin.campaigns.show', $campaign));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('campaign_media', ['id' => $media->id]);
    }

    public function test_organization_admin_can_edit_own_draft_campaign(): void
    {
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($organization, 'draft');

        $this->actingAs($admin)->get(route('admin.campaigns.edit', $campaign))->assertOk();
        $this->actingAs($admin)->put(route('admin.campaigns.update', $campaign), [
            'organization_id' => $organization->id,
            'category_id' => null,
            'title' => 'Campaign Diperbarui',
            'slug' => 'campaign-diperbarui',
            'description' => 'Deskripsi campaign yang sudah diperbarui.',
            'target_amount' => 2000000,
            'fee_mode' => 'organization',
        ])->assertRedirect(route('admin.campaigns.show', $campaign));

        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id, 'title' => 'Campaign Diperbarui', 'status' => 'draft']);
    }

    public function test_editing_published_campaign_returns_it_to_review(): void
    {
        $admin = $this->user('organization_admin');
        $organization = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($organization, 'published', ['published_at' => now()]);

        $this->actingAs($admin)->put(route('admin.campaigns.update', $campaign), [
            'organization_id' => $organization->id,
            'title' => $campaign->title,
            'slug' => $campaign->slug,
            'description' => 'Perubahan campaign published.',
            'target_amount' => $campaign->target_amount,
            'fee_mode' => 'organization',
        ])->assertRedirect();

        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id, 'status' => 'under_review', 'published_at' => null]);
    }

    public function test_organization_admin_cannot_edit_another_organizations_campaign(): void
    {
        $admin = $this->user('organization_admin');
        $owned = $this->organization('verified');
        $other = $this->organization('verified');
        OrganizationMember::create(['organization_id' => $owned->id, 'user_id' => $admin->id, 'role' => 'owner']);
        $campaign = $this->campaign($other, 'draft');

        $this->actingAs($admin)->get(route('admin.campaigns.edit', $campaign))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.campaigns.update', $campaign), [
            'organization_id' => $other->id,
            'title' => 'Tidak boleh',
            'slug' => $campaign->slug,
            'description' => 'Tidak boleh.',
            'target_amount' => 1000000,
            'fee_mode' => 'organization',
        ])->assertForbidden();
    }

    public function test_organization_admin_is_scoped_to_own_campaigns_and_cannot_see_mayar(): void
    {
        $organizationAdmin = $this->user('organization_admin');
        $ownOrganization = $this->organization('verified', ['name' => 'Lembaga Saya']);
        $otherOrganization = $this->organization('verified', ['name' => 'Lembaga Lain']);
        OrganizationMember::create(['organization_id' => $ownOrganization->id, 'user_id' => $organizationAdmin->id, 'role' => 'owner']);
        $ownCampaign = $this->campaign($ownOrganization, 'draft', ['title' => 'Campaign Milik Saya']);
        $otherCampaign = $this->campaign($otherOrganization, 'draft', ['title' => 'Campaign Milik Lain']);

        $this->actingAs($organizationAdmin)->get(route('admin.campaigns.index'))
            ->assertOk()->assertSee('Campaign Milik Saya')->assertSee(route('admin.campaigns.edit', $ownCampaign), false)->assertDontSee('Campaign Milik Lain');
        $this->actingAs($organizationAdmin)->get(route('admin.campaigns.show', $otherCampaign))->assertForbidden();
        $this->actingAs($organizationAdmin)->get(route('admin.mayar-transactions.index'))->assertForbidden();

        $this->actingAs($organizationAdmin)->post(route('admin.campaigns.store'), [
            'organization_id' => $ownOrganization->id,
            'title' => 'Campaign Baru Lembaga Saya',
            'slug' => 'campaign-baru-lembaga-saya',
            'description' => 'Deskripsi campaign baru yang cukup jelas.',
            'target_amount' => 1000000,
            'fee_mode' => 'organization',
        ])->assertRedirect();
        $this->assertDatabaseHas('campaigns', ['title' => 'Campaign Baru Lembaga Saya', 'organization_id' => $ownOrganization->id, 'status' => 'draft']);
        $this->assertNotNull($ownCampaign->fresh());
    }
    public function test_unverified_organization_campaign_cannot_be_published(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('pending');
        $campaign = $this->campaign($organization, 'under_review');
        $this->media($campaign);

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.publish', $campaign));

        $response->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'belum terverifikasi'));

        $campaign->refresh();

        $this->assertSame('under_review', $campaign->status);
        $this->assertNull($campaign->published_at);
    }

    public function test_reviewer_can_publish_campaign_for_verified_organization(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');
        $this->media($campaign);

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.publish', $campaign));

        $response->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('success');

        $campaign->refresh();

        $this->assertSame('published', $campaign->status);
        $this->assertNotNull($campaign->published_at);
        $this->assertSame($reviewer->id, $campaign->reviewed_by);
        $this->assertNotNull($campaign->reviewed_at);
    }

    public function test_support_can_view_but_cannot_moderate_campaign(): void
    {
        $support = $this->user('support');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');
        $this->media($campaign);

        $this->actingAs($support)
            ->get(route('admin.campaigns.index'))
            ->assertOk();

        $this->actingAs($support)
            ->get(route('admin.campaigns.show', $campaign))
            ->assertOk()
            ->assertViewHas('canModerate', false);

        $this->actingAs($support)
            ->post(route('admin.campaigns.publish', $campaign))
            ->assertForbidden();

        $this->assertSame('under_review', $campaign->fresh()->status);
    }

    public function test_support_cannot_reject_or_suspend_campaign(): void
    {
        $support = $this->user('support');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');
        $this->media($campaign);

        $this->actingAs($support)
            ->post(route('admin.campaigns.reject', $campaign), ['reason' => 'Konten belum sesuai.'])
            ->assertForbidden();

        $this->actingAs($support)
            ->post(route('admin.campaigns.suspend', $campaign), ['reason' => 'Konten belum sesuai.'])
            ->assertForbidden();

        $this->assertSame('under_review', $campaign->fresh()->status);
    }

    public function test_finance_without_campaign_permission_is_denied(): void
    {
        $finance = $this->user('finance');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');

        $this->actingAs($finance)
            ->get(route('admin.campaigns.index'))
            ->assertForbidden();

        $this->actingAs($finance)
            ->post(route('admin.campaigns.publish', $campaign))
            ->assertForbidden();
    }

    public function test_reject_campaign_requires_reason(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.reject', $campaign), []);

        $response->assertSessionHasErrors('reason');
        $this->assertSame('under_review', $campaign->fresh()->status);

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.reject', $campaign), [
            'reason' => 'Deskripsi belum menjelaskan rencana penggunaan dana.',
        ]);

        $response->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('success');

        $campaign->refresh();

        $this->assertSame('rejected', $campaign->status);
        $this->assertSame(
            'Deskripsi belum menjelaskan rencana penggunaan dana.',
            $campaign->rejection_reason,
        );
    }

    public function test_published_campaign_cannot_be_deleted_permanently_or_soft_deleted(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'published', [
            'published_at' => now(),
        ]);

        $response = $this->actingAs($reviewer)
            ->delete(route('admin.campaigns.force-destroy', $campaign));

        $response->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id, 'status' => 'published']);
        $this->assertNotSoftDeleted('campaigns', ['id' => $campaign->id]);

        $response = $this->actingAs($reviewer)
            ->delete(route('admin.campaigns.destroy', $campaign));

        $response->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('campaigns', ['id' => $campaign->id]);
    }

    public function test_illegal_campaign_status_transition_is_rejected(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');

        $draft = $this->campaign($organization, 'draft');
        $this->media($draft);

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.publish', $draft));

        $response->assertRedirect(route('admin.campaigns.show', $draft))
            ->assertSessionHas('error');

        $this->assertSame('draft', $draft->fresh()->status);

        $published = $this->campaign($organization, 'published', ['published_at' => now()]);

        $response = $this->actingAs($reviewer)->post(route('admin.campaigns.publish', $published));

        $response->assertRedirect(route('admin.campaigns.show', $published))
            ->assertSessionHas('error');

        $this->assertSame('published', $published->fresh()->status);
    }

    public function test_campaign_can_be_featured_unfeatured_and_closed(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'published', ['published_at' => now()]);

        $this->actingAs($reviewer)
            ->post(route('admin.campaigns.feature', $campaign))
            ->assertSessionHas('success');

        $campaign->refresh();
        $this->assertTrue($campaign->is_featured);
        $this->assertNotNull($campaign->featured_at);

        $this->actingAs($reviewer)
            ->post(route('admin.campaigns.unfeature', $campaign))
            ->assertSessionHas('success');

        $campaign->refresh();
        $this->assertFalse($campaign->is_featured);
        $this->assertNull($campaign->featured_at);

        $this->actingAs($reviewer)
            ->post(route('admin.campaigns.close', $campaign))
            ->assertSessionHas('success');

        $campaign->refresh();
        $this->assertSame('closed', $campaign->status);
        $this->assertNotNull($campaign->closed_at);
    }

    public function test_campaign_index_filters_by_status_category_organization_and_featured(): void
    {
        $reviewer = $this->user('reviewer');
        $category = $this->category();
        $organization = $this->organization('verified');
        $otherOrganization = $this->organization('verified');

        $matching = $this->campaign($organization, 'published', [
            'category_id' => $category->id,
            'is_featured' => true,
            'published_at' => now(),
            'title' => 'Campaign Yang Cocok',
        ]);

        $this->campaign($organization, 'draft', [
            'category_id' => $category->id,
            'title' => 'Campaign Draft Tidak Cocok',
        ]);

        $this->campaign($otherOrganization, 'published', [
            'category_id' => $category->id,
            'is_featured' => true,
            'title' => 'Campaign Organisasi Lain',
        ]);

        $response = $this->actingAs($reviewer)->get(route('admin.campaigns.index', [
            'status' => 'published',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'featured' => 1,
        ]));

        $response->assertOk()
            ->assertSee('Campaign Yang Cocok')
            ->assertDontSee('Campaign Draft Tidak Cocok')
            ->assertDontSee('Campaign Organisasi Lain')
            ->assertViewHas('campaigns', fn ($paginator) => $paginator->total() === 1);

        $this->assertDatabaseHas('campaigns', ['id' => $matching->id]);
    }

    public function test_campaign_detail_shows_content_media_and_moderation_state(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'published', [
            'published_at' => now(),
        ]);
        $media = $this->media($campaign);

        $response = $this->actingAs($reviewer)->get(route('admin.campaigns.show', $campaign));

        $response->assertOk()
            ->assertSee($campaign->title)
            ->assertSee($media->url)
            ->assertSee($organization->name)
            ->assertViewHas('canModerate', true);
    }

    public function test_campaign_list_query_uses_eager_loading_without_obvious_n_plus_one(): void
    {
        $organization = $this->organization('verified');
        $category = $this->category();

        for ($i = 0; $i < 5; $i++) {
            $this->campaign($organization, 'published', [
                'category_id' => $category->id,
                'published_at' => now(),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $paginator = app(CampaignModerationQuery::class)->paginate([], 15);

        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $this->assertSame(5, $paginator->total());
        $this->assertLessThanOrEqual(5, $queryCount, 'Query list campaign seharusnya memakai eager loading, bukan N+1.');
    }

    public function test_publish_action_records_audit_event(): void
    {
        $reviewer = $this->user('reviewer');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review');
        $this->media($campaign);

        $logger = Mockery::mock(AdminAuditLogger::class);
        $logger->shouldReceive('log')
            ->once()
            ->withArgs(function (
                string $action,
                $subject,
                array $before,
                array $after,
                ?string $reason,
                $actor,
                array $context,
            ) use ($campaign, $reviewer) {
                return $action === 'campaign.publish'
                    && $subject->getKey() === $campaign->getKey()
                    && $before['status'] === 'under_review'
                    && $after['status'] === 'published'
                    && $actor?->getKey() === $reviewer->getKey()
                    && $context['entity'] === 'campaign';
            });

        $this->app->instance(AdminAuditLogger::class, $logger);

        $this->actingAs($reviewer)
            ->post(route('admin.campaigns.publish', $campaign))
            ->assertSessionHas('success');
    }

    public function test_super_admin_can_edit_complete_and_publish_submitted_campaign(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $superAdmin = $this->user('super_admin');
        $organization = $this->organization('verified');
        $campaign = $this->campaign($organization, 'under_review', [
            'deadline_at' => null,
            'cover_url' => null,
        ]);

        // Halaman detail menampilkan daftar syarat publikasi yang belum lengkap
        $this->actingAs($superAdmin)
            ->get(route('admin.campaigns.show', $campaign))
            ->assertOk()
            ->assertSee('Syarat publikasi belum lengkap');

        // Super admin dapat membuka form edit dan melengkapi deadline + cover tanpa terblokir managedOrganizationIds()
        $this->actingAs($superAdmin)
            ->get(route('admin.campaigns.edit', $campaign))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->put(route('admin.campaigns.update', $campaign), [
                'organization_id' => $organization->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'description' => "Cerita lengkap program.\n\n![Dokumentasi program](/storage/campaigns/demo.jpg)\n<script>alert(1)</script>",
                'target_amount' => 5000000,
                'fee_mode' => 'organization',
                'deadline_at' => now()->addDays(30)->format('Y-m-d\TH:i'),
                'cover' => \Illuminate\Http\UploadedFile::fake()->image('cover.jpg', 1200, 675),
            ])
            ->assertRedirect(route('admin.campaigns.show', $campaign));

        // Sekarang Super Admin dapat ACC (publish)
        $this->actingAs($superAdmin)
            ->post(route('admin.campaigns.publish', $campaign))
            ->assertRedirect(route('admin.campaigns.show', $campaign))
            ->assertSessionHas('success');

        $this->assertSame('published', $campaign->fresh()->status);

        // Gambar deskripsi ter-render aman & tag <script> ter-escape
        $rendered = \App\Support\CampaignDescriptionRenderer::toHtml($campaign->fresh()->description)->toHtml();
        $this->assertStringContainsString('<figure class="phd-story-img"><img src="/storage/campaigns/demo.jpg"', $rendered);
        $this->assertStringNotContainsString('<script>', $rendered);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $rendered);

        // Endpoint unggah gambar deskripsi bekerja dan menolak file non-gambar
        $this->actingAs($superAdmin)
            ->postJson(route('admin.campaigns.description-image'), [
                'image' => \Illuminate\Http\UploadedFile::fake()->image('cerita.png', 1000, 700),
            ])
            ->assertOk()
            ->assertJsonStructure(['url', 'markdown']);

        $this->actingAs($superAdmin)
            ->postJson(route('admin.campaigns.description-image'), [
                'image' => \Illuminate\Http\UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
            ])
            ->assertUnprocessable();
    }
}
