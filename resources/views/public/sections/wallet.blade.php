{{-- Saku Kebaikan. Saldo dan mutasi berasal dari buku besar wallet_entries. --}}
@php
    $labels = [
        'topup' => ['Isi saldo', 'add_circle'],
        'donation' => ['Donasi', 'volunteer_activism'],
        'refund' => ['Pengembalian', 'undo'],
        'withdrawal' => ['Penarikan', 'payments'],
        'withdrawal_fee' => ['Biaya penarikan', 'receipt_long'],
        'adjustment' => ['Penyesuaian', 'tune'],
        'reversal' => ['Koreksi', 'history'],
    ];
    $presets = [50000, 100000, 250000, 500000];
@endphp

<section class="phw">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.account') }}" aria-label="Kembali ke akun">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Saku Kebaikan</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">account_balance_wallet</span></span>
    </header>

    @if (session('status_message'))<p class="ph-note ph-note--success" role="status">{{ session('status_message') }}</p>@endif
    @if (session('status_error'))<p class="ph-note ph-note--error" role="alert">{{ session('status_error') }}</p>@endif

    <section class="ph-wallet">
        <div class="ph-wallet__head">
            <span class="ph-wallet__mark material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>
            <span class="ph-wallet__text">
                <small>Saldo saku</small>
                <strong>Rp {{ number_format($wallet->balance_cached, 0, ',', '.') }}</strong>
            </span>
        </div>
        <p class="ph-wallet__caption">Saldo ini dapat langsung dipakai berdonasi tanpa mengisi ulang data pembayaran.</p>
    </section>

    @if (! $wallet->isSpendable())
        <p class="ph-note ph-note--error">Saku Kebaikan Anda sedang tidak aktif. Hubungi tim Salamaid untuk informasi lebih lanjut.</p>
    @else
        <div class="ph-label"><h2>Isi saldo</h2></div>
        <section class="ph-panel">
            <form class="ph-form" method="POST" action="{{ route('public.wallet.topup') }}">
                @csrf
                <div class="phc-amounts">
                    @foreach ($presets as $preset)
                        <label>
                            <input type="radio" name="amount" value="{{ $preset }}" @checked((int) old('amount', 100000) === $preset)>
                            <span>Rp {{ number_format($preset, 0, ',', '.') }}</span>
                        </label>
                    @endforeach
                </div>
                @error('amount')<small class="ph-error">{{ $message }}</small>@enderror
                <label class="ph-field">
                    <span>Nomor WhatsApp</span>
                    <input type="tel" name="mobile" value="{{ old('mobile', auth()->user()->mobile) }}" placeholder="+62 812..." required>
                </label>
                @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
                <button class="ph-button" type="submit">Lanjutkan pembayaran<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></button>
            </form>
        </section>
    @endif

    <div class="ph-label"><h2>Mutasi saldo</h2></div>
    <section class="ph-panel">
        @forelse ($entries as $entry)
            @php([$label, $icon] = $labels[$entry->type] ?? ['Mutasi', 'swap_horiz'])
            <article class="phw-row">
                <span class="phw-row__icon material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
                <span class="phw-row__text">
                    <b>{{ $label }}</b>
                    <small>{{ $entry->created_at?->translatedFormat('d M Y, H:i') }}</small>
                    @if ($entry->note)<small>{{ $entry->note }}</small>@endif
                </span>
                <span class="phw-row__amount">
                    <b class="{{ $entry->amount < 0 ? 'is-debit' : 'is-credit' }}">
                        {{ $entry->amount < 0 ? '−' : '+' }}Rp {{ number_format(abs($entry->amount), 0, ',', '.') }}
                    </b>
                    <small>Rp {{ number_format($entry->balance_after, 0, ',', '.') }}</small>
                </span>
            </article>
        @empty
            <p class="ph-empty">Belum ada mutasi. Riwayat pengisian dan penggunaan saldo akan tampil di sini.</p>
        @endforelse
    </section>

    {{ $entries->links('public.pagination') }}

</section>
