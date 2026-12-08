{{-- Halaman mitra mengikuti desain Stitch Des 2026 (galang dana organisasi). --}}
<div class="php">

    <section class="php-hero">
        <span class="php-hero__eyebrow"><span class="material-symbols-outlined" aria-hidden="true">handshake</span>Kemitraan Salamaid</span>
        <h1>Galang dana sebagai lembaga terverifikasi.</h1>
        <p>Salamaid membantu yayasan, lembaga sosial, komunitas, dan organisasi terpercaya menggalang dukungan secara transparan. Penggalangan dana hanya dapat dilakukan melalui lembaga yang telah lolos verifikasi.</p>
        <div class="php-hero__actions">
            <a class="ph-button" href="{{ route('public.partner.register') }}">Daftar sebagai lembaga<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            <a class="ph-button ph-button--ghost" href="{{ route('public.partner.status') }}">Cek status pengajuan</a>
        </div>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Manfaat menjadi mitra</h3><span class="ph-panel__pill">3 manfaat</span></div>
        <ul class="ph-details ph-details--icons">
            <li><span class="material-symbols-outlined" aria-hidden="true">campaign</span><span><b>Kelola kampanye</b><small>Buat dan kelola program kebaikan lembaga melalui satu dashboard.</small></span></li>
            <li><span class="material-symbols-outlined" aria-hidden="true">visibility</span><span><b>Bangun kepercayaan</b><small>Tampilkan profil lembaga, perkembangan program, dan transparansi penggunaan dana.</small></span></li>
            <li><span class="material-symbols-outlined" aria-hidden="true">groups</span><span><b>Jangkau lebih banyak</b><small>Hubungkan cerita penerima manfaat dengan donatur yang peduli.</small></span></li>
        </ul>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Syarat umum</h3></div>
        <ul class="php-check">
            <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Profil dan identitas lembaga yang dapat diverifikasi.</li>
            <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Data penanggung jawab dan kontak yang aktif.</li>
            <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Rencana program serta komitmen pelaporan yang transparan.</li>
            <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Kesediaan mengikuti kebijakan Salamaid dan ketentuan yang berlaku.</li>
        </ul>
    </section>

    <section class="ph-panel">
        <div class="ph-panel__head"><h3>Proses verifikasi</h3><span class="ph-panel__pill">3 langkah</span></div>
        <ol class="php-steps">
            <li><b>Daftar</b><small>Isi data dasar lembaga dan penanggung jawab.</small></li>
            <li><b>Ditinjau</b><small>Tim Salamaid memeriksa kelengkapan dan kesesuaian data.</small></li>
            <li><b>Mulai berkarya</b><small>Setelah disetujui, lembaga dapat masuk admin dan membuat kampanye.</small></li>
        </ol>
    </section>

    <section class="ph-panel" id="faq">
        <div class="ph-panel__head"><h3>Pertanyaan umum</h3></div>
        <div class="ph-faq">
            <details><summary>Berapa lama proses verifikasi?</summary><p>Waktu verifikasi bergantung pada kelengkapan data. Status pengajuan dapat dipantau melalui halaman cek status.</p></details>
            <details><summary>Apakah individu bisa menggalang dana sendiri?</summary><p>Tidak. Penggalangan dana hanya dapat dikelola oleh lembaga yang telah diverifikasi Salamaid.</p></details>
            <details><summary>Apakah data rekening tampil di halaman publik?</summary><p>Tidak. Data sensitif hanya digunakan untuk proses operasional yang berwenang.</p></details>
        </div>
    </section>

    <section class="php-admin">
        <span class="material-symbols-outlined" aria-hidden="true">login</span>
        <span><b>Sudah menjadi mitra?</b><small>Masuk ke dashboard admin lembaga.</small></span>
        <a href="{{ route('admin.login') }}">Login admin lembaga</a>
    </section>

</div>
