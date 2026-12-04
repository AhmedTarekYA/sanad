<?php

use App\Http\Middleware\CheckIfAdmin;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CrmPermission;
use App\Http\Middleware\DeveloperOnly;
use App\Http\Middleware\LogViewerMiddleware;
use App\Http\Middleware\RevalidateBackHistory;
use App\Http\Middleware\SetAdminLocalization;
use App\Http\Middleware\TrackVisitor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/commands.php'));
            Route::middleware('web')->group(base_path('routes/dashboard.php'));
            Route::middleware('web')->group(base_path('routes/config.php'));
            Route::middleware('web')->group(base_path('routes/crm.php'));
        },
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            TrackVisitor::class,
        ]);

        $middleware->validateCsrfTokens(except: ['whatsapp/webhook']);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->getHost() === config('app.crm_domain')) {
                return route('crm.login');
            }

            return route('admin.form.login');
        });

        $middleware->alias([
            'admin' => CheckIfAdmin::class,
            'developer' => DeveloperOnly::class,
            'preventBack' => RevalidateBackHistory::class,
            'adminLocale' => SetAdminLocalization::class,
            'localize' => LaravelLocalizationRoutes::class,
            'localizationRedirect' => LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => LocaleSessionRedirect::class,
            'localeCookieRedirect' => LocaleCookieRedirect::class,
            'localeViewPath' => LaravelLocalizationViewPath::class,
            'checkPermission' => CheckPermission::class,
            'crmPermission' => CrmPermission::class,
            'logviewer' => LogViewerMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $statusCode = $response->getStatusCode();

            if ($request->getHost() !== config('app.crm_domain')
                || ! in_array($statusCode, [500, 422], true)
                || $request->expectsJson()
                || $request->is('api/*')
                || str_contains($response->headers->get('Content-Type', ''), 'json')
                || ($statusCode === 500 && config('app.debug'))) {
                return $response;
            }

            $response->setContent(view('crm.error', ['statusCode' => $statusCode])->render());
            $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
            $response->headers->set('Cache-Control', 'no-store, private');

            return $response;
        });
    })->create();
