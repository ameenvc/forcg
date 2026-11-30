<?php

namespace Tests\Unit;

use App\Http\Middleware\ConditionalMFAMiddleware;
use Illuminate\Http\Request;
use Tests\TestCase;

class DevelopmentMfaTest extends TestCase
{
    public function test_development_company_requests_skip_mfa_without_loading_settings()
    {
        config(['tenancy.require_mfa' => false]);
        $response = (new ConditionalMFAMiddleware)->handle(Request::create('/user/dashboard'), function () { return response('allowed'); });
        $this->assertSame('allowed', $response->getContent());
    }

    public function test_production_cannot_disable_platform_mfa_with_environment_flag()
    {
        $keys = ['APP_ENV', 'TENANCY_REQUIRE_MFA']; $old = [];
        foreach ($keys as $key) { $old[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)]; }
        try {
            foreach (['APP_ENV' => 'production', 'TENANCY_REQUIRE_MFA' => 'false'] as $key => $value) {
                $_ENV[$key] = $_SERVER[$key] = $value; putenv($key . '=' . $value);
            }
            $this->assertTrue((require config_path('tenancy.php'))['require_mfa']);
            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local'; putenv('APP_ENV=local');
            $this->assertFalse((require config_path('tenancy.php'))['require_mfa']);
        } finally {
            foreach ($old as $key => $values) {
                if ($values[0] === null) { unset($_ENV[$key]); } else { $_ENV[$key] = $values[0]; }
                if ($values[1] === null) { unset($_SERVER[$key]); } else { $_SERVER[$key] = $values[1]; }
                putenv($values[2] === false ? $key : $key . '=' . $values[2]);
            }
        }
    }
}
