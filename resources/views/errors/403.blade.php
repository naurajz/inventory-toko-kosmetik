<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 | Akses Ditolak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pink-soft.css') }}" rel="stylesheet">
</head>
<body>
    <div class="halaman-tengah">
        <div class="kartu kartu-sempit text-center">
            <div class="logo-bulat"><i class="bi bi-shield-lock"></i></div>
            <h1 class="h2 judul-halaman mb-1">403</h1>
            <p class="fw-bold mb-1">Akses ditolak</p>
            <p class="text-muted-pink">Anda tidak berhak mengakses halaman ini.</p>
            <a href="{{ url('/dashboard') }}" class="btn btn-primary">Kembali ke Dashboard</a>
        </div>
    </div>
</body>
</html>
