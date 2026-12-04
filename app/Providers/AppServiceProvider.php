<?php

namespace App\Providers;

use App\Models\Sanad\ConsultationRequest;
use App\Models\Sanad\MainSetting;
use App\Models\Sanad\Setting;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Repositories\Sanad\WhatsappBusinessCloudApiRepository;
use App\Services\CRM\CrmAccountService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            WhatsappBusinessRepositoryInterface::class,
            WhatsappBusinessCloudApiRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Register custom migration paths
        $migrationsPath = database_path('migrations');
        $directories = glob($migrationsPath.'/*', GLOB_ONLYDIR);
        $paths = array_merge([$migrationsPath], $directories);

        $this->loadMigrationsFrom($paths);
        // تسجيل الإعدادات كـ Singleton
        $this->app->singleton('settings', function () {
            return Setting::with('translations')->first();
        });

        // تسجيل الإعدادات الرئيسية كـ Singleton
        $this->app->singleton('main_setting', function () {
            return MainSetting::with('translations')->first();
        });

        // تسجيل صلاحيات المستخدم كـ Singleton
        $this->app->singleton('user_permission_list', function () {
            if (Auth::guard('admin')->user() && Auth::guard('admin')->user()->roles->count() > 0) {
                return Auth::guard('admin')->user()->roles->first()->permissions->pluck('name')->toArray();
            }

            return [];
        });

        // مشاركة البيانات مع جميع الـ Views
        View::composer('*', function ($view) {
            if ($view->name() === 'crm.error') {
                return;
            }

            $view->with('settings', app('settings'));
            $view->with('main_setting', app('main_setting'));
            $view->with('user_permission_list', app('user_permission_list'));
            $view->with('consultationUnreadCount', ConsultationRequest::where('is_read', false)->count());
        });

        View::composer('crm.partials.header', function (\Illuminate\View\View $view): void {
            $user = Auth::guard('crm')->user();

            if ($user !== null) {
                $view->with('crmSubscription', app(CrmAccountService::class)->subscription($user));
            }
        });
    }
}
