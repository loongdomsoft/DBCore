<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\PluginManifest;

/**
 * 插件卸载后事件
 *
 * 在 PluginManager::uninstall() 卸载动作成功完成后派发。
 * 此时持久化状态已删除，故 state 为 null。
 * Audit 模块可监听此事件记录不可逆操作日志。
 */
class PluginUninstalled
{
    /**
     * @param PluginManifest       $manifest 目标插件的 Manifest 信息
     * @param array<string, mixed> $payload  本次操作的附加参数
     */
    public function __construct(
        public readonly PluginManifest $manifest,
        public readonly array          $payload = [],
    ) {}
}
