<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Bootstrap;

use DBCore\Tests\TestCase;

/**
 * 核心配置读取测试
 *
 * 验证 config/dbcore.php 中各关键配置项在测试环境下能够被正确读取，
 * 包括全局开关、模块开关、各模块的默认驱动与路径等。
 *
 * 本测试只断言配置可读且为预期默认值，不涉及任何运行时行为。
 */
class ConfigTest extends TestCase
{
    /**
     * 全局总开关默认应为 true
     */
    public function test_global_enabled_flag_is_true(): void
    {
        $this->assertTrue(config('dbcore.enabled'));
    }

    /**
     * modules.setting 开关默认应为 true
     */
    public function test_module_setting_is_enabled_by_default(): void
    {
        $this->assertTrue(config('dbcore.modules.setting'));
    }

    /**
     * modules.plugin 开关默认应为 true
     */
    public function test_module_plugin_is_enabled_by_default(): void
    {
        $this->assertTrue(config('dbcore.modules.plugin'));
    }

    /**
     * modules.filesystem 开关默认应为 true
     */
    public function test_module_filesystem_is_enabled_by_default(): void
    {
        $this->assertTrue(config('dbcore.modules.filesystem'));
    }

    /**
     * modules 分组应包含全部 9 个核心模块键
     */
    public function test_modules_config_has_all_module_keys(): void
    {
        $modules = config('dbcore.modules');

        $expected = [
            'support',
            'admin',
            'auth',
            'permission',
            'plugin',
            'setting',
            'filesystem',
            'audit',
            'notification',
        ];

        foreach ($expected as $module) {
            $this->assertArrayHasKey($module, $modules, "modules 缺少模块键: {$module}");
        }
    }

    /**
     * setting 分组应包含必要配置键
     */
    public function test_setting_config_has_required_keys(): void
    {
        $setting = config('dbcore.setting');

        $this->assertArrayHasKey('driver', $setting);
        $this->assertArrayHasKey('table', $setting);
        $this->assertArrayHasKey('cache_enabled', $setting);
        $this->assertArrayHasKey('cache_key', $setting);
        $this->assertArrayHasKey('cache_ttl', $setting);
    }

    /**
     * setting.table 默认表名应为 core_settings
     */
    public function test_setting_default_table_name(): void
    {
        $this->assertSame('core_settings', config('dbcore.setting.table'));
    }

    /**
     * plugin 分组应包含必要配置键
     */
    public function test_plugin_config_has_required_keys(): void
    {
        $plugin = config('dbcore.plugin');

        $this->assertArrayHasKey('scan_paths', $plugin);
        $this->assertArrayHasKey('cache_enabled', $plugin);
        $this->assertArrayHasKey('cache_key', $plugin);
    }

    /**
     * plugin.scan_paths 应为数组类型
     */
    public function test_plugin_scan_paths_is_array(): void
    {
        $this->assertIsArray(config('dbcore.plugin.scan_paths'));
    }

    /**
     * filesystem.default_disk 应有默认值
     */
    public function test_filesystem_default_disk_has_value(): void
    {
        $this->assertNotEmpty(config('dbcore.filesystem.default_disk'));
    }

    /**
     * admin 分组应包含必要配置键
     */
    public function test_admin_config_has_required_keys(): void
    {
        $admin = config('dbcore.admin');

        $this->assertArrayHasKey('panel_id', $admin);
        $this->assertArrayHasKey('panel_path', $admin);
        $this->assertArrayHasKey('navigation_enabled', $admin);
    }

    /**
     * audit 分组应包含 enabled 开关
     */
    public function test_audit_config_has_enabled_key(): void
    {
        $this->assertArrayHasKey('enabled', config('dbcore.audit'));
    }

    /**
     * notification 分组应包含 enabled 开关
     */
    public function test_notification_config_has_enabled_key(): void
    {
        $this->assertArrayHasKey('enabled', config('dbcore.notification'));
    }
}
