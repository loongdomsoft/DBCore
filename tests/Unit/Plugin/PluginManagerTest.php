<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Tests\Unit\Plugin;

use Illuminate\Support\Facades\Event;
use Loongdomsoft\DBCore\Plugin\AbstractPlugin;
use Loongdomsoft\DBCore\Plugin\Events\PluginDisabled;
use Loongdomsoft\DBCore\Plugin\Events\PluginEnabled;
use Loongdomsoft\DBCore\Plugin\Events\PluginInstalled;
use Loongdomsoft\DBCore\Plugin\Events\PluginUninstalled;
use Loongdomsoft\DBCore\Plugin\PluginManager;
use Loongdomsoft\DBCore\Tests\TestCase;

/**
 * PluginManager 单元测试
 */
class PluginManagerTest extends TestCase
{
    private PluginManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->app->make(PluginManager::class);
    }

    private function makePlugin(string $id = 'test/plugin'): AbstractPlugin
    {
        return new class($id) extends AbstractPlugin {
            public function __construct(private string $pluginId) {}

            public function getId(): string { return $this->pluginId; }
            public function getName(): string { return 'Test Plugin'; }
            public function getVersion(): string { return '1.0.0'; }
            public function getDescription(): string { return 'A test plugin'; }
        };
    }

    public function test_can_register_plugin(): void
    {
        $plugin = $this->makePlugin();
        $this->manager->register($plugin);
        $this->assertTrue($this->manager->has('test/plugin'));
    }

    public function test_find_returns_registered_plugin(): void
    {
        $plugin = $this->makePlugin();
        $this->manager->register($plugin);
        $this->assertSame($plugin, $this->manager->find('test/plugin'));
    }

    public function test_find_returns_null_for_unregistered_plugin(): void
    {
        $this->assertNull($this->manager->find('not/exists'));
    }

    public function test_all_returns_all_registered_plugins(): void
    {
        $plugin1 = $this->makePlugin('vendor/plugin1');
        $plugin2 = $this->makePlugin('vendor/plugin2');
        $this->manager->register($plugin1);
        $this->manager->register($plugin2);
        $this->assertCount(2, $this->manager->all());
    }

    public function test_install_dispatches_event(): void
    {
        Event::fake([PluginInstalled::class]);
        $this->app->forgetInstance(PluginManager::class);
        $this->manager = $this->app->make(PluginManager::class);

        $plugin = $this->makePlugin();
        $this->manager->install($plugin);

        Event::assertDispatched(PluginInstalled::class, function (PluginInstalled $event) use ($plugin) {
            return $event->plugin === $plugin;
        });
    }

    public function test_uninstall_dispatches_event_and_removes_plugin(): void
    {
        Event::fake([PluginUninstalled::class]);
        $this->app->forgetInstance(PluginManager::class);
        $this->manager = $this->app->make(PluginManager::class);

        $plugin = $this->makePlugin();
        $this->manager->register($plugin);
        $this->manager->uninstall($plugin);

        Event::assertDispatched(PluginUninstalled::class);
        $this->assertFalse($this->manager->has('test/plugin'));
    }

    public function test_enable_dispatches_event(): void
    {
        Event::fake([PluginEnabled::class]);
        $this->app->forgetInstance(PluginManager::class);
        $this->manager = $this->app->make(PluginManager::class);

        $plugin = $this->makePlugin();
        $this->manager->enable($plugin);

        Event::assertDispatched(PluginEnabled::class);
    }

    public function test_disable_dispatches_event(): void
    {
        Event::fake([PluginDisabled::class]);
        $this->app->forgetInstance(PluginManager::class);
        $this->manager = $this->app->make(PluginManager::class);

        $plugin = $this->makePlugin();
        $this->manager->disable($plugin);

        Event::assertDispatched(PluginDisabled::class);
    }
}
