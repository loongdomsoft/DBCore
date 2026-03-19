<?php

declare(strict_types=1);

namespace DBCore\Auth\Exceptions;

use DBCore\Support\Exceptions\DBCoreException;

/**
 * Auth 模块异常基类
 *
 * 所有 Auth 模块抛出的异常均应继承自本类，
 * 便于宿主应用统一捕获并处理认证相关错误。
 *
 * 设计说明：
 * - 继承 DBCoreException，与 Support 基线统一
 * - 保持轻量，当前第一步不需要复杂子异常
 * - AuthenticationException、UnauthenticatedException 可继承本类
 */
class AuthException extends DBCoreException {}
