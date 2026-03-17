<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Notification\Contracts;

/**
 * 通知契约
 *
 * 定义 DBCore 系统通知基础能力，支持站内通知与可扩展消息通道。
 */
interface NotificationContract
{
    /**
     * 获取通知唯一标识
     */
    public function getId(): string;

    /**
     * 获取通知标题
     */
    public function getTitle(): string;

    /**
     * 获取通知内容
     */
    public function getBody(): string;

    /**
     * 获取通知目标通道列表
     *
     * @return array<string>
     */
    public function via(): array;

    /**
     * 转换为数组（用于数据库通道存储）
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
