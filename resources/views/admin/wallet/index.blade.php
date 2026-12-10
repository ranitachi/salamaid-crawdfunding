@extends('admin.layouts.app', ['title' => 'Saku Kebaikan'])

@section('content')
    <x-admin.breadcrumb :items="[['label' => 'Saku Kebaikan']]" />
    <x-admin.page-header title="Saku Kebaikan" description="Verifikasi rekening donatur dan proses penarikan saldo dengan bukti transfer." />

    @if (session('status_error'))<p class="admin-table__secondary" role="alert">{{ session('status_error') }}</p>@endif

    <div class="admin-stat-grid">
        <x-admin.stat-card label="Menunggu approval" :value="number_format($summary['requested'], 0, ',', '.')" icon="…" tone="yellow" />
        <x-admin.stat-card label="Siap ditransfer" :value="number_format($summary['approved'], 0, ',', '.')" icon="✓" tone="green" />
        <x-admin.stat-card label="Dana ditahan" :value="'Rp '.number_format($summary['held'], 0, ',', '.')" icon="$" tone="coral" />
        <x-admin.stat-card label="Total saldo dompet" :value="'Rp '.number_format($summary['balance'], 0, ',', '.')" icon="⇢" tone="blue" />
    </div>

    @if ($inconsistent->isNotEmpty())
        <div style="height: 20px;"></div>
        <x-admin.data-table title="Saldo tidak konsisten"
            description="Saldo dompet berbeda dari jumlah entrinya. Telusuri penyebabnya dan koreksi dengan entri reversal; jangan menimpa saldo.">
            <thead><tr><th>Dompet</th><th>Saldo tersimpan</th><th>Jumlah entri</th><th>Selisih</th></tr></thead>
            <tbody>
                @foreach ($inconsistent as $row)
                    <tr>
                        <td><span class="admin-table__primary">{{ $row['wallet_id'] }}</span></td>
                        <td>Rp {{ number_format($row['cached'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($row['ledger'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($row['difference'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-admin.data-table>
    @endif

    <div style="height: 20px;"></div>
    <x-admin.data-table title="Rekonsiliasi harian"
        description="Sistem mengisi kewajiban ke donatur; saldo provider dibaca dari dashboard Mayar dan saldo float dari rekening koran.">
        <thead><tr><th>Tanggal</th><th>Kewajiban</th><th>Masuk / keluar</th><th>Dana dipegang</th><th>Selisih</th><th>Catat</th></tr></thead>
        <tbody>
            @forelse ($reconciliations as $row)
                @php($shortfall = $row->shortfall())
                <tr>
                    <td><span class="admin-table__primary">{{ $row->reconciled_on->format('d M Y') }}</span><span class="admin-table__secondary">{{ $row->ledger_consistent ? 'buku besar konsisten' : 'BUKU BESAR TIDAK KONSISTEN' }}</span></td>
                    <td><span class="admin-table__primary">Rp {{ number_format($row->ledger_total, 0, ',', '.') }}</span><span class="admin-table__secondary">ditahan Rp {{ number_format($row->reserved_total, 0, ',', '.') }}</span></td>
                    <td><span class="admin-table__primary">+Rp {{ number_format($row->topup_total, 0, ',', '.') }}</span><span class="admin-table__secondary">−Rp {{ number_format($row->withdrawal_total, 0, ',', '.') }}</span></td>
                    <td>
                        <span class="admin-table__primary">{{ $row->provider_balance === null ? '—' : 'Rp '.number_format($row->provider_balance, 0, ',', '.') }}</span>
                        <span class="admin-table__secondary">float {{ $row->float_balance === null ? '—' : 'Rp '.number_format($row->float_balance, 0, ',', '.') }}</span>
                    </td>
                    <td>
                        @if ($shortfall === null)
                            <span class="admin-table__secondary">belum dicatat</span>
                        @elseif ($shortfall > 0)
                            <span class="admin-table__primary">Kurang Rp {{ number_format($shortfall, 0, ',', '.') }}</span>
                        @else
                            <span class="admin-table__secondary">cukup</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.wallet.reconciliations.record', $row) }}" style="display:grid; gap:6px;">
                            @csrf
                            <input class="admin-field" type="number" name="provider_balance" min="0" placeholder="Saldo provider" value="{{ $row->provider_balance }}">
                            <input class="admin-field" type="number" name="float_balance" min="0" placeholder="Saldo float" value="{{ $row->float_balance }}">
                            <input class="admin-field" name="note" placeholder="Catatan" value="{{ $row->note }}">
                            <button class="admin-button admin-button--primary" type="submit">Simpan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-admin.empty-state title="Belum ada rekonsiliasi" description="Posisi harian dicatat otomatis pukul 03:00 oleh wallet:reconcile." /></td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    <div style="height: 20px;"></div>
    <x-admin.data-table title="Rekening menunggu verifikasi" description="Cocokkan nama pemilik rekening dengan nama pemilik akun sebelum memverifikasi.">
        <thead><tr><th>Rekening</th><th>Pemilik akun</th><th>Diajukan</th><th></th></tr></thead>
        <tbody>
            @forelse ($pendingAccounts as $account)
                <tr>
                    <td><span class="admin-table__primary">{{ $account->bank_name }} · {{ $account->account_number }}</span><span class="admin-table__secondary">a.n. {{ $account->account_name }}</span></td>
                    <td><span class="admin-table__primary">{{ $account->user?->name }}</span><span class="admin-table__secondary">{{ $account->user?->email }}</span></td>
                    <td>{{ $account->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.wallet.accounts.verify', $account) }}" style="margin-bottom:8px;">@csrf<button class="admin-button admin-button--primary" type="submit">Verifikasi</button></form>
                        <form method="POST" action="{{ route('admin.wallet.accounts.reject', $account) }}" style="display:grid; gap:6px;">@csrf<input class="admin-field" name="reason" required placeholder="Alasan penolakan"><button class="admin-button admin-button--danger" type="submit">Tolak</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-admin.empty-state title="Tidak ada antrean" description="Semua rekening donatur sudah ditinjau." /></td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    <div style="height: 20px;"></div>
    <x-admin.filter-bar method="GET" action="/admin/saku">
        <div class="admin-field">
            <label for="wallet-status">Status</label>
            <select id="wallet-status" name="status">
                <option value="">Semua status</option>
                @foreach (['requested', 'approved', 'paid', 'rejected', 'failed'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <button class="admin-button admin-button--primary" type="submit">Filter</button>
        <a class="admin-button admin-button--quiet" href="/admin/saku">Reset</a>
    </x-admin.filter-bar>

    <div style="height: 20px;"></div>
    <x-admin.data-table title="Penarikan" description="{{ $withdrawals->total() }} penarikan ditemukan.">
        <thead><tr><th>Donatur</th><th>Nominal</th><th>Rekening tujuan</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($withdrawals as $withdrawal)
                <tr>
                    <td><span class="admin-table__primary">{{ $withdrawal->wallet?->user?->name }}</span><span class="admin-table__secondary">{{ $withdrawal->wallet?->user?->email }}</span></td>
                    <td><span class="admin-table__primary">Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</span>@if ($withdrawal->fee > 0)<span class="admin-table__secondary">biaya Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}</span>@endif</td>
                    <td><span class="admin-table__primary">{{ $withdrawal->bankAccount?->bank_name }} · {{ $withdrawal->bankAccount?->account_number }}</span><span class="admin-table__secondary">a.n. {{ $withdrawal->bankAccount?->account_name }}</span></td>
                    <td><x-admin.status-badge :status="$withdrawal->status" />@if ($withdrawal->note)<span class="admin-table__secondary">{{ $withdrawal->note }}</span>@endif</td>
                    <td>{{ $withdrawal->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        @if ($withdrawal->status === 'requested')
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.approve', $withdrawal) }}" style="margin-bottom:8px;">@csrf<button class="admin-button admin-button--primary" type="submit">Setujui</button></form>
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.reject', $withdrawal) }}" style="display:grid; gap:6px;">@csrf<input class="admin-field" name="reason" required placeholder="Alasan"><button class="admin-button admin-button--danger" type="submit">Tolak</button></form>
                        @elseif ($withdrawal->status === 'approved')
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.paid', $withdrawal) }}" enctype="multipart/form-data" style="display:grid; gap:6px; margin-bottom:8px;">
                                @csrf
                                <input class="admin-field" type="file" name="evidence" accept=".jpg,.jpeg,.png,.pdf" required>
                                @error('evidence')<span class="admin-table__secondary" role="alert">{{ $message }}</span>@enderror
                                <button class="admin-button admin-button--primary" type="submit">Tandai lunas</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.failed', $withdrawal) }}" style="display:grid; gap:6px;">@csrf<input class="admin-field" name="reason" required placeholder="Alasan gagal"><button class="admin-button admin-button--danger" type="submit">Gagal</button></form>
                        @elseif ($withdrawal->evidence_path)
                            <a class="admin-button admin-button--quiet" href="{{ route('admin.wallet.evidence.download', $withdrawal) }}">Unduh bukti</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-admin.empty-state title="Belum ada penarikan" description="Pengajuan penarikan donatur akan tampil di sini." /></td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
    <x-admin.pagination :current="$withdrawals->currentPage()" :total="$withdrawals->lastPage()" :label="$withdrawals->total().' penarikan'" />
@endsection
