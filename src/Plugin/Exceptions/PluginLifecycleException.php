<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

/**
 * 插件生命周期操作失败异常
 *
 * 用于以下场景：
 * - 安装、启用、禁用、卸载等生命周期动作执行失败
 * - 状态流转非法（如未安装的插件尝试启用）
 * - 插件入口类的生命周期方法抛出未预期错误
 *
 * 继承自 PluginException，属于插件异常树的一部分。
 */
class PluginLifecycleException extends PluginException {}
