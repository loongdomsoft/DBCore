<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Plugin;

use DBCore\Plugin\Enums\PluginStatus;
use DBCore\Plugin\Managers\PluginManager;
use DBCore\Plugin\PluginRegistry;
use DBCore\Tests\TestCase;

/**
 * PluginManager::disable() 集成测试
 *
 * 覆盖禁用生命周期的幂等性与正常流程。
 */
class PluginManagerDisableTest extends TestCase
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

    private function registerInstallAndEnable(string $identifier): void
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
        $this->manager->enable($identifier);
    }

    public function test_can_disable_enabled_plugin(): void
    {
        $this->registerInstallAndEnable('vendor/plugin-a');

        $result = $this->manager->disable('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertFalse($this->manager->isEnabled('vendor/plugin-a'));
    }

    public function test_disable_not_enabled_plugin_is_skipped(): void
    {
        // 只安装，未启用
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
        $this->manager->install('vendor/plugin-a');

        $result = $this->manager->disable('vendor/plugin-a');

        $this->assertTrue($result->isSuccess());
        $this->assertSame('skipped', $result->getStatus());
    }

    public function test_disable_updates_state_to_disabled(): void
    {
        $this->registerInstallAndEnable('vendor/plugin-a');
        $this->manager->disable('vendor/plugin-a');

        $state = $this->manager->getState('vendor/plugin-a');

        $this->assertNotNull($state);
        $this->assertSame(PluginStatus::Disabled->value, $state->getStatus());
    }

    public function test_disable_undiscovered_plugin_returns_failure(): void
    {
        $result = $this->manager->disable('vendor/ghost-plugin');

        $this->assertFalse($result->isSuccess());
    }
}
