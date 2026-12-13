@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
        Koreksi Penerimaan #{{ $header->penerimaan_id }}
        <span class="badge badge-peringatan">{{ $header->keterangan_konfirmasi }}</span>
    </h4>
    <a href="{{ route('penerimaan.show', $header->penerimaan_id) }}" class="btn btn-outline-pink">Kembali</a>
</div>

<div class="card p-3 mb-3">
    <small class="text-muted">Pengadaan #{{ $header->pengadaan_id }} - {{ $header->nama_pemasok }}</small>
    <small class="text-muted">Isi 0 untuk menghapus barang dari penerimaan ini.</small>
</div>

<div class="card p-3">
    <form method="POST" action="{{ route('penerimaan.update', $header->penerimaan_id) }}">
        @csrf
        @method('PUT')

        <div class="table-responsive">
            <table class="table table-pink align-middle">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th class="text-end">Dipesan</th>
                        <th class="text-end">Sudah Diterima</th>
                        <th class="text-end">Sisa</th>
                        <th class="text-end">Harga Satuan</th>
                        <th style="width:150px">Jumlah Terima</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($sisa as $idbarang => $s)
                    @php
                        $sekarang = isset($ada[$idbarang]) ? (int) $ada[$idbarang]->kuantitas_diterima : 0;
                        $tutup    = ((int) $s->kuantitas_tersisa <= 0 && $sekarang === 0);
                    @endphp
                    <tr>
                        <td>{{ $s->nama_barang }} <small class="text-muted">({{ $s->nama_unit }})</small></td>
                        <td class="text-end">{{ $s->kuantitas_pesan }}</td>
                        <td class="text-end">{{ $s->kuantitas_diterima }}</td>
                        <td class="text-end">{{ $s->kuantitas_tersisa }}</td>
                        <td class="text-end">{{ 'Rp' . number_format($s->harga_per_unit, 0, ',', '.') }}</td>
                        <td>
                            <input type="number" class="form-control" min="0" max="{{ $s->kuantitas_tersisa }}"
                                   name="jumlah[{{ $idbarang }}]"
                                   value="{{ old('jumlah.' . $idbarang, $sekarang) }}"
                                   @disabled($tutup)>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <button class="btn btn-pink">Simpan Perubahan</button>
        <a href="{{ route('penerimaan.show', $header->penerimaan_id) }}" class="btn btn-outline-pink">Batal</a>
    </form>
</div>
@endsection
