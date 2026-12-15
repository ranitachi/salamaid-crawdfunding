<?php

namespace App\Queries\PublicSite;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\Entities\Campaign;
use Modules\Donation\Entities\Donation;
use Modules\Core\Entities\Category;

class CampaignQuery
{
    public function featured(int $limit = 3, ?string $category = null): Collection
    {
        if (! $this->tablesAvailable()) return collect();

        return $this->base()->where('is_featured', true)
            ->when($category, fn (Builder $query) => $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $category)))
            ->latest('featured_at')->limit($limit)->get();
    }

    public function urgent(int $limit = 3, ?string $category = null): Collection
    {
        if (! $this->tablesAvailable()) return collect();

        return $this->base()
            ->whereNotNull('deadline_at')
            ->when($category, fn (Builder $query) => $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $category)))
            ->orderBy('deadline_at')
            ->limit($limit)
            ->get();
    }

    public function programs(int $limit = 6): Collection
    {
        if (! $this->tablesAvailable()) return collect();

        return $this->base()->latest('published_at')->limit($limit)->get();
    }

    public function featuredPage(int $perPage = 3, int $page = 1)
    {
        if (! $this->tablesAvailable()) {
            return new LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->base()
            ->where('is_featured', true)
            ->latest('featured_at')
            ->paginate($perPage, ['*'], 'featured_page', $page)
            ->withQueryString();
    }

    public function programsPage(int $perPage = 6, int $page = 1)
    {
        if (! $this->tablesAvailable()) {
            return new LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->base()
            ->latest('published_at')
            ->paginate($perPage, ['*'], 'program_page', $page)
            ->withQueryString();
    }

    public function paginate(Request $request, int $perPage = 12)
    {
        if (! $this->tablesAvailable()) {
            return new LengthAwarePaginator([], 0, $perPage, 1, ['path' => $request->url()]);
        }

        $query = $this->base()
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = trim((string) $request->string('q'));
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('campaigns.title', 'like', "%{$term}%")
                        ->orWhere('campaigns.description', 'like', "%{$term}%")
                        ->orWhereHas('organization', fn (Builder $organization) => $organization->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('category'), fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $request->string('category'))));

        $statusFilter = $request->string('status_filter')->toString();
        if ($statusFilter === 'urgent') {
            $query->whereNotNull('deadline_at')->where('deadline_at', '<=', now()->addDays(14));
        } elseif ($statusFilter === 'routine') {
            $query->whereNull('deadline_at');
        } elseif ($statusFilter === 'almost_done') {
            $query->where('target_amount', '>', 0)->whereRaw('collected_amount >= target_amount * 0.75');
        }

        $orgTypes = array_filter((array) $request->input('org_type', []));
        if ($orgTypes !== []) {
            $query->whereHas('organization', function (Builder $org) use ($orgTypes): void {
                $org->where(function (Builder $sub) use ($orgTypes): void {
                    if (in_array('yayasan', $orgTypes, true)) {
                        $sub->orWhereIn('organization_type', ['yayasan', 'lembaga']);
                    }
                    if (in_array('mitra', $orgTypes, true)) {
                        $sub->orWhere('status', 'verified');
                    }
                    if (in_array('komunitas', $orgTypes, true)) {
                        $sub->orWhere('organization_type', 'komunitas')
                            ->orWhere('name', 'like', '%Komunitas%');
                    }
                });
            });
        }

        $region = $request->string('region')->toString();
        $regionKeywords = match ($region) {
            'jawa' => ['jawa', 'jakarta', 'bandung', 'surabaya', 'semarang', 'yogyakarta', 'jogja', 'bogor', 'depok', 'tangerang', 'bekasi', 'banten'],
            'sumatera' => ['sumatera', 'sumatra', 'aceh', 'padang', 'medan', 'palembang', 'lampung', 'riau', 'jambi', 'bengkulu'],
            'timur' => ['papua', 'maluku', 'ntt', 'ntb', 'sulawesi', 'kalimantan', 'timur', '3t', 'flores', 'lombok'],
            default => [],
        };
        if ($regionKeywords !== []) {
            $query->where(function (Builder $sub) use ($regionKeywords): void {
                foreach ($regionKeywords as $word) {
                    $sub->orWhere('location_label', 'like', "%{$word}%");
                }
            });
        }

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'urgent', 'ending_soon' => $query->orderByRaw('CASE WHEN deadline_at IS NULL THEN 1 ELSE 0 END, deadline_at ASC')->latest('published_at'),
            'most_collected' => $query->orderByDesc('collected_amount')->latest('published_at'),
            'near_target' => $query->orderByRaw('CASE WHEN target_amount > 0 THEN CASE WHEN collected_amount >= target_amount THEN 1.0 ELSE (collected_amount * 1.0 / target_amount) END ELSE 0 END DESC')->latest('published_at'),
            default => $query->latest('published_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function categories(): Collection
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('campaigns')) return collect();

        return Category::query()
            ->active()
            ->whereHas('campaigns', fn (Builder $campaign) => $campaign->where('status', 'published'))
            ->withCount(['campaigns as published_campaigns_count' => fn (Builder $campaign) => $campaign->where('status', 'published')])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon']);
    }

    /**
     * Ringkasan keuangan kampanye untuk tab Alokasi Dana.
     *
     * "Sudah dicairkan" memakai laporan dana yang sudah dipublikasikan, bukan
     * payout lembaga, karena payout bersifat per lembaga sedangkan angka di
     * halaman ini harus per kampanye.
     *
     * @return array{collected: int, disbursed: int, remaining: int, platform_fee: int, progress: int, realized: int}
     */
    public function allocationSummary(Campaign $campaign): array
    {
        $collected = (int) ($campaign->paid_amount ?? 0);
        $target = (int) $campaign->target_amount;

        $disbursed = (int) $campaign->updates
            ->filter(fn ($update) => $update->isFundReport())
            ->sum('amount_used');

        $platformFee = (int) Donation::query()
            ->where('campaign_id', $campaign->getKey())
            ->where('status', 'paid')
            ->sum('fee_platform');

        return [
            'collected' => $collected,
            'disbursed' => $disbursed,
            'remaining' => max(0, $collected - $disbursed),
            'platform_fee' => $platformFee,
            'progress' => $target > 0 ? min(100, (int) round($collected / $target * 100)) : 0,
            'realized' => $collected > 0 ? min(100, (int) round($disbursed / $collected * 100)) : 0,
        ];
    }

    public function findPublished(string $slug): ?Campaign
    {
        if (! $this->tablesAvailable()) return null;

        return Campaign::query()
            ->published()
            ->where('slug', $slug)
            ->whereHas('organization', fn (Builder $organization) => $organization->where('status', 'verified'))
            ->with([
                'organization:id,name,slug,status,logo_url,banner_url,tagline,primary_color,secondary_color,description,address,contact_email,contact_phone,website_url,instagram_url,facebook_url,whatsapp_url',
                'category:id,name,slug,icon',
                'media' => fn ($media) => $media->orderBy('sort'),
                'updates' => fn ($updates) => $updates->public()->with('attachments')->latest('published_at'),
                'budgetItems',
            ])
            ->withSum(['donations as paid_amount' => fn (Builder $donation) => $donation->where('status', 'paid')], 'net_amount')
            ->withCount(['donations as paid_donation_count' => fn (Builder $donation) => $donation->where('status', 'paid')])
            ->first();
    }

    private function tablesAvailable(): bool
    {
        return Schema::hasTable('campaigns') && Schema::hasTable('organizations') && Schema::hasTable('donations');
    }

    private function base(): Builder
    {
        return Campaign::query()
            ->published()
            ->whereHas('organization', fn (Builder $organization) => $organization->where('status', 'verified'))
            ->with(['organization:id,name,slug,status,logo_url', 'category:id,name,slug,icon'])
            ->withSum(['donations as paid_amount' => fn (Builder $donation) => $donation->where('status', 'paid')], 'net_amount')
            ->withCount(['donations as paid_donation_count' => fn (Builder $donation) => $donation->where('status', 'paid')]);
    }
}
