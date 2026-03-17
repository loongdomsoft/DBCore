<?php

namespace DBCore\Notification;

/**
 * Notification 模块服务类
 *
 * 负责通知系统的统一入口，提供站内通知、邮件、广播等多频道
 * 通知的发送调度及默认频道配置管理等能力。
 * 默认频道由配置项 dbcore.notification.default_channel 决定。
 *
 * 当前为第一阶段占位骨架，具体能力随模块开发逐步补充。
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
