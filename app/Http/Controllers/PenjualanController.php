<?php

namespace App\Http\Controllers;

use App\Exceptions\GagalSimpan;
use App\Http\Request\PenjualanRequest;
use App\Services\PenjualanService;
use Illuminate\Http\Request;
use Throwable;

class PenjualanController extends Controller
{
    public function __construct(private PenjualanService $service)
    {
    }

    // Ubah baris view menjadi array sederhana untuk JS keranjang.
    private function petaBarang(array $baris): array
    {
        return array_map(fn ($b) => [
            'id'     => (int) $b->barang_id,
            'nama'   => $b->nama_barang,
            'satuan' => $b->nama_unit,
            'harga'  => (int) $b->harga_barang,
            'stok'   => (int) $b->jumlah_stok,
        ], $baris);
    }

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['P', 'C'], true) ? $request->query('status') : '';
        $cari   = trim((string) $request->query('cari', ''));

        $penjualan = $this->service->daftar((int) $request->query('page', 1), $status, $cari);

        return view('penjualan.index', compact('penjualan', 'status', 'cari'));
    }

    public function create()
    {
        $barang = $this->petaBarang($this->service->barangTersedia());
        $awal   = array_values((array) old('rows', []));

        return view('penjualan.create', compact('barang', 'awal'));
    }

    public function ringkasan(PenjualanRequest $request)
    {
        $rows = $request->validated()['rows'];

        try {
            $hitung = $this->service->ringkasan($rows);
        } catch (GagalSimpan $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return view('penjualan.ringkasan', ['hitung' => $hitung, 'rows' => $rows]);
    }

    public function store(PenjualanRequest $request)
    {
        $rows = $request->validated()['rows'];

        try {
            $id = $this->service->simpan($rows);
        } catch (GagalSimpan $e) {
            return redirect()->route('penjualan.create')->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('penjualan.create')->withInput()
                ->with('error', 'Penjualan gagal disimpan.');
        }

        return redirect()->route('penjualan.show', $id)
            ->with('sukses', 'Penjualan disimpan sebagai Pending. Konfirmasi agar stok berkurang.');
    }

    public function show(int $id)
    {
        return view('penjualan.show', $this->service->detail($id));
    }

    public function edit(int $id)
    {
        try {
            $data = $this->service->dataEdit($id);
        } catch (GagalSimpan $e) {
            return redirect()->route('penjualan.show', $id)->with('error', $e->getMessage());
        }

        $barang = $this->petaBarang($data['barang']);
        $awal   = old('rows') ? array_values((array) old('rows')) : $data['awal'];

        return view('penjualan.edit', [
            'header' => $data['header'],
            'barang' => $barang,
            'awal'   => $awal,
        ]);
    }

    public function update(PenjualanRequest $request, int $id)
    {
        $rows = $request->validated()['rows'];

        try {
            $this->service->perbarui($id, $rows);
        } catch (GagalSimpan $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Penjualan gagal diperbarui.');
        }

        return redirect()->route('penjualan.show', $id)->with('sukses', 'Penjualan berhasil diperbarui.');
    }

    public function konfirmasi(int $id)
    {
        try {
            $this->service->konfirmasi($id);
        } catch (GagalSimpan $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Penjualan gagal dikonfirmasi.');
        }

        return redirect()->route('penjualan.show', $id)
            ->with('sukses', "Penjualan #{$id} dikonfirmasi. Stok sudah berkurang.");
    }

    public function hapus(int $id)
    {
        try {
            $this->service->hapus($id);
        } catch (GagalSimpan $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Penjualan gagal dihapus.');
        }

        return redirect()->route('penjualan.index')
            ->with('sukses', "Penjualan #{$id} dihapus.");
    }
}
