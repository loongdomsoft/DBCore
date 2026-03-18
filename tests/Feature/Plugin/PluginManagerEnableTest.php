<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\Managers\PluginManager;
use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;

/**
 * PluginManager::enable() 集成测试
 *
 * 覆盖启用生命周期的幂等性、前置状态检查与正常流程。
 */
class PluginManagerEnableTest extends TestCase
{
    private PluginManager $manager;
    private PluginRegistry $registry;
    private InMemoryPluginRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry   = new PluginRegistry();
        $this->repository = new InMemoryPluginRepository();
        $this->manager    = new PluginManager($this->registry, $this->repository);
    }

    private function registerAndInstall(string $identifier): void
    {
        $this->registry->add([
            'identifier'   => $identifier,
            'name'         => $identifier,
            'version'      => '1.0.0',
            'description'  => '',
            'author'       => '',
            'entry_class'  => '',
            'dependencies' => [],
            'status'       => 'discovered',
            'extra'        => [],
        ]);

        $this->manager->install($identifier);
    }

    public function test_can_enable_installed_plugin(): void
    {
        $this->registerAndInstall('vendor/plugin-a');

        $result = $this->manager->enable('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('success', $result->getStatus());
        $this->assertTrue($this->manager->isEnabled('vendor/plugin-a'));
    }

    public function test_enable_is_idempotent(): void
    {
        $this->registerAndInstall('vendor/plugin-a');
        $this->manager->enable('vendor/plugin-a');

        // 第二次启用应返回 skipped
        $result = $this->manager->enable('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('skipped', $result->getStatus());
    }

    public function test_enable_undiscovered_plugin_returns_failure(): void
    {
        $result = $this->manager->enable('vendor/ghost-plugin');

        $this->assertFalse($result->isSuccess());
    }

    public function test_enable_not_installed_plugin_returns_failure(): void
    {
        // 只注册，不安装
        $this->registry->add([
            'identifier'   => 'vendor/plugin-a',
            'name'         => 'vendor/plugin-a',
            'version'      => '1.0.0',
            'description'  => '',
            'author'       => '',
            'entry_class'  => '',
            'dependencies' => [],
            'status'       => 'discovered',
            'extra'        => [],
        ]);

        $result = $this->manager->enable('vendor/plugin-a');

        $this->assertFalse($result->isSuccess());
    }

    public function test_enable_sets_enabled_at_timestamp(): void
    {
        $this->registerAndInstall('vendor/plugin-a');
        $this->manager->enable('vendor/plugin-a');

        $state = $this->manager->getState('vendor/plugin-a');

        $this->assertNotNull($state);
        $this->assertNotNull($state->getEnabledAt());
    }
}
