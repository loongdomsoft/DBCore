<?php

declare(strict_types=1);

namespace DBCore\Support\Exceptions;

/**
 * 配置非法异常
 *
 * 用于以下场景：
 * - 必填配置项缺失
 * - 配置格式或类型不合法
 * - 模块/插件依赖定义不完整
 *
 * 继承自 DBCoreException，属于平台异常树的一部分。
 */
class InvalidConfigurationException extends DBCoreException {}
