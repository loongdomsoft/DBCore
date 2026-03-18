<?php

declare(strict_types=1);

namespace DBCore\Notification\Data;

/**
 * 通知消息数据对象
 *
 * 表示平台统一通知出口的轻量消息载体。
 * 承载通知编码、渠道、接收者、主题、内容及模板数据。
 *
 * 字段说明：
 * - code       通知编码，建议格式：module.event，如 core.plugin.enabled
 * - channel    目标渠道名称，如 database、mail
 * - recipients 接收者列表，如 [['id' => 1, 'type' => 'user']]
 * - subject    通知主题/标题
 * - content    通知正文
 * - data       模板数据，供渠道渲染使用
 * - metadata   附加元数据
 */
final class NotificationMessage
{
    public function __construct(
        private readonly string $code,
        private readonly string $channel,
        private readonly array $recipients = [],
        private readonly string $subject = '',
        private readonly string $content = '',
        private readonly array $data = [],
        private readonly array $metadata = [],
    ) {}

    /**
     * 获取通知编码
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * 获取目标渠道名称
     */
    public function getChannel(): string
    {
        return $this->channel;
    }

    /**
     * 获取接收者列表
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }

    /**
     * 获取通知主题
     */
    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * 获取通知正文
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * 获取模板数据
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * 获取附加元数据
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * 序列化为关联数组
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code'       => $this->code,
            'channel'    => $this->channel,
            'recipients' => $this->recipients,
            'subject'    => $this->subject,
            'content'    => $this->content,
            'data'       => $this->data,
            'metadata'   => $this->metadata,
        ];
    }
}
