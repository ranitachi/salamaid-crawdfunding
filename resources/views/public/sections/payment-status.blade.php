{{-- Status pembayaran mengikuti desain Stitch Des 2026. Nilai berasal dari donasi dan payment di database. --}}
@php
    $payment = $donation->payment;
    $status = $payment?->status ?? 'failed';
    $views = [
        'pending' => ['check_circle' => false, 'icon' => 'hourglass_top', 'title' => 'Menunggu pembayaran', 'text' => 'Selesaikan pembayaran melalui halaman Mayar agar donasi tercatat.'],
        'paid' => ['check_circle' => true, 'icon' => 'check_circle', 'title' => 'Alhamdulillah, donasi berhasil', 'text' => 'Donasi Anda sudah tercatat dan akan disalurkan oleh lembaga pengelola.'],
        'expired' => ['check_circle' => false, 'icon' => 'timer_off', 'title' => 'Pembayaran kedaluwarsa', 'text' => 'Batas waktu pembayaran telah lewat. Anda dapat mengulang donasi kapan saja.'],
        'failed' => ['check_circle' => false, 'icon' => 'error', 'title' => 'Pembayaran gagal', 'text' => 'Pembayaran belum berhasil diproses oleh penyedia pembayaran.'],
    ];
    $view = $views[$status] ?? $views['failed'];
    $campaign = $donation->campaign;
    $statusLabels = ['paid' => 'Terverifikasi', 'pending' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal'];
@endphp

<section class="phs">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ $campaign ? route('public.campaigns.show', $campaign->slug) : route('public.home') }}" aria-label="Kembali">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Status pembayaran</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">receipt_long</span></span>
    </header>

    <section class="phs-hero phs-hero--{{ $status }}">
        <span class="phs-hero__icon material-symbols-outlined" aria-hidden="true">{{ $view['icon'] }}</span>
        <h2>{{ $view['title'] }}</h2>
        <p>{{ $view['text'] }}</p>
        <strong>Rp {{ number_format($donation->gross_amount, 0, ',', '.') }}</strong>
    </section>

    @if ($status === 'pending' && filled($payment?->va_number))
        <section class="ph-panel phs-va">
            <div class="ph-panel__head">
                <h3>Nomor virtual account</h3>
                <span class="ph-panel__pill">{{ strtoupper($payment->channel_code ?: 'VA') }}</span>
            </div>
            <p class="phs-va__number" data-copy-value="{{ $payment->va_number }}">{{ $payment->va_number }}</p>
            <button class="ph-button ph-button--ghost" type="button" data-copy="{{ $payment->va_number }}"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span>Salin nomor</button>
            @if ($payment->expired_at)
                <small class="phs-va__note">Selesaikan sebelum {{ $payment->expired_at->translatedFormat('d M Y, H:i') }}.</small>
            @endif
        </section>
    @endif

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif
    @if (session('status_error'))<p class="ph-note ph-note--error" role="alert">{{ session('status_error') }}</p>@endif

    <section class="ph-panel">
        <div class="ph-panel__head">
            <h3>E-kwitansi</h3>
            <span class="ph-panel__pill">{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
        </div>
        <dl class="ph-details">
            <div>
                <dt>No. referensi</dt>
                <dd>
                    @php($receiptNumber = $donation->receipt_number ?: ($payment?->order_id ?? $donation->id))
                    <button class="phs-copy" type="button" data-copy="{{ $receiptNumber }}" aria-label="Salin nomor referensi {{ $receiptNumber }}">
                        {{ $receiptNumber }}
                        <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
                    </button>
                </dd>
            </div>
            <div><dt>Waktu transaksi</dt><dd>{{ ($payment?->paid_at ?? $donation->created_at)?->translatedFormat('d M Y, H:i') }}</dd></div>
            <div><dt>Kampanye</dt><dd>{{ $campaign?->title ?? 'Salamaid' }}</dd></div>
            @if ($campaign?->organization)
                <div><dt>Lembaga pengelola</dt><dd>{{ $campaign->organization->name }}</dd></div>
            @endif
            @if ($payment?->channel_code)
                <div><dt>Metode</dt><dd>{{ strtoupper($payment->channel_code) }}</dd></div>
            @endif
            {{-- Penamaan dan arti angka dijaga sama dengan halaman bukti donasi. --}}
            @php($fee = (int) $donation->fee_platform + (int) $donation->fee_channel)
            @if ($fee > 0 && $campaign?->fee_mode === 'donor')
                <div><dt>Donasi</dt><dd>Rp {{ number_format((int) $donation->gross_amount - $fee, 0, ',', '.') }}</dd></div>
                <div><dt>Infaq ekosistem Salamaid</dt><dd>Rp {{ number_format($fee, 0, ',', '.') }}</dd></div>
            @elseif ($fee > 0)
                <div><dt>Biaya layanan</dt><dd>Ditanggung lembaga</dd></div>
                <div><dt>Diterima lembaga</dt><dd>Rp {{ number_format((int) $donation->net_amount, 0, ',', '.') }}</dd></div>
            @endif
        </dl>
        @if (filled($donation->message))
            <blockquote class="phs-prayer">
                <span class="material-symbols-outlined" aria-hidden="true">format_quote</span>
                <p>{{ $donation->message }}</p>
            </blockquote>
        @endif
    </section>

    <div class="phs-actions">
        @if ($status === 'pending' && $payment?->redirect_url)
            <a class="ph-button" href="{{ $payment->redirect_url }}">Lanjutkan pembayaran<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            <form method="POST" action="{{ URL::temporarySignedRoute('public.payments.status.refresh', now()->addDay(), ['donation' => $donation->id]) }}">
                @csrf
                <button class="ph-button ph-button--ghost" type="submit"><span class="material-symbols-outlined" aria-hidden="true">sync</span>Cek status lagi</button>
            </form>
        @elseif ($status === 'paid')
            <button class="ph-button" type="button" onclick="window.print()"><span class="material-symbols-outlined" aria-hidden="true">print</span>Cetak kwitansi</button>
            <a class="ph-button ph-button--ghost" href="{{ route('public.program') }}">Jelajahi program lain</a>
        @elseif ($campaign)
            <a class="ph-button" href="{{ route('public.campaigns.donate', $campaign->slug) }}"><span class="material-symbols-outlined" aria-hidden="true">refresh</span>Coba donasi lagi</a>
        @endif
    </div>

</section>
