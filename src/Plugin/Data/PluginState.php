<?php

declare(strict_types=1);

namespace DBCore\Plugin\Data;

use DBCore\Plugin\Enums\PluginStatus;

/**
 * 插件运行状态数据对象
 *
 * 承载插件在持久化存储（数据库）中的状态记录。
 * 与 PluginManifest（文件系统发现元数据）分离，各自职责明确：
 * - PluginManifest：插件"是什么"（标识、版本、依赖、入口类）
 * - PluginState：插件"处于什么状态"（安装状态、时间戳、额外数据）
 *
 * 设计原则：
 * - 轻量不可变值对象，所有属性只读
 * - 时间字段使用字符串（ISO 8601 格式），避免引入日期抽象复杂度
 * - withStatus() 派生新实例，符合不可变设计
 */
class PluginState
{
    /**
     * 构造插件状态实例
     *
     * @param string               $name        插件唯一标识符，对应 PluginManifest::$identifier
     * @param PluginStatus         $status      当前状态
     * @param string|null          $version     已安装的版本号
     * @param string|null          $installedAt 安装时间（ISO 8601 格式，如 2026-03-18T00:00:00+00:00）
     * @param string|null          $enabledAt   最近一次启用时间
     * @param array<string, mixed> $extra       扩展字段，用于透传额外状态数据
     */
    public function __construct(
        protected readonly string       $name,
        protected readonly PluginStatus $status,
        protected readonly ?string      $version     = null,
        protected readonly ?string      $installedAt = null,
        protected readonly ?string      $enabledAt   = null,
        protected readonly array        $extra       = [],
    ) {}

    /**
     * 从关联数组构建 PluginState 实例
     *
     * 适用于从数据库记录或序列化数据恢复状态对象。
     *
     * @param  array<string, mixed> $data
     */
    public static function fromArray(array $data): static
    {
        // 无法解析的状态默认为 Installed，防止脏数据导致空指针
        $status = PluginStatus::tryFrom((string) ($data['status'] ?? '')) ?? PluginStatus::Installed;

        return new static(
            name:        (string) ($data['name'] ?? ''),
            status:      $status,
            version:     isset($data['version']) ? (string) $data['version'] : null,
            installedAt: isset($data['installed_at']) ? (string) $data['installed_at'] : null,
            enabledAt:   isset($data['enabled_at']) ? (string) $data['enabled_at'] : null,
            extra:       (array) ($data['extra'] ?? []),
        );
    }

    /**
     * 返回插件唯一标识符
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 返回当前状态标识字符串
     */
    public function getStatus(): string
    {
        return $this->status->value;
    }

    /**
     * 返回当前状态枚举实例
     */
    public function getStatusEnum(): PluginStatus
    {
        return $this->status;
    }

    /**
     * 返回已安装的版本号，未安装时为 null
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * 返回安装时间字符串，未安装时为 null
     */
    public function getInstalledAt(): ?string
    {
        return $this->installedAt;
    }

    /**
     * 返回最近一次启用时间字符串，未启用过则为 null
     */
    public function getEnabledAt(): ?string
    {
        return $this->enabledAt;
    }

    /**
     * 返回扩展字段数组
     *
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return $this->extra;
    }

    /**
     * 判断插件是否处于已安装（含已启用、已禁用）状态
     *
     * Installed / Enabled / Disabled 均视为"安装过"，Uninstalled 不是。
     */
    public function isInstalled(): bool
    {
        return in_array($this->status, [
            PluginStatus::Installed,
            PluginStatus::Enabled,
            PluginStatus::Disabled,
        ], strict: true);
    }

    /**
     * 判断插件是否处于已启用状态
     */
    public function isEnabled(): bool
    {
        return $this->status === PluginStatus::Enabled;
    }

    /**
     * 派生一个携带新状态的 PluginState 副本
     *
     * 原实例保持不变，遵循不可变值对象设计。
     */
    public function withStatus(PluginStatus $status): static
    {
        return new static(
            name:        $this->name,
            status:      $status,
            version:     $this->version,
            installedAt: $this->installedAt,
            enabledAt:   $this->enabledAt,
            extra:       $this->extra,
        );
    }

    /**
     * 以数组形式返回完整状态快照，适用于持久化或日志记录
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'         => $this->name,
            'status'       => $this->status->value,
            'version'      => $this->version,
            'installed_at' => $this->installedAt,
            'enabled_at'   => $this->enabledAt,
            'extra'        => $this->extra,
        ];
    }
}
