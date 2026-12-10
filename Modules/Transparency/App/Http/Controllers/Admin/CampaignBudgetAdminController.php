<?php

namespace Modules\Transparency\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\Entities\Campaign;
use Modules\Transparency\Entities\CampaignBudgetItem;

/**
 * Rencana anggaran kampanye. Lembaga mengisi pos dan targetnya; realisasinya
 * datang dari laporan dana yang ditautkan ke pos, bukan diketik ulang.
 */
class CampaignBudgetAdminController extends Controller
{
    public function index(Request $request, Campaign $campaign): View
    {
        $this->authorizeCampaign($request, $campaign);

        return view('admin.transparency.budget', [
            'campaign' => $campaign,
            'items' => $campaign->budgetItems()->get(),
            'reports' => $campaign->updates()->public()->get(),
        ]);
    }

    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($request, $campaign);

        CampaignBudgetItem::create($this->validated($request) + ['campaign_id' => $campaign->getKey()]);

        return back()->with('success', 'Pos anggaran ditambahkan.');
    }

    public function update(Request $request, Campaign $campaign, CampaignBudgetItem $budgetItem): RedirectResponse
    {
        $this->authorizeCampaign($request, $campaign);
        $budgetItem->update($this->validated($request));

        return back()->with('success', 'Pos anggaran diperbarui.');
    }

    public function destroy(Request $request, Campaign $campaign, CampaignBudgetItem $budgetItem): RedirectResponse
    {
        $this->authorizeCampaign($request, $campaign);

        // Laporan yang menautkan pos ini dilepas, bukan ikut terhapus.
        $budgetItem->reports()->update(['budget_item_id' => null]);
        $budgetItem->delete();

        return back()->with('success', 'Pos anggaran dihapus; laporan terkait dilepas tautannya.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'planned_amount' => ['required', 'integer', 'min:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function authorizeCampaign(Request $request, Campaign $campaign): void
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        if ($user->isOrganizationAdmin()) {
            abort_unless(in_array((string) $campaign->organization_id, $user->managedOrganizationIds(), true), 403);
        }
    }
}
