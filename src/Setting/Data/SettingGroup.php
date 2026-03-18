<?php

declare(strict_types=1);

namespace DBCore\Setting\Data;

/**
 * 设置分组数据对象
 *
 * 描述一组设置项的归属分类，承载分组的唯一 code、可读名称、
 * 描述、排序权重、作用域约束及附加元数据。
 *
 * 设计原则：
 * - 纯数据容器，不承载执行逻辑
 * - code 在同一作用域内唯一，由 SettingManager 在注册时校验
 * - toArray() 结构保持稳定
 *
 * 使用场景：
 * - 通过 SettingDefinitionProviderInterface::getGroups() 注入到 SettingManager
 * - 在管理后台按分组展示设置项列表
 */
class SettingGroup
{
    /**
     * 构造设置分组实例
     *
     * @param string               $code        分组唯一标识，建议 snake_case，如 "mail"、"auth"
     * @param string               $name        可读名称（中文），如 "邮件配置"
     * @param string               $description 分组描述，用于管理界面说明
     * @param int                  $sort        排序权重，数值越小排越前
     * @param array<string, mixed> $scope       适用的作用域约束，空数组表示不限制
     * @param array<string, mixed> $metadata    附加元数据
     */
    public function __construct(
        protected readonly string $code,
        protected readonly string $name,
        protected readonly string $description = '',
        protected readonly int    $sort        = 0,
        protected readonly array  $scope       = [],
        protected readonly array  $metadata    = [],
    ) {}

    /**
     * 返回分组唯一 code
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * 返回分组可读名称
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 返回分组描述
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * 返回排序权重
     */
    public function getSort(): int
    {
        return $this->sort;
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
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code'        => $this->code,
            'name'        => $this->name,
            'description' => $this->description,
            'sort'        => $this->sort,
            'scope'       => $this->scope,
            'metadata'    => $this->metadata,
        ];
    }
}
