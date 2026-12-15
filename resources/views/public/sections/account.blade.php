{{-- Akun pengguna (Personal & Organisasi) mengikuti desain Stitch Des 2026. --}}
@php
    $appName = $brand['app_name'] ?? app(\App\Services\AppSettingsService::class)->all()['app_name'] ?? 'Salamaid';
    $initials = strtoupper(collect(explode(' ', (string) $user->name))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') ?: 'S');
    $isOrg = $user->isOrganizationAdmin();
    $walletAmount = (int) ($viewer['wallet']['amount'] ?? 0);
@endphp

<section class="phuser">
    @if (session('status_message'))
        <p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>
    @endif

    {{-- Top Greeting / Identity Bar --}}
    <div class="phuser__profile-card">
        <div class="phuser__profile-left">
            <div class="phuser__avatar">
                <span>{{ $initials }}</span>
                <span class="phuser__avatar-dot" title="Terverifikasi"></span>
            </div>
            <div class="phuser__profile-meta">
                <small class="phuser__greet">
                    Assalamu'alaikum, {{ $isOrg ? 'Mitra' : 'Sahabat' }}
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </small>
                <h1>{{ $user->name }}</h1>
                <small class="phuser__email">{{ $user->email }}</small>
            </div>
        </div>
        <a class="phuser__gear-btn" href="#edit-profile" aria-label="Pengaturan Profil">
            <span class="material-symbols-outlined" aria-hidden="true">manage_accounts</span>
        </a>
    </div>

    {{-- Saku Kebaikan / Kas Organisasi Bento Card --}}
    <div class="phuser__wallet-card">
        <div class="phuser__wallet-top">
            <div class="phuser__wallet-id">
                <span class="phuser__wallet-icon"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span></span>
                <div>
                    <small>{{ $isOrg ? 'KAS ORGANISASI' : 'DOMPET DIGITAL' }}</small>
                    <b>{{ $isOrg ? ($viewer['wallet']['title'] ?? 'Kas Lembaga') : 'Saku Kebaikan' }}</b>
                </div>
            </div>
            <span class="phuser__wallet-safe">
                <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                <span>Tersimpan Aman</span>
            </span>
        </div>

        <div class="phuser__wallet-bal">
            <small>{{ $isOrg ? 'Saldo Siap Cair' : 'Saldo Aktif Sedekah' }}</small>
            <strong>Rp {{ number_format($walletAmount, 0, ',', '.') }}</strong>
        </div>

        <div class="phuser__wallet-actions">
            @if ($isOrg)
                <a class="phuser__wbtn phuser__wbtn--primary" href="{{ route('public.org.campaigns.index') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">add_circle</span>
                    <span>Galang Dana</span>
                </a>
                <a class="phuser__wbtn phuser__wbtn--muted" href="{{ route('public.org.payouts') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">payments</span>
                    <span>Pencairan</span>
                </a>
            @else
                <a class="phuser__wbtn phuser__wbtn--primary" href="{{ route('public.wallet') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">add_circle</span>
                    <span>Top Up Saku</span>
                </a>
                <a class="phuser__wbtn phuser__wbtn--muted" href="{{ route('public.wallet') }}">
                    <span class="material-symbols-outlined" aria-hidden="true">payments</span>
                    <span>Tarik Dana</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Jejak & Aktivitas Kebaikan --}}
    <div class="phuser__sec-head">
        <h2>Jejak &amp; Aktivitas Kebaikan</h2>
        <a href="{{ route('public.donations') }}" style="font-size:12px;font-weight:700;color:#bc0004;text-decoration:none;">Lihat semua</a>
    </div>
    <div class="phuser__card-list">
        <a class="phuser__row" href="{{ route('public.donations') }}">
            <span class="phuser__row-icon phuser__row-icon--green"><span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span></span>
            <span class="phuser__row-text">
                <b>Donasi Saya</b>
                <small>{{ number_format($donationCount, 0, ',', '.') }} transaksi · Rp {{ number_format($paidDonationAmount, 0, ',', '.') }} tersalurkan</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.inbox') }}">
            <span class="phuser__row-icon phuser__row-icon--amber"><span class="material-symbols-outlined" aria-hidden="true">notifications_active</span></span>
            <span class="phuser__row-text">
                <b>Inbox &amp; Notifikasi</b>
                <small>{{ number_format($unreadCount, 0, ',', '.') }} notifikasi belum dibaca</small>
            </span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        @if (! $isOrg)
            <a class="phuser__row" href="{{ route('public.wallet') }}">
                <span class="phuser__row-icon phuser__row-icon--red"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span></span>
                <span class="phuser__row-text">
                    <b>Mutasi Saku Kebaikan</b>
                    <small>{{ $pendingDonationCount > 0 ? $pendingDonationCount.' donasi menunggu pembayaran' : 'Riwayat isi saldo &amp; penarikan' }}</small>
                </span>
                <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
            </a>
        @else
            <a class="phuser__row" href="{{ route('admin.dashboard') }}">
                <span class="phuser__row-icon phuser__row-icon--red"><span class="material-symbols-outlined" aria-hidden="true">admin_panel_settings</span></span>
                <span class="phuser__row-text">
                    <b>Admin Console Lembaga</b>
                    <small>Kelola kampanye, laporan transparansi &amp; SPJ</small>
                </span>
                <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
            </a>
        @endif
    </div>

    {{-- Data Pribadi --}}
    <div class="phuser__sec-head" id="edit-profile">
        <h2>Data Pribadi</h2>
        <span class="phuser__audit-tag"><span class="material-symbols-outlined" aria-hidden="true">lock</span> Aman &amp; Privat</span>
    </div>
    <div class="phuser__card-list" style="padding:16px;">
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
        <a class="phuser__row" href="{{ route('public.account.privacy') }}">
            <span class="material-symbols-outlined phuser__flat-icon" aria-hidden="true">shield</span>
            <span class="phuser__row-text"><b>Kebijakan Privasi &amp; Keamanan Data</b></span>
            <span class="material-symbols-outlined phuser__chev" aria-hidden="true">chevron_right</span>
        </a>
        <a class="phuser__row" href="{{ route('public.account.help') }}">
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

    {{-- Keluar dari Akun --}}
    <form method="POST" action="{{ route('public.logout') }}">
        @csrf
        <button type="submit" class="phuser__logout-btn">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span>
            <span>Keluar dari Akun</span>
        </button>
    </form>

    <div class="phuser__footer">
        <p>© {{ date('Y') }} {{ $appName }}.<br>Amanah, Transparan, &amp; Terpercaya.</p>
        <span class="phuser__version">
            <span class="phuser__version-dot"></span>
            <span>{{ $appName }} Web App</span>
        </span>
    </div>
</section>
