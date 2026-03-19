<?php

declare(strict_types=1);

namespace DBCore;

use Illuminate\Support\ServiceProvider;
use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Setting\SettingManager;
use DBCore\Setting\Repositories\DatabaseSettingRepository;
use DBCore\Plugin\PluginManager;
use DBCore\Filesystem\FilesystemManager;
use DBCore\Filesystem\Managers\FilesystemManager as FilesystemManagerV2;
use DBCore\Filesystem\Contracts\FilesystemManagerInterface;
use DBCore\Filesystem\Contracts\PathGeneratorInterface;
use DBCore\Filesystem\Contracts\FileLocatorInterface;
use DBCore\Filesystem\Contracts\FileUrlResolverInterface;
use DBCore\Filesystem\Support\DefaultPathGenerator;
use DBCore\Filesystem\Support\DefaultFileLocator;
use DBCore\Filesystem\Support\DefaultFileUrlResolver;
use DBCore\Auth\AuthManager;
use DBCore\Auth\LaravelCurrentUserResolver;
use DBCore\Auth\LaravelIdentityResolver;
use DBCore\Auth\Contracts\AuthManagerInterface;
use DBCore\Auth\Contracts\CurrentUserResolverInterface;
use DBCore\Auth\Contracts\IdentityResolverInterface;
use DBCore\Permission\PermissionManager;
use DBCore\Permission\LaravelPermissionResolver;
use DBCore\Permission\Drivers\SpatiePermissionDriver;
use DBCore\Permission\Contracts\PermissionDriverInterface;
use DBCore\Permission\Contracts\PermissionResolverInterface;
use DBCore\Admin\AdminManager;
use DBCore\Admin\Managers\AdminManager as AdminManagerV2;
use DBCore\Admin\Contracts\AdminManagerInterface;
use DBCore\Admin\PanelRegistry;
use DBCore\Admin\NavigationRegistry;
use DBCore\Support\SupportManager;
use DBCore\Audit\AuditManager;
use DBCore\Audit\Loggers\DatabaseAuditLogger;
use DBCore\Audit\Managers\AuditManager as AuditManagerV2;
use DBCore\Audit\Repositories\DatabaseAuditRepository;
use DBCore\Audit\Contracts\AuditManagerInterface;
use DBCore\Audit\Contracts\AuditRepositoryInterface;
use DBCore\Contracts\AuditLoggerInterface;
use DBCore\Notification\NotificationManager;
use DBCore\Notification\Channels\DatabaseNotificationChannel;
use DBCore\Notification\Channels\ArrayNotificationChannel;
use DBCore\Notification\Managers\NotificationManager as NotificationManagerV2;
use DBCore\Notification\Contracts\NotificationManagerInterface;
use DBCore\Contracts\NotificationChannelInterface;
use DBCore\Setting\Contracts\SettingManagerInterface as SettingDefinitionManagerInterface;
use DBCore\Setting\Contracts\SettingRepositoryInterface as ScopedSettingRepositoryInterface;
use DBCore\Setting\Managers\SettingManager as DefinitionSettingManager;
use DBCore\Setting\Repositories\ScopedSettingRepository;

/**
 * DBCore 核心服务提供者
 *
 * DBCore for Laravel + Filament 的统一启动入口，职责划分：
 *
 * register() 阶段（IoC 容器绑定，不触发任何外部基础设施）：
 *   - registerConfig()          合并包默认配置
 *   - registerCoreBindings()    注册最小可运行核心绑定（Setting / Plugin / Filesystem）
 *   - registerModuleBindings()  注册第二阶段各模块绑定骨架
 *
 * boot() 阶段（所有 Provider 的 register() 完成后执行）：
 *   - bootPublishing()   声明可发布资产（仅 CLI 环境）
 *   - bootMigrations()   加载包 Migration 路径
 *   - bootModules()      按模块启用开关协调基础资源加载
 *
 * 遵循 Laravel package 开发规范，保持职责单一、边界清晰。
 */
class DBCoreServiceProvider extends ServiceProvider
{
    /**
     * 注册包服务绑定
     *
     * 仅做 IoC 容器绑定与配置合并，不触发任何依赖外部基础设施
     * （数据库、缓存、文件系统等）的操作，确保加载链无副作用。
     */
    public function register(): void
    {
        $this->registerConfig();

        // 总开关关闭时跳过所有模块绑定，宿主可通过 DBCORE_ENABLED=false 完全禁用包
        if (config('dbcore.enabled', true) === false) {
            return;
        }

        $this->registerCoreBindings();
        $this->registerModuleBindings();
    }

    /**
     * 引导包资源
     *
     * 所有 ServiceProvider 的 register() 执行完毕后进入此阶段，
     * 可安全加载路由、视图、语言包、Migration，并声明可发布资产。
     */
    public function boot(): void
    {
        // 总开关关闭时同步跳过引导，避免 bootModules() 解析未绑定的 Manager
        if (config('dbcore.enabled', true) === false) {
            return;
        }

        $this->bootPublishing();
        $this->bootMigrations();
        $this->bootModules();
    }

    // -----------------------------------------------------------------------
    // register() 私有协调方法
    // -----------------------------------------------------------------------

    /**
     * 合并包默认配置
     *
     * 宿主发布并修改 config/dbcore.php 后，其值将优先于包默认值。
     */
    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/dbcore.php',
            'dbcore'
        );
    }

    /**
     * 注册最小可运行核心绑定
     *
     * 当前阶段仅绑定第二阶段优先启动的三个核心模块：
     *   - Setting    键值配置存储
     *   - Plugin     插件生命周期管理
     *   - Filesystem 文件访问与存储适配
     *
     * 若已有对应 Contract，则同时完成 Contract -> Implementation 的绑定，
     * 调用方只依赖 Contract，底层实现替换时无需修改业务代码。
     */
    protected function registerCoreBindings(): void
    {
        // SupportManager 单例：提供应用上下文与模块清单管理能力
        $this->app->singleton(SupportManager::class);

        // SettingRepositoryInterface -> DatabaseSettingRepository（数据库驱动）
        // 宿主如需切换存储驱动，可在自身 ServiceProvider 中重新绑定此 Contract
        $this->app->singleton(
            SettingRepositoryInterface::class,
            DatabaseSettingRepository::class
        );

        // 第三阶段 Setting 定义系统仓储绑定（作用域感知）
        // 通过 ScopedSettingRepository 适配旧仓储，避免当前轮次改动数据库结构。
        $this->app->singleton(
            ScopedSettingRepositoryInterface::class,
            function ($app) {
                return new ScopedSettingRepository(
                    $app->make(SettingRepositoryInterface::class)
                );
            }
        );

        // SettingManager 单例：构造函数通过 IoC 容器自动注入 SettingRepositoryInterface
        $this->app->singleton(SettingManager::class);

        // 第三阶段 Setting 定义系统 Manager 绑定
        // 对外暴露 Contract，供宿主系统按接口依赖注入。
        $this->app->singleton(DefinitionSettingManager::class);
        $this->app->singleton(SettingDefinitionManagerInterface::class, DefinitionSettingManager::class);

        // PluginManager 单例：构造函数依赖 PluginRegistry / PluginLifecycle，
        // IoC 容器会自动递归解析，无需在此手动 new
        $this->app->singleton(PluginManager::class);

        // FilesystemManager 单例：构造函数依赖 Application，由容器自动注入
        $this->app->singleton(FilesystemManager::class);

        // 第三阶段第二批：文件路径、定位、URL 解析基础设施
        $this->app->singleton(PathGeneratorInterface::class, DefaultPathGenerator::class);
        $this->app->singleton(FileLocatorInterface::class, DefaultFileLocator::class);
        $this->app->singleton(FileUrlResolverInterface::class, DefaultFileUrlResolver::class);
        $this->app->singleton(FilesystemManagerV2::class);
        $this->app->singleton(FilesystemManagerInterface::class, FilesystemManagerV2::class);

        // CurrentUserResolverInterface -> LaravelCurrentUserResolver
        // LaravelCurrentUserResolver 依赖 \Illuminate\Auth\AuthManager，由容器自动注入
        $this->app->singleton(
            CurrentUserResolverInterface::class,
            LaravelCurrentUserResolver::class
        );

        // IdentityResolverInterface -> LaravelIdentityResolver
        // LaravelIdentityResolver 依赖 CurrentUserResolverInterface，将 Authenticatable 转为 CurrentIdentity
        $this->app->singleton(
            IdentityResolverInterface::class,
            LaravelIdentityResolver::class
        );

        // AuthManager 单例：构造函数依赖 LaravelAuth + CurrentUserResolverInterface + IdentityResolverInterface，由容器自动注入
        $this->app->singleton(AuthManager::class);
        $this->app->singleton(AuthManagerInterface::class, AuthManager::class);

        // PermissionDriverInterface -> SpatiePermissionDriver
        // 绑定层不在容器解析阶段抛出异常，以保证启动链不中断。
        // 安全保护由 SpatiePermissionDriver 构造时的 $spatieAvailable 标志承载：
        //   - Spatie 包可用 → 走 Spatie hasRole() / hasPermissionTo()
        //   - Spatie 包未安装（class_exists 为 false）→ hasRole() 返回 false，
        //     hasPermission() 回退至 Laravel Gate，不会触发"类不存在"错误
        // 宿主应用如需切换驱动，可在自身 ServiceProvider 中重新绑定此 Contract
        $this->app->singleton(
            PermissionDriverInterface::class,
            SpatiePermissionDriver::class
        );

        // PermissionResolverInterface -> LaravelPermissionResolver
        // LaravelPermissionResolver 依赖 AuthManagerInterface + PermissionDriverInterface
        $this->app->singleton(
            PermissionResolverInterface::class,
            LaravelPermissionResolver::class
        );

        // PermissionManager 单例：构造函数依赖 PermissionDriverInterface + PermissionResolverInterface，由容器自动注入
        $this->app->singleton(PermissionManager::class);
        $this->app->singleton(\DBCore\Permission\Contracts\PermissionManagerInterface::class, PermissionManager::class);

        // PanelRegistry 单例：Admin 面板配置注册表
        $this->app->singleton(PanelRegistry::class);

        // NavigationRegistry 单例：Admin 导航条目与分组注册表
        $this->app->singleton(NavigationRegistry::class);

        // AdminManager 单例：Admin 模块统一入口，依赖 PanelRegistry + NavigationRegistry，由容器自动注入
        $this->app->singleton(AdminManager::class);

        // 第三阶段第二批：后台基础设施注册中心（Provider 模式）
        $this->app->singleton(AdminManagerV2::class);
        $this->app->singleton(AdminManagerInterface::class, AdminManagerV2::class);
    }

    /**
     * 注册第二阶段各模块绑定骨架
     *
     * Auth / Permission / Admin 模块绑定已迁移至 registerCoreBindings()。
     * Audit / Notification 模块绑定在此处维护。
     *
     * AuditLoggerInterface 和 NotificationChannelInterface 均使用闭包延迟绑定，
     * 确保在容器首次解析时读取已完全合并（含宿主覆盖）的配置值。
     */
    protected function registerModuleBindings(): void
    {
        // AuditLoggerInterface：根据 config('dbcore.audit.driver') 动态选择驱动实现
        // 当前支持 'database'；新增驱动时在 $map 中追加，无需修改其他代码
        // 宿主如需完全替换驱动，可在自身 ServiceProvider 中重新绑定此 Contract
        $this->app->singleton(
            AuditLoggerInterface::class,
            function ($app) {
                $map = [
                    'database' => DatabaseAuditLogger::class,
                ];
                $driver = config('dbcore.audit.driver', 'database');
                $loggerClass = $map[$driver] ?? DatabaseAuditLogger::class;

                return $app->make($loggerClass);
            }
        );

        // AuditManager 单例：构造函数只含可选参数，容器自动解析
        // 默认 Logger 在 bootModules() 阶段通过 addLogger() 注入
        $this->app->singleton(AuditManager::class);

        // 第三阶段第二批：审计统一出口（Repository 模式）
        $this->app->singleton(
            AuditRepositoryInterface::class,
            DatabaseAuditRepository::class
        );
        $this->app->singleton(AuditManagerV2::class);
        $this->app->singleton(AuditManagerInterface::class, AuditManagerV2::class);

        // NotificationChannelInterface：根据 config('dbcore.notification.default_channel') 动态选择频道实现
        // 当前支持 'database'；新增频道时在 $map 中追加，无需修改其他代码
        // 宿主如需完全替换频道，可在自身 ServiceProvider 中重新绑定此 Contract
        $this->app->singleton(
            NotificationChannelInterface::class,
            function ($app) {
                $map = [
                    'database' => DatabaseNotificationChannel::class,
                ];
                $channel = config('dbcore.notification.default_channel', 'database');
                $channelClass = $map[$channel] ?? DatabaseNotificationChannel::class;

                return $app->make($channelClass);
            }
        );

        // NotificationManager 单例：构造函数只含可选参数，容器自动解析
        // 默认 Channel 在 bootModules() 阶段通过 addChannel() 注入
        $this->app->singleton(NotificationManager::class);

        // 第三阶段第二批：通知统一出口（OperationResult 模式）
        $this->app->singleton(NotificationManagerV2::class);
        $this->app->singleton(NotificationManagerInterface::class, function ($app) {
            $manager = $app->make(NotificationManagerV2::class);
            // 默认注册 array 渠道，便于测试与无数据库场景
            $manager->registerChannel(new ArrayNotificationChannel());
            return $manager;
        });
    }

    // -----------------------------------------------------------------------
    // boot() 私有协调方法
    // -----------------------------------------------------------------------

    /**
     * 声明可发布的资产（仅 CLI 环境执行）
     *
     * 宿主项目通过以下命令按需发布对应资产：
     *   php artisan vendor:publish --tag=dbcore-config
     *   php artisan vendor:publish --tag=dbcore-migrations
     *   php artisan vendor:publish --tag=dbcore-views
     *   php artisan vendor:publish --tag=dbcore-lang
     */
    protected function bootPublishing(): void
    {
        // 仅在 Artisan CLI 环境下注册，避免对 HTTP 请求产生不必要开销
        if (! $this->app->runningInConsole()) {
            return;
        }

        // 发布核心配置文件至宿主 config/dbcore.php
        $this->publishes([
            __DIR__ . '/../config/dbcore.php' => config_path('dbcore.php'),
        ], 'dbcore-config');

        // 发布 Migration 至宿主 database/migrations/
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'dbcore-migrations');

        // 发布视图至宿主 resources/views/vendor/dbcore/（可自定义覆盖）
        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/dbcore'),
        ], 'dbcore-views');

        // 发布语言包至宿主 lang/vendor/dbcore/
        $this->publishes([
            __DIR__ . '/../resources/lang' => lang_path('vendor/dbcore'),
        ], 'dbcore-lang');
    }

    /**
     * 按模块开关加载 Migration 文件
     *
     * 仅在对应模块启用（config('dbcore.modules.xxx') === true）时，
     * 才将该模块的 migration 子目录注册到迁移器，防止禁用模块仍然建表。
     *
     * 目录约定：database/migrations/{module}/
     * 当前映射：
     *   setting → core_settings 表
     *   plugin  → core_plugins  表
     *   audit   → dbcore_audit_logs 表
     *
     * 新增模块 migration 时，在 $modulePaths 中追加对应条目即可，
     * 无需修改其他代码。
     */
    protected function bootMigrations(): void
    {
        // 模块名 => migration 子目录路径映射
        // 键名必须与 config('dbcore.modules.{key}') 保持一致
        $modulePaths = [
            'setting' => __DIR__ . '/../database/migrations/setting',
            'plugin'  => __DIR__ . '/../database/migrations/plugin',
            'audit'   => __DIR__ . '/../database/migrations/audit',
        ];

        foreach ($modulePaths as $module => $path) {
            // 模块开关默认 true，宿主显式设为 false 时跳过该模块的建表迁移
            if (config("dbcore.modules.{$module}", true)) {
                $this->loadMigrationsFrom($path);
            }
        }
    }

    /**
     * 模块启动协调
     *
     * 读取 config('dbcore.modules.*') 按启用状态协调各模块的基础资源加载。
     * 当前阶段仅完成视图、语言包注册及 Admin 模块路由的条件加载，
     * 各模块深层 boot 逻辑由各自 Manager 在后续迭代中实现。
     */
    protected function bootModules(): void
    {
        // 注册视图命名空间 'dbcore'，支持 view('dbcore::xxx') 调用
        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'dbcore'
        );

        // 注册语言包命名空间 'dbcore'，支持 __('dbcore::xxx') 调用
        $this->loadTranslationsFrom(
            __DIR__ . '/../resources/lang',
            'dbcore'
        );

        // Admin 模块启用时才加载后台路由，避免在不需要后台的宿主中产生路由污染
        if (config('dbcore.modules.admin', true)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
            $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }

        // 审计模块启用时，将已绑定的默认 Logger 注入 AuditManager
        // addLogger() 签名：(AuditLoggerInterface $logger, string $channel = 'database')
        if (config('dbcore.modules.audit', true)) {
            $this->app->make(AuditManager::class)->addLogger(
                $this->app->make(AuditLoggerInterface::class),
                config('dbcore.audit.driver', 'database')
            );
        }

        // 通知模块启用时，将已绑定的默认 Channel 注入 NotificationManager
        // addChannel() 签名：(NotificationChannelInterface $channel, string $name)
        if (config('dbcore.modules.notification', true)) {
            $this->app->make(NotificationManager::class)->addChannel(
                $this->app->make(NotificationChannelInterface::class),
                config('dbcore.notification.default_channel', 'database')
            );
        }
    }
}

