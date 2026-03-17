<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Audit\Traits;

use Loongdomsoft\DBCore\Audit\Contracts\AuditLogContract;

/**
 * 可审计 Trait
 *
 * 模型混入此 Trait 后，可自动或手动记录操作审计日志。
 */
trait Auditable
{
    /**
     * 手动记录一条审计日志
     *
     * @param string               $event   事件名称
     * @param array<string, mixed> $context 附加上下文
     */
    public function audit(string $event, array $context = []): void
    {
        app(AuditLogContract::class)->log(
            event: $event,
            target: $this,
            context: $context,
        );
    }

    /**
     * 获取模型审计日志查询
     *
     * @return iterable<mixed>
     */
    public function auditLogs(): iterable
    {
        return app(AuditLogContract::class)->query([
            'target_type' => static::class,
            'target_id'   => $this->getKey(),
        ]);
    }
}
