<?php

declare(strict_types=1);

namespace DBCore\Admin\Managers;

use DBCore\Admin\Contracts\AdminManagerInterface;
use DBCore\Admin\Contracts\AdminNavigationProviderInterface;
use DBCore\Admin\Contracts\AdminPageProviderInterface;
use DBCore\Admin\Data\AdminNavigationItem;
use DBCore\Admin\Data\AdminPageDefinition;

/**
 * 后台管理器
 *
 * 聚合导航与页面定义，提供后台基础设施注册中心。
 * 作为 Setting / Plugin / Audit / Notification 的挂载点。
 * 不在当前阶段直接深度绑定业务页面实现。
 */
class AdminManager implements AdminManagerInterface
{
    /**
     * 已注册的导航提供者
     *
     * @var array<int, AdminNavigationProviderInterface>
     */
    protected array $navigationProviders = [];

    /**
     * 已注册的页面提供者
     *
     * @var array<int, AdminPageProviderInterface>
     */
    protected array $pageProviders = [];

    /**
     * {@inheritdoc}
     */
    public function registerNavigationProvider(AdminNavigationProviderInterface $provider): void
    {
        $this->navigationProviders[] = $provider;
    }

    /**
     * {@inheritdoc}
     */
    public function registerPageProvider(AdminPageProviderInterface $provider): void
    {
        $this->pageProviders[] = $provider;
    }

    /**
     * {@inheritdoc}
     */
    public function getNavigationItems(): array
    {
        $items = [];

        foreach ($this->navigationProviders as $provider) {
            foreach ($provider->getNavigationItems() as $item) {
                $items[] = $item;
            }
        }

        usort($items, fn (AdminNavigationItem $a, AdminNavigationItem $b) => $a->getSort() <=> $b->getSort());

        return $items;
    }

    /**
     * {@inheritdoc}
     */
    public function getPages(): array
    {
        $pages = [];

        foreach ($this->pageProviders as $provider) {
            foreach ($provider->getPages() as $page) {
                $pages[] = $page;
            }
        }

        return $pages;
    }
}
