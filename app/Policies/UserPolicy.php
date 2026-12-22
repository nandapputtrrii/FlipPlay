<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Koleksi media bersifat pribadi: hanya pemiliknya yang boleh menambah/menghapus/melihat.
     */
    public function manageCollection(User $auth, User $target): Response
    {
        return $auth->is($target)
            ? Response::allow()
            : Response::deny('Anda hanya dapat mengakses koleksi milik Anda sendiri.');
    }
}
