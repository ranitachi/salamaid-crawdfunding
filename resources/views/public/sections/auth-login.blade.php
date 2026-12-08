{{-- Masuk akun mengikuti desain Stitch Des 2026. --}}
<section class="phauth">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.home') }}" aria-label="Kembali ke beranda"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Masuk akun</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">lock</span></span>
    </header>

    <div class="phauth-card">
        <span class="phauth-card__icon material-symbols-outlined" aria-hidden="true">account_circle</span>
        <h2>Selamat datang kembali</h2>
        <p>Masuk untuk melihat donasi, bukti pembayaran, dan notifikasi Anda.</p>

        @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif

        <form class="ph-form" method="POST" action="{{ route('public.login.store') }}">
            @csrf
            <label class="ph-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Password</span><span class="ph-password"><input type="password" name="password" autocomplete="current-password" required><button type="button" data-toggle-password aria-label="Tampilkan password"><span class="material-symbols-outlined" aria-hidden="true">visibility</span></button></span></label>
            @error('password')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-check"><input type="checkbox" name="remember" value="1"><span>Ingat saya</span></label>
            <button class="ph-button" type="submit">Masuk</button>
        </form>

        <p class="ph-footnote"><a href="{{ route('public.password.request') }}">Lupa password?</a></p>
        <p class="ph-footnote">Belum punya akun? <a href="{{ route('public.register') }}">Daftar sekarang</a></p>
    </div>
</section>
