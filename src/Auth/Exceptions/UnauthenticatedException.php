<?php

declare(strict_types=1);

namespace DBCore\Auth\Exceptions;

use DBCore\Auth\Exceptions\AuthException;

/**
 * 未认证异常
 *
 * 当请求需要身份认证但当前用户未登录（或登录态已失效）时抛出本异常。
 * 通常由 Auth Middleware 或 AuthManager::user() 在无已认证主体时触发。
 *
 * 与 AuthenticationException 的区别：
 * - AuthenticationException：主动登录/验证凭证失败
 * - UnauthenticatedException：访问时发现没有有效的认证状态
 *
 * 设计说明：
 * - HTTP 层应将本异常转换为 401 Unauthorized 响应
 * - 包含 guard 字段，便于多 guard 场景下定向到正确的登录入口
 * - 继承 AuthException，便于宿主统一捕获认证相关异常
 */
class UnauthenticatedException extends AuthException
{
    /**
     * 触发本异常时对应的 guard 名称
     */
    protected ?string $guard;

    /**
     * 构造未认证异常
     *
     * @param string|null     $guard    触发异常时的 guard 名称，可选
     * @param \Throwable|null $previous 底层抛出的原始异常，可选
     */
    public function __construct(?string $guard = null, ?\Throwable $previous = null)
    {
        $this->guard = $guard;

        $guardInfo = $guard ? "（guard: {$guard}）" : '';

        parent::__construct(
            message:  "当前请求未经认证{$guardInfo}，请先登录。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回触发异常时对应的 guard 名称
     */
    public function getGuard(): ?string
    {
        return $this->guard;
    }
}
