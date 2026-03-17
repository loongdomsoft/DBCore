<?php

declare(strict_types=1);

namespace DBCore\Admin\Support;

/**
 * 后台模块元数据清单值对象
 *
 * 以不可变值对象的形式承载一个后台模块的完整元数据描述。
 * AdminModuleManifest 作为轻量的"模块声明"，
 * 与 AdminModuleInterface 实现类（入口实例）解耦，可独立序列化与传递。
 *
 * 字段说明：
 * - identifier   模块唯一标识符，建议 snake_case，如 "setting"、"audit"
 * - name         模块可读名称，面向后台界面展示
 * - description  模块功能简要描述
 * - version      模块版本号，遵循 SemVer 规范
 * - author       模块作者或维护团队名称
 * - panelId      模块挂载的目标面板标识，null 表示挂载到默认面板
 * - priority     模块在面板中的加载优先级，数值越小加载越早
 * - capabilities 模块声明支持的扩展能力标识列表（如 "navigation"、"settings"、"widgets"）
 * - extra        可扩展附加元数据，如最低核心版本要求、License 信息等
 *
 * 使用场景：
 * - AdminPanelRegistry 注册与索引模块元数据
 * - AdminManager 在 boot 阶段构建导航与权限集合时读取
 * - 插件接入后台时声明自身元数据
 */
final class AdminModuleManifest
{
    /**
     * 构造后台模块元数据清单实例
     *
     * @param string               $identifier   模块唯一标识符
     * @param string               $name         模块可读名称
     * @param string               $description  模块描述
     * @param string               $version      版本号，如 "1.0.0"
     * @param string               $author       作者或维护团队
     * @param string|null          $panelId      挂载面板标识，null 表示默认面板
     * @param int                  $priority     加载优先级，默认 100
     * @param list<string>         $capabilities 支持的扩展能力标识列表
     * @param array<string, mixed> $extra        可扩展附加元数据
     */
    public function __construct(
        public readonly string  $identifier,
        public readonly string  $name,
        public readonly string  $description  = '',
        public readonly string  $version      = '1.0.0',
        public readonly string  $author       = '',
        public readonly ?string $panelId      = null,
        public readonly int     $priority     = 100,
        public readonly array   $capabilities = [],
        public readonly array   $extra        = [],
    ) {}

    /**
     * 从关联数组构建模块元数据清单实例
     *
     * 适用于从配置文件、数据库或插件 manifest.json 构建清单对象。
     *
     * @param  array<string, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            identifier:   (string) ($data['identifier'] ?? ''),
            name:         (string) ($data['name'] ?? ''),
            description:  (string) ($data['description'] ?? ''),
            version:      (string) ($data['version'] ?? '1.0.0'),
            author:       (string) ($data['author'] ?? ''),
            panelId:      isset($data['panel_id']) ? (string) $data['panel_id'] : null,
            priority:     (int)    ($data['priority'] ?? 100),
            capabilities: (array)  ($data['capabilities'] ?? []),
            extra:        (array)  ($data['extra'] ?? []),
        );
    }

    /**
     * 将清单实例转换为关联数组
     *
     * 适用于序列化存储或日志记录。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identifier'   => $this->identifier,
            'name'         => $this->name,
            'description'  => $this->description,
            'version'      => $this->version,
            'author'       => $this->author,
            'panel_id'     => $this->panelId,
            'priority'     => $this->priority,
            'capabilities' => $this->capabilities,
            'extra'        => $this->extra,
        ];
    }

    /**
     * 判断模块是否声明了指定的扩展能力
     *
     * 例如：$manifest->hasCapability('navigation') 用于判断模块是否提供导航注入能力。
     * 可声明的能力标识示例：navigation、settings、widgets、permissions、audit
     *
     * @param  string $capability 扩展能力标识
     * @return bool
     */
    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    /**
     * 返回模块挂载的面板标识，若未指定则使用默认面板标识
     *
     * @param  string $default 默认面板标识，通常为 "admin"
     * @return string
     */
    public function resolvedPanelId(string $default = 'admin'): string
    {
        return $this->panelId ?? $default;
    }
}
