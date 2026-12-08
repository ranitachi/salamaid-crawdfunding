{{-- Kontak kami mengikuti desain Stitch Des 2026. Kontak berasal dari pengaturan aplikasi. --}}
@php
    $rows = collect([
        ['icon' => 'mail', 'label' => 'Email', 'value' => $brand['contact_email'] ?? null, 'url' => filled($brand['contact_email'] ?? null) ? 'mailto:'.$brand['contact_email'] : null],
        ['icon' => 'phone', 'label' => 'Telepon / WhatsApp', 'value' => $brand['contact_phone'] ?? null, 'url' => filled($brand['contact_phone'] ?? null) ? 'tel:'.preg_replace('/[^0-9+]/', '', $brand['contact_phone']) : null],
        ['icon' => 'location_on', 'label' => 'Alamat', 'value' => collect([$brand['contact_address'] ?? null, $brand['contact_city'] ?? null, $brand['contact_country'] ?? null])->filter()->implode(', '), 'url' => null],
    ])->filter(fn ($row) => filled($row['value']));
@endphp

<article class="phinfo">
    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.user') }}" aria-label="Kembali ke akun"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span></a>
        <h1>Kontak kami</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">support_agent</span></span>
    </header>

    <section class="phinfo-hero">
        <h2>Hubungi {{ $brand['app_name'] ?? 'Salamaid' }}</h2>
        @if (filled($brand['contact_description'] ?? null))<p>{{ $brand['contact_description'] }}</p>@endif
    </section>

    <section class="ph-panel">
        @if ($rows->isNotEmpty())
            <ul class="ph-details ph-details--icons">
                @foreach ($rows as $row)
                    <li>
                        <span class="material-symbols-outlined" aria-hidden="true">{{ $row['icon'] }}</span>
                        <span>
                            <small>{{ $row['label'] }}</small>
                            @if ($row['url'])<a href="{{ $row['url'] }}">{{ $row['value'] }}</a>@else<b>{{ $row['value'] }}</b>@endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="ph-empty">Informasi kontak belum tersedia.</p>
        @endif
    </section>
</article>
