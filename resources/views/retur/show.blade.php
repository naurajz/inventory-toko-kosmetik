
@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Retur #{{ $header->retur_id }}</h4>
    <a href="{{ route('retur.index') }}" class="btn btn-light">Kembali</a>
</div>

<div class="card p-3 mb-3">
    <div class="row">
        <div class="col-md-4">
            <div class="text-muted">Tanggal</div>
            {{ \Carbon\Carbon::parse($header->waktu_retur)->format('d/m/Y H:i') }}
        </div>
        <div class="col-md-4">
            <div class="text-muted">Penerimaan</div>
            <a href="{{ route('penerimaan.show', $header->penerimaan_id) }}">
                #{{ $header->penerimaan_id }}
            </a>
        </div>
        <div class="col-md-4">
            <div class="text-muted">Status</div>
            @if ($header->status_transaksi === 'S')
                <span class="badge badge-sukses">Selesai</span>
            @else
                <span class="badge badge-peringatan">Belum Selesai</span>
            @endif
        </div>
    </div>
</div>

<div class="card p-3 mb-3">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Jumlah</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($detail as $d)
                <tr>
                    <td>{{ $d->nama_barang }}</td>
                    <td class="text-end">{{ $d->kuantitas_retur }}</td>
                    <td>{{ $d->alasan_retur }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@if ($header->status_transaksi === 'P')
<form method="POST" action="{{ route('retur.selesai', $header->retur_id) }}"
      onsubmit="return confirm('Tandai retur ini selesai? Tindakan ini tidak bisa dibatalkan.')">
    @csrf
    <button class="btn btn-pink">Selesaikan Retur</button>
</form>
@endif
@endsection
