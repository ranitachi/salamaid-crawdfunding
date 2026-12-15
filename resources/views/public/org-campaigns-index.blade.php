@extends('public.layouts.app', ['title' => 'Galang Dana Organisasi', 'hideBack' => false])

@section('content')
<section class="phorg">
    <header class="phorg__topbar">
        <a class="phorg__back" href="{{ route('public.home') }}" aria-label="Kembali">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <div class="phorg__topbar-text">
            <h1>Galang Dana Organisasi</h1>
            <small>{{ $organization->name }}</small>
        </div>
        <a class="phorg__help-btn" href="{{ route('public.help') }}">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
            <span>Bantuan</span>
        </a>
    </header>

    <div class="phorg__body">
        {{-- Hero Banner Mitra Terverifikasi --}}
        <div class="phorg__hero">
            <div class="phorg__hero-media">
                <img src="/images/demo/paket-pangan-keluarga.png" alt="{{ $organization->name }}" loading="lazy">
                <div class="phorg__hero-scrim"></div>
                <span class="phorg__verified-pill">
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                    <span>Mitra Terverifikasi Salamaid</span>
                </span>
                <div class="phorg__hero-copy">
                    <span class="phorg__eyebrow-tag">Gotong Royong</span>
                    <h2>Wujudkan Aksi Kebaikan Bersama Komunitasmu</h2>
                </div>
            </div>
            <div class="phorg__hero-foot">
                <p>Kelola penggalangan dana lembaga secara transparan. Periksa daftar program aktif terlebih dahulu sebelum membuat penggalangan baru agar tidak terjadi duplikasi.</p>
                <div class="phorg__stats">
                    <div class="phorg__stat">
                        <b>{{ $stats['published'] }}</b>
                        <small>Program Terbit</small>
                    </div>
                    <div class="phorg__stat">
                        <b>{{ $stats['under_review'] }}</b>
                        <small>Dalam Moderasi</small>
                    </div>
                    <div class="phorg__stat phorg__stat--green">
                        <b>Rp {{ number_format($stats['collected'], 0, ',', '.') }}</b>
                        <small>Total Terkumpul</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- CTA Utama: Buat Program Baru --}}
        <div class="phorg__cta-card">
            <div class="phorg__cta-head">
                <span class="phorg__cta-icon"><span class="material-symbols-outlined" aria-hidden="true">rocket_launch</span></span>
                <div>
                    <span class="phorg__cta-pill">Alur 3 Langkah</span>
                    <h3>Mulai Penggalangan Dana Baru</h3>
                </div>
            </div>
            <p>Susun detail &amp; target program, tinjau pratinjau tampilan donatur, lalu ajukan ke tahap moderasi admin.</p>
            <a class="phorg__btn-primary" href="{{ route('public.org.campaigns.create') }}">
                <span class="material-symbols-outlined" aria-hidden="true">add_circle</span>
                <span>Buat Program Baru</span>
            </a>
        </div>

        {{-- Riwayat Penggalangan Dana Lembaga (Mencegah Double Galang Dana) --}}
        <div class="phorg__section-head">
            <div>
                <h3>Riwayat Penggalangan Dana</h3>
                <small>{{ $campaigns->count() }} program milik {{ $organization->name }}</small>
            </div>
        </div>

        <div class="phorg__history">
            @php
                $statusLabels = [
                    'draft' => ['label' => 'Draft', 'tone' => 'neutral'],
                    'under_review' => ['label' => 'Moderasi Admin', 'tone' => 'amber'],
                    'published' => ['label' => 'Terbit', 'tone' => 'green'],
                    'rejected' => ['label' => 'Perlu Perbaikan', 'tone' => 'red'],
                    'closed' => ['label' => 'Selesai', 'tone' => 'neutral'],
                    'suspended' => ['label' => 'Ditangguhkan', 'tone' => 'red'],
                ];
            @endphp
            @forelse ($campaigns as $item)
                @php($meta = $statusLabels[$item->status] ?? ['label' => ucfirst($item->status), 'tone' => 'neutral'])
                <article class="phorg__history-card">
                    <div class="phorg__history-top">
                        <span class="phorg__status phorg__status--{{ $meta['tone'] }}">{{ $meta['label'] }}</span>
                        <small>{{ $item->category?->name ?? 'Program' }} · {{ $item->updated_at?->format('d M Y') }}</small>
                    </div>
                    <h4>{{ $item->title }}</h4>
                    <div class="phorg__history-nums">
                        <span>Terkumpul: <b>Rp {{ number_format((int) $item->collected_amount, 0, ',', '.') }}</b></span>
                        <span>Target: <b>Rp {{ number_format((int) $item->target_amount, 0, ',', '.') }}</b></span>
                    </div>
                    @if ($item->status === 'rejected' && filled($item->rejection_reason))
                        <p class="phorg__reject-note">Catatan admin: {{ $item->rejection_reason }}</p>
                    @endif
                    <div class="phorg__history-actions">
                        @if ($item->status === 'draft' || $item->status === 'rejected')
                            <a class="phorg__btn-sm phorg__btn-sm--ghost" href="{{ route('public.org.campaigns.create', ['draft' => $item->id]) }}">Edit Draft</a>
                            <a class="phorg__btn-sm phorg__btn-sm--primary" href="{{ route('public.org.campaigns.preview', $item) }}">Pratinjau &amp; Ajukan</a>
                        @elseif ($item->status === 'under_review')
                            <a class="phorg__btn-sm phorg__btn-sm--amber" href="{{ route('public.org.campaigns.moderation', $item) }}">Pantau Moderasi</a>
                        @elseif ($item->status === 'published')
                            <a class="phorg__btn-sm phorg__btn-sm--ghost" href="{{ route('public.campaigns.show', $item->slug) }}">Lihat Halaman Publik</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="phorg__empty">
                    <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                    <p>Belum ada penggalangan dana. Tekan <b>Buat Program Baru</b> untuk memulai.</p>
                </div>
            @endforelse
        </div>

        {{-- Alur 3 Langkah --}}
        <div class="phorg__card">
            <h3>Alur Penggalangan Donasi</h3>
            <div class="phorg__steps">
                <div class="phorg__step">
                    <span class="phorg__step-num">1</span>
                    <div><b>Langkah 1: Detail &amp; Target Program</b><small>Lengkapi foto sampul, judul, kategori, target dana, dan narasi ajakan.</small></div>
                </div>
                <div class="phorg__step">
                    <span class="phorg__step-num">2</span>
                    <div><b>Langkah 2: Pratinjau Publik</b><small>Periksa simulasi tampilan calon donatur sebelum diajukan.</small></div>
                </div>
                <div class="phorg__step">
                    <span class="phorg__step-num phorg__step-num--green">3</span>
                    <div><b>Langkah 3: Moderasi Admin Salamaid</b><small>Tim kurator meninjau kelayakan program sebelum diterbitkan ke publik.</small></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
