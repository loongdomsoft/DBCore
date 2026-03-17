<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Notification;

use Illuminate\Support\ServiceProvider;

/**
 * Notification 模块服务提供者
 *
 * 注册系统通知基础设施，支持站内通知、事件通知、可扩展消息通道。
 */
class NotificationServiceProvider extends ServiceProvider
{
    /**
     * 注册 Notification 模块服务
     */
    public function register(): void
    {
        //
    }

    /**
     * 启动 Notification 模块
     */
    public function boot(): void
    {
        //
    }
}
