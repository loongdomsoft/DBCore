<?php

declare(strict_types=1);

namespace DBCore\Notification\Managers;

use DBCore\Notification\Contracts\NotificationChannelInterface;
use DBCore\Notification\Contracts\NotificationManagerInterface;
use DBCore\Notification\Data\NotificationMessage;
use DBCore\Support\Results\OperationResult;

/**
 * 通知管理器
 *
 * 管理渠道注册，将消息发送到指定渠道，返回统一 OperationResult。
 * 不做复杂队列编排。
 */
class NotificationManager implements NotificationManagerInterface
{
    /**
     * 已注册的渠道
     *
     * @var array<string, NotificationChannelInterface>
     */
    protected array $channels = [];

    /**
     * {@inheritdoc}
     */
    public function send(NotificationMessage $message): OperationResult
    {
        $channelName = $message->getChannel();
        $channel     = $this->channels[$channelName] ?? null;

        if ($channel === null) {
            return OperationResult::failure(
                "通知渠道 [{$channelName}] 未注册。",
                ['channel' => $channelName, 'code' => $message->getCode()],
            );
        }

        try {
            $success = $channel->send($message);

            if ($success) {
                return OperationResult::success(
                    '通知已发送。',
                    $message->toArray(),
                );
            }

            return OperationResult::failure(
                "通知渠道 [{$channelName}] 发送返回失败。",
                ['channel' => $channelName],
            );
        } catch (\Throwable $e) {
            return OperationResult::failure(
                '通知发送失败：' . $e->getMessage(),
                ['channel' => $channelName, 'exception' => $e::class],
                ['original' => $e->getMessage()],
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function channel(string $name): ?NotificationChannelInterface
    {
        return $this->channels[$name] ?? null;
    }

    /**
     * {@inheritdoc}
     */
    public function registerChannel(NotificationChannelInterface $channel): void
    {
        $this->channels[$channel->name()] = $channel;
    }
}
