@extends('layouts.app')

@section('content')
<h4 class="mb-3">
    Koreksi Penjualan #{{ $header->penjualan_id }}
    <span class="badge badge-peringatan">{{ $header->keterangan_status }}</span>
</h4>

@include('penjualan._form', [
    'action' => route('penjualan.update', $header->penjualan_id),
    'method' => 'PUT',
    'tombol' => 'Simpan Perubahan',
    'batal'  => route('penjualan.show', $header->penjualan_id),
])
@endsection
