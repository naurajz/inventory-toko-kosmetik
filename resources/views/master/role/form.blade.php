@extends('layouts.app')

@section('title', 'Tambah Role')

@section('content')
    <h1 class="h3 judul-halaman mb-3">Tambah Role</h1>

    <div class="kartu" style="max-width:560px">
        <form method="POST" action="{{ route('admin.role.store') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="nama_role" class="form-label">Nama Role</label>
                <input type="text" id="nama_role" name="nama_role" maxlength="100" required
                       class="form-control @error('nama_role') is-invalid @enderror"
                       value="{{ old('nama_role') }}">
                @error('nama_role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Maksimal 100 karakter. Nama tidak boleh sama dengan role yang sudah ada.</div>
            </div>

            <div class="alert alert-sukses small">
                Role baru belum memiliki menu dan hak akses. User dengan role ini belum dapat login
                sampai hak aksesnya diatur di sistem.
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.role.index') }}" class="btn btn-garis">Batal</a>
            </div>
        </form>
    </div>
@endsection
