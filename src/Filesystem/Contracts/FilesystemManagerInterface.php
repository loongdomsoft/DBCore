<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Contracts;

use DBCore\Filesystem\Data\FileReference;

/**
 * 文件系统管理器契约
 *
 * 定义平台统一文件路径、定位、URL 解析入口。
 * 聚合 PathGenerator、FileLocator、FileUrlResolver，不直接承担业务上传流程。
 */
interface FilesystemManagerInterface
{
    /**
     * 创建文件引用对象
     *
     * @param  string               $disk       磁盘名称
     * @param  string               $path       相对于磁盘根的路径
     * @param  string               $visibility 可见性：'public' | 'private'
     * @param  array<string, mixed> $metadata   附加元数据
     */
    public function makeReference(
        string $disk,
        string $path,
        string $visibility = 'private',
        array $metadata = [],
    ): FileReference;

    /**
     * 定位文件绝对路径
     *
     * @param  FileReference $reference 文件引用
     * @return string                    本地绝对路径
     */
    public function locate(FileReference $reference): string;

    /**
     * 解析文件访问 URL
     *
     * @param  FileReference $reference 文件引用
     * @return string|null               可访问 URL；无法解析时返回 null
     */
    public function url(FileReference $reference): ?string;
}
