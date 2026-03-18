<?php

declare(strict_types=1);

namespace DBCore\Admin\Contracts;

use DBCore\Admin\Data\AdminPageDefinition;

/**
 * 后台页面提供者契约
 *
 * 定义可向后台注入页面定义的模块所需实现的契约。
 * Setting / Plugin / Audit / Notification 等模块可实现此接口完成后台挂载。
 */
interface AdminPageProviderInterface
{
    /**
     * 返回该模块提供的页面定义列表
     *
     * @return array<AdminPageDefinition>
     */
    public function getPages(): array;
}
