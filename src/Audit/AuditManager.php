<?php

declare(strict_types=1);

namespace DBCore\Audit;

use Throwable;
use Psr\Log\LoggerInterface;
use DBCore\Contracts\AuditLoggerInterface;
use DBCore\Audit\DTOs\AuditRecord;
use DBCore\Audit\Exceptions\AuditWriteException;

/**
 * 审计模块管理器
 *
 * 作为 Audit 模块对外的统一入口，协调一个或多个 AuditLoggerInterface
 * 实现，提供以下能力：
 *
 * - 多通道日志写入：每个通道对应一个 AuditLoggerInterface 实现
 * - 简单日志接口：log()，兼容 AuditLoggerInterface 调用约定
 * - 富对象记录接口：record()，接收 AuditRecord 值对象并分发给所有通道
 * - 动态通道注册：addLogger()，支持插件注入自定义审计通道
 * - 优雅降级：可配置是否在写入失败时静默处理（不中断主业务流程）
 *
 * AuditManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new AuditManager()。
 *
 * 扩展方向：
 * - 注入 QueueAuditLogger 实现异步写入，减少主请求延迟
 * - 注入 ExternalAuditLogger 向审计服务推送日志
 * - 通过 addLogger() 在插件 boot() 阶段注册额外审计通道
 */
class AuditManager
{
    /**
     * 已注册的审计日志通道
     *
     * 键为通道名称，值为对应的 AuditLoggerInterface 实现实例。
     * AuditManager 支持同时向多个通道写入同一条审计记录。
     *
     * @var array<string, AuditLoggerInterface>
     */
    protected array $loggers = [];

    /**
     * 是否在通道写入失败时静默降级（不抛出异常）
     *
     * 启用后：单个通道写入失败时会记录到 PSR 日志，但不中断主业务流程。
     * 禁用后：任意通道写入失败时都会上抛 AuditWriteException。
     * 生产环境建议启用，以避免审计失败影响核心业务。
     */
    protected bool $silentOnFailure;

    /**
     * PSR-3 Logger 实例，用于记录审计写入失败时的降级日志
     *
     * 仅在 silentOnFailure = true 时使用；为 null 时降级失败不输出任何日志。
     */
    protected ?LoggerInterface $fallbackLogger;

    /**
     * 构造审计模块管理器实例
     *
     * @param bool                 $silentOnFailure 写入失败时是否静默降级，默认 true
     * @param LoggerInterface|null $fallbackLogger  降级日志 PSR Logger，可选
     */
    public function __construct(
        bool $silentOnFailure = true,
        ?LoggerInterface $fallbackLogger = null,
    ) {
        $this->silentOnFailure = $silentOnFailure;
        $this->fallbackLogger  = $fallbackLogger;
    }

    /**
     * 注册一个审计日志通道
     *
     * 允许在 ServiceProvider 或插件 boot() 阶段动态注入自定义通道。
     * 同名通道重复注册时，新实例会覆盖旧实例。
     *
     * @param  AuditLoggerInterface $logger  logger 实现实例
     * @param  string               $channel 通道名称，例如 "database"、"queue"
     * @return void
     */
    public function addLogger(AuditLoggerInterface $logger, string $channel = 'database'): void
    {
        $this->loggers[$channel] = $logger;
    }

    /**
     * 获取指定通道的 logger 实例
     *
     * @param  string $channel 通道名称
     * @return AuditLoggerInterface|null 不存在时返回 null
     */
    public function channel(string $channel): ?AuditLoggerInterface
    {
        return $this->loggers[$channel] ?? null;
    }

    /**
     * 返回所有已注册的通道名称列表
     *
     * @return list<string>
     */
    public function channels(): array
    {
        return array_keys($this->loggers);
    }

    /**
     * 简单接口：记录一条审计日志
     *
     * 语义与 AuditLoggerInterface::log() 保持一致。
     * 向所有已注册通道广播写入，单个通道失败按 silentOnFailure 策略处理。
     *
     * @param  string               $action  操作标识，格式：module.resource.operation
     * @param  array<string, mixed> $context 操作上下文，不含敏感字段
     * @return void
     */
    public function log(string $action, array $context = []): void
    {
        foreach ($this->loggers as $channel => $logger) {
            $this->writeToChannel($channel, $logger, $action, $context);
        }
    }

    /**
     * 富对象接口：记录一个 AuditRecord 值对象
     *
     * 自动将 AuditRecord 转换为 context 数组后分发给所有通道。
     * 适合需要携带完整上下文（IP、UserAgent、变更快照等）的审计场景。
     *
     * @param  AuditRecord $record 审计记录值对象
     * @return void
     */
    public function record(AuditRecord $record): void
    {
        // 将 AuditRecord 的字段展开为 context 约定格式，供各 Logger 读取
        $context = $this->buildContextFromRecord($record);

        foreach ($this->loggers as $channel => $logger) {
            $this->writeToChannel($channel, $logger, $record->action, $context);
        }
    }

    /**
     * 从 AuditRecord 构建符合 Context 约定格式的关联数组
     *
     * 将值对象的结构化字段映射为各 Logger 可直接读取的 context 键名。
     *
     * @param  AuditRecord          $record
     * @return array<string, mixed>
     */
    protected function buildContextFromRecord(AuditRecord $record): array
    {
        return [
            'user_id'        => $record->operator,
            'auditable_type' => $record->targetType,
            'auditable_id'   => $record->targetId,
            'old_values'     => $record->oldValues,
            'new_values'     => $record->newValues,
            // 展开 AuditContext 中的客户端标识字段
            'ip_address'     => $record->context?->ipAddress,
            'user_agent'     => $record->context?->userAgent,
            'source'         => $record->context?->source,
        ];
    }

    /**
     * 向指定通道写入审计日志，并按策略处理异常
     *
     * @param  string                $channel 通道名称（仅用于降级日志描述）
     * @param  AuditLoggerInterface  $logger  目标 logger 实例
     * @param  string                $action  操作标识
     * @param  array<string, mixed>  $context 上下文数组
     * @return void
     *
     * @throws AuditWriteException silentOnFailure = false 时，写入失败会上抛
     */
    protected function writeToChannel(
        string $channel,
        AuditLoggerInterface $logger,
        string $action,
        array $context,
    ): void {
        try {
            $logger->log($action, $context);
        } catch (Throwable $e) {
            if (! $this->silentOnFailure) {
                // 非静默模式：将异常包装后上抛，中断调用方流程
                throw $e instanceof AuditWriteException
                    ? $e
                    : new AuditWriteException($action, $e);
            }

            // 静默模式：写入失败不影响主业务，但尝试通过 PSR Logger 记录降级日志
            $this->fallbackLogger?->warning(
                "审计通道 [{$channel}] 写入失败，操作：[{$action}]",
                ['exception' => $e->getMessage()],
            );
        }
    }
}
