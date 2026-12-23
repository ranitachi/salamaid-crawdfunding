<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Catalog\Entities\Campaign;

class HomeFeatureController extends Controller
{
    public function show(string $slug): View
    {
        $feature = collect(config('home_features'))->firstWhere('slug', $slug);
        abort_if($feature === null, 404);

        if ($slug === 'kalkulator-zakat') {
            $zakatCampaigns = Campaign::query()
                ->where('status', 'published')
                ->with(['organization:id,name,slug', 'category:id,name,slug'])
                ->where(function ($q): void {
                    $q->where('title', 'like', '%zakat%')
                        ->orWhereHas('category', fn ($c) => $c->where('slug', 'like', '%zakat%')->orWhere('name', 'like', '%zakat%'));
                })
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->limit(6)
                ->get();

            if ($zakatCampaigns->isEmpty()) {
                $zakatCampaigns = Campaign::query()
                    ->where('status', 'published')
                    ->with(['organization:id,name,slug', 'category:id,name,slug'])
                    ->orderByDesc('is_featured')
                    ->latest('published_at')
                    ->limit(6)
                    ->get();
            }

            return view('public.zakat-calculator', [
                'feature' => $feature,
                'zakatCampaigns' => $zakatCampaigns,
                'goldPricePerGram' => 968385,
                'nisabAnnual' => 82312725,
            ]);
        }

        return view('public.home-feature', ['feature' => $feature]);
    }
}
