<?php

declare(strict_types=1);

namespace DBCore\Audit\Repositories;

use DBCore\Audit\Contracts\AuditRepositoryInterface;
use DBCore\Audit\Data\AuditRecordData;
use DBCore\Audit\Models\AuditLog;

/**
 * 数据库审计仓储实现
 *
 * 将 AuditRecordData 持久化到 core_audit_logs 表。
 * 映射规则：
 * - action 列存储 "module.action"
 * - auditable_type = targetType
 * - auditable_id = targetId
 * - user_id = operator['id'] ?? null
 * - old_values = metadata['old_values'] ?? null
 * - new_values = metadata['new_values'] ?? null
 * - ip_address = context['ip_address'] ?? null
 * - user_agent = context['user_agent'] ?? null
 */
class DatabaseAuditRepository implements AuditRepositoryInterface
{
    public function __construct(
        protected string $modelClass = AuditLog::class,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function create(AuditRecordData $record): AuditRecordData
    {
        $attributes = $this->mapToAttributes($record);

        /** @var AuditLog $model */
        $model = ($this->modelClass)::create($attributes);

        return $this->modelToRecordData($model);
    }

    /**
     * {@inheritdoc}
     */
    public function all(array $filters = []): array
    {
        $query = ($this->modelClass)::query();

        if (isset($filters['module'])) {
            $query->where('action', 'like', (string) $filters['module'] . '.%');
        }
        if (isset($filters['action'])) {
            $query->where('action', 'like', '%.' . (string) $filters['action']);
        }
        if (isset($filters['target_type'])) {
            $query->where('auditable_type', $filters['target_type']);
        }
        if (isset($filters['target_id'])) {
            $query->where('auditable_id', $filters['target_id']);
        }
        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        $limit = $filters['limit'] ?? 50;
        $query->orderByDesc('created_at')->limit((int) $limit);

        $models = $query->get();

        return $models->map(fn (AuditLog $m) => $this->modelToRecordData($m))->all();
    }

    /**
     * 将 AuditRecordData 映射为数据库列属性
     *
     * @return array<string, mixed>
     */
    protected function mapToAttributes(AuditRecordData $record): array
    {
        $action = $record->getModule() !== ''
            ? $record->getModule() . '.' . $record->getAction()
            : $record->getAction();

        $operator = $record->getOperator();
        $userId   = isset($operator['id']) ? (int) $operator['id'] : null;

        $context  = $record->getContext();
        $metadata = $record->getMetadata();

        return [
            'action'         => substr($action, 0, 128),
            'user_id'        => $userId,
            'auditable_type' => $record->getTargetType() !== null
                ? substr($record->getTargetType(), 0, 128) : null,
            'auditable_id'   => $record->getTargetId(),
            'old_values'     => $metadata['old_values'] ?? null,
            'new_values'     => $metadata['new_values'] ?? null,
            'ip_address'     => isset($context['ip_address'])
                ? substr((string) $context['ip_address'], 0, 45) : null,
            'user_agent'     => isset($context['user_agent'])
                ? substr((string) $context['user_agent'], 0, 512) : null,
        ];
    }

    /**
     * 将 Eloquent 模型转换为 AuditRecordData
     */
    protected function modelToRecordData(AuditLog $model): AuditRecordData
    {
        $actionParts = explode('.', $model->action, 2);
        $module      = $actionParts[0] ?? '';
        $action      = $actionParts[1] ?? $model->action;

        $operator = $model->user_id !== null ? ['id' => $model->user_id] : [];

        $context = array_filter([
            'ip_address' => $model->ip_address,
            'user_agent' => $model->user_agent,
        ]);

        $metadata = array_filter([
            'old_values' => $model->old_values,
            'new_values' => $model->new_values,
        ]);

        return new AuditRecordData(
            module:     $module,
            action:     $action,
            targetType: $model->auditable_type,
            targetId:   $model->auditable_id,
            operator:   $operator,
            context:    $context,
            metadata:   $metadata,
            occurredAt: $model->created_at?->format(\DateTimeInterface::ATOM),
        );
    }
}
