@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 judul-halaman mb-3">Dashboard</h1>

    <div class="kartu">
        <h2 class="h5 fw-bold mb-1">Halo, {{ session('username') }}!</h2>
        <p class="mb-2">Anda masuk sebagai <span class="badge-status badge-sukses">{{ session('nama_role') }}</span></p>
        <p class="text-muted-pink mb-0">Dashboard lengkap akan tersedia di tahap berikutnya.</p>
    </div>
@endsection
