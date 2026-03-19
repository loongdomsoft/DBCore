<?php

declare(strict_types=1);

namespace DBCore\Permission;

use DBCore\Auth\Contracts\AuthManagerInterface;
use DBCore\Permission\Contracts\PermissionDriverInterface;
use DBCore\Permission\Contracts\PermissionResolverInterface;
use DBCore\Permission\Data\PermissionCheckResult;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * 基于 Laravel Auth 的权限解析器
 *
 * 实现 PermissionResolverInterface，将权限判断委托给 PermissionDriver。
 * 从 context 或 AuthManager 获取当前用户，再调用 driver->can()。
 *
 * 设计说明：
 * - context['user'] 存在时优先使用，否则从 auth->user() 获取
 * - 未认证时返回 denied
 */
class LaravelPermissionResolver implements PermissionResolverInterface
{
    /**
     * 认证管理器，用于获取当前用户
     */
    private AuthManagerInterface $auth;

    /**
     * 权限驱动，执行实际检查
     */
    private PermissionDriverInterface $driver;

    /**
     * 构造权限解析器实例
     *
     * @param AuthManagerInterface       $auth   认证管理器
     * @param PermissionDriverInterface  $driver 权限驱动
     */
    public function __construct(AuthManagerInterface $auth, PermissionDriverInterface $driver)
    {
        $this->auth   = $auth;
        $this->driver = $driver;
    }

    /**
     * 解析指定权限码的判断结果
     */
    public function resolve(string $permission, array $context = []): PermissionCheckResult
    {
        $user = $context['user'] ?? $this->auth->user();

        if (! $user instanceof Authenticatable) {
            return PermissionCheckResult::denied($permission, '未认证');
        }

        $allowed = $this->driver->can($user, $permission, $context['arguments'] ?? []);

        return $allowed
            ? PermissionCheckResult::allowed($permission)
            : PermissionCheckResult::denied($permission, '权限不足');
    }
}
