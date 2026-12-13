
@extends('layouts.app')

@section('title', $item ? 'Koreksi Pengadaan' : 'Buat Pengadaan')

@section('content')
    @php
        $baris            = old('items') ? array_values(old('items')) : $barisAwal;
        $idvendorTerpilih = (string) old('idvendor', $item->pemasok_id ?? '');
    @endphp

    <h1 class="h3 judul-halaman mb-3">
        {{ $item ? 'Koreksi Pengadaan #' . $item->pengadaan_id : 'Buat Pengadaan' }}
    </h1>

    @if ($errors->any())
        <div class="alert alert-bahaya" role="alert">
            <ul class="mb-0 ps-3">
                @foreach (array_unique($errors->all()) as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" id="form-pengadaan" novalidate
          action="{{ $item ? route('pengadaan.update', $item->pengadaan_id) : route('pengadaan.store') }}">
        @csrf
        @if ($item) @method('PUT') @endif

        <div class="kartu mb-3" style="max-width:560px">
            <label for="idvendor" class="form-label">Vendor</label>
            <select id="idvendor" name="idvendor" required class="form-select @error('idvendor') is-invalid @enderror">
                <option value="">Pilih vendor</option>
                @foreach ($vendor as $v)
                    <option value="{{ $v->vendor_id }}" @selected($idvendorTerpilih === (string) $v->vendor_id)>
                        {{ $v->nama_perusahaan }}{{ $v->status_data === 'A' ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Hanya vendor aktif yang dapat dipilih untuk pengadaan baru.</div>
        </div>

        <div class="kartu mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold m-0">Barang</h2>
                <button type="button" class="btn btn-garis btn-sm" id="tambah-baris"><i class="bi bi-plus-lg"></i> Tambah Barang</button>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width:220px">Barang</th>
                            <th style="width:140px" class="text-end">Jumlah</th>
                            <th style="width:180px" class="text-end">Harga Satuan (Rp)</th>
                            <th style="width:160px" class="text-end">Subtotal</th>
                            <th style="width:50px"></th>
                        </tr>
                    </thead>
                    <tbody id="baris-barang"></tbody>
                </table>
            </div>

            <div id="peringatan" class="text-danger small mt-2" role="alert"></div>
        </div>

        <div class="kartu mb-3" style="max-width:420px">
            <div class="d-flex justify-content-between"><span>Subtotal</span><span id="sum-sub">Rp0</span></div>
            <div class="d-flex justify-content-between"><span>PPN 11%</span><span id="sum-ppn">Rp0</span></div>
            <hr class="my-2">
            <div class="d-flex justify-content-between fw-bold"><span>Total</span><span id="sum-total">Rp0</span></div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary" id="tombol-simpan">Simpan</button>
            <a href="{{ $item ? route('pengadaan.show', $item->pengadaan_id) : route('pengadaan.index') }}" class="btn btn-garis">Batal</a>
        </div>
    </form>

    <template id="tpl-baris">
        <tr class="baris">
            <td>
                <select name="items[__i__][idbarang]" class="form-select inp-barang" required>
                    <option value="">Pilih barang</option>
                    @foreach ($barang as $b)
                        <option value="{{ $b->barang_id }}">
                            {{ $b->nama_barang }}{{ (int) $b->status_data === 1 ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" name="items[__i__][jumlah]" class="form-control text-end inp-jumlah" min="1" max="2147483647" step="1" required></td>
            <td><input type="number" name="items[__i__][harga_satuan]" class="form-control text-end inp-harga" min="1" max="2147483647" step="1" required></td>
            <td class="text-end sub">Rp0</td>
            <td><button type="button" class="btn btn-garis btn-sm hapus" aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button></td>
        </tr>
    </template>
@endsection

@push('scripts')
<script>
(function () {
    const MAKS = 2147483647;
    const awal = @json(array_values($baris));
    const tbody = document.getElementById('baris-barang');
    const tpl = document.getElementById('tpl-baris');
    const peringatan = document.getElementById('peringatan');
    const tombol = document.getElementById('tombol-simpan');
    const form = document.getElementById('form-pengadaan');
    let indeks = 0;

    const rp = n => 'Rp' + Math.round(n).toLocaleString('id-ID');

    function tambah(data) {
        const tr = tpl.content.firstElementChild.cloneNode(true);
        const i = indeks++;
        tr.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace('__i__', i);
        });

        if (data) {
            tr.querySelector('.inp-barang').value = data.idbarang ?? '';
            tr.querySelector('.inp-jumlah').value = data.jumlah ?? '';
            tr.querySelector('.inp-harga').value = data.harga_satuan ?? '';
        }

        tbody.appendChild(tr);
        hitung();
    }

    function hitung() {
        let sub = 0;
        let lewat = false;
        const dipakai = {};
        let ganda = false;

        tbody.querySelectorAll('tr.baris').forEach(tr => {
            const j = parseInt(tr.querySelector('.inp-jumlah').value, 10);
            const h = parseInt(tr.querySelector('.inp-harga').value, 10);
            const s = (j > 0 && h > 0) ? j * h : 0;

            tr.querySelector('.sub').textContent = rp(s);
            if (s > MAKS) lewat = true;
            sub += s;

            const idb = tr.querySelector('.inp-barang').value;
            if (idb) {
                if (dipakai[idb]) ganda = true;
                dipakai[idb] = true;
            }
        });

        const ppn = Math.round(sub * 11 / 100);
        const total = sub + ppn;
        if (total > MAKS) lewat = true;

        document.getElementById('sum-sub').textContent = rp(sub);
        document.getElementById('sum-ppn').textContent = rp(ppn);
        document.getElementById('sum-total').textContent = rp(total);

        let pesan = '';
        if (lewat) pesan = 'Total melebihi batas 2.147.483.647. Kurangi jumlah atau harga.';
        else if (ganda) pesan = 'Barang yang sama tidak boleh dipilih lebih dari sekali.';

        peringatan.textContent = pesan;
        tombol.disabled = lewat || ganda;
    }

    tbody.addEventListener('input', hitung);
    tbody.addEventListener('change', hitung);

    tbody.addEventListener('click', function (e) {
        const tombolHapus = e.target.closest('.hapus');
        if (!tombolHapus) return;

        tombolHapus.closest('tr').remove();
        if (tbody.querySelectorAll('tr.baris').length === 0) tambah(null);
        hitung();
    });

    document.getElementById('tambah-baris').addEventListener('click', () => tambah(null));

    form.addEventListener('submit', function () {
        tombol.disabled = true;
    });

    if (awal.length) awal.forEach(tambah);
    else tambah(null);
})();
</script>
@endpush
