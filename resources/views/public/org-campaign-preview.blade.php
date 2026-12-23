@extends('public.layouts.app', ['title' => 'Pratinjau Kampanye', 'hideBack' => false])

@section('content')
@php
    $daysLeft = $campaign->deadline_at ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)) : null;
    $orgName = $campaign->organization?->name ?? 'Lembaga Mitra';
    $orgInitials = strtoupper(collect(explode(' ', $orgName))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') ?: 'LM');
    $orgType = ucwords(str_replace('_', ' ', (string) ($campaign->organization?->organization_type ?: 'Lembaga Mitra')));
@endphp
<section class="phprev2">
    <header class="phprev2__topbar">
        <a class="phprev2__back" href="{{ route('public.org.campaigns.create', ['draft' => $campaign->id]) }}" aria-label="Kembali ke edit">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Pratinjau Kampanye</h1>
    </header>

    <div class="phprev2__progress">
        <div class="phprev2__bars">
            <span class="is-active"></span>
            <span class="is-active"></span>
            <span></span>
        </div>
        <small>Langkah 2 dari 3 • Pratinjau</small>
    </div>

    <div class="phprev2__body">
        @if (session('error'))
            <div class="phorg__alert-error" role="alert">{{ session('error') }}</div>
        @endif

        {{-- Mode Pratinjau Info Card --}}
        <div class="phprev2__notice">
            <span class="phprev2__notice-ico">
                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
            </span>
            <p><b>Mode Pratinjau</b> — Beginilah tampilan kampanye Anda di mata donatur sebelum diajukan untuk audit.</p>
        </div>

        {{-- Kartu Utama Pratinjau Kampanye --}}
        <article class="phprev2__card">
            <div class="phprev2__cover">
                <img src="{{ $campaign->cover_url ?: '/images/demo/paket-pangan-keluarga.png' }}" alt="{{ $campaign->title }}">
                @if ($campaign->category)
                    <span class="phprev2__cat-pill">{{ $campaign->category->name }}</span>
                @endif
            </div>

            <div class="phprev2__card-body">
                <h2>{{ $campaign->title }}</h2>

                <div class="phprev2__org-box">
                    <span class="phprev2__org-avatar">
                        @if ($campaign->organization?->logo_url)
                            <img src="{{ $campaign->organization->logo_url }}" alt="{{ $orgName }}">
                        @else
                            {{ $orgInitials }}
                        @endif
                    </span>
                    <div class="phprev2__org-meta">
                        <b>{{ $orgName }}</b>
                        <span class="phprev2__verified">Terverifikasi</span>
                        <small>{{ $orgType }}{{ $campaign->location_label ? ' • '.$campaign->location_label : '' }}</small>
                    </div>
                </div>

                <div class="phprev2__meter-head">
                    <div><strong>Rp 0</strong> <small>terkumpul</small></div>
                    <span>0%</span>
                </div>
                <div class="ph-meter"><span style="width:2%;"></span></div>
                <div class="phprev2__meter-foot">
                    <span>Target <b>Rp {{ number_format((int) $campaign->target_amount, 0, ',', '.') }}</b></span>
                    <b>{{ $daysLeft === null ? 'Fleksibel' : $daysLeft.' Hari Kalender' }}</b>
                </div>
            </div>
        </article>

        {{-- Kartu Tab Cerita / Kabar / Donatur --}}
        <section class="phprev2__tabs-card">
            <div class="phprev2__tab-strip" role="tablist">
                <button type="button" class="is-active" onclick="phPrev2Tab('cerita', this)">Cerita</button>
                <button type="button" onclick="phPrev2Tab('kabar', this)">Kabar (0)</button>
                <button type="button" onclick="phPrev2Tab('donatur', this)">Donatur (0)</button>
            </div>

            <div class="phprev2__pane phd-prose" id="prev2-pane-cerita">
                {{ \App\Support\CampaignDescriptionRenderer::toHtml($campaign->description) }}
            </div>
            <div class="phprev2__pane" id="prev2-pane-kabar" hidden>
                <p class="phprev2__empty">Belum ada kabar penyaluran. Anda dapat memperbarui kabar setelah program disetujui admin.</p>
            </div>
            <div class="phprev2__pane" id="prev2-pane-donatur" hidden>
                <p class="phprev2__empty">Belum ada donasi masuk. Daftar donatur dan doa akan tampil di sini setelah program tayang.</p>
            </div>
        </section>
    </div>

    {{-- Bottom Action Bar --}}
    <div class="phprev2__bottom">
        <a class="phprev2__btn-edit" href="{{ route('public.org.campaigns.create', ['draft' => $campaign->id]) }}">Edit Kembali</a>
        <form method="POST" action="{{ route('public.org.campaigns.submit', $campaign) }}" style="flex:1.25;display:flex;">
            @csrf
            <button type="submit" class="phprev2__btn-submit">
                <span>Ajukan</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </form>
    </div>
</section>

<script>
function phPrev2Tab(name, btn) {
    document.querySelectorAll('.phprev2__tab-strip button').forEach(function (b) { b.classList.remove('is-active'); });
    btn.classList.add('is-active');
    ['cerita', 'kabar', 'donatur'].forEach(function (key) {
        var el = document.getElementById('prev2-pane-' + key);
        if (el) el.hidden = (key !== name);
    });
}
</script>
@endsection
