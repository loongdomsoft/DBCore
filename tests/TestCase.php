<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Tests;

use Loongdomsoft\DBCore\DBCoreServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * DBCore 测试基类
 */
class TestCase extends Orchestra
{
    /**
     * 注册服务提供者
     *
     * @param \Illuminate\Foundation\Application $app
     * @return array<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            DBCoreServiceProvider::class,
        ];
    }

    /**
     * 定义环境配置
     *
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $app['config']->set('cache.default', 'array');
    }
}
