<?php

declare(strict_types=1);

namespace DBCore\Notification\Models;

use Illuminate\Database\Eloquent\Model;
use DBCore\Notification\Enums\NotificationStatus;

/**
 * 站内通知 Eloquent 模型
 *
 * 映射 core_notifications 数据表，代表系统中一条已持久化的通知记录。
 * 表结构应由对应的迁移文件（create_core_notifications_table）定义。
 *
 * 字段说明：
 * - notifiable_type  接收者对象类型（多态），通常为用户模型类全名
 * - notifiable_id    接收者对象 ID（多态）
 * - type             通知类型标识，格式：module.event
 * - channel          发送频道名称，例如 "database"
 * - title            通知标题
 * - content          通知正文
 * - data             附加负载（JSON），含操作链接、关联资源等可扩展数据
 * - status           通知状态，对应 NotificationStatus 枚举值
 * - read_at          已读时间戳，为 null 时表示未读
 * - created_at       记录创建时间
 * - updated_at       记录最后更新时间
 *
 * 设计说明：
 * - 本模型只作为数据持久化载体，不承载通知发送或阅读跟踪逻辑
 * - 所有写入操作应通过 DatabaseNotificationChannel 进行，不要在外部直接 create/save
 * - 标记已读逻辑由 NotificationService 或专用 Action 统一处理
 */
class Notification extends Model
{
    /**
     * 数据表名称
     * 遵循 DBCore 命名规范，使用 core_ 前缀
     */
    protected $table = 'core_notifications';

    /**
     * 允许批量赋值的字段
     *
     * data 以 JSON 形式存储，通过 casts 自动序列化/反序列化。
     * status 通过 casts 自动转换为 NotificationStatus 枚举实例。
     *
     * @var list<string>
     */
    protected $fillable = [
        'notifiable_type',
        'notifiable_id',
        'type',
        'channel',
        'title',
        'content',
        'data',
        'status',
        'read_at',
    ];

    /**
     * 字段类型转换声明
     *
     * - data     自动转换为数组，方便上层直接读取附加负载字段
     * - status   自动转换为 NotificationStatus 枚举实例
     * - read_at  自动转换为 Carbon 日期对象
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data'    => 'array',
        'status'  => NotificationStatus::class,
        'read_at' => 'datetime',
    ];

    /**
     * 判断当前通知是否已读
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
