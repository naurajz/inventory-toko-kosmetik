
@extends('layouts.app')

@section('title', $item ? 'Edit User' : 'Tambah User')

@section('content')
    @php $kunciRole = $item && (int) $item->user_id === (int) session('iduser'); @endphp

    <h1 class="h3 judul-halaman mb-3">{{ $item ? 'Edit User' : 'Tambah User' }}</h1>

    <div class="kartu" style="max-width:560px">
        <form method="POST" novalidate autocomplete="off"
              action="{{ $item ? route('admin.user.update', $item->user_id) : route('admin.user.store') }}">
            @csrf
            @if ($item) @method('PUT') @endif

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" maxlength="45" required autocomplete="off"
                       class="form-control @error('username') is-invalid @enderror"
                       value="{{ old('username', $item->nama_pengguna ?? '') }}">
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Maksimal 45 karakter.</div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" maxlength="72" autocomplete="new-password"
                       {{ $item ? '' : 'required' }}
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">
                    {{ $item ? 'Kosongkan jika tidak ingin mengubah password. ' : '' }}Minimal 8, maksimal 72 karakter.
                </div>
            </div>

            <div class="mb-4">
                <label for="idrole" class="form-label">Role</label>
                <select id="idrole" name="idrole" required {{ $kunciRole ? 'disabled' : '' }}
                        class="form-select @error('idrole') is-invalid @enderror">
                    <option value="">Pilih role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->role_id }}"
                            @selected((string) old('idrole', $item->idrole ?? '') === (string) $r->role_id)>{{ $r->nama_hak_akses }}</option>
                    @endforeach
                </select>
                @if ($kunciRole)
                    <input type="hidden" name="idrole" value="{{ $item->idrole }}">
                    <div class="form-text">Role akun yang sedang login tidak dapat diubah.</div>
                @endif
                @error('idrole')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.user.index') }}" class="btn btn-garis">Batal</a>
            </div>
        </form>
    </div>
@endsection
