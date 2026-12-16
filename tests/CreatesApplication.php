<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();

        // Laravel 10+ forwards Symfony command events (CommandStarting) only outside unit tests.
        // The tenancy guard in TenancyServiceProvider listens to CommandStarting, so keep the
        // production behaviour in tests too.
        if (method_exists($kernel, 'rerouteSymfonyCommandEvents')) {
            $kernel->rerouteSymfonyCommandEvents();
            $kernel->setArtisan(null);
        }

        return $app;
    }
}
