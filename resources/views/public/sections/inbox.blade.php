{{-- Inbox mengikuti desain Stitch Des 2026: notifikasi pengajuan, pencairan, implementasi, kabar program, dan transaksi. --}}
@php
    $feedItems = $feedItems ?? collect();
    $initialFilter = match ($tab ?? 'all') {
        'donations' => 'transaksi',
        'updates' => 'program',
        'submissions' => 'pengajuan',
        default => 'all',
    };
    $countAll = $feedItems->count();
    $countProgram = $feedItems->where('category', 'program')->count();
    $countTransaksi = $feedItems->where('category', 'transaksi')->count();
    $countPengajuan = $feedItems->where('category', 'pengajuan')->count();
@endphp

<section class="phinbox">
    <header class="phinbox__head">
        <div class="phinbox__head-left">
            <span class="phinbox__head-icon"><span class="material-symbols-outlined" aria-hidden="true">mail</span></span>
            <h1>Inbox</h1>
        </div>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('public.inbox.read-all') }}">
                @csrf
                <button type="submit" class="phinbox__readall">
                    <span class="material-symbols-outlined" aria-hidden="true">done_all</span>
                    <span>Tandai dibaca</span>
                </button>
            </form>
        @endif
    </header>

    @if (session('status_message'))
        <p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>
    @endif

    {{-- Banner Utama --}}
    <div class="phinbox__hero">
        <span class="phinbox__hero-icon"><span class="material-symbols-outlined" aria-hidden="true">mark_email_unread</span></span>
        <div class="phinbox__hero-copy">
            <span class="phinbox__hero-eyebrow">
                <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                KABAR &amp; PEMBARUAN AMANAH
            </span>
            <h2>Ingin dapat kabar terbaru dari yang kamu bantu?</h2>
            <p>Pantau perkembangan pengajuan, pencairan, implementasi penyaluran dana, serta transaksi kebaikan Anda secara transparan.</p>
            <a class="phinbox__hero-btn" href="{{ route('public.account') }}">
                <span class="material-symbols-outlined" aria-hidden="true">notifications_active</span>
                <span>Atur Notifikasi &amp; Profil</span>
            </a>
        </div>
    </div>

    {{-- Filter Pills --}}
    <div class="phinbox__filters" role="tablist" aria-label="Filter inbox">
        <button type="button" class="phinbox__pill {{ $initialFilter === 'all' ? 'is-active' : '' }}" onclick="phInboxFilter('all', this)">
            <span>Semua</span>
            <b>{{ $countAll }}</b>
        </button>
        <button type="button" class="phinbox__pill {{ $initialFilter === 'program' ? 'is-active' : '' }}" onclick="phInboxFilter('program', this)">
            <span>Kabar Program</span>
            <b>{{ $countProgram }}</b>
        </button>
        <button type="button" class="phinbox__pill {{ $initialFilter === 'transaksi' ? 'is-active' : '' }}" onclick="phInboxFilter('transaksi', this)">
            <span>Transaksi</span>
            <b>{{ $countTransaksi }}</b>
        </button>
        <button type="button" class="phinbox__pill {{ $initialFilter === 'pengajuan' ? 'is-active' : '' }}" onclick="phInboxFilter('pengajuan', this)">
            <span>Pengajuan &amp; Pencairan</span>
            <b>{{ $countPengajuan }}</b>
        </button>
    </div>

    {{-- Daftar Notifikasi & Kabar Terkini --}}
    <div class="phinbox__list" id="phinbox-list">
        @forelse ($feedItems as $item)
            @php($visible = $initialFilter === 'all' || $item['category'] === $initialFilter)
            <article class="phinbox__card {{ ($item['unread'] ?? false) ? 'is-unread' : '' }}" data-category="{{ $item['category'] }}" @if (! $visible) style="display:none;" @endif>
                <div class="phinbox__card-top">
                    <span class="phinbox__badge phinbox__badge--{{ $item['tone'] }}">
                        @if ($item['pulse'])<span class="phinbox__pulse"></span>@endif
                        <span>{{ $item['badge'] }}</span>
                    </span>
                    <small>{{ $item['time'] }}</small>
                </div>

                <h3>{{ $item['title'] }}</h3>
                @if (filled($item['subtitle']))
                    <p class="phinbox__sub">
                        <span class="material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
                        <span>{{ $item['subtitle'] }}</span>
                    </p>
                @endif

                @if (filled($item['image']))
                    <div class="phinbox__media">
                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                        <span class="phinbox__media-cap">
                            <span class="material-symbols-outlined" aria-hidden="true">photo_camera</span>
                            <span>Dokumentasi Salamaid</span>
                        </span>
                    </div>
                @endif

                @if (filled($item['body']))
                    <p class="phinbox__body">{{ $item['body'] }}</p>
                @endif

                <div class="phinbox__card-foot">
                    <a class="phinbox__link" href="{{ $item['action_url'] }}">
                        <span>{{ $item['action_label'] }}</span>
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </a>
                    @if (! empty($item['unread']) && ! empty($item['notification_id']))
                        <form method="POST" action="{{ route('public.inbox.read', $item['notification_id']) }}">
                            @csrf
                            <button type="submit" class="phinbox__mark-btn">Tandai dibaca</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="ph-empty">Belum ada notifikasi. Aktivitas pengajuan, pencairan, implementasi, dan transaksi akan tampil di sini.</p>
        @endforelse
    </div>

    {{-- Tautan Bantuan --}}
    <div class="phinbox__cs">
        <div class="phinbox__cs-left">
            <span class="phinbox__cs-icon"><span class="material-symbols-outlined" aria-hidden="true">support_agent</span></span>
            <div>
                <b>Punya pertanyaan seputar program?</b>
                <small>Layanan Mustahik &amp; Donatur siap sedia</small>
            </div>
        </div>
        <a class="phinbox__cs-btn" href="{{ route('public.help') }}">
            <span>Tanya CS</span>
            <span class="material-symbols-outlined" aria-hidden="true">chat</span>
        </a>
    </div>
</section>

<script>
function phInboxFilter(cat, btn) {
    document.querySelectorAll('.phinbox__pill').forEach(function (b) { b.classList.remove('is-active'); });
    btn.classList.add('is-active');
    document.querySelectorAll('#phinbox-list .phinbox__card').forEach(function (card) {
        card.style.display = (cat === 'all' || card.dataset.category === cat) ? 'flex' : 'none';
    });
}
</script>
