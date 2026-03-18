<?php

declare(strict_types=1);

namespace DBCore\Setting\Data;

/**
 * 设置项定义数据对象
 *
 * 描述一个设置项的元信息，包括键名、所属分组、标签、类型、
 * 默认值、作用域约束、是否可为空、是否可见以及附加元数据。
 *
 * 设计原则：
 * - 纯数据容器，不承载执行逻辑
 * - 不混入表单 UI 渲染逻辑（UI 层按需解析 metadata）
 * - toArray() 结构保持稳定，便于序列化
 *
 * 类型约定（type 字段）：
 * - 'string'  字符串（默认）
 * - 'integer' 整数
 * - 'boolean' 布尔值
 * - 'array'   数组
 * - 'json'    JSON 字符串，读取后自动解码
 *
 * 作用域格式参见 SettingScopeType 的注释说明。
 */
class SettingDefinition
{
    /**
     * 构造设置项定义实例
     *
     * @param string               $key      设置键名，建议 "group.item" 格式
     * @param string               $group    所属分组 code，对应 SettingGroup::$code
     * @param string               $label    可读标签（中文），用于管理界面展示
     * @param string               $type     值类型：string | integer | boolean | array | json
     * @param mixed                $default  默认值，键不存在时的回退值
     * @param array<string, mixed> $scope    适用的作用域约束，空数组表示不限制
     * @param bool                 $nullable 是否允许值为 null
     * @param bool                 $visible  在管理界面是否展示此设置项
     * @param array<string, mixed> $metadata 附加元数据（如 UI 配件提示、校验规则等）
     */
    public function __construct(
        protected readonly string $key,
        protected readonly string $group,
        protected readonly string $label,
        protected readonly string $type      = 'string',
        protected readonly mixed  $default   = null,
        protected readonly array  $scope     = [],
        protected readonly bool   $nullable  = true,
        protected readonly bool   $visible   = true,
        protected readonly array  $metadata  = [],
    ) {}

    /**
     * 返回设置键名
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * 返回所属分组 code
     */
    public function getGroup(): string
    {
        return $this->group;
    }

    /**
     * 返回可读标签
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * 返回值类型标识
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * 返回默认值
     */
    public function getDefault(): mixed
    {
        return $this->default;
    }

    /**
     * 返回作用域约束数组
     *
     * @return array<string, mixed>
     */
    public function getScope(): array
    {
        return $this->scope;
    }

    /**
     * 判断是否允许值为 null
     */
    public function isNullable(): bool
    {
        return $this->nullable;
    }

    /**
     * 判断是否在管理界面展示
     */
    public function isVisible(): bool
    {
        return $this->visible;
    }

    /**
     * 返回附加元数据
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * 序列化为关联数组
     *
     * 字段结构保持稳定，适用于缓存存储、API 输出或测试断言。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key'      => $this->key,
            'group'    => $this->group,
            'label'    => $this->label,
            'type'     => $this->type,
            'default'  => $this->default,
            'scope'    => $this->scope,
            'nullable' => $this->nullable,
            'visible'  => $this->visible,
            'metadata' => $this->metadata,
        ];
    }
}
