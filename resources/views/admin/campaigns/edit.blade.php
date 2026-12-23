@extends('admin.layouts.app', ['title' => 'Edit Campaign'])

@section('content')
<x-admin.breadcrumb :items="[['label' => 'Campaign', 'url' => route('admin.campaigns.index')], ['label' => $campaign->title, 'url' => route('admin.campaigns.show', $campaign)], ['label' => 'Edit'] ]" />
<x-admin.page-header title="Edit Campaign" :description="$campaign->status === 'published' ? 'Perubahan akan mengembalikan campaign ke antrean review.' : 'Perbarui data campaign.'">
    <a class="admin-button admin-button--quiet" href="{{ route('admin.campaigns.show', $campaign) }}">Kembali</a>
</x-admin.page-header>
<form class="admin-panel" method="POST" action="{{ route('admin.campaigns.update', $campaign) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="admin-panel__body" style="display:grid;gap:16px">
        <div class="admin-field"><label for="organization_id">Lembaga</label><select id="organization_id" name="organization_id" required>@foreach($organizations as $organization)<option value="{{ $organization->id }}" @selected(old('organization_id', $campaign->organization_id) === $organization->id)>{{ $organization->name }}</option>@endforeach</select>@error('organization_id')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror</div>
        <div class="admin-field"><label for="category_id">Kategori</label><select id="category_id" name="category_id"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $campaign->category_id) === $category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <div class="admin-field"><label for="title">Judul campaign</label><input id="title" name="title" value="{{ old('title', $campaign->title) }}" required>@error('title')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror</div>
        <div class="admin-field"><label for="slug">Slug URL</label><input id="slug" name="slug" value="{{ old('slug', $campaign->slug) }}" required>@error('slug')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror</div>
        <div class="admin-field">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <label for="description">Deskripsi</label>
                <label class="admin-button admin-button--quiet" style="min-height:30px;padding:4px 10px;font-size:11px;cursor:pointer;" for="admin-desc-image">
                    <span id="admin-desc-img-label">+ Sisipkan Gambar</span>
                </label>
                <input id="admin-desc-image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" hidden>
            </div>
            <textarea id="description" name="description" rows="7" required>{{ old('description', $campaign->description) }}</textarea>
            <small class="admin-field__hint">Klik <b>+ Sisipkan Gambar</b> untuk mengunggah foto dokumentasi langsung di dalam cerita program (JPG/PNG/WebP, maks. 4 MB).</small>
            <small class="admin-field__error" id="admin-desc-img-error" hidden></small>
            @error('description')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror
        </div>
        <div class="admin-settings-grid"><div class="admin-field"><label for="target_amount">Target dana</label><input id="target_amount" name="target_amount" type="number" min="1" value="{{ old('target_amount', $campaign->target_amount) }}" required></div><div class="admin-field"><label for="deadline_at">Batas waktu</label><input id="deadline_at" name="deadline_at" type="datetime-local" value="{{ old('deadline_at', $campaign->deadline_at?->format('Y-m-d\\TH:i')) }}"></div></div>
        <div class="admin-field">
            <label for="fee_mode">Biaya layanan platform</label>
            <select id="fee_mode" name="fee_mode" required>
                <option value="organization" @selected(old('fee_mode', $campaign->fee_mode) === 'organization')>Ditanggung lembaga — dipotong saat pencairan</option>
                <option value="donor" @selected(old('fee_mode', $campaign->fee_mode) === 'donor')>Dibebankan ke donatur — ditambahkan pada total bayar</option>
            </select>
            <small class="admin-field__hint">Pilih "ditanggung lembaga" bila donatur harus membayar persis nominal yang ia pilih. Pilih "dibebankan ke donatur" bila lembaga harus menerima nominal donasi secara utuh.</small>
            @error('fee_mode')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror
        </div>
        <div class="admin-settings-grid"><div class="admin-field"><label for="location_label">Lokasi</label><input id="location_label" name="location_label" value="{{ old('location_label', $campaign->location_label) }}"></div><div class="admin-field"><label for="cover">Gambar cover</label><input id="cover" name="cover" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small class="admin-field__hint">JPG, PNG, atau WebP. Maksimal 4 MB; gambar akan diperkecil dan dikompres otomatis.</small>@if($campaign->cover_url)<img src="{{ $campaign->cover_url }}" alt="Cover saat ini" style="display:block;width:100%;max-width:280px;max-height:150px;object-fit:cover;border-radius:10px;margin-top:8px">@endif @error('cover')<small class="admin-field__hint" style="color:var(--admin-coral)">{{ $message }}</small>@enderror</div></div>
    </div>
    <div class="admin-panel__footer" style="display:flex;gap:8px"><button class="admin-button admin-button--primary" type="submit">Simpan Perubahan</button><a class="admin-button admin-button--quiet" href="{{ route('admin.campaigns.show', $campaign) }}">Batal</a></div>
</form>
<script>
document.getElementById('admin-desc-image')?.addEventListener('change', async function (event) {
    const file = event.target.files?.[0];
    if (!file) return;
    const label = document.getElementById('admin-desc-img-label');
    const err = document.getElementById('admin-desc-img-error');
    err.hidden = true;
    label.textContent = 'Mengunggah...';
    try {
        const fd = new FormData();
        fd.append('image', file);
        const token = document.querySelector('form input[name="_token"]')?.value || '';
        const res = await fetch('{{ route('admin.campaigns.description-image') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            body: fd
        });
        const data = await res.json();
        if (!res.ok || !data.markdown) throw new Error(data.message || 'Gagal mengunggah gambar.');
        const ta = document.getElementById('description');
        const pos = ta.selectionStart ?? ta.value.length;
        ta.value = ta.value.slice(0, pos) + '\n\n' + data.markdown + '\n\n' + ta.value.slice(pos);
    } catch (e) {
        err.textContent = e.message || 'Gagal mengunggah gambar.';
        err.hidden = false;
    } finally {
        label.textContent = '+ Sisipkan Gambar';
        event.target.value = '';
    }
});
</script>
@endsection
