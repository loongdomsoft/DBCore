<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Exceptions;

use RuntimeException;

/**
 * 文件未找到异常
 *
 * 当对指定路径执行读取、删除、获取 URL 等操作，
 * 而目标文件在存储驱动中不存在时抛出本异常。
 *
 * 常见触发场景：
 * - FileStorageInterface::get() 读取不存在的文件
 * - FilesystemManager 操作时目标路径不存在
 *
 * 继承 RuntimeException，属于非受检异常。
 */
class FileNotFoundException extends RuntimeException
{
    /**
     * 未找到文件的路径
     */
    protected string $filePath;

    /**
     * 未找到文件所在的磁盘名称
     */
    protected string $disk;

    /**
     * 构造文件未找到异常
     *
     * @param string          $path     未找到的文件路径
     * @param string          $disk     文件所在磁盘名称
     * @param \Throwable|null $previous 上一层异常
     */
    public function __construct(string $path, string $disk = 'default', ?\Throwable $previous = null)
    {
        $this->filePath = $path;
        $this->disk     = $disk;

        parent::__construct(
            message:  "文件 [{$path}] 在磁盘 [{$disk}] 中不存在。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回未找到的文件路径
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * 返回文件所在的磁盘名称
     */
    public function getDisk(): string
    {
        return $this->disk;
    }
}
