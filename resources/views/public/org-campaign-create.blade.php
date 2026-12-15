@extends('public.layouts.app', ['title' => 'Galang Baru', 'hideBack' => false])

@section('content')
<section class="pha">
    <header class="ph-page-head">
        <h1>Galang Dana Baru</h1>
        <p>Buat draft campaign baru untuk lembaga Anda. Setelah disimpan, Anda dapat melengkapi detail di <a href="{{ route('admin.campaigns.index') }}">Admin Console</a>.</p>
    </header>

    @if (session('success'))
        <div class="ph-panel" style="background:#ecfdf5; border-color:#a7f3d0; color:#065f46; padding:12px 14px; margin-bottom:14px;">
            <strong>{{ session('success') }}</strong>
        </div>
    @endif

    @if ($errors->any())
        <div class="ph-panel" style="background:#fef2f2; border-color:#fecaca; color:#991b1b; padding:12px 14px; margin-bottom:14px;">
            Periksa kembali kolom yang diisi.
        </div>
    @endif

    <section class="ph-panel" style="padding:16px;">
        <form class="ph-form" method="POST" action="{{ route('public.org.campaigns.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="ph-field">
                <label for="organization_id">Lembaga</label>
                <select id="organization_id" name="organization_id" required>
                    @foreach ($organizations as $org)
                        <option value="{{ $org->id }}" @selected(old('organization_id') === $org->id)>{{ $org->name }}</option>
                    @endforeach
                </select>
                @error('organization_id')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="title">Judul campaign</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="190" placeholder="Contoh: Paket Pangan Keluarga">
                @error('title')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="target_amount">Target dana (Rp)</label>
                <input id="target_amount" name="target_amount" type="number" min="10000" value="{{ old('target_amount', 10000000) }}" required>
                @error('target_amount')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="fee_mode">Biaya layanan platform</label>
                <select id="fee_mode" name="fee_mode" required>
                    <option value="organization" @selected(old('fee_mode', 'organization') === 'organization')>Ditanggung lembaga (dipotong saat pencairan)</option>
                    <option value="donor" @selected(old('fee_mode') === 'donor')>Dibebankan ke donatur (ditambahkan saat checkout)</option>
                </select>
                @error('fee_mode')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="deadline_at">Batas waktu (opsional)</label>
                <input id="deadline_at" name="deadline_at" type="date" value="{{ old('deadline_at') }}">
                @error('deadline_at')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="location_label">Lokasi (opsional)</label>
                <input id="location_label" name="location_label" value="{{ old('location_label') }}" maxlength="190" placeholder="Contoh: Jakarta Selatan">
                @error('location_label')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="cover">Gambar cover (opsional)</label>
                <input id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp">
                @error('cover')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="ph-field">
                <label for="description">Cerita / deskripsi campaign</label>
                <textarea id="description" name="description" rows="5" required maxlength="10000" placeholder="Jelaskan tujuan, penerima manfaat, dan rencana penyaluran dana...">{{ old('description') }}</textarea>
                @error('description')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <button class="ph-button" type="submit">Simpan sebagai draft</button>
        </form>
    </section>
</section>
@endsection
