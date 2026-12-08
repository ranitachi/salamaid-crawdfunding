{{-- Keamanan dan privasi mengikuti desain Stitch Des 2026. --}}
<section class="phinfo">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.account') }}" aria-label="Kembali ke akun"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Keamanan &amp; privasi</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">shield</span></span>
    </header>

    <section class="phinfo-hero">
        <h2>Data Anda dijaga</h2>
        <p>Informasi tentang cara Salamaid menjaga data dan aktivitas Anda.</p>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Data yang kami gunakan</h3><span class="ph-panel__pill">Privat</span></div>
        <div class="ph-prose">
            <p>Salamaid menggunakan nama, email, nomor WhatsApp, dan informasi donasi untuk memproses pembayaran, menampilkan riwayat pada akun, serta membantu penyelesaian kendala transaksi.</p>
            <p>Data tersebut tidak ditampilkan kepada pengguna lain tanpa kebutuhan layanan atau persetujuan yang sesuai.</p>
        </div>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Keamanan pembayaran</h3></div>
        <div class="ph-prose">
            <p>Pembayaran diproses melalui provider Mayar. Salamaid tidak menyimpan password, PIN, atau kredensial pembayaran Anda.</p>
            <p>Status transaksi diperbarui melalui webhook dan sinkronisasi provider untuk menjaga akurasi bukti donasi.</p>
        </div>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Kontrol atas akun Anda</h3></div>
        <div class="ph-prose">
            <p>Anda dapat memperbarui data profil melalui halaman Akun. Untuk permintaan koreksi atau penghapusan data, hubungi tim Salamaid melalui kanal bantuan.</p>
        </div>
        <a class="ph-button ph-button--ghost" href="{{ route('public.account.help') }}">Buka pusat bantuan</a>
    </section>

    <p class="ph-footnote">Halaman ini menjelaskan praktik aplikasi pada lingkungan saat ini. Ketentuan legal lengkap dapat diperbarui sesuai kebijakan operasional Salamaid.</p>
</section>
