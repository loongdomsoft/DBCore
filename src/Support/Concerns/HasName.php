<?php

declare(strict_types=1);

namespace DBCore\Support\Concerns;

/**
 * 名称访问能力 Trait
 *
 * 为任意类提供标准化的名称读写骨架。
 * 适用于模块、插件、服务等需要携带唯一可读名称的对象。
 *
 * 本 Trait 只提供最基础的名称访问能力，不承载任何验证或业务规则。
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
     * 设置当前对象的名称标识
     *
     * 返回 $this 以支持链式调用。
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * 判断当前名称是否为空
     */
    public function hasName(): bool
    {
        return $this->name !== '';
    }
}
