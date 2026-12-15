{{-- Katalog program mengikuti desain Stitch: Search + Toolbar (Kategori, Urutkan, Filter) + Modal/Bottom Sheet. --}}
@php
    $categoryIconMap = [
        'heart' => 'volunteer_activism',
        'leaf' => 'eco',
        'book-open' => 'school',
        'shield' => 'health_and_safety',
        'trending-up' => 'trending_up',
    ];
    $categoryToneMap = [
        0 => ['bg' => '#fffbeb', 'fg' => '#b45309'],
        1 => ['bg' => '#ecfdf5', 'fg' => '#047857'],
        2 => ['bg' => '#eff6ff', 'fg' => '#1d4ed8'],
        3 => ['bg' => '#eef2ff', 'fg' => '#4338ca'],
        4 => ['bg' => '#fef2f2', 'fg' => '#bc0004'],
    ];
    $selectedCategory = request('category', '');
    $selectedSort = request('sort', 'urgent');
    $selectedStatus = request('status_filter', 'all');
    $selectedOrgTypes = (array) request('org_type', []);
    $selectedRegion = request('region', '');
    $keyword = request('q', '');

    $totalPrograms = $categories->sum('published_campaigns_count') ?: $campaigns->total();
    $hasFilterActive = ($selectedStatus && $selectedStatus !== 'all') || count($selectedOrgTypes) > 0 || filled($selectedRegion);
    $activeFilterCount = (($selectedStatus && $selectedStatus !== 'all') ? 1 : 0) + count($selectedOrgTypes) + (filled($selectedRegion) ? 1 : 0);
@endphp

<div class="phprog">
    <div class="phprog__search-row">
        <form class="phprog__search" method="GET" action="{{ route('public.program') }}" role="search">
            <span class="material-symbols-outlined phprog__search-icon" aria-hidden="true">search</span>
            <input type="search" name="q" value="{{ $keyword }}" data-auto-submit-search placeholder="Cari program donasi, bencana..." aria-label="Cari program donasi atau lembaga">
            @if ($selectedCategory)<input type="hidden" name="category" value="{{ $selectedCategory }}">@endif
            @if (request()->filled('sort'))<input type="hidden" name="sort" value="{{ $selectedSort }}">@endif
            @if ($selectedStatus && $selectedStatus !== 'all')<input type="hidden" name="status_filter" value="{{ $selectedStatus }}">@endif
            @foreach ($selectedOrgTypes as $ot)<input type="hidden" name="org_type[]" value="{{ $ot }}">@endforeach
            @if ($selectedRegion)<input type="hidden" name="region" value="{{ $selectedRegion }}">@endif
        </form>
        <a class="phprog__help" href="{{ route('public.help') }}" aria-label="Bantuan program">
            <span class="material-symbols-outlined" aria-hidden="true">help_outline</span>
        </a>
    </div>

    <div class="phprog__toolbar" role="toolbar" aria-label="Pengaturan daftar program">
        <button type="button" class="phprog__tool" onclick="phProgOpenSheet('sheet-category')">
            <span class="material-symbols-outlined" aria-hidden="true">tune</span>
            <span>Kategori</span>
            @if (filled($selectedCategory))<span class="phprog__dot" aria-label="Kategori aktif"></span>@endif
        </button>
        <button type="button" class="phprog__tool" onclick="phProgOpenSheet('sheet-sort')">
            <span class="material-symbols-outlined" aria-hidden="true">swap_vert</span>
            <span>Urutkan</span>
            @if (request()->filled('sort'))<span class="phprog__dot" aria-label="Urutan aktif"></span>@endif
        </button>
        <button type="button" class="phprog__tool" onclick="phProgOpenSheet('sheet-filter')">
            <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
            <span>Filter</span>
            @if ($hasFilterActive)<span class="phprog__dot" aria-label="Filter aktif"></span>@endif
        </button>
    </div>

    <div class="phprog__feed">
        <div class="public-program-feed ph-feed">
            @forelse ($campaigns as $campaign)
                @include('public.sections.campaign-list-card', ['campaign' => $campaign])
            @empty
                <div class="ph-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
                    <p>Belum ada program yang cocok dengan filter tersebut.</p>
                    <a class="ph-button ph-button--ghost" href="{{ route('public.program') }}">Reset semua filter</a>
                </div>
            @endforelse
        </div>
        @if ($campaigns->hasMorePages())
            <p class="ph-more">
                <a class="ph-button ph-button--ghost" href="{{ $campaigns->nextPageUrl() }}">Muat program lainnya</a>
            </p>
        @endif
    </div>
</div>

{{-- Modal 1: Pilih Kategori --}}
<div class="phsheet" id="sheet-category" hidden>
    <div class="phsheet__backdrop" onclick="phProgCloseAll()"></div>
    <div class="phsheet__dialog phsheet__dialog--center" role="dialog" aria-modal="true" aria-labelledby="sheet-category-title">
        <div class="phsheet__head">
            <div class="phsheet__title-wrap">
                <span class="material-symbols-outlined phsheet__head-icon" aria-hidden="true">category</span>
                <h2 id="sheet-category-title">Pilih Kategori</h2>
            </div>
            <button type="button" class="phsheet__close" onclick="phProgCloseAll()" aria-label="Tutup">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="GET" action="{{ route('public.program') }}" class="phsheet__form">
            @if ($keyword)<input type="hidden" name="q" value="{{ $keyword }}">@endif
            @if (request()->filled('sort'))<input type="hidden" name="sort" value="{{ $selectedSort }}">@endif
            @if ($selectedStatus && $selectedStatus !== 'all')<input type="hidden" name="status_filter" value="{{ $selectedStatus }}">@endif
            @foreach ($selectedOrgTypes as $ot)<input type="hidden" name="org_type[]" value="{{ $ot }}">@endforeach
            @if ($selectedRegion)<input type="hidden" name="region" value="{{ $selectedRegion }}">@endif

            <div class="phsheet__cat-list">
                <label class="phsheet__cat-item {{ blank($selectedCategory) ? 'is-selected' : '' }}">
                    <input type="radio" name="category" value="" @checked(blank($selectedCategory)) onchange="phProgSyncRadioCards(this)">
                    <span class="phsheet__cat-icon" style="background:#ef4444;color:#fff;">
                        <span class="material-symbols-outlined" aria-hidden="true">grid_view</span>
                    </span>
                    <span class="phsheet__cat-meta">
                        <b>Semua Kategori</b>
                        <small>{{ $totalPrograms }} Program</small>
                    </span>
                    <span class="phsheet__radio-ui"></span>
                </label>

                @foreach ($categories as $idx => $category)
                    @php
                        $tone = $categoryToneMap[$idx % 5];
                        $isCat = $selectedCategory === $category->slug;
                    @endphp
                    <label class="phsheet__cat-item {{ $isCat ? 'is-selected' : '' }}">
                        <input type="radio" name="category" value="{{ $category->slug }}" @checked($isCat) onchange="phProgSyncRadioCards(this)">
                        <span class="phsheet__cat-icon" style="background:{{ $tone['bg'] }};color:{{ $tone['fg'] }};">
                            <span class="material-symbols-outlined" aria-hidden="true">{{ $categoryIconMap[$category->icon] ?? ($category->icon ?: 'category') }}</span>
                        </span>
                        <span class="phsheet__cat-meta">
                            <b>{{ $category->name }}</b>
                            <small>{{ $category->published_campaigns_count ?? 0 }} Program</small>
                        </span>
                        <span class="phsheet__radio-ui"></span>
                    </label>
                @endforeach
            </div>

            <div class="phsheet__foot">
                <button type="submit" class="phsheet__btn-primary">Terapkan Kategori</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 2: Urutkan Program --}}
<div class="phsheet" id="sheet-sort" hidden>
    <div class="phsheet__backdrop" onclick="phProgCloseAll()"></div>
    <div class="phsheet__dialog phsheet__dialog--bottom" role="dialog" aria-modal="true" aria-labelledby="sheet-sort-title">
        <div class="phsheet__handle"></div>
        <div class="phsheet__head">
            <h2 id="sheet-sort-title">Urutkan Program</h2>
            <button type="button" class="phsheet__close" onclick="phProgCloseAll()" aria-label="Tutup">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <form method="GET" action="{{ route('public.program') }}" class="phsheet__form">
            @if ($keyword)<input type="hidden" name="q" value="{{ $keyword }}">@endif
            @if ($selectedCategory)<input type="hidden" name="category" value="{{ $selectedCategory }}">@endif
            @if ($selectedStatus && $selectedStatus !== 'all')<input type="hidden" name="status_filter" value="{{ $selectedStatus }}">@endif
            @foreach ($selectedOrgTypes as $ot)<input type="hidden" name="org_type[]" value="{{ $ot }}">@endforeach
            @if ($selectedRegion)<input type="hidden" name="region" value="{{ $selectedRegion }}">@endif

            @php
                $sortOptions = [
                    ['value' => 'urgent', 'label' => 'Paling Mendesak', 'badge' => 'Rekomendasi'],
                    ['value' => 'latest', 'label' => 'Baru Ditambahkan', 'badge' => null],
                    ['value' => 'most_collected', 'label' => 'Donasi Terkumpul Paling Banyak', 'badge' => null],
                    ['value' => 'near_target', 'label' => 'Hampir Memenuhi Target', 'badge' => null],
                    ['value' => 'ending_soon', 'label' => 'Sisa Hari Paling Sedikit', 'badge' => null],
                ];
            @endphp
            <div class="phsheet__sort-list">
                @foreach ($sortOptions as $opt)
                    <label class="phsheet__sort-item">
                        <input type="radio" name="sort" value="{{ $opt['value'] }}" @checked($selectedSort === $opt['value'])>
                        <span class="phsheet__sort-label">
                            <span>{{ $opt['label'] }}</span>
                            @if ($opt['badge'])<span class="phsheet__rec-badge">{{ $opt['badge'] }}</span>@endif
                        </span>
                        <span class="phsheet__sort-radio"></span>
                    </label>
                @endforeach
            </div>

            <div class="phsheet__foot phsheet__foot--split">
                <button type="button" class="phsheet__btn-ghost" onclick="phProgCloseAll()">Batal</button>
                <button type="submit" class="phsheet__btn-primary">Terapkan Urutan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 3: Filter Program Kebaikan --}}
<div class="phsheet" id="sheet-filter" hidden>
    <div class="phsheet__backdrop" onclick="phProgCloseAll()"></div>
    <div class="phsheet__dialog phsheet__dialog--bottom" role="dialog" aria-modal="true" aria-labelledby="sheet-filter-title">
        <div class="phsheet__handle"></div>
        <div class="phsheet__head">
            <div class="phsheet__title-wrap">
                <span class="material-symbols-outlined phsheet__head-icon" aria-hidden="true">filter_alt</span>
                <h2 id="sheet-filter-title">Filter Program Kebaikan</h2>
            </div>
            <button type="button" class="phsheet__reset" onclick="phProgResetFilterForm()">Reset Semua</button>
        </div>

        <form method="GET" action="{{ route('public.program') }}" class="phsheet__form" id="phprog-filter-form">
            @if ($keyword)<input type="hidden" name="q" value="{{ $keyword }}">@endif
            @if ($selectedCategory)<input type="hidden" name="category" value="{{ $selectedCategory }}">@endif
            @if (request()->filled('sort'))<input type="hidden" name="sort" value="{{ $selectedSort }}">@endif

            <div class="phsheet__section">
                <h3>STATUS KAMPANYE</h3>
                <div class="phsheet__chips">
                    @foreach (['all' => 'Semua', 'urgent' => 'Mendesak', 'routine' => 'Program Rutin', 'almost_done' => 'Hampir Selesai'] as $val => $lbl)
                        <label class="phsheet__chip {{ $selectedStatus === $val ? 'is-active' : '' }}">
                            <input type="radio" name="status_filter" value="{{ $val }}" @checked($selectedStatus === $val) onchange="phProgSyncFilterChips(this)">
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="phsheet__section">
                <h3>TIPE PENYELENGGARA</h3>
                <div class="phsheet__checks">
                    @foreach (['yayasan' => 'Yayasan / Lembaga Terverifikasi', 'mitra' => 'Mitra Resmi Salamaid', 'komunitas' => 'Komunitas Daerah'] as $val => $lbl)
                        <label class="phsheet__check">
                            <input type="checkbox" name="org_type[]" value="{{ $val }}" @checked(in_array($val, $selectedOrgTypes, true)) onchange="phProgUpdateFilterCount()">
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="phsheet__section">
                <h3>PENERIMA MANFAAT WILAYAH</h3>
                <div class="phsheet__chips">
                    @foreach (['' => 'Seluruh Indonesia', 'jawa' => 'Pulau Jawa', 'sumatera' => 'Sumatera', 'timur' => 'Indonesia Timur / 3T'] as $val => $lbl)
                        <label class="phsheet__chip {{ $selectedRegion === $val ? 'is-active' : '' }}">
                            <input type="radio" name="region" value="{{ $val }}" @checked($selectedRegion === $val) onchange="phProgSyncFilterChips(this)">
                            <span>{{ $lbl }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="phsheet__foot phsheet__foot--split">
                <a class="phsheet__btn-ghost" href="{{ route('public.program', array_filter(['q' => $keyword, 'category' => $selectedCategory])) }}">Hapus Filter</a>
                <button type="submit" class="phsheet__btn-primary" id="phprog-apply-filter">
                    Terapkan{{ $activeFilterCount > 0 ? ' ('.$activeFilterCount.' Filter)' : '' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function phProgOpenSheet(id) {
    phProgCloseAll();
    var el = document.getElementById(id);
    if (el) {
        el.hidden = false;
        document.body.style.overflow = 'hidden';
    }
}

function phProgCloseAll() {
    document.querySelectorAll('.phsheet').forEach(function (el) {
        el.hidden = true;
    });
    document.body.style.overflow = '';
}

function phProgSyncRadioCards(input) {
    var list = input.closest('.phsheet__cat-list');
    if (!list) return;
    list.querySelectorAll('.phsheet__cat-item').forEach(function (item) {
        item.classList.remove('is-selected');
    });
    var card = input.closest('.phsheet__cat-item');
    if (card) card.classList.add('is-selected');
}

function phProgSyncFilterChips(input) {
    var group = input.closest('.phsheet__chips');
    if (!group) return;
    group.querySelectorAll('.phsheet__chip').forEach(function (chip) {
        chip.classList.remove('is-active');
    });
    var current = input.closest('.phsheet__chip');
    if (current) current.classList.add('is-active');
    phProgUpdateFilterCount();
}

function phProgUpdateFilterCount() {
    var form = document.getElementById('phprog-filter-form');
    var btn = document.getElementById('phprog-apply-filter');
    if (!form || !btn) return;
    var count = 0;
    var status = form.querySelector('input[name="status_filter"]:checked');
    if (status && status.value !== 'all') count++;
    count += form.querySelectorAll('input[name="org_type[]"]:checked').length;
    var region = form.querySelector('input[name="region"]:checked');
    if (region && region.value !== '') count++;
    btn.textContent = count > 0 ? 'Terapkan (' + count + ' Filter)' : 'Terapkan';
}

function phProgResetFilterForm() {
    var form = document.getElementById('phprog-filter-form');
    if (!form) return;
    var statusAll = form.querySelector('input[name="status_filter"][value="all"]');
    if (statusAll) {
        statusAll.checked = true;
        phProgSyncFilterChips(statusAll);
    }
    form.querySelectorAll('input[name="org_type[]"]').forEach(function (cb) { cb.checked = false; });
    var regionAll = form.querySelector('input[name="region"][value=""]');
    if (regionAll) {
        regionAll.checked = true;
        phProgSyncFilterChips(regionAll);
    }
    phProgUpdateFilterCount();
}
</script>
