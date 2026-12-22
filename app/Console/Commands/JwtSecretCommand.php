<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class JwtSecretCommand extends Command
{
    protected $signature = 'jwt:secret {--show : Tampilkan kunci saja tanpa menulis ke .env} {--force : Timpa JWT_SECRET yang sudah ada}';

    protected $description = 'Buat JWT_SECRET acak dan simpan ke file .env';

    public function handle(): int
    {
        $secret = Str::random(64);

        if ($this->option('show')) {
            $this->line($secret);

            return self::SUCCESS;
        }

        $path = base_path('.env');

        if (! is_file($path)) {
            $this->error('File .env tidak ditemukan. Salin dulu dari .env.example.');

            return self::FAILURE;
        }

        $env = file_get_contents($path);
        $exists = preg_match('/^JWT_SECRET=(.*)$/m', $env, $m) === 1;

        if ($exists && trim($m[1]) !== '' && ! $this->option('force')) {
            $this->warn('JWT_SECRET sudah ada. Gunakan --force untuk menimpanya (semua token lama jadi tidak valid).');

            return self::FAILURE;
        }

        $env = $exists
            ? preg_replace('/^JWT_SECRET=.*$/m', 'JWT_SECRET='.$secret, $env)
            : rtrim($env)."\n\nJWT_SECRET={$secret}\n";

        file_put_contents($path, $env);
        $this->info('JWT_SECRET berhasil dibuat.');

        return self::SUCCESS;
    }
}
