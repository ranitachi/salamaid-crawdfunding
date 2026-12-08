{{-- Daftar lembaga mengikuti desain Stitch Des 2026. Daftar dan pencarian berasal dari database. --}}
<div class="pho">

    <header class="ph-page-head">
        <h1>Lembaga terverifikasi</h1>
        <p>{{ number_format($organizations->total(), 0, ',', '.') }} lembaga siap menyalurkan kebaikan Anda.</p>
    </header>

    <form class="ph-filter" method="GET" action="{{ route('public.organizations.index') }}" role="search" data-auto-submit-search-form>
        <span class="material-symbols-outlined ph-filter__icon" aria-hidden="true">search</span>
        <input name="q" value="{{ request('q') }}" type="search" placeholder="Cari nama lembaga..." autocomplete="off" aria-label="Cari lembaga" data-auto-submit-search>
        <button class="ph-filter__submit" type="submit" aria-label="Cari">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </button>
    </form>

    @if (filled(request('q')))
        <p class="ph-filter__active">
            <span>Filter aktif:</span><b>“{{ request('q') }}”</b>
            <a href="{{ route('public.organizations.index') }}">Hapus filter</a>
        </p>
    @endif

    <div class="pho-grid">
        @forelse ($organizations as $organization)
            <a class="pho-card" href="{{ route('public.organizations.show', $organization->slug) }}">
                <div class="pho-card__identity">
                    @if ($organization->logo_url)
                        <img src="{{ $organization->logo_url }}" alt="Logo {{ $organization->name }}" loading="lazy" decoding="async">
                    @else
                        <span class="pho-card__mark material-symbols-outlined" aria-hidden="true">domain</span>
                    @endif
                    <span>
                        <strong>{{ $organization->name }}</strong>
                        <small><span class="material-symbols-outlined" aria-hidden="true">verified</span>Terverifikasi Salamaid</small>
                    </span>
                </div>
                <p>{{ $organization->description ? str($organization->description)->squish()->limit(110) : 'Lembaga yang menghadirkan program kebaikan dan dampak nyata.' }}</p>
                <footer>
                    <span>{{ number_format((int) $organization->published_campaign_count, 0, ',', '.') }} program publik</span>
                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                </footer>
            </a>
        @empty
            <p class="ph-empty">Lembaga tidak ditemukan. Coba kata kunci lain.</p>
        @endforelse
    </div>

    @if ($organizations->hasPages())
        {{ $organizations->links('public.pagination') }}
    @endif

</div>
