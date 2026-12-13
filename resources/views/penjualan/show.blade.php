@extends('layouts.app')

@section('content')
@php $pending = $header->status_transaksi === 'P'; @endphp

<style>
    @media print {
        .sidebar-col, .navbar, .no-print { display: none !important; }
        .card { box-shadow: none !important; border: none !important; }
        body { background: #fff !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="mb-0">
        {{ $pending ? 'Penjualan' : 'Struk Penjualan' }} #{{ $header->penjualan_id }}
        <span class="badge {{ $pending ? 'badge-peringatan' : 'badge-sukses' }}">{{ $header->keterangan_status }}</span>
    </h4>
    <div class="d-flex gap-2">
        @if ($pending)
            <a href="{{ route('penjualan.edit', $header->penjualan_id) }}" class="btn btn-outline-pink">Edit</a>

            <form method="POST" action="{{ route('penjualan.konfirmasi', $header->penjualan_id) }}"
                  onsubmit="return confirm('Konfirmasi penjualan ini? Stok akan berkurang dan data tidak bisa diubah lagi.')">
                @csrf
                <button class="btn btn-pink">Konfirmasi</button>
            </form>

            <form method="POST" action="{{ route('penjualan.hapus', $header->penjualan_id) }}"
                  onsubmit="return confirm('Hapus penjualan ini?')">
                @csrf
                <button class="btn btn-outline-pink">Hapus</button>
            </form>
        @else
            <button class="btn btn-pink" onclick="window.print()">Cetak</button>
        @endif
        <a href="{{ route('penjualan.index') }}" class="btn btn-outline-pink">Kembali</a>
    </div>
</div>

<div class="card p-4" style="max-width:520px">
    <h5 class="text-center mb-1">Toko Kosmetik</h5>
    <div class="text-center text-muted mb-3">
        {{ $pending ? 'Draft #' : 'Struk #' }}{{ $header->penjualan_id }}
    </div>

    <div class="d-flex justify-content-between">
        <span>Tanggal</span>
        <span>{{ \Carbon\Carbon::parse($header->waktu_penjualan)->format('d/m/Y H:i') }}</span>
    </div>
    <div class="d-flex justify-content-between mb-3">
        <span>Kasir</span>
        <span>{{ $header->nama_kasir }}</span>
    </div>

    <table class="table table-sm align-middle">
        <thead>
            <tr>
                <th>Barang</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Harga</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($detail as $d)
            <tr>
                <td>{{ $d->nama_barang }}</td>
                <td class="text-end">{{ $d->kuantitas_jual }}</td>
                <td class="text-end">{{ 'Rp' . number_format($d->harga_per_unit, 0, ',', '.') }}</td>
                <td class="text-end">{{ 'Rp' . number_format($d->nilai_subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="d-flex justify-content-between">
        <span>Subtotal</span>
        <span>{{ 'Rp' . number_format($header->nilai_subtotal, 0, ',', '.') }}</span>
    </div>
    <div class="d-flex justify-content-between">
        <span>PPN 11%</span>
        <span>{{ 'Rp' . number_format($header->nilai_pajak, 0, ',', '.') }}</span>
    </div>
    <div class="d-flex justify-content-between">
        <strong>Total</strong>
        <strong>{{ 'Rp' . number_format($header->nilai_total, 0, ',', '.') }}</strong>
    </div>

    <div class="text-center text-muted mt-3">
        {{ $pending ? 'Belum dikonfirmasi. Stok belum berkurang.' : 'Pembayaran tunai. Terima kasih.' }}
    </div>
</div>
@endsection
