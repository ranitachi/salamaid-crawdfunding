@extends('public.layouts.app', ['title' => 'Verifikasi & Audit Pengajuan', 'hideBack' => false])

@section('content')
@php
    $isReview = $campaign->status === 'under_review';
    $isPublished = $campaign->status === 'published';
    $isRejected = $campaign->status === 'rejected';
    $regId = '#SLM-PRG-'.($campaign->created_at?->format('Ymd') ?? now()->format('Ymd')).'-'.strtoupper(substr(str_replace('-', '', (string) $campaign->id), -4));
    $daysTarget = $campaign->deadline_at ? max(1, (int) now()->startOfDay()->diffInDays($campaign->deadline_at->startOfDay(), false)).' Hari' : 'Fleksibel';
@endphp
<section class="phorg">
    <header class="phorg__topbar">
        <a class="phorg__back" href="{{ route('public.org.campaigns.index') }}" aria-label="Kembali ke dashboard galang dana">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <div class="phorg__topbar-text">
            <h1>Buat Kampanye</h1>
            <small>Langkah 3 dari 3 · Verifikasi &amp; Audit</small>
        </div>
    </header>

    <div class="phorg__stepper">
        <div class="phorg__stepper-meta">
            <span class="phorg__stepper-status" style="color:#bc0004;">
                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                <span>Langkah 3 dari 3 • Verifikasi &amp; Audit</span>
            </span>
            <span class="phorg__mode-pill" style="background:rgb(124 249 148 / 30%);color:#006e2d;">100% Selesai</span>
        </div>
        <div class="phorg__stepper-bars">
            <span class="is-active"></span>
            <span class="is-active"></span>
            <span class="is-active"></span>
        </div>
    </div>

    <div class="phorg__body">
        @if (session('success'))
            <div class="phorg__alert-success" role="status">{{ session('success') }}</div>
        @endif

        {{-- Hero Status Card --}}
        <div class="phorg__mod-hero">
            <div class="phorg__mod-emblem">
                <div class="phorg__mod-emblem-inner {{ $isPublished ? 'is-green' : ($isRejected ? 'is-red' : '') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">
                        {{ $isPublished ? 'check_circle' : ($isRejected ? 'error' : 'security_update_good') }}
                    </span>
                </div>
                <span class="phorg__mod-emblem-badge">
                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                </span>
            </div>

            <div class="phorg__mod-trust">
                <span class="phorg__mod-pulse"></span>
                <span>Amanah • Transparan • Terpantau</span>
            </div>

            @if ($isReview)
                <h2>Pengajuan Berhasil Dikirim!</h2>
                <p>Kampanye Anda sedang dalam proses kurasi &amp; audit verifikasi oleh <b>Tim Kepatuhan Salamaid Nusantara</b> untuk menjaga integritas dana ummat.</p>
                <div class="phorg__eta-box">
                    <span class="phorg__eta-icon"><span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span></span>
                    <div>
                        <small>ESTIMASI WAKTU AUDIT</small>
                        <b>1×24 Jam Kerja</b>
                    </div>
                </div>
            @elseif ($isPublished)
                <h2>Alhamdulillah, Kampanye Terbit!</h2>
                <p>Program Anda telah lolos verifikasi tim kurator dan kini aktif menerima donasi publik.</p>
            @elseif ($isRejected)
                <h2>Pengajuan Perlu Perbaikan</h2>
                <p>{{ $campaign->rejection_reason ?: 'Silakan perbaiki data program sesuai catatan kurator lalu ajukan kembali.' }}</p>
            @else
                <h2>Status: {{ ucfirst($campaign->status) }}</h2>
                <p>Program masih dalam tahap penyusunan draf.</p>
            @endif
        </div>

        {{-- Ringkasan Draf Program --}}
        <div class="phorg__card">
            <div class="phorg__card-head">
                <span style="font-size:11px;font-weight:800;letter-spacing:.05em;color:#5f3e39;text-transform:uppercase;">Ringkasan Draf Program</span>
                <span class="phorg__cta-pill" style="margin:0;">{{ $campaign->category?->name ?? 'Program' }}</span>
            </div>

            <div class="phorg__mod-summary-top">
                <img src="{{ $campaign->cover_url ?: '/images/demo/paket-pangan-keluarga.png' }}" alt="{{ $campaign->title }}">
                <div>
                    <h4>{{ $campaign->title }}</h4>
                    <small><span class="material-symbols-outlined" aria-hidden="true">calendar_today</span> Target: {{ $daysTarget }}</small>
                </div>
            </div>

            <div class="phorg__mod-target-row">
                <span>Target Galang Dana</span>
                <b>Rp {{ number_format((int) $campaign->target_amount, 0, ',', '.') }}</b>
            </div>

            <div class="phorg__reg-row">
                <div>
                    <small>No. Registrasi Audit</small>
                    <b id="mod-reg-id">{{ $regId }}</b>
                </div>
                <button type="button" class="phorg__copy-btn" onclick="phOrgCopyRegId('{{ $regId }}')">
                    <span class="material-symbols-outlined" id="mod-copy-icon" aria-hidden="true">content_copy</span>
                    <span id="mod-copy-text">Salin ID</span>
                </button>
            </div>
        </div>

        {{-- Alur Audit & Verifikasi Lembaga --}}
        <div class="phorg__card">
            <div class="phorg__audit-head">
                <span class="material-symbols-outlined" style="color:#bc0004;" aria-hidden="true">fact_check</span>
                <h3>Alur Audit &amp; Verifikasi Lembaga</h3>
            </div>

            <div class="phorg__steps">
                <div class="phorg__step">
                    <span class="phorg__step-num phorg__step-num--green">✓</span>
                    <div>
                        <div class="phorg__step-title-row"><b>1. Berkas &amp; Draf Diterima</b><span class="phorg__step-tag is-done">Selesai</span></div>
                        <small>Target Rp {{ number_format((int) $campaign->target_amount, 0, ',', '.') }} &amp; narasi program terunggah.</small>
                    </div>
                </div>
                <div class="phorg__step">
                    <span class="phorg__step-num {{ $isPublished ? 'phorg__step-num--green' : ($isRejected ? '' : 'phorg__step-num--amber') }}">
                        {{ $isPublished ? '✓' : '2' }}
                    </span>
                    <div>
                        <div class="phorg__step-title-row">
                            <b>2. Kurasi Narasi &amp; Etika Visual</b>
                            <span class="phorg__step-tag {{ $isPublished ? 'is-done' : ($isRejected ? 'is-wait' : 'is-active') }}">
                                {{ $isPublished ? 'Selesai' : ($isRejected ? 'Perlu Revisi' : 'Sedang Dikaji') }}
                            </span>
                        </div>
                        <small>Kurator meninjau kesesuaian cerita, privasi penerima manfaat, serta keabsahan foto.</small>
                    </div>
                </div>
                <div class="phorg__step">
                    <span class="phorg__step-num {{ $isPublished ? 'phorg__step-num--green' : 'phorg__step-num--muted' }}">
                        {{ $isPublished ? '✓' : '3' }}
                    </span>
                    <div>
                        <div class="phorg__step-title-row"><b>3. Verifikasi Rekening Organisasi</b><span class="phorg__step-tag is-wait">{{ $isPublished ? 'Selesai' : 'Menunggu' }}</span></div>
                        <small>Sinkronisasi rekening operasional lembaga terverifikasi Salamaid.</small>
                    </div>
                </div>
                <div class="phorg__step">
                    <span class="phorg__step-num {{ $isPublished ? 'phorg__step-num--green' : 'phorg__step-num--muted' }}">
                        {{ $isPublished ? '✓' : '4' }}
                    </span>
                    <div>
                        <div class="phorg__step-title-row"><b>4. Publikasi &amp; Penyaluran Siap</b><span class="phorg__step-tag is-wait">{{ $isPublished ? 'Aktif' : 'Menunggu' }}</span></div>
                        <small>Program tayang di katalog publik dan siap menerima donasi.</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Notifikasi & Bantuan Cepat --}}
        <div class="phorg__info-banner">
            <span class="material-symbols-outlined" style="color:#006e2d;" aria-hidden="true">notifications_active</span>
            <div>
                <b>Notifikasi Hasil Audit Otomatis</b>
                <p>Pembaruan status kurasi akan dikirim ke akun lembaga Anda dan tab Inbox aplikasi.</p>
            </div>
        </div>

        <div class="phorg__mod-actions">
            @if ($isPublished)
                <a class="phorg__btn-primary" href="{{ route('public.campaigns.show', $campaign->slug) }}">Lihat Halaman Publik</a>
            @elseif ($isRejected)
                <a class="phorg__btn-primary" href="{{ route('public.org.campaigns.create', ['draft' => $campaign->id]) }}">Perbaiki &amp; Ajukan Ulang</a>
            @endif
            <a class="phorg__btn-primary" href="{{ route('public.org.campaigns.index') }}">
                <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
                <span>Ke Dashboard Galang Dana</span>
            </a>
            <a class="phorg__btn-ghost" href="{{ route('public.help') }}">
                <span class="material-symbols-outlined" aria-hidden="true">support_agent</span>
                <span>Butuh Percepatan / Bantuan?</span>
            </a>
        </div>
    </div>
</section>

<script>
function phOrgCopyRegId(val) {
    if (navigator.clipboard) navigator.clipboard.writeText(val);
    var txt = document.getElementById('mod-copy-text');
    var ico = document.getElementById('mod-copy-icon');
    if (txt && ico) {
        txt.textContent = 'Tersalin!';
        ico.textContent = 'check';
        setTimeout(function () {
            txt.textContent = 'Salin ID';
            ico.textContent = 'content_copy';
        }, 1800);
    }
}
</script>
@endsection
