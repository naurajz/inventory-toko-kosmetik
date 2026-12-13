<?php

namespace App\Http\Controllers;

use App\Http\Request\FilterKartuStokRequest;
use App\Services\StokService;
use Illuminate\Http\Request;

class StokController extends Controller
{
    public function __construct(private StokService $service)
    {
    }

    public function index(Request $request)
    {
        $kategori = $request->query('kategori');
        $jenis    = $request->query('jenis');

        $f = [
            'kategori' => in_array($kategori, ['Habis', 'Menipis', 'Aman'], true) ? $kategori : null,
            'jenis'    => in_array($jenis, ['S', 'M', 'B', 'H'], true) ? $jenis : null,
            'cari'     => mb_substr(trim((string) $request->query('cari', '')), 0, 45),
        ];
        $halaman = max(1, (int) $request->query('page', 1));

        return view('stok.index', [
            'data' => $this->service->daftar($halaman, $f),
            'f'    => $f,
        ]);
    }

    public function kartu(FilterKartuStokRequest $request)
    {
        $idbarang = (int) $request->input('idbarang', 0);
        $dari     = $request->input('dari');
        $sampai   = $request->input('sampai');

        $hasil = $idbarang > 0 ? $this->service->kartu($idbarang, $dari, $sampai) : null;

        return view('stok.kartu', [
            'opsi'     => $this->service->opsiBarang(),
            'idbarang' => $idbarang,
            'dari'     => $dari,
            'sampai'   => $sampai,
            'hasil'    => $hasil,
        ]);
    }
}
