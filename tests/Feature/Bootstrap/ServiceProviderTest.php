<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Bootstrap;

use DBCore\DBCoreServiceProvider;
use DBCore\Tests\TestCase;

/**
 * ServiceProvider 注册链路测试
 *
 * 验证 DBCoreServiceProvider 在 Orchestra Testbench 环境中能够被正确
 * 发现与注册，包括 Provider 实例可获取、包配置已合并等基础断言。
 *
 * 本测试不验证具体业务行为，只确认启动链路无误。
 */
class ServiceProviderTest extends TestCase
{
    /**
     * DBCoreServiceProvider 应已在容器中注册
     *
     * 通过 getLoadedProviders() 确认 ServiceProvider 已被加载，
     * 以防止因自动发现失效或注册顺序问题导致的静默启动失败。
     */
    public function test_service_provider_is_registered(): void
    {
        $this->assertArrayHasKey(
            DBCoreServiceProvider::class,
            $this->app->getLoadedProviders()
        );
    }

    /**
     * dbcore 配置命名空间应已合并至应用配置
     *
     * mergeConfigFrom() 执行后，config('dbcore') 必须返回数组而非 null，
     * 确保宿主项目能够正常读取包默认配置。
     */
    public function test_config_namespace_is_merged(): void
    {
        $this->assertIsArray(config('dbcore'));
    }

    /**
     * 包配置应包含所有预定义的一级键
     *
     * 确保 config/dbcore.php 的顶层结构完整，
     * 防止后续读取时因键缺失引发静默降级错误。
     */
    public function test_config_has_all_top_level_keys(): void
    {
        $config = config('dbcore');

        $expectedKeys = [
            'enabled',
            'modules',
            'setting',
            'plugin',
            'filesystem',
            'auth',
            'permission',
            'admin',
            'audit',
            'notification',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $config, "config('dbcore') 缺少一级键: {$key}");
        }
    }
}
