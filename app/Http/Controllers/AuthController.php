<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private JwtService $jwt)
    {
    }

    /**
     * POST /api/register - publik. Akun baru selalu berrole "user".
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = User::ROLE_USER;
        $user->save();

        return $this->tokenResponse($user, 'Registrasi berhasil.', 201);
    }

    /**
     * POST /api/login - publik. Mengembalikan access token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Pesan sengaja sama untuk email tidak terdaftar / password salah (tidak membocorkan email mana yang ada).
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        return $this->tokenResponse($user, 'Login berhasil.');
    }

    /**
     * POST /api/logout - protected. Token yang dipakai dicabut sehingga tidak bisa dipakai lagi.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->jwt->revoke($request->attributes->get('jwt'));

        return response()->json(['message' => 'Logout berhasil. Token sudah tidak berlaku.']);
    }

    /**
     * GET /api/me - protected. Profil pengguna pemilik token.
     */
    public function me(Request $request): ProfileResource
    {
        return ProfileResource::make($request->user());
    }

    private function tokenResponse(User $user, string $message, int $status = 200): JsonResponse
    {
        $issued = $this->jwt->issue($user);

        return response()->json([
            'message' => $message,
            'user' => ProfileResource::make($user)->resolve(),
            'access_token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_in' => $issued['expires_in'],
        ], $status);
    }
}
