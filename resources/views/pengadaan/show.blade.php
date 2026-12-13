@extends('layouts.app')

@section('title', 'Detail Pengadaan #' . $p->pengadaan_id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 judul-halaman m-0">Pengadaan #{{ $p->pengadaan_id }}</h1>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pengadaan.index') }}" class="btn btn-garis"><i class="bi bi-arrow-left"></i> Kembali</a>

            @if ($boleh)
                <a href="{{ route('pengadaan.edit', $p->pengadaan_id) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> Koreksi</a>

                <form method="POST" action="{{ route('pengadaan.batal', $p->pengadaan_id) }}"
                      onsubmit="return confirm('Batalkan pengadaan ini? Data tidak dihapus, hanya statusnya menjadi Batal.')">
                    @csrf
                    <button type="submit" class="btn btn-garis"><i class="bi bi-x-circle"></i> Batalkan</button>
                </form>
            @endif
        </div>
    </div>

    @if (! $boleh && $alasan)
        <p class="text-muted-pink small">{{ $alasan }}</p>
    @endif

    <div class="kartu mb-3">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="text-muted-pink small">Tanggal</div>
                <div class="fw-bold">{{ $p->waktu_pengadaan ? \Carbon\Carbon::parse($p->waktu_pengadaan)->format('d/m/Y H:i') : '-' }}</div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="text-muted-pink small">Vendor</div>
                <div class="fw-bold">{{ $vendor }}</div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="text-muted-pink small">Dibuat oleh</div>
                <div class="fw-bold">{{ $pembuat }}</div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="text-muted-pink small">Status</div>
                <div>@include('pengadaan.status', ['kode' => $p->status_transaksi, 'label' => $label])</div>
            </div>
        </div>
    </div>

    <div class="kartu">
        <h2 class="h6 fw-bold mb-3">Rincian Barang</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:60px">#</th><th>Barang</th>
                        <th class="text-end">Jumlah</th><th class="text-end">Sisa</th>
                        <th class="text-end">Harga Satuan</th><th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($detail as $d)
                        @php $sisa = (int) ($d->kuantitas_tersisa ?? $d->kuantitas_pesan); @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $d->nama_barang ?? '-' }}</td>
                            <td class="text-end">{{ (int) $d->kuantitas_pesan }}</td>
                            <td class="text-end">
                                @if ($p->status_transaksi === 'B')
                                    -
                                @elseif ($sisa > 0)
                                    <span class="badge badge-peringatan">{{ $sisa }}</span>
                                @else
                                    <span class="badge badge-sukses">0</span>
                                @endif
                            </td>
                            <td class="text-end">Rp{{ number_format((int) $d->harga_per_unit, 0, ',', '.') }}</td>
                            <td class="text-end">Rp{{ number_format((int) $d->nilai_subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted-pink py-4">Belum ada rincian.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Subtotal</td>
                        <td class="text-end">Rp{{ number_format((int) $p->nilai_subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">PPN 11%</td>
                        <td class="text-end">Rp{{ number_format((int) $p->nilai_pajak, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total</td>
                        <td class="text-end fw-bold">Rp{{ number_format((int) $p->nilai_total, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
