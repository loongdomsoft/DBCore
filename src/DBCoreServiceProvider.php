<?php

namespace DBCore;

use Illuminate\Support\ServiceProvider;

/**
 * DBCore 核心服务提供者
 *
 * DBCore for Laravel + Filament 的主入口 ServiceProvider，负责：
 * - 在 register() 阶段合并包配置，确保宿主可覆盖默认值
 * - 在 boot() 阶段完成路由、视图、语言包、Migration 的加载
 * - 在 CLI 模式下注册可发布资产（config / migrations / views / lang）
 *
 * 遵循标准 Laravel package 开发规范：
 * register() 只做 IoC 绑定，boot() 负责引导资源与发布声明。
 * 子模块 ServiceProvider 将在后续开发阶段逐步在 register() 中注册。
 */
class DBCoreServiceProvider extends ServiceProvider
{
    /**
     * 注册包服务绑定
     *
     * 仅在此处做 IoC 容器绑定与配置合并，不触发任何
     * 依赖外部基础设施（数据库、文件系统等）的操作，
     * 以确保在整个 ServiceProvider 加载链完成前不产生副作用。
     */
    public function register(): void
    {
        // 将包默认配置合并到应用配置中，
        // 宿主发布并修改 config/dbcore.php 后，其值将优先于包默认值
        $this->mergeConfigFrom(
            __DIR__ . '/../config/dbcore.php',
            'dbcore'
        );

        // 子模块 ServiceProvider 将在此处按顺序注册，例如：
        // $this->app->register(PluginServiceProvider::class);
        // $this->app->register(SettingServiceProvider::class);
    }

    /**
     * 引导包资源
     *
     * 所有 ServiceProvider 的 register() 都已执行完毕后，
     * 才会进入 boot() 阶段，此处可安全地加载路由、视图、
     * 语言包、Migration，并声明可发布资产。
     */
    public function boot(): void
    {
        // 加载 Web 路由与 API 路由
        $this->bootRoutes();

        // 注册视图命名空间 'dbcore'，支持 view('dbcore::xxx') 调用
        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'dbcore'
        );

        // 注册语言包命名空间 'dbcore'，支持 __('dbcore::core.xxx') 调用
        $this->loadTranslationsFrom(
            __DIR__ . '/../resources/lang',
            'dbcore'
        );

        // 声明包 Migration 路径，执行 php artisan migrate 时自动包含
        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );

        // 仅在 Artisan CLI 环境下注册可发布资产，避免对 HTTP 请求产生开销
        if ($this->app->runningInConsole()) {
            $this->bootPublishes();
        }
    }

    /**
     * 加载包路由文件
     *
     * Web 路由与 API 路由分文件维护，各自应用对应的中间件组。
     * loadRoutesFrom() 内部已自动处理路由缓存判断，
     * 生产环境执行过 route:cache 后无需重复加载路由文件。
     */
    protected function bootRoutes(): void
    {
        // 加载 Web 路由，应用 'web' 中间件组
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');

        // 加载 API 路由，应用 'api' 中间件组
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
    }

    /**
     * 声明可发布的资产
     *
     * 宿主项目通过以下命令按需发布对应资产：
     *   php artisan vendor:publish --tag=dbcore-config
     *   php artisan vendor:publish --tag=dbcore-migrations
     *   php artisan vendor:publish --tag=dbcore-views
     *   php artisan vendor:publish --tag=dbcore-lang
     *
     * 发布后宿主可在不修改包源码的情况下对配置和视图进行自定义覆盖。
     */
    protected function bootPublishes(): void
    {
        // 发布配置文件至宿主 config/dbcore.php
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
}
