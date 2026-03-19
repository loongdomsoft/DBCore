<?php

declare(strict_types=1);

namespace DBCore\Auth;

use DBCore\Auth\Contracts\CurrentUserResolverInterface;
use DBCore\Auth\Contracts\IdentityResolverInterface;
use DBCore\Auth\Data\CurrentIdentity;

/**
 * 基于 Laravel Auth 的身份解析器
 *
 * 实现 IdentityResolverInterface，将 CurrentUserResolverInterface 的解析结果
 * 转换为 CurrentIdentity 轻量数据对象。
 *
 * 设计说明：
 * - 从 Laravel guard 解析 Authenticatable，再提取 id/name/email 等转为 CurrentIdentity
 * - 使用 config('dbcore.auth.guard') 作为默认 guard
 * - name、email 从 Authenticatable 实例属性读取（若存在）
 */
class LaravelIdentityResolver implements IdentityResolverInterface
{
    /**
     * 当前用户解析器，负责从 Laravel guard 读取认证状态
     */
    private CurrentUserResolverInterface $userResolver;

    /**
     * 构造身份解析器实例
     *
     * @param CurrentUserResolverInterface $userResolver 当前用户解析器，由 IoC 容器注入
     */
    public function __construct(CurrentUserResolverInterface $userResolver)
    {
        $this->userResolver = $userResolver;
    }

    /**
     * 解析当前已认证的身份
     *
     * 委托给 CurrentUserResolverInterface，将 Authenticatable 转为 CurrentIdentity。
     */
    public function resolve(): ?CurrentIdentity
    {
        $guard = config('dbcore.auth.guard', 'web');
        $user  = $this->userResolver->resolve($guard);

        if ($user === null) {
            return null;
        }

        $id = $this->userResolver->id($guard);
        if ($id === null) {
            return null;
        }

        // 从 Authenticatable 实例提取 name、email（若存在）
        $name  = $this->extractProperty($user, 'name');
        $email = $this->extractProperty($user, 'email');

        return new CurrentIdentity(
            id:       $id,
            name:     $name,
            email:    $email,
            guard:    $guard,
            provider: 'users',
        );
    }

    /**
     * 从对象中安全提取属性值
     *
     * @param object $object 目标对象
     * @param string $key    属性名
     */
    private function extractProperty(object $object, string $key): ?string
    {
        if (property_exists($object, $key)) {
            $v = $object->{$key};
            return is_string($v) ? $v : null;
        }
        if (method_exists($object, $key)) {
            $v = $object->{$key}();
            return is_string($v) ? $v : null;
        }

        return null;
    }
}
