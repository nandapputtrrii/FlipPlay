<?php

use App\Http\Middleware\AuthenticateJwt;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percayai proxy hosting agar URL yang dibuat API memakai https
        $middleware->trustProxies(at: '*');

        // Nama pendek untuk dipakai di routes/api.php
        $middleware->alias([
            'auth.jwt' => AuthenticateJwt::class,
            'role' => EnsureRole::class,
        ]);

        // Urutan eksekusi: login dicek dulu, lalu role, baru route-model binding.
        // Tanpa ini, request ke /creator/media/999 dijawab 404 padahal seharusnya 401 (tanpa token)
        // atau 403 (role salah). Keduanya disisipkan sebelum SubstituteBindings sesuai urutan tulis.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: AuthenticateJwt::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureRole::class);

        // CORS ditangani HandleCors bawaan Laravel; aturannya ada di config/cors.php.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Data tidak ditemukan.',
                ], 404);
            }
        });

        // Policy/Gate yang menolak -> 403 dengan pesan berbahasa Indonesia.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $message = $e->getMessage();

                return response()->json([
                    'message' => ($message === '' || $message === 'This action is unauthorized.')
                        ? 'Anda tidak memiliki hak akses untuk melakukan aksi ini.'
                        : $message,
                ], 403);
            }
        });
    })->create();
