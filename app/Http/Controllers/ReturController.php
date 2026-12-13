<?php

namespace App\Http\Controllers;

use App\Exceptions\GagalSimpan;
use App\Http\Request\SimpanReturRequest;
use App\Services\ReturService;
use Illuminate\Http\Request;

class ReturController extends Controller
{
    public function __construct(private ReturService $service)
    {
    }

    public function index(Request $request)
    {
        $status  = $request->query('status');
        $status  = in_array($status, ['P', 'S'], true) ? $status : null;
        $halaman = max(1, (int) $request->query('page', 1));

        return view('retur.index', [
            'data'   => $this->service->daftar($halaman, $status),
            'status' => $status,
        ]);
    }

    public function create(Request $request)
    {
        $idpenerimaan = (int) $request->query('idpenerimaan', 0);

        return view('retur.create', [
            'penerimaan'   => $this->service->penerimaanTersedia(),
            'idpenerimaan' => $idpenerimaan,
            'barang'       => $idpenerimaan > 0 ? $this->service->opsiBarang($idpenerimaan) : [],
        ]);
    }

    public function store(SimpanReturRequest $request)
    {
        try {
            $id = $this->service->simpan((int) $request->input('idpenerimaan'), $request->input('item', []));
        } catch (GagalSimpan $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('retur.show', $id)->with('sukses', "Retur #{$id} berhasil disimpan.");
    }

    public function show(int $id)
    {
        return view('retur.show', $this->service->detail($id));
    }

    public function selesaikan(int $id)
    {
        try {
            $this->service->selesaikan($id);
        } catch (GagalSimpan $e) {
            return redirect()->route('retur.show', $id)->with('error', $e->getMessage());
        }

        return redirect()->route('retur.show', $id)->with('sukses', "Retur #{$id} ditandai selesai.");
    }
}
