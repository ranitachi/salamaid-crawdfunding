{{-- Status pengajuan mitra mengikuti desain Stitch Des 2026. Data berasal dari database. --}}
<div class="php php--narrow">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.partner') }}" aria-label="Kembali ke informasi mitra">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Status pengajuan</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">fact_check</span></span>
    </header>

    @if ($organization)
        @php($statusLabels = [
            'pending' => ['Menunggu verifikasi', 'pending_actions', 'Pengajuan Anda sedang ditinjau oleh Admin Salamaid.'],
            'verified' => ['Terverifikasi', 'verified', 'Lembaga sudah diverifikasi dan akun admin dapat digunakan.'],
            'rejected' => ['Perlu diperbaiki', 'edit_note', 'Pengajuan perlu diperbaiki sebelum dapat diverifikasi.'],
            'suspended' => ['Ditangguhkan', 'pause_circle', 'Akses lembaga sedang ditangguhkan. Hubungi Salamaid untuk informasi lebih lanjut.'],
        ])
        @php($statusView = $statusLabels[$organization->status] ?? $statusLabels['pending'])

        <section class="phs-hero phs-hero--{{ $organization->status === 'verified' ? 'paid' : ($organization->status === 'rejected' ? 'failed' : 'pending') }}">
            <span class="phs-hero__icon material-symbols-outlined" aria-hidden="true">{{ $statusView[1] }}</span>
            <h2>{{ $statusView[0] }}</h2>
            <p>{{ session('status_message') ?: $statusView[2] }}</p>
        </section>

        <section class="ph-panel">
            <div class="ph-panel__head"><h3>Rincian pengajuan</h3></div>
            <dl class="ph-details">
                <div><dt>Nomor pengajuan</dt><dd>{{ $organization->application_reference }}</dd></div>
                <div><dt>Nama lembaga</dt><dd>{{ $organization->name }}</dd></div>
                @if ($organization->city || $organization->province)
                    <div><dt>Lokasi</dt><dd>{{ collect([$organization->city, $organization->province])->filter()->implode(', ') }}</dd></div>
                @endif
                <div><dt>Email kontak</dt><dd>{{ $organization->contact_email }}</dd></div>
            </dl>
        </section>

        @if ($organization->status === 'rejected' && $organization->rejection_reason)
            <section class="ph-panel">
                <div class="ph-panel__head"><h3>Catatan reviewer</h3></div>
                <p class="ph-prose">{{ $organization->rejection_reason }}</p>
            </section>
        @endif

        <div class="phs-actions">
            @if ($organization->status === 'rejected')
                <a class="ph-button" href="{{ route('public.partner.register', ['reference' => $organization->application_reference]) }}"><span class="material-symbols-outlined" aria-hidden="true">edit</span>Perbaiki pengajuan</a>
            @endif
            @if ($organization->status === 'verified')
                <a class="ph-button" href="{{ route('admin.login') }}"><span class="material-symbols-outlined" aria-hidden="true">login</span>Login admin lembaga</a>
            @endif
            <form method="POST" action="{{ route('public.partner.status.clear') }}">
                @csrf
                <button class="ph-button ph-button--ghost" type="submit">Cek pengajuan lain</button>
            </form>
        </div>
    @else
        <section class="ph-panel">
            <div class="ph-panel__head"><h3>Lihat status pengajuan</h3></div>
            <p class="ph-prose">Masukkan nomor pengajuan dan email yang digunakan saat mendaftar untuk melihat status secara aman.</p>
            <form class="ph-form" method="POST" action="{{ route('public.partner.status.lookup') }}">
                @csrf
                <label class="ph-field"><span>Nomor pengajuan <i>*</i></span><input name="application_reference" value="{{ old('application_reference') }}" placeholder="Contoh: SM-AB12CD34EF" autocomplete="off" required></label>
                @error('application_reference')<small class="ph-error">{{ $message }}</small>@enderror
                <label class="ph-field"><span>Email saat mendaftar <i>*</i></span><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@lembaga.org" autocomplete="email" required></label>
                @error('email')<small class="ph-error">{{ $message }}</small>@enderror
                <button class="ph-button" type="submit">Lihat status<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></button>
            </form>
        </section>

        <section class="php-admin">
            <span class="material-symbols-outlined" aria-hidden="true">domain_add</span>
            <span><b>Belum mendaftar?</b><small>Ajukan lembaga Anda menjadi mitra Salamaid.</small></span>
            <a href="{{ route('public.partner.register') }}">Daftar</a>
        </section>
    @endif

</div>
