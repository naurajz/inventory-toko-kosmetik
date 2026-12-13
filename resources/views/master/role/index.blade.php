
@extends('layouts.app')

@section('title', 'Role')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Role</h1>
        <a href="{{ route('admin.role.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Role</a>
    </div>

    <div class="kartu">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:80px">#</th><th>Nama Role</th></tr>
                </thead>
                <tbody>
                    @forelse ($data as $r)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $r->nama_hak_akses }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-center text-muted-pink py-4">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-muted-pink small mt-3 mb-0">Role tidak dapat diubah atau dihapus karena dipakai sebagai dasar hak akses.</p>
    </div>
@endsection
