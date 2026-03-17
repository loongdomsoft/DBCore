<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin\Events;

use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;

/**
 * 插件已禁用事件
 */
class PluginDisabled
{
    public function __construct(
        /** 已禁用的插件实例 */
        public readonly PluginContract $plugin,
    ) {}
}
