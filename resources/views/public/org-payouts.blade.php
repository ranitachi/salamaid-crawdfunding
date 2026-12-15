@extends('public.layouts.app', ['title' => 'Pencairan Dana', 'hideBack' => false])

@section('content')
<section class="pha">
    <header class="ph-page-head">
        <h1>Pencairan Dana</h1>
        <p>{{ $organization->name }} · Kelola pengajuan pencairan dana lembaga.</p>
    </header>

    @if (session('success'))
        <div class="ph-panel" style="background:#ecfdf5; border-color:#a7f3d0; color:#065f46; padding:12px 14px; margin-bottom:14px;">
            <strong>{{ session('success') }}</strong>
        </div>
    @endif

    <section class="ph-panel" style="padding:16px; margin-bottom:14px;">
        <div style="font-size:12px; text-transform:uppercase; letter-spacing:.05em; color:#64748b;">Saldo siap cair</div>
        <div style="font-size:28px; font-weight:800; margin:4px 0 8px;">Rp {{ number_format($availableAmount, 0, ',', '.') }}</div>
        <div style="display:flex; justify-content:space-between; font-size:13px; color:#475569;">
            <span>Total donasi lunas: <b>Rp {{ number_format($settledAmount, 0, ',', '.') }}</b></span>
            <span>Sudah diajukan/cair: <b>Rp {{ number_format($reservedAmount, 0, ',', '.') }}</b></span>
        </div>
    </section>

    <div class="ph-label">
        <h2>Ajukan pencairan baru</h2>
    </div>
    <section class="ph-panel" style="padding:16px; margin-bottom:16px;">
        <form class="ph-form" method="POST" action="{{ route('public.org.payouts.store') }}">
            @csrf
            <div class="ph-field">
                <label for="amount">Nominal pencairan (Rp)</label>
                <input id="amount" name="amount" type="number" min="10000" max="{{ max(10000, $availableAmount) }}" value="{{ old('amount') }}" required placeholder="Minimal Rp 10.000">
                @error('amount')<small class="ph-error">{{ $message }}</small>@enderror
            </div>
            <div class="ph-field">
                <label for="note">Catatan penyaluran (opsional)</label>
                <textarea id="note" name="note" rows="2" maxlength="500" placeholder="Contoh: Penyaluran tahap 1 paket pangan">{{ old('note') }}</textarea>
                @error('note')<small class="ph-error">{{ $message }}</small>@enderror
            </div>
            <button class="ph-button" type="submit" @disabled($availableAmount < 10000)>Ajukan pencairan</button>
        </form>
    </section>

    <div class="ph-label">
        <h2>Riwayat pencairan</h2>
    </div>
    <section class="ph-panel">
        <div class="ph-rows">
            @forelse ($payouts as $payout)
                <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 14px; border-bottom:1px solid #f1f5f9;">
                    <div>
                        <b style="display:block;">Rp {{ number_format($payout->amount, 0, ',', '.') }}</b>
                        <small style="color:#64748b;">{{ $payout->note ?: 'Tanpa catatan' }} · {{ $payout->created_at?->format('d M Y H:i') }}</small>
                    </div>
                    <span style="font-size:12px; font-weight:700; padding:4px 10px; border-radius:999px; background:#f1f5f9; color:#334155;">{{ ucfirst($payout->status) }}</span>
                </div>
            @empty
                <div style="padding:16px; text-align:center; color:#64748b;">Belum ada riwayat pengajuan pencairan.</div>
            @endforelse
        </div>
    </section>
</section>
@endsection
