<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Setting;

use Illuminate\Support\ServiceProvider;
use Loongdomsoft\DBCore\Setting\Contracts\SettingRepositoryContract;

/**
 * Setting 模块服务提供者
 *
 * 注册系统配置的仓储绑定与管理器单例。
 */
class SettingServiceProvider extends ServiceProvider
{
    /**
     * 注册 Setting 模块服务
     */
    public function register(): void
    {
        $this->app->singleton(SettingManager::class, function ($app) {
            return new SettingManager(
                repository: $app->make(SettingRepositoryContract::class),
                cacheRepository: $app['cache']->store(),
                cacheEnabled: (bool) config('dbcore.setting.cache', true),
                cacheKey: (string) config('dbcore.setting.cache_key', 'dbcore.settings'),
                cacheTtl: (int) config('dbcore.setting.cache_ttl', 3600),
            );
        });
    }

    /**
     * 启动 Setting 模块
     */
    public function boot(): void
    {
        //
    }
}
