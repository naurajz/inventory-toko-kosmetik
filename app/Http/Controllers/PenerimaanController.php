<?php

namespace App\Http\Controllers;

use App\Exceptions\GagalSimpan;
use App\Http\Request\PenerimaanRequest;
use App\Services\PenerimaanService;
use Illuminate\Http\Request;
use Throwable;

class PenerimaanController extends Controller
{
    public function __construct(private PenerimaanService $service)
    {
    }

    public function index(Request $request)
    {
        $penerimaan = $this->service->daftar((int) $request->query('page', 1));

        return view('penerimaan.index', compact('penerimaan'));
    }

    public function create(Request $request)
    {
        $pengadaan   = $this->service->pengadaanTersedia();
        $idpengadaan = (int) $request->query('idpengadaan', 0);
        $opsi        = $idpengadaan > 0 ? $this->service->opsiBarang($idpengadaan) : [];

        return view('penerimaan.create', compact('pengadaan', 'idpengadaan', 'opsi'));
    }

    public function store(PenerimaanRequest $request)
    {
        $data = $request->validated();

        try {
            $id = $this->service->simpan((int) $data['idpengadaan'], $data['jumlah']);
        } catch (GagalSimpan $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Penerimaan gagal disimpan.');
        }

        return redirect()->route('penerimaan.show', $id)
            ->with('sukses', 'Penerimaan disimpan sebagai Pending. Konfirmasi agar stok bertambah.');
    }

    public function show(int $id)
    {
        $data = $this->service->detail($id);

        return view('penerimaan.show', $data);
    }

    public function edit(int $id)
    {
        try {
            $data = $this->service->dataEdit($id);
        } catch (GagalSimpan $e) {
            return redirect()->route('penerimaan.show', $id)->with('error', $e->getMessage());
        }

        return view('penerimaan.edit', $data);
    }

    public function update(PenerimaanRequest $request, int $id)
    {
        $data = $request->validated();

        try {
            $this->service->perbarui($id, $data['jumlah']);
        } catch (GagalSimpan $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Penerimaan gagal diperbarui.');
        }

        return redirect()->route('penerimaan.show', $id)->with('sukses', 'Penerimaan berhasil diperbarui.');
    }

    public function konfirmasi(int $id)
    {
        try {
            $this->service->konfirmasi($id);
        } catch (GagalSimpan $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Penerimaan gagal dikonfirmasi.');
        }

        return redirect()->route('penerimaan.index')
            ->with('sukses', "Penerimaan #{$id} dikonfirmasi. Stok sudah bertambah.");
    }

    public function hapus(int $id)
    {
        try {
            $this->service->hapus($id);
        } catch (GagalSimpan $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Penerimaan gagal dihapus.');
        }

        return redirect()->route('penerimaan.index')
            ->with('sukses', "Penerimaan #{$id} dihapus.");
    }
}
