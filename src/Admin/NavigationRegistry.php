<?php

declare(strict_types=1);

namespace DBCore\Admin;

use DBCore\Admin\DTOs\NavigationGroup;
use DBCore\Admin\DTOs\NavigationItem;

/**
 * 导航注册表
 *
 * 维护 DBCore Admin 后台所有已注册的导航分组（NavigationGroup）和导航条目（NavigationItem）。
 * 作为轻量内存注册中心，提供导航结构的注册、查询与读取能力。
 *
 * 职责说明：
 * - 支持直接注册 NavigationItem 和 NavigationGroup 实例
 * - 提供按标识符的单条查询及全量读取方法
 * - 不承载权限过滤、排序、Filament 注入等高阶职责，保持单一职责
 *
 * 设计说明：
 * - 以单例形式绑定至 IoC 容器，由 NavigationRegistry 持有
 * - 导航项注册顺序得到保留，排序职责由 AdminManager 负责
 * - 与 NavigationProviderInterface 模块式收集是两条独立路径，
 *   本注册表面向"直接注册"场景（如插件 boot 时注入菜单项），
 *   模块式收集由 AdminManager 扩展实现
 */
class NavigationRegistry
{
    /**
     * 已注册的导航条目集合
     *
     * 键为 NavigationItem::identifier，值为条目实例。
     *
     * @var array<string, NavigationItem>
     */
    protected array $items = [];

    /**
     * 已注册的导航分组集合
     *
     * 键为 NavigationGroup::identifier，值为分组实例。
     *
     * @var array<string, NavigationGroup>
     */
    protected array $groups = [];

    /**
     * 注册一个导航条目
     *
     * 若已存在相同 identifier 的条目，后注册的会覆盖先注册的（允许运行时更新）。
     *
     * @param NavigationItem $item 待注册的导航条目实例
     */
    public function addItem(NavigationItem $item): void
    {
        $this->items[$item->identifier] = $item;
    }

    /**
     * 注册一个导航分组
     *
     * 若已存在相同 identifier 的分组，后注册的会覆盖先注册的（允许运行时更新）。
     *
     * @param NavigationGroup $group 待注册的导航分组实例
     */
    public function addGroup(NavigationGroup $group): void
    {
        $this->groups[$group->identifier] = $group;
    }

    /**
     * 按标识符获取已注册的导航条目
     *
     * @param  string $identifier 条目唯一标识符
     * @return NavigationItem|null 未注册时返回 null
     */
    public function getItem(string $identifier): ?NavigationItem
    {
        return $this->items[$identifier] ?? null;
    }

    /**
     * 按标识符获取已注册的导航分组
     *
     * @param  string $identifier 分组唯一标识符
     * @return NavigationGroup|null 未注册时返回 null
     */
    public function getGroup(string $identifier): ?NavigationGroup
    {
        return $this->groups[$identifier] ?? null;
    }

    /**
     * 判断指定标识符的导航条目是否已注册
     *
     * @param  string $identifier 条目唯一标识符
     * @return bool
     */
    public function hasItem(string $identifier): bool
    {
        return isset($this->items[$identifier]);
    }

    /**
     * 判断指定标识符的导航分组是否已注册
     *
     * @param  string $identifier 分组唯一标识符
     * @return bool
     */
    public function hasGroup(string $identifier): bool
    {
        return isset($this->groups[$identifier]);
    }

    /**
     * 返回所有已注册的导航条目集合
     *
     * @return array<string, NavigationItem>
     */
    public function allItems(): array
    {
        return $this->items;
    }

    /**
     * 返回所有已注册的导航分组集合
     *
     * @return array<string, NavigationGroup>
     */
    public function allGroups(): array
    {
        return $this->groups;
    }

    /**
     * 移除指定标识符的导航条目
     *
     * 未注册时静默忽略（不抛出异常）。
     *
     * @param string $identifier 条目唯一标识符
     */
    public function forgetItem(string $identifier): void
    {
        unset($this->items[$identifier]);
    }

    /**
     * 移除指定标识符的导航分组
     *
     * 未注册时静默忽略（不抛出异常）。
     *
     * @param string $identifier 分组唯一标识符
     */
    public function forgetGroup(string $identifier): void
    {
        unset($this->groups[$identifier]);
    }

    /**
     * 清空所有已注册的导航条目与分组
     *
     * 通常用于测试环境重置注册表状态，生产环境慎用。
     */
    public function flush(): void
    {
        $this->items  = [];
        $this->groups = [];
    }
}
