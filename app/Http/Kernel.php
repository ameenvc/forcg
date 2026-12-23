<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    public function terminate($request, $response)
    {
        try {
            parent::terminate($request, $response);
        } finally {
            if (config('tenancy.enabled')) {
                app(\App\Tenancy\TenantContext::class)->end();
            }
        }
    }

    protected $middlewarePriority = [
        \App\Http\Middleware\TenantApplication::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
        \Illuminate\Routing\Middleware\ThrottleRequests::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
        \Illuminate\Auth\Middleware\Authorize::class,
    ];

    protected $bootstrappers = [
        \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
        \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
        \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
        \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
        \App\Tenancy\InitializeTenancy::class,
        \Illuminate\Foundation\Bootstrap\BootProviders::class,
    ];

    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        \App\Http\Middleware\MeasureRequestPerformance::class,
        \App\Http\Middleware\TrustProxies::class,
        \App\Http\Middleware\EnsureTenantContext::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            /*uncomment this to ristrict logins per email-id*/\Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ActiveDepartmentAssignments::class,
            \App\Http\Middleware\LastUserActivity::class,
            \App\Http\Middleware\LastSeenUserActivity::class,
        ],

        'api' => [
            'throttle:60,1',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array
     */
    protected $middlewareAliases = [
        'tenant.application' => \App\Http\Middleware\TenantApplication::class,
        'saas.mfa.throttle' => \App\Http\Middleware\SaasMfaThrottle::class,
        'saas.permission' => \App\Http\Middleware\SaasPermission::class,
        'saas.stepup' => \App\Http\Middleware\SaasStepUp::class,
        'saas.auth' => \App\Http\Middleware\SaasAuthenticate::class,
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'isverified' => \App\Http\Middleware\IsVerified::class,
        'is_verify_email' => \App\Http\Middleware\IsVerifyEmail::class,
        'module.workflow' => \App\Http\Middleware\ModuleWriteSafety::class,
        'track.activity' => \App\Http\Middleware\TrackModuleActivity::class,
        'protect.riskInitialReview' => \App\Http\Middleware\Risk\ProtectRiskInitialReviewUrlMiddleware::class,
        'protect.opportunityInitialReview' => \App\Http\Middleware\Opportunity\ProtectOpportunityInitialReviewUrlMiddleware::class,
        'protect.addInstrument' => \App\Http\Middleware\Calibration\ProtectAddInstrumentUrlMiddleware::class,
        'mfa' => \App\Http\Middleware\ConditionalMFAMiddleware::class,
        '2fa' => \PragmaRX\Google2FALaravel\Middleware::class,
        'protectMFASetupPage' => \App\Http\Middleware\ProtectMFASetupPage::class
    ];
}
