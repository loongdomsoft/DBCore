<?php

declare(strict_types=1);

namespace DBCore\Admin\DTOs;

/**
 * 后台导航条目数据传输对象
 *
 * 以只读值对象的形式描述后台侧边栏中一个具体菜单条目的完整结构。
 * NavigationItem 通常由实现了 NavigationProviderInterface 的模块或插件提供，
 * 由 AdminManager 统一收集后注入到 Filament Panel 的导航配置中。
 *
 * 字段说明：
 * - identifier       条目唯一标识，同一 Panel 内必须唯一
 * - label            条目显示名称，支持翻译字符串
 * - icon             条目图标（Heroicons 名称），null 表示使用默认图标
 * - url              条目跳转地址（路由名称或绝对路径），null 表示仅作分类节点
 * - groupIdentifier  所属导航分组标识，null 表示不归属任何分组（顶层条目）
 * - sort             条目在所属分组内的排序权重，数值越小排在越前
 * - badge            条目右侧显示的徽标文本（如数量提示），null 表示不显示
 * - requiredPermission 访问此条目所需的权限标识，null 表示无权限限制
 * - openInNewTab     是否在新标签页打开，默认 false
 *
 * 设计原则：
 * - 纯数据容器，不承载任何路由解析或权限判断逻辑
 * - AdminManager 负责在注入 Filament 前根据当前用户权限过滤条目
 */
final class NavigationItem
{
    /**
     * 构造导航条目实例
     *
     * @param string      $identifier        条目唯一标识符，同一 Panel 内必须唯一
     * @param string      $label             条目显示名称，推荐使用 __() 国际化
     * @param string|null $icon              图标名称（Heroicons），null 表示无图标
     * @param string|null $url               跳转地址（路由名称或绝对路径），null 表示仅作分类节点
     * @param string|null $groupIdentifier   所属分组标识，null 表示顶层条目
     * @param int         $sort              排序权重，默认 0
     * @param string|null $badge             徽标文本（如消息数），null 表示不显示
     * @param string|null $requiredPermission 所需权限标识，null 表示无限制
     * @param bool        $openInNewTab      是否在新标签页打开，默认 false
     */
    public function __construct(
        public readonly string  $identifier,
        public readonly string  $label,
        public readonly ?string $icon               = null,
        public readonly ?string $url                = null,
        public readonly ?string $groupIdentifier    = null,
        public readonly int     $sort               = 0,
        public readonly ?string $badge              = null,
        public readonly ?string $requiredPermission = null,
        public readonly bool    $openInNewTab       = false,
    ) {}

    /**
     * 从关联数组构建导航条目实例
     *
     * 适用于从配置文件、数据库或插件 manifest 构建条目对象。
     *
     * @param  array<string, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            identifier:        (string) ($data['identifier'] ?? ''),
            label:             (string) ($data['label'] ?? ''),
            icon:              isset($data['icon'])                ? (string) $data['icon']                : null,
            url:               isset($data['url'])                 ? (string) $data['url']                 : null,
            groupIdentifier:   isset($data['group_identifier'])    ? (string) $data['group_identifier']    : null,
            sort:              (int)    ($data['sort'] ?? 0),
            badge:             isset($data['badge'])               ? (string) $data['badge']               : null,
            requiredPermission: isset($data['required_permission']) ? (string) $data['required_permission'] : null,
            openInNewTab:      (bool)   ($data['open_in_new_tab'] ?? false),
        );
    }

    /**
     * 将条目实例转换为关联数组
     *
     * 适用于序列化存储或传递给 Filament Panel 配置。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identifier'          => $this->identifier,
            'label'               => $this->label,
            'icon'                => $this->icon,
            'url'                 => $this->url,
            'group_identifier'    => $this->groupIdentifier,
            'sort'                => $this->sort,
            'badge'               => $this->badge,
            'required_permission' => $this->requiredPermission,
            'open_in_new_tab'     => $this->openInNewTab,
        ];
    }

    /**
     * 判断访问此导航条目是否需要权限检查
     *
     * @return bool
     */
    public function requiresPermission(): bool
    {
        return $this->requiredPermission !== null;
    }
}
