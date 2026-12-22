<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Semua akun demo memakai password: password123
        $ani = $this->account('Ani', 'ani@flipplay.test', User::ROLE_USER);
        $this->account('Budi', 'budi@flipplay.test', User::ROLE_USER);

        // Dua creator, supaya aturan "hanya boleh mengelola konten sendiri" bisa diuji.
        $citra = $this->account('Nanda', 'creator@flipplay.test', User::ROLE_CREATOR);
        $this->account('Putri', 'creator2@flipplay.test', User::ROLE_CREATOR);

        // Katalog awal (dari Modul 3) dimiliki Citra.
        $this->call(MediaSeeder::class, parameters: ['ownerId' => $citra->id]);

        // Ani sudah punya satu media di koleksinya.
        $ani->collection()->syncWithoutDetaching(
            Media::where('title', 'Jujutsu Kaisen')->pluck('id')
        );
    }

    private function account(string $name, string $email, string $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => 'password123']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
