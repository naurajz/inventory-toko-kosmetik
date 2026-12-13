@extends('layouts.app')

@section('title', $item ? 'Edit Satuan' : 'Tambah Satuan')

@section('content')
    <h1 class="h3 judul-halaman mb-3">{{ $item ? 'Edit Satuan' : 'Tambah Satuan' }}</h1>

    <div class="kartu" style="max-width:560px">
        <form method="POST" novalidate
              action="{{ $item ? route('admin.satuan.update', $item->unit_id) : route('admin.satuan.store') }}">
            @csrf
            @if ($item) @method('PUT') @endif

            <div class="mb-4">
                <label for="nama_satuan" class="form-label">Nama Satuan</label>
                <input type="text" id="nama_satuan" name="nama_satuan" maxlength="45" required
                       class="form-control @error('nama_satuan') is-invalid @enderror"
                       value="{{ old('nama_satuan', $item->nama_unit ?? '') }}">
                @error('nama_satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Maksimal 45 karakter.</div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.satuan.index') }}" class="btn btn-garis">Batal</a>
            </div>
        </form>
    </div>
@endsection
