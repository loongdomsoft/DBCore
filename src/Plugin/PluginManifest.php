<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Plugin\Enums\PluginStatus;

/**
 * 插件清单值对象
 *
 * 以不可变值对象的形式承载某个插件的完整元数据，
 * 包括标识符、名称、版本、作者、描述、依赖声明及当前状态。
 *
 * PluginManifest 在以下场景中使用：
 * - 插件发现阶段：从 composer.json / manifest.json 解析构建
 * - 插件注册阶段：写入 PluginRegistry
 * - 插件查询阶段：由 PluginManager 返回给调用方
 *
 * 设计原则：
 * - 纯数据容器，不承载任何插件执行逻辑
 * - 所有属性只读，状态变更通过 with*() 方法派生新实例
 * - 与具体插件入口类（PluginInterface 实现）解耦，可独立序列化
 */
class PluginManifest
{
    /**
     * 构造插件清单实例
     *
     * @param string       $identifier  插件唯一标识符，建议格式 vendor/plugin-name
     * @param string       $name        插件可读名称
     * @param string       $version     版本号，遵循 SemVer 规范，例如 "1.0.0"
     * @param string       $description 插件简要描述
     * @param string       $author      插件作者名称或组织
     * @param string       $entryClass  插件入口类全限定名，必须实现 PluginInterface
     * @param list<string> $dependencies 依赖的其他插件标识符列表
     * @param PluginStatus $status      插件当前状态
     * @param array<string, mixed> $extra 可扩展的附加元数据，如最低核心版本要求
     */
    public function __construct(
        public readonly string       $identifier,
        public readonly string       $name,
        public readonly string       $version,
        public readonly string       $description,
        public readonly string       $author,
        public readonly string       $entryClass,
        public readonly array        $dependencies = [],
        public readonly PluginStatus $status       = PluginStatus::Installed,
        public readonly array        $extra        = [],
    ) {}

    /**
     * 从关联数组构建 PluginManifest 实例
     *
     * 适用于从 manifest.json、数据库 meta 列或测试 fixture 构建清单对象。
     *
     * @param  array<string, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        // 将数据库存储的 status 字符串转换为枚举，找不到时默认 Installed
        $status = PluginStatus::tryFrom((string) ($data['status'] ?? '')) ?? PluginStatus::Installed;

        return new static(
            identifier:   (string) ($data['identifier'] ?? ''),
            name:         (string) ($data['name'] ?? ''),
            version:      (string) ($data['version'] ?? '0.0.0'),
            description:  (string) ($data['description'] ?? ''),
            author:       (string) ($data['author'] ?? ''),
            entryClass:   (string) ($data['entry_class'] ?? ''),
            dependencies: (array)  ($data['dependencies'] ?? []),
            status:       $status,
            extra:        (array)  ($data['extra'] ?? []),
        );
    }

    /**
     * 判断插件是否处于活跃（已启用）状态
     */
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /**
     * 判断当前插件是否有依赖声明
     */
    public function hasDependencies(): bool
    {
        return ! empty($this->dependencies);
    }

    /**
     * 派生一个携带新状态的插件清单副本
     *
     * 原实例保持不变，遵循不可变值对象设计。
     */
    public function withStatus(PluginStatus $status): static
    {
        return new static(
            identifier:   $this->identifier,
            name:         $this->name,
            version:      $this->version,
            description:  $this->description,
            author:       $this->author,
            entryClass:   $this->entryClass,
            dependencies: $this->dependencies,
            status:       $status,
            extra:        $this->extra,
        );
    }

    /**
     * 派生一个携带新版本号的插件清单副本
     *
     * 升级流程中用于更新版本号记录，原实例保持不变。
     */
    public function withVersion(string $version): static
    {
        return new static(
            identifier:   $this->identifier,
            name:         $this->name,
            version:      $version,
            description:  $this->description,
            author:       $this->author,
            entryClass:   $this->entryClass,
            dependencies: $this->dependencies,
            status:       $this->status,
            extra:        $this->extra,
        );
    }

    /**
     * 以数组形式返回清单快照
     *
     * 适用于序列化为 JSON、写入数据库 meta 列或调试输出。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'identifier'   => $this->identifier,
            'name'         => $this->name,
            'version'      => $this->version,
            'description'  => $this->description,
            'author'       => $this->author,
            'entry_class'  => $this->entryClass,
            'dependencies' => $this->dependencies,
            'status'       => $this->status->value,
            'extra'        => $this->extra,
        ];
    }
}
