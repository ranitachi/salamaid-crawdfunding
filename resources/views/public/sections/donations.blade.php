{{-- Donasi saya mengikuti desain Stitch Des 2026. Ringkasan dan daftar berasal dari database. --}}
@php
    $summary = $summary ?? [
        'total_paid' => (int) $donations->getCollection()->where('status', 'paid')->sum('gross_amount'),
        'program_count' => $donations->getCollection()->where('status', 'paid')->pluck('campaign_id')->unique()->count(),
        'completed_programs' => 0,
        'ongoing_programs' => $donations->getCollection()->where('status', 'paid')->pluck('campaign_id')->unique()->count(),
        'paid_count' => $donations->getCollection()->where('status', 'paid')->count(),
        'pending_count' => $donations->getCollection()->where('status', 'pending')->count(),
        'other_count' => $donations->getCollection()->whereNotIn('status', ['paid', 'pending'])->count(),
    ];
    $statusMeta = [
        'paid' => ['label' => 'Berhasil Disalurkan', 'icon' => 'check_circle', 'tone' => 'success', 'filter' => 'paid'],
        'pending' => ['label' => 'Menunggu Pembayaran', 'icon' => 'schedule', 'tone' => 'warning', 'filter' => 'pending'],
        'expired' => ['label' => 'Kedaluwarsa', 'icon' => 'timer_off', 'tone' => 'danger', 'filter' => 'other'],
        'failed' => ['label' => 'Gagal', 'icon' => 'error', 'tone' => 'danger', 'filter' => 'other'],
    ];
@endphp

<section class="phdon">
    <header class="phdon__head">
        <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
        <h1>Donasi Saya</h1>
    </header>

    {{-- Ringkasan Portofolio Kebaikan --}}
    <section class="phdon__hero" aria-label="Ringkasan donasi">
        <div class="phdon__hero-glow"></div>
        <span class="phdon__hero-eyebrow">Catatan Kebaikan Kamu</span>
        <span class="phdon__hero-label">Total Donasi Disalurkan</span>
        <strong class="phdon__hero-amount">Rp {{ number_format($summary['total_paid'], 0, ',', '.') }}</strong>
        <small class="phdon__hero-sub">Telah menjangkau {{ number_format($summary['program_count'], 0, ',', '.') }} Program Kebaikan</small>

        <div class="phdon__mosaic">
            <div>
                <span class="phdon__mosaic-icon"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span></span>
                <div>
                    <b>{{ $summary['completed_programs'] }} Program</b>
                    <small>Selesai Disalurkan</small>
                </div>
            </div>
            <div>
                <span class="phdon__mosaic-icon"><span class="material-symbols-outlined" aria-hidden="true">sync</span></span>
                <div>
                    <b>{{ $summary['ongoing_programs'] }} Program</b>
                    <small>Sedang Berjalan</small>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter Tabs --}}
    <div class="phdon__tabs" role="tablist" aria-label="Filter riwayat donasi">
        <button type="button" class="phdon__tab is-active" onclick="phDonFilter('all', this)">Semua</button>
        <button type="button" class="phdon__tab" onclick="phDonFilter('paid', this)">Berhasil ({{ $summary['paid_count'] }})</button>
        <button type="button" class="phdon__tab" onclick="phDonFilter('pending', this)">
            Menunggu Pembayaran
            @if ($summary['pending_count'] > 0)<span class="phdon__badge-count">{{ $summary['pending_count'] }}</span>@endif
        </button>
        @if ($summary['other_count'] > 0)
            <button type="button" class="phdon__tab" onclick="phDonFilter('other', this)">Lainnya ({{ $summary['other_count'] }})</button>
        @endif
    </div>

    {{-- Banner Notifikasi --}}
    <div class="phdon__nudge-banner">
        <span class="phdon__nudge-icon"><span class="material-symbols-outlined" aria-hidden="true">notifications_active</span></span>
        <div>
            <b>Ingin doa &amp; dampak donasi real-time?</b>
            <p>Pantau kabar penyaluran dan pembaruan status transaksi langsung di kotak masuk Anda.</p>
            <a href="{{ route('public.inbox') }}">Buka Inbox <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
        </div>
    </div>

    {{-- Riwayat Kebaikanmu --}}
    <div class="phdon__list-head">
        <h2>Riwayat Kebaikanmu</h2>
        <small>{{ number_format($donations->total(), 0, ',', '.') }} transaksi</small>
    </div>

    <div class="phdon__list" id="phdon-list">
        @forelse ($donations as $donation)
            @php($meta = $statusMeta[$donation->status] ?? ['label' => ucfirst($donation->status), 'icon' => 'info', 'tone' => 'warning', 'filter' => 'other'])
            @php($methodLabel = $donation->method === 'wallet' ? 'Saku Kebaikan' : strtoupper((string) ($donation->payment?->provider ?: 'Mayar')))
            <article class="phdon__card" data-filter="{{ $meta['filter'] }}">
                <div class="phdon__card-top">
                    <div class="phdon__card-id">
                        <div class="phdon__thumb">
                            @if ($donation->campaign?->cover_url)
                                <img src="{{ $donation->campaign->cover_url }}" alt="" loading="lazy">
                            @else
                                <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                            @endif
                        </div>
                        <div class="phdon__card-title">
                            <h3>{{ $donation->campaign?->title ?? 'Kampanye Salamaid' }}</h3>
                            <small>{{ $donation->created_at?->translatedFormat('d M Y, H:i') }} WIB</small>
                        </div>
                    </div>
                    <span class="phdon__pill phdon__pill--{{ $meta['tone'] }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $meta['icon'] }}</span>
                        <span>{{ $meta['label'] }}</span>
                    </span>
                </div>

                <div class="phdon__box">
                    <div>
                        <small>Nominal Donasi</small>
                        <b class="{{ $donation->status === 'pending' ? 'is-primary' : '' }}">Rp {{ number_format($donation->gross_amount, 0, ',', '.') }}</b>
                    </div>
                    <div style="text-align:right;">
                        <small>Metode</small>
                        <b>{{ $methodLabel }}</b>
                    </div>
                </div>

                <div class="phdon__card-foot">
                    <span class="phdon__ref">
                        <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                        <span>{{ $donation->receipt_number ?: ($donation->anonymous ? 'Hamba Allah' : 'Atas nama Anda') }}</span>
                    </span>
                    @if ($donation->status === 'pending')
                        <a class="phdon__btn-pay" href="{{ route('public.receipt', $donation) }}">
                            <span>Bayar Sekarang</span>
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                        </a>
                    @else
                        <a class="phdon__btn-receipt" href="{{ route('public.receipt', $donation) }}">
                            <span>Lihat Bukti &amp; Doa</span>
                            <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <p class="ph-empty">Belum ada donasi. Kebaikan yang Anda lakukan akan tercatat di halaman ini.</p>
        @endforelse
    </div>

    {{ $donations->links('public.pagination') }}

    {{-- Bottom Call to Action --}}
    <section class="phdon__bottom-cta">
        <span class="phdon__bottom-icon"><span class="material-symbols-outlined" aria-hidden="true">favorite</span></span>
        <h3>Buka Pintu Berkah Hari Ini</h3>
        <p>Setiap rupiah yang kamu titipkan menyalakan lentera harapan bagi sesama di penjuru nusantara.</p>
        <a class="phdon__explore-btn" href="{{ route('public.program') }}">
            <span class="material-symbols-outlined" aria-hidden="true">explore</span>
            <span>Jelajahi Program Lainnya</span>
        </a>
    </section>
</section>

<script>
function phDonFilter(filter, btn) {
    document.querySelectorAll('.phdon__tab').forEach(function (t) { t.classList.remove('is-active'); });
    btn.classList.add('is-active');
    document.querySelectorAll('#phdon-list .phdon__card').forEach(function (card) {
        card.style.display = (filter === 'all' || card.dataset.filter === filter) ? 'flex' : 'none';
    });
}
</script>
