{{-- Receipt donasi mengikuti desain Stitch Des 2026. Seluruh nilai berasal dari database. --}}
@php
    $paymentRequest = optional($donation->payment)->raw_request_json;
    $storedMobile = is_array($paymentRequest) ? ($paymentRequest['mobile'] ?? null) : null;
    $isPaid = $donation->status === 'paid';
    $campaign = $donation->campaign;
    $statusLabels = ['paid' => 'Terverifikasi', 'pending' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'];
@endphp

<section class="phs">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.donations') }}" aria-label="Kembali ke donasi saya">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Bukti donasi</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">receipt_long</span></span>
    </header>

    <section class="phs-hero phs-hero--{{ $isPaid ? 'paid' : $donation->status }}">
        <span class="phs-hero__icon material-symbols-outlined" aria-hidden="true">{{ $isPaid ? 'check_circle' : 'hourglass_top' }}</span>
        <h2>{{ $isPaid ? 'Terima kasih atas donasi Anda' : 'Donasi belum selesai' }}</h2>
        <p>{{ $isPaid ? 'Donasi Anda sudah tercatat dan menjadi amanah lembaga pengelola.' : 'Selesaikan pembayaran agar donasi Anda tercatat.' }}</p>
        <strong>Rp {{ number_format($donation->gross_amount, 0, ',', '.') }}</strong>
    </section>

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif
    @if (session('status_error'))<p class="ph-note ph-note--error" role="alert">{{ session('status_error') }}</p>@endif

    <section class="ph-panel">
        <div class="ph-panel__head">
            <h3>E-kwitansi resmi</h3>
            <span class="ph-panel__pill">{{ $statusLabels[$donation->status] ?? ucfirst($donation->status) }}</span>
        </div>
        <dl class="ph-details">
            <div><dt>Nomor transaksi</dt><dd>{{ $donation->payment?->order_id ?? $donation->ref_code ?? $donation->id }}</dd></div>
            <div><dt>Waktu</dt><dd>{{ ($donation->paid_at ?? $donation->created_at)?->translatedFormat('d M Y, H:i') }}</dd></div>
            <div><dt>Kampanye</dt><dd>{{ $campaign?->title ?? 'Salamaid' }}</dd></div>
            @if ($campaign?->organization)<div><dt>Lembaga pengelola</dt><dd>{{ $campaign->organization->name }}</dd></div>@endif
            <div><dt>Nama donatur</dt><dd>{{ $donation->anonymous ? 'Hamba Allah' : ($donation->user?->name ?? 'Donatur Salamaid') }}</dd></div>
        </dl>
        @if (filled($donation->message))
            <blockquote class="phs-prayer">
                <span class="material-symbols-outlined" aria-hidden="true">format_quote</span>
                <p>{{ $donation->message }}</p>
            </blockquote>
        @endif
    </section>

    @if (in_array($donation->status, ['pending', 'expired'], true) && (! $donation->payment || $donation->payment->provider === 'mayar') && $donation->payment?->status !== 'paid')
        <section class="ph-panel">
            <div class="ph-panel__head"><h3>Lanjutkan pembayaran</h3></div>
            @if ($donation->payment?->redirect_url)
                <a class="ph-button" href="{{ $donation->payment->redirect_url }}">Buka halaman pembayaran<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            @endif
            <form class="ph-form" method="POST" action="{{ route('public.receipt.regenerate-payment', $donation) }}">
                @csrf
                <label class="ph-field"><span>Nomor WhatsApp untuk pembayaran</span><input type="text" name="mobile" value="{{ old('mobile', $storedMobile) }}" placeholder="+62812..." required></label>
                <button class="ph-button ph-button--ghost" type="submit"><span class="material-symbols-outlined" aria-hidden="true">refresh</span>Buat ulang link pembayaran</button>
            </form>
        </section>
    @endif

    <div class="phs-actions">
        @if ($isPaid)
            <a class="ph-button" href="{{ route('public.receipt.download', $donation) }}"><span class="material-symbols-outlined" aria-hidden="true">download</span>Unduh receipt PDF</a>
        @endif
        @if ($campaign)
            <a class="ph-button ph-button--ghost" href="{{ route('public.campaigns.show', $campaign->slug) }}">Lihat kampanye</a>
        @endif
    </div>

</section>
