
@extends('layouts.app')

@section('title', $item ? 'Edit Vendor' : 'Tambah Vendor')

@section('content')
    <h1 class="h3 judul-halaman mb-3">{{ $item ? 'Edit Vendor' : 'Tambah Vendor' }}</h1>

    <div class="kartu" style="max-width:560px">
        <form method="POST" novalidate
              action="{{ $item ? route('admin.vendor.update', $item->vendor_id) : route('admin.vendor.store') }}">
            @csrf
            @if ($item) @method('PUT') @endif

            <div class="mb-3">
                <label for="nama_vendor" class="form-label">Nama Vendor</label>
                <input type="text" id="nama_vendor" name="nama_vendor" maxlength="100" required
                       class="form-control @error('nama_vendor') is-invalid @enderror"
                       value="{{ old('nama_vendor', $item->nama_perusahaan ?? '') }}">
                @error('nama_vendor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Maksimal 100 karakter.</div>
            </div>

            <div class="mb-4">
                <label for="badan_hukum" class="form-label">Badan Hukum</label>
                <select id="badan_hukum" name="badan_hukum" required
                        class="form-select @error('badan_hukum') is-invalid @enderror">
                    <option value="">Pilih badan hukum</option>
                    @foreach ($badan as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('badan_hukum', $item->kode_badan_usaha ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('badan_hukum')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.vendor.index') }}" class="btn btn-garis">Batal</a>
            </div>
        </form>
    </div>
@endsection
