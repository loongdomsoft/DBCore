<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginManifest;
use DBCore\Plugin\Data\PluginState;

/**
 * 插件卸载前事件
 *
 * 在 PluginManager::uninstall() 执行卸载动作前派发。
 * 监听方可在此阶段执行清理前检查或备份。
 */
class PluginUninstalling
{
    /**
     * @param PluginManifest       $plugin  目标插件的 Manifest 信息
     * @param PluginState|null     $state   卸载前的当前持久化状态
     * @param array<string, mixed> $payload 本次操作的附加参数
     */
    public function __construct(
        public readonly PluginManifest $plugin,
        public readonly ?PluginState   $state   = null,
        public readonly array          $payload = [],
    ) {}

    /**
     * 返回目标插件的 Manifest 信息
     */
    public function getPlugin(): PluginManifest
    {
        return $this->plugin;
    }

    /**
     * 返回卸载前的当前持久化状态
     */
    public function getState(): ?PluginState
    {
        return $this->state;
    }

    /**
     * 返回本次操作的附加参数
     *
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }
}
