<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\PluginManifest;

/**
 * 插件禁用前事件
 *
 * 在 PluginManager::disable() 执行禁用动作前派发。
 */
class PluginDisabling
{
    /**
     * @param PluginManifest       $manifest 目标插件的 Manifest 信息
     * @param PluginState          $state    禁用前的当前持久化状态
     * @param array<string, mixed> $payload  本次操作的附加参数
     */
    public function __construct(
        public readonly PluginManifest $manifest,
        public readonly PluginState    $state,
        public readonly array          $payload = [],
    ) {}
}
