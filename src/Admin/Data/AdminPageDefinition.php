<?php

declare(strict_types=1);

namespace DBCore\Admin\Data;

/**
 * 后台页面定义对象
 *
 * 表示后台中一个页面的完整定义。
 * 作为 Setting / Plugin / Audit / Notification 等模块的挂载点。
 *
 * 字段说明：
 * - key       页面唯一标识
 * - title     页面标题
 * - route     路由名称或路径
 * - component 前端组件类名，null 表示使用默认
 * - metadata  附加元数据
 */
final class AdminPageDefinition
{
    public function __construct(
        private readonly string $key,
        private readonly string $title,
        private readonly string $route,
        private readonly ?string $component = null,
        private readonly array $metadata = [],
    ) {}

    /**
     * 获取页面唯一标识
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * 获取页面标题
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * 获取路由名称或路径
     */
    public function getRoute(): string
    {
        return $this->route;
    }

    /**
     * 获取前端组件类名
     */
    public function getComponent(): ?string
    {
        return $this->component;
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
            'key'       => $this->key,
            'title'     => $this->title,
            'route'     => $this->route,
            'component' => $this->component,
            'metadata'  => $this->metadata,
        ];
    }
}
