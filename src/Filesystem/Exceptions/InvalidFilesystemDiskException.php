<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Exceptions;

use InvalidArgumentException;

/**
 * 无效文件系统磁盘异常
 *
 * 当请求使用的磁盘名称在系统配置中不存在，或无法解析到
 * 有效的 FileStorageInterface 驱动实现时，抛出本异常。
 *
 * 常见触发场景：
 * - FilesystemManager::disk() 传入了未注册的磁盘名称
 * - 配置项 filesystems.disks 中缺少对应磁盘定义
 *
 * 继承 InvalidArgumentException，表示调用方参数非法。
 */
class InvalidFilesystemDiskException extends InvalidArgumentException
{
    /**
     * 非法的磁盘名称
     */
    protected string $diskName;

    /**
     * 构造无效磁盘异常
     *
     * @param string          $diskName 请求使用的非法磁盘名称
     * @param \Throwable|null $previous 上一层异常
     */
    public function __construct(string $diskName, ?\Throwable $previous = null)
    {
        $this->diskName = $diskName;

        parent::__construct(
            message:  "文件系统磁盘 [{$diskName}] 未注册或配置无效，请检查 filesystems.php 配置。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回非法的磁盘名称
     */
    public function getDiskName(): string
    {
        return $this->diskName;
    }
}
