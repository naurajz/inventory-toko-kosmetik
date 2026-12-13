<?php

namespace App\Services;

use App\Exceptions\GagalSimpan;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

abstract class Service
{
    protected const PER_HALAMAN = 10;

    // Pengecekan hak akses di sisi server (selain middleware).
    protected function pastikanAdmin(): void
    {
        if (session('nama_role') !== 'Administrator') {
            abort(403, 'Anda tidak berhak mengakses halaman ini.');
        }
    }

    protected function tolak(string $kolom, string $pesan): void
    {
        throw ValidationException::withMessages([$kolom => $pesan]);
    }

    // Semua error DB dijadikan pesan ramah. Validasi dan abort() diteruskan apa adanya.
    protected function tulis(callable $aksi)
    {
        try {
            return $aksi();
        } catch (ValidationException | GagalSimpan | HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new GagalSimpan('Data gagal disimpan. Silakan coba lagi.');
        }
    }

    protected function ambilSatu(string $view, string $kunci, int $id): object
    {
        $baris = DB::select("SELECT * FROM {$view} WHERE {$kunci} = ?", [$id]);

        if (! $baris) {
            abort(404);
        }

        return $baris[0];
    }

    protected function cari(array $baris, string $kata, array $kolom): array
    {
        $kata = mb_strtolower(trim($kata));

        if ($kata === '') {
            return $baris;
        }

        return array_values(array_filter($baris, function ($b) use ($kata, $kolom) {
            foreach ($kolom as $k) {
                if (str_contains(mb_strtolower((string) ($b->$k ?? '')), $kata)) {
                    return true;
                }
            }

            return false;
        }));
    }

    protected function paginasi(array $baris, int $halaman, string $kata = ''): LengthAwarePaginator
    {
        $halaman = max(1, $halaman);
        $potong  = array_slice($baris, ($halaman - 1) * self::PER_HALAMAN, self::PER_HALAMAN);

        $paginator = new LengthAwarePaginator($potong, count($baris), self::PER_HALAMAN, $halaman, [
            'path' => url()->current(),
        ]);

        return $kata !== '' ? $paginator->appends(['q' => $kata]) : $paginator;
    }

    /**
- UPDATE hanya kolom yang berubah. Nama kolom hanya dari $whitelist, nilai pakai ?.
- Mengembalikan jumlah kolom yang diubah.
     */
    protected function ubahKolom(string $tabel, string $kunci, int $id, array $lama, array $baru, array $whitelist): int
    {
        $set   = [];
        $nilai = [];

        foreach ($whitelist as $kolom) {
            if (! array_key_exists($kolom, $baru)) {
                continue;
            }

            if ((string) ($lama[$kolom] ?? '') === (string) $baru[$kolom]) {
                continue;
            }

            $set[]   = "`{$kolom}` = ?";
            $nilai[] = $baru[$kolom];
        }

        if (! $set) {
            return 0;
        }

        $nilai[] = $id;

        DB::statement("UPDATE `{$tabel}` SET " . implode(', ', $set) . " WHERE `{$kunci}` = ?", $nilai);

        return count($set);
    }
}
