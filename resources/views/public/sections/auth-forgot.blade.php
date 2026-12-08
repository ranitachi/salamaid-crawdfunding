{{-- Lupa password mengikuti desain Stitch Des 2026. --}}
<section class="phauth">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.login') }}" aria-label="Kembali ke halaman masuk"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Lupa password</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">lock_reset</span></span>
    </header>

    <div class="phauth-card">
        <span class="phauth-card__icon material-symbols-outlined" aria-hidden="true">lock_reset</span>
        <h2>Pulihkan akses akun</h2>
        <p>Masukkan email akun donatur. Jika terdaftar, kami mengirim tautan untuk membuat password baru.</p>

        @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif

        <form class="ph-form" method="POST" action="{{ route('public.password.email') }}">
            @csrf
            <label class="ph-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <button class="ph-button" type="submit">Kirim tautan reset</button>
        </form>

        <p class="ph-footnote"><a href="{{ route('public.login') }}">Kembali ke halaman masuk</a></p>
    </div>
</section>
