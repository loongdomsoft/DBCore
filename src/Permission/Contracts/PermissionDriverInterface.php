<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * 权限驱动契约接口
 *
 * 定义 DBCore Permission 模块各权限驱动必须实现的标准能力。
 * 调用方（PermissionManager）只依赖本接口，不感知底层驱动（Spatie、Gate 等）。
 *
 * 当前阶段支持三类检查：
 * - can()           通过 Laravel Gate 检查能力（兼容 Policy 体系）
 * - hasRole()       检查角色归属（数组含义：拥有其中 **所有** 角色）
 * - hasPermission() 检查权限点（数组含义：拥有其中 **所有** 权限点）
 *
 * 安全说明：
 * - 接口仅描述"可以做什么"，授权决策结果不应被调用方缓存后跨请求复用
 * - $user 应为已通过认证的 Authenticatable 实例，不接受游客对象
 *
 * 扩展说明：
 * - 内置 SpatiePermissionDriver 适配 spatie/laravel-permission
 * - 宿主应用可注册自定义驱动实现并重新绑定 PermissionDriverInterface
 */
interface PermissionDriverInterface
{
    /**
     * 判断用户是否拥有指定操作能力
     *
     * 委托给 Laravel Gate，兼容通过 Policy 或 Gate::define() 注册的授权规则，
     * 以及 Spatie 通过权限点注册到 Gate 的隐式规则。
     *
     * @param  Authenticatable   $user      已认证用户实例
     * @param  string            $ability   操作能力标识，格式建议：module.resource.action
     * @param  mixed             $arguments Gate 检查的附加参数（如 Model 实例）
     * @return bool
     */
    public function can(Authenticatable $user, string $ability, mixed $arguments = []): bool;

    /**
     * 判断用户是否拥有指定角色
     *
     * 传入数组时，要求用户**同时拥有所有**列出的角色。
     *
     * @param  Authenticatable   $user  已认证用户实例
     * @param  string|string[]   $roles 角色标识或角色标识数组
     * @return bool
     */
    public function hasRole(Authenticatable $user, string|array $roles): bool;

    /**
     * 判断用户是否拥有指定权限点
     *
     * 传入数组时，要求用户**同时拥有所有**列出的权限点。
     * 权限可通过角色间接获得，也可直接分配给用户，驱动负责聚合两种来源。
     *
     * @param  Authenticatable   $user        已认证用户实例
     * @param  string|string[]   $permissions 权限标识或权限标识数组
     * @return bool
     */
    public function hasPermission(Authenticatable $user, string|array $permissions): bool;
}
