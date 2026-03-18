<?php

declare(strict_types=1);

namespace DBCore\Support\Exceptions;

/**
 * 运行时操作失败异常
 *
 * 用于以下场景：
 * - 插件安装/启用/禁用/卸载等生命周期操作失败
 * - 模块内部运行期动作无法完成
 * - 预期状态与实际状态不符导致操作中止
 *
 * 区别于 InvalidConfigurationException（配置问题），
 * 本异常代表配置正确但执行过程中出现的运行期错误。
 *
 * 继承自 DBCoreException，属于平台异常树的一部分。
 */
class RuntimeOperationException extends DBCoreException {}
