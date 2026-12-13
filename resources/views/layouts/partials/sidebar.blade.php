@php
    $daftarMenu = [
        'Administrator' => [
            ['label' => 'Dashboard',        'ikon' => 'house-heart',       'route' => 'admin.dashboard',     'grup' => null],
            ['label' => 'Role',             'ikon' => 'shield-check',      'route' => 'admin.role.index',    'pola' => 'admin.role.*',   'grup' => 'Master Data'],
            ['label' => 'Satuan',           'ikon' => 'rulers',            'route' => 'admin.satuan.index',  'pola' => 'admin.satuan.*', 'grup' => 'Master Data'],
            ['label' => 'Vendor',           'ikon' => 'shop',              'route' => 'admin.vendor.index',  'pola' => 'admin.vendor.*', 'grup' => 'Master Data'],
            ['label' => 'User',             'ikon' => 'person-gear',       'route' => 'admin.user.index',    'pola' => 'admin.user.*',   'grup' => 'Master Data'],
            ['label' => 'Margin Penjualan', 'ikon' => 'percent',           'route' => 'admin.margin.index',  'pola' => 'admin.margin.*', 'grup' => 'Master Data'],
            ['label' => 'Barang',           'ikon' => 'tags',              'route' => 'admin.barang.index',  'pola' => 'admin.barang.*', 'grup' => 'Master Data'],
            ['label' => 'Pengadaan',        'ikon' => 'cart-plus',         'route' => 'pengadaan.index',     'pola' => 'pengadaan.*',    'grup' => 'Transaksi'],
            ['label' => 'Penerimaan',       'ikon' => 'box-arrow-in-down', 'route' => 'penerimaan.index',    'pola' => 'penerimaan.*',   'grup' => 'Transaksi'],
            ['label' => 'Penjualan',        'ikon' => 'receipt',           'route' => 'penjualan.index',     'pola' => 'penjualan.*',    'grup' => 'Transaksi'],
            ['label' => 'Retur',            'ikon' => 'arrow-return-left', 'route' => 'retur.index',         'pola' => 'retur.*',        'grup' => 'Transaksi'],
            ['label' => 'Stok',       'ikon' => 'boxes',        'route' => 'stok.index',  'pola' => 'stok.*',  'grup' => 'Persediaan'],
            ['label' => 'Kartu Stok', 'ikon' => 'journal-text', 'route' => 'kartu.index', 'pola' => 'kartu.*', 'grup' => 'Persediaan'],        ],
        'Staf Gudang' => [
            ['label' => 'Dashboard',  'ikon' => 'house-heart',       'route' => 'gudang.dashboard', 'grup' => null],
            ['label' => 'Pengadaan',  'ikon' => 'cart-plus',         'route' => 'pengadaan.index',  'pola' => 'pengadaan.*',  'grup' => 'Transaksi'],
            ['label' => 'Penerimaan', 'ikon' => 'box-arrow-in-down', 'route' => 'penerimaan.index', 'pola' => 'penerimaan.*', 'grup' => 'Transaksi'],
            ['label' => 'Retur',      'ikon' => 'arrow-return-left', 'route' => 'retur.index',      'pola' => 'retur.*',      'grup' => 'Transaksi'],
            ['label' => 'Stok',       'ikon' => 'boxes',        'route' => 'stok.index',  'pola' => 'stok.*',  'grup' => 'Persediaan'],
            ['label' => 'Kartu Stok', 'ikon' => 'journal-text', 'route' => 'kartu.index', 'pola' => 'kartu.*', 'grup' => 'Persediaan'],        ],
        'Kasir' => [
            ['label' => 'Dashboard',  'ikon' => 'house-heart',  'route' => 'kasir.dashboard', 'grup' => null],
            ['label' => 'Penjualan',  'ikon' => 'receipt',      'route' => 'penjualan.index', 'pola' => 'penjualan.*', 'grup' => 'Transaksi'],
            ['label' => 'Stok',       'ikon' => 'boxes',        'route' => 'stok.index',  'pola' => 'stok.*',  'grup' => 'Persediaan'],
            ['label' => 'Kartu Stok', 'ikon' => 'journal-text', 'route' => 'kartu.index', 'pola' => 'kartu.*', 'grup' => 'Persediaan'],        ],
    ];

    $menu = $daftarMenu[session('nama_role')] ?? [];
    $grupSebelumnya = null;
@endphp

<div class="sidebar-col">
    <div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="offcanvas-header d-lg-none">
            <h5 class="offcanvas-title fw-bold" id="sidebarLabel">Menu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body">
            <nav class="w-100 p-3">
                @foreach ($menu as $item)
                    @if ($item['grup'] !== $grupSebelumnya)
                        @if ($item['grup'])
                            <div class="menu-grup">{{ $item['grup'] }}</div>
                        @endif
                        @php $grupSebelumnya = $item['grup']; @endphp
                    @endif

                    @if ($item['route'])
                        <a href="{{ route($item['route']) }}"
                           class="menu-item {{ request()->routeIs($item['pola'] ?? $item['route']) ? 'aktif' : '' }}">
                            <i class="bi bi-{{ $item['ikon'] }}"></i>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span class="menu-item menu-nonaktif" aria-disabled="true">
                            <i class="bi bi-{{ $item['ikon'] }}"></i>
                            <span>{{ $item['label'] }}</span>
                            <small class="badge-segera">segera</small>
                        </span>
                    @endif
                @endforeach
            </nav>
        </div>
    </div>
</div>
