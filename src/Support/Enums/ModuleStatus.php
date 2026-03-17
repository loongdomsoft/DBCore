<?php

declare(strict_types=1);

namespace DBCore\Support\Enums;

/**
 * 模块状态枚举
 *
 * 用于描述 DBCore 各模块在运行时的状态值。
 * 状态流转方向：Pending → Active ↔ Inactive，或任意状态 → Disabled。
 *
 * 作为跨模块通用基础枚举，不承载任何业务域语义。
 */
enum ModuleStatus: string
{
    /**
     * 模块已激活并正常运行
     */
    case Active = 'active';

    /**
     * 模块已注册但当前未启用
     */
    case Inactive = 'inactive';

    /**
     * 模块已被显式禁用，通常需要管理员手动恢复
     */
    case Disabled = 'disabled';

    /**
     * 模块处于待初始化状态，尚未完成首次激活
     */
    case Pending = 'pending';

    /**
     * 判断模块是否处于可用状态
     *
     * 只有 Active 状态视为可用，其余状态均视为不可用。
     */
    public function isAvailable(): bool
    {
        return $this === self::Active;
    }

    /**
     * 返回状态的中文标签，适用于 UI 展示
     */
    public function label(): string
    {
        return match ($this) {
            self::Active   => '已启用',
            self::Inactive => '未启用',
            self::Disabled => '已禁用',
            self::Pending  => '待初始化',
        };
    }
}
