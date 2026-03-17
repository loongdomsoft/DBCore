<?php

declare(strict_types=1);

namespace DBCore\Admin;

use DBCore\Admin\Contracts\AdminModuleInterface;
use DBCore\Admin\Exceptions\AdminInitializationException;
use DBCore\Admin\Support\AdminModuleManifest;

/**
 * 后台面板注册表
 *
 * 维护 DBCore Admin 后台中所有已注册的面板标识与后台模块集合。
 * 作为内存注册中心，提供模块的注册、查询与遍历能力。
 *
 * 职责说明：
 * - 管理后台面板标识（panelId）的注册与唯一性校验
 * - 管理实现了 AdminModuleInterface 的模块实例注册
 * - 管理 AdminModuleManifest 元数据的存储与查询
 * - 为 AdminManager 提供已注册模块的集合视图
 *
 * 设计说明：
 * - 本类通常以单例形式绑定至 IoC 容器，由 AdminManager 持有
 * - 不承载生命周期执行逻辑，仅负责存储与查询
 * - 面板注册（registerPanel）为扩展 Filament Panel 能力预留，当前阶段仅记录标识
 * - 与 PluginRegistry、FilesystemRegistry 保持一致，注册表类型统一置于模块根目录
 */
class AdminPanelRegistry
{
    /**
     * 已注册的后台面板标识集合
     *
     * 键为 panelId，值为面板配置数组（当前阶段仅占位，后续扩展）
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $panels = [];

    /**
     * 已注册的后台模块实例集合
     *
     * 键为模块 identifier，值为 AdminModuleInterface 实现实例
     *
     * @var array<string, AdminModuleInterface>
     */
    protected array $modules = [];

    /**
     * 已注册的后台模块元数据集合
     *
     * 键为模块 identifier，值为 AdminModuleManifest 值对象
     *
     * @var array<string, AdminModuleManifest>
     */
    protected array $manifests = [];

    /**
     * 注册一个后台面板标识
     *
     * 面板标识在整个注册表中必须唯一。重复注册同一标识时抛出异常。
     * 当前阶段仅记录标识与基础元数据，后续将扩展为与 Filament Panel 配置联动。
     *
     * @param  string               $panelId 面板唯一标识符，例如 "admin"
     * @param  array<string, mixed> $config  面板配置项（可选，当前阶段预留）
     * @throws AdminInitializationException 面板标识重复时
     */
    public function registerPanel(string $panelId, array $config = []): void
    {
        // 防止同一面板被重复注册，确保注册表状态一致性
        if (isset($this->panels[$panelId])) {
            throw AdminInitializationException::duplicatePanel($panelId);
        }

        $this->panels[$panelId] = $config;
    }

    /**
     * 注册一个后台模块实例
     *
     * 模块标识在整个注册表中必须唯一。重复注册同一模块时抛出异常。
     *
     * @param  AdminModuleInterface $module 待注册的后台模块实例
     * @throws AdminInitializationException 模块标识重复时
     */
    public function registerModule(AdminModuleInterface $module): void
    {
        $identifier = $module->getIdentifier();

        // 防止同一模块被重复注册
        if (isset($this->modules[$identifier])) {
            throw AdminInitializationException::duplicateModule($identifier);
        }

        $this->modules[$identifier] = $module;
    }

    /**
     * 注册一个后台模块元数据清单
     *
     * AdminModuleManifest 与模块实例可独立注册，
     * 支持仅有元数据而未实例化入口类的轻量模块描述场景。
     *
     * @param  AdminModuleManifest $manifest 待注册的模块元数据
     * @throws AdminInitializationException 模块标识重复时
     */
    public function registerManifest(AdminModuleManifest $manifest): void
    {
        $identifier = $manifest->identifier;

        // 检查是否已存在同标识的元数据
        if (isset($this->manifests[$identifier])) {
            throw AdminInitializationException::duplicateModule($identifier);
        }

        $this->manifests[$identifier] = $manifest;
    }

    /**
     * 按标识符查找已注册的后台模块实例
     *
     * @param  string $identifier 模块标识符
     * @return AdminModuleInterface|null 未注册时返回 null
     */
    public function findModule(string $identifier): ?AdminModuleInterface
    {
        return $this->modules[$identifier] ?? null;
    }

    /**
     * 按标识符查找已注册的模块元数据清单
     *
     * @param  string $identifier 模块标识符
     * @return AdminModuleManifest|null 未注册时返回 null
     */
    public function findManifest(string $identifier): ?AdminModuleManifest
    {
        return $this->manifests[$identifier] ?? null;
    }

    /**
     * 返回所有已注册的后台模块实例
     *
     * @return array<string, AdminModuleInterface>
     */
    public function allModules(): array
    {
        return $this->modules;
    }

    /**
     * 返回所有处于启用状态的后台模块实例
     *
     * 通过调用 AdminModuleInterface::isEnabled() 进行过滤。
     *
     * @return array<string, AdminModuleInterface>
     */
    public function enabledModules(): array
    {
        return array_filter($this->modules, fn (AdminModuleInterface $m) => $m->isEnabled());
    }

    /**
     * 返回所有已注册的面板标识列表
     *
     * @return list<string>
     */
    public function panelIds(): array
    {
        return array_keys($this->panels);
    }

    /**
     * 判断指定面板标识是否已注册
     *
     * @param  string $panelId 面板标识符
     * @return bool
     */
    public function hasPanel(string $panelId): bool
    {
        return isset($this->panels[$panelId]);
    }

    /**
     * 判断指定模块标识是否已注册
     *
     * @param  string $identifier 模块标识符
     * @return bool
     */
    public function hasModule(string $identifier): bool
    {
        return isset($this->modules[$identifier]);
    }
}
