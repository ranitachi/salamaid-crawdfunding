{{-- Akun tamu mengikuti desain Stitch Des 2026. Nama aplikasi berasal dari pengaturan aplikasi. --}}
@php($appName = $brand['app_name'] ?? app(\App\Services\AppSettingsService::class)->all()['app_name'] ?? 'Salamaid')
<section class="pha">

    <header class="ph-page-head">
        <h1>Akun</h1>
        <p>Masuk untuk menyimpan riwayat donasi dan mengikuti kabar program.</p>
    </header>

    <section class="pha-guest">
        <span class="pha-guest__icon material-symbols-outlined" aria-hidden="true">account_circle</span>
        <h2>Akses penuh amanah</h2>
        <p>Masuk untuk kemudahan berdonasi, menyimpan bukti donasi, dan memantau penyaluran kebaikan Anda.</p>
        <a class="ph-button" href="{{ route('public.login') }}"><span class="material-symbols-outlined" aria-hidden="true">login</span>Masuk sekarang</a>
        <small>Belum punya akun? <a href="{{ route('public.register') }}">Daftar sekarang</a></small>
    </section>

    <div class="ph-label">
        <h2>Program &amp; layanan kebaikan</h2>
    </div>
    <section class="ph-panel">
        <nav class="ph-rows">
            <a href="{{ route('public.program') }}"><span class="ph-rows__icon ph-rows__icon--primary material-symbols-outlined" aria-hidden="true">grid_view</span><span><b>Katalog program</b><small>Jelajahi kampanye terverifikasi</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.organizations.index') }}"><span class="ph-rows__icon ph-rows__icon--secondary material-symbols-outlined" aria-hidden="true">domain</span><span><b>Lembaga terverifikasi</b><small>Lihat profil dan program tiap lembaga</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.partner.register') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">domain_add</span><span><b>Galang dana sebagai lembaga</b><small>Ajukan lembaga Anda menjadi mitra</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </nav>
    </section>

    <div class="ph-label">
        <h2>Seputar {{ $appName }}</h2>
    </div>
    <section class="ph-panel">
        <nav class="ph-rows">
            <a href="{{ route('public.about') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">corporate_fare</span><span><b>Tentang kami</b></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.contact') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">phone</span><span><b>Kontak kami</b></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.terms') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">description</span><span><b>Syarat &amp; ketentuan</b></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.privacy') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">shield</span><span><b>Kebijakan privasi</b></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.help') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">quiz</span><span><b>Tanya jawab</b></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </nav>
    </section>

</section>
