<?php

declare(strict_types=1);

namespace DBCore\Auth;

use DBCore\Auth\AuthContext;
use DBCore\Auth\Contracts\AuthenticatableInterface;
use DBCore\Auth\Contracts\AuthProviderInterface;
use DBCore\Auth\DTOs\LoginCredentials;
use DBCore\Auth\Exceptions\AuthenticationException;
use DBCore\Auth\Exceptions\UnauthenticatedException;

/**
 * 认证模块管理器
 *
 * 作为 Auth 模块对外的统一入口，协调一个或多个 AuthProviderInterface 实现，
 * 提供以下能力：
 *
 * - 多 guard 认证提供者注册与路由：按 guard 名称分发给对应的 AuthProvider
 * - 登录（attempt）：使用 LoginCredentials 凭证尝试认证
 * - 当前用户获取（user）：返回当前已认证主体
 * - 认证状态检查（check / guest）：判断是否已登录
 * - 登出（logout）：清除当前认证状态
 * - 上下文访问（context）：返回当前完整的 AuthContext 值对象
 *
 * AuthManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new AuthManager()。
 *
 * 扩展方向：
 * - 注册多个 AuthProvider（"web"、"api"、"admin"），通过 guard() 切换上下文
 * - 插件在 boot() 阶段通过 addProvider() 注册专属认证提供者
 * - 未来可引入 Token 管理、Session 管理等能力而不修改本类接口
 */
class AuthManager
{
    /**
     * 已注册的认证提供者集合
     *
     * 键为 guard 名称（如 "web"、"api"），值为对应的 AuthProviderInterface 实现实例。
     *
     * @var array<string, AuthProviderInterface>
     */
    protected array $providers = [];

    /**
     * 默认 guard 名称
     *
     * 调用 attempt()、user() 等方法时未显式指定 guard 时使用。
     */
    protected string $defaultGuard;

    /**
     * 当前已认证的主体缓存
     *
     * 键为 guard 名称，值为对应的认证主体实例。
     * 单次请求生命周期内缓存，避免重复查询。
     *
     * @var array<string, AuthenticatableInterface>
     */
    protected array $resolvedUsers = [];

    /**
     * 当前认证上下文缓存
     *
     * 键为 guard 名称，值为对应的 AuthContext 实例。
     *
     * @var array<string, AuthContext>
     */
    protected array $contexts = [];

    /**
     * 构造认证模块管理器实例
     *
     * @param string $defaultGuard 默认 guard 名称，默认 "web"
     */
    public function __construct(string $defaultGuard = 'web')
    {
        $this->defaultGuard = $defaultGuard;
    }

    /**
     * 注册一个认证提供者
     *
     * 允许在 ServiceProvider 或插件 boot() 阶段动态注入自定义提供者。
     * guard 名称由 AuthProviderInterface::guardName() 返回，同名会覆盖旧实例。
     *
     * @param  AuthProviderInterface $provider 认证提供者实现实例
     * @return void
     */
    public function addProvider(AuthProviderInterface $provider): void
    {
        $this->providers[$provider->guardName()] = $provider;
    }

    /**
     * 获取指定 guard 的认证提供者实例
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return AuthProviderInterface|null 未注册时返回 null
     */
    public function provider(?string $guard = null): ?AuthProviderInterface
    {
        return $this->providers[$guard ?? $this->defaultGuard] ?? null;
    }

    /**
     * 返回所有已注册的 guard 名称列表
     *
     * @return list<string>
     */
    public function guards(): array
    {
        return array_keys($this->providers);
    }

    /**
     * 尝试使用登录凭证进行认证
     *
     * 按凭证中的 guard（或默认 guard）路由到对应提供者，
     * 成功则缓存认证主体与上下文，失败则抛出 AuthenticationException。
     *
     * @param  LoginCredentials $credentials 登录凭证 DTO（password 不得记录日志）
     * @return AuthenticatableInterface       认证成功后返回的主体实例
     *
     * @throws AuthenticationException 凭证校验失败或 guard 未注册时抛出
     */
    public function attempt(LoginCredentials $credentials): AuthenticatableInterface
    {
        $guardName = $credentials->guard ?? $this->defaultGuard;
        $provider  = $this->providers[$guardName] ?? null;

        if ($provider === null) {
            // guard 未注册，无法认证
            throw new AuthenticationException('guard_not_registered', $guardName);
        }

        // 委托给提供者执行凭证校验
        $user = $provider->attempt($credentials);

        if ($user === null) {
            throw new AuthenticationException('invalid_credentials', $guardName);
        }

        // 认证成功：构建上下文并缓存认证主体
        $context = AuthContext::forUser(
            userId:   $user->getAuthIdentifier(),
            guard:    $guardName,
            remember: $credentials->remember,
        );

        $this->resolvedUsers[$guardName] = $user;
        $this->contexts[$guardName]      = $context;

        return $user;
    }

    /**
     * 返回当前已认证的主体实例
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return AuthenticatableInterface 已认证主体

     * @throws UnauthenticatedException 未认证时抛出
     */
    public function user(?string $guard = null): AuthenticatableInterface
    {
        $guardName = $guard ?? $this->defaultGuard;

        if (! isset($this->resolvedUsers[$guardName])) {
            throw new UnauthenticatedException($guardName);
        }

        return $this->resolvedUsers[$guardName];
    }

    /**
     * 判断当前是否已认证（已登录）
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return bool
     */
    public function check(?string $guard = null): bool
    {
        return isset($this->resolvedUsers[$guard ?? $this->defaultGuard]);
    }

    /**
     * 判断当前是否为游客（未登录）
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return bool
     */
    public function guest(?string $guard = null): bool
    {
        return ! $this->check($guard);
    }

    /**
     * 登出：清除指定 guard 的认证状态与上下文缓存
     *
     * 仅清除内存中的缓存，Session / Token 的实际失效由上层处理。
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return void
     */
    public function logout(?string $guard = null): void
    {
        $guardName = $guard ?? $this->defaultGuard;

        // 清除内存中的认证主体与上下文缓存
        unset($this->resolvedUsers[$guardName], $this->contexts[$guardName]);
    }

    /**
     * 返回当前 guard 的认证上下文值对象
     *
     * 未认证时返回游客上下文，不抛出异常。
     *
     * @param  string|null $guard guard 名称，null 使用默认 guard
     * @return AuthContext
     */
    public function context(?string $guard = null): AuthContext
    {
        $guardName = $guard ?? $this->defaultGuard;

        // 已认证时返回缓存的上下文；未认证时返回游客上下文
        return $this->contexts[$guardName] ?? AuthContext::guest($guardName);
    }

    /**
     * 手动设置已认证主体（用于 Session 还原或 Token 验证后注入）
     *
     * 适用于 Middleware 从持久化 Session 或 Bearer Token 中还原用户时调用，
     * 绕过 attempt() 的凭证校验直接注入认证状态。
     *
     * @param  AuthenticatableInterface $user      已验证的认证主体
     * @param  string|null             $guard     guard 名称，null 使用默认 guard
     * @param  bool                    $remember  是否为"记住我"持久化登录
     * @return void
     */
    public function setUser(
        AuthenticatableInterface $user,
        ?string $guard = null,
        bool $remember = false,
    ): void {
        $guardName = $guard ?? $this->defaultGuard;

        $this->resolvedUsers[$guardName] = $user;
        $this->contexts[$guardName]      = AuthContext::forUser(
            userId:   $user->getAuthIdentifier(),
            guard:    $guardName,
            remember: $remember,
        );
    }
}
