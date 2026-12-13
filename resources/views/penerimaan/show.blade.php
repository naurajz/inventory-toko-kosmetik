@extends('layouts.app')

@section('content')
@php $pending = $header->kode_konfirmasi === 'P'; @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        Penerimaan #{{ $header->penerimaan_id }}
        @if ($pending)
            <span class="badge badge-peringatan">{{ $header->keterangan_konfirmasi }}</span>
        @else
            <span class="badge {{ $header->status_transaksi === 'F' ? 'badge-sukses' : 'badge-peringatan' }}">
                {{ $header->keterangan_status }}
            </span>
        @endif
    </h4>

    <div class="d-flex gap-2">
        @if ($pending)
            <a href="{{ route('penerimaan.edit', $header->penerimaan_id) }}" class="btn btn-outline-pink">Edit</a>

            <form method="POST" action="{{ route('penerimaan.konfirmasi', $header->penerimaan_id) }}"
                  onsubmit="return confirm('Konfirmasi penerimaan ini? Stok akan bertambah dan data tidak bisa diubah lagi.')">
                @csrf
                <button class="btn btn-pink">Konfirmasi</button>
            </form>

            <form method="POST" action="{{ route('penerimaan.hapus', $header->penerimaan_id) }}"
                  onsubmit="return confirm('Hapus penerimaan ini?')">
                @csrf
                <button class="btn btn-outline-pink">Hapus</button>
            </form>
        @endif
        <a href="{{ route('penerimaan.index') }}" class="btn btn-outline-pink">Kembali</a>
    </div>
</div>

<div class="card p-3 mb-3">
    <div class="row">
        <div class="col-md-3">
            <small class="text-muted">Tanggal</small>
            <div>{{ \Carbon\Carbon::parse($header->waktu_penerimaan)->format('d/m/Y H:i') }}</div>
        </div>
        <div class="col-md-3">
            <small class="text-muted">Vendor</small>
            <div>{{ $header->nama_pemasok }}</div>
        </div>
        <div class="col-md-2">
            <small class="text-muted">Penerima</small>
            <div>{{ $header->nama_petugas }}</div>
        </div>
        <div class="col-md-2">
            <small class="text-muted">Pengadaan</small>
            <div>#{{ $header->pengadaan_id }}
                @if ($pengadaan)
                    <span class="badge {{ $pengadaan->status_transaksi === 'F' ? 'badge-sukses' : 'badge-peringatan' }}">
                        {{ $pengadaan->keterangan_status }}
                    </span>
                @endif
            </div>
        </div>
        <div class="col-md-2">
            <small class="text-muted">Nilai</small>
            <div>{{ 'Rp' . number_format($header->nilai_total_penerimaan, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-pink align-middle mb-0">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Jumlah Terima</th>
                    <th class="text-end">Harga Satuan</th>
                    <th class="text-end">Subtotal</th>
                    @unless ($pending)
                        <th class="text-end">Stok Sekarang</th>
                        <th class="text-end">Harga Jual Sekarang</th>
                    @endunless
                </tr>
            </thead>
            <tbody>
            @foreach ($detail as $d)
                @php $s = $stok[(int) $d->barang_id] ?? null; @endphp
                <tr>
                    <td>{{ $d->nama_barang }} <small class="text-muted">({{ $d->nama_unit }})</small></td>
                    <td class="text-end">{{ $d->kuantitas_diterima }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($d->harga_per_unit, 0, ',', '.') }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($d->nilai_subtotal, 0, ',', '.') }}</td>
                    @unless ($pending)
                        <td class="text-end">{{ $s ? $s->jumlah_stok : '-' }}</td>
                        <td class="text-end">{{ $s ? 'Rp' . number_format($s->harga_barang, 0, ',', '.') : '-' }}</td>
                    @endunless
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
