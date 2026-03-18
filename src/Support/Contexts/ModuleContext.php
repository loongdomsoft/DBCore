<?php

declare(strict_types=1);

namespace DBCore\Support\Contexts;

use DBCore\Support\Contracts\ContextInterface;

/**
 * 模块调用上下文值对象
 *
 * 承载一次模块操作的调用上下文信息，包括来源模块、触发方式、
 * 操作人信息等只读元数据。
 *
 * ModuleContext 是一个不可变（immutable）值对象，创建后不允许修改。
 * 用于在 Plugin、Setting、Audit 等模块间透传调用来源信息，
 * 辅助审计追踪与上下文感知逻辑。
 *
 * 设计原则：
 * - 只封装调用元信息，不承载业务逻辑
 * - operator 建议结构：['id' => ..., 'name' => ..., 'type' => ...]
 * - extra 为通用扩展字段，避免频繁修改签名
 */
class ModuleContext implements ContextInterface
{
    /**
     * 构造模块调用上下文实例
     *
     * @param string                $module   当前操作所属模块标识，如 "plugin"、"setting"
     * @param string|null           $source   操作触发来源，如 "console"、"admin"、"api"
     * @param array<string, mixed>  $operator 操作人信息，建议包含 id / name / type
     * @param array<string, mixed>  $extra    扩展字段，用于透传额外上下文信息
     */
    public function __construct(
        protected readonly string  $module,
        protected readonly ?string $source = null,
        protected readonly array   $operator = [],
        protected readonly array   $extra = [],
    ) {}

    /**
     * 返回当前操作所属模块标识
     */
    public function getModule(): string
    {
        return $this->module;
    }

    /**
     * 返回操作触发来源，未指定时返回 null
     */
    public function getSource(): ?string
    {
        return $this->source;
    }

    /**
     * 返回操作人信息数组
     *
     * @return array<string, mixed>
     */
    public function getOperator(): array
    {
        return $this->operator;
    }

    /**
     * 返回扩展字段数组
     *
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return $this->extra;
    }

    /**
     * 以数组形式返回上下文快照，适用于日志记录或跨模块透传
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'module'   => $this->module,
            'source'   => $this->source,
            'operator' => $this->operator,
            'extra'    => $this->extra,
        ];
    }
}
