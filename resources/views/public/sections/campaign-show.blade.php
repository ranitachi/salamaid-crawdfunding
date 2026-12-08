{{-- Detail kampanye mengikuti desain Stitch Des 2026. Seluruh isi berasal dari database. --}}
@php
    $paid = (int) ($campaign->paid_amount ?? 0);
    $target = (int) $campaign->target_amount;
    $progress = $target > 0 ? min(100, (int) round($paid / $target * 100)) : 0;
    $daysLeft = $campaign->deadline_at ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)) : null;
    $reports = $campaign->updates->filter(fn ($update) => $update->isFundReport())->values();
    $news = $campaign->updates->reject(fn ($update) => $update->isFundReport())->values();
    $storyUpdate = $campaign->updates->first(fn ($update) => ! $update->isFundReport() && filled($update->media_url));
    $organization = $campaign->organization;
    $reportedTotal = (int) $reports->sum('amount_used');
    $donatePresets = [10000, 25000, 50000, 100000];
@endphp

<article class="phd" data-campaign-detail>

    <header class="phd-toolbar">
        <a class="phd-toolbar__icon" href="{{ route('public.program') }}" aria-label="Kembali ke daftar program">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Detail kampanye</h1>
        <button class="phd-toolbar__icon" type="button" data-share aria-label="Bagikan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">share</span>
        </button>
    </header>

    <section class="phd-hero">
        @if ($campaign->cover_url)
            <img src="{{ $campaign->cover_url }}" alt="{{ $campaign->title }}">
        @else
            <span class="phd-hero__empty material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
        @endif
        <span class="phd-hero__scrim" aria-hidden="true"></span>
        <span class="phd-hero__tag">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $campaign->category?->icon ?: 'volunteer_activism' }}</span>
            {{ $campaign->category?->name ?? 'Kampanye sosial' }}
        </span>
        <button class="phd-hero__bookmark" type="button" data-bookmark aria-label="Simpan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">bookmark_border</span>
        </button>
        <span class="phd-hero__foot">
            @if ($organization)
                <span class="phd-hero__verified"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Terverifikasi Amanah Salamaid</span>
            @endif
            @if ($campaign->location_label)
                <span class="phd-hero__place"><span class="material-symbols-outlined" aria-hidden="true">location_on</span>{{ $campaign->location_label }}</span>
            @endif
        </span>
    </section>

    <h2 class="phd-title">{{ $campaign->title }}</h2>

    <section class="phd-org" aria-label="Penggalang dana">
        <a class="phd-org__identity" href="{{ $organization?->slug ? route('public.organizations.show', $organization->slug) : route('public.organizations.index') }}">
            @if ($organization?->logo_url)
                <img src="{{ $organization->logo_url }}" alt="{{ $organization->name }}">
            @else
                <span class="phd-org__mark material-symbols-outlined" aria-hidden="true">domain</span>
            @endif
            <span class="phd-org__text">
                <strong>{{ $organization?->name ?? 'Lembaga terverifikasi' }}<span class="material-symbols-outlined" aria-hidden="true">verified</span></strong>
                <small>{{ $organization?->description ? str($organization->description)->squish()->limit(64) : 'Mitra kebaikan Salamaid' }}</small>
            </span>
        </a>
        <span class="phd-org__badge">Audit resmi</span>
    </section>

    <section class="phd-funding" aria-label="Perolehan donasi">
        <div class="phd-funding__head">
            <div>
                <small>Dana terkumpul</small>
                <strong>Rp {{ number_format($paid, 0, ',', '.') }}</strong>
            </div>
            <div class="phd-funding__target">
                <b>{{ $progress }}%</b>
                <small>dari Rp {{ number_format($target, 0, ',', '.') }}</small>
            </div>
        </div>
        <div class="ph-meter" role="img" aria-label="Terkumpul {{ $progress }} persen dari target">
            <span style="width:{{ $progress }}%"></span>
        </div>
        <div class="phd-stats">
            <div>
                <span class="material-symbols-outlined" aria-hidden="true">group</span>
                <span><b>{{ number_format((int) $campaign->paid_donation_count, 0, ',', '.') }}</b><small>Donatur tergabung</small></span>
            </div>
            <div>
                <span class="material-symbols-outlined" aria-hidden="true">timer</span>
                <span><b>{{ $daysLeft === null ? 'Tanpa batas' : $daysLeft.' hari' }}</b><small>Tersisa waktu</small></span>
            </div>
        </div>
        <p class="phd-guarantee">
            <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
            <span><b>Amanah 100%.</b> Dana dan laporan kampanye ditampilkan setelah melalui proses review Salamaid.</span>
        </p>
    </section>

    <section class="phd-presets" aria-label="Pilih nominal donasi">
        <h3>Pilih nominal kebaikan</h3>
        <div class="phd-presets__grid">
            @foreach ($donatePresets as $preset)
                <a href="{{ route('public.campaigns.donate', [$campaign->slug, 'amount' => $preset]) }}">Rp {{ number_format($preset, 0, ',', '.') }}</a>
            @endforeach
        </div>
        <a class="phd-presets__custom" href="{{ route('public.campaigns.donate', $campaign->slug) }}">
            <span class="material-symbols-outlined" aria-hidden="true">edit</span>Isi nominal sendiri
        </a>
    </section>

    <div class="phd-tabs" data-ph-tabs>
        <div class="phd-tabs__strip" role="tablist" aria-label="Bagian kampanye">
            <button type="button" role="tab" id="tab-cerita" aria-controls="panel-cerita" aria-selected="true" data-ph-tab>Cerita</button>
            <button type="button" role="tab" id="tab-kabar" aria-controls="panel-kabar" aria-selected="false" data-ph-tab>Kabar ({{ $news->count() }})</button>
            <button type="button" role="tab" id="tab-alokasi" aria-controls="panel-alokasi" aria-selected="false" data-ph-tab>Alokasi dana</button>
        </div>

        <section class="phd-panel" id="panel-cerita" role="tabpanel" aria-labelledby="tab-cerita" data-ph-panel>
            <div class="phd-card">
                <div class="phd-card__head">
                    <h3>{{ $campaign->meta_json['story_title'] ?? 'Cerita kampanye' }}</h3>
                    <span><span class="material-symbols-outlined" aria-hidden="true">schedule</span>{{ ($campaign->published_at ?? $campaign->created_at)?->format('d M Y') }}</span>
                </div>
                <div class="phd-prose">{!! nl2br(e($campaign->description)) !!}</div>
                @if ($storyUpdate?->media_url)
                    <figure class="phd-figure">
                        <img src="{{ $storyUpdate->media_url }}" alt="{{ $storyUpdate->title ?: $campaign->title }}" loading="lazy" decoding="async">
                        @if ($storyUpdate->title)<figcaption>{{ $storyUpdate->title }}</figcaption>@endif
                    </figure>
                @endif
            </div>

            @if ($campaign->media->isNotEmpty())
                <div class="phd-card">
                    <div class="phd-card__head">
                        <h3>Media kampanye</h3>
                        <span>{{ $campaign->media->count() }} gambar</span>
                    </div>
                    <div class="phd-gallery">
                        @foreach ($campaign->media as $media)
                            @php($mediaUrl = str_contains($media->url, '/storage/') ? '/storage/'.\Illuminate\Support\Str::after($media->url, '/storage/') : $media->url)
                            <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ $mediaUrl }}" alt="{{ $media->caption ?: $campaign->title }}" loading="lazy" decoding="async">
                                @if ($media->caption)<span>{{ $media->caption }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="phd-card">
                <div class="phd-card__head">
                    <h3>Legalitas &amp; pengawasan</h3>
                    <span class="phd-card__pill">Resmi</span>
                </div>
                <ul class="phd-legal">
                    <li>
                        <span class="material-symbols-outlined" aria-hidden="true">policy</span>
                        <span>
                            <b>Lembaga terverifikasi</b>
                            <small>
                                @if ($organization?->slug)
                                    <a class="public-organization-link" href="{{ route('public.organizations.show', $organization->slug) }}">{{ $organization->name }}</a> telah diverifikasi oleh Salamaid.
                                @else
                                    Kampanye ini dikelola lembaga yang telah diverifikasi Salamaid.
                                @endif
                            </small>
                        </span>
                    </li>
                    <li>
                        <span class="material-symbols-outlined" aria-hidden="true">fact_check</span>
                        <span>
                            <b>Transparansi berkala</b>
                            <small>Kabar dan laporan dana yang sudah dipublikasikan dapat dilihat di <a class="public-organization-link" href="{{ route('public.campaigns.transparency', $campaign->slug) }}">halaman transparansi</a>.</small>
                        </span>
                    </li>
                </ul>
            </div>
        </section>

        <section class="phd-panel" id="panel-kabar" role="tabpanel" aria-labelledby="tab-kabar" data-ph-panel hidden>
            <div class="phd-card">
                @forelse ($news as $update)
                    <article class="phd-update">
                        <div class="phd-update__head">
                            <b>{{ $update->title }}</b>
                            <small>{{ $update->published_at?->format('d M Y') }}</small>
                        </div>
                        @if ($update->media_url)
                            <img class="phd-update__media" src="{{ $update->media_url }}" alt="{{ $update->title }}" loading="lazy" decoding="async">
                        @endif
                        <p>{!! nl2br(e($update->content)) !!}</p>
                    </article>
                @empty
                    <p class="ph-empty">Belum ada kabar terbaru yang dipublikasikan.</p>
                @endforelse
            </div>
        </section>

        <section class="phd-panel" id="panel-alokasi" role="tabpanel" aria-labelledby="tab-alokasi" data-ph-panel hidden>
            <div class="phd-card">
                @if ($reports->isNotEmpty())
                    <div class="phd-card__head">
                        <h3>Rincian alokasi dana</h3>
                        <span>{{ $reports->count() }} laporan</span>
                    </div>
                    <ul class="phd-allocation">
                        @foreach ($reports as $report)
                            <li>
                                <span>
                                    <b>{{ $report->title }}</b>
                                    <small>{{ $report->published_at?->format('d M Y') }}</small>
                                </span>
                                <strong>Rp {{ number_format((int) $report->amount_used, 0, ',', '.') }}</strong>
                            </li>
                        @endforeach
                    </ul>
                    <p class="phd-allocation__total">
                        <span>Total dilaporkan</span>
                        <strong>Rp {{ number_format($reportedTotal, 0, ',', '.') }}</strong>
                    </p>
                @else
                    <p class="ph-empty">Laporan alokasi dana akan ditampilkan setelah dipublikasikan.</p>
                @endif
            </div>
        </section>
    </div>

    <div class="phd-sticky">
        <button type="button" data-share aria-label="Bagikan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">share</span>
        </button>
        <a href="{{ route('public.campaigns.donate', $campaign->slug) }}">
            <span class="material-symbols-outlined" aria-hidden="true">favorite</span>Donasi sekarang
        </a>
    </div>

</article>
