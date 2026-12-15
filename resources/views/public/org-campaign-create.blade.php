@extends('public.layouts.app', ['title' => 'Buat Program Baru', 'hideBack' => false])

@section('content')
@php
    $selectedCategoryId = old('category_id', $draft?->category_id);
    $selectedCategory = $categories->firstWhere('id', $selectedCategoryId);
    $titleVal = old('title', $draft?->title ?? '');
    $descVal = old('description', $draft?->description ?? '');
@endphp
<section class="phorg phorg--create">
    <header class="phorg__topbar">
        <a class="phorg__back" href="{{ route('public.org.campaigns.index') }}" aria-label="Kembali ke riwayat galang dana">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <div class="phorg__topbar-text">
            <h1>Buat Program Baru</h1>
            <small>Langkah 1 dari 3 · Detail &amp; Target Program</small>
        </div>
    </header>

    {{-- Stepper Header --}}
    <div class="phorg__stepper">
        <div class="phorg__stepper-meta">
            <span class="phorg__stepper-status">
                <span class="material-symbols-outlined" aria-hidden="true">cloud_done</span>
                <span>{{ $draft ? 'Melanjutkan draf tersimpan' : 'Draf baru' }}</span>
            </span>
            <span class="phorg__stepper-step">Langkah 1 / 3</span>
        </div>
        <div class="phorg__stepper-bars">
            <span class="is-active"></span>
            <span></span>
            <span></span>
        </div>
    </div>

    <div class="phorg__body">
        @if ($errors->any())
            <div class="phorg__alert-error" role="alert">
                <strong>Periksa kembali data yang diisi:</strong>
                <ul>
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Identitas Lembaga --}}
        <div class="phorg__org-badge">
            <span class="phorg__org-avatar"><span class="material-symbols-outlined" aria-hidden="true">mosque</span></span>
            <div>
                <div class="phorg__org-name-row">
                    <b>{{ $organization->name }}</b>
                    <span class="phorg__verified-mini"><span class="material-symbols-outlined" aria-hidden="true">verified</span> Terverifikasi</span>
                </div>
                <small>{{ ucfirst($organization->organization_type ?: 'Lembaga Mitra') }}</small>
            </div>
        </div>

        <form method="POST" action="{{ route('public.org.campaigns.store') }}" enctype="multipart/form-data" id="org-campaign-form" class="phorg__form">
            @csrf
            @if ($draft)<input type="hidden" name="draft_id" value="{{ $draft->id }}">@endif
            <input type="hidden" name="organization_id" value="{{ old('organization_id', $draft?->organization_id ?? $organization->id) }}">
            <input type="hidden" name="category_id" id="input-category-id" value="{{ $selectedCategoryId }}">

            {{-- Section 1: Foto & Banner Utama --}}
            <div class="phorg__card">
                <div class="phorg__card-head">
                    <h3>Foto &amp; Banner Utama <span class="phorg__req">*</span></h3>
                    <small>Rasio 16:9</small>
                </div>
                <div class="phorg__cover-box">
                    <img id="cover-preview-img" src="{{ $draft?->cover_url ?: '/images/demo/paket-pangan-keluarga.png' }}" alt="Preview sampul program">
                    <label class="phorg__cover-btn" for="input-cover">
                        <span class="material-symbols-outlined" aria-hidden="true">photo_camera</span>
                        <span>Ganti Foto</span>
                    </label>
                    <input type="file" id="input-cover" name="cover" accept=".jpg,.jpeg,.png,.webp" hidden onchange="phOrgPreviewCover(this)">
                    <div class="phorg__cover-caption" id="cover-file-label">
                        {{ $draft?->cover_url ? 'Foto sampul tersimpan' : 'Pilih foto utama program (JPG/PNG/WEBP, maks 4 MB)' }}
                    </div>
                </div>
                <div class="phorg__tip">
                    <span class="material-symbols-outlined" aria-hidden="true">tips_and_updates</span>
                    <p><b>Tips Salamaid:</b> Gunakan foto asli beresolusi tinggi yang memperlihatkan kondisi riil penerima manfaat secara bermartabat.</p>
                </div>
            </div>

            {{-- Section 2: Informasi Dasar Program --}}
            <div class="phorg__card">
                <h3>Informasi Dasar Program</h3>
                <div class="ph-field">
                    <div class="phorg__field-top">
                        <label for="input-title">Judul Penggalangan Dana <span class="phorg__req">*</span></label>
                        <small id="title-char-count">{{ mb_strlen($titleVal) }}/190</small>
                    </div>
                    <input id="input-title" name="title" value="{{ $titleVal }}" required maxlength="190" placeholder="Tuliskan judul program aksi..." oninput="document.getElementById('title-char-count').textContent=this.value.length+'/190'">
                    @error('title')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="ph-field">
                    <label>Kategori Program <span class="phorg__req">*</span></label>
                    <button type="button" class="phorg__cat-picker" onclick="document.getElementById('modal-org-kategori').hidden=false">
                        <span class="phorg__cat-picker-icon"><span class="material-symbols-outlined" aria-hidden="true">category</span></span>
                        <span class="phorg__cat-picker-text">
                            <b id="selected-category-name">{{ $selectedCategory?->name ?? 'Pilih Kategori Program' }}</b>
                            <small>Klik untuk memilih kategori</small>
                        </span>
                        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                    </button>
                    @error('category_id')<small class="ph-error">{{ $message }}</small>@enderror
                </div>
            </div>

            {{-- Section 3: Target Dana & Durasi --}}
            <div class="phorg__card">
                <h3>Target Dana &amp; Durasi</h3>
                <div class="ph-field">
                    <label for="input-target">Target Dana Dibutuhkan (Rp) <span class="phorg__req">*</span></label>
                    <div class="phorg__money-input">
                        <span>Rp</span>
                        <input id="input-target" name="target_amount" type="number" min="10000" value="{{ old('target_amount', $draft?->target_amount ?? 15000000) }}" required>
                    </div>
                    @error('target_amount')<small class="ph-error">{{ $message }}</small>@enderror
                </div>

                <div class="ph-field">
                    <label for="input-fee-mode">Biaya Layanan Platform</label>
                    <select id="input-fee-mode" name="fee_mode" required>
                        <option value="organization" @selected(old('fee_mode', $draft?->fee_mode ?? 'organization') === 'organization')>Ditanggung lembaga (dipotong saat pencairan)</option>
                        <option value="donor" @selected(old('fee_mode', $draft?->fee_mode) === 'donor')>Dibebankan ke donatur (ditambahkan saat checkout)</option>
                    </select>
                </div>

                <div class="ph-field">
                    <label for="input-deadline">Batas Waktu Penggalangan (opsional)</label>
                    <input id="input-deadline" name="deadline_at" type="date" value="{{ old('deadline_at', $draft?->deadline_at?->format('Y-m-d')) }}">
                </div>

                <div class="ph-field">
                    <label for="input-location">Lokasi Penyaluran (opsional)</label>
                    <input id="input-location" name="location_label" value="{{ old('location_label', $draft?->location_label) }}" maxlength="190" placeholder="Contoh: Tasikmalaya, Jawa Barat">
                </div>
            </div>

            {{-- Section 4: Cerita & Latar Belakang --}}
            <div class="phorg__card">
                <div class="phorg__card-head">
                    <h3>Cerita &amp; Latar Belakang <span class="phorg__req">*</span></h3>
                    <small id="desc-word-count">{{ str_word_count(strip_tags($descVal)) }} Kata</small>
                </div>
                <div class="ph-field">
                    <textarea id="input-description" name="description" rows="6" required maxlength="10000" placeholder="Jelaskan latar belakang, penerima manfaat, dan rencana penyaluran dana..." oninput="document.getElementById('desc-word-count').textContent=(this.value.trim()?this.value.trim().split(/\s+/).length:0)+' Kata'">{{ $descVal }}</textarea>
                    @error('description')<small class="ph-error">{{ $message }}</small>@enderror
                </div>
            </div>

            {{-- Section 5: Kode Etik --}}
            <div class="phorg__card">
                <label class="phorg__agree">
                    <input type="checkbox" name="agree_terms" value="1" @checked(old('agree_terms', $draft ? true : false)) required>
                    <span>Saya bertindak atas nama lembaga yang sah, menyetujui <b>Ketentuan &amp; Kode Etik Galang Dana Salamaid</b>, dan berkomitmen mengunggah laporan penyaluran (SPJ) berkala.</span>
                </label>
                @error('agree_terms')<small class="ph-error">{{ $message }}</small>@enderror
            </div>

            <div class="phorg__sticky-bar">
                <button type="submit" class="phorg__btn-primary">
                    <span>Lanjutkan ke Pratinjau</span>
                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                </button>
            </div>
        </form>
    </div>
</section>

{{-- Modal Pilih Kategori Program --}}
<div class="phsheet" id="modal-org-kategori" hidden>
    <div class="phsheet__backdrop" onclick="document.getElementById('modal-org-kategori').hidden=true"></div>
    <div class="phsheet__dialog phsheet__dialog--center" role="dialog" aria-modal="true" aria-labelledby="org-cat-modal-title">
        <div class="phsheet__head">
            <div class="phsheet__title-wrap">
                <span class="material-symbols-outlined phsheet__head-icon" aria-hidden="true">category</span>
                <h2 id="org-cat-modal-title">Pilih Kategori Program</h2>
            </div>
            <button type="button" class="phsheet__close" onclick="document.getElementById('modal-org-kategori').hidden=true" aria-label="Tutup">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <div class="phsheet__cat-list" id="org-cat-list">
            @foreach ($categories as $cat)
                <button type="button" class="phsheet__cat-item {{ $selectedCategoryId === $cat->id ? 'is-selected' : '' }}" onclick="phOrgPickCategory('{{ $cat->id }}', '{{ e($cat->name) }}', this)">
                    <span class="phsheet__cat-icon" style="background:#fef2f2;color:#bc0004;">
                        <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                    </span>
                    <span class="phsheet__cat-meta" style="text-align:left;">
                        <b>{{ $cat->name }}</b>
                        <small>{{ $cat->published_campaigns_count ?? 0 }} Program Aktif</small>
                    </span>
                    <span class="phsheet__radio-ui"></span>
                </button>
            @endforeach
        </div>

        <div class="phsheet__foot">
            <button type="button" class="phsheet__btn-primary" onclick="document.getElementById('modal-org-kategori').hidden=true">Terapkan Kategori</button>
        </div>
    </div>
</div>

<script>
function phOrgPreviewCover(input) {
    if (!input.files || !input.files[0]) return;
    var file = input.files[0];
    document.getElementById('cover-file-label').textContent = file.name;
    var reader = new FileReader();
    reader.onload = function (e) {
        document.getElementById('cover-preview-img').src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function phOrgPickCategory(id, name, btn) {
    document.getElementById('input-category-id').value = id;
    document.getElementById('selected-category-name').textContent = name;
    document.querySelectorAll('#org-cat-list .phsheet__cat-item').forEach(function (el) {
        el.classList.remove('is-selected');
    });
    btn.classList.add('is-selected');
}
</script>
@endsection
