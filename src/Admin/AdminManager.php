<?php

declare(strict_types=1);

namespace DBCore\Admin;

use DBCore\Admin\Contracts\AdminModuleInterface;
use DBCore\Admin\Contracts\NavigationProviderInterface;
use DBCore\Admin\DTOs\NavigationGroup;
use DBCore\Admin\DTOs\NavigationItem;
use DBCore\Admin\Exceptions\AdminInitializationException;
use DBCore\Admin\AdminPanelRegistry;
use DBCore\Admin\Support\AdminModuleManifest;

/**
 * Admin 模块管理器
 *
 * 作为 DBCore Admin 模块的核心入口协调类，统一管理后台基础设施的生命周期。
 *
 * 职责说明：
 * - 协调 AdminPanelRegistry 完成面板与模块的注册
 * - 驱动所有已启用模块执行 register() 和 boot() 生命周期
 * - 收集所有实现了 NavigationProviderInterface 的模块提供的导航结构
 * - 按权限标识收集所有模块所需权限，供 Permission 模块统一注册
 *
 * 扩展说明：
 * - 后续阶段将扩展为与 Filament Panel 深度联动，实现动态导航注入
 * - 插件接入后台时，通过 AdminManager::registerModule() 完成接入
 * - 权限检查应委托给 Permission 模块，AdminManager 只做声明式收集
 * - 不直接处理 HTTP 请求，不承载任何业务后台页面逻辑
 *
 * 绑定方式：
 * AdminManager 应以单例形式绑定至 IoC 容器，由 DBCoreServiceProvider 完成注册。
 */
class AdminManager
{
    /**
     * 默认后台面板标识
     */
    protected const DEFAULT_PANEL_ID = 'admin';

    /**
     * 后台面板注册表，维护面板与模块集合
     */
    protected AdminPanelRegistry $registry;

    /**
     * 当前后台上下文，在 boot 阶段构建
     */
    protected ?AdminContext $context = null;

    /**
     * 标记 boot 阶段是否已执行，防止重复 boot
     */
    protected bool $booted = false;

    /**
     * 构造 Admin 管理器实例
     *
     * @param AdminPanelRegistry $registry 后台面板注册表，由 ServiceProvider 注入
     */
    public function __construct(AdminPanelRegistry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * 注册一个后台模块至注册表
     *
     * 此方法只做内存注册，不触发任何生命周期动作。
     * 通常在 ServiceProvider::register() 阶段由核心或插件调用。
     *
     * @param  AdminModuleInterface $module 待注册的后台模块实例
     * @throws AdminInitializationException 模块标识重复时
     */
    public function registerModule(AdminModuleInterface $module): void
    {
        $this->registry->registerModule($module);
    }

    /**
     * 注册一个后台模块元数据清单
     *
     * 支持轻量注册（仅记录元数据，不实例化入口类）的场景，
     * 例如插件在 register 阶段仅声明元数据，boot 阶段再实例化。
     *
     * @param  AdminModuleManifest $manifest 待注册的模块元数据清单
     * @throws AdminInitializationException 模块标识重复时
     */
    public function registerManifest(AdminModuleManifest $manifest): void
    {
        $this->registry->registerManifest($manifest);
    }

    /**
     * 注册后台面板标识
     *
     * 为 Filament Panel 的后续接入预留入口，当前阶段仅记录标识。
     *
     * @param  string               $panelId 面板唯一标识符
     * @param  array<string, mixed> $config  面板配置项（当前阶段预留）
     * @throws AdminInitializationException 面板标识重复时
     */
    public function registerPanel(string $panelId, array $config = []): void
    {
        $this->registry->registerPanel($panelId, $config);
    }

    /**
     * 执行所有已启用模块的 register 生命周期
     *
     * 遍历注册表中所有已启用的模块，依次调用其 register() 方法。
     * 此方法应在 DBCoreServiceProvider::register() 阶段调用一次。
     * 调用顺序不保证，模块 register() 内不应依赖其他模块已完成注册。
     */
    public function registerAll(): void
    {
        foreach ($this->registry->enabledModules() as $module) {
            // 执行模块 register 生命周期，完成 IoC 绑定等基础资源注册
            $module->register();
        }
    }

    /**
     * 执行所有已启用模块的 boot 生命周期并构建后台上下文
     *
     * 遍历已启用模块，依次调用其 boot() 方法，传递当前后台上下文。
     * 此方法应在 DBCoreServiceProvider::boot() 阶段调用一次。
     * boot 阶段保证所有核心服务已完成绑定，模块可安全依赖其他服务。
     *
     * @param  AdminContext|null $context 后台上下文；null 时自动构建默认上下文
     */
    public function bootAll(?AdminContext $context = null): void
    {
        // 防止重复执行 boot，确保状态一致性
        if ($this->booted) {
            return;
        }

        // 若未传入上下文，则构建默认后台上下文
        $this->context = $context ?? AdminContext::default(self::DEFAULT_PANEL_ID);

        foreach ($this->registry->enabledModules() as $module) {
            // 执行模块 boot 生命周期，注册路由、视图、导航、权限声明等
            $module->boot($this->context);
        }

        $this->booted = true;
    }

    /**
     * 收集所有已启用模块提供的导航分组列表
     *
     * 遍历所有同时实现了 NavigationProviderInterface 的已启用模块，
     * 按模块导航优先级排序后合并返回全部导航分组。
     *
     * @return list<NavigationGroup>
     */
    public function collectNavigationGroups(): array
    {
        $groups = [];

        // 只收集实现了 NavigationProviderInterface 的已启用模块的导航分组
        foreach ($this->getNavigationProviders() as $provider) {
            foreach ($provider->getNavigationGroups() as $group) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * 收集所有已启用模块提供的导航条目列表
     *
     * 遍历所有同时实现了 NavigationProviderInterface 的已启用模块，
     * 按模块导航优先级排序后合并返回全部导航条目。
     *
     * @return list<NavigationItem>
     */
    public function collectNavigationItems(): array
    {
        $items = [];

        // 只收集实现了 NavigationProviderInterface 的已启用模块的导航条目
        foreach ($this->getNavigationProviders() as $provider) {
            foreach ($provider->getNavigationItems() as $item) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * 收集所有已启用模块声明的权限标识列表（去重后）
     *
     * 汇总所有模块通过 requiredPermissions() 声明的权限标识，
     * 供 Permission 模块批量注册时使用。
     *
     * @return list<string>
     */
    public function collectRequiredPermissions(): array
    {
        $permissions = [];

        foreach ($this->registry->enabledModules() as $module) {
            foreach ($module->requiredPermissions() as $permission) {
                $permissions[] = $permission;
            }
        }

        // 去重后返回，避免 Permission 模块重复注册同一权限
        return array_values(array_unique($permissions));
    }

    /**
     * 返回当前后台上下文
     *
     * 若 boot 阶段尚未执行，则返回 null。
     *
     * @return AdminContext|null
     */
    public function getContext(): ?AdminContext
    {
        return $this->context;
    }

    /**
     * 判断 Admin 模块是否已完成 boot 初始化
     *
     * @return bool
     */
    public function isBooted(): bool
    {
        return $this->booted;
    }

    /**
     * 返回后台面板注册表实例
     *
     * 供需要直接操作注册表的扩展场景使用，一般情况下应通过 AdminManager 间接操作。
     *
     * @return AdminPanelRegistry
     */
    public function getRegistry(): AdminPanelRegistry
    {
        return $this->registry;
    }

    /**
     * 获取所有同时实现了 NavigationProviderInterface 的已启用模块
     * 并按导航优先级升序排序
     *
     * @return list<NavigationProviderInterface&AdminModuleInterface>
     */
    protected function getNavigationProviders(): array
    {
        $providers = array_filter(
            $this->registry->enabledModules(),
            fn (AdminModuleInterface $m) => $m instanceof NavigationProviderInterface,
        );

        // 按导航优先级升序排序，确保核心模块导航排在插件之前
        usort($providers, fn ($a, $b) => $a->getNavigationPriority() <=> $b->getNavigationPriority());

        return array_values($providers);
    }
}
