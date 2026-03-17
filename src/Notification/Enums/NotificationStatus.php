<?php

declare(strict_types=1);

namespace DBCore\Notification\Enums;

/**
 * 通知状态枚举
 *
 * 描述一条通知记录在其生命周期中所处的状态节点。
 * 状态流转参考：pending → sent → read
 *                        pending → failed
 *
 * 状态说明：
 * - Pending  待发送（已创建，尚未投递到频道）
 * - Sent     已发送（频道已接收，等待接收者查看）
 * - Failed   发送失败（频道投递过程中出现异常）
 * - Read     已读（接收者已查看该通知）
 *
 * 设计说明：
 * - 使用 string-backed Enum，便于数据库存储和 JSON 序列化
 * - 仅描述状态节点，状态流转逻辑由 NotificationManager 或 Service 层管理
 */
enum NotificationStatus: string
{
    /** 待发送 */
    case Pending = 'pending';

    /** 已发送 */
    case Sent = 'sent';

    /** 发送失败 */
    case Failed = 'failed';

    /** 已读 */
    case Read = 'read';

    /**
     * 返回当前状态的中文标签
     */
    public function label(): string
    {
        return match($this) {
            self::Pending => '待发送',
            self::Sent    => '已发送',
            self::Failed  => '发送失败',
            self::Read    => '已读',
        };
    }

    /**
     * 判断当前状态是否为终态
     *
     * 终态包括已发送（sent）和已读（read），不再流转。
     * 通常用于判断是否可以重新发送或清理。
     */
    public function isTerminal(): bool
    {
        return match($this) {
            self::Sent, self::Read => true,
            default                => false,
        };
    }
}
