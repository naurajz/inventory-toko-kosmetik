<?php

namespace App\Http\Controllers;

use App\Http\Request\RoleRequest;
use App\Services\RoleService;

class RoleController extends Controller
{
    public function __construct(private RoleService $layanan)
    {
    }

    public function index()
    {
        return view('master.role.index', ['data' => $this->layanan->daftar()]);
    }

    public function create()
    {
        return view('master.role.form');
    }

    public function store(RoleRequest $request)
    {
        $this->layanan->simpan($request->validated());

        return redirect()->route('admin.role.index')->with('sukses', 'Role berhasil ditambahkan.');
    }
}
