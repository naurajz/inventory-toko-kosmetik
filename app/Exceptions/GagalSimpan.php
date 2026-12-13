<?php

namespace App\Exceptions;

use Exception;

class GagalSimpan extends Exception
{
    // Dipakai Controller yang tidak menangkapnya (misalnya Pengadaan):
    // kembali ke halaman sebelumnya dengan pesan error.
    public function render($request)
    {
        return back()->withInput()->with('error', $this->getMessage());
    }

    // Pesan ini sengaja ditampilkan ke user, jadi tidak perlu dilaporkan ke log.
    public function report(): bool
    {
        return true;
    }
}
