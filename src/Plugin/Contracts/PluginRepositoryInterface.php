<?php

declare(strict_types=1);

namespace DBCore\Plugin\Contracts;

use DBCore\Plugin\Data\PluginState;

/**
 * 插件状态仓储契约
 *
 * 封装插件状态的持久化读写操作，使 PluginManager 不直接依赖底层存储细节。
 *
 * 职责范围：
 * - 读取（all / find）
 * - 写入（save）
 * - 删除（delete）
 *
 * 实现类可基于数据库（core_plugins 表）、JSON 文件、缓存等方式实现，
 * 对 PluginManager 完全透明。
 *
 * 当前阶段只定义 Contract，DatabasePluginRepository 实现后置。
 */
interface PluginRepositoryInterface
{
    /**
     * 返回所有已持久化的插件状态集合
     *
     * @return array<string, PluginState> 键为插件 identifier
     */
    public function all(): array;

    /**
     * 根据插件标识符查找对应状态
     *
     * 插件未在持久化存储中存在时返回 null。
     */
    public function find(string $plugin): ?PluginState;

    /**
     * 保存（新增或更新）插件状态
     *
     * 返回持久化后的 PluginState 实例（可能携带数据库自动填充的字段）。
     */
    public function save(PluginState $state): PluginState;

    /**
     * 根据插件标识符删除持久化状态记录
     *
     * 返回 true 表示删除成功，false 表示记录不存在。
     */
    public function delete(string $plugin): bool;
}
