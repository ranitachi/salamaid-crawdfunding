<?php

namespace Modules\Catalog\App\Http\Controllers\Admin;

use App\Contracts\AdminAuditLogger;
use App\Exceptions\AdminActionException;
use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Catalog\App\Enums\CampaignStatus;
use Modules\Catalog\App\Http\Requests\CampaignIndexRequest;
use Modules\Catalog\App\Http\Requests\RejectCampaignRequest;
use Modules\Catalog\App\Http\Requests\SuspendCampaignRequest;
use Modules\Catalog\App\Queries\CampaignModerationQuery;
use Modules\Catalog\App\Services\CampaignModerationService;
use Modules\Catalog\Entities\Campaign;
use Modules\Catalog\Entities\CampaignMedia;
use Modules\Core\Entities\Category;
use Modules\Core\Entities\Organization;

class CampaignModerationController extends Controller
{
    public function __construct(
        private CampaignModerationQuery $query,
        private CampaignModerationService $service,
        private ImageUploadService $images,
    ) {
    }

    public function index(CampaignIndexRequest $request): View
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        return view('admin.campaigns.index', [
            'campaigns' => $this->query->paginate($filters, $perPage, $request->user()),
            'statuses' => CampaignStatus::options(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'organizations' => Organization::query()->when($request->user()->isOrganizationAdmin(), fn ($query) => $query->whereIn('id', $request->user()->managedOrganizationIds()))->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Campaign::class);

        $organizations = Organization::query()
            ->when($request->user()->isOrganizationAdmin(), fn ($q) => $q->whereIn('id', $request->user()->managedOrganizationIds()))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.campaigns.create', [
            'categories' => Category::query()->active()->orderBy('name')->get(['id', 'name']),
            'organizations' => $organizations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Campaign::class);
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', 'alpha_dash', 'unique:campaigns,slug'],
            'description' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'integer', 'min:1'],
            'fee_mode' => ['required', Rule::in(['organization', 'donor'])],
            'deadline_at' => ['nullable', 'date'],
            'location_label' => ['nullable', 'string', 'max:190'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        if ($request->user()->isOrganizationAdmin()) {
            abort_unless(in_array((string) $data['organization_id'], $request->user()->managedOrganizationIds(), true), 403);
        }
        if ($request->hasFile('cover')) {
            $data['cover_url'] = $this->images->storeCampaignCover($request->file('cover'));
        }
        unset($data['cover']);
        $data['status'] = 'draft';
        $campaign = Campaign::create($data);

        return to_route('admin.campaigns.show', $campaign)->with('success', 'Campaign berhasil dibuat sebagai draft.');
    }

    public function show(Campaign $campaign, Request $request): View
    {
        $this->authorize('view', $campaign);

        $campaign = $this->query->detail($campaign);
        $user = $request->user();

        return view('admin.campaigns.show', [
            'campaign' => $campaign,
            'canModerate' => Gate::forUser($user)->allows('moderate', $campaign),
            'canFeature' => Gate::forUser($user)->allows('feature', $campaign),
            'canDelete' => Gate::forUser($user)->allows('delete', $campaign) && ! $campaign->isPublished(),
            'canForceDelete' => Gate::forUser($user)->allows('forceDelete', $campaign)
                && $campaign->canBePermanentlyDeleted(),
            'canEdit' => Gate::forUser($user)->allows('update', $campaign),
        ]);
    }

    public function edit(Campaign $campaign, Request $request): View
    {
        $this->authorize('update', $campaign);

        return view('admin.campaigns.edit', [
            'campaign' => $campaign,
            'categories' => Category::query()->active()->orderBy('name')->get(['id', 'name']),
            'organizations' => Organization::query()
                ->when($request->user()->isOrganizationAdmin(), fn ($q) => $q->whereIn('id', $request->user()->managedOrganizationIds()))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Campaign $campaign, AdminAuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $campaign);

        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'category_id' => ['nullable', 'uuid', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', 'alpha_dash', Rule::unique('campaigns', 'slug')->ignore($campaign->id)],
            'description' => ['required', 'string', 'max:10000'],
            'target_amount' => ['required', 'integer', 'min:1'],
            'fee_mode' => ['required', Rule::in(['organization', 'donor'])],
            'deadline_at' => ['nullable', 'date'],
            'location_label' => ['nullable', 'string', 'max:190'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->user()->isOrganizationAdmin()) {
            abort_unless(in_array((string) $data['organization_id'], $request->user()->managedOrganizationIds(), true), 403);
        }

        if ($request->hasFile('cover')) {
            $data['cover_url'] = $this->images->storeCampaignCover($request->file('cover'), $campaign->cover_url);
        }
        unset($data['cover']);

        $before = $campaign->only(['organization_id', 'category_id', 'title', 'slug', 'description', 'target_amount', 'fee_mode', 'deadline_at', 'location_label', 'cover_url', 'status', 'published_at', 'rejection_reason']);
        if ($campaign->status === 'published') {
            $data['status'] = 'under_review';
            $data['published_at'] = null;
            $data['rejection_reason'] = null;
        } elseif ($campaign->status === 'rejected') {
            $data['status'] = 'draft';
            $data['rejection_reason'] = null;
        }

        $campaign->fill($data);
        $campaign->save();
        $audit->log('campaign.updated', $campaign, $before, $campaign->only(array_keys($before)), null, $request->user());

        $message = $before['status'] === 'published'
            ? 'Campaign diperbarui dan dikembalikan ke antrean review.'
            : 'Campaign berhasil diperbarui.';

        return redirect()->route('admin.campaigns.show', $campaign)->with('success', $message);
    }

    public function storeMedia(Request $request, Campaign $campaign, AdminAuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $campaign);
        $data = $request->validate([
            'media' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:190'],
        ]);
        $url = $this->images->storeCampaignMedia($request->file('media'));
        $media = CampaignMedia::create([
            'campaign_id' => $campaign->id,
            'type' => 'image',
            'url' => $url,
            'caption' => $data['caption'] ?? null,
            'sort' => (int) $campaign->media()->max('sort') + 1,
        ]);
        $audit->log('campaign.media.added', $media, [], ['campaign_id' => $campaign->id, 'type' => 'image'], null, $request->user());

        return redirect()->route('admin.campaigns.show', $campaign)->with('success', 'Media campaign berhasil ditambahkan.');
    }

    public function destroyMedia(Request $request, Campaign $campaign, CampaignMedia $media, AdminAuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $campaign);
        abort_unless((string) $media->campaign_id === (string) $campaign->id, 404);
        $this->images->deleteOwnedFile($media->url);
        $audit->log('campaign.media.removed', $media, ['campaign_id' => $campaign->id], [], null, $request->user());
        $media->delete();

        return redirect()->route('admin.campaigns.show', $campaign)->with('success', 'Media campaign berhasil dihapus.');
    }

    public function uploadDescriptionImage(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Campaign::class);

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 4 MB.',
        ]);

        $url = $this->images->storeCampaignMedia($request->file('image'));

        return response()->json([
            'url' => $url,
            'markdown' => '![Dokumentasi program]('.$url.')',
        ]);
    }

    public function submit(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('moderate', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->submitForReview($campaign, $request->user()),
            'Campaign dikirim ke antrean review.',
        );
    }

    public function publish(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('moderate', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->publish($campaign, $request->user()),
            'Campaign berhasil dipublikasikan.',
        );
    }

    public function reject(RejectCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        return $this->run(
            $campaign,
            fn () => $this->service->reject($campaign, $request->user(), (string) $request->validated('reason')),
            'Campaign ditolak dan alasan sudah dicatat.',
        );
    }

    public function suspend(SuspendCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        return $this->run(
            $campaign,
            fn () => $this->service->suspend($campaign, $request->user(), (string) $request->validated('reason')),
            'Campaign berhasil ditangguhkan.',
        );
    }

    public function restore(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('moderate', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->restore($campaign, $request->user()),
            'Status campaign berhasil dipulihkan.',
        );
    }

    public function close(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('moderate', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->close($campaign, $request->user()),
            'Campaign berhasil ditutup.',
        );
    }

    public function feature(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('feature', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->feature($campaign, $request->user()),
            'Campaign ditandai sebagai featured.',
        );
    }

    public function unfeature(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('feature', $campaign);

        return $this->run(
            $campaign,
            fn () => $this->service->unfeature($campaign, $request->user()),
            'Status featured campaign dilepas.',
        );
    }

    public function destroy(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('delete', $campaign);

        try {
            $this->service->delete($campaign, $request->user());
        } catch (AdminActionException $exception) {
            return $this->redirectToCampaign($campaign, $exception->getMessage(), false);
        }

        return redirect()
            ->route('admin.campaigns.index')
            ->with('success', 'Campaign dihapus dari daftar aktif.');
    }

    public function forceDestroy(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->authorize('forceDelete', $campaign);

        try {
            $this->service->forceDelete($campaign, $request->user());
        } catch (AdminActionException $exception) {
            return $this->redirectToCampaign($campaign, $exception->getMessage(), false);
        }

        return redirect()
            ->route('admin.campaigns.index')
            ->with('success', 'Campaign dihapus permanen.');
    }

    private function run(Campaign $campaign, callable $action, string $successMessage): RedirectResponse
    {
        try {
            $action();
        } catch (AdminActionException $exception) {
            return $this->redirectToCampaign($campaign, $exception->getMessage(), false);
        }

        return $this->redirectToCampaign($campaign->refresh(), $successMessage);
    }

    private function redirectToCampaign(Campaign $campaign, string $message, bool $success = true): RedirectResponse
    {
        return redirect()
            ->route('admin.campaigns.show', $campaign)
            ->with($success ? 'success' : 'error', $message);
    }
}
