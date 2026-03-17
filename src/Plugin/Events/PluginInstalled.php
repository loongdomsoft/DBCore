<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin\Events;

use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;

/**
 * 插件已安装事件
 */
class PluginInstalled
{
    public function __construct(
        /** 已安装的插件实例 */
        public readonly PluginContract $plugin,
    ) {}
}
