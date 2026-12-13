
@extends('layouts.app')
@section('content')
<h4 class="mb-3">Kartu Stok</h4>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form method="GET" action="{{ route('kartu.index') }}" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Barang</label>
            <select name="idbarang" class="form-select" required>
                <option value="">-- pilih barang --</option>
                @foreach ($opsi as $o)
                    <option value="{{ $o->idbarang }}" {{ $idbarang === $o->idbarang ? 'selected' : '' }}>
                        {{ $o->nama }}{{ $o->aktif ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Dari</label>
            <input type="date" name="dari" class="form-control" value="{{ $dari }}">
        </div>
        <div class="col-md-2">
            <label class="form-label">Sampai</label>
            <input type="date" name="sampai" class="form-control" value="{{ $sampai }}">
        </div>
        <div class="col-auto">
            <button class="btn btn-pink">Tampilkan</button>
            <a href="{{ route('kartu.index') }}" class="btn btn-light">Reset</a>
        </div>
    </div>
</form>

@if ($hasil)
    @php
        $jenisTrx = ['P' => 'Penerimaan', 'J' => 'Penjualan', 'R' => 'Retur'];
        $b = $hasil['barang'];
    @endphp

    <div class="card p-3 mb-3">
        <div class="row">
            <div class="col-md-4"><div class="text-muted">Barang</div>
                {{ $b->nama }} @if (!$b->aktif)<span class="badge badge-abu">Nonaktif</span>@endif
            </div>
            <div class="col-md-4"><div class="text-muted">Stok saat ini</div>{{ $b->stok }}</div>
            <div class="col-md-4"><div class="text-muted">Sisa Stok terakhir pada daftar</div>
                {{ $hasil['saldoAkhir'] ?? '-' }}
            </div>
        </div>
    </div>

    <div class="card p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th><th>Jenis Transaksi</th><th>ID Transaksi</th>
                        <th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($hasil['baris'] as $k)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($k->waktu_pencatatan)->format('d/m/Y H:i') }}</td>
                        <td>{{ $jenisTrx[$k->jenis_pergerakan] ?? $k->jenis_pergerakan }}</td>
                        <td>#{{ $k->referensi_transaksi }}</td>
                        <td class="text-end">{{ $k->jumlah_barang_masuk }}</td>
                        <td class="text-end">{{ $k->jumlah_barang_keluar }}</td>
                        <td class="text-end">{{ $k->saldo_stok }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">Tidak ada riwayat pada rentang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif (!$errors->any())
    <div class="text-muted">Pilih barang lalu klik Tampilkan.</div>
@endif
@endsection
