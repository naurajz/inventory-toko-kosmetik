@extends('layouts.app')

@section('content')
<h4 class="mb-3">Ringkasan Penjualan</h4>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-pink align-middle">
            <thead>
                <tr>
                    <th>Barang</th><th class="text-end">Harga</th><th class="text-end">Jumlah</th><th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($hitung['items'] as $i)
                <tr>
                    <td>{{ $i['nama_barang'] }} <small class="text-muted">({{ $i['nama_satuan'] }})</small></td>
                    <td class="text-end">{{ 'Rp' . number_format($i['harga'], 0, ',', '.') }}</td>
                    <td class="text-end">{{ $i['jumlah'] }}</td>
                    <td class="text-end">{{ 'Rp' . number_format($i['subtotal'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end">{{ 'Rp' . number_format($hitung['subtotal'], 0, ',', '.') }}</td></tr>
                <tr><td colspan="3" class="text-end">PPN 11%</td><td class="text-end">{{ 'Rp' . number_format($hitung['ppn'], 0, ',', '.') }}</td></tr>
                <tr><td colspan="3" class="text-end"><strong>Total</strong></td><td class="text-end"><strong>{{ 'Rp' . number_format($hitung['total'], 0, ',', '.') }}</strong></td></tr>
            </tfoot>
        </table>
    </div>

    <p class="text-muted">
        Penjualan akan disimpan sebagai <strong>Pending</strong>. Stok baru berkurang setelah dikonfirmasi.
    </p>

    <form method="POST" action="{{ route('penjualan.store') }}">
        @csrf
        @foreach ($rows as $n => $r)
            <input type="hidden" name="rows[{{ $n }}][idbarang]" value="{{ $r['idbarang'] }}">
            <input type="hidden" name="rows[{{ $n }}][jumlah]" value="{{ $r['jumlah'] }}">
        @endforeach
        <button class="btn btn-pink">Simpan sebagai Pending</button>
    </form>

    <a href="{{ route('penjualan.create') }}" class="btn btn-outline-pink mt-2">Kembali</a>
</div>
@endsection
