<?php

declare(strict_types=1);

namespace DBCore\Audit\DTOs;

use DateTimeImmutable;
use DBCore\Audit\DTOs\AuditContext;

/**
 * 审计记录值对象
 *
 * 以不可变值对象的形式封装一次完整的审计事件快照。
 * 不持有业务语义，仅描述"谁在什么时候对什么对象执行了什么操作"。
 *
 * 字段说明：
 * - action      操作标识，建议格式：module.resource.operation，例如 "core.plugin.enable"
 * - operator    操作者标识，通常为用户 ID；系统自动操作时可传字符串 "system" 或 null
 * - targetType  被操作对象的类型标识（多态），例如模型类全名或业务类型名
 * - targetId    被操作对象的 ID，与 targetType 组合唯一定位目标
 * - context     操作上下文 DTO，携带 IP、UserAgent、来源等环境信息
 * - oldValues   操作前快照（如有），用于变更对比审计
 * - newValues   操作后快照（如有），用于变更对比审计
 * - createdAt   记录创建时间（值对象自身携带，不依赖数据库 timestamps）
 *
 * 安全说明：
 * - oldValues / newValues 严禁包含密码、Token 等敏感字段，调用方需提前脱敏
 */
final class AuditRecord
{
    /**
     * 构造审计记录值对象
     *
     * @param string                    $action     操作标识
     * @param int|string|null           $operator   操作者 ID 或 "system"，null 表示匿名
     * @param string|null               $targetType 被操作对象类型标识
     * @param int|string|null           $targetId   被操作对象 ID
     * @param AuditContext|null         $context    操作上下文信息
     * @param array<string, mixed>|null $oldValues  操作前字段快照
     * @param array<string, mixed>|null $newValues  操作后字段快照
     * @param DateTimeImmutable|null    $createdAt  记录时间，null 时自动取当前时间
     */
    public function __construct(
        public readonly string               $action,
        public readonly int|string|null      $operator   = null,
        public readonly ?string              $targetType = null,
        public readonly int|string|null      $targetId   = null,
        public readonly ?AuditContext        $context    = null,
        public readonly ?array               $oldValues  = null,
        public readonly ?array               $newValues  = null,
        public readonly ?DateTimeImmutable   $createdAt  = null,
    ) {}

    /**
     * 从关联数组构建 AuditRecord 实例（工厂方法）
     *
     * 适用于从队列消息体、持久化记录中还原审计对象的场景。
     *
     * @param  array<string, mixed> $data 审计记录关联数组
     * @return static
     */
    public static function fromArray(array $data): static
    {
        // 若 data 中包含 context 子数组，则构建 AuditContext 实例
        $context = null;
        if (isset($data['context']) && is_array($data['context'])) {
            $context = new AuditContext(
                ipAddress: $data['context']['ip_address'] ?? null,
                userAgent: $data['context']['user_agent'] ?? null,
                source:    $data['context']['source'] ?? null,
                extra:     $data['context']['extra'] ?? [],
            );
        }

        // 创建时间：优先使用传入字符串解析，否则使用当前时间
        $createdAt = isset($data['created_at'])
            ? new DateTimeImmutable($data['created_at'])
            : new DateTimeImmutable();

        return new static(
            action:     (string) ($data['action'] ?? ''),
            operator:   $data['operator'] ?? null,
            targetType: isset($data['target_type']) ? (string) $data['target_type'] : null,
            targetId:   $data['target_id'] ?? null,
            context:    $context,
            oldValues:  isset($data['old_values']) && is_array($data['old_values'])
                            ? $data['old_values'] : null,
            newValues:  isset($data['new_values']) && is_array($data['new_values'])
                            ? $data['new_values'] : null,
            createdAt:  $createdAt,
        );
    }

    /**
     * 将审计记录序列化为关联数组
     *
     * 适用于写入队列、JSON 存储或调试输出等场景。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'action'      => $this->action,
            'operator'    => $this->operator,
            'target_type' => $this->targetType,
            'target_id'   => $this->targetId,
            'context'     => $this->context?->toArray(),
            'old_values'  => $this->oldValues,
            'new_values'  => $this->newValues,
            'created_at'  => $this->resolvedCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 返回记录时间，未显式设置时取当前时间
     *
     * @return DateTimeImmutable
     */
    public function resolvedCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt ?? new DateTimeImmutable();
    }
}
