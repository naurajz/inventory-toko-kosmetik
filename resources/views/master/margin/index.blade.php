
@extends('layouts.app')

@section('title', 'Margin Penjualan')

@section('content')
    <h1 class="h3 judul-halaman mb-3">Margin Penjualan</h1>

    @if (count($aktif) !== 1)
        <div class="alert alert-bahaya">
            Data margin tidak konsisten: ditemukan {{ count($aktif) }} margin aktif (seharusnya tepat satu).
            Ganti margin di bawah untuk memperbaikinya.
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-5">
            <div class="kartu h-100">
                <div class="text-muted-pink small">Margin aktif</div>
                @if (count($aktif) >= 1)
                    <div class="display-6 fw-bold judul-halaman">
                        {{ rtrim(rtrim(number_format($aktif[0]->persentase_margin, 2, ',', '.'), '0'), ',') }}%
                    </div>
                    <div class="text-muted-pink small">
                        Sejak {{ $aktif[0]->waktu_dibuat ? \Carbon\Carbon::parse($aktif[0]->waktu_dibuat)->format('d/m/Y H:i') : '-' }}
                    </div>
                @else
                    <div class="fw-bold">Belum ada margin aktif</div>
                @endif
            </div>
        </div>

        <div class="col-md-7">
            <div class="kartu h-100">
                <h2 class="h6 fw-bold mb-3">Ganti Margin</h2>
                <form method="POST" action="{{ route('admin.margin.store') }}" novalidate
                      onsubmit="return confirm('Ganti margin aktif dengan nilai baru?')">
                    @csrf
                    <label for="persen" class="form-label">Persen margin baru</label>
                    <div class="input-group">
                        <input type="text" id="persen" name="persen" inputmode="decimal" required
                               class="form-control @error('persen') is-invalid @enderror"
                               value="{{ old('persen') }}" placeholder="contoh: 10 atau 12.5">
                        <span class="input-group-text">%</span>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        @error('persen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text">Harus lebih dari 0 dan maksimal 100. Margin lama otomatis dinonaktifkan.</div>
                </form>
            </div>
        </div>
    </div>

    <div class="kartu">
        <h2 class="h6 fw-bold mb-3">Riwayat Margin</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:70px">#</th>
                        <th>Persen</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Dinonaktifkan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $m)
                        <tr>
                            <td>{{ $riwayat->firstItem() + $loop->index }}</td>
                            <td>{{ rtrim(rtrim(number_format($m->persentase_margin, 2, ',', '.'), '0'), ',') }}%</td>
                            <td>
                                @include('master.status', ['aktif' => ((int) $m->status_data === 1)])
                            </td>
                            <td>
                                {{ $m->waktu_dibuat ? \Carbon\Carbon::parse($m->waktu_dibuat)->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td>
                                {{ $m->waktu_diperbarui ? \Carbon\Carbon::parse($m->waktu_diperbarui)->format('d/m/Y H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted-pink py-4">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
