<?php

declare(strict_types=1);

namespace DBCore\Audit\Contracts;

use DBCore\Audit\Data\AuditRecordData;

/**
 * 审计仓储契约
 *
 * 定义审计记录的持久化与查询标准，实现类可对接数据库、队列或外部审计服务。
 * 调用方只依赖本接口，便于测试时替换为 InMemoryAuditRepository。
 */
interface AuditRepositoryInterface
{
    /**
     * 创建一条审计记录
     *
     * @return AuditRecordData 返回持久化后的记录（含可能生成的 id 等）
     */
    public function create(AuditRecordData $record): AuditRecordData;

    /**
     * 查询审计记录列表
     *
     * 最小查询能力，支持简单过滤。不扩展复杂 DSL。
     *
     * @param  array<string, mixed> $filters 过滤条件，如 ['module' => 'plugin']
     * @return array<AuditRecordData>
     */
    public function all(array $filters = []): array;
}
