<?php

namespace App\Http\Controllers;

use App\Http\Request\PengadaanRequest;
use App\Services\PengadaanService;
use Illuminate\Http\Request;

class PengadaanController extends Controller
{
    private const PESAN_TOTAL = 'Peringatan: total di database berbeda dari perhitungan di form. Periksa kembali data pengadaan ini.';

    public function __construct(private PengadaanService $layanan)
    {
    }

    public function index(Request $request)
    {
        $hasil = $this->layanan->daftar((string) $request->query('status', ''), (int) $request->query('page', 1));

        return view('pengadaan.index', $hasil + ['label' => PengadaanService::STATUS]);
    }

    public function create()
    {
        return view('pengadaan.form', $this->layanan->opsiBuat() + ['item' => null, 'barisAwal' => []]);
    }

    public function store(PengadaanRequest $request)
    {
        $hasil = $this->layanan->simpan($request->validated());

        $balik = redirect()->route('pengadaan.show', $hasil['id'])->with('sukses', 'Pengadaan berhasil disimpan.');

        return $hasil['cocok'] ? $balik : $balik->with('error', self::PESAN_TOTAL);
    }

    public function show($id)
    {
        return view('pengadaan.show', $this->layanan->detail((int) $id) + ['label' => PengadaanService::STATUS]);
    }

    public function edit($id)
    {
        return view('pengadaan.form', $this->layanan->dataKoreksi((int) $id));
    }

    public function update(PengadaanRequest $request, $id)
    {
        $hasil = $this->layanan->koreksi((int) $id, $request->validated());

        if (! $hasil['berubah']) {
            return redirect()->route('pengadaan.show', $id)->with('sukses', 'Tidak ada perubahan data.');
        }

        $balik = redirect()->route('pengadaan.show', $id)->with('sukses', 'Pengadaan berhasil dikoreksi.');

        return $hasil['cocok'] ? $balik : $balik->with('error', self::PESAN_TOTAL);
    }

    public function batal($id)
    {
        $this->layanan->batal((int) $id);

        return redirect()->route('pengadaan.show', $id)->with('sukses', 'Pengadaan berhasil dibatalkan.');
    }
}
