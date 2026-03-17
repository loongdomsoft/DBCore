<?php

declare(strict_types=1);

namespace DBCore\Notification\DTOs;

/**
 * 通知附加负载数据传输对象
 *
 * 承载通知消息的可扩展附加数据，用于在通知体之外传递结构化业务数据。
 * 例如：跳转链接、关联资源 ID、按钮文案等。
 *
 * 字段说明：
 * - type        负载类型标识，建议格式：module.resource，例如 "core.plugin"
 * - data        业务扩展数据关联数组，结构由通知类型决定
 * - actionUrl   通知操作链接（可选），用于前端渲染跳转按钮
 * - actionLabel 操作链接的显示文案（可选），例如 "查看详情"
 *
 * 安全说明：
 * - data 字段严禁包含密码、Token 等敏感信息，调用方需提前脱敏
 *
 * 设计说明：
 * - 所有属性只读，构造后不可修改
 * - 通过 fromArray() 工厂方法支持从持久化数据还原实例
 */
final class NotificationPayload
{
    /**
     * 构造通知附加负载实例
     *
     * @param string               $type        负载类型标识
     * @param array<string, mixed> $data        业务扩展数据，不含敏感信息
     * @param string|null          $actionUrl   操作跳转链接
     * @param string|null          $actionLabel 操作链接显示文案
     */
    public function __construct(
        public readonly string  $type,
        public readonly array   $data        = [],
        public readonly ?string $actionUrl   = null,
        public readonly ?string $actionLabel = null,
    ) {}

    /**
     * 从关联数组构建实例（工厂方法）
     *
     * 适用于从数据库 JSON 字段或队列消息体中还原负载对象。
     *
     * @param  array<string, mixed> $data 负载关联数组
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return new static(
            type:        (string) ($data['type'] ?? ''),
            data:        isset($data['data']) && is_array($data['data']) ? $data['data'] : [],
            actionUrl:   isset($data['action_url']) ? (string) $data['action_url'] : null,
            actionLabel: isset($data['action_label']) ? (string) $data['action_label'] : null,
        );
    }

    /**
     * 将负载序列化为关联数组
     *
     * 适用于存储到数据库 JSON 字段或传入队列消息体。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type'         => $this->type,
            'data'         => $this->data,
            'action_url'   => $this->actionUrl,
            'action_label' => $this->actionLabel,
        ];
    }
}
