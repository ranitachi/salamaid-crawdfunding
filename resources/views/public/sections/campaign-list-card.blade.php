{{-- Kartu kampanye daftar vertikal: thumbnail kiri, isi kanan (acuan katalog program Stitch). --}}
@php($collected = (int) ($campaign->paid_amount ?? 0))
@php($target = (int) $campaign->target_amount)
@php($percent = $target > 0 ? min(100, (int) round($collected / $target * 100)) : 0)
@php($daysLeft = $campaign->deadline_at ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)) : null)

<article class="ph-card ph-card--list">
    <a class="ph-card__media" href="{{ route('public.campaigns.show', $campaign->slug) }}" tabindex="-1" aria-hidden="true">
        @if ($campaign->cover_url)
            <img src="{{ $campaign->cover_url }}" alt="" loading="lazy" decoding="async">
        @else
            <span class="material-symbols-outlined">volunteer_activism</span>
        @endif
    </a>
    <div class="ph-card__body">
        <p class="ph-card__kicker">
            <span class="ph-card__chip">{{ $campaign->category?->name ?? 'Program' }}</span>
            @if ($campaign->location_label)
                <span class="ph-card__place"><span class="material-symbols-outlined" aria-hidden="true">location_on</span>{{ $campaign->location_label }}</span>
            @endif
        </p>
        <h3 class="ph-card__title">
            <a href="{{ route('public.campaigns.show', $campaign->slug) }}">{{ $campaign->title }}</a>
        </h3>
        <p class="ph-card__org">
            @if ($campaign->organization?->slug)
                <a class="public-organization-link" href="{{ route('public.organizations.show', $campaign->organization->slug) }}">{{ $campaign->organization->name }}</a>
            @else
                <span>{{ $campaign->organization?->name ?? 'Lembaga terverifikasi' }}</span>
            @endif
            <span class="ph-card__verified material-symbols-outlined" title="Terverifikasi">check_circle</span>
        </p>
        <div class="ph-meter" role="img" aria-label="Terkumpul {{ $percent }} persen dari target">
            <span style="width:{{ $percent }}%"></span>
        </div>
        <div class="ph-card__amount">
            <strong>Rp {{ number_format($collected, 0, ',', '.') }}</strong>
            <small>dari Rp {{ number_format($target, 0, ',', '.') }}</small>
        </div>
        <div class="ph-card__foot">
            <div class="ph-card__meta">
                <span><span class="material-symbols-outlined" aria-hidden="true">group</span>{{ number_format((int) ($campaign->paid_donation_count ?? 0), 0, ',', '.') }} donatur</span>
                <span><span class="material-symbols-outlined" aria-hidden="true">schedule</span>{{ $daysLeft === null ? 'Tanpa batas' : $daysLeft.' hari lagi' }}</span>
            </div>
            <a class="ph-button" href="{{ route('public.campaigns.donate', $campaign->slug) }}">Donasi</a>
        </div>
    </div>
</article>
