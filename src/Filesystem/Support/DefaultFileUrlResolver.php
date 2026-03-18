<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Support;

use Illuminate\Contracts\Foundation\Application;
use DBCore\Filesystem\Contracts\FileUrlResolverInterface;
use DBCore\Filesystem\Data\FileReference;

/**
 * 默认文件 URL 解析器
 *
 * 基于 Laravel Storage 的 url() 方法解析文件访问 URL。
 * 私有磁盘或解析失败时返回 null。
 */
class DefaultFileUrlResolver implements FileUrlResolverInterface
{
    public function __construct(
        protected Application $app,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function resolve(FileReference $reference): ?string
    {
        try {
            $disk = $this->app->make('filesystem')->disk($reference->getDisk());

            if (! method_exists($disk, 'url')) {
                return null;
            }

            $url = $disk->url($reference->getPath());

            return $url !== '' ? $url : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
