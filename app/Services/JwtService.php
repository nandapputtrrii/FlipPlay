<?php

namespace App\Services;

use App\Exceptions\JwtAuthException;
use App\Models\RevokedToken;
use App\Models\User;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

class JwtService
{
    /**
     * Terbitkan token baru untuk pengguna.
     *
     * @return array{token: string, expires_in: int}
     */
    public function issue(User $user): array
    {
        $now = time();
        $ttl = max(1, (int) config('jwt.ttl')) * 60;

        $payload = [
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->getKey(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => (string) Str::uuid(),
        ];

        return [
            'token' => JWT::encode($payload, $this->secret(), config('jwt.algo')),
            'expires_in' => $ttl,
        ];
    }

    /**
     * Verifikasi tanda tangan, masa berlaku, issuer, dan status pencabutan token.
     *
     * @throws JwtAuthException
     */
    public function parse(string $token): stdClass
    {
        try {
            // Algoritma dikunci di sini sehingga serangan "alg: none"/ganti algoritma tidak bisa lolos.
            $payload = JWT::decode($token, new Key($this->secret(), config('jwt.algo')));
        } catch (ExpiredException) {
            throw new JwtAuthException('Token sudah kedaluwarsa. Silakan login kembali.');
        } catch (Throwable) {
            throw new JwtAuthException('Token tidak valid.');
        }

        if (($payload->iss ?? null) !== config('jwt.issuer') || empty($payload->sub) || empty($payload->jti)) {
            throw new JwtAuthException('Token tidak valid.');
        }

        if (RevokedToken::where('jti', $payload->jti)->exists()) {
            throw new JwtAuthException('Token sudah tidak berlaku (pengguna telah logout).');
        }

        return $payload;
    }

    /**
     * Cabut token (logout). Baris yang sudah lewat masa berlakunya ikut dibersihkan,
     * karena token kedaluwarsa toh sudah ditolak oleh verifikasi "exp".
     */
    public function revoke(stdClass $payload): void
    {
        RevokedToken::where('expires_at', '<', now())->delete();

        RevokedToken::firstOrCreate(
            ['jti' => $payload->jti],
            ['expires_at' => now()->setTimestamp((int) $payload->exp)],
        );
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if (strlen($secret) < 32) {
            throw new \RuntimeException('JWT_SECRET belum diatur atau kurang dari 32 karakter. Jalankan: php artisan jwt:secret');
        }

        return $secret;
    }
}
