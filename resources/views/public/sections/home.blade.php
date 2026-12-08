{{-- Isi beranda mengikuti desain Stitch Des 2026. Seluruh angka dan teks kampanye berasal dari database. --}}
@php($categoryIconMap = ['heart' => 'volunteer_activism', 'leaf' => 'eco', 'book-open' => 'menu_book'])
@php($heroSlides = $featured->isNotEmpty() ? $featured->take(3) : $programs->take(3))

<div class="ph-home">

    @if ($heroSlides->isNotEmpty())
        <section class="ph-hero" aria-label="Sorotan kampanye" data-ph-carousel>
            <div class="ph-hero__track" data-ph-carousel-track>
                @foreach ($heroSlides as $slide)
                    <a class="ph-hero__slide" href="{{ route('public.campaigns.show', $slide->slug) }}">
                        @if ($slide->cover_url)
                            <img src="{{ $slide->cover_url }}" alt="{{ $slide->title }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                        @else
                            <span class="ph-hero__placeholder material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                        @endif
                        <span class="ph-hero__scrim" aria-hidden="true"></span>
                        <span class="ph-hero__tag">
                            <span class="material-symbols-outlined" aria-hidden="true">{{ $categoryIconMap[$slide->category?->icon] ?? ($slide->category?->icon ?: 'campaign') }}</span>
                            {{ $slide->category?->name ?? 'Kampanye pilihan' }}
                        </span>
                        <span class="ph-hero__caption">
                            <small>{{ $slide->organization?->name ?? ($brand['app_name'] ?? 'Salamaid') }}</small>
                            <strong>{{ $slide->title }}</strong>
                        </span>
                    </a>
                @endforeach
            </div>
            @if ($heroSlides->count() > 1)
                <div class="ph-hero__dots" role="tablist" aria-label="Pilih kampanye">
                    @foreach ($heroSlides as $slide)
                        <button type="button" role="tab" data-ph-carousel-dot="{{ $loop->index }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                aria-label="Kampanye {{ $loop->iteration }}: {{ $slide->title }}"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @php($wallet = $viewer['wallet'] ?? null)

    @if ($wallet)
        <section class="ph-wallet" aria-label="{{ $wallet['eyebrow'] }}">
            <div class="ph-wallet__head">
                <span class="ph-wallet__mark material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>
                <span class="ph-wallet__text">
                    <small>{{ $wallet['eyebrow'] }}</small>
                    <strong>Rp {{ number_format($wallet['amount'], 0, ',', '.') }}</strong>
                </span>
            </div>
            <p class="ph-wallet__caption">{{ $wallet['caption'] }}</p>
            <div class="ph-actions">
                @foreach ($wallet['actions'] as $action)
                    <a class="ph-action" href="{{ $action['url'] }}">
                        <span class="ph-action__icon {{ $action['tint'] ? 'ph-action__icon--'.$action['tint'] : '' }} material-symbols-outlined" aria-hidden="true">{{ $action['icon'] }}</span>
                        <small>{{ $action['label'] }}</small>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <section class="ph-actions" aria-label="Akses cepat">
            <a class="ph-action" href="{{ route('public.program') }}">
                <span class="ph-action__icon material-symbols-outlined" aria-hidden="true">grid_view</span>
                <small>Semua<br>Program</small>
            </a>
            <a class="ph-action" href="{{ route('public.organizations.index') }}">
                <span class="ph-action__icon ph-action__icon--teal material-symbols-outlined" aria-hidden="true">domain</span>
                <small>Lembaga<br>Terverifikasi</small>
            </a>
            <a class="ph-action" href="{{ route('public.partner.register') }}">
                <span class="ph-action__icon ph-action__icon--amber material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                <small>Galang<br>Dana</small>
            </a>
            <a class="ph-action" href="{{ route('public.help') }}">
                <span class="ph-action__icon ph-action__icon--green material-symbols-outlined" aria-hidden="true">support_agent</span>
                <small>Pusat<br>Bantuan</small>
            </a>
        </section>
    @endif

    <section class="ph-section" aria-label="Kampanye prioritas">
        <div class="ph-section__head">
            <h2>Kampanye prioritas</h2>
            <a href="{{ route('public.program') }}">Lihat semua <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </div>
        <div class="public-priority-row ph-rail">
            @forelse ($featured as $campaign)
                @include('public.sections.campaign-rail-card', ['campaign' => $campaign])
            @empty
                <p class="ph-empty">Belum ada kampanye prioritas yang tayang.</p>
            @endforelse
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="ph-section" aria-label="Kategori program">
            <div class="ph-section__head">
                <h2>Pilihan kebaikan</h2>
                <a href="{{ route('public.program') }}">Eksplor <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            </div>
            <div class="ph-chips">
                <a class="ph-chip is-active" href="{{ route('public.program') }}">Semua</a>
                @foreach ($categories as $category)
                    <a class="ph-chip" href="{{ route('public.program', ['category' => $category->slug]) }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $categoryIconMap[$category->icon] ?? ($category->icon ?: 'category') }}</span>
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="ph-section" aria-label="Program pilihan">
        <div class="ph-section__head">
            <div>
                <h2>Program pilihan</h2>
                <small>Kampanye terbaru dari lembaga terverifikasi</small>
            </div>
            <a href="{{ route('public.program') }}">Lihat semua <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </div>
        <div class="public-program-feed ph-feed">
            @forelse ($programs as $program)
                @include('public.sections.campaign-list-card', ['campaign' => $program])
            @empty
                <p class="ph-empty">Belum ada program yang tayang.</p>
            @endforelse
        </div>
    </section>

    <section class="ph-trust" aria-label="Jaminan transparansi">
        <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
        <div>
            <strong>{{ $brand['app_name'] ?? 'Salamaid' }} · lembaga terverifikasi</strong>
            <small>Kampanye, donasi, dan laporan transparansi ditampilkan setelah melalui proses review.</small>
        </div>
    </section>

</div>
