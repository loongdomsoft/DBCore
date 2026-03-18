<?php

declare(strict_types=1);

namespace DBCore\Admin\Contracts;

use DBCore\Admin\Data\AdminNavigationItem;

/**
 * 后台导航提供者契约
 *
 * 定义可向后台注入导航条目的模块所需实现的契约。
 * Setting / Plugin / Audit / Notification 等模块可实现此接口完成后台挂载。
 */
interface AdminNavigationProviderInterface
{
    /**
     * 返回该模块提供的导航条目列表
     *
     * @return array<AdminNavigationItem>
     */
    public function getNavigationItems(): array;
}
