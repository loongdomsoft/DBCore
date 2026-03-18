<?php

declare(strict_types=1);

namespace DBCore\Notification\Contracts;

use DBCore\Notification\Data\NotificationMessage;
use DBCore\Support\Results\OperationResult;

/**
 * 通知管理器契约
 *
 * 定义平台统一通知发送入口，供 Plugin、Setting、Admin 等模块发送平台消息。
 * 不负责复杂营销消息系统、完整 IM/短信平台能力。
 */
interface NotificationManagerInterface
{
    /**
     * 发送通知
     *
     * 按消息中的 channel 路由到对应渠道。
     *
     * @param  NotificationMessage $message 通知消息
     * @return OperationResult              发送结果
     */
    public function send(NotificationMessage $message): OperationResult;

    /**
     * 获取指定名称的渠道实例
     *
     * @param  string $name 渠道名称
     * @return NotificationChannelInterface|null 不存在时返回 null
     */
    public function channel(string $name): ?NotificationChannelInterface;

    /**
     * 注册通知渠道
     *
     * @param NotificationChannelInterface $channel 渠道实现实例
     */
    public function registerChannel(NotificationChannelInterface $channel): void;
}
