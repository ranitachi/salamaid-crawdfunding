<?php

namespace App\Http\Controllers\PublicSite;

use App\Exceptions\AdminActionException;
use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Catalog\App\Services\CampaignModerationService;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;
use Modules\Operations\App\Services\Admin\PayoutBalanceService;
use Modules\Operations\Entities\Payout;

class OrganizationWorkspaceController extends Controller
{
    public function campaigns(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);

        $orgIds = $user->managedOrganizationIds();
        $organization = Organization::query()->whereIn('id', $orgIds)->firstOrFail();

        $campaigns = Campaign::query()
            ->whereIn('organization_id', $orgIds)
            ->with(['category:id,name,slug'])
            ->latest('updated_at')
            ->get();

        return view('public.org-campaigns-index', [
            'organization' => $organization,
            'campaigns' => $campaigns,
            'stats' => [
                'total' => $campaigns->count(),
                'published' => $campaigns->where('status', 'published')->count(),
                'under_review' => $campaigns->where('status', 'under_review')->count(),
                'collected' => (int) $campaigns->sum('collected_amount'),
            ],
        ]);
    }

    public function createCampaign(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        $this->authorize('create', Campaign::class);

        $orgIds = $user->managedOrganizationIds();
        $organizations = Organization::query()
            ->whereIn('id', $orgIds)
            ->orderBy('name')
            ->get(['id', 'name', 'organization_type', 'status']);

        $draft = null;
        if ($request->filled('draft')) {
            $draft = Campaign::query()
                ->whereKey($request->string('draft')->toString())
                ->whereIn('organization_id', $orgIds)
                ->firstOrFail();

            abort_unless(in_array($draft->status, ['draft', 'rejected'], true), 403);
        }

        return view('public.org-campaign-create', [
            'categories' => Category::query()->active()->withCount(['campaigns as published_campaigns_count' => fn ($q) => $q->where('status', 'published')])->orderBy('name')->get(['id', 'name', 'slug', 'icon']),
            'organizations' => $organizations,
            'organization' => $organizations->first(),
            'draft' => $draft,
        ]);
    }

    public function storeCampaign(Request $request, ImageUploadService $images): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        $this->authorize('create', Campaign::class);

        $orgIds = $user->managedOrganizationIds();

        $draft = null;
        if ($request->filled('draft_id')) {
            $draft = Campaign::query()
                ->whereKey($request->string('draft_id')->toString())
                ->whereIn('organization_id', $orgIds)
                ->firstOrFail();
            abort_unless(in_array($draft->status, ['draft', 'rejected'], true), 403);
        }

        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'alpha_dash', Rule::unique('campaigns', 'slug')->ignore($draft?->id)],
            'description' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'integer', 'min:10000'],
            'fee_mode' => ['required', Rule::in(['organization', 'donor'])],
            'deadline_at' => ['nullable', 'date'],
            'location_label' => ['nullable', 'string', 'max:190'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'agree_terms' => ['accepted'],
        ], [
            'agree_terms.accepted' => 'Anda harus menyetujui Ketentuan & Kode Etik Galang Dana terlebih dahulu.',
        ]);

        abort_unless(in_array((string) $data['organization_id'], $orgIds, true), 403);

        if ($request->hasFile('cover')) {
            $data['cover_url'] = $images->storeCampaignCover($request->file('cover'), $draft?->cover_url);
        }
        if (blank($data['deadline_at'] ?? null)) {
            $data['deadline_at'] = now()->addDays(60);
        }
        unset($data['cover'], $data['agree_terms']);

        if ($draft) {
            if ($draft->status === 'rejected') {
                $data['status'] = 'draft';
                $data['rejection_reason'] = null;
            }
            $draft->fill($data);
            $draft->save();
            $campaign = $draft;
        } else {
            if (blank($data['slug'] ?? null)) {
                $base = Str::slug($data['title']) ?: 'campaign';
                $data['slug'] = $base.'-'.Str::lower(Str::random(6));
            }
            $data['status'] = 'draft';
            $campaign = Campaign::create($data);
        }

        return redirect()->route('public.org.campaigns.preview', $campaign);
    }

    public function uploadDescriptionImage(Request $request, ImageUploadService $images): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        $this->authorize('create', Campaign::class);

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 4 MB.',
        ]);

        $url = $images->storeCampaignMedia($request->file('image'));

        return response()->json([
            'url' => $url,
            'markdown' => '![Dokumentasi program]('.$url.')',
        ]);
    }

    public function previewCampaign(Request $request, Campaign $campaign): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        abort_unless(in_array((string) $campaign->organization_id, $user->managedOrganizationIds(), true), 403);

        $campaign->load(['organization', 'category']);

        return view('public.org-campaign-preview', [
            'campaign' => $campaign,
        ]);
    }

    public function submitCampaign(Request $request, Campaign $campaign, CampaignModerationService $moderation): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        abort_unless(in_array((string) $campaign->organization_id, $user->managedOrganizationIds(), true), 403);

        if ($campaign->status === 'under_review') {
            return redirect()->route('public.org.campaigns.moderation', $campaign);
        }

        try {
            $moderation->submitForReview($campaign, $user);
        } catch (AdminActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('public.org.campaigns.moderation', $campaign)
            ->with('success', 'Pengajuan galang dana berhasil dikirim ke tahap moderasi admin.');
    }

    public function moderationStatus(Request $request, Campaign $campaign): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        abort_unless(in_array((string) $campaign->organization_id, $user->managedOrganizationIds(), true), 403);

        $campaign->load(['organization', 'category']);

        return view('public.org-campaign-moderation', [
            'campaign' => $campaign,
        ]);
    }

    public function payouts(Request $request, PayoutBalanceService $balance): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);

        $orgIds = $user->managedOrganizationIds();
        $organization = Organization::query()->whereIn('id', $orgIds)->firstOrFail();
        $orgId = (string) $organization->getKey();

        return view('public.org-payouts', [
            'organization' => $organization,
            'availableAmount' => $balance->availableAmount($orgId),
            'settledAmount' => $balance->settledAmount($orgId),
            'reservedAmount' => $balance->reservedAmount($orgId),
            'payouts' => Payout::query()
                ->whereIn('organization_id', $orgIds)
                ->latest('created_at')
                ->paginate(15),
        ]);
    }

    public function storePayout(Request $request, PayoutBalanceService $balance): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);

        $organization = Organization::query()->whereIn('id', $user->managedOrganizationIds())->firstOrFail();
        $available = $balance->availableAmount((string) $organization->getKey());

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ((int) $data['amount'] > $available) {
            return back()
                ->withInput()
                ->withErrors(['amount' => 'Nominal melebihi saldo siap cair (Rp '.number_format($available, 0, ',', '.').').']);
        }

        Payout::create([
            'organization_id' => $organization->getKey(),
            'amount' => (int) $data['amount'],
            'status' => 'requested',
            'requested_by' => $user->getKey(),
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('public.org.payouts')
            ->with('success', 'Pengajuan pencairan dana berhasil dikirim.');
    }
}
