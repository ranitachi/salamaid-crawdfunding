@extends('admin.layouts.app', ['title' => 'Banner promo'])

@section('content')
    <x-admin.breadcrumb :items="[['label' => 'Banner promo']]" />
    <x-admin.page-header title="Banner promo beranda" description="Blok ajakan pada beranda publik. Urutan kecil tampil lebih dulu." />

    @if (session('success'))<p class="admin-table__secondary">{{ session('success') }}</p>@endif

    <x-admin.data-table title="Banner" description="{{ $banners->count() }} banner tersimpan.">
        <thead><tr><th>Isi</th><th>Audiens</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($banners as $banner)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('admin.promo-banners.update', $banner) }}" style="display:grid; gap:6px;">
                            @csrf @method('PATCH')
                            <input class="admin-field" name="eyebrow" value="{{ $banner->eyebrow }}" placeholder="Label kecil, mis. Amanah Penggalang">
                            <input class="admin-field" name="title" value="{{ $banner->title }}" required placeholder="Judul">
                            <textarea class="admin-field" name="body" rows="2" placeholder="Keterangan">{{ $banner->body }}</textarea>
                            <input class="admin-field" name="cta_label" value="{{ $banner->cta_label }}" placeholder="Teks tombol, mis. Mulai">
                            <input class="admin-field" name="cta_url" value="{{ $banner->cta_url }}" placeholder="Tautan tombol">
                            <input class="admin-field" name="image_url" value="{{ $banner->image_url }}" placeholder="URL gambar latar (opsional)">
                            <div style="display:flex; gap:8px;">
                                <select class="admin-field" name="audience">
                                    @foreach (['all' => 'Semua', 'donor' => 'Donatur', 'organization' => 'Lembaga'] as $value => $label)
                                        <option value="{{ $value }}" @selected($banner->audience === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input class="admin-field" type="number" name="sort_order" value="{{ $banner->sort_order }}" min="0" max="999">
                                <label class="admin-field"><input type="checkbox" name="is_active" value="1" @checked($banner->is_active)> Aktif</label>
                            </div>
                            <button class="admin-button admin-button--primary" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td>{{ ['all' => 'Semua', 'donor' => 'Donatur', 'organization' => 'Lembaga'][$banner->audience] }}</td>
                    <td>{{ $banner->sort_order }}</td>
                    <td><x-admin.status-badge :status="$banner->is_active ? 'published' : 'draft'" /></td>
                    <td>
                        <form method="POST" action="{{ route('admin.promo-banners.destroy', $banner) }}" onsubmit="return confirm('Hapus banner ini?')">
                            @csrf @method('DELETE')
                            <button class="admin-button admin-button--danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-admin.empty-state title="Belum ada banner" description="Tambahkan banner di bawah agar tampil pada beranda publik." /></td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    <div style="height: 20px;"></div>
    <x-admin.data-table title="Tambah banner" description="Banner baru langsung tampil bila ditandai aktif.">
        <tbody>
            <tr>
                <td>
                    <form method="POST" action="{{ route('admin.promo-banners.store') }}" style="display:grid; gap:6px; max-width: 520px;">
                        @csrf
                        <input class="admin-field" name="eyebrow" value="{{ old('eyebrow') }}" placeholder="Label kecil, mis. Amanah Penggalang">
                        <input class="admin-field" name="title" value="{{ old('title') }}" required placeholder="Judul">
                        @error('title')<span class="admin-table__secondary">{{ $message }}</span>@enderror
                        <textarea class="admin-field" name="body" rows="2" placeholder="Keterangan">{{ old('body') }}</textarea>
                        <input class="admin-field" name="cta_label" value="{{ old('cta_label') }}" placeholder="Teks tombol, mis. Mulai">
                        <input class="admin-field" name="cta_url" value="{{ old('cta_url') }}" placeholder="Tautan tombol">
                        <input class="admin-field" name="image_url" value="{{ old('image_url') }}" placeholder="URL gambar latar (opsional)">
                        <div style="display:flex; gap:8px;">
                            <select class="admin-field" name="audience">
                                @foreach (['all' => 'Semua', 'donor' => 'Donatur', 'organization' => 'Lembaga'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('audience') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input class="admin-field" type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" max="999">
                            <label class="admin-field"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                        </div>
                        <button class="admin-button admin-button--primary" type="submit">Tambah banner</button>
                    </form>
                </td>
            </tr>
        </tbody>
    </x-admin.data-table>
@endsection
