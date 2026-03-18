<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginManifest;
use DBCore\Plugin\Data\PluginState;

/**
 * 插件安装后事件
 *
 * 在 PluginManager::install() 安装动作成功完成后派发。
 * 监听方可在此阶段触发后置操作，如清除缓存、记录审计日志等。
 */
class PluginInstalled
{
    /**
     * @param PluginManifest       $plugin  目标插件的 Manifest 信息
     * @param PluginState|null     $state   安装后的最新持久化状态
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
     * 返回安装后的最新持久化状态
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
