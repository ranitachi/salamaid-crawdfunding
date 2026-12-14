<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;
use Modules\Donation\Entities\Donation;
use Tests\TestCase;

/**
 * Bukti donasi mengikuti mockup konfirmasi pembayaran: kartu kampanye,
 * rincian nominal yang jujur pada kedua mode biaya, nomor referensi yang
 * terbaca, dan ajakan berbagi.
 */
class PublicReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    private User $donor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::create([
            'slug' => 'lembaga-kwitansi', 'name' => 'Lembaga Kwitansi',
            'status' => 'verified', 'verified_at' => now(),
        ]);

        $this->donor = User::create([
            'name' => 'Donatur Kwitansi', 'email' => 'kwitansi@salamaid.test',
            'password' => Hash::make('rahasia-lokal-12345'),
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    private function campaign(string $feeMode = 'organization'): Campaign
    {
        $category = Category::create(['slug' => 'pangan-gizi', 'name' => 'Pangan & Gizi']);

        return Campaign::create([
            'organization_id' => $this->organization->id,
            'category_id' => $category->id,
            'title' => 'Cukupi Gizi Santri',
            'slug' => 'cukupi-gizi-santri',
            'description' => 'Cerita',
            'target_amount' => 10_000_000,
            'fee_mode' => $feeMode,
            'cover_url' => '/img/kampanye.jpg',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    private function donation(Campaign $campaign, int $gross, int $fee, string $method = 'wallet'): Donation
    {
        return Donation::create([
            'campaign_id' => $campaign->id,
            'user_id' => $this->donor->id,
            'gross_amount' => $gross,
            'fee_platform' => $fee,
            'fee_channel' => 0,
            'net_amount' => $gross - $fee,
            'method' => $method,
            'message' => 'Semoga berkah.',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function test_every_donation_gets_a_readable_receipt_number(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);

        $this->assertMatchesRegularExpression('/^SLM-\d{8}-\d{6}$/', (string) $donation->receipt_number);
    }

    public function test_the_receipt_number_does_not_reuse_the_fundraiser_referral_code(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);

        // ref_code milik penggalang dana; menumpanginya akan merusak atribusi.
        $this->assertNull($donation->ref_code);
        $this->assertNotSame($donation->ref_code, $donation->receipt_number);
    }

    public function test_receipt_numbers_are_unique_across_donations(): void
    {
        $campaign = $this->campaign();

        $numbers = collect(range(1, 25))
            ->map(fn () => $this->donation($campaign, 10_000, 0)->receipt_number);

        $this->assertCount(25, $numbers->unique());
    }

    public function test_a_donor_paid_fee_is_shown_as_a_separate_line(): void
    {
        $donation = $this->donation($this->campaign('donor'), 52_500, 2_500);

        $this->actingAs($this->donor)
            ->get(route('public.receipt', $donation))
            ->assertOk()
            ->assertSee('Rp 50.000')          // donasinya sendiri
            ->assertSee('Infaq ekosistem Salamaid')
            ->assertSee('Rp 2.500')           // biayanya
            ->assertSee('Rp 52.500');         // yang ditagihkan
    }

    public function test_a_fee_borne_by_the_organization_is_not_billed_to_the_donor(): void
    {
        $donation = $this->donation($this->campaign('organization'), 50_000, 1_250);

        $this->actingAs($this->donor)
            ->get(route('public.receipt', $donation))
            ->assertOk()
            ->assertSee('Ditanggung lembaga')
            ->assertSee('Rp 48.750')              // diterima lembaga
            ->assertDontSee('Infaq ekosistem');
    }

    public function test_the_receipt_shows_the_campaign_card_and_payment_method(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);

        $this->actingAs($this->donor)
            ->get(route('public.receipt', $donation))
            ->assertOk()
            ->assertSee('phs-campaign', false)
            ->assertSee('/img/kampanye.jpg', false)
            ->assertSee('Pangan &amp; Gizi', false)
            ->assertSee('Lembaga Kwitansi')
            ->assertSee('Saku Kebaikan')
            ->assertSee('Semoga berkah.');
    }

    public function test_a_paid_receipt_offers_sharing_and_a_copyable_reference(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);

        $this->actingAs($this->donor)
            ->get(route('public.receipt', $donation))
            ->assertOk()
            ->assertSee('Ajak teman berdonasi')
            ->assertSee('data-share-url', false)
            ->assertSee('data-copy="'.$donation->receipt_number.'"', false);
    }

    public function test_an_unpaid_receipt_does_not_invite_sharing(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);
        $donation->forceFill(['status' => 'pending', 'paid_at' => null])->save();

        $this->actingAs($this->donor)
            ->get(route('public.receipt', $donation))
            ->assertOk()
            ->assertDontSee('Ajak teman berdonasi')
            ->assertSee('Donasi belum selesai');
    }

    public function test_a_receipt_belongs_only_to_its_own_donor(): void
    {
        $donation = $this->donation($this->campaign(), 50_000, 0);

        $other = User::create([
            'name' => 'Orang Lain', 'email' => 'lain.kwitansi@salamaid.test',
            'password' => Hash::make('rahasia-lokal-12345'),
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);

        $this->actingAs($other)->get(route('public.receipt', $donation))->assertNotFound();
    }
}
