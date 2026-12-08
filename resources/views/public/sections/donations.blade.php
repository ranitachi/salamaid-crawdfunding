{{-- Donasi saya mengikuti desain Stitch Des 2026. Ringkasan dan daftar berasal dari database. --}}
@php
    $statusMeta = [
        'paid' => ['label' => 'Tersalurkan', 'icon' => 'check_circle', 'tone' => 'success'],
        'pending' => ['label' => 'Menunggu pembayaran', 'icon' => 'hourglass_top', 'tone' => 'warning'],
        'expired' => ['label' => 'Kedaluwarsa', 'icon' => 'timer_off', 'tone' => 'danger'],
        'failed' => ['label' => 'Gagal', 'icon' => 'error', 'tone' => 'danger'],
    ];
@endphp

<section class="phm">

    <header class="ph-page-head">
        <h1>Donasi saya</h1>
        <p>Jejak kebaikan yang tercatat pada akun Anda.</p>
    </header>

    <section class="ph-stats phm-summary">
        <div>
            <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
            <span><b>{{ number_format($donations->total(), 0, ',', '.') }}</b><small>Donasi tercatat</small></span>
        </div>
        <div>
            <span class="material-symbols-outlined" aria-hidden="true">payments</span>
            <span><b>Rp {{ number_format((int) $donations->getCollection()->where('status', 'paid')->sum('gross_amount'), 0, ',', '.') }}</b><small>Tersalurkan di halaman ini</small></span>
        </div>
    </section>

    <div class="ph-feed">
        @forelse ($donations as $donation)
            @php($meta = $statusMeta[$donation->status] ?? ['label' => ucfirst($donation->status), 'icon' => 'info', 'tone' => 'info'])
            <article class="phm-row">
                <a class="phm-row__main" href="{{ route('public.receipt', $donation) }}">
                    <span class="phm-row__badge phm-row__badge--{{ $meta['tone'] }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $meta['icon'] }}</span>{{ $meta['label'] }}
                    </span>
                    <strong>{{ $donation->campaign?->title ?? 'Kampanye Salamaid' }}</strong>
                    <small>{{ $donation->created_at?->translatedFormat('d M Y, H:i') }} · {{ $donation->anonymous ? 'Hamba Allah' : 'Atas nama Anda' }}</small>
                </a>
                <div class="phm-row__side">
                    <b>Rp {{ number_format($donation->gross_amount, 0, ',', '.') }}</b>
                    @if ($donation->status === 'pending')
                        <a class="ph-button ph-button--small" href="{{ route('public.receipt', $donation) }}">Bayar sekarang</a>
                    @elseif ($donation->campaign)
                        <a class="ph-button ph-button--small ph-button--ghost" href="{{ route('public.campaigns.donate', $donation->campaign->slug) }}">Donasi lagi</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="ph-empty">Belum ada donasi. Kebaikan yang Anda lakukan akan tercatat di halaman ini.</p>
        @endforelse
    </div>

    {{ $donations->links('public.pagination') }}

</section>
