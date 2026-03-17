<?php

declare(strict_types=1);

namespace DBCore\Setting\DTOs;

/**
 * 配置项数据传输对象
 *
 * 以不可变值对象的形式承载单条配置项的完整数据，
 * 用于在 Repository、Manager、Service 等层之间安全传递，
 * 避免直接暴露 Eloquent 模型给上层。
 *
 * 字段说明：
 * - key         配置键名，在同一 group 内唯一
 * - value       配置值，已完成反序列化，直接可用
 * - group       所属分组，默认为 "general"
 * - autoload    是否在应用启动时自动预加载，适合高频读取的全局配置
 * - isEncrypted 存储层是否启用加密，读取时已自动解密
 * - createdAt   记录创建时间，可为 null（从非数据库来源构建时）
 * - updatedAt   记录最后更新时间，可为 null
 *
 * 设计原则：
 * - 纯数据容器，不包含任何业务逻辑
 * - 所有属性通过构造函数注入，创建后不可变
 * - 支持从数组快速构建，便于测试与序列化场景使用
 */
class SettingItem
{
    /**
     * 构造配置项 DTO 实例
     *
     * @param string      $key         配置键名
     * @param mixed       $value       配置值（已反序列化）
     * @param string      $group       所属分组标识，默认 general
     * @param bool        $autoload    是否自动预加载
     * @param bool        $isEncrypted 存储层是否加密
     * @param string|null $createdAt   创建时间（ISO 8601 字符串）
     * @param string|null $updatedAt   最后更新时间（ISO 8601 字符串）
     */
    public function __construct(
        public readonly string  $key,
        public readonly mixed   $value,
        public readonly string  $group       = 'general',
        public readonly bool    $autoload    = false,
        public readonly bool    $isEncrypted = false,
        public readonly ?string $createdAt   = null,
        public readonly ?string $updatedAt   = null,
    ) {}

    /**
     * 从关联数组构建 SettingItem 实例
     *
     * 便于在测试或从外部数据源（如 JSON 文件）构建 DTO 时使用。
     *
     * @param  array<string, mixed> $data 包含 key、value 等字段的关联数组
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            key:         (string) ($data['key'] ?? ''),
            value:       $data['value'] ?? null,
            group:       (string) ($data['group'] ?? 'general'),
            autoload:    (bool)   ($data['autoload'] ?? false),
            isEncrypted: (bool)   ($data['is_encrypted'] ?? false),
            createdAt:   isset($data['created_at']) ? (string) $data['created_at'] : null,
            updatedAt:   isset($data['updated_at']) ? (string) $data['updated_at'] : null,
        );
    }

    /**
     * 以数组形式返回配置项快照
     *
     * 适用于日志记录、JSON 序列化、调试输出等场景。
     * 注意：加密字段的值不应出现在日志中，调用方需自行处理脱敏。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key'          => $this->key,
            'value'        => $this->value,
            'group'        => $this->group,
            'autoload'     => $this->autoload,
            'is_encrypted' => $this->isEncrypted,
            'created_at'   => $this->createdAt,
            'updated_at'   => $this->updatedAt,
        ];
    }

    /**
     * 派生一个携带新值的 SettingItem 副本
     *
     * 原实例保持不变，遵循不可变值对象设计。
     */
    public function withValue(mixed $value): static
    {
        return new static(
            key:         $this->key,
            value:       $value,
            group:       $this->group,
            autoload:    $this->autoload,
            isEncrypted: $this->isEncrypted,
            createdAt:   $this->createdAt,
            updatedAt:   $this->updatedAt,
        );
    }
}
