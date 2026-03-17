<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Admin;

use Illuminate\Support\ServiceProvider;

/**
 * Admin 模块服务提供者
 *
 * 负责注册后台面板基础设施，集成 Filament 面板级支持。
 */
class AdminServiceProvider extends ServiceProvider
{
    /**
     * 注册 Admin 模块服务
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/dbcore.php',
            'dbcore'
        );
    }

    /**
     * 启动 Admin 模块
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../resources/views/admin' => resource_path('views/vendor/dbcore/admin'),
            ], 'dbcore-admin-views');
        }
    }
}
