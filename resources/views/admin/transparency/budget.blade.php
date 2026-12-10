@extends('admin.layouts.app', ['title' => 'Rencana anggaran'])

@section('content')
    <x-admin.breadcrumb :items="[['label' => 'Transparansi', 'url' => '/admin/transparency'], ['label' => 'Rencana anggaran']]" />
    <x-admin.page-header :title="'Rencana anggaran · '.$campaign->title"
        description="Pos anggaran mengisi blok Rencana vs Realisasi di halaman kampanye. Realisasi dihitung dari laporan dana yang ditautkan ke pos, bukan diketik di sini." />

    @if (session('success'))<p class="admin-table__secondary">{{ session('success') }}</p>@endif

    <x-admin.data-table title="Pos anggaran" description="{{ $items->count() }} pos tersimpan.">
        <thead><tr><th>Pos</th><th>Rencana</th><th>Realisasi</th><th>Urutan</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                @php($realised = $item->realisedFrom($reports))
                <tr>
                    <td>
                        <form method="POST" action="{{ route('admin.transparency.budget.update', [$campaign, $item]) }}" style="display:grid; gap:6px; max-width:420px;">
                            @csrf @method('PATCH')
                            <input class="admin-field" name="title" value="{{ $item->title }}" required placeholder="Nama pos, mis. Pengadaan paket sembako">
                            <textarea class="admin-field" name="description" rows="2" placeholder="Keterangan singkat">{{ $item->description }}</textarea>
                            <div style="display:flex; gap:8px;">
                                <input class="admin-field" type="number" name="planned_amount" value="{{ $item->planned_amount }}" min="1000" step="1000" required>
                                <input class="admin-field" type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" max="999">
                            </div>
                            <button class="admin-button admin-button--primary" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td>Rp {{ number_format($item->planned_amount, 0, ',', '.') }}</td>
                    <td>
                        <span class="admin-table__primary">Rp {{ number_format($realised, 0, ',', '.') }}</span>
                        <span class="admin-table__secondary">{{ $item->progressFrom($reports) }}% tersalurkan</span>
                    </td>
                    <td>{{ $item->sort_order }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.transparency.budget.destroy', [$campaign, $item]) }}" onsubmit="return confirm('Hapus pos ini? Laporan yang menautkannya akan dilepas, bukan dihapus.')">
                            @csrf @method('DELETE')
                            <button class="admin-button admin-button--danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-admin.empty-state title="Belum ada pos anggaran" description="Tambahkan pos di bawah agar blok Rencana vs Realisasi tampil di halaman kampanye." /></td></tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    <div style="height: 20px;"></div>
    <x-admin.data-table title="Tambah pos anggaran" description="Total rencana sebaiknya selaras dengan target kampanye.">
        <tbody>
            <tr>
                <td>
                    <form method="POST" action="{{ route('admin.transparency.budget.store', $campaign) }}" style="display:grid; gap:6px; max-width:420px;">
                        @csrf
                        <input class="admin-field" name="title" value="{{ old('title') }}" required placeholder="Nama pos, mis. Pengadaan paket sembako">
                        @error('title')<span class="admin-table__secondary">{{ $message }}</span>@enderror
                        <textarea class="admin-field" name="description" rows="2" placeholder="Keterangan singkat">{{ old('description') }}</textarea>
                        <div style="display:flex; gap:8px;">
                            <input class="admin-field" type="number" name="planned_amount" value="{{ old('planned_amount') }}" min="1000" step="1000" required placeholder="Rencana (Rp)">
                            <input class="admin-field" type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" max="999">
                        </div>
                        @error('planned_amount')<span class="admin-table__secondary">{{ $message }}</span>@enderror
                        <button class="admin-button admin-button--primary" type="submit">Tambah pos</button>
                    </form>
                </td>
            </tr>
        </tbody>
    </x-admin.data-table>
@endsection
