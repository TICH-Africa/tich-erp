<?php

namespace App\Providers;

use App\Services\RBACService;
use App\Support\SchemaProbe;
use App\View\Composers\AcademicsSidebarComposer;
use App\View\Composers\AdminSidebarComposer;
use App\View\Composers\AdministrationSidebarComposer;
use App\View\Composers\CeoSidebarComposer;
use App\View\Composers\EmailBrandComposer;
use App\View\Composers\EmployeeSidebarComposer;
use App\View\Composers\FinanceSidebarComposer;
use App\View\Composers\HrSidebarComposer;
use App\View\Composers\IctSidebarComposer;
use App\View\Composers\MeSidebarComposer;
use App\View\Composers\LogisticsSidebarComposer;
use App\View\Composers\ProcurementSidebarComposer;
use App\View\Composers\PublicLayoutComposer;
use App\View\Composers\QaAssignedTasksComposer;
use App\View\Composers\QaSidebarComposer;
use App\View\Composers\SidebarVariableSanitizer;
use App\View\Composers\StaffSidebarComposer;
use App\View\Composers\StudentSidebarComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\ImageWebpEncoder::class);
        $this->app->singleton(\App\Services\StoredFileService::class);
        $this->app->singleton(\App\Services\RbacCatalogService::class);
    }

    public function boot(): void
    {
        $this->configurePublicUrls();
        $this->configurePasswordDefaults();
        $this->configureRateLimiting();

        // Prefer HttpOnly + SameSite session cookies (secure when HTTPS / FORCE_HTTPS).
        if (config('security.force_https') && config('session.secure') === null) {
            config(['session.secure' => true]);
        }

        Gate::before(function ($user, string $ability) {
            if (! $user) {
                return null;
            }

            return app(RBACService::class)->hasPermission($user, $ability) ? true : null;
        });

        // Materialize thin role rows from code catalog (FK for user_roles only).
        try {
            app(\App\Services\RbacCatalogService::class)->ensureRolesExist();
        } catch (\Throwable) {
            // DB may be unavailable during early install / migrate.
        }

        // Sync hard-coded leave catalog into leave_types (FK identity only).
        try {
            app(\App\Services\Leave\LeaveCatalogService::class)->ensureSynced();
        } catch (\Throwable) {
            // DB may be unavailable during early install / migrate.
        }

        Route::bind('budgetRequest', function ($value) {
            return \App\Models\Administration\BudgetRequest::query()->findOrFail($value);
        });

        Route::bind('allocation', function ($value) {
            return \App\Models\Administration\FundAllocation::query()->findOrFail($value);
        });

        $moduleSidebarViews = collect(File::allFiles(resource_path('views')))
            ->filter(fn (\SplFileInfo $file) => $file->getFilename() === 'sidebar.blade.php')
            ->map(function (\SplFileInfo $file) {
                $relative = Str::of($file->getPathname())
                    ->after(resource_path('views').DIRECTORY_SEPARATOR)
                    ->replace(['\\', '/'], '.')
                    ->beforeLast('.blade.php');

                return (string) $relative;
            })
            ->filter(fn (string $name) => str_ends_with($name, '.partials.sidebar'))
            ->values()
            ->all();

        View::composer($moduleSidebarViews, SidebarVariableSanitizer::class);

        View::composer(['layouts.app', 'layouts.auth'], PublicLayoutComposer::class);
        View::composer(['emails.*', 'emails.finance.*'], EmailBrandComposer::class);
        View::composer(['hr.partials.sidebar', 'layouts.hr'], HrSidebarComposer::class);
        View::composer(['finance.partials.sidebar', 'layouts.finance'], FinanceSidebarComposer::class);
        View::composer(['procurement.partials.sidebar', 'layouts.procurement'], ProcurementSidebarComposer::class);
        View::composer(['logistics.partials.sidebar', 'layouts.logistics'], LogisticsSidebarComposer::class);
        View::composer(['employee.partials.sidebar', 'layouts.employee'], EmployeeSidebarComposer::class);
        View::composer(['staff.partials.sidebar', 'layouts.staff'], StaffSidebarComposer::class);
        View::composer(['portal.partials.sidebar', 'layouts.portal'], StudentSidebarComposer::class);
        View::composer(['academics.partials.sidebar', 'layouts.academics'], AcademicsSidebarComposer::class);
        View::composer(['admin.partials.sidebar', 'layouts.admin'], AdminSidebarComposer::class);
        View::composer(['administration.partials.sidebar', 'layouts.administration'], AdministrationSidebarComposer::class);
        View::composer(['monitoring-evaluation.partials.sidebar', 'layouts.monitoring-evaluation'], MeSidebarComposer::class);
        View::composer(['qa.partials.sidebar', 'layouts.qa'], QaSidebarComposer::class);
        View::composer(['ceo.partials.sidebar', 'layouts.ceo'], CeoSidebarComposer::class);
        View::composer(['institution-admin.partials.sidebar', 'layouts.institution-admin'], CeoSidebarComposer::class);
        View::composer(['ict.partials.sidebar', 'layouts.ict'], IctSidebarComposer::class);
        View::composer([
            'academics.dashboard',
            'layouts.academics',
            'finance.dashboard',
            'administration.dashboard',
            'ict.dashboard',
            'qa.dashboard',
            'monitoring-evaluation.dashboard',
            'research.dashboard',
            'procurement.dashboard',
            'logistics.dashboard',
        ], QaAssignedTasksComposer::class);

        // Keep deploy/production.sql in sync whenever migrations finish successfully (local/dev).
        Event::listen(MigrationsEnded::class, function (): void {
            SchemaProbe::reset();

            if (app()->environment('production')) {
                return;
            }

            try {
                Artisan::call('tich:export-production-schema');
            } catch (\Throwable) {
                // Never fail a migration run because the SQL export could not write.
            }
        });

        // Schema guards are memoised per request, so each request starts fresh.
        Event::listen(RouteMatched::class, function (): void {
            SchemaProbe::reset();
        });
    }

    /**
     * Make route()/asset()/Storage URLs resolve from APP_URL (and ASSET_URL) in production.
     */
    private function configurePublicUrls(): void
    {
        $appUrl = rtrim((string) config('app.url'), '/');

        if ($appUrl !== '' && filter_var(config('app.force_root_url'), FILTER_VALIDATE_BOOLEAN)) {
            URL::forceRootUrl($appUrl);
        }

        $forceHttps = (bool) config('security.force_https', false)
            || filter_var(config('app.force_https_urls'), FILTER_VALIDATE_BOOLEAN)
            || str_starts_with($appUrl, 'https://');

        if ($forceHttps) {
            URL::forceScheme('https');
        }

        // Keep the public disk aligned with ASSET_URL / APP_URL at runtime.
        $assetRoot = rtrim((string) (config('app.asset_url') ?: $appUrl), '/');
        if ($assetRoot !== '') {
            config(['filesystems.disks.public.url' => $assetRoot.'/storage']);
        }
    }

    private function configurePasswordDefaults(): void
    {
        Password::defaults(function () {
            $rule = Password::min((int) config('security.password.min', 10));

            if (config('security.password.require_mixed_case', true)) {
                $rule = $rule->mixedCase();
            }

            if (config('security.password.require_numbers', true)) {
                $rule = $rule->numbers();
            }

            if (config('security.password.require_symbols', true)) {
                $rule = $rule->symbols();
            }

            if (config('security.password.uncompromised', false)) {
                $rule = $rule->uncompromised();
            }

            return $rule;
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('login', $request->input('email', ''))).'|'.$request->ip();

            return Limit::perMinute((int) config('tich.auth.login_throttle_per_minute', 5))->by($key);
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute((int) config('tich.auth.password_reset_throttle_per_minute', 3))
                ->by(strtolower((string) $request->input('email', '')).'|'.$request->ip());
        });

        RateLimiter::for('mfa', function (Request $request) {
            return Limit::perMinute((int) config('tich.auth.otp_throttle_per_minute', 3))
                ->by(($request->user()?->id ?: 'guest').'|'.$request->ip());
        });
    }
}
