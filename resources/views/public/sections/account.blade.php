{{-- Akun donatur mengikuti desain Stitch Des 2026. Profil dan statistik berasal dari database. --}}
@php($initial = strtoupper(mb_substr($user->name, 0, 1)))

<section class="pha">

    <header class="ph-page-head">
        <h1>Akun</h1>
        <p>Kelola data pribadi dan aktivitas kebaikan Anda.</p>
    </header>

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif

    <section class="pha-identity">
        <span class="pha-avatar">{{ $initial }}</span>
        <div>
            <strong>{{ $user->name }}<span class="material-symbols-outlined" aria-hidden="true">verified</span></strong>
            <small>{{ $user->email }}</small>
            <small>{{ $user->mobile ?: 'Nomor WhatsApp belum ditambahkan' }}</small>
        </div>
        <a href="#edit-profile" aria-label="Ubah profil"><span class="material-symbols-outlined" aria-hidden="true">edit</span></a>
    </section>

    <section class="ph-stats pha-stats">
        <div><span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span><span><b>{{ number_format($donationCount, 0, ',', '.') }}</b><small>Total donasi</small></span></div>
        <div><span class="material-symbols-outlined" aria-hidden="true">payments</span><span><b>Rp {{ number_format($paidDonationAmount, 0, ',', '.') }}</b><small>Dana tersalurkan</small></span></div>
        <div><span class="material-symbols-outlined" aria-hidden="true">hourglass_top</span><span><b>{{ number_format($pendingDonationCount, 0, ',', '.') }}</b><small>Menunggu pembayaran</small></span></div>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Aktivitas kebaikan</h3><a class="ph-panel__link" href="{{ route('public.donations') }}">Lihat semua</a></div>
        <nav class="ph-rows">
            <a href="{{ route('public.donations') }}">
                <span class="ph-rows__icon ph-rows__icon--primary material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                <span><b>Donasi saya</b><small>Riwayat donasi dan bukti pembayaran</small></span>
                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </a>
            <a href="{{ route('public.inbox') }}">
                <span class="ph-rows__icon ph-rows__icon--secondary material-symbols-outlined" aria-hidden="true">inbox</span>
                <span><b>Inbox &amp; notifikasi</b><small>{{ number_format($unreadCount, 0, ',', '.') }} notifikasi belum dibaca</small></span>
                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </a>
        </nav>
    </section>

    <section class="ph-panel" id="edit-profile">
        <div class="ph-panel__head"><h3>Data pribadi</h3><span class="ph-panel__pill">Privat</span></div>
        <form class="ph-form" method="POST" action="{{ route('public.account.profile.update') }}">
            @csrf
            @method('PUT')
            <label class="ph-field"><span>Nama lengkap</span><input type="text" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required></label>
            @error('name')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nomor WhatsApp</span><input type="tel" name="mobile" value="{{ old('mobile', $user->mobile) }}" placeholder="+62 812..." autocomplete="tel"></label>
            @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
            <button class="ph-button" type="submit">Simpan perubahan</button>
        </form>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Seputar Salamaid</h3></div>
        <nav class="ph-rows">
            <a href="{{ route('public.account.help') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">quiz</span><span><b>Pusat bantuan</b><small>Jawaban seputar donasi dan pembayaran</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.account.privacy') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">shield</span><span><b>Keamanan dan privasi</b><small>Data Anda hanya digunakan untuk layanan Salamaid</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.about') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">corporate_fare</span><span><b>Tentang kami</b><small>Misi dan legalitas Salamaid</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
            <a href="{{ route('public.terms') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">description</span><span><b>Syarat &amp; ketentuan</b><small>Ketentuan penggunaan layanan</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        </nav>
    </section>

    <form class="pha-logout" method="POST" action="{{ route('public.logout') }}">
        @csrf
        <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Keluar dari akun</button>
    </form>

</section>
