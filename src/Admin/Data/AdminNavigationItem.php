<?php

declare(strict_types=1);

namespace DBCore\Admin\Data;

/**
 * 后台导航定义对象
 *
 * 表示后台侧边栏中一个导航条目的完整结构。
 * 作为 Setting / Plugin / Audit / Notification 等模块的挂载点。
 *
 * 字段说明：
 * - key      条目唯一标识，同一 Panel 内必须唯一
 * - label    条目显示名称
 * - icon     图标名称（如 Heroicons），null 表示无图标
 * - sort     排序权重，数值越小排在越前
 * - group    所属分组标识，null 表示顶层条目
 * - url      跳转地址，null 表示仅作分类节点
 * - metadata 附加元数据
 */
final class AdminNavigationItem
{
    public function __construct(
        private readonly string $key,
        private readonly string $label,
        private readonly ?string $icon = null,
        private readonly int $sort = 0,
        private readonly ?string $group = null,
        private readonly ?string $url = null,
        private readonly array $metadata = [],
    ) {}

    /**
     * 获取条目唯一标识
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * 获取条目显示名称
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * 获取图标名称
     */
    public function getIcon(): ?string
    {
        return $this->icon;
    }

    /**
     * 获取排序权重
     */
    public function getSort(): int
    {
        return $this->sort;
    }

    /**
     * 获取所属分组标识
     */
    public function getGroup(): ?string
    {
        return $this->group;
    }

    /**
     * 获取跳转地址
     */
    public function getUrl(): ?string
    {
        return $this->url;
    }

    /**
     * 获取附加元数据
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
            'key'      => $this->key,
            'label'    => $this->label,
            'icon'     => $this->icon,
            'sort'     => $this->sort,
            'group'    => $this->group,
            'url'      => $this->url,
            'metadata' => $this->metadata,
        ];
    }
}
