
@extends('layouts.app')

@section('title', 'Vendor')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Vendor</h1>
        <a href="{{ route('admin.vendor.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Vendor</a>
    </div>

    <div class="kartu">
        @include('master.cari', ['aksi' => route('admin.vendor.index'), 'q' => $q, 'placeholder' => 'Cari nama vendor...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:70px">#</th><th>Nama Vendor</th><th>Badan Hukum</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($data as $v)
                        @php $aktif = ($v->status_data === 'A'); @endphp
                        <tr>
                            <td>{{ $data->firstItem() + $loop->index }}</td>
                            <td>{{ $v->nama_perusahaan }}</td>
                            <td>{{ $badan[$v->kode_badan_usaha] ?? $v->jenis_badan_usaha }}</td>
                            <td>@include('master.status', ['aktif' => $aktif])</td>
                            <td class="text-end">
                                @include('master.aksi', [
                                    'editUrl'   => route('admin.vendor.edit', $v->vendor_id),
                                    'statusUrl' => route('admin.vendor.status', $v->vendor_id),
                                    'aktif'     => $aktif,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted-pink py-4">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
