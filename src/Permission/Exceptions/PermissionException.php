<?php

declare(strict_types=1);

namespace DBCore\Permission\Exceptions;

use DBCore\Support\Exceptions\DBCoreException;

/**
 * Permission 模块异常基类
 *
 * 所有 Permission 模块抛出的异常均应继承自本类，
 * 便于宿主应用统一捕获并处理授权相关错误。
 *
 * 设计说明：
 * - 继承 DBCoreException，与 Support 基线统一
 * - 保持轻量，当前第一步不需要复杂子异常
 */
class PermissionException extends DBCoreException {}
