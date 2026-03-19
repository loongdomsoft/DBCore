<?php

declare(strict_types=1);

namespace DBCore\Notification\Channels;

use Throwable;
use DBCore\Notification\Contracts\NotificationChannelInterface;
use DBCore\Notification\Data\NotificationMessage;
use DBCore\Notification\Enums\NotificationStatus;
use DBCore\Notification\Models\Notification;
use DBCore\Notification\Exceptions\NotificationSendException;

/**
 * 数据库通知频道
 *
 * 实现 NotificationChannelInterface，将通知消息持久化写入 core_notifications 表。
 * 适用于站内通知场景，接收者在下次访问系统时可查看未读通知。
 *
 * 接收者来源：
 * - 从 NotificationMessage::recipients 列表中逐条提取 type / id 字段
 * - 若 recipients 为空，写入一条 notifiable_type / notifiable_id 均为 null 的记录
 *
 * 设计说明：
 * - 每位接收者对应一条独立的 core_notifications 记录，便于逐人标记已读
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
     * 返回当前渠道名称标识
     */
    public function name(): string
    {
        return 'database';
    }

    /**
     * 通过数据库渠道发送通知
     *
     * 将 NotificationMessage 按接收者列表持久化写入 core_notifications 表，
     * 每位接收者写入一条记录，状态自动标记为 Sent。
     *
     * @param  NotificationMessage $message 通知消息
     * @return bool                        写入成功返回 true
     *
     * @throws NotificationSendException 数据库写入失败时抛出
     */
    public function send(NotificationMessage $message): bool
    {
        try {
            $recipients = $message->getRecipients();

            if (empty($recipients)) {
                // 无接收者时写入一条广播记录，notifiable 字段留空
                $this->writeRecord($message, null, null);
            } else {
                foreach ($recipients as $recipient) {
                    $type = isset($recipient['type']) ? (string) $recipient['type'] : null;
                    $id   = $recipient['id'] ?? null;
                    $this->writeRecord($message, $type, $id);
                }
            }

            return true;
        } catch (Throwable $e) {
            // 捕获所有底层异常，统一包装为领域异常向上暴露
            throw new NotificationSendException($this->name(), $e);
        }
    }

    /**
     * 向数据库写入单条通知记录
     *
     * @param NotificationMessage $message        通知消息
     * @param string|null         $notifiableType 接收者类型
     * @param mixed               $notifiableId   接收者主键
     */
    protected function writeRecord(NotificationMessage $message, ?string $notifiableType, mixed $notifiableId): void
    {
        ($this->modelClass)::create([
            'notifiable_type' => $notifiableType,
            'notifiable_id'   => $notifiableId,
            'type'            => $message->getCode(),
            'channel'         => $message->getChannel(),
            'title'           => $message->getSubject(),
            'content'         => $message->getContent(),
            'data'            => $message->getData() ?: null,
            'status'          => NotificationStatus::Sent->value,
            'read_at'         => null,
        ]);
    }
}
