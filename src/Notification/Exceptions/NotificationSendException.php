<?php

declare(strict_types=1);

namespace DBCore\Notification\Exceptions;

use RuntimeException;

/**
 * 通知发送失败异常
 *
 * 当通知消息通过某个频道发送时，频道内部出现不可恢复的错误，
 * 由对应的通道实现类（Channel）抛出本异常。
 *
 * 常见触发场景：
 * - DatabaseNotificationChannel 写入数据库时连接断开
 * - 消息类型与当前频道不匹配（类型断言失败）
 * - 外部推送服务接口超时或返回错误
 *
 * 设计说明：
 * - 调用方（NotificationManager）应捕获本异常，决策是否降级处理或告警
 * - 通知发送失败不应中断主业务流程，由 NotificationManager 决定静默策略
 *
 * 继承 RuntimeException，属于非受检异常。
 */
class NotificationSendException extends RuntimeException
{
    /**
     * 发送失败时对应的频道名称
     */
    protected string $channel;

    /**
     * 构造通知发送失败异常
     *
     * @param string          $channel  发送失败的频道名称，例如 "database"
     * @param \Throwable|null $previous 底层驱动抛出的原始异常
     */
    public function __construct(string $channel, ?\Throwable $previous = null)
    {
        $this->channel = $channel;

        parent::__construct(
            message:  "通知发送失败，频道：[{$channel}]。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回发送失败时对应的频道名称
     */
    public function getChannel(): string
    {
        return $this->channel;
    }
}
