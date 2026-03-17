<?php

declare(strict_types=1);

namespace DBCore\Notification\Channels;

use Throwable;
use InvalidArgumentException;
use DBCore\Contracts\NotificationChannelInterface;
use DBCore\Notification\DTOs\NotificationMessage;
use DBCore\Notification\Enums\NotificationStatus;
use DBCore\Notification\Models\Notification;
use DBCore\Notification\Exceptions\NotificationSendException;

/**
 * 数据库通知频道
 *
 * 实现 NotificationChannelInterface，将通知消息持久化写入 core_notifications 表。
 * 适用于站内通知场景，接收者在下次访问系统时可查看未读通知。
 *
 * 消息要求：
 * - $message 必须是 NotificationMessage 实例，否则抛出 InvalidArgumentException
 * - 写入时自动将状态由 Pending 标记为 Sent
 *
 * Context 字段映射（从 $notifiable 提取接收者信息）：
 * - $notifiable 通常为实现了 Notifiable trait 的 Eloquent Model
 * - 若 $notifiable 实现了接口或具有 getKey() / getMorphClass() 方法，则自动提取
 * - 否则退回到 null，notifiable_type / notifiable_id 写 null
 *
 * 设计说明：
 * - 当前为第一阶段基础占位实现，只做单条模型写入，不做批量或异步优化
 * - 写入异常统一包装为 NotificationSendException 后上抛，由 NotificationManager 决策处理
 * - 未来可扩展批量写入、队列异步投递等优化策略
 */
class DatabaseNotificationChannel implements NotificationChannelInterface
{
    /**
     * 通知模型 Eloquent 类名
     *
     * 通过构造函数注入，便于测试时替换为 mock 实现。
     *
     * @var class-string<Notification>
     */
    protected string $modelClass;

    /**
     * 构造数据库通知频道实例
     *
     * @param class-string<Notification> $modelClass Eloquent 模型类名，默认 Notification::class
     */
    public function __construct(string $modelClass = Notification::class)
    {
        $this->modelClass = $modelClass;
    }

    /**
     * 返回当前频道名称标识
     */
    public function channelName(): string
    {
        return 'database';
    }

    /**
     * 通过数据库频道发送通知
     *
     * 将 NotificationMessage 持久化写入 core_notifications 表，
     * 状态自动由 Pending 标记为 Sent。
     *
     * @param  mixed $notifiable 通知接收者，通常为 Eloquent Model 实例
     * @param  mixed $message    通知消息，必须为 NotificationMessage 实例
     *
     * @throws InvalidArgumentException  消息类型与频道不匹配时抛出
     * @throws NotificationSendException 数据库写入失败时抛出
     */
    public function send(mixed $notifiable, mixed $message): void
    {
        // 严格校验消息类型，拒绝非本频道规范消息
        if (! $message instanceof NotificationMessage) {
            throw new InvalidArgumentException(
                'DatabaseNotificationChannel 仅接受 NotificationMessage 实例，'
                . 'received: ' . get_debug_type($message),
            );
        }

        try {
            // 从接收者提取多态标识信息
            [$notifiableType, $notifiableId] = $this->resolveNotifiable($notifiable);

            // 写入时将状态标记为 Sent
            ($this->modelClass)::create([
                'notifiable_type' => $notifiableType,
                'notifiable_id'   => $notifiableId,
                'type'            => $message->type,
                'channel'         => $message->channel,
                'title'           => $message->title,
                'content'         => $message->content,
                'data'            => $message->data?->toArray(),
                // 发送成功后状态标记为已发送
                'status'          => NotificationStatus::Sent->value,
                'read_at'         => null,
            ]);
        } catch (Throwable $e) {
            // 捕获所有底层异常，统一包装为领域异常向上暴露
            throw new NotificationSendException($this->channelName(), $e);
        }
    }

    /**
     * 从 notifiable 对象提取多态类型标识与主键
     *
     * 兼容 Eloquent Model（getKey / getMorphClass）及匿名对象。
     * 若无法提取，返回 [null, null]，确保写入不报错。
     *
     * @param  mixed $notifiable 通知接收者
     * @return array{0: string|null, 1: mixed}
     */
    protected function resolveNotifiable(mixed $notifiable): array
    {
        if (is_object($notifiable) && method_exists($notifiable, 'getMorphClass')) {
            return [
                $notifiable->getMorphClass(),
                method_exists($notifiable, 'getKey') ? $notifiable->getKey() : null,
            ];
        }

        // 非 Eloquent 对象时退回 null，不强制报错
        return [null, null];
    }
}
