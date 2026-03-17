<?php

declare(strict_types=1);

namespace DBCore\Permission;

/**
 * 授权上下文值对象
 *
 * 以不可变值对象的形式封装当前主体的授权状态快照。
 * 描述"当前主体是谁、拥有哪些角色与权限、通过哪个 guard 访问"等信息。
 *
 * 字段说明：
 * - userId      已认证主体的唯一标识值；null 表示游客
 * - guard       本次授权检查使用的 guard 名称，例如 "web"、"api"
 * - roles       主体当前拥有的角色标识列表，例如 ["admin", "editor"]
 * - permissions 主体当前拥有的权限点列表，例如 ["core.plugin.enable"]
 * - authorized  本次授权检查的最终结论（允许 / 拒绝）
 *
 * 设计说明：
 * - 本对象通常由 PermissionManager 在授权决策后构建并返回
 * - 不可变值对象，所有属性在构造后不可修改
 * - 提供 denied() 工厂方法快速创建授权拒绝上下文，便于测试与日志
 */
final class PermissionContext
{
    /**
     * 构造授权上下文实例
     *
     * @param int|string|null $userId      主体唯一标识，游客为 null
     * @param string          $guard       guard 名称
     * @param list<string>    $roles       主体拥有的角色标识列表
     * @param list<string>    $permissions 主体拥有的权限点列表
     * @param bool            $authorized  授权决策结论，true = 允许
     */
    public function __construct(
        public readonly int|string|null $userId,
        public readonly string          $guard,
        public readonly array           $roles,
        public readonly array           $permissions,
        public readonly bool            $authorized,
    ) {}

    /**
     * 工厂方法：创建已授权上下文
     *
     * @param  int|string  $userId      主体唯一标识
     * @param  string      $guard       guard 名称，默认 "web"
     * @param  list<string> $roles      已分配角色列表
     * @param  list<string> $permissions 已持有权限列表
     * @return static
     */
    public static function allow(
        int|string $userId,
        string $guard = 'web',
        array $roles = [],
        array $permissions = [],
    ): static {
        return new static(
            userId:      $userId,
            guard:       $guard,
            roles:       $roles,
            permissions: $permissions,
            authorized:  true,
        );
    }

    /**
     * 工厂方法：创建授权拒绝上下文
     *
     * 适用于授权决策失败时的日志记录与异常上下文构建。
     *
     * @param  int|string|null $userId   主体唯一标识，游客为 null
     * @param  string          $guard    guard 名称，默认 "web"
     * @param  list<string>    $roles    已分配角色列表（可选，用于审计）
     * @return static
     */
    public static function deny(
        int|string|null $userId = null,
        string $guard = 'web',
        array $roles = [],
    ): static {
        return new static(
            userId:      $userId,
            guard:       $guard,
            roles:       $roles,
            permissions: [],
            authorized:  false,
        );
    }

    /**
     * 判断主体是否拥有指定角色（本地快照判断，不查数据库）
     *
     * @param  string $roleName 角色标识名称
     * @return bool
     */
    public function hasRole(string $roleName): bool
    {
        return in_array($roleName, $this->roles, true);
    }

    /**
     * 判断主体是否拥有指定权限点（本地快照判断，不查数据库）
     *
     * @param  string $permissionName 权限标识
     * @return bool
     */
    public function hasPermission(string $permissionName): bool
    {
        return in_array($permissionName, $this->permissions, true);
    }

    /**
     * 将授权上下文序列化为关联数组
     *
     * 适用于日志记录或审计输出。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id'     => $this->userId,
            'guard'       => $this->guard,
            'roles'       => $this->roles,
            'permissions' => $this->permissions,
            'authorized'  => $this->authorized,
        ];
    }
}
