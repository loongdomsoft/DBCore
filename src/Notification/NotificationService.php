<?php

declare(strict_types=1);

namespace DBCore\Notification;

/**
 * Notification 模块服务类（占位骨架）
 *
 * 负责通知系统的统一入口，提供站内通知、邮件、广播等多频道
 * 通知的发送调度及默认频道配置管理等能力。
 * 默认频道由配置项 dbcore.notification.default_channel 决定。
 *
 * @deprecated 此类为占位骨架，功能已由 NotificationManager 承担。
 *             在 NotificationManager 具备完整封装能力后，建议删除此类。
 *             当前保留仅为过渡记录，停止向此类加入新逻辑。
 */
class NotificationService
{
    /**
     * 返回模块名称标识
     */
    public function moduleName(): string
    {
        return 'notification';
    }
}
