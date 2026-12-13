@extends('layouts.app')
@section('content')
<h4 class="mb-3">Stok Barang</h4>

<form method="GET" class="card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Cari nama</label>
            <input type="text" name="cari" maxlength="45" class="form-control" value="{{ $f['cari'] }}">
        </div>
        <div class="col-md-3">
            <label class="form-label">Kategori stok</label>
            <select name="kategori" class="form-select">
                <option value="">Semua</option>
                @foreach (['Habis', 'Menipis', 'Aman'] as $k)
                    <option value="{{ $k }}" {{ $f['kategori'] === $k ? 'selected' : '' }}>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Jenis</label>
            <select name="jenis" class="form-select">
                <option value="">Semua</option>
                @foreach (['S' => 'Skincare', 'M' => 'Make-up', 'B' => 'Body Care', 'H' => 'Hair Care'] as $kode => $nama)
                    <option value="{{ $kode }}" {{ $f['jenis'] === $kode ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-pink">Filter</button>
            <a href="{{ route('stok.index') }}" class="btn btn-light">Reset</a>
        </div>
    </div>
</form>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th><th>Jenis</th><th>Satuan</th>
                    <th class="text-end">Harga</th><th class="text-end">Stok</th>
                    <th>Kategori</th><th>Status</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($data as $b)
                <tr>
                    <td>{{ $b->nama }}</td>
                    <td>{{ \App\Services\StokService::labelJenis($b->jenis) }}</td>
                    <td>{{ $b->satuan }}</td>
                    <td class="text-end">Rp{{ number_format($b->harga, 0, ',', '.') }}</td>
                    <td class="text-end">{{ $b->stok }}</td>
                    <td>
                        @if ($b->kategori === 'Habis')
                            <span class="badge badge-bahaya">Habis</span>
                        @elseif ($b->kategori === 'Menipis')
                            <span class="badge badge-peringatan">Menipis</span>
                        @else
                            <span class="badge badge-sukses">Aman</span>
                        @endif
                    </td>
                    <td>
                        @if ($b->aktif)
                            <span class="badge badge-sukses">Aktif</span>
                        @else
                            <span class="badge badge-abu">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('kartu.index', ['idbarang' => $b->idbarang]) }}">Kartu stok</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted">Tidak ada barang yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $data->appends(request()->query())->links() }}</div>
</div>
@endsection
