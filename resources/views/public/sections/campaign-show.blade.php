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
    $recentDonations = $recentDonations ?? collect();
    $prayers = $recentDonations->filter(fn ($d) => filled($d->message))->values();
    $donatePresets = [10000, 25000, 50000, 100000, 250000, 500000];
    $mediaTotal = 1 + $campaign->media->count();
@endphp

<article class="phd2" data-campaign-detail>
    {{-- Top Toolbar --}}
    <header class="phd2__topbar">
        <a class="phd2__icon-btn" href="{{ route('public.program') }}" aria-label="Kembali ke daftar program">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Detail Kampanye</h1>
        <button class="phd2__icon-btn" type="button" data-bookmark aria-label="Simpan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">bookmark_border</span>
        </button>
    </header>

    {{-- 1. Hero Media Section --}}
    <div class="phd2__hero">
        @if ($campaign->cover_url)
            <img src="{{ $campaign->cover_url }}" alt="{{ $campaign->title }}">
        @else
            <span class="phd2__hero-empty material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
        @endif
        <div class="phd2__hero-scrim"></div>

        <div class="phd2__hero-top">
            <div class="phd2__hero-tags">
                @if ($daysLeft !== null && $daysLeft <= 14)
                    <span class="phd2__tag-urgent"><span class="material-symbols-outlined" aria-hidden="true">emergency</span> Mendesak</span>
                @endif
                <span class="phd2__tag-cat">{{ $campaign->category?->name ?? 'Program Sosial' }}</span>
            </div>
            <span class="phd2__photo-count">
                <span class="material-symbols-outlined" aria-hidden="true">photo_camera</span>
                <span>1/{{ $mediaTotal }}</span>
            </span>
        </div>

        <div class="phd2__hero-bottom">
            <span>
                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                Dokumentasi Resmi Terverifikasi
            </span>
            @if ($campaign->location_label)
                <small>{{ $campaign->location_label }}</small>
            @endif
        </div>
    </div>

    <div class="phd2__content">
        {{-- 2. Campaign Card Info & Funding Metrics --}}
        <section class="phd2__card">
            <h2 class="phd2__title">{{ $campaign->title }}</h2>

            <div class="phd2__meter-box">
                <div class="phd2__meter-nums">
                    <div>
                        <small>Terkumpul</small>
                        <strong>Rp {{ number_format($paid, 0, ',', '.') }}</strong>
                    </div>
                    <div style="text-align:right;">
                        <small>Target</small>
                        <b>Rp {{ number_format($target, 0, ',', '.') }}</b>
                    </div>
                </div>
                <div class="ph-meter" role="img" aria-label="Terkumpul {{ $progress }} persen dari target">
                    <span style="width:{{ $progress }}%"></span>
                </div>
                <div class="phd2__meter-stats">
                    <span><b>{{ $progress }}%</b> tercapai</span>
                    <span><span class="material-symbols-outlined" style="color:#bc0004;" aria-hidden="true">group</span> <b>{{ number_format((int) $campaign->paid_donation_count, 0, ',', '.') }}</b> Donatur</span>
                    <span><span class="material-symbols-outlined" style="color:#825100;" aria-hidden="true">schedule</span> <b>{{ $daysLeft === null ? 'Fleksibel' : $daysLeft.' Hari Tersisa' }}</b></span>
                </div>
            </div>

            {{-- Penggalang Dana Verified Box --}}
            <div class="phd2__org-row">
                <div class="phd2__org-id">
                    <div class="phd2__org-avatar">
                        @if ($organization?->logo_url)
                            <img src="{{ $organization->logo_url }}" alt="{{ $organization->name }}">
                        @else
                            <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                        @endif
                        <span class="phd2__org-check"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span></span>
                    </div>
                    <div class="phd2__org-meta">
                        <b>{{ $organization?->name ?? 'Lembaga Terverifikasi' }}</b>
                        <small>Mitra Terverifikasi Salamaid</small>
                    </div>
                </div>
                <a class="phd2__org-btn" href="{{ $organization?->slug ? route('public.organizations.show', $organization->slug) : route('public.organizations.index') }}">Profil</a>
            </div>
        </section>

        {{-- 3. Quick Donation Nominal Picker --}}
        <section class="phd2__card" id="quick-donation-section">
            <div class="phd2__sec-head">
                <h3><span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span> Pilih Nominal Kebaikan</h3>
                <p>Salurkan dukungan terbaik mulai dari Rp 10.000</p>
            </div>

            <div class="phd2__pkg-grid">
                @foreach ($donatePresets as $preset)
                    <button type="button" class="phd2__pkg {{ $preset === 50000 ? 'is-selected' : '' }}" onclick="phd2SelectAmount(this, {{ $preset }})">
                        Rp {{ number_format($preset, 0, ',', '.') }}
                    </button>
                @endforeach
            </div>

            <div class="phd2__custom-wrap">
                <div class="phd2__custom-label">
                    <span>Atau Masukkan Nominal Lainnya</span>
                    <small>Min. Rp 1.000</small>
                </div>
                <div class="phd2__custom-input">
                    <span>Rp</span>
                    <input type="number" inputmode="numeric" id="phd2-custom-amount" min="1000" placeholder="Contoh: 75000" oninput="phd2CustomAmount(this.value)">
                </div>
                <small class="phd2__custom-hint">Doa dan dukungan otomatis tercantum setelah donasi terverifikasi.</small>
            </div>
        </section>

        {{-- 4. Interactive 4-Tab Section --}}
        <section class="phd2__tabs-card" data-ph-tabs>
            <div class="phd2__tab-strip" role="tablist" aria-label="Detail kampanye">
                <button type="button" role="tab" id="tab-cerita" aria-controls="panel-cerita" aria-selected="true" data-ph-tab>Cerita</button>
                <button type="button" role="tab" id="tab-kabar" aria-controls="panel-kabar" aria-selected="false" data-ph-tab>Kabar ({{ $news->count() }})</button>
                <button type="button" role="tab" id="tab-donatur" aria-controls="panel-donatur" aria-selected="false" data-ph-tab>Donatur ({{ number_format((int) $campaign->paid_donation_count, 0, ',', '.') }})</button>
                <button type="button" role="tab" id="tab-alokasi" aria-controls="panel-alokasi" aria-selected="false" data-ph-tab>Alokasi</button>
            </div>

            {{-- Tab: Cerita --}}
            <div class="phd2__tab-pane" id="panel-cerita" role="tabpanel" aria-labelledby="tab-cerita" data-ph-panel>
                <div class="phd-prose">{{ \App\Support\CampaignDescriptionRenderer::toHtml($campaign->description) }}</div>
                @if ($storyUpdate?->media_url)
                    <figure class="phd-figure" style="margin-top:12px;">
                        <img src="{{ $storyUpdate->media_url }}" alt="{{ $storyUpdate->title ?: $campaign->title }}" loading="lazy">
                        @if ($storyUpdate->title)<figcaption>{{ $storyUpdate->title }}</figcaption>@endif
                    </figure>
                @endif
                @if ($campaign->media->isNotEmpty())
                    <div class="phd-gallery" style="margin-top:12px;">
                        @foreach ($campaign->media as $media)
                            @php($mediaUrl = str_contains($media->url, '/storage/') ? '/storage/'.\Illuminate\Support\Str::after($media->url, '/storage/') : $media->url)
                            <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ $mediaUrl }}" alt="{{ $media->caption ?: $campaign->title }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="phd2__assurance">
                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                    <div>
                        <b>Jaminan Penyaluran Amanah</b>
                        <p>Penyaluran dipantau tim Salamaid dan dokumentasi diunggah berkala di tab Kabar &amp; Alokasi.</p>
                    </div>
                </div>
            </div>

            {{-- Tab: Kabar --}}
            <div class="phd2__tab-pane" id="panel-kabar" role="tabpanel" aria-labelledby="tab-kabar" data-ph-panel hidden>
                @forelse ($news as $update)
                    <article class="phd-update">
                        <div class="phd-update__head">
                            <b>{{ $update->title }}</b>
                            <small>{{ $update->published_at?->format('d M Y') }}</small>
                        </div>
                        @if ($update->media_url)
                            <img class="phd-update__media" src="{{ $update->media_url }}" alt="{{ $update->title }}" loading="lazy">
                        @endif
                        <p>{!! nl2br(e($update->content)) !!}</p>
                    </article>
                @empty
                    <p class="ph-empty">Belum ada kabar terbaru yang dipublikasikan.</p>
                @endforelse
            </div>

            {{-- Tab: Donatur --}}
            <div class="phd2__tab-pane" id="panel-donatur" role="tabpanel" aria-labelledby="tab-donatur" data-ph-panel hidden>
                <div class="phd2__donor-head">
                    <b>Daftar Donatur Terkini</b>
                    <small>Total {{ number_format((int) $campaign->paid_donation_count, 0, ',', '.') }} Orang</small>
                </div>
                <div class="phd2__donor-list">
                    @forelse ($recentDonations as $d)
                        @php($dName = $d->anonymous ? 'Hamba Allah' : ($d->user?->name ?: 'Dermawan Salamaid'))
                        @php($initials = strtoupper(collect(explode(' ', $dName))->filter()->take(2)->map(fn ($w) => substr($w, 0, 1))->implode('') ?: 'HA'))
                        <div class="phd2__donor-row">
                            <div class="phd2__donor-id">
                                <span class="phd2__donor-avatar">{{ $initials }}</span>
                                <div>
                                    <b>{{ $dName }}</b>
                                    <small>{{ ($d->paid_at ?? $d->created_at)?->diffForHumans() }}</small>
                                </div>
                            </div>
                            <span class="phd2__donor-amount">Rp {{ number_format((int) $d->gross_amount, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="ph-empty">Jadilah donatur pertama yang mendukung program ini.</p>
                    @endforelse
                </div>
            </div>

            {{-- Tab: Alokasi --}}
            <div class="phd2__tab-pane" id="panel-alokasi" role="tabpanel" aria-labelledby="tab-alokasi" data-ph-panel hidden>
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
                    <div class="phd-plan" style="margin-top:12px;">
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
                                <div class="ph-meter ph-meter--thin">
                                    <span class="{{ $itemProgress >= 100 ? '' : 'is-running' }}" style="width:{{ $itemProgress }}%"></span>
                                </div>
                                <small class="phd-plan__percent">{{ $itemProgress }}% tersalurkan</small>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="ph-label" style="margin-top:12px;">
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
                            <span class="phd-disbursement__audit"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Tinjauan Salamaid</span>
                        </div>
                        <p>{!! nl2br(e($report->title)) !!}</p>
                        @if (filled($report->content))<p class="phd-disbursement__note">{!! nl2br(e($report->content)) !!}</p>@endif
                    </article>
                @empty
                    <p class="ph-empty">Laporan penyaluran dana akan tampil di sini setelah disetujui Salamaid.</p>
                @endforelse
            </div>
        </section>

        {{-- 5. Doa & Harapan Baik --}}
        <section class="phd2__card">
            <div class="phd2__prayers-head">
                <h3><span class="material-symbols-outlined" aria-hidden="true">favorite</span> Doa &amp; Harapan Baik</h3>
                <small>{{ $prayers->count() }} doa</small>
            </div>
            <div class="phd2__prayers-list">
                @forelse ($prayers->take(4) as $prayer)
                    @php($pName = $prayer->anonymous ? 'Hamba Allah' : ($prayer->user?->name ?: 'Dermawan Salamaid'))
                    @php($pInit = strtoupper(collect(explode(' ', $pName))->filter()->take(2)->map(fn ($w) => substr($w, 0, 1))->implode('') ?: 'HA'))
                    <article class="phd2__prayer">
                        <div class="phd2__prayer-top">
                            <div>
                                <span class="phd2__prayer-avatar">{{ $pInit }}</span>
                                <b>{{ $pName }}</b>
                            </div>
                            <small>{{ ($prayer->paid_at ?? $prayer->created_at)?->diffForHumans() }}</small>
                        </div>
                        <p>“{{ $prayer->message }}”</p>
                        <div class="phd2__prayer-foot">
                            <small>Donasi Rp {{ number_format((int) $prayer->gross_amount, 0, ',', '.') }}</small>
                            <button type="button" class="phd2__amen-btn" onclick="phd2ToggleAmen(this)">
                                <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                                <span>Aamiin</span>
                            </button>
                        </div>
                    </article>
                @empty
                    <p class="ph-empty">Tuliskan doa terbaik Anda saat berdonasi untuk program ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 6. Sticky Bottom Action Bar --}}
    <div class="phd-sticky">
        <button type="button" data-share aria-label="Bagikan kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">share</span>
        </button>
        <a id="phd2-donate-cta" href="{{ route('public.campaigns.donate', [$campaign->slug, 'amount' => 50000]) }}">
            <span class="material-symbols-outlined" aria-hidden="true">favorite</span>Donasi sekarang
        </a>
    </div>
</article>

<script>
(function () {
    var baseUrl = @json(route('public.campaigns.donate', $campaign->slug));
    window.phd2SelectAmount = function (btn, amount) {
        document.querySelectorAll('.phd2__pkg').forEach(function (el) { el.classList.remove('is-selected'); });
        btn.classList.add('is-selected');
        var custom = document.getElementById('phd2-custom-amount');
        if (custom) custom.value = '';
        phd2SyncCta(amount);
    };
    window.phd2CustomAmount = function (val) {
        document.querySelectorAll('.phd2__pkg').forEach(function (el) { el.classList.remove('is-selected'); });
        var amt = parseInt(val || '0', 10);
        if (amt >= 1000) phd2SyncCta(amt);
    };
    function phd2SyncCta(amount) {
        var cta = document.getElementById('phd2-donate-cta');
        if (!cta) return;
        cta.href = baseUrl + '?amount=' + amount;
        cta.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">favorite</span>Donasi Rp ' + Number(amount).toLocaleString('id-ID');
    }
    window.phd2ToggleAmen = function (btn) {
        btn.classList.toggle('is-active');
        btn.querySelector('span:last-child').textContent = btn.classList.contains('is-active') ? 'Diaminkan' : 'Aamiin';
    };
})();
</script>
