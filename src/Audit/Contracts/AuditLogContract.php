<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Audit\Contracts;

/**
 * 审计日志契约
 *
 * 定义审计日志记录的基础能力。
 */
interface AuditLogContract
{
    /**
     * 记录一条审计日志
     *
     * @param string               $event   事件名称
     * @param mixed                $subject 操作主体（通常为用户）
     * @param mixed                $target  操作目标（可为 null）
     * @param array<string, mixed> $context 附加上下文数据
     */
    public function log(
        string $event,
        mixed $subject = null,
        mixed $target = null,
        array $context = [],
    ): void;

    /**
     * 根据条件查询审计日志
     *
     * @param array<string, mixed> $filters 过滤条件
     * @return iterable<mixed>
     */
    public function query(array $filters = []): iterable;
}
