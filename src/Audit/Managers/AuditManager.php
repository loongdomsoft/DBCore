<?php

declare(strict_types=1);

namespace DBCore\Audit\Managers;

use DBCore\Audit\Contracts\AuditManagerInterface;
use DBCore\Audit\Contracts\AuditRepositoryInterface;
use DBCore\Audit\Data\AuditRecordData;
use DBCore\Support\Results\OperationResult;

/**
 * 审计管理器
 *
 * 作为平台统一审计写入入口，将平台动作整理为 AuditRecordData 并写入仓储。
 * 供 Plugin、Setting、Admin 等模块记录关键操作。
 *
 * 不负责复杂查询、BI 报表、业务系统审计策略。
 */
class AuditManager implements AuditManagerInterface
{
    public function __construct(
        protected AuditRepositoryInterface $repository,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function record(AuditRecordData $record): OperationResult
    {
        try {
            $persisted = $this->repository->create($record);

            return OperationResult::success(
                '审计记录已写入。',
                $persisted->toArray(),
            );
        } catch (\Throwable $e) {
            return OperationResult::failure(
                '审计记录写入失败：' . $e->getMessage(),
                ['exception' => $e::class],
                ['original' => $e->getMessage()],
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function recordAction(
        string $module,
        string $action,
        ?string $targetType = null,
        string|int|null $targetId = null,
        array $operator = [],
        array $context = [],
        array $metadata = [],
    ): OperationResult {
        $record = new AuditRecordData(
            module:     $module,
            action:     $action,
            targetType: $targetType,
            targetId:   $targetId,
            operator:   $operator,
            context:    $context,
            metadata:   $metadata,
            occurredAt: null,
        );

        return $this->record($record);
    }

    /**
     * {@inheritdoc}
     */
    public function all(array $filters = []): array
    {
        return $this->repository->all($filters);
    }
}
