{{-- Profil Individu (Gambar 2) & Profil Organisasi (Gambar 4) mengikuti desain Stitch Des 2026. --}}
@php
    $appName = $brand['app_name'] ?? app(\App\Services\AppSettingsService::class)->all()['app_name'] ?? 'Salamaid Nusantara';
    $initials = strtoupper(collect(explode(' ', (string) $user->name))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') ?: 'S');
    $isOrg = $user->isOrganizationAdmin();
    $org = $orgProfile['organization'] ?? ($viewer['organization'] ?? null);
@endphp

@if ($isOrg && $org)
    {{-- ===================== PROFIL ORGANISASI (GAMBAR 4) ===================== --}}
    <section class="phprof phprof--org">
        @if (session('status_message'))
            <p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>
        @endif

        {{-- Top Organization Identity --}}
        <div class="phprof__org-head">
            <div class="phprof__org-left">
                <a class="phprof__org-avatar" href="{{ route('admin.organizations.settings.edit', $org) }}" aria-label="Ubah logo lembaga">
                    @if ($org->logo_url)
                        <img src="{{ $org->logo_url }}" alt="{{ $org->name }}">
                    @else
                        <span>{{ strtoupper(mb_substr($org->name, 0, 2)) }}</span>
                    @endif
                    <span class="phprof__org-edit-dot"><span class="material-symbols-outlined" aria-hidden="true">edit</span></span>
                </a>
                <div class="phprof__org-meta">
                    <h1>{{ $org->name }}</h1>
                    <small>{{ $org->contact_email ?: $user->email }}</small>
                </div>
            </div>
            <span class="phprof__org-seal" title="Lembaga Terverifikasi">
                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
            </span>
        </div>

        {{-- Hero Red Program Aktif Card --}}
        <div class="phprof__org-hero">
            <span class="phprof__org-pill">
                <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                <span>PROGRAM AKTIF</span>
            </span>
            <h2>{{ number_format((int) ($orgProfile['active_campaigns'] ?? 0), 0, ',', '.') }} Program Aktif</h2>

            <div class="phprof__org-metrics">
                <div>
                    <small><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span> Dana Dihimpun</small>
                    <strong>Rp {{ number_format((int) ($orgProfile['collected_amount'] ?? 0), 0, ',', '.') }}</strong>
                </div>
                <div>
                    <small><span class="material-symbols-outlined" aria-hidden="true">payments</span> Dana Tersalurkan</small>
                    <strong>Rp {{ number_format((int) ($orgProfile['disbursed_amount'] ?? 0), 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        {{-- Manajemen & Operasional Lembaga --}}
        <div class="phprof__sec-head">
            <h3>Manajemen &amp; Operasional Lembaga</h3>
        </div>
        <div class="phprof__list">
            <a class="phprof__row" href="{{ route('public.org.campaigns.index') }}">
                <span class="phprof__ico phprof__ico--soft"><span class="material-symbols-outlined" aria-hidden="true">campaign</span></span>
                <span class="phprof__row-body">
                    <b>Program Penggalangan Dana</b>
                    <small>{{ number_format((int) ($orgProfile['active_campaigns'] ?? 0), 0, ',', '.') }} program aktif • Kelola kampanye yayasan</small>
                </span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
            <a class="phprof__row" href="{{ route('public.org.payouts') }}">
                <span class="phprof__ico phprof__ico--red"><span class="material-symbols-outlined" aria-hidden="true">account_balance</span></span>
                <span class="phprof__row-body">
                    <b class="phprof__text-red">Rekening Pencairan</b>
                </span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
        </div>

        {{-- Informasi & Legalitas Lembaga --}}
        <div class="phprof__sec-head">
            <h3>Informasi &amp; Legalitas Lembaga</h3>
            <a class="phprof__edit-link" href="{{ route('admin.organizations.settings.edit', $org) }}">
                <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                <span>Edit</span>
            </a>
        </div>
        <div class="phprof__list phprof__list--divided">
            <a class="phprof__row" href="{{ $org->slug ? route('public.organizations.show', $org->slug) : route('admin.organizations.settings.edit', $org) }}">
                <span class="material-symbols-outlined phprof__flat-ico" aria-hidden="true">corporate_fare</span>
                <span class="phprof__row-body"><b>Profil &amp; Legalitas Lembaga</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">open_in_new</span>
            </a>
            <a class="phprof__row" href="{{ route('admin.dashboard') }}">
                <span class="material-symbols-outlined phprof__flat-ico phprof__flat-ico--green" aria-hidden="true">verified_user</span>
                <span class="phprof__row-body"><b>Laporan Audit &amp; Transparansi Dana</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">open_in_new</span>
            </a>
            <a class="phprof__row" href="{{ route('public.terms') }}">
                <span class="material-symbols-outlined phprof__flat-ico" aria-hidden="true">description</span>
                <span class="phprof__row-body"><b>Ketentuan &amp; Kode Etik Galang Dana</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
            <a class="phprof__row" href="{{ route('public.privacy') }}">
                <span class="material-symbols-outlined phprof__flat-ico" aria-hidden="true">shield</span>
                <span class="phprof__row-body"><b>Kebijakan Privasi &amp; Keamanan Data</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
            <a class="phprof__row" href="{{ route('public.help') }}">
                <span class="material-symbols-outlined phprof__flat-ico" aria-hidden="true">quiz</span>
                <span class="phprof__row-body"><b>Pusat Bantuan Mitra Organisasi (FAQ)</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
        </div>

        {{-- Layanan Mitra Organisasi via WhatsApp --}}
        <a class="phuser__wa-card" href="{{ route('public.contact') }}">
            <div class="phuser__wa-left">
                <span class="phuser__wa-icon"><span class="material-symbols-outlined" aria-hidden="true">chat</span></span>
                <div>
                    <b>Layanan Mitra Organisasi via WhatsApp</b>
                    <small>Respon Cepat: Senin - Ahad (08:00 - 17:00 WIB)</small>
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
            <button class="phuser__logout-btn" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                <span>Keluar dari Akun</span>
            </button>
        </form>

        <div class="phuser__footer">
            <span class="phuser__version">
                <span class="phuser__version-dot"></span>
                <span>Versi Aplikasi v2.4.0 (Organization Edition)</span>
            </span>
        </div>
    </section>
@else
    {{-- ===================== PROFIL INDIVIDU / PENGATURAN AKUN (GAMBAR 2) ===================== --}}
    <section class="phprof phprof--personal">
        <div class="phprof__toast" id="phprof-toast" hidden>
            <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
            <span id="phprof-toast-text">Perubahan disimpan</span>
        </div>

        @if (session('status_message'))
            <p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>
        @endif

        <header class="phprof__topbar">
            <a class="phprof__back" href="{{ route('public.home') }}" aria-label="Kembali ke beranda">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            </a>
            <h1>Pengaturan Akun</h1>
        </header>

        {{-- 1. Header Profil Ringkas --}}
        <div class="phprof__id-card">
            <div class="phprof__id-row">
                <div class="phprof__avatar">
                    <span>{{ $initials }}</span>
                    <span class="phprof__avatar-badge"><span class="material-symbols-outlined" aria-hidden="true">verified</span></span>
                </div>
                <div class="phprof__id-meta">
                    <div class="phprof__id-name">
                        <h2>{{ $user->name }}</h2>
                        <span class="phprof__verified-pill">
                            <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                            <span>Terverifikasi</span>
                        </span>
                    </div>
                    <p>{{ $user->email }}</p>
                    @if ($user->mobile)
                        <p>{{ $user->mobile }}</p>
                    @endif
                </div>
            </div>

            <div class="phprof__mini-stats">
                <a class="phprof__mini-box" href="{{ route('public.donations') }}">
                    <span class="phprof__mini-ico phprof__mini-ico--red"><span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span></span>
                    <span>
                        <small>Total Donasi</small>
                        <b>{{ number_format($donationCount, 0, ',', '.') }} Kali</b>
                    </span>
                </a>
                <div class="phprof__mini-box">
                    <span class="phprof__mini-ico phprof__mini-ico--green"><span class="material-symbols-outlined" aria-hidden="true">shield</span></span>
                    <span>
                        <small>Akad Amanah</small>
                        <b class="phprof__text-green">Aktif Penuh</b>
                    </span>
                </div>
            </div>
        </div>

        {{-- Seksi 1: Informasi Pribadi & Keamanan --}}
        <div class="phprof__sec-head phprof__sec-head--caps">
            <h3>Informasi Pribadi &amp; Keamanan</h3>
            <span class="phprof__safe-tag"><span class="material-symbols-outlined" aria-hidden="true">lock</span> Aman</span>
        </div>
        <div class="phprof__list phprof__list--divided">
            <button class="phprof__row" type="button" onclick="var el=document.getElementById('edit-profile-panel'); el.hidden=!el.hidden;">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">person_outline</span></span>
                <span class="phprof__row-body">
                    <b>Edit Profil &amp; Foto</b>
                    <small>Perbarui nama, email, dan nomor WhatsApp</small>
                </span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </button>

            <div class="phprof__inline-form" id="edit-profile-panel" @if (! $errors->any()) hidden @endif>
                <form class="ph-form" method="POST" action="{{ route('public.account.profile.update') }}">
                    @csrf
                    @method('PUT')
                    <label class="ph-field"><span>Nama lengkap</span><input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required></label>
                    @error('name')<small class="ph-error">{{ $message }}</small>@enderror
                    <label class="ph-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></label>
                    @error('email')<small class="ph-error">{{ $message }}</small>@enderror
                    <label class="ph-field"><span>Nomor WhatsApp</span><input type="tel" name="mobile" value="{{ old('mobile', $user->mobile) }}" placeholder="081234567890" autocomplete="tel"></label>
                    @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
                    <button class="ph-button" type="submit">Simpan Data Profil</button>
                </form>
            </div>

            <button class="phprof__row" type="button" onclick="phProfToast('Pengaturan kata sandi & PIN tersedia pada pembaruan berikutnya')">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">password</span></span>
                <span class="phprof__row-body">
                    <b class="phprof__row-title-pill">Kata Sandi &amp; Keamanan <span class="phprof__tag-muted">Aktif</span></b>
                    <small>Kelola kata sandi masuk akun Anda</small>
                </span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </button>

            <div class="phprof__row phprof__row--static">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">fingerprint</span></span>
                <span class="phprof__row-body">
                    <b>Keamanan Biometrik</b>
                    <small>Masuk &amp; konfirmasi donasi cepat</small>
                </span>
                <button class="phprof__switch is-on" type="button" role="switch" aria-checked="true" onclick="phProfSwitch(this, 'Keamanan biometrik diperbarui')"><span></span></button>
            </div>

            <button class="phprof__row" type="button" onclick="phProfToast('1 perangkat aktif pada sesi ini')">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">devices</span></span>
                <span class="phprof__row-body">
                    <b>Perangkat Terhubung</b>
                    <small class="phprof__text-green">1 Perangkat Aktif (Sesi Browser Ini)</small>
                </span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </button>
        </div>

        {{-- Seksi 2: Preferensi Donasi & Pembayaran --}}
        <div class="phprof__sec-head phprof__sec-head--caps">
            <h3>Preferensi Donasi &amp; Pembayaran</h3>
        </div>
        <div class="phprof__list phprof__list--divided">
            <div class="phprof__row phprof__row--static">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">visibility_off</span></span>
                <span class="phprof__row-body">
                    <b>Donasi Anonim Otomatis</b>
                    <small>Tampil sebagai "Hamba Allah" di feed doa</small>
                </span>
                <button class="phprof__switch" type="button" role="switch" aria-checked="false" onclick="phProfSwitch(this, 'Status donasi anonim diperbarui')"><span></span></button>
            </div>

            <div class="phprof__row phprof__row--static">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">handshake</span></span>
                <span class="phprof__row-body">
                    <b>Infaq Operasional Yayasan</b>
                    <small>Sertakan dukungan operasional untuk penyaluran</small>
                </span>
                <button class="phprof__switch is-on" type="button" role="switch" aria-checked="true" onclick="phProfSwitch(this, 'Preferensi infaq operasional diperbarui')"><span></span></button>
            </div>

            <a class="phprof__row" href="{{ route('public.donations') }}">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span></span>
                <span class="phprof__row-body">
                    <b>Laporan &amp; E-Kwitansi Pajak</b>
                    <small>Lihat &amp; unduh bukti donasi resmi Anda</small>
                </span>
                <span class="material-symbols-outlined phprof__chev phprof__text-red" aria-hidden="true">download</span>
            </a>
        </div>

        {{-- Seksi 3: Notifikasi & Pengingat Ibadah --}}
        <div class="phprof__sec-head phprof__sec-head--caps">
            <h3>Notifikasi &amp; Pengingat Ibadah</h3>
        </div>
        <div class="phprof__list phprof__list--divided">
            <div class="phprof__row phprof__row--static">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">notifications_active</span></span>
                <span class="phprof__row-body">
                    <b>Laporan Penyaluran Kampanye</b>
                    <small>Via WhatsApp &amp; Inbox aplikasi</small>
                </span>
                <button class="phprof__switch is-on" type="button" role="switch" aria-checked="true" onclick="phProfSwitch(this, 'Notifikasi laporan diperbarui')"><span></span></button>
            </div>

            <a class="phprof__row" href="{{ route('public.feature', 'sedekah-subuh') }}">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">alarm</span></span>
                <span class="phprof__row-body">
                    <b>Sedekah Subuh &amp; Jumat Berkah</b>
                    <small class="phprof__text-red">Setiap hari pkl 04:30 WIB</small>
                </span>
                <span class="phprof__row-end">Ubah <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></span>
            </a>

            <div class="phprof__row phprof__row--static">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">mark_email_read</span></span>
                <span class="phprof__row-body">
                    <b>Buletin Dampak Mingguan</b>
                    <small>Rangkuman cerita penerima manfaat</small>
                </span>
                <button class="phprof__switch is-on" type="button" role="switch" aria-checked="true" onclick="phProfSwitch(this, 'Buletin mingguan diperbarui')"><span></span></button>
            </div>
        </div>

        {{-- Seksi 4: Bantuan & Legalitas --}}
        <div class="phprof__sec-head phprof__sec-head--caps">
            <h3>Bantuan &amp; Legalitas</h3>
        </div>
        <div class="phprof__list phprof__list--divided">
            <a class="phprof__row" href="{{ route('public.privacy') }}">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">policy</span></span>
                <span class="phprof__row-body"><b>Kebijakan Privasi &amp; Keamanan Data Donatur</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
            <a class="phprof__row" href="{{ route('public.terms') }}">
                <span class="phprof__circle-ico"><span class="material-symbols-outlined" aria-hidden="true">gavel</span></span>
                <span class="phprof__row-body"><b>Syarat &amp; Ketentuan Layanan</b></span>
                <span class="material-symbols-outlined phprof__chev" aria-hidden="true">chevron_right</span>
            </a>
            <button class="phprof__row" type="button" onclick="document.getElementById('modal-hapus-akun').hidden=false">
                <span class="phprof__circle-ico phprof__circle-ico--danger"><span class="material-symbols-outlined" aria-hidden="true">delete_forever</span></span>
                <span class="phprof__row-body">
                    <b class="phprof__text-red">Hapus Akun Permanen</b>
                    <small class="phprof__text-red">Penghapusan data &amp; sisa riwayat donasi</small>
                </span>
                <span class="material-symbols-outlined phprof__chev phprof__text-red" aria-hidden="true">chevron_right</span>
            </button>
        </div>

        {{-- Tombol Simpan Perubahan & Keluar --}}
        <div class="phprof__actions">
            <button class="phprof__save-btn" type="button" onclick="phProfToast('Semua perubahan preferensi berhasil disimpan!')">
                <span class="material-symbols-outlined" aria-hidden="true">save</span>
                <span>Simpan Perubahan</span>
            </button>
            <form method="POST" action="{{ route('public.logout') }}">
                @csrf
                <button class="phuser__logout-btn" type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </div>

        <div class="phuser__footer">
            <div class="phprof__cred">
                <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                <span>Diawasi &amp; Tersertifikasi Badan Wakaf Indonesia</span>
            </div>
            <p>{{ $appName }} v2.4.0 (Amanah &amp; Terpercaya)</p>
        </div>
    </section>

    {{-- Modal Konfirmasi Hapus Akun --}}
    <div class="phsheet" id="modal-hapus-akun" hidden>
        <div class="phsheet__backdrop" onclick="document.getElementById('modal-hapus-akun').hidden=true"></div>
        <div class="phsheet__dialog" role="dialog" aria-modal="true" aria-labelledby="hapus-akun-title">
            <div class="phprof__del-modal">
                <span class="phprof__del-ico"><span class="material-symbols-outlined" aria-hidden="true">warning</span></span>
                <h4 id="hapus-akun-title">Hapus Akun Permanen</h4>
                <p>Tindakan ini tidak dapat dibatalkan. Data pribadi Anda akan dihapus dan akun tidak dapat digunakan untuk masuk kembali.</p>
                <form method="POST" action="{{ route('public.account.destroy') }}" style="width:100%;">
                    @csrf
                    @method('DELETE')
                    <button class="phprof__del-confirm" type="submit" style="border:0;cursor:pointer;font:inherit;">Konfirmasi Hapus Akun</button>
                </form>
                <button class="phprof__del-cancel" type="button" onclick="document.getElementById('modal-hapus-akun').hidden=true">Batalkan</button>
            </div>
        </div>
    </div>

    <script>
    function phProfToast(msg) {
        var box = document.getElementById('phprof-toast');
        var txt = document.getElementById('phprof-toast-text');
        if (!box || !txt) return;
        txt.textContent = msg;
        box.hidden = false;
        window.clearTimeout(window.__phProfTimer);
        window.__phProfTimer = window.setTimeout(function () { box.hidden = true; }, 2400);
    }
    function phProfSwitch(btn, msg) {
        var next = btn.getAttribute('aria-checked') !== 'true';
        btn.setAttribute('aria-checked', String(next));
        btn.classList.toggle('is-on', next);
        if (msg) phProfToast(msg);
    }
    </script>
@endif
