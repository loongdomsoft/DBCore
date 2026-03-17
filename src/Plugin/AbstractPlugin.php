<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Contracts\PluginInterface;

/**
 * 插件抽象基类
 *
 * 为 PluginInterface 中 install / uninstall / upgrade / register / boot
 * 提供默认空实现，插件开发者继承本类后只需 override 自身关心的生命周期方法，
 * 无需为不使用的阶段编写空方法。
 *
 * 强制约定：
 * - getName() 和 getVersion() 为插件固有元信息，必须由子类声明，故保持 abstract。
 * - 其余五个生命周期方法均提供可 override 的默认空实现。
 *
 * 推荐用法：
 *   class MyPlugin extends AbstractPlugin
 *   {
 *       public function getName(): string    { return 'vendor/my-plugin'; }
 *       public function getVersion(): string { return '1.0.0'; }
 *       public function install(): void      { // 执行迁移 }
 *   }
 */
abstract class AbstractPlugin implements PluginInterface
{
    /**
     * 返回插件唯一标识名称（子类必须实现）
     *
     * 建议采用 vendor/plugin-name 格式，全局唯一。
     */
    abstract public function getName(): string;

    /**
     * 返回插件当前版本号（子类必须实现）
     *
     * 遵循语义化版本规范（SemVer），例如 "1.0.0"。
     */
    abstract public function getVersion(): string;

    /**
     * 注册插件服务绑定（默认空实现）
     *
     * 若插件需要向 IoC 容器注册绑定，可在子类中 override 本方法。
     */
    public function register(): void
    {
        // 默认无需注册任何服务绑定
    }

    /**
     * 引导插件资源（默认空实现）
     *
     * 若插件需要注册路由、菜单、权限点等扩展点，可在子类中 override 本方法。
     */
    public function boot(): void
    {
        // 默认无需引导任何资源
    }

    /**
     * 首次安装插件（默认空实现）
     *
     * 若插件需要执行数据库迁移、写入默认配置等操作，可在子类中 override 本方法。
     */
    public function install(): void
    {
        // 默认无需执行任何安装逻辑
    }

    /**
     * 卸载插件（默认空实现）
     *
     * 若插件需要清理安装时写入的数据，可在子类中 override 本方法。
     */
    public function uninstall(): void
    {
        // 默认无需执行任何卸载逻辑
    }

    /**
     * 升级插件（默认空实现）
     *
     * 若插件需要执行跨版本的增量迁移，可在子类中 override 本方法。
     *
     * @param string $fromVersion 升级前已安装的旧版本号
     */
    public function upgrade(string $fromVersion): void
    {
        // 默认无需执行任何升级逻辑
    }
}
