<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginManifest;
use DBCore\Plugin\Data\PluginState;

/**
 * 插件安装前事件
 *
 * 在 PluginManager::install() 执行安装动作前派发。
 * 监听方可在此阶段执行前置校验或记录日志，但不应修改安装流程。
 */
class PluginInstalling
{
    /**
     * @param PluginManifest       $plugin  目标插件的 Manifest 信息
     * @param PluginState|null     $state   当前持久化状态（首次安装时为 null）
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
     * 返回当前持久化状态，首次安装时为 null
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
