<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginManifest;
use DBCore\Plugin\Data\PluginState;

/**
 * 插件卸载后事件
 *
 * 在 PluginManager::uninstall() 卸载动作成功完成后派发。
 * 持久化状态已从仓储删除，state 携带卸载前的快照供审计使用。
 * Audit 模块可监听此事件记录不可逆操作日志。
 */
class PluginUninstalled
{
    /**
     * @param PluginManifest       $plugin  目标插件的 Manifest 信息
     * @param PluginState|null     $state   卸载前的状态快照（已从仓储删除）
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
     * 返回卸载前的状态快照，已从仓储删除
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
