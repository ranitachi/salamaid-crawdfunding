{{-- Detail notifikasi mengikuti desain Stitch Des 2026. Isi berasal dari database. --}}
@php
    $data = is_array($notification->data) ? $notification->data : [];
    $kindMap = [
        'payment_success' => ['icon' => 'check_circle', 'tone' => 'success', 'label' => 'Donasi berhasil'],
        'payment_expired' => ['icon' => 'timer_off', 'tone' => 'danger', 'label' => 'Pembayaran kedaluwarsa'],
        'distribution' => ['icon' => 'campaign', 'tone' => 'warning', 'label' => 'Penyaluran terbaru'],
        'impact' => ['icon' => 'menu_book', 'tone' => 'info', 'label' => 'Dampak terlaksana'],
    ];
    $kind = $kindMap[$data['kind'] ?? ''] ?? ['icon' => 'notifications', 'tone' => 'info', 'label' => 'Pembaruan Salamaid'];
@endphp

<section class="phi">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.inbox') }}" aria-label="Kembali ke inbox">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Detail notifikasi</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">notifications</span></span>
    </header>

    <article class="ph-panel phi-detail">
        <span class="phi-card__badge phi-card__badge--{{ $kind['tone'] }}">
            <span class="material-symbols-outlined" aria-hidden="true">{{ $kind['icon'] }}</span>{{ $kind['label'] }}
        </span>
        <h2>{{ $data['title'] ?? 'Pembaruan Salamaid' }}</h2>
        <time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->translatedFormat('d F Y, H:i') }}</time>
        <div class="ph-prose">{!! nl2br(e($data['message'] ?? $data['description'] ?? 'Ada pembaruan untuk Anda.')) !!}</div>

        @if (($data['kind'] ?? '') === 'payment_success')
            <a class="ph-button" href="{{ ! empty($data['donation_id']) ? route('public.receipt', $data['donation_id']) : route('public.donations') }}"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Lihat detail donasi</a>
        @elseif (($data['kind'] ?? '') === 'payment_expired')
            <a class="ph-button" href="{{ ! empty($data['donation_id']) ? route('public.receipt', $data['donation_id']) : route('public.program') }}"><span class="material-symbols-outlined" aria-hidden="true">refresh</span>Ulangi donasi</a>
        @elseif (in_array($data['kind'] ?? '', ['distribution', 'impact'], true))
            <a class="ph-button" href="{{ ! empty($data['campaign_slug']) ? route('public.campaigns.show', $data['campaign_slug']) : route('public.program') }}"><span class="material-symbols-outlined" aria-hidden="true">campaign</span>Lihat kampanye</a>
        @endif
    </article>

</section>
