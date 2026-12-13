@php
    $kelas = ['P' => 'badge-peringatan', 'S' => 'badge-peringatan', 'F' => 'badge-sukses', 'B' => 'badge-bahaya'][$kode] ?? 'badge-abu';
@endphp
<span class="badge-status {{ $kelas }}">{{ $label[$kode] ?? $kode }}</span>
