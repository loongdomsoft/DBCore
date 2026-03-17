<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore;

use Illuminate\Support\ServiceProvider;
use Loongdomsoft\DBCore\Admin\AdminServiceProvider;
use Loongdomsoft\DBCore\Audit\AuditServiceProvider;
use Loongdomsoft\DBCore\Auth\AuthServiceProvider;
use Loongdomsoft\DBCore\Filesystem\FilesystemServiceProvider;
use Loongdomsoft\DBCore\Notification\NotificationServiceProvider;
use Loongdomsoft\DBCore\Permission\PermissionServiceProvider;
use Loongdomsoft\DBCore\Plugin\PluginServiceProvider;
use Loongdomsoft\DBCore\Setting\SettingServiceProvider;

/**
 * DBCore 主服务提供者
 *
 * 负责注册所有核心模块的服务提供者，加载配置与迁移文件。
 */
class DBCoreServiceProvider extends ServiceProvider
{
    /**
     * 核心子模块服务提供者列表
     *
     * @var array<class-string<ServiceProvider>>
     */
    protected array $moduleProviders = [
        AdminServiceProvider::class,
        AuthServiceProvider::class,
        PermissionServiceProvider::class,
        PluginServiceProvider::class,
        SettingServiceProvider::class,
        FilesystemServiceProvider::class,
        AuditServiceProvider::class,
        NotificationServiceProvider::class,
    ];

    /**
     * 注册核心服务
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/dbcore.php',
            'dbcore'
        );

        foreach ($this->moduleProviders as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * 启动核心服务
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/dbcore.php' => config_path('dbcore.php'),
            ], 'dbcore-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'dbcore-migrations');

            $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        }

        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'dbcore');
    }
}
