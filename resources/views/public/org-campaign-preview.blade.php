@extends('public.layouts.app', ['title' => 'Pratinjau Program', 'hideBack' => false])

@section('content')
@php
    $daysLeft = $campaign->deadline_at ? max(0, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)) : null;
@endphp
<section class="phorg phorg--preview">
    <header class="phorg__topbar">
        <a class="phorg__back" href="{{ route('public.org.campaigns.create', ['draft' => $campaign->id]) }}" aria-label="Kembali ke edit">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <div class="phorg__topbar-text">
            <h1>Pratinjau Kampanye</h1>
            <small>Langkah 2 dari 3 · Simulasi Tampilan Donatur</small>
        </div>
    </header>

    <div class="phorg__stepper">
        <div class="phorg__stepper-meta">
            <span class="phorg__stepper-status">
                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                <span>Langkah 2 dari 3 · Pratinjau Publik</span>
            </span>
            <span class="phorg__mode-pill">Mode Simulasi Donatur</span>
        </div>
        <div class="phorg__stepper-bars">
            <span class="is-active"></span>
            <span class="is-active"></span>
            <span></span>
        </div>
    </div>

    <div class="phorg__body">
        @if (session('error'))
            <div class="phorg__alert-error" role="alert">{{ session('error') }}</div>
        @endif

        <div class="phorg__info-banner">
            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
            <div>
                <b>Tampilan Calon Donatur</b>
                <p>Ini adalah simulasi tampilan kampanye sebelum diajukan ke tahap moderasi admin Salamaid.</p>
            </div>
        </div>

        {{-- Simulasi Kartu Kampanye --}}
        <article class="phorg__preview-card">
            <div class="phorg__preview-media">
                <img src="{{ $campaign->cover_url ?: '/images/demo/paket-pangan-keluarga.png' }}" alt="{{ $campaign->title }}">
                <div class="phorg__preview-badges">
                    <span class="phorg__badge-red">{{ $daysLeft !== null && $daysLeft <= 14 ? 'MENDESAK' : 'PROGRAM' }}</span>
                    <span class="phorg__badge-dark">{{ $campaign->category?->name ?? 'Program' }}</span>
                </div>
                @if ($campaign->location_label)
                    <div class="phorg__preview-loc">
                        <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                        <span>Dokumentasi Terverifikasi · {{ $campaign->location_label }}</span>
                    </div>
                @endif
            </div>

            <div class="phorg__preview-head">
                <h2>{{ $campaign->title }}</h2>
                <div class="phorg__preview-nums">
                    <div><b>Rp 0</b> <small>terkumpul</small></div>
                    <span>Target Rp {{ number_format((int) $campaign->target_amount, 0, ',', '.') }}</span>
                </div>
                <div class="ph-meter"><span style="width:2%;"></span></div>
                <div class="phorg__preview-meta">
                    <span style="color:#bc0004;font-weight:700;">0% tercapai</span>
                    <span>{{ $daysLeft === null ? 'Terus berjalan' : $daysLeft.' hari tersisa' }}</span>
                </div>
            </div>

            <div class="phorg__preview-org">
                <span class="phorg__preview-org-avatar">{{ strtoupper(substr($campaign->organization?->name ?? 'L', 0, 1)) }}</span>
                <div>
                    <b>{{ $campaign->organization?->name ?? 'Lembaga Mitra' }}</b>
                    <small><span class="material-symbols-outlined" aria-hidden="true">check_circle</span> Terverifikasi Salamaid</small>
                </div>
            </div>

            {{-- Simulasi Nominal --}}
            <div class="phorg__sim-nominals">
                <div class="phorg__card-head">
                    <b>Simulasi Pilihan Donasi</b>
                    <small>Klik untuk coba</small>
                </div>
                <div class="phorg__nominal-grid">
                    @foreach ([10000, 25000, 50000, 100000, 250000, 500000] as $nom)
                        <button type="button" class="phorg__nom-btn {{ $nom === 50000 ? 'is-selected' : '' }}" onclick="phOrgSelectNom(this)">
                            Rp {{ number_format($nom, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Tab Cerita / Kabar / Donatur --}}
            <div class="phorg__sim-tabs">
                <button type="button" class="is-active" onclick="phOrgSimTab('cerita', this)">Cerita</button>
                <button type="button" onclick="phOrgSimTab('kabar', this)">Kabar (0)</button>
                <button type="button" onclick="phOrgSimTab('donatur', this)">Donatur (0)</button>
            </div>
            <div class="phorg__sim-pane" id="sim-pane-cerita">
                <p>{!! nl2br(e($campaign->description)) !!}</p>
            </div>
            <div class="phorg__sim-pane" id="sim-pane-kabar" hidden>
                <p class="phorg__muted-center">Belum ada kabar terbaru. Setelah kampanye terbit, Anda dapat menambahkan kabar penyaluran.</p>
            </div>
            <div class="phorg__sim-pane" id="sim-pane-donatur" hidden>
                <p class="phorg__muted-center">Belum ada donasi masuk. Daftar doa dan kontribusi donatur akan tampil di sini.</p>
            </div>
        </article>

        {{-- Kesiapan Audit Verifikasi --}}
        <div class="phorg__card">
            <div class="phorg__audit-head">
                <span class="material-symbols-outlined" aria-hidden="true">task_alt</span>
                <h3>Kesiapan Audit Verifikasi</h3>
            </div>
            <div class="phorg__audit-list">
                <div><span class="phorg__check-dot">✓</span> <span>Judul &amp; narasi program sudah terisi lengkap</span></div>
                <div><span class="phorg__check-dot">✓</span> <span>Target nominal Rp {{ number_format((int) $campaign->target_amount, 0, ',', '.') }} siap ditinjau</span></div>
                <div><span class="phorg__check-dot">✓</span> <span>Akan masuk ke tahap <b>Moderasi Admin</b> (tidak langsung terbit)</span></div>
            </div>
        </div>

        <div class="phorg__sticky-bar phorg__sticky-bar--split">
            <a class="phorg__btn-ghost" href="{{ route('public.org.campaigns.create', ['draft' => $campaign->id]) }}">
                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                <span>Edit</span>
            </a>
            <form method="POST" action="{{ route('public.org.campaigns.submit', $campaign) }}" style="flex:1;display:flex;">
                @csrf
                <button type="submit" class="phorg__btn-primary" style="width:100%;">
                    <span class="material-symbols-outlined" aria-hidden="true">check</span>
                    <span>Ajukan Moderasi</span>
                </button>
            </form>
        </div>
    </div>
</section>

<script>
function phOrgSelectNom(btn) {
    document.querySelectorAll('.phorg__nom-btn').forEach(function (b) { b.classList.remove('is-selected'); });
    btn.classList.add('is-selected');
}

function phOrgSimTab(name, btn) {
    document.querySelectorAll('.phorg__sim-tabs button').forEach(function (b) { b.classList.remove('is-active'); });
    btn.classList.add('is-active');
    ['cerita', 'kabar', 'donatur'].forEach(function (t) {
        var pane = document.getElementById('sim-pane-' + t);
        if (pane) pane.hidden = (t !== name);
    });
}
</script>
@endsection
