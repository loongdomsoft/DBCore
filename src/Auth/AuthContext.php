<?php

declare(strict_types=1);

namespace DBCore\Auth;

use DateTimeImmutable;
use DBCore\Support\Contracts\ContextInterface;

/**
 * 认证上下文值对象
 *
 * 以不可变值对象的形式封装一次完整的认证会话状态快照。
 * 描述"当前是谁登录了、通过哪个 guard、何时登录、是否记住登录"等基础上下文信息。
 *
 * 字段说明：
 * - userId        已认证主体的唯一标识值；null 表示游客（未认证）
 * - guard         本次认证所使用的 guard 名称，例如 "web"、"api"、"admin"
 * - authenticated 是否已通过认证（true = 已登录，false = 游客）
 * - remember      是否启用了"记住我"持久化登录
 * - loginAt       登录时间；游客上下文为 null
 *
 * 设计说明：
 * - 不可变值对象，所有属性在构造后不可修改
 * - 提供 guest() 工厂方法快速创建游客上下文
 * - AuthManager 在认证成功后构建并缓存本对象，供请求生命周期内复用
 * - 实现 ContextInterface，与 Support 基线统一
 */
final class AuthContext implements ContextInterface
{
    /**
     * 构造认证上下文实例
     *
     * @param int|string|null    $userId        认证主体唯一标识值，游客为 null
     * @param string             $guard         guard 名称，例如 "web"
     * @param bool               $authenticated 是否已认证
     * @param bool               $remember      是否启用"记住我"
     * @param DateTimeImmutable|null $loginAt   登录时间，游客为 null
     */
    public function __construct(
        public readonly int|string|null    $userId,
        public readonly string             $guard,
        public readonly bool               $authenticated,
        public readonly bool               $remember       = false,
        public readonly ?DateTimeImmutable $loginAt        = null,
    ) {}

    /**
     * 工厂方法：创建游客（未认证）上下文
     *
     * 适用于中间件或控制器层在未登录状态下构建默认上下文。
     *
     * @param  string $guard guard 名称，默认 "web"
     * @return static
     */
    public static function guest(string $guard = 'web'): static
    {
        return new static(
            userId:        null,
            guard:         $guard,
            authenticated: false,
        );
    }

    /**
     * 工厂方法：创建已认证上下文
     *
     * @param  int|string           $userId   认证主体唯一标识值
     * @param  string               $guard    guard 名称
     * @param  bool                 $remember 是否记住登录
     * @param  DateTimeImmutable|null $loginAt 登录时间，null 时自动取当前时间
     * @return static
     */
    public static function forUser(
        int|string $userId,
        string $guard = 'web',
        bool $remember = false,
        ?DateTimeImmutable $loginAt = null,
    ): static {
        return new static(
            userId:        $userId,
            guard:         $guard,
            authenticated: true,
            remember:      $remember,
            loginAt:       $loginAt ?? new DateTimeImmutable(),
        );
    }

    /**
     * 判断当前上下文是否为游客（未认证）
     */
    public function isGuest(): bool
    {
        return ! $this->authenticated;
    }

    /**
     * 将上下文序列化为关联数组
     *
     * 适用于日志记录或调试输出，不含敏感字段。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id'       => $this->userId,
            'guard'         => $this->guard,
            'authenticated' => $this->authenticated,
            'remember'      => $this->remember,
            'login_at'      => $this->loginAt?->format('Y-m-d H:i:s'),
        ];
    }
}
