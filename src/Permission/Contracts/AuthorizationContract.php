<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Permission\Contracts;

/**
 * 授权管理契约
 *
 * 提供 RBAC 授权检查与扩展能力。
 */
interface AuthorizationContract
{
    /**
     * 检查指定用户是否拥有某权限
     */
    public function can(mixed $user, string $permission): bool;

    /**
     * 检查指定用户是否拥有某角色
     */
    public function hasRole(mixed $user, string $role): bool;

    /**
     * 为用户授予权限
     */
    public function grantPermission(mixed $user, string $permission): void;

    /**
     * 撤销用户权限
     */
    public function revokePermission(mixed $user, string $permission): void;

    /**
     * 为用户分配角色
     */
    public function assignRole(mixed $user, string $role): void;

    /**
     * 移除用户角色
     */
    public function removeRole(mixed $user, string $role): void;
}
