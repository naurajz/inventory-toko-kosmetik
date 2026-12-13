@extends('layouts.app')

@section('title', 'Satuan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Satuan</h1>
        <a href="{{ route('admin.satuan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Satuan</a>
    </div>

    <div class="kartu">
        @include('master.cari', ['aksi' => route('admin.satuan.index'), 'q' => $q, 'placeholder' => 'Cari nama satuan...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:70px">#</th><th>Nama Satuan</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($data as $s)
                        @php $aktif = ((int) $s->status_data === 1); @endphp
                        <tr>
                            <td>{{ $data->firstItem() + $loop->index }}</td>
                            <td>{{ $s->nama_unit }}</td>
                            <td>@include('master.status', ['aktif' => $aktif])</td>
                            <td class="text-end">
                                @include('master.aksi', [
                                    'editUrl'   => route('admin.satuan.edit', $s->unit_id),
                                    'statusUrl' => route('admin.satuan.status', $s->unit_id),
                                    'aktif'     => $aktif,
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted-pink py-4">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
