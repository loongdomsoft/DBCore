<?php

declare(strict_types=1);

namespace DBCore\Audit\Contracts;

use DBCore\Audit\Data\AuditRecordData;
use DBCore\Support\Results\OperationResult;

/**
 * 审计管理器契约
 *
 * 定义平台统一审计写入入口，供 Plugin、Setting、Admin 等模块记录关键操作。
 * 不负责业务系统审计策略本身，不负责复杂报表分析。
 */
interface AuditManagerInterface
{
    /**
     * 记录一条审计记录
     *
     * 直接写入 AuditRecordData 对象。
     */
    public function record(AuditRecordData $record): OperationResult;

    /**
     * 快速记录动作（便捷方法）
     *
     * 根据参数构建 AuditRecordData 并写入。
     *
     * @param  string               $module     模块标识
     * @param  string               $action     操作标识
     * @param  string|null          $targetType 被操作对象类型
     * @param  string|int|null      $targetId   被操作对象 ID
     * @param  array<string, mixed> $operator   操作者信息
     * @param  array<string, mixed> $context    操作上下文
     * @param  array<string, mixed> $metadata   附加元数据
     */
    public function recordAction(
        string $module,
        string $action,
        ?string $targetType = null,
        string|int|null $targetId = null,
        array $operator = [],
        array $context = [],
        array $metadata = [],
    ): OperationResult;

    /**
     * 查询审计记录列表
     *
     * 为 Admin 审计列表页提供数据来源，不做复杂搜索。
     *
     * @param  array<string, mixed> $filters 过滤条件
     * @return array<AuditRecordData>
     */
    public function all(array $filters = []): array;
}
