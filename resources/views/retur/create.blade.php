
@extends('layouts.app')

@section('content')
<h4 class="mb-3">Buat Retur Vendor</h4>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card p-3 mb-3">
    <form method="GET" action="{{ route('retur.create') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label">Penerimaan</label>
            <select name="idpenerimaan" class="form-select" required>
                <option value="">-- pilih penerimaan --</option>
                @foreach ($penerimaan as $p)
                    <option value="{{ $p->penerimaan_id }}" @selected($idpenerimaan === (int) $p->penerimaan_id)>
                        Penerimaan #{{ $p->penerimaan_id }} (Pengadaan #{{ $p->pengadaan_id }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-pink">Tampilkan Barang</button>
        </div>
    </form>
</div>

@if ($idpenerimaan > 0)
<form method="POST" action="{{ route('retur.store') }}" class="card p-3">
    @csrf
    <input type="hidden" name="idpenerimaan" value="{{ $idpenerimaan }}">

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Diterima</th>
                    <th class="text-end">Sudah Diretur</th>
                    <th class="text-end">Sisa Bisa Retur</th>
                    <th class="text-end">Stok</th>
                    <th style="width:120px">Jumlah Retur</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($barang as $d)
                @php
                    $maks = min((int) $d->kuantitas_bisa_diretur, (int) $d->stok);
                @endphp
                <tr>
                    <td>{{ $d->nama_barang }}</td>
                    <td class="text-end">{{ $d->kuantitas_diterima }}</td>
                    <td class="text-end">{{ $d->kuantitas_diretur }}</td>
                    <td class="text-end">{{ $d->kuantitas_bisa_diretur }}</td>
                    <td class="text-end">{{ $d->stok }}</td>
                    <td>
                        <input type="number" class="form-control" min="0" max="{{ $maks }}"
                               name="item[{{ $d->detail_penerimaan_id }}][jumlah]"
                               value="{{ old('item.'.$d->detail_penerimaan_id.'.jumlah') }}"
                               @disabled($maks <= 0)>
                    </td>
                    <td>
                        <input type="text" class="form-control" maxlength="200"
                               name="item[{{ $d->detail_penerimaan_id }}][alasan]"
                               value="{{ old('item.'.$d->detail_penerimaan_id.'.alasan') }}"
                               placeholder="Contoh: kemasan rusak" @disabled($maks <= 0)>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted">Penerimaan ini tidak punya barang.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <small class="text-muted mb-3">
        Kosongkan jumlah atau isi 0 untuk barang yang tidak diretur.
        Alasan tidak boleh mengandung karakter | atau ;.
    </small>

    <div>
        <button class="btn btn-pink">Simpan Retur</button>
        <a href="{{ route('retur.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endif
@endsection
