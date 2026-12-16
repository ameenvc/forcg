<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DRIVER', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Default Cloud Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Many applications store files both locally and in the cloud. For this
    | reason, you may specify a default "cloud" driver here. This driver
    | will be bound as the Cloud disk implementation in the container.
    |
    */

    'cloud' => env('FILESYSTEM_CLOUD', 's3'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3", "rackspace"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
        ],
        // azure-oss/storage-blob-laravel (replaces the abandoned matthewbdaly/laravel-azure-storage).
        // Same AZURE_STORAGE_* variables; TenantContext still sets a per-tenant 'prefix'.
        'azure' => array_filter([
            'driver'            => 'azure-storage-blob',
            'connection_string' => env('AZURE_STORAGE_CONNECTION_STRING'),
            'credential'        => env('AZURE_STORAGE_CONNECTION_STRING') ? null : 'shared_key',
            'account_name'      => env('AZURE_STORAGE_CONNECTION_STRING') ? null : env('AZURE_STORAGE_NAME'),
            'account_key'       => env('AZURE_STORAGE_CONNECTION_STRING') ? null : env('AZURE_STORAGE_KEY'),
            'endpoint'          => env('AZURE_STORAGE_ENDPOINT'),
            'container'         => env('AZURE_STORAGE_CONTAINER'),
            'url'               => env('AZURE_STORAGE_URL'),
            'prefix'            => null,
        ], fn ($value) => $value !== null),

    ],

];
