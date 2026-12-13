<?php

namespace App\Http\Controllers;

use App\Http\Request\SatuanRequest;
use App\Services\SatuanService;
use Illuminate\Http\Request;

class SatuanController extends Controller
{
    public function __construct(private SatuanService $layanan)
    {
    }

    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        return view('master.satuan.index', [
            'data' => $this->layanan->daftar($q, (int) $request->query('page', 1)),
            'q'    => $q,
        ]);
    }

    public function create()
    {
        return view('master.satuan.form', ['item' => null]);
    }

    public function store(SatuanRequest $request)
    {
        $this->layanan->simpan($request->validated());

        return redirect()->route('admin.satuan.index')->with('sukses', 'Satuan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        return view('master.satuan.form', ['item' => $this->layanan->ambil((int) $id)]);
    }

    public function update(SatuanRequest $request, $id)
    {
        $jumlah = $this->layanan->ubah((int) $id, $request->validated());

        return redirect()->route('admin.satuan.index')
            ->with('sukses', $jumlah > 0 ? 'Satuan berhasil diperbarui.' : 'Tidak ada perubahan data.');
    }

    public function status($id)
    {
        $aktif = $this->layanan->ubahStatus((int) $id);

        return back()->with('sukses', $aktif ? 'Satuan diaktifkan.' : 'Satuan dinonaktifkan.');
    }
}















