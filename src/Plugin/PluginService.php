<?php

declare(strict_types=1);

namespace DBCore\Plugin;

/**
 * Plugin 模块服务类（占位骨架）
 *
 * 负责插件系统的统一入口，管理插件完整生命周期：
 * register → boot → install → enable → disable → upgrade → uninstall。
 *
 * 提供插件的发现、注册、状态持久化及扩展点注入（菜单、路由、权限等）能力。
 *
 * @deprecated 此类为占位骨架，功能已由 PluginManager 承担。
 *             在 PluginManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class PluginService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'plugin';
    }
}
