<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

/**
 * 可授权主体契约接口
 *
 * 定义任何可在 RBAC 体系中接受角色与权限分配的主体（User、Admin 等）
 * 所必须实现的最小能力集。
 *
 * 仅描述"如何标识主体"与"如何获取其角色信息"，不包含授权决策逻辑。
 *
 * 设计说明：
 * - 实现类通常为 Eloquent Model（如 User），通过 UserRole 关联表获取角色
 * - PermissionManager / PermissionChecker 依赖本接口进行授权决策，
 *   不感知具体主体类型
 * - 多身份体系（用户 / 管理员）均可实现本接口以接入统一权限系统
 */
interface AuthorizableInterface
{
    /**
     * 返回授权主体的唯一标识键名
     *
     * 通常返回 "id"，特殊主体可返回如 "uuid" 等。
     *
     * @return string 主键字段名
     */
    public function getAuthorizableKeyName(): string;

    /**
     * 返回授权主体的唯一标识值
     *
     * 用于查询 UserRole、直接授权等持久化记录。
     *
     * @return int|string|null 主体唯一标识值
     */
    public function getAuthorizableKey(): int|string|null;

    /**
     * 返回授权主体的类型标识
     *
     * 用于多态场景下区分不同主体类型（如 "user"、"admin"）。
     * 通常返回模型完整类名或短名称，由实现类自行定义。
     *
     * @return string 主体类型标识
     */
    public function getAuthorizableType(): string;

    /**
     * 返回该主体拥有的角色标识列表
     *
     * 返回角色的 slug / name 列表，而非 Role 模型实例，
     * 以减少实现类对特定模型的耦合。
     *
     * @return list<string> 角色标识列表，例如 ["admin", "editor"]
     */
    public function getRoleNames(): array;
}
