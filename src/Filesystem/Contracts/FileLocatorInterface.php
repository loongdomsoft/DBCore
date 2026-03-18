<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Contracts;

use DBCore\Filesystem\Data\FileReference;

/**
 * 文件定位器契约
 *
 * 根据 FileReference 解析出文件在本地文件系统中的绝对路径。
 * 用于需要直接访问文件流的场景（如读取、校验）。
 */
interface FileLocatorInterface
{
    /**
     * 定位文件绝对路径
     *
     * @param  FileReference $reference 文件引用
     * @return string                    本地绝对路径
     */
    public function locate(FileReference $reference): string;
}
