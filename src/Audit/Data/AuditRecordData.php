<?php

declare(strict_types=1);

namespace DBCore\Audit\Data;

/**
 * 审计记录数据对象
 *
 * 表示一条标准审计记录，作为平台统一审计出口的轻量数据载体。
 * 保持平台层通用，不混入业务字段。
 *
 * 字段说明：
 * - module      模块标识，如 plugin、setting、admin
 * - action      操作标识，如 enable、update、delete
 * - targetType  被操作对象类型（多态），如 Plugin、Setting
 * - targetId    被操作对象 ID
 * - operator    操作者信息，如 ['id' => 1, 'type' => 'user']
 * - context     操作上下文，如 ip_address、user_agent、source
 * - metadata    附加元数据，如 old_values、new_values
 * - occurredAt  发生时间，ISO 8601 字符串，null 表示当前时间
 */
final class AuditRecordData
{
    public function __construct(
        private readonly string $module,
        private readonly string $action,
        private readonly ?string $targetType = null,
        private readonly string|int|null $targetId = null,
        private readonly array $operator = [],
        private readonly array $context = [],
        private readonly array $metadata = [],
        private readonly ?string $occurredAt = null,
    ) {}

    /**
     * 获取模块标识
     */
    public function getModule(): string
    {
        return $this->module;
    }

    /**
     * 获取操作标识
     */
    public function getAction(): string
    {
        return $this->action;
    }

    /**
     * 获取被操作对象类型
     */
    public function getTargetType(): ?string
    {
        return $this->targetType;
    }

    /**
     * 获取被操作对象 ID
     */
    public function getTargetId(): string|int|null
    {
        return $this->targetId;
    }

    /**
     * 获取操作者信息
     *
     * @return array<string, mixed>
     */
    public function getOperator(): array
    {
        return $this->operator;
    }

    /**
     * 获取操作上下文
     *
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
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
     * 获取发生时间（ISO 8601 字符串）
     */
    public function getOccurredAt(): ?string
    {
        return $this->occurredAt;
    }

    /**
     * 序列化为关联数组
     *
     * 适用于持久化、日志记录或 API 输出。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'module'     => $this->module,
            'action'     => $this->action,
            'target_type' => $this->targetType,
            'target_id'  => $this->targetId,
            'operator'   => $this->operator,
            'context'    => $this->context,
            'metadata'   => $this->metadata,
            'occurred_at' => $this->occurredAt,
        ];
    }

    /**
     * 从关联数组构建实例
     *
     * @param  array<string, mixed> $data
     */
    public static function fromArray(array $data): static
    {
        return new static(
            module:     (string) ($data['module'] ?? ''),
            action:     (string) ($data['action'] ?? ''),
            targetType: isset($data['target_type']) ? (string) $data['target_type'] : null,
            targetId:   $data['target_id'] ?? null,
            operator:   isset($data['operator']) && is_array($data['operator']) ? $data['operator'] : [],
            context:    isset($data['context']) && is_array($data['context']) ? $data['context'] : [],
            metadata:   isset($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : [],
            occurredAt: isset($data['occurred_at']) ? (string) $data['occurred_at'] : null,
        );
    }
}
