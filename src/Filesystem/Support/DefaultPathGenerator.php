<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Support;

use Illuminate\Contracts\Foundation\Application;
use DBCore\Filesystem\Contracts\PathGeneratorInterface;

/**
 * 默认路径生成器
 *
 * 基于 Laravel base_path、storage_path 与插件配置生成统一路径。
 * 遵循 DBCore 约定的目录结构。
 */
class DefaultPathGenerator implements PathGeneratorInterface
{
    public function __construct(
        protected Application $app,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function forSystem(string $path = ''): string
    {
        $base = $this->app->storagePath();

        return $path !== ''
            ? $base . DIRECTORY_SEPARATOR . $this->normalizePath($path)
            : $base;
    }

    /**
     * {@inheritdoc}
     */
    public function forApp(string $app, string $path = ''): string
    {
        $base = $this->app->storagePath('app/' . $this->normalizeSegment($app));

        return $path !== ''
            ? $base . DIRECTORY_SEPARATOR . $this->normalizePath($path)
            : $base;
    }

    /**
     * {@inheritdoc}
     */
    public function forPlugin(string $plugin, string $path = ''): string
    {
        $scanPaths = config('dbcore.plugin.scan_paths', ['plugins']);
        $root      = (string) ($scanPaths[0] ?? 'plugins');
        $base     = $this->app->basePath($root . '/' . $this->normalizeSegment($plugin));

        return $path !== ''
            ? $base . DIRECTORY_SEPARATOR . $this->normalizePath($path)
            : $base;
    }

    /**
     * 规范化路径片段，去除多余斜杠
     */
    protected function normalizePath(string $path): string
    {
        return trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    /**
     * 规范化单段标识，防止路径穿越
     */
    protected function normalizeSegment(string $segment): string
    {
        $normalized = str_replace('..', '', $segment);

        return trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalized), DIRECTORY_SEPARATOR);
    }
}
