@extends('admin.layouts.app', ['title' => 'Banner promo'])

@php
    $audienceLabels = [
        'all' => 'Semua pengunjung',
        'donor' => 'Donatur',
        'organization' => 'Lembaga / Organisasi',
    ];
    $editing = $editingBanner ?? null;
@endphp

@section('content')
    <x-admin.breadcrumb :items="[['label' => 'Banner promo']]" />
    <x-admin.page-header
        title="Banner promo beranda"
        description="Kelola blok ajakan dan gambar banner yang tampil pada beranda publik. Urutan kecil tampil lebih dulu."
    >
        @if ($editing)
            <a class="admin-button admin-button--quiet" href="{{ route('admin.promo-banners.index') }}">Buat banner baru</a>
        @endif
    </x-admin.page-header>

    @if (session('success'))
        <x-admin.toast :message="session('success')" />
    @endif
    @if ($errors->any())
        <div class="admin-alert" style="margin-bottom: 18px; background: var(--admin-coral);">
            <div>
                <strong>Periksa kembali isian banner</strong>
                <p>{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <x-admin.data-table title="Daftar banner" description="{{ $banners->count() }} banner tersimpan.">
        <thead>
            <tr>
                <th>Banner</th>
                <th>Audiens</th>
                <th>Urutan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($banners as $banner)
                <tr>
                    <td>
                        <div class="admin-banner-cell">
                            <span class="admin-banner-thumb">
                                @if ($banner->image_url)
                                    <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy">
                                @else
                                    Tanpa gambar
                                @endif
                            </span>
                            <div>
                                @if ($banner->eyebrow)
                                    <span class="admin-table__secondary" style="margin-top: 0; font-family: 'DM Mono', monospace; text-transform: uppercase;">{{ $banner->eyebrow }}</span>
                                @endif
                                <div class="admin-table__primary">{{ $banner->title ?: 'Banner gambar' }}</div>
                                @if ($banner->body)
                                    <span class="admin-table__secondary">{{ \Illuminate\Support\Str::limit($banner->body, 110) }}</span>
                                @endif
                                @if ($banner->cta_label || $banner->cta_url)
                                    <span class="admin-table__secondary">
                                        Tombol: <strong>{{ $banner->cta_label ?: '—' }}</strong>
                                        @if ($banner->cta_url)
                                            → {{ $banner->cta_url }}
                                        @endif
                                    </span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $audienceLabels[$banner->audience] ?? $banner->audience }}</td>
                    <td>{{ $banner->sort_order }}</td>
                    <td>
                        <x-admin.status-badge
                            :status="$banner->is_active ? 'published' : 'draft'"
                            :label="$banner->is_active ? 'Aktif' : 'Nonaktif'"
                        />
                    </td>
                    <td>
                        <div class="admin-row-actions">
                            <a class="admin-button admin-button--quiet" href="{{ route('admin.promo-banners.index', ['edit' => $banner->id]) }}#form-banner">Ubah</a>
                            <form method="POST" action="{{ route('admin.promo-banners.destroy', $banner) }}" onsubmit="return confirm('Hapus banner ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="admin-button admin-button--danger" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-admin.empty-state
                            title="Belum ada banner"
                            description="Tambahkan banner di bawah agar tampil pada beranda publik."
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    <div style="height: 22px;"></div>

    <form
        id="form-banner"
        class="admin-panel"
        method="POST"
        action="{{ $editing ? route('admin.promo-banners.update', $editing) : route('admin.promo-banners.store') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <div class="admin-panel__header">
            <div>
                <h2>{{ $editing ? 'Ubah banner' : 'Tambah banner' }}</h2>
                <p>{{ $editing ? 'Perbarui teks, gambar latar, atau status tayang banner yang dipilih.' : 'Banner baru langsung tampil di beranda publik bila ditandai aktif.' }}</p>
            </div>
            @if ($editing)
                <x-admin.status-badge status="under_review" label="Mode ubah" />
            @endif
        </div>

        <div class="admin-panel__body admin-settings-grid">
            <div class="admin-field">
                <label for="banner_title">Judul banner</label>
                <input
                    id="banner_title"
                    name="title"
                    value="{{ old('title', $editing?->title) }}"
                    maxlength="120"
                    placeholder="Contoh: Bareng Kamu, Kebaikan Terasa Lebih Ringan"
                >
                <small class="admin-field__hint">Wajib untuk kartu banner teks. Boleh dikosongkan bila mengunggah gambar desain banner siap pakai.</small>
                @error('title')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_eyebrow">Label kecil (opsional)</label>
                <input
                    id="banner_eyebrow"
                    name="eyebrow"
                    value="{{ old('eyebrow', $editing?->eyebrow) }}"
                    maxlength="60"
                    placeholder="Contoh: Amanah Penggalang"
                >
                @error('eyebrow')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field" style="grid-column: 1 / -1;">
                <label for="banner_body">Keterangan singkat (opsional)</label>
                <textarea
                    id="banner_body"
                    name="body"
                    rows="3"
                    maxlength="300"
                    placeholder="Tuliskan ajakan singkat yang tampil di bawah judul banner..."
                >{{ old('body', $editing?->body) }}</textarea>
                @error('body')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_cta_label">Teks tombol (opsional)</label>
                <input
                    id="banner_cta_label"
                    name="cta_label"
                    value="{{ old('cta_label', $editing?->cta_label) }}"
                    maxlength="40"
                    placeholder="Contoh: Mulai Donasi"
                >
                @error('cta_label')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_cta_url">Tautan tombol (opsional)</label>
                <input
                    id="banner_cta_url"
                    name="cta_url"
                    value="{{ old('cta_url', $editing?->cta_url) }}"
                    maxlength="255"
                    placeholder="Contoh: /program atau https://..."
                >
                <small class="admin-field__hint">Gunakan path relatif (mis. <code>/program</code>) atau URL lengkap <code>https://</code>.</small>
                @error('cta_url')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_image">Unggah gambar banner</label>
                <input
                    id="banner_image"
                    name="image"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >
                <small class="admin-field__hint">JPG, PNG, atau WEBP (disarankan 16:9, maks. 4 MB). Bila gambar sudah berisi tulisan desain, kosongkan Label kecil &amp; Keterangan agar gambar tampil penuh tanpa tertimpa teks.</small>
                @error('image')<small class="admin-field__error">{{ $message }}</small>@enderror

                @if ($editing?->image_url)
                    <img class="admin-banner-preview" src="{{ $editing->image_url }}" alt="Pratinjau {{ $editing->title }}" data-banner-preview>
                    <label class="admin-checkbox" style="margin-top: 4px;">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        Hapus gambar banner saat ini
                    </label>
                @else
                    <img class="admin-banner-preview" alt="Pratinjau gambar banner" data-banner-preview hidden>
                @endif
            </div>

            <div class="admin-field">
                <label for="banner_image_url">Atau URL gambar latar (opsional)</label>
                <input
                    id="banner_image_url"
                    name="image_url"
                    value="{{ old('image_url', $editing?->image_url) }}"
                    maxlength="255"
                    placeholder="Kosongkan bila mengunggah file gambar"
                >
                <small class="admin-field__hint">Jika Anda memilih file unggahan di samping, file unggahan tersebut yang akan dipakai.</small>
                @error('image_url')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_audience">Target audiens</label>
                <select id="banner_audience" name="audience" required>
                    @foreach ($audienceLabels as $value => $label)
                        <option value="{{ $value }}" @selected(old('audience', $editing?->audience ?? 'all') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('audience')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field">
                <label for="banner_sort_order">Urutan tampil</label>
                <input
                    id="banner_sort_order"
                    type="number"
                    name="sort_order"
                    value="{{ old('sort_order', $editing?->sort_order ?? 0) }}"
                    min="0"
                    max="999"
                >
                <small class="admin-field__hint">Angka lebih kecil tampil lebih awal pada slider banner.</small>
                @error('sort_order')<small class="admin-field__error">{{ $message }}</small>@enderror
            </div>

            <div class="admin-field" style="grid-column: 1 / -1;">
                <label>Status tayang</label>
                <input type="hidden" name="is_active" value="0">
                <label class="admin-checkbox" for="banner_is_active">
                    <input
                        id="banner_is_active"
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked((bool) old('is_active', $editing ? $editing->is_active : true))
                    >
                    Aktifkan dan tampilkan banner ini pada beranda publik
                </label>
            </div>
        </div>

        <div class="admin-panel__footer">
            <button class="admin-button admin-button--primary" type="submit">
                {{ $editing ? 'Simpan perubahan' : 'Tambah banner' }}
            </button>
            @if ($editing)
                <a class="admin-button admin-button--quiet" href="{{ route('admin.promo-banners.index') }}">Batal</a>
            @endif
        </div>
    </form>

    <script>
        document.getElementById('banner_image')?.addEventListener('change', function (event) {
            const preview = document.querySelector('[data-banner-preview]');
            const file = event.target.files?.[0];
            if (!preview) return;
            if (!file) {
                if (!preview.getAttribute('src')) preview.hidden = true;
                return;
            }
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        });
    </script>
@endsection
