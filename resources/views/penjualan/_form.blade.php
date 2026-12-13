@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="card p-3">
    <form method="POST" action="{{ $action }}">
        @csrf
        @if (!empty($method))
            @method($method)
        @endif

        <div class="table-responsive">
            <table class="table table-pink align-middle">
                <thead>
                    <tr>
                        <th style="min-width:240px">Barang</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Stok</th>
                        <th style="width:130px">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="baris"></tbody>
            </table>
        </div>

        <button type="button" class="btn btn-outline-pink mb-3" id="tambah">+ Tambah Barang</button>

        <div class="text-end mb-3">
            <div>Subtotal: <strong id="t-sub">Rp0</strong></div>
            <div>PPN 11%: <strong id="t-ppn">Rp0</strong></div>
            <div>Total: <strong id="t-total">Rp0</strong></div>
        </div>

        <button class="btn btn-pink">{{ $tombol }}</button>
        <a href="{{ $batal }}" class="btn btn-outline-pink">Batal</a>
    </form>
</div>

<script>
const barang = @json($barang);
const awal = @json($awal);
const rp = n => 'Rp' + Math.round(n).toLocaleString('id-ID');
const tbody = document.getElementById('baris');
let urut = 0;

function tambah(id = '', jml = '') {
    const i = urut++;
    const tr = document.createElement('tr');

    const tdB = document.createElement('td');
    const sel = document.createElement('select');
    sel.name = `rows[${i}][idbarang]`;
    sel.className = 'form-select';
    sel.add(new Option('-- pilih barang --', ''));
    barang.forEach(b => sel.add(new Option(`${b.nama} (${b.satuan})`, b.id)));
    sel.value = id;
    tdB.appendChild(sel);

    const tdH = document.createElement('td'); tdH.className = 'text-end';
    const tdS = document.createElement('td'); tdS.className = 'text-end';

    const tdJ = document.createElement('td');
    const inp = document.createElement('input');
    inp.type = 'number'; inp.min = 1; inp.className = 'form-control';
    inp.name = `rows[${i}][jumlah]`; inp.value = jml;
    tdJ.appendChild(inp);

    const tdT = document.createElement('td'); tdT.className = 'text-end';

    const tdX = document.createElement('td');
    const x = document.createElement('button');
    x.type = 'button'; x.className = 'btn btn-sm btn-outline-pink'; x.textContent = 'Hapus';
    x.onclick = () => { tr.remove(); hitung(); };
    tdX.appendChild(x);

    tr.append(tdB, tdH, tdS, tdJ, tdT, tdX);
    tbody.appendChild(tr);

    function segar() {
        const b = barang.find(v => String(v.id) === sel.value);
        tdH.textContent = b ? rp(b.harga) : '-';
        tdS.textContent = b ? b.stok : '-';
        inp.max = b ? b.stok : '';
        tr.dataset.sub = b ? b.harga * (parseInt(inp.value) || 0) : 0;
        tdT.textContent = rp(tr.dataset.sub);
        hitung();
    }
    sel.onchange = segar;
    inp.oninput = segar;
    segar();
}

function hitung() {
    let sub = 0;
    tbody.querySelectorAll('tr').forEach(tr => sub += Number(tr.dataset.sub || 0));
    const ppn = Math.round(sub * 11 / 100);
    document.getElementById('t-sub').textContent = rp(sub);
    document.getElementById('t-ppn').textContent = rp(ppn);
    document.getElementById('t-total').textContent = rp(sub + ppn);
}

document.getElementById('tambah').onclick = () => tambah();
if (awal.length) { awal.forEach(r => tambah(r.idbarang ?? '', r.jumlah ?? '')); } else { tambah(); }
</script>
