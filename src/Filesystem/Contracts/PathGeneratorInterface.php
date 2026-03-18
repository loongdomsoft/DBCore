<?php

declare(strict_types=1);

namespace DBCore\Filesystem\Contracts;

/**
 * 路径生成器契约
 *
 * 定义平台统一的文件路径规则，用于系统目录、应用目录、插件目录的路径生成。
 * 实现类应遵循 DBCore 约定的目录结构，便于跨模块一致定位文件。
 */
interface PathGeneratorInterface
{
    /**
     * 生成系统级路径
     *
     * 如 storage、cache 等 Laravel 标准目录下的路径。
     *
     * @param  string $path 相对子路径，空字符串表示目录根
     * @return string       绝对路径
     */
    public function forSystem(string $path = ''): string;

    /**
     * 生成应用级路径
     *
     * 按应用标识划分的目录，如多应用场景下的 app/{app}/...。
     *
     * @param  string $app  应用标识
     * @param  string $path 相对子路径
     * @return string       绝对路径
     */
    public function forApp(string $app, string $path = ''): string;

    /**
     * 生成插件级路径
     *
     * 按插件标识划分的目录，如 plugins/{plugin}/...。
     *
     * @param  string $plugin 插件标识，如 vendor/plugin-name
     * @param  string $path   相对子路径
     * @return string         绝对路径
     */
    public function forPlugin(string $plugin, string $path = ''): string;
}
