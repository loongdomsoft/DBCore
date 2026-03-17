<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Permission\Contracts;

/**
 * 角色契约
 *
 * 定义 RBAC 中角色的基础能力。
 */
interface RoleContract
{
    /**
     * 获取角色名称（唯一标识）
     */
    public function getName(): string;

    /**
     * 获取角色显示标签
     */
    public function getLabel(): string;

    /**
     * 获取该角色拥有的权限列表
     *
     * @return array<PermissionContract>
     */
    public function getPermissions(): array;

    /**
     * 判断该角色是否拥有指定权限
     */
    public function hasPermission(string $permission): bool;
}
