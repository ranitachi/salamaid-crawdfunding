{{-- Receipt donasi mengikuti desain Stitch Des 2026. Seluruh nilai berasal dari database. --}}
@php
    $paymentRequest = optional($donation->payment)->raw_request_json;
    $storedMobile = is_array($paymentRequest) ? ($paymentRequest['mobile'] ?? null) : null;
    $isPaid = $donation->status === 'paid';
    $campaign = $donation->campaign;
    $statusLabels = ['paid' => 'Terverifikasi', 'pending' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'];

    $charged = (int) $donation->gross_amount;
    $fee = (int) $donation->fee_platform + (int) $donation->fee_channel;
    // Mode biaya menentukan arti angkanya: pada mode donatur biaya menambah
    // tagihan, pada mode lembaga biaya dipotong dari dana yang diterima.
    $donorPaysFee = $campaign?->fee_mode === 'donor';
    $donationLine = $donorPaysFee ? $charged - $fee : $charged;

    $methodLabels = ['wallet' => 'Saku Kebaikan', 'mayar' => 'Mayar Checkout'];
    $method = $methodLabels[$donation->method] ?? strtoupper((string) $donation->method);
    if ($donation->method === 'mayar' && $donation->payment?->channel_code) {
        $method .= ' · '.strtoupper($donation->payment->channel_code);
    }

    $receiptNumber = $donation->receipt_number ?: ($donation->payment?->order_id ?? $donation->id);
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
        <h2>{{ $isPaid ? 'Alhamdulillah, donasi diterima' : 'Donasi belum selesai' }}</h2>
        <p>{{ $isPaid ? 'Terima kasih atas kebaikan Anda. Donasi ini sudah tercatat dan menjadi amanah lembaga pengelola.' : 'Selesaikan pembayaran agar donasi Anda tercatat.' }}</p>
        <span class="phs-hero__amount">
            <small>{{ $isPaid ? 'Total donasi' : 'Total tagihan' }}</small>
            <strong>Rp {{ number_format($charged, 0, ',', '.') }}</strong>
        </span>
    </section>

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif
    @if (session('status_error'))<p class="ph-note ph-note--error" role="alert">{{ session('status_error') }}</p>@endif

    @if ($campaign)
        <article class="phs-campaign">
            <a class="phs-campaign__media" href="{{ route('public.campaigns.show', $campaign->slug) }}" tabindex="-1" aria-hidden="true">
                @if ($campaign->cover_url)
                    <img src="{{ $campaign->cover_url }}" alt="" loading="lazy" decoding="async">
                @else
                    <span class="material-symbols-outlined">volunteer_activism</span>
                @endif
            </a>
            <div class="phs-campaign__body">
                @if ($campaign->category)
                    <span class="phs-campaign__tag">
                        <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                        {{ $campaign->category->name }}
                    </span>
                @endif
                <h3><a href="{{ route('public.campaigns.show', $campaign->slug) }}">{{ $campaign->title }}</a></h3>
                @if ($campaign->organization)
                    <p>Oleh
                        <a class="public-organization-link" href="{{ route('public.organizations.show', $campaign->organization->slug) }}">{{ $campaign->organization->name }}</a>
                    </p>
                @endif
            </div>
        </article>
    @endif

    <section class="ph-panel">
        <div class="ph-panel__head">
            <h3>Rincian transaksi</h3>
            <span class="ph-panel__pill">{{ $statusLabels[$donation->status] ?? ucfirst($donation->status) }}</span>
        </div>

        <dl class="ph-details">
            <div><dt>Donasi</dt><dd>Rp {{ number_format($donationLine, 0, ',', '.') }}</dd></div>

            @if ($donorPaysFee && $fee > 0)
                <div><dt>Infaq ekosistem Salamaid</dt><dd>Rp {{ number_format($fee, 0, ',', '.') }}</dd></div>
            @elseif ($fee > 0)
                <div><dt>Biaya layanan</dt><dd>Ditanggung lembaga</dd></div>
                <div><dt>Diterima lembaga</dt><dd>Rp {{ number_format((int) $donation->net_amount, 0, ',', '.') }}</dd></div>
            @endif

            <div><dt>Metode pembayaran</dt><dd>{{ $method }}</dd></div>
            <div><dt>Waktu transaksi</dt><dd>{{ ($donation->paid_at ?? $donation->created_at)?->translatedFormat('d M Y, H:i') }}</dd></div>
            <div><dt>Nama donatur</dt><dd>{{ $donation->anonymous ? 'Hamba Allah' : ($donation->user?->name ?? 'Donatur Salamaid') }}</dd></div>
            <div>
                <dt>No. referensi</dt>
                <dd>
                    <button class="phs-copy" type="button" data-copy="{{ $receiptNumber }}" aria-label="Salin nomor referensi {{ $receiptNumber }}">
                        {{ $receiptNumber }}
                        <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
                    </button>
                </dd>
            </div>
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

    @if ($isPaid)
        <section class="phs-assurance">
            <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
            <div>
                <strong>Amanah dan transparan</strong>
                <small>Kabar penyaluran dan laporan dana kampanye ini terbit di halaman transparansinya, dan bukti donasi Anda tersimpan di menu Donasi Saya.</small>
            </div>
        </section>
    @endif

    <div class="phs-actions">
        @if ($isPaid && $campaign)
            <button class="ph-button" type="button"
                    data-share-url="{{ route('public.campaigns.show', $campaign->slug) }}"
                    data-share-title="{{ $campaign->title }}"
                    data-share-text="Saya baru saja berdonasi untuk {{ $campaign->title }} lewat {{ $brand['app_name'] ?? 'Salamaid' }}. Mari ikut berbagi.">
                <span class="material-symbols-outlined" aria-hidden="true">share</span>Ajak teman berdonasi
            </button>
        @endif
        @if ($isPaid)
            <a class="ph-button ph-button--ghost" href="{{ route('public.receipt.download', $donation) }}"><span class="material-symbols-outlined" aria-hidden="true">download</span>Unduh kwitansi</a>
        @endif
        @if ($campaign)
            <a class="ph-button ph-button--ghost" href="{{ route('public.campaigns.show', $campaign->slug) }}">Lihat kampanye</a>
        @endif
    </div>

</section>
