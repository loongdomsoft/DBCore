<?php

declare(strict_types=1);

namespace DBCore\Notification\DTOs;

use DBCore\Notification\DTOs\NotificationPayload;
use DBCore\Notification\Enums\NotificationStatus;

/**
 * 通知消息值对象
 *
 * 以不可变值对象的形式封装一条完整的通知消息快照。
 * 不含业务逻辑，仅描述"向谁发什么通知、通过哪个频道、当前状态如何"。
 *
 * 字段说明：
 * - title   通知标题，简短描述通知内容
 * - content 通知正文，支持纯文本或轻量 HTML（由前端渲染层决定如何展示）
 * - type    通知类型标识，建议格式：module.event，例如 "core.plugin.enabled"
 * - channel 目标频道名称，对应 NotificationManager 中注册的通道键名，例如 "database"
 * - data    附加负载，承载可扩展业务数据（链接、资源 ID 等）
 * - status  当前通知状态，默认为 Pending（待发送）
 *
 * 安全说明：
 * - content 及 data 字段严禁包含密码、Token 等敏感信息
 */
final class NotificationMessage
{
    /**
     * 构造通知消息值对象
     *
     * @param string                   $title   通知标题
     * @param string                   $content 通知正文
     * @param string                   $type    通知类型标识
     * @param string                   $channel 目标频道名称，默认 "database"
     * @param NotificationPayload|null $data    附加负载 DTO，可选
     * @param NotificationStatus       $status  通知状态，默认 Pending
     */
    public function __construct(
        public readonly string               $title,
        public readonly string               $content,
        public readonly string               $type,
        public readonly string               $channel   = 'database',
        public readonly ?NotificationPayload $data      = null,
        public readonly NotificationStatus   $status    = NotificationStatus::Pending,
    ) {}

    /**
     * 返回携带新状态的值对象副本
     *
     * 由于本类是不可变值对象，状态变更通过返回新实例完成。
     * 适用于 NotificationManager 在发送前后标记状态变更。
     *
     * @param  NotificationStatus $status 新状态
     * @return static
     */
    public function withStatus(NotificationStatus $status): static
    {
        return new static(
            title:   $this->title,
            content: $this->content,
            type:    $this->type,
            channel: $this->channel,
            data:    $this->data,
            status:  $status,
        );
    }

    /**
     * 将通知消息序列化为关联数组
     *
     * 适用于日志记录、调试输出或队列消息体传递。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title'   => $this->title,
            'content' => $this->content,
            'type'    => $this->type,
            'channel' => $this->channel,
            'data'    => $this->data?->toArray(),
            'status'  => $this->status->value,
        ];
    }
}
