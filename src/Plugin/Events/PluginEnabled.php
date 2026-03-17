<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin\Events;

use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;

/**
 * 插件已启用事件
 */
class PluginEnabled
{
    public function __construct(
        /** 已启用的插件实例 */
        public readonly PluginContract $plugin,
    ) {}
}
