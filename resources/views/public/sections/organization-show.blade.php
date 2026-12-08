{{-- Profil lembaga mengikuti desain Stitch Des 2026. Profil, statistik, dan program berasal dari database. --}}
@php
    $links = collect([
        ['icon' => 'location_on', 'label' => 'Alamat', 'value' => $organization->address, 'url' => null],
        ['icon' => 'mail', 'label' => 'Email', 'value' => $organization->contact_email, 'url' => $organization->contact_email ? 'mailto:'.$organization->contact_email : null],
        ['icon' => 'phone', 'label' => 'Telepon', 'value' => $organization->contact_phone, 'url' => null],
        ['icon' => 'language', 'label' => 'Website', 'value' => $organization->website_url, 'url' => $organization->website_url],
        ['icon' => 'photo_camera', 'label' => 'Instagram', 'value' => $organization->instagram_url, 'url' => $organization->instagram_url],
        ['icon' => 'public', 'label' => 'Facebook', 'value' => $organization->facebook_url, 'url' => $organization->facebook_url],
        ['icon' => 'chat', 'label' => 'WhatsApp', 'value' => $organization->whatsapp_url, 'url' => $organization->whatsapp_url],
    ])->filter(fn ($row) => filled($row['value']));
@endphp

<section class="phg">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.organizations.index') }}" aria-label="Kembali ke daftar lembaga">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Profil lembaga</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">verified</span></span>
    </header>

    <section class="phg-hero {{ $organization->banner_url ? '' : 'phg-hero--plain' }}" @if ($organization->banner_url) style="background-image:linear-gradient(to top, rgb(0 0 0 / 72%), rgb(0 0 0 / 25%)), url('{{ $organization->banner_url }}');" @endif>
        @if ($organization->logo_url)
            <img src="{{ $organization->logo_url }}" alt="Logo {{ $organization->name }}">
        @else
            <span class="phg-hero__mark material-symbols-outlined" aria-hidden="true">domain</span>
        @endif
        <div>
            <span class="phg-hero__badge"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Lembaga terverifikasi</span>
            <h2>{{ $organization->name }}</h2>
            <p>{{ $organization->tagline ?: ($organization->description ? str($organization->description)->squish()->limit(96) : 'Lembaga yang menghadirkan program kebaikan dan dampak nyata.') }}</p>
        </div>
    </section>

    <section class="ph-stats phg-stats">
        <div><span class="material-symbols-outlined" aria-hidden="true">campaign</span><span><b>{{ number_format($campaigns->count(), 0, ',', '.') }}</b><small>Program aktif</small></span></div>
        <div><span class="material-symbols-outlined" aria-hidden="true">payments</span><span><b>Rp {{ number_format($impact['amount'], 0, ',', '.') }}</b><small>Dana tersalurkan</small></span></div>
        <div><span class="material-symbols-outlined" aria-hidden="true">group</span><span><b>{{ number_format($impact['count'], 0, ',', '.') }}</b><small>Donasi tercatat</small></span></div>
    </section>

    <div class="phd-tabs" data-ph-tabs>
        <div class="phd-tabs__strip" role="tablist" aria-label="Bagian profil lembaga">
            <button type="button" role="tab" id="tab-program" aria-controls="panel-program" aria-selected="true" data-ph-tab>Program kebaikan</button>
            <button type="button" role="tab" id="tab-tentang" aria-controls="panel-tentang" aria-selected="false" data-ph-tab>Tentang lembaga</button>
        </div>

        <section class="phd-panel" id="panel-program" role="tabpanel" aria-labelledby="tab-program" data-ph-panel>
            <div class="ph-feed">
                @forelse ($campaigns as $campaign)
                    @include('public.sections.campaign-list-card', ['campaign' => $campaign])
                @empty
                    <p class="ph-empty">Lembaga ini belum memiliki program yang dipublikasikan.</p>
                @endforelse
            </div>
        </section>

        <section class="phd-panel" id="panel-tentang" role="tabpanel" aria-labelledby="tab-tentang" data-ph-panel hidden>
            <div class="ph-panel">
                <div class="ph-panel__head"><h3>Tentang lembaga</h3></div>
                @if ($organization->description)
                    <div class="ph-prose">{!! nl2br(e($organization->description)) !!}</div>
                @else
                    <p class="ph-empty">Deskripsi lembaga belum tersedia.</p>
                @endif
            </div>

            @if ($links->isNotEmpty())
                <div class="ph-panel">
                    <div class="ph-panel__head"><h3>Kontak &amp; kanal resmi</h3></div>
                    <ul class="ph-details ph-details--icons">
                        @foreach ($links as $row)
                            <li>
                                <span class="material-symbols-outlined" aria-hidden="true">{{ $row['icon'] }}</span>
                                <span>
                                    <small>{{ $row['label'] }}</small>
                                    @if ($row['url'])
                                        <a href="{{ $row['url'] }}" rel="noopener noreferrer">{{ $row['value'] }}</a>
                                    @else
                                        <b>{{ $row['value'] }}</b>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    </div>

</section>
