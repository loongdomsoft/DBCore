<?php

declare(strict_types=1);

namespace DBCore\Auth\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * 当前用户解析器契约接口
 *
 * 定义从当前请求上下文中解析已认证用户的标准能力。
 * 调用方（AuthManager）只依赖本接口，不感知底层认证机制，
 * 从而支持无缝切换 Laravel Session Guard、JWT、Sanctum 等认证驱动。
 *
 * 设计原则：
 * - 只读：仅负责读取当前认证状态，不承载登录、登出等变更操作
 * - 无副作用：调用任意方法不应修改认证状态
 * - guard 参数：null 表示使用宿主应用默认 guard，与 Laravel Auth 语义一致
 */
interface CurrentUserResolverInterface
{
    /**
     * 解析当前已认证的用户实例
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return Authenticatable|null 已认证用户；未认证时返回 null
     */
    public function resolve(?string $guard = null): ?Authenticatable;

    /**
     * 返回当前已认证用户的主键值
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return int|string|null 用户主键值；未认证时返回 null
     */
    public function id(?string $guard = null): int|string|null;

    /**
     * 判断当前请求是否已通过认证
     *
     * @param  string|null $guard guard 名称；null 使用应用默认 guard
     * @return bool
     */
    public function check(?string $guard = null): bool;
}
