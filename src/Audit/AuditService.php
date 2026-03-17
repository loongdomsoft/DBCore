<?php

declare(strict_types=1);

namespace DBCore\Audit;

/**
 * Audit 模块服务类（占位骨架）
 *
 * 负责操作审计日志的统一入口，提供关键操作的记录、
 * 变更快照对比、日志按期自动清理等能力。
 * 支持 'database'（写入 core_audit_logs 表）与 'log'（写入日志文件）两种驱动。
 *
 * 安全规则：日志内容不得记录密码、Token 等敏感字段。
 *
 * @deprecated 此类为占位骨架，功能已由 AuditManager 承担。
 *             在 AuditManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class AuditService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'audit';
    }
}

