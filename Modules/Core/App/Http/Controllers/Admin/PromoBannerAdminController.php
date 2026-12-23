<?php

namespace Modules\Core\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Core\Entities\PromoBanner;

/**
 * Pengaturan banner promo beranda beserta unggahan gambar latar terkompresi.
 */
class PromoBannerAdminController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
    ) {}

    public function index(Request $request): View
    {
        $banners = PromoBanner::query()->orderBy('sort_order')->orderBy('created_at')->get();
        $editId = $request->string('edit')->toString();
        $editingBanner = $editId !== '' ? $banners->firstWhere('id', $editId) : null;

        return view('admin.promo-banners.index', [
            'banners' => $banners,
            'editingBanner' => $editingBanner,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image_url'] = $this->images->storePromoBanner($request->file('image'));
        }

        PromoBanner::create($data);

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner berhasil ditambahkan.');
    }

    public function update(Request $request, PromoBanner $promoBanner): RedirectResponse
    {
        $data = $this->validated($request, $promoBanner);

        if ($request->hasFile('image')) {
            $data['image_url'] = $this->images->storePromoBanner($request->file('image'), $promoBanner->image_url);
        } elseif ($request->boolean('remove_image') || ($request->has('image_url') && ! $request->filled('image_url'))) {
            $this->images->deleteOwnedFile($promoBanner->image_url);
            $data['image_url'] = null;
        } elseif (! $request->has('image_url')) {
            $data['image_url'] = $promoBanner->image_url;
        } elseif ($data['image_url'] !== $promoBanner->image_url) {
            $this->images->deleteOwnedFile($promoBanner->image_url);
        }

        $promoBanner->update($data);

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(PromoBanner $promoBanner): RedirectResponse
    {
        $this->images->deleteOwnedFile($promoBanner->image_url);
        $promoBanner->delete();

        return redirect()->route('admin.promo-banners.index')->with('success', 'Banner berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?PromoBanner $existing = null): array
    {
        $hasImageAfterSave = $request->hasFile('image')
            || $request->filled('image_url')
            || ($existing?->image_url && ! $request->boolean('remove_image') && (! $request->has('image_url') || $request->filled('image_url')));

        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:60'],
            'title' => [$hasImageAfterSave ? 'nullable' : 'required', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:300'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'cta_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)[^\'"<>\s]*$/i'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)[^\'"<>\s]*$/i'],
            'remove_image' => ['nullable', 'boolean'],
            'audience' => ['required', 'in:all,donor,organization'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'title.required' => 'Judul banner wajib diisi bila tidak mengunggah gambar banner.',
            'cta_url.regex' => 'Tautan tombol harus diawali / atau https://.',
            'image_url.regex' => 'URL gambar harus diawali / atau https://.',
            'image.image' => 'File unggahan banner harus berupa gambar.',
            'image.mimes' => 'Format gambar banner harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar banner maksimal 4 MB.',
        ]);

        unset($data['image'], $data['remove_image']);

        $data['title'] = (string) ($data['title'] ?? '');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
