<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Admin;

use DBCore\Admin\AdminManager;
use DBCore\Admin\DTOs\NavigationGroup;
use DBCore\Admin\DTOs\NavigationItem;
use DBCore\Tests\TestCase;
use InvalidArgumentException;

/**
 * AdminManager 行为测试
 *
 * 验证 Admin 模块 MVP 的最小可运行能力：
 * - registerPanel()     面板注册
 * - getPanel()          面板读取
 * - panels()            全量面板读取
 * - 重复注册面板时抛出异常
 * - addNavigationItem() 导航条目注册
 * - addNavigationGroup() 导航分组注册
 * - navigationItems()   返回按 sort 升序排列的条目列表
 * - navigationGroups()  分组全量读取
 */
class AdminManagerTest extends TestCase
{
    /**
     * AdminManager 被测实例
     */
    private AdminManager $manager;

    /**
     * 每个测试方法执行前从容器解析 AdminManager
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->app->make(AdminManager::class);
    }

    // -----------------------------------------------------------------------
    // 面板注册
    // -----------------------------------------------------------------------

    /**
     * registerPanel() 写入后 getPanel() 应返回对应配置
     */
    public function test_register_and_get_panel(): void
    {
        $this->manager->registerPanel('admin', ['path' => 'admin']);

        $panel = $this->manager->getPanel('admin');

        $this->assertIsArray($panel);
        $this->assertSame('admin', $panel['path']);
    }

    /**
     * 未注册的面板 getPanel() 应返回 null
     */
    public function test_get_panel_returns_null_when_not_registered(): void
    {
        $this->assertNull($this->manager->getPanel('nonexistent'));
    }

    /**
     * panels() 应返回所有已注册面板的映射
     */
    public function test_panels_returns_all_registered_panels(): void
    {
        $this->manager->registerPanel('admin');
        $this->manager->registerPanel('shop');

        $panels = $this->manager->panels();

        $this->assertArrayHasKey('admin', $panels);
        $this->assertArrayHasKey('shop', $panels);
    }

    /**
     * 重复注册同一 panelId 时应抛出 InvalidArgumentException
     */
    public function test_register_duplicate_panel_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->manager->registerPanel('admin');
        $this->manager->registerPanel('admin');
    }

    // -----------------------------------------------------------------------
    // 导航条目
    // -----------------------------------------------------------------------

    /**
     * addNavigationItem() 写入后 navigationItems() 应包含该条目
     */
    public function test_add_navigation_item_and_retrieve(): void
    {
        $item = new NavigationItem(
            identifier: 'setting',
            label:      '系统设置',
            sort:       10,
        );

        $this->manager->addNavigationItem($item);

        $items = $this->manager->navigationItems();

        $this->assertCount(1, $items);
        $this->assertSame('setting', $items[0]->identifier);
    }

    /**
     * navigationItems() 应按 sort 升序排列条目
     */
    public function test_navigation_items_are_sorted_by_sort_asc(): void
    {
        $this->manager->addNavigationItem(new NavigationItem(identifier: 'c_item', label: 'C', sort: 30));
        $this->manager->addNavigationItem(new NavigationItem(identifier: 'a_item', label: 'A', sort: 10));
        $this->manager->addNavigationItem(new NavigationItem(identifier: 'b_item', label: 'B', sort: 20));

        $items = $this->manager->navigationItems();

        $this->assertSame('a_item', $items[0]->identifier);
        $this->assertSame('b_item', $items[1]->identifier);
        $this->assertSame('c_item', $items[2]->identifier);
    }

    /**
     * 重复添加相同 identifier 的条目时，后者应覆盖前者（NavigationRegistry 允许更新）
     */
    public function test_add_navigation_item_overwrites_duplicate_identifier(): void
    {
        $this->manager->addNavigationItem(new NavigationItem(identifier: 'setting', label: '旧标签', sort: 10));
        $this->manager->addNavigationItem(new NavigationItem(identifier: 'setting', label: '新标签', sort: 10));

        $items = $this->manager->navigationItems();

        $this->assertCount(1, $items);
        $this->assertSame('新标签', $items[0]->label);
    }

    // -----------------------------------------------------------------------
    // 导航分组
    // -----------------------------------------------------------------------

    /**
     * addNavigationGroup() 写入后 navigationGroups() 应包含该分组
     */
    public function test_add_navigation_group_and_retrieve(): void
    {
        $group = new NavigationGroup(
            identifier: 'system',
            label:      '系统管理',
            sort:       100,
        );

        $this->manager->addNavigationGroup($group);

        $groups = $this->manager->navigationGroups();

        // navigationGroups() 返回排序后的数值索引列表
        $this->assertCount(1, $groups);
        $this->assertSame('system', $groups[0]->identifier);
        $this->assertSame('系统管理', $groups[0]->label);
    }

    /**
     * 未注册任何条目时 navigationItems() 应返回空数组
     */
    public function test_navigation_items_returns_empty_array_when_none_registered(): void
    {
        $this->assertSame([], $this->manager->navigationItems());
    }
}
