<?php

declare(strict_types=1);

namespace DBCore\Permission\Enums;

/**
 * 授权效果枚举
 *
 * 描述一条权限规则或授权决策的最终效果。
 * 在 RBAC 体系中，每个权限点均可明确声明是"允许"还是"拒绝"，
 * 为后续引入"显式拒绝优先"策略奠定基础。
 *
 * 状态说明：
 * - Allow  允许：主体可执行对应操作
 * - Deny   拒绝：主体被明确禁止执行对应操作（优先级高于 Allow）
 *
 * 设计说明：
 * - 使用 string-backed Enum，便于数据库存储与 JSON 序列化
 * - 当前阶段 RBAC 默认采用"允许即通过"语义，Deny 为未来扩展预留
 * - 未来引入策略引擎时，可通过本枚举实现"显式拒绝优先"规则
 */
enum PermissionEffect: string
{
    /** 允许执行对应操作 */
    case Allow = 'allow';

    /** 明确拒绝执行对应操作（优先级高于 Allow） */
    case Deny = 'deny';

    /**
     * 返回当前效果的中文标签
     */
    public function label(): string
    {
        return match($this) {
            self::Allow => '允许',
            self::Deny  => '拒绝',
        };
    }

    /**
     * 判断当前效果是否为允许
     */
    public function isAllow(): bool
    {
        return $this === self::Allow;
    }

    /**
     * 判断当前效果是否为拒绝
     */
    public function isDeny(): bool
    {
        return $this === self::Deny;
    }
}
