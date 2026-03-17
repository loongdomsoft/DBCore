<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin\Contracts;

/**
 * 插件契约
 *
 * 所有插件必须实现此契约，以参与完整的插件生命周期管理。
 */
interface PluginContract
{
    /**
     * 获取插件唯一标识（建议使用 vendor/name 格式）
     */
    public function getId(): string;

    /**
     * 获取插件名称
     */
    public function getName(): string;

    /**
     * 获取插件版本号
     */
    public function getVersion(): string;

    /**
     * 获取插件描述
     */
    public function getDescription(): string;

    /**
     * 插件安装时执行
     */
    public function onInstall(): void;

    /**
     * 插件卸载时执行
     */
    public function onUninstall(): void;

    /**
     * 插件启用时执行
     */
    public function onEnable(): void;

    /**
     * 插件禁用时执行
     */
    public function onDisable(): void;

    /**
     * 插件注册时执行（每次启动均会调用）
     */
    public function register(): void;

    /**
     * 插件启动时执行（每次启动均会调用，在 register 之后）
     */
    public function boot(): void;
}
