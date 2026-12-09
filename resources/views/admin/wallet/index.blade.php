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
