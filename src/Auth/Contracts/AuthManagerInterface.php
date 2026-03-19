<?php

declare(strict_types=1);

namespace DBCore\Auth\Contracts;

use DBCore\Auth\AuthContext;
use DBCore\Auth\Data\CurrentIdentity;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;

/**
 * 认证模块管理器契约
 *
 * 定义 Auth 模块对外的统一能力，供 Admin、Permission 等模块依赖注入。
 * 仅负责身份解析与上下文提供，不承载登录、登出等变更操作。
 *
 * 最小核心能力：current()、check()、id()，围绕"当前身份如何获取"展开。
 */
interface AuthManagerInterface
{
    /**
     * 返回当前已认证的身份数据对象
     *
     * 未认证时返回 null；已认证时返回包含 id、name、guard 等信息的 CurrentIdentity。
     * 作为后台基础认证适配的统一入口。
     *
     * @return CurrentIdentity|null
     */
    public function current(): ?CurrentIdentity;

    /**
     * 返回当前已认证的用户实例
     *
     * @param string|null $guard guard 名称；null 使用应用默认 guard
     * @return Authenticatable|null
     */
    public function user(?string $guard = null): ?Authenticatable;

    /**
     * 返回当前已认证用户的主键值
     *
     * @param string|null $guard guard 名称；null 使用应用默认 guard
     * @return int|string|null
     */
    public function id(?string $guard = null): int|string|null;

    /**
     * 判断当前请求是否已通过认证
     *
     * @param string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function check(?string $guard = null): bool;

    /**
     * 判断当前请求是否为游客（未认证）
     *
     * @param string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function guest(?string $guard = null): bool;

    /**
     * 返回指定 guard 的底层 Laravel Guard 实例
     *
     * @param string|null $name guard 名称；null 返回应用默认 guard 实例
     * @return Guard
     */
    public function guard(?string $name = null): Guard;

    /**
     * 返回当前请求的认证上下文值对象
     *
     * 已认证时返回包含 userId、guard 等信息的上下文；未认证时返回游客上下文。
     *
     * @param string|null $guard guard 名称；null 使用 config('dbcore.auth.guard')
     * @return AuthContext
     */
    public function context(?string $guard = null): AuthContext;
}
