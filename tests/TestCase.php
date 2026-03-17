<?php

namespace DBCore\Tests;

use DBCore\DBCoreServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * DBCore 测试基类
 *
 * 继承自 Orchestra Testbench，为所有 DBCore 包测试提供统一的
 * 引导环境，包括 ServiceProvider 注册、配置合并、数据库隔离。
 *
 * 所有 Feature 和 Unit 测试类应继承本基类，以确保测试行为与
 * 包在宿主 Laravel 应用中的实际加载流程保持一致。
 */
abstract class TestCase extends OrchestraTestCase
{
    /**
     * 注册包 ServiceProvider
     *
     * Orchestra Testbench 在构建测试用 Application 时会自动调用此方法。
     * 注册 DBCoreServiceProvider 后，包的配置合并、路由加载、
     * Migration 声明等引导逻辑均会在测试环境中完整执行。
     *
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            DBCoreServiceProvider::class,
        ];
    }

    /**
     * 定义测试应用的环境配置
     *
     * 使用 SQLite 内存数据库隔离每次测试的数据副作用，
     * 避免测试用例之间相互污染，也不影响开发环境数据库。
     *
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        // 切换默认数据库连接为 SQLite 内存模式
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }
}
