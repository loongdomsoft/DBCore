<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin;

use Illuminate\Contracts\Events\Dispatcher;
use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;
use Loongdomsoft\DBCore\Plugin\Events\PluginDisabled;
use Loongdomsoft\DBCore\Plugin\Events\PluginEnabled;
use Loongdomsoft\DBCore\Plugin\Events\PluginInstalled;
use Loongdomsoft\DBCore\Plugin\Events\PluginUninstalled;

/**
 * 插件管理器
 *
 * 提供插件发现、安装、启用、禁用、卸载、注册与生命周期事件分发能力。
 */
class PluginManager
{
    /**
     * 已注册的插件集合
     *
     * @var array<string, PluginContract>
     */
    protected array $plugins = [];

    public function __construct(
        /** 事件调度器 */
        protected Dispatcher $events,
    ) {}

    /**
     * 注册一个插件
     */
    public function register(PluginContract $plugin): void
    {
        $this->plugins[$plugin->getId()] = $plugin;
        $plugin->register();
    }

    /**
     * 启动所有已注册插件
     */
    public function boot(): void
    {
        foreach ($this->plugins as $plugin) {
            $plugin->boot();
        }
    }

    /**
     * 安装指定插件
     */
    public function install(PluginContract $plugin): void
    {
        $plugin->onInstall();
        $this->events->dispatch(new PluginInstalled($plugin));
    }

    /**
     * 卸载指定插件
     */
    public function uninstall(PluginContract $plugin): void
    {
        $plugin->onUninstall();
        $this->events->dispatch(new PluginUninstalled($plugin));
        unset($this->plugins[$plugin->getId()]);
    }

    /**
     * 启用指定插件
     */
    public function enable(PluginContract $plugin): void
    {
        $plugin->onEnable();
        $this->events->dispatch(new PluginEnabled($plugin));
    }

    /**
     * 禁用指定插件
     */
    public function disable(PluginContract $plugin): void
    {
        $plugin->onDisable();
        $this->events->dispatch(new PluginDisabled($plugin));
    }

    /**
     * 根据 ID 获取已注册插件
     */
    public function find(string $id): ?PluginContract
    {
        return $this->plugins[$id] ?? null;
    }

    /**
     * 获取所有已注册插件
     *
     * @return array<string, PluginContract>
     */
    public function all(): array
    {
        return $this->plugins;
    }

    /**
     * 判断插件是否已注册
     */
    public function has(string $id): bool
    {
        return isset($this->plugins[$id]);
    }
}
