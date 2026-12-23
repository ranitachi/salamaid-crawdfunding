{{-- Masuk akun mengikuti desain Stitch Personal & Organisasi. --}}
<section class="phlogin">
    <div class="phlogin__hero">
        <img class="phlogin__logo" src="{{ $brand['public_logo_url'] ?? '/icon/logo-salamaid.png' }}" alt="Logo {{ $brand['app_name'] ?? 'Salamaid' }}">
        <div class="phlogin__eyebrow" id="phlogin-eyebrow">
            <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
            <span>Ekosistem Kebaikan Nusantara</span>
        </div>
        <h1>Assalamu'alaikum</h1>
        <p>Lanjutkan langkah kebaikan dan pantau amanah donasimu bersama jutaan muhsinin nusantara.</p>
    </div>

    <div class="phlogin__tabs" role="tablist" aria-label="Pilih tipe akun">
        <button type="button" class="phlogin__tab is-active" id="tab-personal" role="tab" aria-selected="true" onclick="phLoginSwitchTab('personal')">
            <div class="phlogin__tab-top">
                <div class="phlogin__tab-icon">
                    <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;" aria-hidden="true">person</span>
                </div>
                <span class="material-symbols-outlined phlogin__tab-check" aria-hidden="true">check_circle</span>
            </div>
            <div>
                <span class="phlogin__tab-title">Personal</span>
                <span class="phlogin__tab-sub">Donatur &amp; Sedekah</span>
            </div>
        </button>

        <button type="button" class="phlogin__tab" id="tab-org" role="tab" aria-selected="false" onclick="phLoginSwitchTab('org')">
            <div class="phlogin__tab-top">
                <div class="phlogin__tab-icon">
                    <span class="material-symbols-outlined" aria-hidden="true">domain</span>
                </div>
                <span class="material-symbols-outlined phlogin__tab-check" aria-hidden="true">check_circle</span>
            </div>
            <div>
                <div class="phlogin__tab-title-row">
                    <span class="phlogin__tab-title">Organisasi</span>
                    <span class="phlogin__mitra-badge">Mitra</span>
                </div>
                <span class="phlogin__tab-sub">Lembaga &amp; Yayasan</span>
            </div>
        </button>
    </div>

    @if (session('status_message'))
        <p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>
    @endif

    <button type="button" class="phlogin__social" onclick="phLoginShowSoon('Login dengan Google akan segera tersedia. Silakan masuk menggunakan email dan kata sandi.')">
        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/>
        </svg>
        <span>Lanjutkan dengan Google</span>
    </button>

    <div class="phlogin__divider"><span>atau masuk manual</span></div>

    <div class="phlogin__soon" id="phlogin-soon" role="status"></div>

    <form class="phlogin__form" method="POST" action="{{ route('public.login.store') }}">
        @csrf

        <div class="phlogin__field">
            <label class="phlogin__label-row" for="input-email">
                <span id="phlogin-identity-label">Surel atau No. WhatsApp / HP</span>
                <span class="phlogin__hint" id="phlogin-identity-hint">Contoh: nama@email.com</span>
            </label>
            <div class="phlogin__input-wrap">
                <span class="phlogin__input-icon"><span class="material-symbols-outlined" aria-hidden="true">alternate_email</span></span>
                <input class="phlogin__input" id="input-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@email.com" required>
            </div>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
        </div>

        <div class="phlogin__field">
            <label class="phlogin__label-row" for="input-password">
                <span>Kata Sandi Akun</span>
            </label>
            <div class="phlogin__input-wrap">
                <span class="phlogin__input-icon"><span class="material-symbols-outlined" aria-hidden="true">lock</span></span>
                <input class="phlogin__input" id="input-password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi akunmu" required>
                <button type="button" class="phlogin__eye" onclick="phLoginTogglePassword()" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <span class="material-symbols-outlined" id="phlogin-eye-icon">visibility_off</span>
                </button>
            </div>
            @error('password')<small class="ph-error">{{ $message }}</small>@enderror
        </div>

        <div class="phlogin__meta">
            <label class="phlogin__remember">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya</span>
            </label>
            <a class="phlogin__forgot" href="{{ route('public.password.request') }}">Lupa Kata Sandi?</a>
        </div>

        <button class="phlogin__submit" type="submit">
            <span>Masuk Sekarang</span>
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:18px;">arrow_forward</span>
        </button>

        <button type="button" class="phlogin__otp" onclick="phLoginShowSoon('Masuk Cepat via OTP WhatsApp akan segera tersedia. Silakan masuk menggunakan email dan kata sandi.')">
            <span class="material-symbols-outlined" aria-hidden="true">chat</span>
            <span>Masuk Cepat via OTP WhatsApp</span>
        </button>
    </form>

    <div class="phlogin__register">
        <span id="phlogin-register-prompt">Belum memiliki akun Salamaid?</span>
        <a id="phlogin-register-link"
           href="{{ route('public.register') }}"
           data-personal-url="{{ route('public.register') }}"
           data-org-url="{{ route('public.partner.register') }}">
            <span id="phlogin-register-label">Daftar Sekarang</span>
            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:16px;">chevron_right</span>
        </a>
    </div>
</section>

<script>
function phLoginSwitchTab(type) {
    var personal = document.getElementById('tab-personal');
    var org = document.getElementById('tab-org');
    var label = document.getElementById('phlogin-identity-label');
    var hint = document.getElementById('phlogin-identity-hint');
    var eyebrow = document.getElementById('phlogin-eyebrow');
    var regLink = document.getElementById('phlogin-register-link');
    var regPrompt = document.getElementById('phlogin-register-prompt');
    var regLabel = document.getElementById('phlogin-register-label');

    if (type === 'org') {
        org.classList.add('is-active');
        org.setAttribute('aria-selected', 'true');
        personal.classList.remove('is-active');
        personal.setAttribute('aria-selected', 'false');
        label.textContent = 'Masukan Email';
        hint.textContent = 'Surel Lembaga / Pengurus';
        eyebrow.style.display = 'none';
        if (regLink) regLink.href = regLink.dataset.orgUrl;
        if (regPrompt) regPrompt.textContent = 'Belum terdaftar sebagai mitra?';
        if (regLabel) regLabel.textContent = 'Daftar Organisasi';
    } else {
        personal.classList.add('is-active');
        personal.setAttribute('aria-selected', 'true');
        org.classList.remove('is-active');
        org.setAttribute('aria-selected', 'false');
        label.textContent = 'Surel atau No. WhatsApp / HP';
        hint.textContent = 'Contoh: nama@email.com';
        eyebrow.style.display = 'inline-flex';
        if (regLink) regLink.href = regLink.dataset.personalUrl;
        if (regPrompt) regPrompt.textContent = 'Belum memiliki akun Salamaid?';
        if (regLabel) regLabel.textContent = 'Daftar Sekarang';
    }
}

function phLoginTogglePassword() {
    var input = document.getElementById('input-password');
    var icon = document.getElementById('phlogin-eye-icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility';
    } else {
        input.type = 'password';
        icon.textContent = 'visibility_off';
    }
}

function phLoginShowSoon(msg) {
    var box = document.getElementById('phlogin-soon');
    box.textContent = msg;
    box.classList.add('is-visible');
}
</script>
