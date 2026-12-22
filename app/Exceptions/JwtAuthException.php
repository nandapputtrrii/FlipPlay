<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Token JWT tidak bisa dipakai (tidak ada, rusak, kedaluwarsa, atau sudah dicabut).
 * Pesannya aman ditampilkan ke klien.
 */
class JwtAuthException extends RuntimeException
{
    //
}
