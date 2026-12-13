
@extends('layouts.app')

@section('title', 'User')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">User</h1>
        <a href="{{ route('admin.user.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah User</a>
    </div>

    <div class="kartu">
        @include('master.cari', ['aksi' => route('admin.user.index'), 'q' => $q, 'placeholder' => 'Cari username atau role...'])

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:70px">#</th><th>Username</th><th>Role</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($data as $u)
                        <tr>
                            <td>{{ $data->firstItem() + $loop->index }}</td>
                            <td>
                                {{ $u->nama_pengguna }}
                                @if ((int) $u->user_id === (int) session('iduser'))
                                    <span class="badge-status badge-peringatan ms-1">Anda</span>
                                @endif
                            </td>
                            <td>{{ $u->role_name }}</td>
                            <td class="text-end">
                                @include('master.aksi', ['editUrl' => route('admin.user.edit', $u->user_id)])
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
