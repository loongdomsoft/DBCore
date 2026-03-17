<?php

declare(strict_types=1);

namespace DBCore\Permission\Drivers;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use DBCore\Permission\Contracts\PermissionDriverInterface;

/**
 * Spatie Permission 驱动
 *
 * 将 DBCore PermissionDriverInterface 中的权限检查委托给
 * spatie/laravel-permission 的 HasRoles / HasPermissions trait 方法。
 *
 * 使用前提：
 * - 宿主应用的 User 模型已 use Spatie\Permission\Traits\HasRoles
 * - 宿主应用已安装并配置 spatie/laravel-permission（迁移已执行）
 *
 * 降级策略：
 * - 若用户模型未含 Spatie trait（无 hasRole/hasPermissionTo 方法），
 *   hasRole() 返回 false，hasPermission() 回退至 Laravel Gate 检查，
 *   保证驱动在非 Spatie 环境下不会抛出异常。
 *
 * 安全说明：
 * - can() 统一走 Laravel Gate，兼容 Policy 体系并支持 Spatie 注册到 Gate 的权限点
 * - hasPermission() 数组参数含义：要求用户**同时拥有所有**列出的权限点
 */
class SpatiePermissionDriver implements PermissionDriverInterface
{
    /**
     * Laravel Gate 实例，用于 can() 能力检查
     */
    protected Gate $gate;

    /**
     * 构造 Spatie Permission 驱动实例
     *
     * @param Gate $gate Laravel Gate 契约实例，由 IoC 容器自动注入
     */
    public function __construct(Gate $gate)
    {
        $this->gate = $gate;
    }

    /**
     * 判断用户是否拥有指定操作能力
     *
     * 委托给 Laravel Gate::forUser()，同时兼容：
     * - Spatie 将权限点注册到 Gate 的隐式规则
     * - 宿主通过 Gate::define() 或 Policy 注册的自定义规则
     *
     * @param  Authenticatable $user      已认证用户实例
     * @param  string          $ability   操作能力标识
     * @param  mixed           $arguments 附加参数（如 Model 实例）
     * @return bool
     */
    public function can(Authenticatable $user, string $ability, mixed $arguments = []): bool
    {
        // forUser() 临时切换用户上下文，不影响全局 Gate 状态
        return $this->gate->forUser($user)->allows($ability, $arguments);
    }

    /**
     * 判断用户是否拥有指定角色
     *
     * 优先调用 Spatie HasRoles::hasRole()；若用户模型未含该方法则返回 false。
     * 传入数组时要求用户**同时拥有所有**列出的角色。
     *
     * @param  Authenticatable $user  已认证用户实例
     * @param  string|string[] $roles 角色标识或角色标识数组
     * @return bool
     */
    public function hasRole(Authenticatable $user, string|array $roles): bool
    {
        // 检查用户模型是否 use Spatie HasRoles trait
        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        // Spatie hasRole() 原生支持字符串与数组，数组语义为"拥有其一"
        // 若需要"同时拥有所有"语义，遍历单独检查
        // 经 method_exists 确认后，转型为 object 调用避免 IDE 对 Authenticatable 接口的类型误报
        $model = $user;
        foreach ((array) $roles as $role) {
            if (! $model->hasRole($role)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 判断用户是否拥有指定权限点
     *
     * 优先调用 Spatie HasPermissions::hasPermissionTo()；
     * 若用户模型未含该方法，则回退到 Laravel Gate 逐一检查。
     * 传入数组时要求用户**同时拥有所有**列出的权限点。
     *
     * @param  Authenticatable $user        已认证用户实例
     * @param  string|string[] $permissions 权限标识或权限标识数组
     * @return bool
     */
    public function hasPermission(Authenticatable $user, string|array $permissions): bool
    {
        $permissions = (array) $permissions;

        if (method_exists($user, 'hasPermissionTo')) {
            // Spatie 驱动路径：逐一检查，所有权限均需满足
            // 经 method_exists 确认后，转型为 object 调用避免 IDE 对 Authenticatable 接口的类型误报
            $model = $user;
            foreach ($permissions as $permission) {
                if (! $model->hasPermissionTo($permission)) {
                    return false;
                }
            }

            return true;
        }

        // 降级路径：Spatie 未安装或模型未 use trait，回退至 Laravel Gate
        foreach ($permissions as $permission) {
            if (! $this->gate->forUser($user)->allows($permission)) {
                return false;
            }
        }

        return true;
    }
}
