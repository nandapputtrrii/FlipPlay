<?php

namespace App\Http\Middleware;

use App\Exceptions\JwtAuthException;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * AUTENTIKASI: memastikan request membawa "Authorization: Bearer <jwt>" yang valid,
 * lalu menjadikan pemilik token sebagai pengguna saat ini ($request->user()).
 */
class AuthenticateJwt
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized('Token autentikasi tidak ditemukan. Sertakan header "Authorization: Bearer <token>".');
        }

        try {
            $payload = $this->jwt->parse($token);
        } catch (JwtAuthException $e) {
            return $this->unauthorized($e->getMessage());
        }

        $user = User::find($payload->sub);

        if (! $user) {
            return $this->unauthorized('Pengguna pemilik token tidak ditemukan.');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt', $payload); // dipakai logout untuk mencabut token ini

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json(['message' => $message], 401, ['WWW-Authenticate' => 'Bearer']);
    }
}
