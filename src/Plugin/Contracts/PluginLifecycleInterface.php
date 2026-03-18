<?php

declare(strict_types=1);

namespace DBCore\Plugin\Contracts;

use DBCore\Support\Contracts\LifecycleInterface;

/**
 * 插件生命周期契约
 *
 * 扩展 Support 模块的 LifecycleInterface，描述 Plugin 模块中
 * 具备完整生命周期管理能力的对象所需遵守的协议。
 *
 * 继承 LifecycleInterface 的意义：
 * - install / enable / disable / uninstall 四个方法语义与平台规范一致
 * - 所有动作均返回 ResultInterface，调用方通过结果判断状态
 *
 * 实现类：DBCore\Plugin\Managers\PluginManager
 */
interface PluginLifecycleInterface extends LifecycleInterface {}
