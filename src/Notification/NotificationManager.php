<?php

declare(strict_types=1);

namespace DBCore\Notification;

use Throwable;
use Psr\Log\LoggerInterface;
use DBCore\Contracts\NotificationChannelInterface;
use DBCore\Notification\DTOs\NotificationMessage;
use DBCore\Notification\Exceptions\NotificationSendException;

/**
 * 通知模块管理器
 *
 * 作为 Notification 模块对外的统一入口，协调一个或多个 NotificationChannelInterface
 * 实现，提供以下能力：
 *
 * - 多频道注册管理：通过 addChannel() 动态注册通知频道
 * - 单频道发送：send()，按 NotificationMessage::channel 路由到对应频道
 * - 指定频道发送：sendVia()，显式指定要投递的频道列表（覆盖 message 中的配置）
 * - 优雅降级：可配置 silentOnFailure，在写入失败时不中断主业务流程
 *
 * NotificationManager 通常由 DBCoreServiceProvider 以单例形式绑定到 IoC 容器，
 * 其他模块通过依赖注入获取实例，不应直接 new NotificationManager()。
 *
 * 扩展方向：
 * - 注入 QueueNotificationChannel 实现异步发送，减少主请求延迟
 * - 注入自定义频道（邮件、短信等）后通过 sendVia() 多播
 * - 插件在其 boot() 阶段通过 addChannel() 注册专属通知频道
 */
class NotificationManager
{
    /**
     * 已注册的通知频道集合
     *
     * 键为频道名称（如 "database"），值为对应 NotificationChannelInterface 实现实例。
     *
     * @var array<string, NotificationChannelInterface>
     */
    protected array $channels = [];

    /**
     * 是否在频道发送失败时静默降级（不抛出异常）
     *
     * 启用后：单个频道发送失败会记录到 PSR 日志，但不中断主业务流程。
     * 禁用后：任意频道发送失败时都会上抛 NotificationSendException。
     * 生产环境建议启用，以避免通知失败影响核心业务。
     */
    protected bool $silentOnFailure;

    /**
     * PSR-3 Logger 实例，用于记录发送失败时的降级日志
     *
     * 仅在 silentOnFailure = true 时使用；为 null 时降级失败不输出任何日志。
     */
    protected ?LoggerInterface $fallbackLogger;

    /**
     * 构造通知模块管理器实例
     *
     * @param bool                 $silentOnFailure 发送失败时是否静默降级，默认 true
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
     * 注册一个通知频道
     *
     * 允许在 ServiceProvider 或插件 boot() 阶段动态注入自定义频道。
     * 同名频道重复注册时，新实例会覆盖旧实例。
     *
     * @param  NotificationChannelInterface $channel 频道实现实例
     * @param  string                       $name    频道名称，例如 "database"、"mail"
     * @return void
     */
    public function addChannel(NotificationChannelInterface $channel, string $name): void
    {
        $this->channels[$name] = $channel;
    }

    /**
     * 获取指定名称的频道实例
     *
     * @param  string $name 频道名称
     * @return NotificationChannelInterface|null 不存在时返回 null
     */
    public function channel(string $name): ?NotificationChannelInterface
    {
        return $this->channels[$name] ?? null;
    }

    /**
     * 返回所有已注册的频道名称列表
     *
     * @return list<string>
     */
    public function channels(): array
    {
        return array_keys($this->channels);
    }

    /**
     * 发送通知（按消息中指定的频道路由）
     *
     * 从 NotificationMessage::channel 读取目标频道名称，
     * 若该频道已注册则投递；未注册时按 silentOnFailure 策略决定是否报错。
     *
     * @param  mixed               $notifiable 通知接收者
     * @param  NotificationMessage $message    通知消息值对象
     * @return void
     */
    public function send(mixed $notifiable, NotificationMessage $message): void
    {
        // 按 message 中指定的频道名路由
        $channelName = $message->channel;

        if (! isset($this->channels[$channelName])) {
            // 未注册的频道按降级策略处理
            $this->handleMissingChannel($channelName, $message->type);
            return;
        }

        $this->dispatchToChannel($channelName, $this->channels[$channelName], $notifiable, $message);
    }

    /**
     * 发送通知到指定频道列表（覆盖消息中的频道配置）
     *
     * 适用于需要同时向多个频道（如站内 + 邮件）推送同一条通知的场景。
     * 每个频道独立执行，单个频道失败按 silentOnFailure 策略处理，不影响其他频道。
     *
     * @param  mixed               $notifiable   通知接收者
     * @param  NotificationMessage $message      通知消息值对象
     * @param  list<string>        $channelNames 目标频道名称列表
     * @return void
     */
    public function sendVia(mixed $notifiable, NotificationMessage $message, array $channelNames): void
    {
        foreach ($channelNames as $channelName) {
            if (! isset($this->channels[$channelName])) {
                $this->handleMissingChannel($channelName, $message->type);
                continue;
            }

            $this->dispatchToChannel($channelName, $this->channels[$channelName], $notifiable, $message);
        }
    }

    /**
     * 向指定频道投递通知，并按策略处理异常
     *
     * @param  string                        $channelName 频道名称（用于降级日志描述）
     * @param  NotificationChannelInterface  $channel     目标频道实例
     * @param  mixed                         $notifiable  通知接收者
     * @param  NotificationMessage           $message     通知消息值对象
     * @return void
     *
     * @throws NotificationSendException silentOnFailure = false 时，发送失败会上抛
     */
    protected function dispatchToChannel(
        string $channelName,
        NotificationChannelInterface $channel,
        mixed $notifiable,
        NotificationMessage $message,
    ): void {
        try {
            $channel->send($notifiable, $message);
        } catch (Throwable $e) {
            if (! $this->silentOnFailure) {
                // 非静默模式：将异常包装后上抛，中断调用方流程
                throw $e instanceof NotificationSendException
                    ? $e
                    : new NotificationSendException($channelName, $e);
            }

            // 静默模式：发送失败不影响主业务，通过 PSR Logger 记录降级日志
            $this->fallbackLogger?->warning(
                "通知频道 [{$channelName}] 发送失败，通知类型：[{$message->type}]",
                ['exception' => $e->getMessage()],
            );
        }
    }

    /**
     * 处理目标频道未注册的情况
     *
     * silentOnFailure = true 时仅记录警告日志；
     * silentOnFailure = false 时抛出 NotificationSendException。
     *
     * @param  string $channelName  未注册的频道名称
     * @param  string $messageType  通知消息类型（用于日志描述）
     * @return void
     *
     * @throws NotificationSendException silentOnFailure = false 时抛出
     */
    protected function handleMissingChannel(string $channelName, string $messageType): void
    {
        if (! $this->silentOnFailure) {
            throw new NotificationSendException(
                $channelName,
                new \RuntimeException("通知频道 [{$channelName}] 尚未注册。"),
            );
        }

        $this->fallbackLogger?->warning(
            "通知频道 [{$channelName}] 未注册，通知类型：[{$messageType}] 已被丢弃。",
        );
    }
}
