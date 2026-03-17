<?php

declare(strict_types=1);

namespace DBCore\Plugin;

/**
 * 插件元信息注册表
 *
 * 以纯内存方式维护当前运行时中所有已发现插件的元信息集合
 * 元信息以关联数组形式存储，由 PluginManifestReader 负责解析后写入
 *
 * 职责边界
 * - 仅维护内存中的插件元信息集合，不涉及持久
 * - 不执行任何插件生命周期操作（PluginManager 协调
 * - 不包含业务逻辑，只作为数据容器
 *
 * 典型数据流：
 * PluginDiscoverer PluginManifestReader PluginRegistry PluginManager
 */
class PluginRegistry
{
    /**
     * 已注册插件元信息集合
     *
     * 键为插件别名（alias / identifier），值为 PluginManifestReader 返回的标准化数组
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $plugins = [];

    /**
     * 批量写入插件元信息集合，覆盖当前所有已注册数据
     *
     * 适用于应用引导阶段一次性从扫描结果初始化注册表
     * alias 字段作为索引键，alias 缺失的条目将被跳过
     *
     * @param list<array<string, mixed>> $plugins PluginManifestReader 返回的元信息数组列表
     */
    public function set(array $plugins): void
    {
        $this->plugins = [];

        foreach ($plugins as $plugin) {
            $this->add($plugin);
        }
    }

    /**
     * 向注册表中添加单个插件元信息
     *
     * alias 字段缺失或为空则静默跳过，不抛出异常
     * 以避免单个损坏条目中断整体注册流程
     * alias 已存在，新数据将覆盖旧数据
     *
     * @param array<string, mixed> $plugin PluginManifestReader 返回的单个元信息数组
     */
    public function add(array $plugin): void
    {
        $alias = trim((string) ($plugin['identifier'] ?? $plugin['alias'] ?? ''));

        // alias 为空时静默跳过，避免以空字符串为键污染注册表
        if ($alias === '') {
            return;
        }

        $this->plugins[$alias] = $plugin;
    }

    /**
     * 返回所有已注册插件的元信息集合
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->plugins;
    }

    /**
     * 根据插件别名查找元信息，不存在时返回 null
     *
     * @param  string $alias 插件别名（对plugin.json 中的 alias 字段
     * @return array<string, mixed>|null
     */
    public function find(string $alias): ?array
    {
        return $this->plugins[$alias] ?? null;
    }

    /**
     * 判断指定别名的插件是否已注册
     *
     * @param string $alias 插件别名
     */
    public function has(string $alias): bool
    {
        return isset($this->plugins[$alias]);
    }

    /**
     * 清空注册表中的所有插件元信息
     *
     * 仅用于测试场景或完整重置引导流程，正常运行时不应调用
     */
    public function clear(): void
    {
        $this->plugins = [];
    }

    /**
     * 返回当前注册表中插件总数
     */
    public function count(): int
    {
        return count($this->plugins);
    }
}