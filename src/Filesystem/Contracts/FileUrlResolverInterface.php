<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Contracts;

use DBCore\Filesystem\Data\FileReference;

/**
 * 文件 URL 解析器契约
 *
 * 根据 FileReference 解析出可访问的 HTTP URL。
 * 私有文件可能返回 null 或带签名的临时链接，由实现类决定。
 */
interface FileUrlResolverInterface
{
    /**
     * 解析文件访问 URL
     *
     * @param  FileReference $reference 文件引用
     * @return string|null               可访问 URL；无法解析时返回 null
     */
    public function resolve(FileReference $reference): ?string;
}
