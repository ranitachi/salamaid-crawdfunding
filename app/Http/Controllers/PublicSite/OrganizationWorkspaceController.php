<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Catalog\App\Services\CampaignImageService;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;
use Modules\Operations\App\Services\Admin\PayoutBalanceService;
use Modules\Operations\Entities\Payout;

class OrganizationWorkspaceController extends Controller
{
    public function createCampaign(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        $this->authorize('create', Campaign::class);

        $organizations = Organization::query()
            ->whereIn('id', $user->managedOrganizationIds())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('public.org-campaign-create', [
            'categories' => Category::query()->active()->orderBy('name')->get(['id', 'name']),
            'organizations' => $organizations,
        ]);
    }

    public function storeCampaign(Request $request, CampaignImageService $images): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->isOrganizationAdmin(), 403);
        $this->authorize('create', Campaign::class);

        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'alpha_dash', 'unique:campaigns,slug'],
            'description' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'integer', 'min:10000'],
            'fee_mode' => ['required', Rule::in(['organization', 'donor'])],
            'deadline_at' => ['nullable', 'date'],
            'location_label' => ['nullable', 'string', 'max:190'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        abort_unless(in_array((string) $data['organization_id'], $user->managedOrganizationIds(), true), 403);

        if (blank($data['slug'] ?? null)) {
            $base = Str::slug($data['title']) ?: 'campaign';
            $data['slug'] = $base.'-'.Str::lower(Str::random(6));
        }

        if ($request->hasFile('cover')) {
            $data['cover_url'] = $images->storeCampaignCover($request->file('cover'));
        }
        unset($data['cover']);
        $data['status'] = 'draft';

        Campaign::create($data);

        return redirect()->route('public.org.campaigns.create')
            ->with('success', 'Campaign berhasil dibuat sebagai draft dan siap ditinjau.');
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
