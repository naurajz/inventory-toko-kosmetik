
@extends('layouts.app')

@section('title', 'Pengadaan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Pengadaan</h1>
        <a href="{{ route('pengadaan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Buat Pengadaan</a>
    </div>

    <div class="kartu">
        <form method="GET" action="{{ route('pengadaan.index') }}" class="row g-2 mb-3">
            <div class="col-sm-8 col-md-5 col-lg-3">
                <select name="status" class="form-select" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <option value="BS" @selected($status === 'BS')>Belum Selesai (Proses + Sebagian)</option>
                    @foreach ($label as $kode => $teks)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $teks }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">Terapkan</button>
                @if ($status !== '')
                    <a href="{{ route('pengadaan.index') }}" class="btn btn-garis">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Pengadaan</th><th>Tanggal</th><th>Vendor</th><th>Dibuat oleh</th>
                        <th class="text-end">Total</th><th>Status</th><th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $p)
                        <tr>
                            <td>#{{ $p->pengadaan_id }}</td>
                            <td>{{ $p->waktu_pengadaan ? \Carbon\Carbon::parse($p->waktu_pengadaan)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $vendor[(int) $p->pemasok_id] ?? '-' }}</td>
                            <td>{{ $pembuat[(int) $p->petugas_id] ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((int) $p->nilai_total, 0, ',', '.') }}</td>
                            <td>@include('pengadaan.status', ['kode' => $p->status_transaksi, 'label' => $label])</td>
                            <td class="text-end">
                                <a href="{{ route('pengadaan.show', $p->pengadaan_id) }}" class="btn btn-garis btn-sm">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted-pink py-4">Data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
