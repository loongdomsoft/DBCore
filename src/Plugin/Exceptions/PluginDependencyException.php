<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

/**
 * 插件依赖不满足异常
 *
 * 用于以下场景：
 * - 安装或启用插件时，声明的依赖插件未安装或未启用
 * - 依赖版本不兼容
 *
 * 继承自 PluginException，属于插件异常树的一部分。
 */
class PluginDependencyException extends PluginException {}
