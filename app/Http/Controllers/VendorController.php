<?php

namespace App\Http\Controllers;

use App\Http\Request\VendorRequest;
use App\Services\VendorService;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function __construct(private VendorService $layanan)
    {
    }

    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        return view('master.vendor.index', [
            'data'  => $this->layanan->daftar($q, (int) $request->query('page', 1)),
            'q'     => $q,
            'badan' => VendorService::BADAN,
        ]);
    }

    public function create()
    {
        return view('master.vendor.form', ['item' => null, 'badan' => VendorService::BADAN]);
    }

    public function store(VendorRequest $request)
    {
        $this->layanan->simpan($request->validated());

        return redirect()->route('admin.vendor.index')->with('sukses', 'Vendor berhasil ditambahkan.');
    }

    public function edit($id)
    {
        return view('master.vendor.form', [
            'item'  => $this->layanan->ambil((int) $id),
            'badan' => VendorService::BADAN,
        ]);
    }

    public function update(VendorRequest $request, $id)
    {
        $jumlah = $this->layanan->ubah((int) $id, $request->validated());

        return redirect()->route('admin.vendor.index')
            ->with('sukses', $jumlah > 0 ? 'Vendor berhasil diperbarui.' : 'Tidak ada perubahan data.');
    }

    public function status($id)
    {
        $aktif = $this->layanan->ubahStatus((int) $id);

        return back()->with('sukses', $aktif ? 'Vendor diaktifkan.' : 'Vendor dinonaktifkan.');
    }
}
