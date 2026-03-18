<?php

declare(strict_types=1);

namespace DBCore\Notification\Channels;

use DBCore\Notification\Contracts\NotificationChannelInterface;
use DBCore\Notification\Data\NotificationMessage;

/**
 * 数组通知渠道
 *
 * 将通知消息存入内存数组，用于测试或调试。
 * 不持久化、不发送，仅做最小可测试实现。
 */
class ArrayNotificationChannel implements NotificationChannelInterface
{
    /**
     * 已发送的消息列表（测试时可读取）
     *
     * @var array<int, NotificationMessage>
     */
    protected array $messages = [];

    /**
     * {@inheritdoc}
     */
    public function send(NotificationMessage $message): bool
    {
        $this->messages[] = $message;

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function name(): string
    {
        return 'array';
    }

    /**
     * 获取已发送的消息列表（测试用）
     *
     * @return array<int, NotificationMessage>
     */
    public function getMessages(): array
    {
        return $this->messages;
    }

    /**
     * 清空已发送消息（测试用）
     */
    public function clear(): void
    {
        $this->messages = [];
    }
}
