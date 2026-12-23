<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Queries\PublicSite\CampaignQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Donation\Entities\Donation;
use Modules\Payment\App\Exceptions\MayarRequestException;
use App\Services\PublicReceiptPdfService;
use App\Services\AppSettingsService;

class PublicAccountController extends Controller
{
    public function __construct(private readonly CampaignQuery $campaigns)
    {
    }

    public function account(Request $request): View
    {
        $user = $request->user();
        $donations = Donation::query()->where('user_id', $user->getKey());

        $orgProfile = null;
        if ($user->isOrganizationAdmin()) {
            $orgIds = $user->managedOrganizationIds();
            $organization = \Modules\Core\Entities\Organization::query()->whereIn('id', $orgIds)->first();
            if ($organization) {
                $orgCampaigns = \Modules\Catalog\Entities\Campaign::query()->whereIn('organization_id', $orgIds);
                $orgProfile = [
                    'organization' => $organization,
                    'active_campaigns' => (clone $orgCampaigns)->where('status', 'published')->count(),
                    'collected_amount' => (int) (clone $orgCampaigns)->sum('collected_amount'),
                    'disbursed_amount' => (int) \Modules\Operations\Entities\Payout::query()
                        ->whereIn('organization_id', $orgIds)
                        ->where('status', 'paid')
                        ->sum('amount'),
                ];
            }
        }

        return view('public.account', [
            'user' => $user,
            'unreadCount' => $user->unreadNotifications()->count(),
            'donationCount' => (clone $donations)->count(),
            'paidDonationAmount' => (int) (clone $donations)->where('status', 'paid')->sum('net_amount'),
            'pendingDonationCount' => (clone $donations)->whereIn('status', ['pending', 'expired'])->count(),
            'orgProfile' => $orgProfile,
        ]);
    }

    public function user(Request $request): View
    {
        if ($request->user()) {
            return $this->account($request);
        }

        return view('public.user');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc,filter', 'max:190', Rule::unique('users', 'email')->ignore($user->getKey())],
            'mobile' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{8,24}$/'],
        ]);

        $user->forceFill($data)->save();

        return to_route('public.account')->with('status_message', 'Profil berhasil diperbarui.');
    }

    public function storeDeviceToken(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'in:android,ios,web'],
            'token' => ['required', 'string', 'max:512'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        \App\Models\UserDeviceToken::query()->updateOrCreate(
            ['token' => $data['token']],
            [
                'user_id' => $request->user()->getKey(),
                'platform' => $data['platform'],
                'device_name' => $data['device_name'] ?? null,
                'last_used_at' => now(),
            ],
        );

        return response()->json(['status' => 'ok']);
    }

    public function destroyDeviceToken(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
        ]);

        \App\Models\UserDeviceToken::query()
            ->where('user_id', $request->user()->getKey())
            ->where('token', $data['token'])
            ->delete();

        return response()->json(['status' => 'ok']);
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'user') {
            return back()->with('status_message', 'Akun pengelola lembaga atau admin tidak dapat dihapus langsung. Hubungi tim Salamaid untuk proses serah terima.');
        }

        \App\Models\UserDeviceToken::query()->where('user_id', $user->getKey())->delete();

        $user->forceFill([
            'name' => 'Akun Dihapus',
            'email' => 'deleted+'.$user->getKey().'@deleted.salamaid.local',
            'mobile' => null,
            'is_active' => false,
        ])->save();

        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home')->with('status_message', 'Akun Anda berhasil dinonaktifkan dan data pribadi telah dihapus.');
    }

    public function help(): View
    {
        $articles = HelpArticle::query()->published()->with('helpCategory')->orderBy('sort_order')->orderBy('id')->get()
            ->sortBy(fn (HelpArticle $article) => [$article->helpCategory?->sort_order ?? 999, $article->category, $article->sort_order, $article->id]);

        return view('public.help', ['articles' => $articles->groupBy('category')]);
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function about(AppSettingsService $settings): View
    {
        return view('public.about', ['brand' => $settings->all()]);
    }

    public function contact(AppSettingsService $settings): View
    {
        return view('public.contact', ['brand' => $settings->all()]);
    }

    public function donations(Request $request): View
    {
        $userId = $request->user()->getKey();
        $donations = Donation::query()
            ->where('user_id', $userId)
            ->with([
                'campaign:id,title,slug,cover_url,status',
                'payment:id,donation_id,provider,order_id,status,paid_at',
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $paidQuery = Donation::query()->where('user_id', $userId)->where('status', 'paid');
        $paidCampaignIds = (clone $paidQuery)->distinct()->pluck('campaign_id')->filter();
        $completedPrograms = \Modules\Catalog\Entities\Campaign::query()
            ->whereIn('id', $paidCampaignIds)
            ->where('status', 'closed')
            ->count();

        $summary = [
            'total_paid' => (int) (clone $paidQuery)->sum('gross_amount'),
            'program_count' => $paidCampaignIds->count(),
            'completed_programs' => $completedPrograms,
            'ongoing_programs' => max(0, $paidCampaignIds->count() - $completedPrograms),
            'paid_count' => (clone $paidQuery)->count(),
            'pending_count' => Donation::query()->where('user_id', $userId)->where('status', 'pending')->count(),
            'other_count' => Donation::query()->where('user_id', $userId)->whereNotIn('status', ['paid', 'pending'])->count(),
        ];

        return view('public.donations', compact('donations', 'summary'));
    }

    public function receipt(Request $request, Donation $donation): View
    {
        abort_unless((string) $donation->user_id === (string) $request->user()->getKey(), 404);
        // Kartu kampanye pada kwitansi butuh gambar, kategori, dan lembaganya.
        $donation->load([
            'campaign:id,title,slug,cover_url,category_id,organization_id,fee_mode',
            'campaign.category:id,name',
            'campaign.organization:id,name,slug',
            'payment',
        ]);

        return view('public.receipt', compact('donation'));
    }

    public function downloadReceipt(Request $request, Donation $donation, PublicReceiptPdfService $pdf)
    {
        abort_unless((string) $donation->user_id === (string) $request->user()->getKey(), 404);
        abort_unless($donation->status === 'paid', 404);
        $donation->load(['campaign:id,title', 'user:id,name', 'payment:id,donation_id,order_id']);
        $document = $pdf->generate($donation);

        return response($document['contents'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$document['filename'].'"',
            'Content-Length' => (string) strlen($document['contents']),
        ]);
    }

    public function regeneratePayment(Request $request, Donation $donation, \App\Services\PublicDonationCheckoutService $checkout): RedirectResponse
    {
        abort_unless((string) $donation->user_id === (string) $request->user()->getKey(), 404);
        $validated = $request->validate(['mobile' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{8,24}$/']]);

        try {
            $checkout->regenerate($donation, $validated['mobile'] ?? null);
            return to_route('public.receipt', $donation)->with('status_message', 'Link pembayaran baru berhasil dibuat.');
        } catch (MayarRequestException|\RuntimeException $exception) {
            report($exception);
            return to_route('public.receipt', $donation)->with('status_error', 'Link pembayaran belum dapat dibuat. Silakan coba lagi.');
        }
    }

    public function inbox(Request $request): View
    {
        $tab = $request->string('tab')->toString() ?: 'all';
        abort_unless(in_array($tab, ['all', 'donations', 'updates', 'submissions'], true), 404);

        $user = $request->user();
        $userId = $user->getKey();
        $notificationsQuery = $user->notifications()->latest();
        if ($tab === 'donations') {
            $notificationsQuery->whereIn('data->kind', ['payment_success', 'payment_expired']);
        } elseif ($tab === 'updates') {
            $notificationsQuery->whereIn('data->kind', ['distribution', 'impact']);
        }

        $notifications = $notificationsQuery->paginate(20)->withQueryString();
        $feedItems = $this->buildInboxFeed($user, $notifications->getCollection());

        return view('public.inbox', [
            'notifications' => $notifications,
            'feedItems' => $feedItems,
            'unreadCount' => $user->unreadNotifications()->count(),
            'initiatives' => $this->campaigns->urgent(2),
            'tab' => $tab,
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    private function buildInboxFeed(\App\Models\User $user, \Illuminate\Support\Collection $notifications): \Illuminate\Support\Collection
    {
        $items = collect();

        foreach ($notifications as $notification) {
            $data = is_array($notification->data) ? $notification->data : [];
            $kind = (string) ($data['kind'] ?? '');
            $category = match (true) {
                in_array($kind, ['payment_success', 'payment_expired'], true) => 'transaksi',
                in_array($kind, ['distribution', 'impact'], true) => 'program',
                default => 'pengajuan',
            };
            $items->push([
                'id' => 'notif-'.$notification->id,
                'category' => $category,
                'badge' => match ($kind) {
                    'payment_success' => 'Donasi Berhasil',
                    'payment_expired' => 'Batas Waktu Habis',
                    'distribution' => 'Kabar Penyaluran',
                    'impact' => 'Implementasi Program',
                    default => 'Notifikasi Sistem',
                },
                'tone' => match ($kind) {
                    'payment_success', 'impact' => 'green',
                    'payment_expired' => 'red',
                    'distribution' => 'amber',
                    default => 'red',
                },
                'pulse' => $notification->read_at === null,
                'unread' => $notification->read_at === null,
                'notification_id' => $notification->id,
                'time' => $notification->created_at?->diffForHumans() ?? 'Baru saja',
                'timestamp' => $notification->created_at?->timestamp ?? 0,
                'title' => (string) ($data['title'] ?? 'Pembaruan Salamaid'),
                'subtitle' => (string) ($data['campaign_title'] ?? ''),
                'body' => (string) ($data['message'] ?? $data['description'] ?? ''),
                'image' => $data['media_url'] ?? null,
                'action_label' => 'Lihat Detail',
                'action_url' => route('public.inbox.show', $notification->id),
            ]);
        }

        if ($user->isOrganizationAdmin()) {
            $orgIds = $user->managedOrganizationIds();
            $orgCampaigns = \Modules\Catalog\Entities\Campaign::query()
                ->whereIn('organization_id', $orgIds)
                ->latest('updated_at')
                ->limit(4)
                ->get();

            foreach ($orgCampaigns as $c) {
                $items->push([
                    'id' => 'org-camp-'.$c->id,
                    'category' => 'pengajuan',
                    'badge' => match ($c->status) {
                        'under_review' => 'Pengajuan Moderasi',
                        'published' => 'Galang Dana Diterima',
                        'rejected' => 'Perlu Perbaikan',
                        default => 'Draft Galang Dana',
                    },
                    'tone' => match ($c->status) {
                        'published' => 'green',
                        'under_review' => 'amber',
                        'rejected' => 'red',
                        default => 'neutral',
                    },
                    'pulse' => $c->status === 'under_review',
                    'unread' => false,
                    'time' => $c->updated_at?->diffForHumans() ?? '',
                    'timestamp' => $c->updated_at?->timestamp ?? 0,
                    'title' => $c->title,
                    'subtitle' => 'Target Rp '.number_format((int) $c->target_amount, 0, ',', '.'),
                    'body' => match ($c->status) {
                        'under_review' => 'Pengajuan galang dana sedang ditinjau oleh admin kurator Salamaid.',
                        'published' => 'Alhamdulillah, pengajuan galang dana telah disetujui dan terbit ke publik.',
                        'rejected' => 'Pengajuan memerlukan perbaikan: '.($c->rejection_reason ?: 'Periksa catatan admin.'),
                        default => 'Draf galang dana tersimpan dan siap dilanjutkan ke tahap pratinjau.',
                    },
                    'image' => $c->cover_url,
                    'action_label' => $c->status === 'published' ? 'Lihat Halaman Publik' : 'Pantau Pengajuan',
                    'action_url' => $c->status === 'published'
                        ? route('public.campaigns.show', $c->slug)
                        : route('public.org.campaigns.moderation', $c),
                ]);
            }

            $orgPayouts = \Modules\Operations\Entities\Payout::query()
                ->whereIn('organization_id', $orgIds)
                ->latest('updated_at')
                ->limit(3)
                ->get();

            foreach ($orgPayouts as $p) {
                $items->push([
                    'id' => 'org-payout-'.$p->id,
                    'category' => 'pengajuan',
                    'badge' => 'Pencairan · '.ucfirst($p->status),
                    'tone' => $p->status === 'paid' ? 'green' : ($p->status === 'rejected' ? 'red' : 'amber'),
                    'pulse' => $p->status === 'requested',
                    'unread' => false,
                    'time' => $p->updated_at?->diffForHumans() ?? '',
                    'timestamp' => $p->updated_at?->timestamp ?? 0,
                    'title' => 'Pencairan Dana Rp '.number_format((int) $p->amount, 0, ',', '.'),
                    'subtitle' => $p->note ?: 'Pengajuan pencairan kas organisasi',
                    'body' => match ($p->status) {
                        'paid' => 'Dana pencairan telah ditransfer ke rekening resmi lembaga.',
                        'approved' => 'Pengajuan pencairan disetujui dan sedang diproses transfer.',
                        'rejected' => 'Pengajuan pencairan ditolak. Silakan periksa detail di menu Pencairan.',
                        default => 'Pengajuan pencairan sedang menunggu persetujuan tim keuangan Salamaid.',
                    },
                    'image' => null,
                    'action_label' => 'Lihat Pencairan',
                    'action_url' => route('public.org.payouts'),
                ]);
            }
        }

        // Kabar implementasi / penyaluran program terbaru
        $donatedCampaignIds = Donation::query()
            ->where('user_id', $user->getKey())
            ->where('status', 'paid')
            ->distinct()
            ->pluck('campaign_id')
            ->filter();

        $updates = \Modules\Transparency\Entities\CampaignUpdate::query()
            ->public()
            ->when($donatedCampaignIds->isNotEmpty(), fn ($q) => $q->whereIn('campaign_id', $donatedCampaignIds))
            ->with('campaign:id,title,slug')
            ->latest('published_at')
            ->limit(4)
            ->get();

        foreach ($updates as $u) {
            if (! $u->campaign) {
                continue;
            }
            $items->push([
                'id' => 'upd-'.$u->id,
                'category' => 'program',
                'badge' => $u->isFundReport() ? 'Implementasi & Penyaluran' : 'Kabar Terbaru',
                'tone' => $u->isFundReport() ? 'green' : 'red',
                'pulse' => true,
                'unread' => false,
                'time' => ($u->published_at ?? $u->created_at)?->diffForHumans() ?? '',
                'timestamp' => ($u->published_at ?? $u->created_at)?->timestamp ?? 0,
                'title' => $u->title,
                'subtitle' => $u->campaign->title,
                'body' => str((string) $u->content)->squish()->limit(160)->toString(),
                'image' => $u->media_url,
                'action_label' => 'Baca Laporan Lengkap',
                'action_url' => route('public.campaigns.show', $u->campaign->slug),
            ]);
        }

        // Transaksi donasi terbaru pengguna
        $recentDonations = Donation::query()
            ->where('user_id', $user->getKey())
            ->with('campaign:id,title,slug')
            ->latest()
            ->limit(3)
            ->get();

        foreach ($recentDonations as $d) {
            $items->push([
                'id' => 'don-'.$d->id,
                'category' => 'transaksi',
                'badge' => $d->status === 'paid' ? 'Donasi Berhasil' : ($d->status === 'pending' ? 'Menunggu Pembayaran' : 'Status Donasi'),
                'tone' => $d->status === 'paid' ? 'green' : ($d->status === 'pending' ? 'amber' : 'red'),
                'pulse' => $d->status === 'paid',
                'unread' => false,
                'time' => $d->created_at?->diffForHumans() ?? '',
                'timestamp' => $d->created_at?->timestamp ?? 0,
                'title' => 'Rp '.number_format((int) $d->gross_amount, 0, ',', '.').' — '.($d->campaign?->title ?? 'Program Salamaid'),
                'subtitle' => $d->receipt_number ? 'No. Referensi: '.$d->receipt_number : 'Transaksi Donasi',
                'body' => $d->status === 'paid'
                    ? 'Donasi Anda telah terverifikasi amanah dan masuk ke kas penyaluran resmi.'
                    : 'Selesaikan pembayaran agar dukungan Anda segera tersalurkan.',
                'image' => null,
                'action_label' => $d->status === 'paid' ? 'Lihat Kwitansi' : 'Bayar Sekarang',
                'action_url' => route('public.receipt', $d),
            ]);
        }

        return $items->sortByDesc('timestamp')->values();
    }

    public function showNotification(Request $request, string $notification): View
    {
        $notification = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $notification->markAsRead();

        return view('public.inbox-show', compact('notification'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();
        return back()->with('status_message', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('status_message', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
