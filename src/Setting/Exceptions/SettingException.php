<?php

declare(strict_types=1);

namespace DBCore\Setting\Exceptions;

use DBCore\Support\Exceptions\DBCoreException;

/**
 * Setting 模块异常基类
 *
 * Setting 模块内所有自定义异常均应继承自本类，
 * 以便宿主应用可以通过 SettingException 统一捕获平台设置相关错误。
 *
 * 继承自 DBCoreException，最终追溯至 RuntimeException。
 */
class SettingException extends DBCoreException {}
