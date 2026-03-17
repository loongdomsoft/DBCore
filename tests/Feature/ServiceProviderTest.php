<?php

namespace DBCore\Tests\Feature;

use DBCore\Tests\TestCase;

/**
 * DBCoreServiceProvider 基础集成测试
 *
 * 验证包被正确加载后，核心基础设施是否处于预期状态：
 * 配置是否发布、路由是否注册、关键 binding 是否存在等。
 */
class ServiceProviderTest extends TestCase
{
    /**
     * 验证 DBCore 配置文件已被正确加载
     */
    public function test_config_is_loaded(): void
    {
        $this->assertNotNull(config('dbcore.version'));
    }

    /**
     * 验证 admin 配置分组存在且包含必要键
     */
    public function test_admin_config_has_expected_keys(): void
    {
        $this->assertArrayHasKey('prefix', config('dbcore.admin'));
        $this->assertArrayHasKey('panel_id', config('dbcore.admin'));
    }

    /**
     * 验证 plugin 配置分组存在且包含必要键
     */
    public function test_plugin_config_has_expected_keys(): void
    {
        $this->assertArrayHasKey('path', config('dbcore.plugin'));
        $this->assertArrayHasKey('auto_discover', config('dbcore.plugin'));
    }
}
