<?php

declare(strict_types=1);

namespace DBCore\Admin\DTOs;

/**
 * 后台导航分组数据传输对象
 *
 * 以只读值对象的形式描述一个导航分组的完整结构。
 * 导航分组用于在 Filament 后台侧边栏中将相关功能模块的菜单项归类展示。
 *
 * 字段说明：
 * - identifier  分组唯一标识，用于与 NavigationItem::groupIdentifier 进行关联
 * - label       分组在界面上显示的名称，支持翻译字符串
 * - icon        分组图标（Heroicons 名称，如 "heroicon-o-cog"），null 表示无图标
 * - collapsible 分组在侧边栏是否可折叠，默认 false
 * - sort        分组排序权重，数值越小排在越前
 *
 * 设计原则：
 * - 纯数据容器，不承载任何业务逻辑
 * - 所有属性只读，通过构造函数一次性初始化
 */
final class NavigationGroup
{
    /**
     * 构造导航分组实例
     *
     * @param string      $identifier  分组唯一标识符，同一 Panel 内必须唯一
     * @param string      $label       分组显示名称，推荐使用 __() 国际化
     * @param string|null $icon        图标名称（Heroicons），null 表示无图标
     * @param bool        $collapsible 是否允许用户折叠该分组，默认 false
     * @param int         $sort        排序权重，默认 0
     */
    public function __construct(
        public readonly string  $identifier,
        public readonly string  $label,
        public readonly ?string $icon        = null,
        public readonly bool    $collapsible = false,
        public readonly int     $sort        = 0,
    ) {}

    /**
     * 从关联数组构建导航分组实例
     *
     * 适用于从配置文件、数据库或插件 manifest 构建分组对象。
     *
     * @param  array<string, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            identifier:  (string) ($data['identifier'] ?? ''),
            label:       (string) ($data['label'] ?? ''),
            icon:        isset($data['icon']) ? (string) $data['icon'] : null,
            collapsible: (bool)   ($data['collapsible'] ?? false),
            sort:        (int)    ($data['sort'] ?? 0),
        );
    }

    /**
     * 将分组实例转换为关联数组
     *
     * 适用于序列化存储或传递给 Filament Panel 配置。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identifier'  => $this->identifier,
            'label'       => $this->label,
            'icon'        => $this->icon,
            'collapsible' => $this->collapsible,
            'sort'        => $this->sort,
        ];
    }
}
