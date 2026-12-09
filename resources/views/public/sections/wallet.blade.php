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
                <small>Saldo tersedia</small>
                <strong>Rp {{ number_format($available, 0, ',', '.') }}</strong>
            </span>
        </div>
        @if ($reserved > 0)
            <p class="ph-wallet__caption">
                Rp {{ number_format($reserved, 0, ',', '.') }} sedang ditahan untuk penarikan yang diproses.
                Saldo total Rp {{ number_format($wallet->balance_cached, 0, ',', '.') }}.
            </p>
        @else
            <p class="ph-wallet__caption">Saldo ini dapat langsung dipakai berdonasi tanpa mengisi ulang data pembayaran.</p>
        @endif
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

    <div class="ph-label">
        <h2>Rekening penarikan</h2>
        <span>{{ $accounts->count() }} rekening</span>
    </div>
    <section class="ph-panel">
        @forelse ($accounts as $account)
            <article class="phw-row">
                <span class="phw-row__icon material-symbols-outlined" aria-hidden="true">account_balance</span>
                <span class="phw-row__text">
                    <b>{{ $account->bank_name }} · {{ $account->maskedNumber() }}</b>
                    <small>{{ $account->account_name }}</small>
                    @if ($account->rejection_reason)<small>{{ $account->rejection_reason }}</small>@endif
                </span>
                <span class="ph-panel__pill">{{ $account->isVerified() ? 'Terverifikasi' : 'Menunggu' }}</span>
            </article>
        @empty
            <p class="ph-empty">Belum ada rekening. Tambahkan rekening atas nama Anda sendiri untuk menarik saldo.</p>
        @endforelse

        <form class="ph-form" method="POST" action="{{ route('public.wallet.bank-accounts.store') }}">
            @csrf
            <div class="ph-form__grid">
                <label class="ph-field"><span>Nama bank <i>*</i></span><input name="bank_name" value="{{ old('bank_name') }}" placeholder="Contoh: BCA" required></label>
                <label class="ph-field"><span>Kode bank <i>*</i></span><input name="bank_code" value="{{ old('bank_code') }}" placeholder="Contoh: 014" required></label>
            </div>
            @error('bank_name')<small class="ph-error">{{ $message }}</small>@enderror
            @error('bank_code')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nomor rekening <i>*</i></span><input name="account_number" value="{{ old('account_number') }}" inputmode="numeric" placeholder="Hanya angka" required></label>
            @error('account_number')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nama pemilik rekening <i>*</i></span><input name="account_name" value="{{ old('account_name', auth()->user()->name) }}" required><small>Harus sama dengan nama pemilik akun Salamaid.</small></label>
            @error('account_name')<small class="ph-error">{{ $message }}</small>@enderror
            <button class="ph-button ph-button--ghost" type="submit">Tambah rekening</button>
        </form>
    </section>

    @php($verifiedAccounts = $accounts->filter->isVerified())
    <div class="ph-label"><h2>Tarik dana</h2></div>
    <section class="ph-panel">
        @if ($wallet->kyc_level === 'none')
            <p class="ph-note">Akun Anda belum terverifikasi untuk melakukan penarikan. Hubungi tim Salamaid untuk proses verifikasi.</p>
        @elseif ($verifiedAccounts->isEmpty())
            <p class="ph-note">Penarikan tersedia setelah rekening Anda diverifikasi petugas.</p>
        @else
            <form class="ph-form" method="POST" action="{{ route('public.wallet.withdrawals.store') }}">
                @csrf
                <label class="ph-field">
                    <span>Rekening tujuan</span>
                    <span class="ph-select">
                        <select name="bank_account_id" required>
                            @foreach ($verifiedAccounts as $account)
                                <option value="{{ $account->getKey() }}">{{ $account->bank_name }} · {{ $account->maskedNumber() }} · {{ $account->account_name }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                    </span>
                </label>
                <label class="ph-field">
                    <span>Nominal penarikan</span>
                    <input type="number" name="amount" value="{{ old('amount') }}" min="{{ config('wallet.withdrawal.min') }}" step="1000" inputmode="numeric" required>
                    <small>Minimal Rp {{ number_format((int) config('wallet.withdrawal.min'), 0, ',', '.') }}. Dana ditahan sejak pengajuan hingga transfer selesai.</small>
                </label>
                @error('amount')<small class="ph-error">{{ $message }}</small>@enderror
                <button class="ph-button" type="submit">Ajukan penarikan</button>
            </form>
        @endif

        @if ($withdrawals->isNotEmpty())
            @foreach ($withdrawals as $withdrawal)
                <article class="phw-row">
                    <span class="phw-row__icon material-symbols-outlined" aria-hidden="true">payments</span>
                    <span class="phw-row__text">
                        <b>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</b>
                        <small>{{ $withdrawal->created_at?->translatedFormat('d M Y, H:i') }} · {{ $withdrawal->bankAccount?->bank_name }}</small>
                        @if ($withdrawal->note)<small>{{ $withdrawal->note }}</small>@endif
                    </span>
                    <span class="ph-panel__pill">{{ ['requested' => 'Ditinjau', 'approved' => 'Disetujui', 'paid' => 'Selesai', 'rejected' => 'Ditolak', 'failed' => 'Gagal'][$withdrawal->status] ?? $withdrawal->status }}</span>
                </article>
            @endforeach
        @endif
    </section>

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
