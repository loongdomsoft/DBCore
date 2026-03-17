<?php

declare(strict_types=1);

namespace DBCore\Auth;

use Illuminate\Auth\AuthManager as LaravelAuth;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use DBCore\Auth\Contracts\CurrentUserResolverInterface;

/**
 * 认证模块管理器
 *
 * 作为 DBCore Auth 模块对外的统一入口，本质是对 Laravel Auth 体系的轻量适配层。
 *
 * 职责范围（严格限定）：
 * - 提供认证上下文的统一只读访问入口
 * - 代理 user()、id()、check()、guest() 至 CurrentUserResolverInterface
 * - guard() 透传至 Laravel AuthManager，允许调用方切换 guard 上下文
 *
 * 明确不包含的能力（由宿主应用或业务模块自行实现）：
 * - 登录（attempt / login）
 * - 登出（logout）
 * - 注册、找回密码、用户资料等业务功能
 *
 * AuthManager 由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new AuthManager()。
 */
class AuthManager
{
    /**
     * Laravel 原生认证管理器实例
     */
    protected LaravelAuth $auth;

    /**
     * 当前用户解析器，负责从 Laravel guard 中读取认证状态
     */
    protected CurrentUserResolverInterface $resolver;

    /**
     * 构造认证模块管理器实例
     *
     * @param LaravelAuth                  $auth     Laravel AuthManager，由 IoC 容器自动注入
     * @param CurrentUserResolverInterface $resolver 当前用户解析器，由 IoC 容器自动注入
     */
    public function __construct(LaravelAuth $auth, CurrentUserResolverInterface $resolver)
    {
        $this->auth     = $auth;
        $this->resolver = $resolver;
    }

    /**
     * 返回当前已认证的用户实例
     *
     * 未认证时返回 null，不抛出异常，由调用方决定如何处理游客状态。
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return Authenticatable|null
     */
    public function user(?string $guard = null): ?Authenticatable
    {
        return $this->resolver->resolve($guard);
    }

    /**
     * 返回当前已认证用户的主键值
     *
     * 未认证时返回 null。
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return int|string|null
     */
    public function id(?string $guard = null): int|string|null
    {
        return $this->resolver->id($guard);
    }

    /**
     * 判断当前请求是否已通过认证
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function check(?string $guard = null): bool
    {
        return $this->resolver->check($guard);
    }

    /**
     * 判断当前请求是否为游客（未认证）
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function guest(?string $guard = null): bool
    {
        return ! $this->check($guard);
    }

    /**
     * 返回指定 guard 的底层 Laravel Guard 实例
     *
     * 适用于需要访问 Laravel Guard 扩展能力的场景，
     * 例如 Sanctum 的 tokenCan()、SessionGuard 的 setUser() 等。
     * 正常认证状态读取应优先使用本类的 user() / check() 等方法。
     *
     * @param  string|null $name guard 名称；null 返回应用默认 guard 实例
     * @return Guard
     */
    public function guard(?string $name = null): Guard
    {
        // 透传至 Laravel AuthManager，由其负责 guard 实例的解析与缓存
        return $this->auth->guard($name);
    }
}
