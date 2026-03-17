<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Permission;

use Loongdomsoft\DBCore\Permission\Contracts\AuthorizationContract;

/**
 * 权限管理器
 *
 * 提供 RBAC 权限检查的默认实现，支持通过 IoC 容器替换为自定义实现。
 */
class PermissionManager implements AuthorizationContract
{
    /**
     * 检查指定用户是否拥有某权限
     */
    public function can(mixed $user, string $permission): bool
    {
        if (! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        return (bool) $user->hasPermissionTo($permission);
    }

    /**
     * 检查指定用户是否拥有某角色
     */
    public function hasRole(mixed $user, string $role): bool
    {
        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        return (bool) $user->hasRole($role);
    }

    /**
     * 为用户授予权限
     */
    public function grantPermission(mixed $user, string $permission): void
    {
        if (method_exists($user, 'givePermissionTo')) {
            $user->givePermissionTo($permission);
        }
    }

    /**
     * 撤销用户权限
     */
    public function revokePermission(mixed $user, string $permission): void
    {
        if (method_exists($user, 'revokePermissionTo')) {
            $user->revokePermissionTo($permission);
        }
    }

    /**
     * 为用户分配角色
     */
    public function assignRole(mixed $user, string $role): void
    {
        if (method_exists($user, 'assignRole')) {
            $user->assignRole($role);
        }
    }

    /**
     * 移除用户角色
     */
    public function removeRole(mixed $user, string $role): void
    {
        if (method_exists($user, 'removeRole')) {
            $user->removeRole($role);
        }
    }
}
