<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct(private DashboardService $service)
    {
    }

    // GET /dashboard: arahkan sesuai role dari v_data_user
    public function index()
    {
        $iduser = session('iduser');

        $baris = DB::select(
            'SELECT user_id, nama_pengguna, role_id, role_name
             FROM v_data_user
             WHERE user_id = ?
             LIMIT 1',
            [$iduser]
        );

        $user = $baris[0] ?? null;

        if (! $user) {
            abort(403);
        }

        $rute = match ($user->role_name) {
            'Administrator' => 'admin.dashboard',
            'Staf Gudang'   => 'gudang.dashboard',
            'Kasir'         => 'kasir.dashboard',
            default         => abort(403),
        };

        return redirect()->route($rute);
    }

    // Dashboard per role: admin.dashboard, gudang.dashboard, kasir.dashboard
    public function tampil()
    {
        return view('dashboard.index', $this->service->untukRole());
    }
}
