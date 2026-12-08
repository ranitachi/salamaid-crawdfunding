{{-- Reset password mengikuti desain Stitch Des 2026. --}}
<section class="phauth">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.login') }}" aria-label="Kembali ke halaman masuk"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Password baru</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">key</span></span>
    </header>

    <div class="phauth-card">
        <span class="phauth-card__icon material-symbols-outlined" aria-hidden="true">key</span>
        <h2>Buat password baru</h2>
        <p>Gunakan password yang belum pernah Anda pakai di layanan lain.</p>

        <form class="ph-form" method="POST" action="{{ route('public.password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="ph-field"><span>Email</span><input type="email" name="email" value="{{ old('email', request('email')) }}" autocomplete="email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Password baru</span><span class="ph-password"><input type="password" name="password" autocomplete="new-password" required><button type="button" data-toggle-password aria-label="Tampilkan password"><span class="material-symbols-outlined" aria-hidden="true">visibility</span></button></span></label>
            @error('password')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Ulangi password</span><input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button class="ph-button" type="submit">Simpan password</button>
        </form>
    </div>
</section>
