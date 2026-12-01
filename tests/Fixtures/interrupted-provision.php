<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
App\Tenancy\Tenant::updated(function ($tenant) {
    if ($tenant->provisioning_step === 'database_created') {
        fwrite(STDOUT, "CHECKPOINT_READY\n"); fflush(STDOUT);
        while (true) { usleep(100000); } // Parent integration test SIGKILLs this process.
    }
});
app(App\Tenancy\TenantOperations::class)->process();
