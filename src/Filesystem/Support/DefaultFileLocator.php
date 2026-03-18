<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Support;

use Illuminate\Contracts\Foundation\Application;
use DBCore\Filesystem\Contracts\FileLocatorInterface;
use DBCore\Filesystem\Data\FileReference;
use DBCore\Filesystem\Exceptions\FilesystemException;

/**
 * 默认文件定位器
 *
 * 基于 Laravel Storage 获取本地磁盘文件的绝对路径。
 * 仅支持配置了 root 的本地磁盘；云存储磁盘将抛出 FilesystemException。
 */
class DefaultFileLocator implements FileLocatorInterface
{
    public function __construct(
        protected Application $app,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function locate(FileReference $reference): string
    {
        $disk = $this->app->make('filesystem')->disk($reference->getDisk());

        // Laravel LocalFilesystemAdapter 提供 path() 方法
        if (! method_exists($disk, 'path')) {
            throw new FilesystemException(
                "磁盘 [{$reference->getDisk()}] 不支持本地路径定位，仅本地磁盘可用。"
            );
        }

        return $disk->path($reference->getPath());
    }
}
