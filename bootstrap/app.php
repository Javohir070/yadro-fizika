<?php

use App\Http\Middleware\IipBasicAuth;
use App\Http\Middleware\IipIpWhitelist;
use App\Http\Middleware\IipRequestLogger;
use App\Support\IipResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'iip.log' => IipRequestLogger::class,
            'iip.ip' => IipIpWhitelist::class,
            'iip.auth' => IipBasicAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Egov (IIP) yo'llarida har qanday xato ham TYdagi JSON formatda qaytadi
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/iip/*')) {
                return null;
            }

            $transactionId = IipResponse::transactionId($request);

            if (! $e instanceof HttpExceptionInterface) {
                return IipResponse::error(500, 'Serverdagi ichki xatolik', $transactionId);
            }

            return match ($e->getStatusCode()) {
                404 => IipResponse::error(404, 'Servis topilmadi', $transactionId, 999),
                405 => IipResponse::error(405, 'So‘rov metodi noto‘g‘ri', $transactionId, 999),
                408 => IipResponse::error(408, 'Servisni kutish vaqti tugadi', $transactionId),
                default => IipResponse::error($e->getStatusCode(), 'Boshqa xatolik', $transactionId, 999),
            };
        });
    })->create();
