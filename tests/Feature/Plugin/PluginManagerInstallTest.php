<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\Managers\PluginManager;
use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;

/**
 * PluginManager::install() 集成测试
 *
 * 覆盖安装生命周期的幂等性、依赖检查与正常流程。
 */
class PluginManagerInstallTest extends TestCase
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

    /** 注册一个最小 Manifest 到内存注册表 */
    private function registerPlugin(
        string $identifier,
        array  $dependencies = [],
    ): void {
        $this->registry->add([
            'identifier'   => $identifier,
            'name'         => $identifier,
            'version'      => '1.0.0',
            'description'  => '',
            'author'       => '',
            'entry_class'  => '',
            'dependencies' => $dependencies,
            'status'       => 'discovered',
            'extra'        => [],
        ]);
    }

    public function test_can_install_discovered_plugin(): void
    {
        $this->registerPlugin('vendor/plugin-a');

        $result = $this->manager->install('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('success', $result->getStatus());
        $this->assertTrue($this->manager->isInstalled('vendor/plugin-a'));
    }

    public function test_install_is_idempotent(): void
    {
        $this->registerPlugin('vendor/plugin-a');
        $this->manager->install('vendor/plugin-a');

        // 第二次安装应返回 skipped
        $result = $this->manager->install('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('skipped', $result->getStatus());
    }

    public function test_install_undiscovered_plugin_returns_failure(): void
    {
        $result = $this->manager->install('vendor/ghost-plugin');

        $this->assertFalse($result->isSuccess());
        $this->assertSame('failure', $result->getStatus());
    }

    public function test_install_fails_when_dependency_missing(): void
    {
        // plugin-b 声明依赖 plugin-a，但 plugin-a 尚未安装
        $this->registerPlugin('vendor/plugin-b', ['vendor/plugin-a']);
        $this->registerPlugin('vendor/plugin-a');

        $result = $this->manager->install('vendor/plugin-b');

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('vendor/plugin-a', $result->getMessage());
    }

    public function test_install_succeeds_when_dependency_installed(): void
    {
        $this->registerPlugin('vendor/plugin-a');
        $this->registerPlugin('vendor/plugin-b', ['vendor/plugin-a']);

        // 先安装依赖
        $this->manager->install('vendor/plugin-a');

        $result = $this->manager->install('vendor/plugin-b');

        $this->assertTrue($result->isSuccess());
    }
}
