<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

use DBCore\Support\Exceptions\DBCoreException;

/**
 * 插件模块异常基类
 *
 * 所有 Plugin 模块抛出的异常均应继承自本类，
 * 宿主应用可通过捕获 PluginException 统一处理插件相关错误。
 *
 * 继承自 DBCoreException，处于 DBCore 平台异常树中。
 */
class PluginException extends DBCoreException {}
