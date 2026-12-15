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

        return view('public.account', [
            'user' => $user,
            'unreadCount' => $user->unreadNotifications()->count(),
            'donationCount' => (clone $donations)->count(),
            'paidDonationAmount' => (int) (clone $donations)->where('status', 'paid')->sum('net_amount'),
            'pendingDonationCount' => (clone $donations)->whereIn('status', ['pending', 'expired'])->count(),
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
        $tab = $request->string('tab')->toString();
        abort_unless(in_array($tab, ['', 'all', 'donations', 'updates'], true), 404);
        $notifications = $request->user()->notifications()->latest();
        if ($tab === 'donations') {
            $notifications->whereIn('data->kind', ['payment_success', 'payment_expired']);
        } elseif ($tab === 'updates') {
            $notifications->whereIn('data->kind', ['distribution', 'impact']);
        }

        return view('public.inbox', [
            'notifications' => $notifications->paginate(20)->withQueryString(),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
            'initiatives' => $this->campaigns->urgent(2),
            'tab' => $tab ?: 'all',
        ]);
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
