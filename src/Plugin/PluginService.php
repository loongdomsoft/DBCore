<?php

namespace DBCore\Plugin;

/**
 * Plugin 模块服务类
 *
 * 负责插件系统的统一入口，管理插件完整生命周期：
 * register → boot → install → enable → disable → upgrade → uninstall。
 *
 * 提供插件的发现、注册、状态持久化及扩展点注入（菜单、路由、权限等）能力。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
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
