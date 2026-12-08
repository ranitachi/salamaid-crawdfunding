{{-- Tentang kami mengikuti desain Stitch Des 2026. Isi berasal dari pengaturan aplikasi. --}}
<article class="phinfo">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.user') }}" aria-label="Kembali ke akun"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Tentang kami</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">corporate_fare</span></span>
    </header>

    <section class="phinfo-hero">
        <h2>{{ $brand['about_title'] ?? 'Tentang Salamaid' }}</h2>
        <p>{{ $brand['public_tagline'] ?? 'Jembatan Kebaikan' }}</p>
    </section>

    <section class="ph-panel">
        @if (filled($brand['about_content'] ?? null))
            <div class="ph-prose">{!! nl2br(e($brand['about_content'])) !!}</div>
        @else
            <p class="ph-empty">Informasi tentang kami belum tersedia.</p>
        @endif
    </section>

    <nav class="ph-rows">
        <a href="{{ route('public.contact') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">phone</span><span><b>Kontak kami</b><small>Hubungi tim Salamaid</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
        <a href="{{ route('public.terms') }}"><span class="ph-rows__icon material-symbols-outlined" aria-hidden="true">description</span><span><b>Syarat &amp; ketentuan</b><small>Ketentuan penggunaan layanan</small></span><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>
    </nav>
</article>
