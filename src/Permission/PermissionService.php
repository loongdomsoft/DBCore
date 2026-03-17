<?php

namespace DBCore\Permission;

/**
 * Permission 模块服务类
 *
 * 负责权限管理基础设施的统一入口，
 * 包括权限点注册、角色绑定、策略挂载、权限缓存刷新等能力。
 * 底层默认适配 spatie/laravel-permission，支持通过驱动替换。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
 */
class PermissionService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'permission';
    }
}
