<?php

declare(strict_types=1);

namespace DBCore\Admin\Contracts;

use DBCore\Admin\Data\AdminNavigationItem;
use DBCore\Admin\Data\AdminPageDefinition;

/**
 * 后台管理器契约
 *
 * 定义后台基础设施注册中心入口。
 * 不负责商城、ERP 业务后台，不扩展成通用后台脚手架平台。
 */
interface AdminManagerInterface
{
    /**
     * 注册导航提供者
     *
     * @param AdminNavigationProviderInterface $provider 导航提供者
     */
    public function registerNavigationProvider(AdminNavigationProviderInterface $provider): void;

    /**
     * 注册页面提供者
     *
     * @param AdminPageProviderInterface $provider 页面提供者
     */
    public function registerPageProvider(AdminPageProviderInterface $provider): void;

    /**
     * 获取所有已注册的导航条目
     *
     * 聚合各 Provider 提供的导航，按 sort 升序排列。
     *
     * @return array<AdminNavigationItem>
     */
    public function getNavigationItems(): array;

    /**
     * 获取所有已注册的页面定义
     *
     * 聚合各 Provider 提供的页面定义。
     *
     * @return array<AdminPageDefinition>
     */
    public function getPages(): array;
}
