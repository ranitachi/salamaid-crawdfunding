{{-- Pendaftaran lembaga mengikuti desain Stitch Des 2026 (pendaftaran legalitas organisasi). --}}
@php($isRepair = $organization?->isRejected())

<div class="php php--narrow">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.partner') }}" aria-label="Kembali ke informasi mitra">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>{{ $isRepair ? 'Perbaiki pengajuan' : 'Daftar sebagai lembaga' }}</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">{{ $isRepair ? 'edit_note' : 'domain_add' }}</span></span>
    </header>

    <p class="ph-guarantee">
        <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
        <span><b>Data aman.</b> {{ $isRepair ? 'Perbarui data sesuai catatan reviewer. Pengajuan akan kembali ditinjau setelah dikirim.' : 'Dokumen legalitas hanya digunakan untuk proses verifikasi dan tidak ditampilkan ke publik.' }}</span>
    </p>

    <form class="ph-form" method="POST" action="{{ route('public.partner.register.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($isRepair)<input type="hidden" name="application_reference" value="{{ $organization->application_reference }}">@endif

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Informasi lembaga</legend>
            <label class="ph-field"><span>Nama lembaga <i>*</i></span><input name="name" value="{{ old('name', $organization?->name) }}" placeholder="Contoh: Yayasan Peduli Sesama" required></label>
            @error('name')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Jenis lembaga <i>*</i></span><span class="ph-select"><select name="organization_type" required><option value="">Pilih jenis lembaga</option>@foreach (['yayasan' => 'Yayasan', 'lembaga_sosial' => 'Lembaga sosial', 'komunitas' => 'Komunitas', 'organisasi' => 'Organisasi'] as $value => $label)<option value="{{ $value }}" @selected(old('organization_type', $organization?->organization_type) === $value)>{{ $label }}</option>@endforeach</select><span class="material-symbols-outlined" aria-hidden="true">expand_more</span></span></label>
            @error('organization_type')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nama penanggung jawab <i>*</i></span><input name="responsible_name" value="{{ old('responsible_name', $organization?->responsible_name) }}" autocomplete="name" placeholder="Nama lengkap penanggung jawab" required></label>
            @error('responsible_name')<small class="ph-error">{{ $message }}</small>@enderror
            <div class="ph-form__grid">
                <div>
                    <label class="ph-field"><span>Provinsi <i>*</i></span><span class="ph-select"><select id="partner-province" name="province" data-cities-url="{{ route('public.partner.locations.cities', ['province' => '__PROVINCE__']) }}" required><option value="">Pilih provinsi</option>@foreach ($provinces as $province)<option value="{{ $province->name }}" data-province-id="{{ $province->id }}" @selected(old('province', $organization?->province) === $province->name)>{{ $province->name }}</option>@endforeach</select><span class="material-symbols-outlined" aria-hidden="true">expand_more</span></span></label>
                    @error('province')<small class="ph-error">{{ $message }}</small>@enderror
                </div>
                <div>
                    <label class="ph-field"><span>Kabupaten/kota <i>*</i></span><span class="ph-select"><select id="partner-city" name="city" data-old-city="{{ old('city', $organization?->city) }}" required disabled><option value="">Pilih provinsi terlebih dahulu</option></select><span class="material-symbols-outlined" aria-hidden="true">expand_more</span></span></label>
                    @error('city')<small class="ph-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <label class="ph-field"><span>Alamat lengkap <i>*</i></span><textarea name="address" rows="3" placeholder="Alamat kantor atau sekretariat lembaga" required>{{ old('address', $organization?->address) }}</textarea></label>
            @error('address')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Deskripsi lembaga <i>*</i></span><textarea name="description" rows="4" placeholder="Ceritakan fokus kegiatan dan penerima manfaat lembaga" required>{{ old('description', $organization?->description) }}</textarea></label>
            @error('description')<small class="ph-error">{{ $message }}</small>@enderror
        </fieldset>

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Kontak dan akun admin</legend>
            <label class="ph-field"><span>Email akun <i>*</i></span><input type="email" name="email" value="{{ old('email', $organization?->contact_email) }}" autocomplete="email" placeholder="nama@lembaga.org" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nomor WhatsApp <i>*</i></span><input type="tel" name="mobile" value="{{ old('mobile', $organization?->contact_phone) }}" autocomplete="tel" placeholder="Contoh: 081234567890" required></label>
            @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
            <div class="ph-form__grid">
                <div><label class="ph-field"><span>Password <i>*</i></span><input type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required></label>@error('password')<small class="ph-error">{{ $message }}</small>@enderror</div>
                <div><label class="ph-field"><span>Konfirmasi password <i>*</i></span><input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password" required></label></div>
            </div>
        </fieldset>

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Legalitas &amp; informasi tambahan <em>(opsional)</em></legend>
            <label class="ph-field"><span>Logo lembaga</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><small>PNG, JPG, atau WEBP. Maksimal 2 MB.</small></label>
            @error('logo')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Dokumen pendukung</span><input type="file" name="verification_document" accept="application/pdf,image/png,image/jpeg"><small>PDF, PNG, atau JPG. Maksimal 5 MB. Disimpan privat untuk verifikasi.</small></label>
            @error('verification_document')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Website</span><input type="url" name="website_url" value="{{ old('website_url', $organization?->website_url) }}" placeholder="https://contoh.org"></label>
            @error('website_url')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Instagram</span><input type="url" name="instagram_url" value="{{ old('instagram_url', $organization?->instagram_url) }}" placeholder="https://instagram.com/namalembaga"></label>
            @error('instagram_url')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Facebook</span><input type="url" name="facebook_url" value="{{ old('facebook_url', $organization?->facebook_url) }}" placeholder="https://facebook.com/namalembaga"></label>
            @error('facebook_url')<small class="ph-error">{{ $message }}</small>@enderror
        </fieldset>

        <button class="ph-button" type="submit">{{ $isRepair ? 'Kirim perbaikan' : 'Kirim pengajuan lembaga' }}<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></button>
    </form>

    <p class="ph-footnote">Sudah pernah mengajukan? <a href="{{ route('public.partner.status') }}">Cek status pengajuan</a></p>

</div>
