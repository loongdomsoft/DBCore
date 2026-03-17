<?php

namespace DBCore\Contracts;

/**
 * 审计日志记录契约接口
 *
 * 定义 DBCore Audit 模块对外暴露的日志写入标准契约。
 * 调用方只依赖本接口，不感知底层存储驱动（database / log），
 * 便于在测试环境中替换为 NullAuditLogger 等空实现。
 *
 * 安全规则：实现类不得在 $context 中记录密码、
 * Token、密钥等敏感字段，调用方在传入前应主动脱敏。
 */
interface AuditLoggerInterface
{
    /**
     * 记录一条审计日志
     *
     * $action 应采用 "module.resource.operation" 格式，
     * 例如 "core.setting.update"、"core.plugin.enable"，
     * 保持可读性的同时便于过滤与统计。
     *
     * $context 可携带操作的上下文快照，例如变更前后的字段值，
     * 但严禁包含任何敏感信息（密码、Token、密钥等）。
     *
     * @param  string               $action  操作标识，格式建议：module.resource.operation
     * @param  array<string, mixed> $context 操作上下文，不含敏感字段
     */
    public function log(string $action, array $context = []): void;
}
