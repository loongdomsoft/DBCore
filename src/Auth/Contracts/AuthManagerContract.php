<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Auth\Contracts;

/**
 * 认证管理器契约
 *
 * 提供 DBCore 认证模块的核心管理能力。
 */
interface AuthManagerContract
{
    /**
     * 获取当前认证用户
     */
    public function user(): ?AuthenticatableContract;

    /**
     * 判断当前请求是否已认证
     */
    public function check(): bool;

    /**
     * 获取当前认证用户 ID
     */
    public function id(): mixed;

    /**
     * 退出登录，清除认证状态
     */
    public function logout(): void;
}
