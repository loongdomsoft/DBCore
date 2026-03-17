<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

/**
 * 权限检查器契约接口
 *
 * 定义 DBCore Permission 模块中权限检查的标准契约。
 * 实现类封装具体的 RBAC 判断逻辑（如数据库查询、缓存读取等），
 * 通过统一接口暴露给 PermissionManager 调用。
 *
 * 设计说明：
 * - PermissionManager 持有本接口引用，调用方不感知底层实现
 * - 内置 DefaultPermissionChecker 面向 DBCore 自身 RBAC 表结构
 * - 扩展时只需新实现类并绑定到 IoC 容器，无需修改核心代码
 * - 权限标识建议格式：module.resource.action，例如 "core.plugin.enable"
 */
interface PermissionCheckerInterface
{
    /**
     * 判断主体是否拥有指定角色
     *
     * @param  int|string   $userId    授权主体唯一标识
     * @param  string       $roleName  角色标识（slug 或 name）
     * @param  string|null  $guard     guard 名称，null 使用默认
     * @return bool
     */
    public function hasRole(int|string $userId, string $roleName, ?string $guard = null): bool;

    /**
     * 判断主体是否拥有指定权限点
     *
     * 权限可通过角色间接拥有，也可直接分配给主体。
     * 实现类负责聚合两种来源后返回最终结果。
     *
     * @param  int|string   $userId         授权主体唯一标识
     * @param  string       $permissionName 权限标识，格式：module.resource.action
     * @param  string|null  $guard          guard 名称，null 使用默认
     * @return bool
     */
    public function hasPermission(int|string $userId, string $permissionName, ?string $guard = null): bool;

    /**
     * 判断主体是否可执行某操作（语义同 hasPermission）
     *
     * 提供更具可读性的调用方式，语义上等价于 hasPermission()。
     *
     * @param  int|string   $userId    授权主体唯一标识
     * @param  string       $ability   操作标识
     * @param  string|null  $guard     guard 名称，null 使用默认
     * @return bool
     */
    public function can(int|string $userId, string $ability, ?string $guard = null): bool;

    /**
     * 判断主体是否不可执行某操作（can() 的反值）
     *
     * @param  int|string   $userId    授权主体唯一标识
     * @param  string       $ability   操作标识
     * @param  string|null  $guard     guard 名称，null 使用默认
     * @return bool
     */
    public function cannot(int|string $userId, string $ability, ?string $guard = null): bool;
}
