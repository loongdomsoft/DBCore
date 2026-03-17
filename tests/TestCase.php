<?php

declare(strict_types=1);

namespace DBCore\Tests;

use DBCore\DBCoreServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * DBCore 测试基类
 *
 * 继承自 Orchestra Testbench，为所有 DBCore 包测试提供统一的
 * 引导环境，包括 ServiceProvider 注册、环境配置与数据库隔离。
 *
 * 所有 Feature 和 Unit 测试类应继承本基类，确保测试行为与
 * 包在宿主 Laravel 应用中的实际加载流程保持一致。
 *
 * 测试环境策略：
 *   - 数据库：SQLite :memory:，每次测试完全隔离
 *   - 缓存：array 驱动，避免跨用例污染
 *   - 队列：sync 驱动，同步执行，便于断言
 *   - 文件系统：local 磁盘，指向 Orchestra storage 沙箱目录
 */
abstract class TestCase extends OrchestraTestCase
{
    /**
     * 注册包 ServiceProvider
     *
     * Orchestra Testbench 在构建测试用 Application 时自动调用此方法。
     * 注册 DBCoreServiceProvider 后，包的配置合并、Migration 声明
     * 等引导逻辑均会在测试环境中完整执行。
     *
     * @param  Application             $app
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
     * 覆盖 Laravel 默认配置为适合 package 测试的轻量策略：
     * SQLite 内存库隔离数据、array 缓存避免跨用例污染、
     * sync 队列保证可断言性、local 磁盘限定在沙箱目录内。
     *
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        // 数据库：切换至 SQLite 内存模式，完全隔离，不影响开发库
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'         => 'sqlite',
            'database'       => ':memory:',
            'prefix'         => '',
            'foreign_key_constraints' => true,
        ]);

        // 缓存：使用 array 驱动，每次请求独立，不污染 Redis / file 缓存
        $app['config']->set('cache.default', 'array');

        // 队列：使用 sync 驱动，Job 在当前进程同步执行，便于断言结果
        $app['config']->set('queue.default', 'sync');

        // 文件系统：默认磁盘改为 local，根目录指向 Orchestra 沙箱 storage
        $app['config']->set('filesystems.default', 'local');

        // DBCore 模块开关：测试环境全部启用，确保集成测试覆盖完整路径
        $app['config']->set('dbcore.enabled', true);
    }

    /**
     * 执行包 Migration
     *
     * 在需要数据库表支撑的测试套件中，于 setUp() 后调用此方法
     * 完成 DBCore 自有表的建立（core_settings、core_plugins、core_audit_logs 等）。
     *
     * 使用示例（在具体测试类的 setUp 中调用）：
     *   protected function setUp(): void
     *   {
     *       parent::setUp();
     *       $this->runPackageMigrations();
     *   }
     */
    protected function runPackageMigrations(): void
    {
        // Orchestra Testbench 的 loadMigrationsFrom() 须逐条调用，不接受数组。
        // 与 DBCoreServiceProvider::bootMigrations() 的子目录结构保持同步。
        // 测试环境默认全模块启用，此处无条件加载全部模块子目录。
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations/setting');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations/plugin');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations/audit');
    }
}
