<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Exceptions;

use RuntimeException;

/**
 * 文件系统模块基础异常
 *
 * 路径解析失败、定位失败、URL 解析失败等场景的统一异常基类。
 */
class FilesystemException extends RuntimeException
{
}
