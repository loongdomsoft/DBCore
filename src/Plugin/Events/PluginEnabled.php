<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\PluginManifest;

/**
 * 插件启用后事件
 *
 * 在 PluginManager::enable() 启用动作成功完成后派发。
 * Audit / Notification 模块可监听此事件记录操作日志或通知管理员。
 */
class PluginEnabled
{
    /**
     * @param PluginManifest       $manifest 目标插件的 Manifest 信息
     * @param PluginState          $state    启用后的最新持久化状态
     * @param array<string, mixed> $payload  本次操作的附加参数
     */
    public function __construct(
        public readonly PluginManifest $manifest,
        public readonly PluginState    $state,
        public readonly array          $payload = [],
    ) {}
}
