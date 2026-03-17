<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Plugin\Enums\PluginStatus;

/**
 * 插件发现器
 *
 * 负责在指定路径或 Composer 包信息中扫描并发现可用插件，
 * 将发现结果构建为 PluginManifest 实例集合，供 PluginRegistry 注册使用。
 *
 * 职责边界：
 * - 负责"发现"阶段，即找出有哪些插件可用
 * - 不负责插件的注册、启用、禁用等生命周期操作
 * - 不负责持久化状态查询（持久化状态由数据库层提供）
 *
 * 扩展点说明（当前骨架阶段预留）：
 * - 支持从本地目录扫描发现（如 plugins/ 目录）
 * - 支持从 composer.json 的 extra.dbcore.plugins 声明发现
 * - 支持发现结果缓存，避免每次引导都重新扫描文件系统
 *
 * 当前为第一阶段最小骨架，不实现任何扫描逻辑。
 */
class PluginDiscoverer
{
    /**
     * 已注册的插件扫描路径列表
     *
     * @var list<string>
     */
    protected array $paths = [];

    /**
     * 注册一个本地插件扫描根目录
     *
     * 路径应为绝对路径，框架初始化时由 ServiceProvider 注入。
     *
     * @param string $path 插件根目录的绝对路径
     */
    public function addPath(string $path): void
    {
        if (! in_array($path, $this->paths, strict: true)) {
            $this->paths[] = $path;
        }
    }

    /**
     * 返回当前已注册的所有扫描路径
     *
     * @return list<string>
     */
    public function paths(): array
    {
        return $this->paths;
    }

    /**
     * 执行插件发现，返回发现到的插件清单集合
     *
     * 当前骨架阶段返回空数组，具体扫描逻辑将在后续迭代实现：
     * - 遍历 $this->paths，读取每个插件目录下的 manifest.json
     * - 构建 PluginManifest 实例，默认状态为 Installed
     * - 跳过无效或不合规的插件目录，记录警告日志
     *
     * @return list<PluginManifest>
     */
    public function discover(): array
    {
        // 骨架阶段：暂不实现扫描逻辑，由后续迭代补充
        return [];
    }

    /**
     * 判断当前是否配置了可用的扫描路径
     */
    public function hasPaths(): bool
    {
        return ! empty($this->paths);
    }
}
