<?php

declare(strict_types=1);

namespace DBCore\Permission;

/**
 * Permission 模块服务类（占位骨架）
 *
 * 负责权限管理基础设施的统一入口，
 * 包括权限点注册、角色绑定、策略挂载、权限缓存刷新等能力。
 * 底层默认适配 spatie/laravel-permission，支持通过驱动替换。
 *
 * @deprecated 此类为占位骨架，功能已由 PermissionManager 承担。
 *             在 PermissionManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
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
