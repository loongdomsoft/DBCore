<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin\Events;

use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;

/**
 * 插件已卸载事件
 */
class PluginUninstalled
{
    public function __construct(
        /** 已卸载的插件实例 */
        public readonly PluginContract $plugin,
    ) {}
}
