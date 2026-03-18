<?php

declare(strict_types=1);

namespace DBCore\Support\Exceptions;

/**
 * DBCore 平台异常基类
 *
 * 所有 DBCore 模块抛出的异常均应继承自本类，
 * 以便宿主应用可以统一捕获并处理平台级异常。
 *
 * 继承自 \RuntimeException，代表运行期可识别的平台错误。
 */
class DBCoreException extends \RuntimeException {}
