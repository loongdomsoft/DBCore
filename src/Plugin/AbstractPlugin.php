<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Plugin;

use Loongdomsoft\DBCore\Plugin\Contracts\PluginContract;

/**
 * 抽象插件基类
 *
 * 提供插件生命周期方法的默认空实现，开发者继承后按需重写。
 */
abstract class AbstractPlugin implements PluginContract
{
    /**
     * 插件安装时执行（默认空实现）
     */
    public function onInstall(): void
    {
        //
    }

    /**
     * 插件卸载时执行（默认空实现）
     */
    public function onUninstall(): void
    {
        //
    }

    /**
     * 插件启用时执行（默认空实现）
     */
    public function onEnable(): void
    {
        //
    }

    /**
     * 插件禁用时执行（默认空实现）
     */
    public function onDisable(): void
    {
        //
    }

    /**
     * 插件注册时执行（默认空实现）
     */
    public function register(): void
    {
        //
    }

    /**
     * 插件启动时执行（默认空实现）
     */
    public function boot(): void
    {
        //
    }
}
