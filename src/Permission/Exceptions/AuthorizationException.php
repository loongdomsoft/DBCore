<?php

declare(strict_types=1);

namespace DBCore\Permission\Exceptions;

use DBCore\Permission\Exceptions\PermissionException;

/**
 * 授权失败异常
 *
 * 当主体尝试执行某操作但权限检查不通过时，
 * 由 PermissionManager 或授权中间件抛出本异常。
 *
 * 常见触发场景：
 * - 主体缺少执行操作所需的角色或权限点
 * - 主体被显式拒绝（Deny effect）
 * - 无效的 guard 或主体未认证
 *
 * 设计说明：
 * - HTTP 层应将本异常转换为 403 Forbidden 响应
 * - ability 字段便于前端或日志定位具体被拒绝的操作
 * - 继承 PermissionException，便于宿主统一捕获授权相关异常
 */
class AuthorizationException extends PermissionException
{
    /**
     * 被拒绝的操作标识
     */
    protected string $ability;

    /**
     * 触发本异常时对应的 guard 名称
     */
    protected ?string $guard;

    /**
     * 构造授权失败异常
     *
     * @param string          $ability  被拒绝的操作标识，格式：module.resource.action
     * @param string|null     $guard    guard 名称，可选
     * @param \Throwable|null $previous 底层抛出的原始异常，可选
     */
    public function __construct(
        string $ability,
        ?string $guard = null,
        ?\Throwable $previous = null,
    ) {
        $this->ability = $ability;
        $this->guard   = $guard;

        $guardInfo = $guard ? "（guard: {$guard}）" : '';

        parent::__construct(
            message:  "无权执行操作{$guardInfo}：[{$ability}]。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回被拒绝的操作标识
     */
    public function getAbility(): string
    {
        return $this->ability;
    }

    /**
     * 返回触发异常时对应的 guard 名称
     */
    public function getGuard(): ?string
    {
        return $this->guard;
    }
}
