{{-- Daftar Organisasi mengikuti desain Stitch Des 2026. --}}
@php($isRepair = $organization?->isRejected())

<section class="phreg">
    <header class="phreg__topbar">
        <a class="phreg__topbtn" href="{{ route('public.partner') }}" aria-label="Kembali ke informasi mitra">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>{{ $isRepair ? 'Perbaiki Pengajuan' : 'Daftar Organisasi' }}</h1>
        <a class="phreg__topbtn" href="{{ route('public.help') }}" aria-label="Pusat bantuan">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
    </header>

    <div class="phreg__body">
        <div class="phreg__intro">
            <span class="phreg__pill phreg__pill--green">
                <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                <span>Mitra Lembaga &amp; Yayasan</span>
            </span>
            <h2>{{ $isRepair ? 'Perbarui Data Pengajuan Lembaga' : 'Bergabung Sebagai Mitra Kebaikan' }}</h2>
            <p>{{ $isRepair ? 'Perbarui data sesuai catatan reviewer agar pengajuan kembali ditinjau admin.' : 'Daftarkan yayasan atau komunitas Anda untuk mulai menggalang dana secara amanah dan transparan.' }}</p>
        </div>

        <form class="ph-form phreg__form" method="POST" action="{{ route('public.partner.register.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($isRepair)<input type="hidden" name="application_reference" value="{{ $organization->application_reference }}">@endif

            {{-- Kartu Utama (Desain Stitch) --}}
            <div class="phreg__card">
                <div class="phreg__field">
                    <label for="org-name">Nama Organisasi / Yayasan</label>
                    <input id="org-name" name="name" value="{{ old('name', $organization?->name) }}" placeholder="Contoh: Yayasan Peduli Nusantara" required>
                    @error('name')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-type">Jenis Lembaga</label>
                    <span class="ph-select phreg__select">
                        <select id="org-type" name="organization_type" required>
                            <option value="">Pilih jenis lembaga</option>
                            @foreach (['yayasan' => 'Yayasan', 'lembaga_sosial' => 'Lembaga Sosial', 'komunitas' => 'Komunitas', 'organisasi' => 'Organisasi'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('organization_type', $organization?->organization_type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                    </span>
                    @error('organization_type')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-email">Email Organisasi</label>
                    <input id="org-email" type="email" name="email" value="{{ old('email', $organization?->contact_email) }}" autocomplete="email" placeholder="Masukan email organisasi kamu" required>
                    @error('email')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-mobile">Nomor WhatsApp Penanggung Jawab</label>
                    <div class="phreg__phone">
                        <span class="phreg__phone-code">+62</span>
                        <input id="org-mobile" type="tel" name="mobile" value="{{ old('mobile', $organization?->contact_phone) }}" autocomplete="tel" placeholder="81234567890" required>
                    </div>
                    @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-password">Kata Sandi</label>
                    <span class="ph-password phreg__password">
                        <input id="org-password" type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                        <button type="button" data-toggle-password aria-label="Tampilkan password">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        </button>
                    </span>
                    @error('password')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-password-confirm">Konfirmasi Kata Sandi</label>
                    <span class="ph-password phreg__password">
                        <input id="org-password-confirm" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi" required>
                        <button type="button" data-toggle-password aria-label="Tampilkan konfirmasi password">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        </button>
                    </span>
                </div>
            </div>

            {{-- Kartu Data Verifikasi & Alamat Lembaga --}}
            <div class="phreg__card">
                <div class="phreg__card-title">Data Penanggung Jawab &amp; Alamat Lembaga</div>

                <div class="phreg__field">
                    <label for="org-pic">Nama Penanggung Jawab</label>
                    <input id="org-pic" name="responsible_name" value="{{ old('responsible_name', $organization?->responsible_name) }}" autocomplete="name" placeholder="Nama lengkap penanggung jawab" required>
                    @error('responsible_name')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="ph-form__grid">
                    <div class="phreg__field">
                        <label for="partner-province">Provinsi</label>
                        <span class="ph-select phreg__select">
                            <select id="partner-province" name="province" data-cities-url="{{ route('public.partner.locations.cities', ['province' => '__PROVINCE__']) }}" required>
                                <option value="">Pilih provinsi</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province->name }}" data-province-id="{{ $province->id }}" @selected(old('province', $organization?->province) === $province->name)>{{ $province->name }}</option>
                                @endforeach
                            </select>
                            <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                        </span>
                        @error('province')<small class="ph-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="phreg__field">
                        <label for="partner-city">Kabupaten / Kota</label>
                        <span class="ph-select phreg__select">
                            <select id="partner-city" name="city" data-old-city="{{ old('city', $organization?->city) }}" required disabled>
                                <option value="">Pilih provinsi dulu</option>
                            </select>
                            <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                        </span>
                        @error('city')<small class="ph-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="phreg__field">
                    <label for="org-address">Alamat Lengkap</label>
                    <textarea id="org-address" name="address" rows="2" placeholder="Alamat kantor atau sekretariat lembaga" required>{{ old('address', $organization?->address) }}</textarea>
                    @error('address')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="phreg__field">
                    <label for="org-desc">Deskripsi Singkat Lembaga</label>
                    <textarea id="org-desc" name="description" rows="3" placeholder="Ceritakan fokus kegiatan dan penerima manfaat lembaga" required>{{ old('description', $organization?->description) }}</textarea>
                    @error('description')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <details class="phreg__details">
                    <summary>Dokumen Legalitas, Logo &amp; Media Sosial <em>(opsional)</em></summary>
                    <div class="phreg__details-body">
                        <div class="phreg__field">
                            <label for="org-logo">Logo Lembaga</label>
                            <input id="org-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp">
                            <small class="phreg__hint">PNG, JPG, atau WEBP. Maksimal 2 MB.</small>
                            @error('logo')<small class="ph-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="phreg__field">
                            <label for="org-doc">Dokumen Legalitas (SK Kemenkumham / Akta)</label>
                            <input id="org-doc" type="file" name="verification_document" accept="application/pdf,image/png,image/jpeg">
                            <small class="phreg__hint">PDF, PNG, atau JPG. Maksimal 5 MB. Disimpan privat.</small>
                            @error('verification_document')<small class="ph-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="phreg__field">
                            <label for="org-web">Website</label>
                            <input id="org-web" type="url" name="website_url" value="{{ old('website_url', $organization?->website_url) }}" placeholder="https://contoh.org">
                            @error('website_url')<small class="ph-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="phreg__field">
                            <label for="org-ig">Instagram</label>
                            <input id="org-ig" type="url" name="instagram_url" value="{{ old('instagram_url', $organization?->instagram_url) }}" placeholder="https://instagram.com/namalembaga">
                            @error('instagram_url')<small class="ph-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="phreg__field">
                            <label for="org-fb">Facebook</label>
                            <input id="org-fb" type="url" name="facebook_url" value="{{ old('facebook_url', $organization?->facebook_url) }}" placeholder="https://facebook.com/namalembaga">
                            @error('facebook_url')<small class="ph-error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                </details>

                <label class="phreg__terms">
                    <input type="checkbox" name="agree_terms" value="1" @checked(old('agree_terms')) required>
                    <span>Saya menyetujui <a href="{{ route('public.terms') }}">Syarat &amp; Ketentuan</a> serta <a href="{{ route('public.privacy') }}">Kode Etik Penggalangan Dana</a> Salamaid Nusantara.</span>
                </label>
            </div>

            <button class="phreg__submit" type="submit">
                <span>{{ $isRepair ? 'Kirim Perbaikan' : 'Daftar Sebagai Organisasi' }}</span>
                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </form>

        <div class="phreg__divider"><span>atau</span></div>

        <button class="phreg__google" type="button" onclick="document.getElementById('org-google-notice').hidden=false">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
            </svg>
            <span>Daftar dengan Google</span>
        </button>
        <p class="phreg__notice" id="org-google-notice" hidden>Pendaftaran mitra melalui Google segera tersedia. Silakan lengkapi formulir di atas.</p>

        <p class="phreg__footer">Sudah pernah mengajukan? <a href="{{ route('public.partner.status') }}">Cek status pengajuan</a></p>
    </div>
</section>
