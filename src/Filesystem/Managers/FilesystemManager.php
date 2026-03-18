<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Managers;

use DBCore\Filesystem\Contracts\FileLocatorInterface;
use DBCore\Filesystem\Contracts\FilesystemManagerInterface;
use DBCore\Filesystem\Contracts\FileUrlResolverInterface;
use DBCore\Filesystem\Data\FileReference;

/**
 * 文件系统管理器
 *
 * 聚合 PathGenerator、FileLocator、FileUrlResolver，提供统一文件引用、定位、URL 解析入口。
 * 不直接承担业务上传流程。
 */
class FilesystemManager implements FilesystemManagerInterface
{
    public function __construct(
        protected FileLocatorInterface $locator,
        protected FileUrlResolverInterface $urlResolver,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function makeReference(
        string $disk,
        string $path,
        string $visibility = 'private',
        array $metadata = [],
    ): FileReference {
        return new FileReference($disk, $path, $visibility, $metadata);
    }

    /**
     * {@inheritdoc}
     */
    public function locate(FileReference $reference): string
    {
        return $this->locator->locate($reference);
    }

    /**
     * {@inheritdoc}
     */
    public function url(FileReference $reference): ?string
    {
        return $this->urlResolver->resolve($reference);
    }
}
