
@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Retur Vendor</h4>
    @if (in_array(session('nama_role'), ['Administrator', 'Staf Gudang'], true))
        <a href="{{ route('retur.create') }}" class="btn btn-pink">+ Buat Retur</a>
    @endif
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="P" @selected($status === 'P')>Belum Selesai</option>
            <option value="S" @selected($status === 'S')>Selesai</option>
        </select>
    </div>
</form>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Tanggal</th>
                    <th>Penerimaan</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($data as $r)
                <tr>
                    <td>#{{ $r->retur_id }}</td>
                    <td>{{ \Carbon\Carbon::parse($r->waktu_retur)->format('d/m/Y H:i') }}</td>
                    <td>#{{ $r->penerimaan_id }}</td>
                    <td>
                        @if ($r->status_transaksi === 'S')
                            <span class="badge badge-sukses">Selesai</span>
                        @else
                            <span class="badge badge-peringatan">Belum Selesai</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('retur.show', $r->retur_id) }}">Detail</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted">Belum ada retur.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $data->links() }}</div>
</div>
@endsection
