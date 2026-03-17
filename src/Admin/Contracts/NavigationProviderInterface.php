<?php

declare(strict_types=1);

namespace DBCore\Admin\Contracts;

use DBCore\Admin\DTOs\NavigationGroup;
use DBCore\Admin\DTOs\NavigationItem;

/**
 * 后台导航提供能力接口
 *
 * 定义可向 DBCore Admin 后台面板注入导航结构的模块所需实现的契约。
 * 任何需要在后台侧边栏或顶部导航注册菜单项的模块（包括核心模块与插件）
 * 均应实现此接口。
 *
 * 接口职责：
 * - 声明模块提供的导航分组（NavigationGroup）列表
 * - 声明模块提供的导航条目（NavigationItem）列表
 * - 声明导航注册的优先级顺序（数值越小，排在越前）
 *
 * 与 AdminModuleInterface 的关系：
 * - NavigationProviderInterface 是可选扩展接口
 * - AdminModuleInterface 的实现类可按需同时实现本接口
 * - Filament Panel 的导航注入将由 AdminManager 统一协调，
 *   遍历所有实现了本接口的已启用模块，收集导航结构后统一注册
 *
 * 扩展说明：
 * - 导航条目的可见性控制应在 NavigationItem 内声明权限标识，
 *   由 AdminManager 结合当前用户权限过滤后再注入面板
 */
interface NavigationProviderInterface
{
    /**
     * 返回该模块提供的导航分组列表
     *
     * 导航分组用于在 Filament 侧边栏中将相关导航项归类展示。
     * 如果模块不需要定义分组，可返回空数组。
     *
     * @return list<NavigationGroup>
     */
    public function getNavigationGroups(): array;

    /**
     * 返回该模块提供的导航条目列表
     *
     * 每个 NavigationItem 对应侧边栏中的一个菜单项。
     * 条目应声明所属分组标识（groupIdentifier），
     * AdminManager 会将其与 NavigationGroup 进行关联挂载。
     *
     * @return list<NavigationItem>
     */
    public function getNavigationItems(): array;

    /**
     * 返回导航注册优先级
     *
     * 数值越小，该模块的导航项排在越前面。
     * 核心基础设施模块建议使用 100 以内的数值，
     * 插件模块建议使用 200 及以上的数值以避免与核心排序冲突。
     *
     * @return int
     */
    public function getNavigationPriority(): int;
}
