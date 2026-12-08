{{-- Kartu kampanye daftar (acuan katalog program Stitch): thumbnail kiri berbadge, isi kanan. --}}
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
        <span class="ph-card__badge">{{ $campaign->category?->name ?? 'Program' }}</span>
    </a>
    <div class="ph-card__body">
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
        <div class="ph-card__foot">
            <span class="ph-card__figure">
                <b>Rp {{ number_format($collected, 0, ',', '.') }}</b>
                <small>Donasi terkumpul</small>
            </span>
            <span class="ph-card__figure ph-card__figure--end">
                <b class="{{ $daysLeft !== null && $daysLeft <= 3 ? 'is-urgent' : '' }}">{{ $daysLeft === null ? 'Terus berjalan' : $daysLeft.' hari' }}</b>
                <small>{{ $daysLeft !== null && $daysLeft <= 3 ? 'Mendesak' : 'Sisa waktu' }}</small>
            </span>
        </div>
    </div>
</article>
