<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Admin\Contracts;

/**
 * 后台面板契约
 *
 * 定义 DBCore 后台面板基础集成能力接口。
 */
interface AdminPanelContract
{
    /**
     * 获取面板 ID
     */
    public function getPanelId(): string;

    /**
     * 获取面板访问路径
     */
    public function getPanelPath(): string;

    /**
     * 注册面板页面
     *
     * @param array<class-string> $pages
     */
    public function registerPages(array $pages): void;

    /**
     * 注册面板资源
     *
     * @param array<class-string> $resources
     */
    public function registerResources(array $resources): void;

    /**
     * 注册面板插件
     *
     * @param array<class-string> $plugins
     */
    public function registerPlugins(array $plugins): void;
}
