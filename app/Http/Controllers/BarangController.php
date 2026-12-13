<?php

namespace App\Http\Controllers;

use App\Services\BarangService;
use Illuminate\Http\Request;
use App\Http\Request\BarangRequest;

class BarangController extends Controller
{
    public function __construct(private BarangService $layanan)
    {
    }

    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        return view('master.barang.index', [
            'data'  => $this->layanan->daftar($q, (int) $request->query('page', 1)),
            'q'     => $q,
            'jenis' => BarangService::JENIS,
        ]);
    }

    public function create()
    {
        return view('master.barang.form', [
            'item'   => null,
            'satuan' => $this->layanan->opsiSatuan(null),
            'jenis'  => BarangService::JENIS,
        ]);
    }

    public function store(BarangRequest $request)
    {
        $this->layanan->simpan($request->validated());

        return redirect()->route('admin.barang.index')->with('sukses', 'Barang berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $item = $this->layanan->ambil((int) $id);

        return view('master.barang.form', [
            'item'   => $item,
            'satuan' => $this->layanan->opsiSatuan((int) $item->unit_id),
            'jenis'  => BarangService::JENIS,
        ]);
    }

    public function update(BarangRequest $request, $id)
    {
        $jumlah = $this->layanan->ubah((int) $id, $request->validated());

        return redirect()->route('admin.barang.index')
            ->with('sukses', $jumlah > 0 ? 'Barang berhasil diperbarui.' : 'Tidak ada perubahan data.');
    }

    public function status($id)
    {
        $aktif = $this->layanan->ubahStatus((int) $id);

        return back()->with('sukses', $aktif ? 'Barang diaktifkan.' : 'Barang dinonaktifkan.');
    }
}
