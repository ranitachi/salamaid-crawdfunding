{{-- Inbox mengikuti desain Stitch Des 2026. Notifikasi dan inisiatif berasal dari database. --}}
@php
    $kindMap = [
        'payment_success' => ['icon' => 'check_circle', 'tone' => 'success', 'label' => 'Donasi berhasil'],
        'payment_expired' => ['icon' => 'timer_off', 'tone' => 'danger', 'label' => 'Batas waktu habis'],
        'distribution' => ['icon' => 'campaign', 'tone' => 'warning', 'label' => 'Penyaluran terbaru'],
        'impact' => ['icon' => 'menu_book', 'tone' => 'info', 'label' => 'Dampak terlaksana'],
    ];
@endphp

<div class="phi">

    <header class="ph-page-head">
        <h1>Inbox</h1>
        <p>Informasi donasi dan perkembangan kebaikan Anda.</p>
    </header>

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif

    <nav class="ph-segment" aria-label="Filter inbox">
        @foreach (['all' => 'Semua', 'donations' => 'Transaksi', 'updates' => 'Kabar program'] as $value => $label)
            <a class="{{ $tab === $value ? 'is-active' : '' }}"
               href="{{ route('public.inbox', ['tab' => $value]) }}"
               @if ($tab === $value) aria-current="page" @endif>
                {{ $label }}@if ($value === 'all' && $unreadCount > 0)<b>{{ $unreadCount }}</b>@endif
            </a>
        @endforeach
    </nav>

    @if ($unreadCount > 0)
        <form class="phi-readall" method="POST" action="{{ route('public.inbox.read-all') }}">
            @csrf
            <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">done_all</span>Tandai semua dibaca</button>
        </form>
    @endif

    <div class="phi-list">
        @forelse ($notifications as $notification)
            @php($data = is_array($notification->data) ? $notification->data : [])
            @php($kind = $kindMap[$data['kind'] ?? ''] ?? ['icon' => 'notifications', 'tone' => 'info', 'label' => 'Pembaruan Salamaid'])
            <article class="phi-card {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <div class="phi-card__head">
                    <span class="phi-card__badge phi-card__badge--{{ $kind['tone'] }}">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $kind['icon'] }}</span>{{ $kind['label'] }}
                    </span>
                    <small>{{ $notification->created_at?->diffForHumans() }}</small>
                </div>
                <a class="phi-card__body" href="{{ route('public.inbox.show', $notification->id) }}">
                    <strong>{{ $data['title'] ?? 'Pembaruan Salamaid' }}</strong>
                    <p>{{ $data['message'] ?? $data['description'] ?? 'Ada pembaruan untuk Anda.' }}</p>
                </a>
                <div class="phi-card__foot">
                    @if (($data['kind'] ?? '') === 'payment_success')
                        <a href="{{ ! empty($data['donation_id']) ? route('public.receipt', $data['donation_id']) : route('public.donations') }}"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Detail donasi</a>
                    @elseif (($data['kind'] ?? '') === 'payment_expired')
                        <a href="{{ ! empty($data['donation_id']) ? route('public.receipt', $data['donation_id']) : route('public.program') }}"><span class="material-symbols-outlined" aria-hidden="true">refresh</span>Ulangi donasi</a>
                    @elseif (in_array($data['kind'] ?? '', ['distribution', 'impact'], true))
                        <a href="{{ ! empty($data['campaign_slug']) ? route('public.campaigns.show', $data['campaign_slug']) : route('public.program') }}"><span class="material-symbols-outlined" aria-hidden="true">visibility</span>Baca laporan lengkap</a>
                    @endif
                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('public.inbox.read', $notification->id) }}">
                            @csrf
                            <button type="submit">Tandai dibaca</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="ph-empty">Belum ada notifikasi. Status donasi dan kabar kampanye akan tampil di sini.</p>
        @endforelse
    </div>

    {{ $notifications->links('public.pagination') }}

    @if ($initiatives->isNotEmpty())
        <section class="ph-section" aria-label="Inisiatif kebaikan terkini">
            <div class="ph-section__head">
                <div><h2>Inisiatif kebaikan terkini</h2><small>Kampanye yang sedang membutuhkan dukungan</small></div>
                <span class="ph-counter">{{ $initiatives->count() }} kampanye</span>
            </div>
            <div class="ph-rail">
                @foreach ($initiatives as $campaign)
                    @include('public.sections.campaign-rail-card', ['campaign' => $campaign])
                @endforeach
            </div>
        </section>
    @endif

</div>
