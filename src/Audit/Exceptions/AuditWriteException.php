<?php

declare(strict_types=1);

namespace DBCore\Audit\Exceptions;

use RuntimeException;

/**
 * 审计日志写入失败异常
 *
 * 当审计日志向底层存储（数据库、消息队列、外部服务等）写入失败时，
 * 由对应的 Logger 实现类抛出本异常。
 *
 * 常见触发场景：
 * - DatabaseAuditLogger 写入 core_audit_logs 表时数据库连接断开
 * - 外部日志通道写入超时或返回错误
 *
 * 设计说明：
 * - 调用方（AuditManager）应捕获本异常，决策是否降级处理或上报告警
 * - 审计失败不应中断主业务流程，由 AuditManager 决定是否静默降级
 *
 * 继承 RuntimeException，属于非受检异常。
 */
class AuditWriteException extends RuntimeException
{
    /**
     * 写入失败时对应的操作标识
     */
    protected string $action;

    /**
     * 构造审计写入失败异常
     *
     * @param string          $action   写入失败的操作标识
     * @param \Throwable|null $previous 底层驱动抛出的原始异常
     */
    public function __construct(string $action, ?\Throwable $previous = null)
    {
        $this->action = $action;

        parent::__construct(
            message:  "审计日志写入失败，操作标识：[{$action}]。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回写入失败时的操作标识
     */
    public function getAction(): string
    {
        return $this->action;
    }
}
