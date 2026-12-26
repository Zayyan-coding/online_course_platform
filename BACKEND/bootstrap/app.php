<?php

use App\Http\Middleware\CheckRole;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
   ->withRouting(
       web:__DIR__.'/../routes/web.php',
       api: __DIR__.'/../routes/api.php',
       commands: __DIR__.'/../routes/console.php',
       health: '/up',
   )
   ->withMiddleware(function (Middleware $middleware): void {

      $middleware->alias([
        'role' => CheckRole::class,
      ]);
   })
   ->withExceptions(function (Exceptions $exceptions): void {

   $exceptions->shouldRenderJsonWhen(
      fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
   );

   $exceptions->render(function (AuthenticationException $e) {
       return ApiResponse::error('Unauthenticated.', 401);
   });

   $exceptions->render(function (ValidationException $e) {
      return ApiResponse::error('Invalid field', 422, $e->errors());
   });

   $exceptions->render(function (NotFoundHttpException $e) {
      return ApiResponse::error('Not Found', 404);
   });

   })->create();
