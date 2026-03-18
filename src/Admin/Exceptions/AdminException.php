<?php

declare(strict_types=1);

namespace DBCore\Admin\Exceptions;

use RuntimeException;

/**
 * 后台模块基础异常
 *
 * 导航注册失败、页面注册失败等场景的统一异常基类。
 */
class AdminException extends RuntimeException
{
}
