<?php

namespace App\Http\Controllers\PublicSite;

use App\Queries\PublicSite\CampaignQuery;
use App\Http\Requests\PublicDonationRequest;
use App\Services\PublicDonationCheckoutService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Donation\App\Services\PlatformFeeService;

class CampaignController
{
    public function __construct(
        private readonly CampaignQuery $campaigns,
        private readonly PublicDonationCheckoutService $checkout,
        private readonly PlatformFeeService $fee,
    ) {}

    public function home(Request $request): View
    {
        $featured = $this->campaigns->featuredPage(3, max(1, $request->integer('featured_page', 1)));

        return view('public.home', [
            'featured' => $featured,
            'heroCampaign' => $featured->first(),
            'urgent' => $this->campaigns->urgent(),
            'categories' => $this->campaigns->categories(),
            'programs' => $this->campaigns->programsPage(6, max(1, $request->integer('program_page', 1))),
        ]);
    }

    public function program(Request $request): View
    {
        $category = $request->string('category')->toString() ?: null;

        return view('public.program', [
            'campaigns' => $this->campaigns->paginate($request),
            'categories' => $this->campaigns->categories(),
            'featured' => $this->campaigns->featured(category: $category),
            'urgent' => $this->campaigns->urgent(category: $category),
        ]);
    }

    public function show(string $slug): View
    {
        $campaign = $this->campaigns->findPublished($slug);
        abort_if($campaign === null, 404);
        $recentDonations = \Modules\Donation\Entities\Donation::query()
            ->where('campaign_id', $campaign->id)
            ->where('status', 'paid')
            ->with('user:id,name')
            ->latest('paid_at')
            ->limit(10)
            ->get(['id', 'user_id', 'anonymous', 'gross_amount', 'message', 'paid_at', 'created_at']);

        return view('public.campaigns.show', [
            'campaign' => $campaign,
            'allocation' => $this->campaigns->allocationSummary($campaign),
            'recentDonations' => $recentDonations,
            'description' => str($campaign->description)->squish()->limit(160),
            'ogImage' => $campaign->cover_url,
        ]);
    }

    public function transparency(string $slug): View
    {
        $campaign = $this->campaigns->findPublished($slug);
        abort_if($campaign === null, 404);

        $updates = $campaign->updates;
        $reports = $updates->filter(fn ($update) => $update->isFundReport())->values();

        return view('public.campaigns.transparency', [
            'campaign' => $campaign,
            'updates' => $updates,
            'reports' => $reports,
            'reportedAmount' => (int) $reports->sum('amount_used'),
            'description' => 'Kabar terbaru dan laporan alokasi dana untuk '.$campaign->title.'.',
            'ogImage' => $campaign->cover_url,
        ]);
    }

    public function donate(string $slug): View
    {
        $campaign = $this->checkout->campaign($slug);
        abort_if($campaign === null, 404);
        return view('public.campaigns.donate', [
            'campaign' => $campaign,
            'channels' => $this->checkout->channels(),
            'feeMode' => $this->fee->mode($campaign),
            'feeActive' => $this->fee->isActive(),
            // Dipakai ringkasan agar total ikut berubah saat nominal diubah.
            // Server tetap yang menentukan saat formulir dikirim.
            'feeConfig' => [
                'percent' => (float) config('platform.fee.percent', 0),
                'flat' => (int) config('platform.fee.flat', 0),
                'min' => (int) config('platform.fee.min', 0),
                'max' => (int) config('platform.fee.max', 0),
                'mode' => $this->fee->mode($campaign),
            ],
        ]);
    }

    public function storeDonation(PublicDonationRequest $request, string $slug)
    {
        $campaign = $this->checkout->campaign($slug);
        abort_if($campaign === null, 404);

        try {
            $result = $this->checkout->create($campaign, $request->validated());
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Pembayaran belum dapat dibuat. Silakan coba lagi.');
        }

        if ($result['payment'] === null) {
            return redirect()
                ->route('public.receipt', $result['donation'])
                ->with('status_message', 'Donasi berhasil dibayar dari Saku Kebaikan.');
        }

        return redirect()->away($result['payment']->redirect_url);
    }
}
