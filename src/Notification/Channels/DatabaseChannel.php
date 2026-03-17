<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Notification\Channels;

use Illuminate\Notifications\Notification;

/**
 * 数据库通知通道
 *
 * 将通知持久化到数据库，实现站内通知能力。
 */
class DatabaseChannel
{
    /**
     * 发送通知（通过 Laravel 原生 Notification 机制）
     *
     * @param mixed        $notifiable   通知接收对象
     * @param Notification $notification 通知实例
     */
    public function send(mixed $notifiable, Notification $notification): void
    {
        /** @var \Illuminate\Notifications\Channels\DatabaseChannel $channel */
        $channel = app(\Illuminate\Notifications\Channels\DatabaseChannel::class);
        $channel->send($notifiable, $notification);
    }
}
