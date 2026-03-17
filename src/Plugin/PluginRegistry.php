<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Plugin\Enums\PluginStatus;
use DBCore\Plugin\Exceptions\InvalidPluginException;
use DBCore\Plugin\Exceptions\PluginAlreadyExistsException;
use DBCore\Plugin\Exceptions\PluginNotFoundException;

/**
 * 插件注册表
 *
 * 维护当前运行时中所有已注册插件的清单集合（内存级）。
 * PluginRegistry 是 Plugin 模块的核心数据容器，所有插件的增删查
 * 均须经过本类，不允许外部直接操作底层集合。
 *
 * 职责边界：
 * - 在内存中维护 identifier → PluginManifest 的映射
 * - 提供注册、注销、查询、遍历等基础操作
 * - 不负责持久化（持久化由 PluginManager 协调数据库写入）
 * - 不负责生命周期执行（由 PluginLifecycle 处理）
 *
 * 注册表通常由 DBCoreServiceProvider 在应用引导阶段填充，
 * 之后以只读方式提供给其他模块查询。
 */
class PluginRegistry
{
    /**
     * 已注册插件清单集合
     *
     * 键为插件唯一标识符（identifier），值为对应的 PluginManifest。
     *
     * @var array<string, PluginManifest>
     */
    protected array $manifests = [];

    /**
     * 注册一个插件清单
     *
     * 若相同标识符已存在，将抛出 PluginAlreadyExistsException 阻止重复注册。
     * 注册前会校验 identifier 和 entryClass 字段不为空。
     *
     * @param  PluginManifest $manifest 待注册的插件清单
     * @throws InvalidPluginException       清单基础字段不合规时
     * @throws PluginAlreadyExistsException 相同 identifier 已存在时
     */
    public function register(PluginManifest $manifest): void
    {
        // 校验必填字段，防止非法清单进入注册表
        if ($manifest->identifier === '') {
            throw new InvalidPluginException('', '插件标识符（identifier）不能为空。');
        }

        if ($manifest->entryClass === '') {
            throw new InvalidPluginException(
                $manifest->identifier,
                '插件入口类（entry_class）不能为空。',
            );
        }

        // 防止重复注册同一插件
        if ($this->has($manifest->identifier)) {
            throw new PluginAlreadyExistsException($manifest->identifier);
        }

        $this->manifests[$manifest->identifier] = $manifest;
    }

    /**
     * 强制覆盖注册一个插件清单（用于更新场景，如升级后刷新元数据）
     *
     * 与 register() 不同，此方法允许覆盖已存在的记录，
     * 适用于插件升级后刷新内存中的版本信息。
     *
     * @param  PluginManifest $manifest 待覆盖注册的插件清单
     * @throws InvalidPluginException 清单基础字段不合规时
     */
    public function put(PluginManifest $manifest): void
    {
        if ($manifest->identifier === '') {
            throw new InvalidPluginException('', '插件标识符（identifier）不能为空。');
        }

        $this->manifests[$manifest->identifier] = $manifest;
    }

    /**
     * 从注册表中移除指定插件清单
     *
     * 仅从内存注册表中移除，不触发任何生命周期动作或数据库操作。
     *
     * @param  string $identifier 插件标识符
     * @throws PluginNotFoundException 插件不存在时
     */
    public function unregister(string $identifier): void
    {
        $this->guardExists($identifier);

        unset($this->manifests[$identifier]);
    }

    /**
     * 根据标识符获取插件清单
     *
     * @param  string $identifier 插件标识符
     * @throws PluginNotFoundException 插件不存在时
     */
    public function get(string $identifier): PluginManifest
    {
        $this->guardExists($identifier);

        return $this->manifests[$identifier];
    }

    /**
     * 根据标识符安全获取插件清单，不存在时返回 null
     *
     * @param  string $identifier 插件标识符
     */
    public function find(string $identifier): ?PluginManifest
    {
        return $this->manifests[$identifier] ?? null;
    }

    /**
     * 判断指定标识符的插件是否已注册
     */
    public function has(string $identifier): bool
    {
        return isset($this->manifests[$identifier]);
    }

    /**
     * 返回所有已注册的插件清单集合
     *
     * @return array<string, PluginManifest>
     */
    public function all(): array
    {
        return $this->manifests;
    }

    /**
     * 返回所有处于指定状态的插件清单
     *
     * @param  PluginStatus $status 目标状态
     * @return array<string, PluginManifest>
     */
    public function filterByStatus(PluginStatus $status): array
    {
        return array_filter(
            $this->manifests,
            fn(PluginManifest $m): bool => $m->status === $status,
        );
    }

    /**
     * 返回所有已启用（Enabled）插件的清单集合
     *
     * @return array<string, PluginManifest>
     */
    public function enabled(): array
    {
        return $this->filterByStatus(PluginStatus::Enabled);
    }

    /**
     * 返回当前注册表中插件总数
     */
    public function count(): int
    {
        return count($this->manifests);
    }

    /**
     * 清空整个注册表（仅用于测试或完整重置场景）
     */
    public function flush(): void
    {
        $this->manifests = [];
    }

    /**
     * 断言插件存在，不存在则抛出异常
     *
     * @throws PluginNotFoundException
     */
    protected function guardExists(string $identifier): void
    {
        if (! $this->has($identifier)) {
            throw new PluginNotFoundException($identifier);
        }
    }
}
