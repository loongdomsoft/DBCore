<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin;

use Illuminate\Support\ServiceProvider;

/**
 * Plugin 模块服务提供者
 *
 * 注册插件管理器并绑定相关服务。
 */
class PluginServiceProvider extends ServiceProvider
{
    /**
     * 注册 Plugin 模块服务
     */
    public function register(): void
    {
        $this->app->singleton(PluginManager::class, function ($app) {
            return new PluginManager($app['events']);
        });
    }

    /**
     * 启动 Plugin 模块
     */
    public function boot(): void
    {
        if (config('dbcore.plugin.auto_load', true)) {
            $this->app->make(PluginManager::class)->boot();
        }
    }
}
