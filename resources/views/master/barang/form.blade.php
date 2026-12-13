
@extends('layouts.app')

@section('title', $item ? 'Edit Barang' : 'Tambah Barang')

@section('content')
    <h1 class="h3 judul-halaman mb-3">{{ $item ? 'Edit Barang' : 'Tambah Barang' }}</h1>

    <div class="kartu" style="max-width:560px">
        <form method="POST" novalidate
              action="{{ $item ? route('admin.barang.update', $item->barang_id) : route('admin.barang.store') }}">
            @csrf
            @if ($item) @method('PUT') @endif

            <div class="mb-3">
                <label for="nama" class="form-label">Nama Barang</label>
                <input type="text" id="nama" name="nama" maxlength="45" required
                       class="form-control @error('nama') is-invalid @enderror"
                       value="{{ old('nama', $item->nama_barang ?? '') }}">
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Maksimal 45 karakter.</div>
            </div>

            <div class="mb-3">
                <label for="jenis" class="form-label">Jenis</label>
                <select id="jenis" name="jenis" required class="form-select @error('jenis') is-invalid @enderror">
                    <option value="">Pilih jenis</option>
                    @foreach ($jenis as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('jenis', $item->kode_jenis ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('jenis')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="idsatuan" class="form-label">Satuan</label>
                <select id="idsatuan" name="idsatuan" required class="form-select @error('idsatuan') is-invalid @enderror">
                    <option value="">Pilih satuan</option>
                    @foreach ($satuan as $s)
                        <option value="{{ $s->unit_id }}"
                            @selected((string) old('idsatuan', $item->unit_id ?? '') === (string) $s->unit_id)>
                            {{ $s->nama_unit }}{{ (int) $s->status_data === 1 ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
                @error('idsatuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <p class="text-muted-pink small mb-4">Harga diatur otomatis saat penerimaan barang, jadi tidak diisi di sini.</p>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.barang.index') }}" class="btn btn-garis">Batal</a>
            </div>
        </form>
    </div>
@endsection
