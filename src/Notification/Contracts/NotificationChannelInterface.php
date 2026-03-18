<?php

declare(strict_types=1);

namespace DBCore\Notification\Contracts;

use DBCore\Notification\Data\NotificationMessage;

/**
 * 通知渠道契约
 *
 * 定义平台统一通知渠道标准，各渠道实现类（database、mail、array 等）均须实现本接口。
 * 调用方只依赖本接口，便于测试时替换为 ArrayNotificationChannel。
 */
interface NotificationChannelInterface
{
    /**
     * 通过当前渠道发送通知
     *
     * @param  NotificationMessage $message 通知消息
     * @return bool                        发送成功返回 true，失败返回 false
     */
    public function send(NotificationMessage $message): bool;

    /**
     * 返回渠道名称标识
     *
     * 与 NotificationManager 中注册的键名对应。
     */
    public function name(): string;
}
