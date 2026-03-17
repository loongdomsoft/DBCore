<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | DBCore 核心配置
    |--------------------------------------------------------------------------
    */

    'modules' => [
        'admin'        => true,
        'auth'         => true,
        'permission'   => true,
        'plugin'       => true,
        'setting'      => true,
        'filesystem'   => true,
        'audit'        => true,
        'notification' => true,
    ],

    'admin' => [
        'panel_id' => env('DBCORE_ADMIN_PANEL_ID', 'admin'),
        'path'     => env('DBCORE_ADMIN_PATH', 'admin'),
    ],

    'auth' => [
        'guard'    => env('DBCORE_AUTH_GUARD', 'web'),
        'provider' => env('DBCORE_AUTH_PROVIDER', 'users'),
    ],

    'permission' => [
        'cache_expiration' => env('DBCORE_PERMISSION_CACHE_EXPIRATION', 3600),
        'cache_key'        => 'dbcore.permission.cache',
    ],

    'plugin' => [
        'path'      => env('DBCORE_PLUGIN_PATH', 'app/Plugins'),
        'auto_load' => env('DBCORE_PLUGIN_AUTO_LOAD', true),
    ],

    'setting' => [
        'driver'    => env('DBCORE_SETTING_DRIVER', 'database'),
        'cache'     => env('DBCORE_SETTING_CACHE', true),
        'cache_key' => 'dbcore.settings',
        'cache_ttl' => env('DBCORE_SETTING_CACHE_TTL', 3600),
    ],

    'filesystem' => [
        'default_disk' => env('DBCORE_FILESYSTEM_DISK', 'public'),
    ],

    'audit' => [
        'enabled'   => env('DBCORE_AUDIT_ENABLED', true),
        'driver'    => env('DBCORE_AUDIT_DRIVER', 'database'),
        'queue'     => env('DBCORE_AUDIT_QUEUE', null),
        'keep_days' => env('DBCORE_AUDIT_KEEP_DAYS', 90),
    ],

    'notification' => [
        'channels' => ['database'],
        'queue'    => env('DBCORE_NOTIFICATION_QUEUE', null),
    ],

];
