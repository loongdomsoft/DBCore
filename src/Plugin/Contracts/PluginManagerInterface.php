<?php

declare(strict_types=1);

namespace DBCore\Plugin\Contracts;

use DBCore\Plugin\Data\PluginManifest;
use DBCore\Plugin\Data\PluginState;
use DBCore\Support\Results\OperationResult;

/**
 * 插件管理器契约
 *
 * 约定插件生命周期统一管理入口必须实现的能力集合。
 * 所有插件相关操作均通过此接口的实现类（PluginManager）完成，
 * 确保调用方只依赖契约，与具体实现解耦。
 *
 * 实现类：DBCore\Plugin\Managers\PluginManager
 */
interface PluginManagerInterface
{
    /**
     * 返回所有已发现插件的 Manifest 集合
     *
     * @return array<string, PluginManifest> 键为插件 identifier
     */
    public function all(): array;

    /**
     * 根据标识符获取插件 Manifest
     *
     * 插件未被发现时返回 null。
     */
    public function find(string $plugin): ?PluginManifest;

    /**
     * 根据标识符获取插件当前持久化状态
     *
     * 插件从未安装时返回 null。
     */
    public function getState(string $plugin): ?PluginState;

    /**
     * 判断插件是否已安装（含已启用、已禁用）
     */
    public function isInstalled(string $plugin): bool;

    /**
     * 判断插件是否处于已启用状态
     */
    public function isEnabled(string $plugin): bool;

    /**
     * 安装指定插件
     *
     * 幂等：已安装则返回 skipped。
     *
     * @param  array<string, mixed> $payload 可选安装参数
     */
    public function install(string $plugin, array $payload = []): OperationResult;

    /**
     * 启用指定插件
     *
     * 幂等：已启用则返回 skipped。
     * 前置条件：插件已安装。
     *
     * @param  array<string, mixed> $payload 可选启用参数
     */
    public function enable(string $plugin, array $payload = []): OperationResult;

    /**
     * 禁用指定插件
     *
     * 幂等：未启用则返回 skipped。
     *
     * @param  array<string, mixed> $payload 可选禁用参数
     */
    public function disable(string $plugin, array $payload = []): OperationResult;

    /**
     * 卸载指定插件
     *
     * 幂等：未安装则返回 skipped。
     * 前置条件：插件已禁用（启用状态下返回 failure）。
     *
     * @param  array<string, mixed> $payload 可选卸载参数
     */
    public function uninstall(string $plugin, array $payload = []): OperationResult;

    /**
     * 检查指定插件的依赖是否满足
     *
     * 检查策略：依赖声明中的每个插件是否在已发现列表中存在，且已安装。
     * 返回 success 表示依赖全部满足，failure 时 message 包含缺失依赖说明。
     */
    public function checkDependencies(string $plugin): OperationResult;
}
