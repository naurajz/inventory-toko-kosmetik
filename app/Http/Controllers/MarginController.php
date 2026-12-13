<?php

namespace App\Http\Controllers;

use App\Http\Request\MarginRequest;
use App\Services\MarginService;
use Illuminate\Http\Request;

class MarginController extends Controller
{
    public function __construct(private MarginService $layanan)
    {
    }

    public function index(Request $request)
    {
        $hasil = $this->layanan->daftar((int) $request->query('page', 1));

        return view('master.margin.index', [
            'aktif'   => $hasil['aktif'],
            'riwayat' => $hasil['riwayat'],
        ]);
    }

    public function store(MarginRequest $request)
    {
        $this->layanan->ganti((float) $request->validated()['persen']);

        return redirect()->route('admin.margin.index')->with('sukses', 'Margin penjualan berhasil diganti.');
    }
}
