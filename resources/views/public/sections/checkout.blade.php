{{-- Checkout donasi mengikuti desain Stitch Des 2026. Nominal, kampanye, dan channel berasal dari database. --}}
@php
    $organization = $campaign->organization;
    $selectedAmount = (int) old('amount', request()->integer('amount') ?: 50000);
    $presets = [10000, 25000, 50000, 100000];
    $walletBalance = (config('platform.wallet_enabled', false) && auth()->check())
        ? app(\Modules\Donation\App\Services\WalletService::class)->balance(auth()->user())
        : 0;
@endphp

<section class="phc">

    <header class="ph-topbar">
        <a class="ph-topbar__icon" href="{{ route('public.campaigns.show', $campaign->slug) }}" aria-label="Kembali ke kampanye">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
        </a>
        <h1>Alur pembayaran donasi</h1>
        <span class="ph-topbar__icon" aria-hidden="true"><span class="material-symbols-outlined">lock</span></span>
    </header>

    <p class="ph-guarantee">
        <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
        <span><b>Enkripsi aman.</b> Pembayaran diproses oleh Mayar. Salamaid tidak menyimpan data kartu atau kredensial pembayaran Anda.</span>
    </p>

    <section class="phc-campaign">
        @if ($campaign->cover_url)
            <img src="{{ $campaign->cover_url }}" alt="{{ $campaign->title }}" loading="lazy" decoding="async">
        @else
            <span class="phc-campaign__mark material-symbols-outlined" aria-hidden="true">volunteer_activism</span>
        @endif
        <div>
            @if ($campaign->category)<span class="phc-campaign__tag">{{ $campaign->category->name }}</span>@endif
            <a class="public-campaign-link" href="{{ route('public.campaigns.show', $campaign->slug) }}">{{ $campaign->title }}</a>
            @if ($organization)
                <small>
                    @if ($organization->slug)
                        <a class="public-organization-link" href="{{ route('public.organizations.show', $organization->slug) }}">{{ $organization->name }}</a>
                    @else
                        {{ $organization->name }}
                    @endif
                    <span class="material-symbols-outlined" aria-hidden="true">verified</span>
                </small>
            @endif
        </div>
    </section>

    @if (session('error'))
        <p class="ph-note ph-note--error" role="alert">{{ session('error') }}</p>
    @endif

    <form class="ph-form" method="POST" action="{{ route('public.campaigns.donate.store', $campaign->slug) }}">
        @csrf

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Pilih nominal kebaikan</legend>
            <input type="hidden" name="amount" id="public-amount" value="{{ $selectedAmount }}">
            <div class="phc-amounts">
                @foreach ($presets as $amount)
                    <label>
                        <input type="radio" name="amount_preset" value="{{ $amount }}" @checked($selectedAmount === $amount)>
                        <span>Rp {{ number_format($amount, 0, ',', '.') }}</span>
                    </label>
                @endforeach
            </div>
            <label class="ph-field">
                <span>Nominal lainnya</span>
                <input name="amount_custom" id="public-amount-custom" type="number" min="1000" max="1000000000" value="{{ old('amount_custom') }}" placeholder="Rp 50.000" inputmode="numeric">
            </label>
            @error('amount')<small class="ph-error">{{ $message }}</small>@enderror
        </fieldset>

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Data donatur</legend>
            <label class="ph-field"><span>Nama</span><input name="name" value="{{ old('name', auth()->user()?->name) }}" autocomplete="name" required></label>
            @error('name')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Email</span><input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" required></label>
            @error('email')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-field"><span>Nomor WhatsApp</span><input name="mobile" type="tel" value="{{ old('mobile', auth()->user()?->mobile) }}" placeholder="+62 812..." autocomplete="tel" required></label>
            @error('mobile')<small class="ph-error">{{ $message }}</small>@enderror
            <label class="ph-check">
                <input name="anonymous" type="checkbox" value="1" @checked(old('anonymous'))>
                <span>Sembunyikan nama saya pada daftar donatur</span>
            </label>
            <label class="ph-field"><span>Doa atau pesan kebaikan (opsional)</span><textarea name="message" maxlength="280" rows="4" placeholder="Tuliskan doa terbaik Anda">{{ old('message') }}</textarea></label>
            @error('message')<small class="ph-error">{{ $message }}</small>@enderror
        </fieldset>

        <fieldset class="ph-panel">
            <legend class="ph-form__legend">Metode pembayaran</legend>
            @if ($walletBalance > 0)
                <label class="phc-method phc-method--choice">
                    <input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')>
                    <span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>
                    <span><b>Saku Kebaikan</b><small>Saldo Rp {{ number_format($walletBalance, 0, ',', '.') }} · langsung tersalurkan</small></span>
                    <span class="ph-panel__pill">Tanpa biaya</span>
                </label>
            @endif
            <label class="phc-method phc-method--choice">
                <input type="radio" name="payment_method" value="mayar" @checked($walletBalance <= 0 || old('payment_method', 'mayar') === 'mayar')>
                <span class="material-symbols-outlined" aria-hidden="true">credit_card</span>
                <span><b>Mayar Checkout</b><small>Pilih QRIS, virtual account, atau e-wallet pada halaman Mayar.</small></span>
                <span class="ph-panel__pill">Instan</span>
            </label>
            @forelse ($channels as $channel)
                <div class="phc-method">
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $channel->method === 'qris' ? 'qr_code_scanner' : 'account_balance' }}</span>
                    <span><b>{{ $channel->label }}</b><small>{{ ucfirst($channel->method) }} · tersedia</small></span>
                </div>
            @empty
                <p class="ph-note">Daftar channel ditampilkan pada halaman Mayar setelah Anda melanjutkan.</p>
            @endforelse
        </fieldset>

        <div class="phc-summary" @if ($feeActive) data-fee-config="{{ json_encode($feeConfig) }}" @endif>
            <div><span>Donasi untuk {{ str($campaign->title)->limit(28) }}</span><b data-checkout-amount>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</b></div>

            @if ($feeActive && $feeMode === 'donor')
                <div><span>Biaya layanan</span><b data-checkout-fee>Rp 0</b></div>
                <div class="phc-summary__total"><span>Total dibayar</span><b data-checkout-total>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</b></div>
                <small>Biaya layanan ditambahkan di atas donasi Anda, sehingga lembaga menerima nominal donasi secara utuh.</small>
            @elseif ($feeActive)
                <div><span>Biaya layanan</span><b>Ditanggung lembaga</b></div>
                <div class="phc-summary__total"><span>Total dibayar</span><b data-checkout-total>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</b></div>
                <small>Anda membayar persis nominal di atas. Biaya layanan dipotong dari dana lembaga saat pencairan.</small>
            @else
                <div class="phc-summary__total"><span>Total dibayar</span><b data-checkout-total>Rp {{ number_format($selectedAmount, 0, ',', '.') }}</b></div>
                <small>Tidak ada biaya layanan. Anda membayar persis nominal di atas.</small>
            @endif
        </div>

        <div class="ph-sticky">
            <button class="ph-sticky__submit" type="submit">
                Lanjutkan pembayaran<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
            </button>
        </div>
    </form>

</section>
