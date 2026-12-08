{{-- Transparansi kampanye mengikuti desain Stitch Des 2026. Laporan berasal dari database. --}}
@php($organization = $campaign->organization)

<article class="phd">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.campaigns.show', $campaign->slug) }}" aria-label="Kembali ke kampanye"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Transparansi</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">fact_check</span></span>
    </header>

    <section class="ph-page-head">
        <h2>{{ $campaign->title }}</h2>
        <p>
            @if ($organization?->slug)
                <a class="public-organization-link" href="{{ route('public.organizations.show', $organization->slug) }}">{{ $organization->name }}</a>
            @else
                {{ $organization?->name }}
            @endif
            · Kabar dan laporan yang sudah dipublikasikan.
        </p>
    </section>

    <section class="ph-stats">
        <div><span class="material-symbols-outlined" aria-hidden="true">payments</span><span><b>Rp {{ number_format($reportedAmount, 0, ',', '.') }}</b><small>Total dilaporkan</small></span></div>
        <div><span class="material-symbols-outlined" aria-hidden="true">fact_check</span><span><b>{{ number_format($reports->count(), 0, ',', '.') }}</b><small>Laporan dana</small></span></div>
    </section>

    <section class="ph-panel" id="updates">
        <div class="ph-panel__head"><h3>Kabar terbaru</h3><span>{{ $updates->count() }} pembaruan</span></div>
        @forelse ($updates as $update)
            <article class="phd-update">
                <div class="phd-update__head">
                    <b>{{ $update->title }}</b>
                    <small>{{ $update->published_at?->translatedFormat('d M Y') }}</small>
                </div>
                <span class="ph-panel__pill">{{ $update->isFundReport() ? 'Laporan dana' : 'Kabar kampanye' }}</span>
                @if ($update->media_url)
                    <img class="phd-update__media" src="{{ $update->media_url }}" alt="{{ $update->title }}" loading="lazy" decoding="async">
                @endif
                <p>{!! nl2br(e($update->content)) !!}</p>
            </article>
        @empty
            <p class="ph-empty">Belum ada kabar yang dipublikasikan untuk kampanye ini.</p>
        @endforelse
    </section>

    <div class="ph-sticky">
        <a href="{{ route('public.campaigns.donate', $campaign->slug) }}"><span class="material-symbols-outlined" aria-hidden="true">favorite</span>Donasi sekarang</a>
    </div>

</article>
