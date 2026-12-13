
@extends('layouts.app')

@section('content')
<h4 class="mb-3">Penerimaan Baru</h4>

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('penerimaan.create') }}" class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label">Pengadaan (belum selesai)</label>
            <select name="idpengadaan" class="form-select">
                <option value="">-- pilih pengadaan --</option>
                @foreach ($pengadaan as $pg)
                    <option value="{{ $pg->pengadaan_id }}" @selected($idpengadaan === (int) $pg->pengadaan_id)>
                        #{{ $pg->pengadaan_id }} - {{ $pg->nama_pemasok }} ({{ $pg->keterangan_status }}) - {{ \Carbon\Carbon::parse($pg->waktu_pengadaan)->format('d/m/Y H:i') }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <button class="btn btn-pink">Tampilkan Barang</button>
        </div>
    </form>
</div>

@if ($idpengadaan > 0)
    <div class="card p-3">
        @if (count($opsi) === 0)
            <p class="mb-0 text-muted">Tidak ada barang yang masih punya sisa untuk pengadaan ini.</p>
        @else
            <form method="POST" action="{{ route('penerimaan.store') }}">
                @csrf
                <input type="hidden" name="idpengadaan" value="{{ $idpengadaan }}">

                <div class="table-responsive">
                    <table class="table table-pink align-middle">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th class="text-end">Dipesan</th>
                                <th class="text-end">Diterima</th>
                                <th class="text-end">Sisa</th>
                                <th class="text-end">Harga Satuan</th>
                                <th style="width:150px">Jumlah Terima</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($opsi as $o)
                            <tr>
                                <td>
                                    {{ $o->nama_barang }} <small class="text-muted">({{ $o->nama_unit }})</small>
                                    @if ((int) $o->status_barang !== 1)
                                        <span class="badge badge-nonaktif">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end">{{ $o->kuantitas_pesan }}</td>
                                <td class="text-end">{{ $o->kuantitas_diterima }}</td>
                                <td class="text-end">{{ $o->kuantitas_tersisa }}</td>
                                <td class="text-end">{{ 'Rp' . number_format($o->harga_per_unit, 0, ',', '.') }}</td>
                                <td>
                                    <input type="number" class="form-control" min="0" max="{{ $o->kuantitas_tersisa }}"
                                           name="jumlah[{{ $o->barang_id }}]"
                                           value="{{ old('jumlah.' . $o->barang_id, 0) }}"
                                           @disabled((int) $o->status_barang !== 1)>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <button class="btn btn-pink">Simpan Penerimaan</button>
                <a href="{{ route('penerimaan.index') }}" class="btn btn-outline-pink">Batal</a>
            </form>
        @endif
    </div>
@endif
@endsection
