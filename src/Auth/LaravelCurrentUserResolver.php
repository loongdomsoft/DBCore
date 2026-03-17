<?php

declare(strict_types=1);

namespace DBCore\Auth;

use Illuminate\Auth\AuthManager as LaravelAuth;
use Illuminate\Contracts\Auth\Authenticatable;
use DBCore\Auth\Contracts\CurrentUserResolverInterface;

/**
 * 基于 Laravel Auth 的当前用户解析器
 *
 * 实现 CurrentUserResolverInterface，将解析逻辑委托给
 * Laravel 原生 AuthManager（即宿主 config/auth.php 配置的 guard 体系）。
 *
 * 支持所有 Laravel 内置 guard 类型：
 * - SessionGuard（Web 表单认证）
 * - TokenGuard（简单 API Token）
 * - RequestGuard（Sanctum、Passport、JWT 等扩展包注册的自定义 guard）
 *
 * 设计说明：
 * - 纯粹的适配层，不缓存、不修改认证状态
 * - 所有方法调用均在单次请求内委托给底层 guard 实例，
 *   guard 本身已由 Laravel 在请求生命周期内统一管理缓存
 */
class LaravelCurrentUserResolver implements CurrentUserResolverInterface
{
    /**
     * Laravel 原生认证管理器实例
     */
    protected LaravelAuth $auth;

    /**
     * 构造解析器实例
     *
     * @param LaravelAuth $auth Laravel AuthManager，由 IoC 容器自动注入
     */
    public function __construct(LaravelAuth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * 解析当前已认证的用户实例
     *
     * 委托给指定 guard 的 user() 方法，未认证时返回 null。
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return Authenticatable|null
     */
    public function resolve(?string $guard = null): ?Authenticatable
    {
        // guard(null) 会自动使用 config('auth.defaults.guard') 中配置的默认 guard
        return $this->auth->guard($guard)->user();
    }

    /**
     * 返回当前已认证用户的主键值
     *
     * 委托给指定 guard 的 id() 方法，未认证时返回 null。
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return int|string|null
     */
    public function id(?string $guard = null): int|string|null
    {
        return $this->auth->guard($guard)->id();
    }

    /**
     * 判断当前请求是否已通过认证
     *
     * 委托给指定 guard 的 check() 方法。
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function check(?string $guard = null): bool
    {
        return $this->auth->guard($guard)->check();
    }
}
