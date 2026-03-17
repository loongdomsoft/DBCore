<?php

declare(strict_types=1);

namespace DBCore\Support\Concerns;

/**
 * 名称访问能力 Trait
 *
 * 为任意类提供标准化的只读名称访问骨架，
 * 适用于模块、插件、服务等需要携带唯一可读名称的不可变对象。
 *
 * 设计说明：
 * - 只提供 getName() 和 hasName()，不提供 setName()
 * - 不可变对象的名称应在构造时通过 $this->name = ... 赋值，不允许外部修改
 * - 若需要可变名称能力（如用于 Service 实体类），请在目标类中自行定义 setter
 */
trait HasName
{
    /**
     * 模块/组件名称标识
     *
     * 通常为 snake_case 或 kebab-case 字符串，例如 "support"、"plugin-manager"。
     */
    protected string $name = '';

    /**
     * 返回当前对象的名称标识
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 判断当前名称是否为空
     */
    public function hasName(): bool
    {
        return $this->name !== '';
    }
}
