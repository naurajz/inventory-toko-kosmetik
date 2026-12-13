@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Penerimaan</h4>
    @if (in_array(session('nama_role'), ['Administrator', 'Staf Gudang']))
        <a href="{{ route('penerimaan.create') }}" class="btn btn-pink">+ Penerimaan Baru</a>
    @endif
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Pengadaan</th>
                    <th>Vendor</th>
                    <th>Penerima</th>
                    <th class="text-end">Nilai</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($penerimaan as $p)
                <tr>
                    <td>#{{ $p->penerimaan_id }}</td>
                    <td>{{ \Carbon\Carbon::parse($p->waktu_penerimaan)->format('d/m/Y H:i') }}</td>
                    <td>#{{ $p->pengadaan_id }}</td>
                    <td>{{ $p->nama_pemasok }}</td>
                    <td>{{ $p->nama_petugas }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($p->nilai_total_penerimaan, 0, ',', '.') }}</td>
                    <td>
                        @if ($p->kode_konfirmasi === 'P')
                            <span class="badge badge-peringatan">{{ $p->keterangan_konfirmasi }}</span>
                        @else
                            <span class="badge {{ $p->status_transaksi === 'F' ? 'badge-sukses' : 'badge-peringatan' }}">
                                {{ $p->keterangan_status }}
                            </span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a href="{{ route('penerimaan.show', $p->penerimaan_id) }}" class="btn btn-sm btn-outline-pink">Detail</a>

                        @if ($p->kode_konfirmasi === 'P')
                            <a href="{{ route('penerimaan.edit', $p->penerimaan_id) }}" class="btn btn-sm btn-outline-pink">Edit</a>

                            <form method="POST" action="{{ route('penerimaan.konfirmasi', $p->penerimaan_id) }}" class="d-inline"
                                  onsubmit="return confirm('Konfirmasi penerimaan #{{ $p->penerimaan_id }}? Stok akan bertambah dan data tidak bisa diubah lagi.')">
                                @csrf
                                <button class="btn btn-sm btn-pink">Konfirmasi</button>
                            </form>

                            <form method="POST" action="{{ route('penerimaan.hapus', $p->penerimaan_id) }}" class="d-inline"
                                  onsubmit="return confirm('Hapus penerimaan #{{ $p->penerimaan_id }}?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-pink">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted">Belum ada penerimaan.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $penerimaan->links() }}</div>
</div>
@endsection
