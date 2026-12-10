<?php

namespace Modules\Core\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Core\Entities\PromoBanner;

/**
 * Pengaturan banner promo beranda. Sengaja sederhana: banner hanya berisi
 * teks, tautan, dan urutan, jadi tidak perlu service atau query khusus.
 */
class PromoBannerAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.promo-banners.index', [
            'banners' => PromoBanner::query()->orderBy('sort_order')->orderBy('created_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PromoBanner::create($this->validated($request));

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner ditambahkan.');
    }

    public function update(Request $request, PromoBanner $promoBanner): RedirectResponse
    {
        $promoBanner->update($this->validated($request));

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner diperbarui.');
    }

    public function destroy(PromoBanner $promoBanner): RedirectResponse
    {
        $promoBanner->delete();

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:300'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'audience' => ['required', 'in:all,donor,organization'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
