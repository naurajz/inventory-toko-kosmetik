@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Penjualan</h4>
    <a href="{{ route('penjualan.create') }}" class="btn btn-pink">+ Penjualan Baru</a>
</div>

<div class="card p-3">
    <form method="GET" action="{{ route('penjualan.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4 col-lg-3">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari no. penjualan / kasir">
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="P" @selected($status === 'P')>Pending</option>
                <option value="C" @selected($status === 'C')>Selesai</option>
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-pink">Terapkan</button>
            @if ($status !== '' || $cari !== '')
                <a href="{{ route('penjualan.index') }}" class="btn btn-outline-pink">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th><th>Tanggal</th><th>Kasir</th>
                    <th class="text-end">Subtotal</th><th class="text-end">PPN</th><th class="text-end">Total</th>
                    <th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($penjualan as $p)
                <tr>
                    <td>#{{ $p->penjualan_id }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->waktu_penjualan)->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->nama_kasir }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($p->nilai_subtotal, 0, ',', '.') }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($p->nilai_pajak, 0, ',', '.') }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($p->nilai_total, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ $p->status_transaksi === 'C' ? 'badge-sukses' : 'badge-peringatan' }}">
                            {{ $p->keterangan_status }}
                        </span>
                    </td>
                    <td class="text-nowrap">
                        @if ($p->status_transaksi === 'P')
                            <a href="{{ route('penjualan.show', $p->penjualan_id) }}" class="btn btn-sm btn-outline-pink">Detail</a>
                            <a href="{{ route('penjualan.edit', $p->penjualan_id) }}" class="btn btn-sm btn-outline-pink">Edit</a>

                            <form method="POST" action="{{ route('penjualan.konfirmasi', $p->penjualan_id) }}" class="d-inline"
                                  onsubmit="return confirm('Konfirmasi penjualan #{{ $p->penjualan_id }}? Stok akan berkurang dan data tidak bisa diubah lagi.')">
                                @csrf
                                <button class="btn btn-sm btn-pink">Konfirmasi</button>
                            </form>

                            <form method="POST" action="{{ route('penjualan.hapus', $p->penjualan_id) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus penjualan #{{ $p->penjualan_id }}?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-pink">Hapus</button>
                            </form>
                        @else
                            <a href="{{ route('penjualan.show', $p->penjualan_id) }}" class="btn btn-sm btn-outline-pink">Struk</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">
                        {{ ($status !== '' || $cari !== '') ? 'Data tidak ditemukan.' : 'Belum ada penjualan.' }}
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $penjualan->appends(request()->only('status', 'cari'))->links() }}</div>
</div>
@endsection
