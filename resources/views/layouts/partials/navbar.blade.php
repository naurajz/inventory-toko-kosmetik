<nav class="navbar app-navbar sticky-top px-3">
    <div class="d-flex align-items-center gap-2">
        <button class="btn-ikon d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>
        <a class="navbar-brand m-0" href="{{ route('dashboard') }}">
            <i class="bi bi-flower1"></i> Toko Kosmetik
        </a>
    </div>

    <div class="d-flex align-items-center gap-3">
        <div class="text-end lh-sm d-none d-sm-block">
            <div class="fw-bold">{{ session('username') }}</div>
            <small class="text-muted-pink">{{ session('nama_role') }}</small>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-garis btn-sm">
                <i class="bi bi-box-arrow-right"></i> Keluar
            </button>
        </form>
    </div>
</nav>
