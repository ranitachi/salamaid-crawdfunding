{{-- Daftar akun mengikuti desain Stitch Des 2026. --}}
<section class="phauth">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.login') }}" aria-label="Kembali ke halaman masuk"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Daftar akun</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">person_add</span></span>
    </header>

    <div class="phauth-card">
        <span class="phauth-card__icon material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
        <h2>Bergabung dengan Salamaid</h2>
        <p>Berdonasi lebih mudah, simpan riwayat donasi, dan ikuti kabar kampanye pilihan Anda.</p>

        <form class="ph-form" method="POST" action="{{ route('public.register.store') }}">
            @csrf
            <label class="ph-field"><span>Nama lengkap <i>*</i></span><input name="name" value="{{ old('name') }}" autocomplete="name" placeholder="Masukkan nama lengkap" required></label>
            @error('name')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Alamat email <i>*</i></span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="Masukkan alamat email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nomor WhatsApp <em>(opsional)</em></span><input type="tel" name="mobile" value="{{ old('mobile') }}" autocomplete="tel" placeholder="Contoh: 081234567890"></label>
            @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Password <i>*</i></span><span class="ph-password"><input type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required><button type="button" data-toggle-password aria-label="Tampilkan password"><span class="material-symbols-outlined" aria-hidden="true">visibility</span></button></span></label>
            @error('password')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Konfirmasi password <i>*</i></span><span class="ph-password"><input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Masukkan kembali password" required><button type="button" data-toggle-password aria-label="Tampilkan konfirmasi password"><span class="material-symbols-outlined" aria-hidden="true">visibility</span></button></span></label>
            <button class="ph-button" type="submit">Daftar</button>
        </form>

        <p class="ph-footnote">Sudah punya akun? <a href="{{ route('public.login') }}">Masuk sekarang</a></p>
    </div>
</section>
