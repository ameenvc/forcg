<?php

namespace App\Tenancy;

class Application extends \Illuminate\Foundation\Application
{
    public $tenantPublicPath;

    public function publicPath($path = '')
    {
        $path = ltrim($path, '/');
        // Keep shared application assets, but isolate every legacy upload path.
        if ($this->tenantPublicPath && ($path === '' || preg_match('#^(storage|files|uploads)(/|$)#', $path))) {
            return $this->tenantPublicPath . ($path === '' ? '' : DIRECTORY_SEPARATOR . $path);
        }

        // Laravel 7-9 public_path() read the path.public binding, which TenantContext points at the
        // tenant's public folder. Laravel 10+ public_path() calls this method instead, so keep
        // honouring that binding to preserve tenant isolation for every public path.
        $base = $this->bound('path.public') ? $this->make('path.public') : parent::publicPath();

        return $base . ($path === '' ? '' : DIRECTORY_SEPARATOR . $path);
    }
}
