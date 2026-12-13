@extends('layouts.app')

@section('content')
<h4 class="mb-3">Penjualan Baru</h4>

<p class="text-muted">
    Penjualan akan disimpan sebagai <strong>Pending</strong>. Stok baru berkurang setelah Anda menekan <strong>Konfirmasi</strong>.
</p>

@include('penjualan._form', [
    'action' => route('penjualan.ringkasan'),
    'method' => null,
    'tombol' => 'Lihat Ringkasan',
    'batal'  => route('penjualan.index'),
])
@endsection
