<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\Managers\PluginManager;
use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;

/**
 * PluginManager::uninstall() 集成测试
 *
 * 覆盖卸载生命周期的幂等性、启用状态保护与正常流程。
 */
class PluginManagerUninstallTest extends TestCase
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

    private function registerPlugin(string $identifier): void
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
    }

    public function test_can_uninstall_disabled_plugin(): void
    {
        $this->registerPlugin('vendor/plugin-a');
        $this->manager->install('vendor/plugin-a');

        $result = $this->manager->uninstall('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertFalse($this->manager->isInstalled('vendor/plugin-a'));
    }

    public function test_uninstall_not_installed_plugin_is_skipped(): void
    {
        $this->registerPlugin('vendor/plugin-a');

        // 插件仅被发现，未安装
        $result = $this->manager->uninstall('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('skipped', $result->getStatus());
    }

    public function test_uninstall_enabled_plugin_returns_failure(): void
    {
        $this->registerPlugin('vendor/plugin-a');
        $this->manager->install('vendor/plugin-a');
        $this->manager->enable('vendor/plugin-a');

        // 启用状态下不能直接卸载
        $result = $this->manager->uninstall('vendor/plugin-a');

        $this->assertFalse($result->isSuccess());
    }

    public function test_uninstall_clears_state_from_repository(): void
    {
        $this->registerPlugin('vendor/plugin-a');
        $this->manager->install('vendor/plugin-a');
        $this->manager->uninstall('vendor/plugin-a');

        $this->assertNull($this->manager->getState('vendor/plugin-a'));
    }

    public function test_uninstall_undiscovered_plugin_returns_failure(): void
    {
        $result = $this->manager->uninstall('vendor/ghost-plugin');

        $this->assertFalse($result->isSuccess());
    }
}
