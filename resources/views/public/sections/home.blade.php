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
                            Prioritas kebaikan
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
                    <small>
                        {{ $wallet['eyebrow'] }}
                        @if (! empty($wallet['infoAction']))
                            <a class="ph-wallet__info" href="{{ $wallet['infoAction']['url'] }}" aria-label="{{ $wallet['infoAction']['label'] }}">
                                <span class="material-symbols-outlined" aria-hidden="true">{{ $wallet['infoAction']['icon'] }}</span>
                            </a>
                        @endif
                    </small>
                    <strong>Rp {{ number_format($wallet['amount'], 0, ',', '.') }}</strong>
                </span>
                @if (! empty($wallet['primaryAction']))
                    <a class="ph-wallet__add" href="{{ $wallet['primaryAction']['url'] }}" aria-label="{{ $wallet['primaryAction']['label'] }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $wallet['primaryAction']['icon'] }}</span>
                    </a>
                @endif
                @if (! empty($wallet['historyAction']))
                    <a class="ph-wallet__history" href="{{ $wallet['historyAction']['url'] }}" aria-label="{{ $wallet['historyAction']['label'] }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $wallet['historyAction']['icon'] }}</span>
                    </a>
                @endif
            </div>
            <p class="ph-wallet__caption">{{ $wallet['caption'] }}</p>
            @if (! empty($wallet['actions']))
                <div class="ph-actions">
                    @foreach ($wallet['actions'] as $action)
                        <a class="ph-action" href="{{ $action['url'] }}">
                            <span class="ph-action__icon {{ $action['tint'] ? 'ph-action__icon--'.$action['tint'] : '' }} material-symbols-outlined" aria-hidden="true">{{ $action['icon'] }}</span>
                            <small>{{ $action['label'] }}</small>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="ph-actions" aria-label="Fitur unggulan">
                    @foreach (config('home_features') as $feature)
                        <a class="ph-action" href="{{ route('public.feature', $feature['slug']) }}">
                            <span class="ph-action__icon ph-action__icon--{{ $feature['tint'] }} material-symbols-outlined" aria-hidden="true">{{ $feature['icon'] }}</span>
                            <small>{{ $feature['label'] }}</small>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <section class="ph-actions" aria-label="Fitur unggulan">
            @foreach (config('home_features') as $feature)
                <a class="ph-action" href="{{ route('public.feature', $feature['slug']) }}">
                    <span class="ph-action__icon ph-action__icon--{{ $feature['tint'] }} material-symbols-outlined" aria-hidden="true">{{ $feature['icon'] }}</span>
                    <small>{{ $feature['label'] }}</small>
                </a>
            @endforeach
        </section>
    @endif

    @php($banners = $viewer['banners'] ?? collect())

    @if ($banners->isNotEmpty())
        <section class="ph-promo" aria-label="Ajakan kebaikan" data-ph-carousel>
            <div class="ph-promo__track" data-ph-carousel-track>
                @foreach ($banners as $banner)
                    @php($isImageOnlyBanner = filled($banner->image_url) && blank($banner->eyebrow) && blank($banner->body))
                    @if ($isImageOnlyBanner)
                        <article class="ph-promo__slide ph-promo__slide--image">
                            @if ($banner->cta_url && blank($banner->cta_label))
                                <a class="ph-promo__img-link" href="{{ $banner->cta_url }}">
                                    <img class="ph-promo__img" src="{{ $banner->image_url }}" alt="{{ $banner->title ?: 'Banner promo' }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                                </a>
                            @else
                                <img class="ph-promo__img" src="{{ $banner->image_url }}" alt="{{ $banner->title ?: 'Banner promo' }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                            @endif
                            @if ($banner->cta_label && $banner->cta_url)
                                <a class="ph-promo__cta ph-promo__cta--float" href="{{ $banner->cta_url }}">{{ $banner->cta_label }}</a>
                            @endif
                        </article>
                    @else
                        <article class="ph-promo__slide {{ $banner->image_url ? 'ph-promo__slide--bg' : '' }}" @if ($banner->image_url) style="background-image:linear-gradient(100deg, rgb(0 0 0 / 64%) 28%, rgb(0 0 0 / 22%) 100%), url('{{ $banner->image_url }}');" @endif>
                            <div class="ph-promo__copy {{ ($banner->cta_label && $banner->cta_url) ? 'ph-promo__copy--with-cta' : '' }}">
                                @if ($banner->eyebrow)<span class="ph-promo__eyebrow">{{ $banner->eyebrow }}</span>@endif
                                @if ($banner->title)<h2>{{ $banner->title }}</h2>@endif
                                @if ($banner->body)<p>{{ $banner->body }}</p>@endif
                            </div>
                            @if ($banner->cta_label && $banner->cta_url)
                                <a class="ph-promo__cta" href="{{ $banner->cta_url }}">{{ $banner->cta_label }}</a>
                            @endif
                            @if (! $banner->image_url)
                                <span class="material-symbols-outlined ph-promo__watermark" aria-hidden="true">volunteer_activism</span>
                            @endif
                        </article>
                    @endif
                @endforeach
            </div>
            <div class="ph-promo__dots" role="tablist" aria-label="Pilih ajakan">
                @foreach ($banners as $banner)
                    <button type="button" role="tab" data-ph-carousel-dot="{{ $loop->index }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            aria-label="Ajakan {{ $loop->iteration }}{{ $banner->title ? ': '.$banner->title : '' }}"></button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="ph-section" aria-label="Galang dana mendesak">
        <div class="ph-section__head">
            <h2>Galang dana mendesak</h2>
            <a href="{{ route('public.program') }}">Lihat semua <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </div>
        <div class="ph-rail">
            @forelse ($urgent as $campaign)
                @include('public.sections.campaign-rail-card', ['campaign' => $campaign, 'badge' => 'Mendesak'])
            @empty
                <p class="ph-empty">Belum ada kampanye dengan tenggat terdekat.</p>
            @endforelse
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="ph-section" aria-label="Kategori program">
            <div class="ph-section__head">
                <h2>Kebaikan pilihan</h2>
                <a href="{{ route('public.program') }}">Lihat semua <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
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
                <h2>Bareng kamu</h2>
                <small>Penyaluran terverifikasi untuk keberkahan yang berkelanjutan</small>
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
