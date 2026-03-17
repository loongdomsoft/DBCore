<?php

declare(strict_types=1);

namespace DBCore\Audit\Loggers;

use Throwable;
use DBCore\Contracts\AuditLoggerInterface;
use DBCore\Audit\Models\AuditLog;
use DBCore\Audit\Exceptions\AuditWriteException;

/**
 * 数据库审计日志记录器
 *
 * 实现 AuditLoggerInterface，将审计日志持久化写入 core_audit_logs 表。
 * 通过从 $context 数组中提取约定键名来填充表字段，
 * 未识别的键名将被安全忽略，不会导致写入错误。
 *
 * Context 数组约定键名（与 core_audit_logs 表字段对应）：
 * - user_id        操作用户 ID
 * - auditable_type 被操作对象类型
 * - auditable_id   被操作对象 ID
 * - old_values     操作前快照（array）
 * - new_values     操作后快照（array）
 * - ip_address     客户端 IP
 * - user_agent     客户端 User-Agent
 *
 * 设计说明：
 * - 当前为第一阶段基础占位实现，只做模型写入，不做重试或降级
 * - 写入异常统一包装为 AuditWriteException 后上抛，由 AuditManager 决策处理策略
 * - 未来可扩展批量写入、异步队列写入等优化策略
 */
class DatabaseAuditLogger implements AuditLoggerInterface
{
    /**
     * 审计日志 Eloquent 模型类名
     *
     * 通过构造函数注入，便于测试时替换为 mock 实现。
     *
     * @var class-string<AuditLog>
     */
    protected string $modelClass;

    /**
     * 构造数据库审计日志记录器
     *
     * @param class-string<AuditLog> $modelClass Eloquent 模型类名，默认 AuditLog::class
     */
    public function __construct(string $modelClass = AuditLog::class)
    {
        $this->modelClass = $modelClass;
    }

    /**
     * 将一条审计记录写入数据库
     *
     * 从 $context 中按约定键名提取字段值并映射到表列，
     * 无法识别的字段将被安全忽略。
     *
     * @param  string               $action  操作标识，格式：module.resource.operation
     * @param  array<string, mixed> $context 操作上下文，含可选的用户信息、对象信息等
     *
     * @throws AuditWriteException 写入失败时抛出
     */
    public function log(string $action, array $context = []): void
    {
        try {
            // 从 context 中按约定键提取数据库列映射，忽略未知键
            $attributes = $this->mapContextToAttributes($action, $context);

            // 通过模型类写入，利用 Eloquent 的 fillable 保护防止列注入
            ($this->modelClass)::create($attributes);
        } catch (Throwable $e) {
            // 捕获所有底层异常，统一包装为领域异常向上暴露
            throw new AuditWriteException($action, $e);
        }
    }

    /**
     * 将 context 数组映射为数据库列属性数组
     *
     * 仅提取 core_audit_logs 表中存在的列所对应的键，
     * 避免向 Eloquent create() 传递无效字段。
     *
     * @param  string               $action  操作标识
     * @param  array<string, mixed> $context 上下文数组
     * @return array<string, mixed>
     */
    protected function mapContextToAttributes(string $action, array $context): array
    {
        return [
            'action'         => $action,
            // 从 context 提取用户 ID，允许为 null（系统自动操作）
            'user_id'        => $context['user_id'] ?? null,
            // 多态目标对象类型与 ID
            'auditable_type' => $context['auditable_type'] ?? null,
            'auditable_id'   => $context['auditable_id'] ?? null,
            // 变更快照，只接受数组类型，防止写入非结构化数据
            'old_values'     => isset($context['old_values']) && is_array($context['old_values'])
                                    ? $context['old_values'] : null,
            'new_values'     => isset($context['new_values']) && is_array($context['new_values'])
                                    ? $context['new_values'] : null,
            // 客户端标识信息
            'ip_address'     => isset($context['ip_address'])
                                    ? substr((string) $context['ip_address'], 0, 45) : null,
            'user_agent'     => isset($context['user_agent'])
                                    ? substr((string) $context['user_agent'], 0, 512) : null,
        ];
    }
}
