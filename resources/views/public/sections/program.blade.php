{{-- Katalog program mengikuti desain Stitch Des 2026. Seluruh daftar, filter, dan angka berasal dari database. --}}
@php($categoryIconMap = ['heart' => 'volunteer_activism', 'leaf' => 'eco', 'book-open' => 'menu_book'])
@php($selectedCategory = request('category'))
@php($activeCategory = $categories->firstWhere('slug', $selectedCategory))
@php($keyword = request('q'))
@php($headline = $activeCategory
    ? 'kampanye terverifikasi pada kategori '.$activeCategory->name.'.'
    : 'kampanye terverifikasi tersedia.')

<div class="ph-program">

    <header class="ph-page-head">
        <h1>Program kebaikan</h1>
        <p>{{ number_format($campaigns->total(), 0, ',', '.') }} {{ $headline }}</p>
    </header>

    <form class="ph-filter" method="GET" action="{{ route('public.program') }}" role="search">
        <span class="material-symbols-outlined ph-filter__icon" aria-hidden="true">search</span>
        <input type="search" name="q" value="{{ $keyword }}" data-auto-submit-search placeholder="Cari program kebaikan, wakaf, zakat..." aria-label="Cari kampanye atau lembaga">
        @if ($selectedCategory)
            <input type="hidden" name="category" value="{{ $selectedCategory }}">
        @endif
        <button class="ph-filter__submit" type="submit" aria-label="Cari">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
        </button>
    </form>

    @if ($keyword || $selectedCategory)
        <p class="ph-filter__active">
            <span>Filter aktif:</span>
            @if ($keyword)<b>“{{ $keyword }}”</b>@endif
            @if ($activeCategory)<b>{{ $activeCategory->name }}</b>@endif
            <a href="{{ route('public.program') }}">Hapus filter</a>
        </p>
    @endif

    <nav class="ph-chips" aria-label="Filter kategori">
        <a class="ph-chip {{ blank($selectedCategory) ? 'is-active' : '' }}" href="{{ route('public.program', request()->except(['category', 'page'])) }}">Semua</a>
        @foreach ($categories as $category)
            <a class="ph-chip {{ $selectedCategory === $category->slug ? 'is-active' : '' }}"
               href="{{ route('public.program', array_merge(request()->except(['category', 'page']), ['category' => $category->slug])) }}">
                <span class="material-symbols-outlined" aria-hidden="true">{{ $categoryIconMap[$category->icon] ?? ($category->icon ?: 'category') }}</span>
                {{ $category->name }}
            </a>
        @endforeach
    </nav>

    @if ($featured->isNotEmpty())
        <section class="ph-section" aria-label="Kampanye prioritas">
            <div class="ph-section__head">
                <h2>Kampanye prioritas</h2>
                <span class="ph-counter">{{ $featured->count() }} pilihan</span>
            </div>
            <div class="ph-rail">
                @foreach ($featured as $campaign)
                    @include('public.sections.campaign-rail-card', ['campaign' => $campaign])
                @endforeach
            </div>
        </section>
    @endif

    @if ($urgent->isNotEmpty())
        <section class="ph-section" aria-label="Kabar darurat">
            <div class="ph-section__head">
                <div>
                    <h2>Kabar darurat</h2>
                    <small>Kampanye dengan tenggat terdekat</small>
                </div>
                <span class="ph-counter">{{ $urgent->count() }} kampanye</span>
            </div>
            <div class="ph-feed">
                @foreach ($urgent as $campaign)
                    @include('public.sections.campaign-list-card', ['campaign' => $campaign])
                @endforeach
            </div>
        </section>
    @endif

    <section class="ph-section" aria-label="Semua program">
        <div class="ph-section__head">
            <div>
                <h2>Semua program</h2>
                <small>Kebaikan yang sedang ramai didukung</small>
            </div>
            <span class="ph-counter">{{ number_format($campaigns->total(), 0, ',', '.') }} kampanye</span>
        </div>
        <div class="public-program-feed ph-feed">
            @forelse ($campaigns as $campaign)
                @include('public.sections.campaign-list-card', ['campaign' => $campaign])
            @empty
                <p class="ph-empty">
                    Kampanye tidak ditemukan. Coba kata kunci atau kategori lain.
                </p>
            @endforelse
        </div>
        {{ $campaigns->links('public.pagination') }}
    </section>

</div>
