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
        <span class="phd-hero__tag">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $campaign->category?->icon ?: 'volunteer_activism' }}</span>
            {{ $campaign->category?->name ?? 'Kampanye sosial' }}
        </span>
        @if ($organization)
            <span class="phd-hero__verified"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Terverifikasi Amanah</span>
        @endif
        <button class="phd-hero__bookmark" type="button" data-bookmark aria-label="Simpan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">bookmark_border</span>
        </button>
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
                <small>{{ $organization?->description ? str($organization->description)->squish() : 'Mitra kebaikan Salamaid' }}</small>
            </span>
        </a>
        <span class="phd-org__badge">Audit resmi</span>
    </section>

    <section class="phd-funding" aria-label="Perolehan donasi">
        <div class="phd-funding__head">
            <div>
                <small>Terkumpul</small>
                <strong>Rp {{ number_format($paid, 0, ',', '.') }}</strong>
            </div>
            <div class="phd-funding__target">
                <small>Target</small>
                <b>Rp {{ number_format($target, 0, ',', '.') }}</b>
            </div>
        </div>
        <div class="ph-meter" role="img" aria-label="Terkumpul {{ $progress }} persen dari target">
            <span style="width:{{ $progress }}%"></span>
        </div>
        <div class="phd-metrics">
            <span><strong>{{ $progress }}%</strong> terpenuhi</span>
            <span><strong>{{ number_format((int) $campaign->paid_donation_count, 0, ',', '.') }}</strong> donatur</span>
            <span class="{{ $daysLeft !== null && $daysLeft <= 7 ? 'is-urgent' : '' }}">
                <span class="material-symbols-outlined" aria-hidden="true">schedule</span>
                {{ $daysLeft === null ? 'Tanpa batas' : $daysLeft.' hari lagi' }}
            </span>
        </div>
    </section>

    <p class="phd-assurance">
        <span class="phd-assurance__icon material-symbols-outlined" aria-hidden="true">security</span>
        <span>
            <b>Jaminan Amanah 100% Salamaid</b>
            Dana dan laporan kampanye ditampilkan setelah melalui proses review Salamaid.
        </span>
    </p>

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

            <div class="phd-accountability">
                <span class="phd-accountability__icon material-symbols-outlined" aria-hidden="true">verified</span>
                <div>
                    <b>Transparansi terverifikasi<span class="material-symbols-outlined" aria-hidden="true">check_circle</span></b>
                    <small>Laporan dana ditampilkan setelah melewati review Salamaid, lengkap dengan bukti yang diunggah lembaga.</small>
                </div>
            </div>

            <div class="ph-label"><h2>Ringkasan finansial</h2></div>
            <div class="phd-bento">
                <div>
                    <small>Total donasi masuk</small>
                    <b>Rp {{ number_format($allocation['collected'], 0, ',', '.') }}</b>
                    <em>{{ $allocation['progress'] }}% dari target</em>
                </div>
                <div>
                    <small>Sudah disalurkan</small>
                    <b class="is-primary">Rp {{ number_format($allocation['disbursed'], 0, ',', '.') }}</b>
                    <em>{{ $allocation['realized'] }}% terealisasi</em>
                </div>
                <div>
                    <small>Belum disalurkan<span class="material-symbols-outlined" aria-hidden="true">lock</span></small>
                    <b>Rp {{ number_format($allocation['remaining'], 0, ',', '.') }}</b>
                    <em>Menunggu penyaluran berikutnya</em>
                </div>
                <div class="is-muted">
                    <small>Biaya layanan</small>
                    <b class="is-secondary">Rp {{ number_format($allocation['platform_fee'], 0, ',', '.') }}</b>
                    <em>
                        @if ($allocation['platform_fee'] === 0)
                            100% utuh ke penerima manfaat
                        @elseif ($campaign->fee_mode === 'donor')
                            Ditambahkan di luar donasi, bukan dipotong
                        @else
                            Ditanggung lembaga saat pencairan
                        @endif
                    </em>
                </div>
            </div>

            @if ($campaign->budgetItems->isNotEmpty())
                <div class="phd-plan">
                    <div class="phd-plan__head">
                        <div>
                            <h3>Rencana vs realisasi</h3>
                            <small>Penyaluran mengikuti pos kebutuhan yang direncanakan lembaga</small>
                        </div>
                        <span class="material-symbols-outlined" aria-hidden="true">donut_small</span>
                    </div>

                    @foreach ($campaign->budgetItems as $item)
                        @php($itemRealised = $item->realisedFrom($reports))
                        @php($itemProgress = $item->progressFrom($reports))
                        <div class="phd-plan__item">
                            <div class="phd-plan__row">
                                <span>
                                    <b>{{ $item->title }}</b>
                                    <small>Rencana: Rp {{ number_format($item->planned_amount, 0, ',', '.') }}</small>
                                </span>
                                <span class="phd-plan__amount">
                                    <b>Rp {{ number_format($itemRealised, 0, ',', '.') }}</b>
                                    <small class="{{ $itemProgress >= 100 ? 'is-done' : ($itemRealised > 0 ? 'is-running' : 'is-idle') }}">
                                        {{ $itemProgress >= 100 ? 'Terealisasi penuh' : ($itemRealised > 0 ? 'Sedang berjalan' : 'Belum disalurkan') }}
                                    </small>
                                </span>
                            </div>
                            <div class="ph-meter ph-meter--thin" role="img" aria-label="Pos {{ $item->title }} terealisasi {{ $itemProgress }} persen">
                                <span class="{{ $itemProgress >= 100 ? '' : 'is-running' }}" style="width:{{ $itemProgress }}%"></span>
                            </div>
                            <small class="phd-plan__percent">{{ $itemProgress }}% tersalurkan</small>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="ph-label">
                <h2>Riwayat penyaluran dana</h2>
                @if ($reports->isNotEmpty())<span>{{ $reports->count() }} laporan</span>@endif
            </div>

            @forelse ($reports as $report)
                <article class="phd-disbursement">
                    <div class="phd-disbursement__head">
                        <div>
                            <b>Rp {{ number_format((int) $report->amount_used, 0, ',', '.') }}</b>
                            <span class="phd-disbursement__tag">Penyaluran #{{ $reports->count() - $loop->index }}</span>
                            <small>{{ $report->published_at?->translatedFormat('d F Y · H:i') }} WIB</small>
                        </div>
                        <span class="phd-disbursement__audit">
                            <span class="material-symbols-outlined" aria-hidden="true">verified</span>Tinjauan Salamaid
                        </span>
                    </div>

                    <p>{!! nl2br(e($report->title)) !!}</p>
                    @if (filled($report->content))<p class="phd-disbursement__note">{!! nl2br(e($report->content)) !!}</p>@endif

                    @foreach ($report->attachments as $attachment)
                        <a class="phd-disbursement__evidence" href="{{ route('public.campaigns.transparency', $campaign->slug) }}">
                            <span><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>{{ $attachment->original_name }}</span>
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        </a>
                    @endforeach

                    @if ($report->attachments->isEmpty() && filled($report->media_url))
                        <a class="phd-disbursement__evidence" href="{{ $report->media_url }}" target="_blank" rel="noopener noreferrer">
                            <span><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Bukti penyaluran</span>
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        </a>
                    @endif
                </article>
            @empty
                <p class="ph-empty">Laporan penyaluran dana akan tampil di sini setelah lembaga mengirimnya dan Salamaid menyetujuinya.</p>
            @endforelse

            <div class="phd-thanks">
                <span class="phd-thanks__icon material-symbols-outlined" aria-hidden="true">favorite</span>
                <b>Terima kasih, para penderma baik</b>
                <p>Setiap donasi dan doa Anda menjadi harapan baru. Mari kawal kampanye ini hingga tuntas.</p>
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
