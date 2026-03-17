<?php

declare(strict_types=1);

namespace DBCore\Admin;

use DBCore\Admin\DTOs\NavigationGroup;
use DBCore\Admin\DTOs\NavigationItem;

/**
 * Admin 模块管理器
 *
 * 作为 DBCore Admin 模块的统一入口协调类，负责对接面板注册表与导航注册表。
 *
 * 职责说明：
 * - 代理 PanelRegistry，提供面板配置的注册与读取入口
 * - 代理 NavigationRegistry，提供导航分组与导航条目的注册与读取入口
 * - 不承载模块生命周期管理（register/boot）、权限收集等职责
 * - 不直接处理 HTTP 请求，不承载任何业务后台页面逻辑
 *
 * 扩展说明：
 * - 后续阶段与 Filament PanelProvider 深度联动时，将在此处添加面板构建方法
 * - 插件注入导航时，通过 AdminManager::addNavigationItem() 完成接入
 * - 权限过滤逻辑由 Permission 模块负责，本类只做注册与透传
 *
 * 绑定方式：
 * AdminManager 以单例形式绑定至 IoC 容器，由 DBCoreServiceProvider 完成注册。
 */
class AdminManager
{
    /**
     * 面板注册表，负责面板配置的存储
     */
    protected PanelRegistry $panelRegistry;

    /**
     * 导航注册表，负责导航条目与分组的存储
     */
    protected NavigationRegistry $navigationRegistry;

    /**
     * 构造 Admin 管理器实例
     *
     * @param PanelRegistry      $panelRegistry      面板注册表，由 IoC 容器注入
     * @param NavigationRegistry $navigationRegistry 导航注册表，由 IoC 容器注入
     */
    public function __construct(
        PanelRegistry      $panelRegistry,
        NavigationRegistry $navigationRegistry,
    ) {
        $this->panelRegistry      = $panelRegistry;
        $this->navigationRegistry = $navigationRegistry;
    }

    /**
     * 注册一个面板配置
     *
     * 代理至 PanelRegistry::register()，为插件或宿主提供统一注册入口。
     *
     * @param  string               $panelId 面板唯一标识符，例如 "admin"
     * @param  array<string, mixed> $config  面板配置项（可选，当前阶段预留扩展）
     */
    public function registerPanel(string $panelId, array $config = []): void
    {
        $this->panelRegistry->register($panelId, $config);
    }

    /**
     * 获取指定面板的配置项
     *
     * @param  string $panelId 面板标识符
     * @return array<string, mixed>|null 未注册时返回 null
     */
    public function getPanel(string $panelId): ?array
    {
        return $this->panelRegistry->get($panelId);
    }

    /**
     * 返回所有已注册的面板配置集合
     *
     * @return array<string, array<string, mixed>>
     */
    public function panels(): array
    {
        return $this->panelRegistry->all();
    }

    /**
     * 注册一个导航条目
     *
     * 代理至 NavigationRegistry::addItem()，为插件 boot 阶段提供统一注入入口。
     *
     * @param NavigationItem $item 待注册的导航条目实例
     */
    public function addNavigationItem(NavigationItem $item): void
    {
        $this->navigationRegistry->addItem($item);
    }

    /**
     * 注册一个导航分组
     *
     * 代理至 NavigationRegistry::addGroup()，为插件 boot 阶段提供统一注入入口。
     *
     * @param NavigationGroup $group 待注册的导航分组实例
     */
    public function addNavigationGroup(NavigationGroup $group): void
    {
        $this->navigationRegistry->addGroup($group);
    }

    /**
     * 返回所有已注册的导航条目
     *
     * 返回按 sort 字段升序排列的条目列表，供 Filament Panel 挂载时消费。
     *
     * @return list<NavigationItem>
     */
    public function navigationItems(): array
    {
        $items = array_values($this->navigationRegistry->allItems());

        // 按 sort 升序排列，确保菜单项顺序稳定
        usort($items, fn (NavigationItem $a, NavigationItem $b) => $a->sort <=> $b->sort);

        return $items;
    }

    /**
     * 返回所有已注册的导航分组
     *
     * 返回按 sort 字段升序排列的分组列表，供 Filament Panel 挂载时消费。
     *
     * @return list<NavigationGroup>
     */
    public function navigationGroups(): array
    {
        $groups = array_values($this->navigationRegistry->allGroups());

        // 按 sort 升序排列，确保分组顺序稳定
        usort($groups, fn (NavigationGroup $a, NavigationGroup $b) => $a->sort <=> $b->sort);

        return $groups;
    }

    /**
     * 返回面板注册表实例（逃生舱口）
     *
     * 供需要直接操作注册表的扩展场景使用，优先通过 AdminManager 间接操作。
     *
     * @return PanelRegistry
     */
    public function getPanelRegistry(): PanelRegistry
    {
        return $this->panelRegistry;
    }

    /**
     * 返回导航注册表实例（逃生舱口）
     *
     * 供需要直接操作注册表的扩展场景使用，优先通过 AdminManager 间接操作。
     *
     * @return NavigationRegistry
     */
    public function getNavigationRegistry(): NavigationRegistry
    {
        return $this->navigationRegistry;
    }
}
