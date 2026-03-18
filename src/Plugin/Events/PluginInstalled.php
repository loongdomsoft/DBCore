<?php

declare(strict_types=1);

namespace DBCore\Plugin\Events;

use DBCore\Plugin\Data\PluginState;
use DBCore\Plugin\PluginManifest;

/**
 * 插件安装后事件
 *
 * 在 PluginManager::install() 安装动作成功完成后派发。
 * 监听方可在此阶段触发后置操作，如清除缓存、记录审计日志等。
 */
class PluginInstalled
{
    /**
     * @param PluginManifest       $manifest 目标插件的 Manifest 信息
     * @param PluginState          $state    安装后的最新持久化状态
     * @param array<string, mixed> $payload  本次操作的附加参数
     */
    public function __construct(
        public readonly PluginManifest $manifest,
        public readonly PluginState    $state,
        public readonly array          $payload = [],
    ) {}
}
