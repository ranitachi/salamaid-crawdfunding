{{-- Halaman /user (tamu) mengikuti desain Stitch Des 2026. --}}
@php($appName = $brand['app_name'] ?? app(\App\Services\AppSettingsService::class)->all()['app_name'] ?? 'Salamaid')
<section class="phuser">
    {{-- Gateway Banner --}}
    <div class="phuser__gateway">
        <div class="phuser__gateway-glow"></div>
        <span class="phuser__gateway-bg-icon material-symbols-outlined" aria-hidden="true">volunteer_activism</span>

        <span class="phuser__gateway-pill">
            <span class="material-symbols-outlined" aria-hidden="true">stars</span>
            <span>Akses Penuh Amanah</span>
        </span>
        <h1>Yuk masuk untuk kemudahan donasi dan pantau berkah amalan!</h1>
        <p>Sinkronkan histori donasi, bukti pembayaran, dan kabar penyaluran resmi dari lembaga terverifikasi.</p>

        <a class="phuser__login-btn" href="{{ route('public.login') }}">
            <span class="material-symbols-outlined" aria-hidden="true">login</span>
            <span>Masuk Sekarang</span>
        </a>
        <div class="phuser__register-line">
            Belum punya akun? <a href="{{ route('public.register') }}">Daftar sekarang</a>
        </div>
    </div>

    {{-- Program & Layanan Kebaikan --}}
    <div class="phuser__sec-head">
        <h2>Program &amp; Layanan Kebaikan</h2>
    </div>
    <div class="phuser__card-list">
        <a class="phuser__row" href="{{ route('public.program') }}">
            <span class="phuser__row-icon phuser__row-icon--amber"><span class="material-symbols-outlined" aria-hidden="true">grid_view</span></span>
            <span class="phuser__row-text">
                <b>Katalog Program</b>
                <small>Jelajahi kampanye kebaikan terverifikasi</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.organizations.index') }}">
            <span class="phuser__row-icon phuser__row-icon--green"><span class="material-symbols-outlined" aria-hidden="true">domain</span></span>
            <span class="phuser__row-text">
                <b>Lembaga Terverifikasi</b>
                <small>Lihat profil dan laporan tiap mitra lembaga</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.partner.register') }}">
            <span class="phuser__row-icon phuser__row-icon--red"><span class="material-symbols-outlined" aria-hidden="true">domain_add</span></span>
            <span class="phuser__row-text">
                <b>Galang Dana sebagai Lembaga</b>
                <small>Ajukan yayasan atau komunitas menjadi mitra resmi</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
    </div>

    {{-- Informasi Seputar Salamaid --}}
    <div class="phuser__sec-head">
        <h2>Informasi Seputar {{ $appName }}</h2>
        <span class="phuser__audit-tag"><span class="material-symbols-outlined" aria-hidden="true">gavel</span> Audit Resmi</span>
    </div>
    <div class="phuser__card-list phuser__card-list--divided">
        <a class="phuser__row" href="{{ route('public.about') }}">
            <span class="material-symbols-outlined phuser__flat-icon" aria-hidden="true">corporate_fare</span>
            <span class="phuser__row-text"><b>Tentang Kami &amp; Misi Kebaikan</b></span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">open_in_new</span>
        </a>
        <a class="phuser__row" href="{{ route('public.organizations.index') }}">
            <span class="material-symbols-outlined phuser__flat-icon phuser__flat-icon--green" aria-hidden="true">verified_user</span>
            <span class="phuser__row-text">
                <b>Legalitas Lembaga</b>
                <small>Mitra terverifikasi &amp; audit berkala Salamaid</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">open_in_new</span>
        </a>
        <a class="phuser__row" href="{{ route('public.terms') }}">
            <span class="material-symbols-outlined phuser__flat-icon" aria-hidden="true">description</span>
            <span class="phuser__row-text"><b>Syarat &amp; Ketentuan Donasi</b></span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.privacy') }}">
            <span class="material-symbols-outlined phuser__flat-icon" aria-hidden="true">shield</span>
            <span class="phuser__row-text"><b>Kebijakan Privasi &amp; Keamanan Data</b></span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.help') }}">
            <span class="material-symbols-outlined phuser__flat-icon" aria-hidden="true">quiz</span>
            <span class="phuser__row-text"><b>Pusat Bantuan &amp; Tanya Jawab (FAQ)</b></span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
    </div>

    {{-- Layanan Donatur Card --}}
    <a class="phuser__wa-card" href="{{ route('public.contact') }}">
        <div class="phuser__wa-left">
            <span class="phuser__wa-icon"><span class="material-symbols-outlined" aria-hidden="true">chat</span></span>
            <div>
                <b>Layanan Donatur &amp; Bantuan</b>
                <small>Respon Cepat: Senin - Ahad (08:00 - 21:00 WIB)</small>
            </div>
        </div>
        <span class="phuser__wa-pill">
            <span>Hubungi</span>
            <span class="material-symbols-outlined" aria-hidden="true">send</span>
        </span>
    </a>

    {{-- Footer --}}
    <div class="phuser__footer">
        <p>© {{ date('Y') }} {{ $appName }}.<br>Amanah, Transparan, &amp; Terpercaya.</p>
        <span class="phuser__version">
            <span class="phuser__version-dot"></span>
            <span>{{ $appName }} Web App</span>
        </span>
    </div>
</section>
