<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeFeatureController extends Controller
{
    public function show(string $slug): View
    {
        $feature = collect(config('home_features'))->firstWhere('slug', $slug);
        abort_if($feature === null, 404);

        return view('public.home-feature', ['feature' => $feature]);
    }
}
