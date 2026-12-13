
@extends('layouts.app')

@section('title', 'Barang')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Barang</h1>
        <a href="{{ route('admin.barang.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Barang</a>
    </div>

    <div class="kartu">
        @include('master.cari', ['aksi' => route('admin.barang.index'), 'q' => $q, 'placeholder' => 'Cari nama barang atau satuan...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Satuan</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Stok</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $b)
                        @php $aktif = ((int) $b->status_data === 1); @endphp
                        <tr>
                            <td>{{ $data->firstItem() + $loop->index }}</td>
                            <td>{{ $b->nama_barang }}</td>
                            <td>{{ $jenis[$b->kode_jenis] ?? $b->kode_jenis }}</td>
                            <td>{{ $b->nama_unit }}</td>
                            <td class="text-end">Rp{{ number_format((int) $b->harga_barang, 0, ',', '.') }}</td>
                            <td class="text-end">{{ (int) $b->jumlah_stok }}</td>
                            <td>@include('master.status', ['aktif' => $aktif])</td>
                            <td class="text-end">
                                @include('master.aksi', [
                                    'editUrl'   => route('admin.barang.edit', $b->barang_id),
                                    'statusUrl' => route('admin.barang.status', $b->barang_id),
                                    'aktif'     => $aktif,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted-pink py-4">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
