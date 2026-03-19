<?php

declare(strict_types=1);

namespace DBCore\Auth\Exceptions;

use DBCore\Auth\Exceptions\AuthException;

/**
 * 认证失败异常
 *
 * 当认证凭证校验不通过时（如密码错误、账号不存在、账号被禁用等），
 * 由认证提供者或 AuthManager 抛出本异常。
 *
 * 常见触发场景：
 * - 用户名或密码错误
 * - 账号已被禁用或锁定
 * - 认证提供者内部错误导致无法完成校验
 *
 * 设计说明：
 * - 与 UnauthenticatedException 的区别：本异常用于"主动登录失败"，
 *   UnauthenticatedException 用于"未登录就访问受保护资源"
 * - 调用方可通过 getReason() 获取失败原因标识，用于国际化错误提示
 * - 继承 AuthException，便于宿主统一捕获认证相关异常
 */
class AuthenticationException extends AuthException
{
    /**
     * 认证失败的原因标识
     *
     * 建议使用常量字符串，例如 "invalid_credentials"、"account_disabled"，
     * 便于前端或控制器层转换为用户可读的错误提示。
     */
    protected string $reason;

    /**
     * 认证失败时对应的 guard 名称
     */
    protected ?string $guard;

    /**
     * 构造认证失败异常
     *
     * @param string          $reason   失败原因标识，例如 "invalid_credentials"
     * @param string|null     $guard    认证失败时的 guard 名称，可选
     * @param \Throwable|null $previous 底层抛出的原始异常，可选
     */
    public function __construct(
        string $reason = 'invalid_credentials',
        ?string $guard = null,
        ?\Throwable $previous = null,
    ) {
        $this->reason = $reason;
        $this->guard  = $guard;

        $guardInfo = $guard ? "（guard: {$guard}）" : '';

        parent::__construct(
            message:  "认证失败{$guardInfo}，原因：[{$reason}]。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回认证失败的原因标识
     */
    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * 返回认证失败时对应的 guard 名称
     */
    public function getGuard(): ?string
    {
        return $this->guard;
    }
}
