<?php

namespace App\Http\Controllers;

use App\Http\Request\UserRequest;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private UserService $layanan)
    {
    }

    public function index(Request $request)
    {
        $q = (string) $request->query('q', '');

        return view('master.user.index', [
            'data' => $this->layanan->daftar($q, (int) $request->query('page', 1)),
            'q'    => $q,
        ]);
    }

    public function create()
    {
        return view('master.user.form', ['item' => null, 'roles' => $this->layanan->daftarRole()]);
    }

    public function store(UserRequest $request)
    {
        $this->layanan->simpan($request->validated());

        return redirect()->route('admin.user.index')->with('sukses', 'User berhasil ditambahkan.');
    }

    public function edit($id)
    {
        return view('master.user.form', [
            'item'  => $this->layanan->ambil((int) $id),
            'roles' => $this->layanan->daftarRole(),
        ]);
    }

    public function update(UserRequest $request, $id)
    {
        $jumlah = $this->layanan->ubah((int) $id, $request->validated());

        return redirect()->route('admin.user.index')
            ->with('sukses', $jumlah > 0 ? 'User berhasil diperbarui.' : 'Tidak ada perubahan data.');
    }
}
